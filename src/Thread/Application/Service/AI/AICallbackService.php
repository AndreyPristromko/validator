<?php

namespace App\Thread\Application\Service\AI;

use App\Infrastructure\Logging\ContextualLoggerService;
use App\Thread\Application\DTO\AIAnalysis\AnalysisData;
use App\Thread\Application\Service\Messaging\ProcessCommunicationMessageService;
use App\Thread\Domain\Constant\CommunicationTransition;
use App\Thread\Domain\Constant\CriterionStatus;
use App\Thread\Domain\Constant\CriterionTransition;
use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Entity\Criterion;
use App\Thread\Domain\Repository\CommunicationRepository;
use App\Thread\Domain\Repository\CriterionRepository;
use App\Thread\Domain\Service\DatabaseService;
use Symfony\Component\Workflow\WorkflowInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Ramsey\Uuid\Uuid;

class AICallbackService
{
    public const COMMUNICATION_STATUS_VALIDATION_ERROR = 'validation_error';
    public const COMMUNICATION_STATUS_ANALYZE_ERROR = 'analyze_error';
    public const COMMUNICATION_STATUS_ANALYZE_LIMIT_ERROR = 'analyze_limit_error';
    public const COMMUNICATION_STATUS_ANALYZED = 'analyzed';

    public const ERROR_CODE_FORBIDDEN = 403;
    public const CODE_OK = 200;

    public function __construct(
        private readonly WorkflowInterface $criterionWorkflow,
        private readonly WorkflowInterface $communicationWorkflow,
        private readonly CommunicationRepository $communicationRepository,
        private readonly CriterionRepository $criterionRepository,
        private readonly ProcessCommunicationMessageService $processCommunicationMessageService,
        private readonly ValidatorInterface $validator,
        private readonly ContextualLoggerService $logger,
        private readonly DatabaseService $databaseService,
    ) {}

    public function handle(array $data): void
    {
        $dto = AnalysisData::fromData($data);

        if (!$this->validateDto($dto)) return;

        $communication = $this->findCommunication($dto);
        if (!$communication) return;

        if (!$this->isCodeSuccess($dto, $communication)) return;
        if (!$this->validateMessageField($dto, $communication)) return;
        $criteriaCache = $this->getCriteriaCache($communication->getId()->toString());

        $changedCriteria = [];

        $separatedCriteria = $this->separateCriteriaFromMessage($dto);
        foreach ($separatedCriteria as $criterionDto) {
            $this->handleSingleCriterion($criterionDto, $criteriaCache, $changedCriteria);
        }

        if (!empty($changedCriteria)) {
            $this->saveChangedCriteriaBatch($changedCriteria);
        }

        if ($this->isCommunicationAnalysisCompleted($communication)) {
            $this->finalizeCommunicationAnalysis($communication, $dto);
        } else {
            return; // такая ситуация возможна, если критерий ушел в ошибку и создалась новая запись, нужно будет продумать логику на такой случай
        }
    }

    public function validateDto(AnalysisData $dto): bool
    {
        $errors = $this->validator->validate($dto);
        $validationErrors = [];

        if (count($errors) > 0) {
            foreach ($errors as $error) {
                $validationErrors[] = $error->getMessage();
            }
        }
        if (!empty($validationErrors)) {
            $this->logger->error('Ошибка валидации DTO', [
                'errors' => $validationErrors,
                'request_id' => $dto->source_metadata['request_id'] ?? 'unknown',
                'data' => $dto->toArray()
            ]);
            return false;
        }

        return true;
    }

    public function findCommunication(AnalysisData $dto): Communication|false
    {
        $communicationId = $dto->source_metadata['communication_id'];
        $communication = $this->communicationRepository->find($communicationId);

        if (!$communication) {
            $this->logger->error('Коммуникация не найдена', [
                'communication_id' => $communicationId,
                'request_id' => $dto->source_metadata['request_id'],
                'data' => $dto->toArray()
            ]);
            return false;
        }

        return $communication;
    }

    public function isCodeSuccess(AnalysisData $dto, Communication $communication): bool
    {
        $communicationId = $communication->getId()->toString();
        if ($dto->code === self::ERROR_CODE_FORBIDDEN) {
            $this->handleInvalidCode($communication, $dto, $communicationId, 'analyze_limit_error');
            $this->logger->error('Ошибка связянная с лимитом', [
                'request_id' => $dto->source_metadata['request_id'],
                'data' => $dto->toArray()
            ]);
            return false;
        } else if (($dto->code !== self::CODE_OK) && ($dto->code !== self::ERROR_CODE_FORBIDDEN)) {
            $this->handleInvalidCode($communication, $dto, $communicationId, 'analyze_error');
            $this->logger->error('Ошибка анализа', [
                'request_id' => $dto->source_metadata['request_id'],
                'data' => $dto->toArray()
            ]);
            return false;
        } else if ($dto->code === self::CODE_OK) {
            $communication->setReason(self::COMMUNICATION_STATUS_ANALYZED);
            $this->databaseService->save($communication);
            return true;
        }

        return false;
    }

    public function validateMessageField(AnalysisData $dto, Communication $communication): bool
    {
        $communicationId = $communication->getId()->toString();
        if (!is_array($dto->message)) {
            $this->handleInvalidMessage($communication, $dto, $communicationId, 'invalid_message_format');
            $this->logger->error('Ошибка связянная с форматом сообщения', [
                'request_id' => $dto->source_metadata['request_id'],
                'data' => $dto->toArray()
            ]);
            return false;
        }

        $promptId = array_key_first($dto->message);
        $isValidKey = $promptId && (str_starts_with($promptId, 'q_') || str_starts_with($promptId, 'f_'));

        if (!$isValidKey) {
            $this->handleInvalidMessage($communication, $dto, $communicationId, 'invalid_message_format');
            $this->logger->error('Ошибка связянная с форматом сообщения', [
                'request_id' => $dto->source_metadata['request_id'],
                'data' => $dto->toArray()
            ]);
            return false;
        }

        return true;
    }

    private function separateCriteriaFromMessage(AnalysisData $dto): array
    {
        $separatedCriteria = [];

        if (count($dto->message) === 1) {
            return [$dto];
        }

        foreach ($dto->message as $criterionKey => $criterionValue) {
            $criterionData = $dto->toArray();
            $criterionData['message'] = [$criterionKey => $criterionValue];
            $separatedCriteria[] = AnalysisData::fromData($criterionData);
        }

        return $separatedCriteria;
    }

    private function getCriteriaCache(string $communicationId): array
    {
        $criteria = $this->criterionRepository->findBy(['communication_id' => $communicationId]);
        $cache = [];
        foreach ($criteria as $criterion) {
            $cache[$criterion->getPromptId()] = $criterion;
        }
        return $cache;
    }

    private function handleSingleCriterion(AnalysisData $dto, array $criteriaCache = [], array &$changedCriteria = []): void
    {
        $promptId = array_key_first($dto->message);
        $isValidKey = $promptId && (str_starts_with($promptId, 'q_') || str_starts_with($promptId, 'f_'));

        if (!$isValidKey) {
            $this->createErrorCriterion($dto, 'Невалидный ключ в message', null);
            return;
        }

        $criterion = $criteriaCache[$promptId] ?? null;

        if (!$criterion) {
            $this->createErrorCriterion($dto, 'Критерий не найден по ключам', $promptId);
            return;
        }

        if ($criterion->getAiResponse() !== null && ($criterion->getStatus() == CriterionStatus::AI_VALIDATED->value || $criterion->getStatus() == CriterionStatus::AI_FAILED->value)) {
            $this->logger->warning('Критерий уже был обработан', [
                'prompt_id' => $promptId,
                'request_id' => $dto->source_metadata['request_id'],
                'data' => $dto->toArray()
            ]);
            return;
        }

        $this->criterionWorkflow->apply($criterion, CriterionTransition::REPORT_AI_SUCCESS->value);
        $criterion->setAiResponse($dto->toArray());
        $changedCriteria[] = $criterion;

        $this->logger->info('Пройдена первичная валидация данных', [
            'request_id' => $dto->source_metadata['request_id'],
            'prompt_id' => $promptId,
        ]);

        return;
    }

    private function saveChangedCriteriaBatch(array $changedCriteria): void
    {
        $this->databaseService->saveAll($changedCriteria);
    }

    private function isCommunicationAnalysisCompleted(Communication $communication): bool
    {
        $communicationId = $communication->getId()->toString();
        $this->logger->info('Проверка завершения анализа коммуникации', [
            'communication_id' => $communicationId,
        ]);

        $criteria = $this->criterionRepository->findBy([
            'communication_id' => $communicationId,
        ]);


        foreach ($criteria as $criterion) {
            $marking = $this->criterionWorkflow->getMarking($criterion);
            $criterionStatus = array_key_first($marking->getPlaces());

            if (!in_array($criterionStatus, array_map(fn($status) => $status->value, CriterionStatus::analysisFinalStatuses()))) {
                $this->logger->warning('Критерий не находится в финальном статусе, переводим в AI_FAILED', [
                    'prompt_id' => $criterion->getPromptId(),
                    'communication_id' => $communicationId,
                    'current_status' => $criterionStatus,
                ]);
                
                $this->setMissingCriterionToFailed($criterion, $communicationId);
            }
        }

        $this->logger->info('Анализ коммуникации завершен успешно', [
            'communication_id' => $communicationId
        ]);

        return true;
    }

    private function finalizeCommunicationAnalysis(Communication $communication, AnalysisData $dto): void
    {
        $communicationId = $communication->getId()->toString();
        $this->communicationWorkflow->apply($communication, CommunicationTransition::ALL_CRITERIA_FINALIZED->value);
        $this->databaseService->save($communication);

        $this->processCommunicationMessageService->message($communicationId);

        $this->logger->info('Пройдена первичная валидация', [
            'communication_id' => $communicationId,
            'request_id' => $dto->source_metadata['request_id'],
        ]);
    }

    private function handleInvalidCode(Communication $communication, AnalysisData $dto, string $communicationId, string $errorType): void
    {
        if ($errorType === 'analyze_limit_error') {
            $communication->setReason(self::COMMUNICATION_STATUS_ANALYZE_LIMIT_ERROR);
        } else if ($errorType === 'analyze_error') {
            $communication->setReason(self::COMMUNICATION_STATUS_ANALYZE_ERROR);
        }

        $this->databaseService->save($communication);

        $errorDetails = ['error_type' => $errorType];
        $this->databaseService->setAllCriteriaFailed($communicationId, $errorDetails, $dto);

        $this->communicationWorkflow->apply($communication, CommunicationTransition::AI_CALLBACK_PROCESSING_FAILED->value);
        $this->databaseService->save($communication);

        return;
    }

    private function handleInvalidMessage(Communication $communication, AnalysisData $dto, string $communicationId, string $errorType): void
    {
        $communication->setReason(self::COMMUNICATION_STATUS_VALIDATION_ERROR);
        $this->databaseService->save($communication);

        $errorDetails['error_type'] = $errorType;
        $this->databaseService->setAllCriteriaFailed($communicationId, $errorDetails, $dto);

        $this->communicationWorkflow->apply($communication, CommunicationTransition::AI_CALLBACK_PROCESSING_FAILED->value);
        $this->databaseService->save($communication);

        return;
    }

    private function createErrorCriterion(AnalysisData $dto, string $errorType, ?string $promptId = null): void
    {
        $criterion = new Criterion();

        if ($promptId) {
            $criterion->setPromptId($promptId);
        } else {
            $errorKey = 'error_' . uniqid() . '_' . bin2hex(random_bytes(4));
            $criterion->setPromptId($errorKey);
        }

        $criterion->setAiResponse([
            'code' => $dto->code,
            'message' => $dto->message ?? null,
            'id' => $dto->id,
            'speech_id' => $dto->speech_id,
            'source_metadata' => $dto->source_metadata,
        ]);

        $errorDetails = [];
        if ($errorType) {
            $errorDetails['error_type'] = $errorType;
        }

        $criterion->setErrorDetails($errorDetails);
        $criterion->setCommunicationId(Uuid::uuid4());
        $criterion->setSystemPrompt('error_system_prompt');
        $criterion->setStatus(CriterionStatus::AI_FAILED->value);

        $this->databaseService->save($criterion);

        $this->logger->warning('Создана запись с ошибкой', [
            'error_key' => $promptId ?: ($errorKey ?? 'unknown'),
            'error_type' => $errorType,
        ]);
    }

    private function setMissingCriterionToFailed(Criterion $criterion, string $communicationId): void
    {
        $promptId = $criterion->getPromptId();
        $aiResponse = [
            'id' => '-',
            'code' => 200,
            'message' => [
                $promptId => [
                    'answer' => 'na',
                    'comment' => 'Критерий не пришел в ответе от AI',
                ]
            ],
            'speech_id' => '-',
            'source_metadata' => [
                'communication_id' => $communicationId,
                'request_id' => '-',
                'x_delay_key' => '-',
                'checklist_id' => '-',
                'analyze_job_id' => '-',
                'interaction_id' => '-',
                'organization_id' => '-',
                'custom_fields_ids' => '-'
            ]
        ];

        $criterion->setAiResponse($aiResponse);
        $criterion->setStatus(CriterionStatus::AI_FAILED->value);
        $this->databaseService->save($criterion);
    }
}