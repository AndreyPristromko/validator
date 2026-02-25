<?php

namespace App\Thread\Application\Service;

use App\Infrastructure\Logging\ContextualLoggerService;
use App\Thread\Domain\Constant\CommunicationStatus;
use App\Thread\Domain\Constant\CommunicationTransition;
use App\Thread\Domain\Constant\CriterionStatus;
use App\Thread\Domain\Constant\ValidationJobStatus;
use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Entity\ValidationJob;
use App\Thread\Domain\Repository\CommunicationRepository;
use App\Thread\Domain\Repository\CriterionRepository;
use App\Thread\Domain\Repository\ValidationJobRepository;
use App\Thread\Domain\Service\DatabaseService;
use App\Thread\Infrastructure\Http\QolioBackendHttpClient;
use Symfony\Component\Workflow\WorkflowInterface;
use App\Thread\Application\DTO\AIAnalysis\AIResponseValidation;


class QolioBackendNotifierService
{
    public const COMMUNICATION_STATUS_AI_EVALUATION_FAILED = 'ai_evaluation_failed';
    public const COMMUNICATION_STATUS_VALIDATION_ERROR = 'validation_error';

    public function __construct(
        private readonly QolioBackendHttpClient $httpClient,
        private readonly WorkflowInterface $communicationWorkflow,
        private readonly WorkflowInterface $criterionWorkflow,
        private readonly ValidationJobRepository $validationJobRepository,
        private readonly CommunicationRepository $communicationRepository,
        private readonly CriterionRepository $criterionRepository,
        private readonly ContextualLoggerService $logger,
        private readonly DatabaseService $databaseService,
        private readonly string $workerCallbackUrl,
    ) {}

    public function notify(Communication $communication): void
    {
        try {
            $criteria = $this->criterionRepository->findBy([
                'communication_id' => $communication->getId()
            ]);

            if (empty($criteria)) {
                $this->logger->error('Не найдены критерии для коммуникации', [
                    'communication_id' => $communication->getId()->toString(),
                ]);
                throw new \RuntimeException('No criteria found for communication ' . $communication->getId());
            }

            if ($communication->getReason() !== 'analyzed') {
                $this->sendErrorStatus($communication, $criteria);
                return;
            }

            $this->checkAllCriteriaValidationFailed($criteria, $communication);
            
            $response = $this->aggregateCriteriaResponses($criteria, $communication);
            $aggregatedResponse = $response['aggregatedMessage'];
            $sourceMetadata = $response['sourceMetadata'] ?? [];

            $validationJob = $this->validationJobRepository->find($communication->getValidationJobId());
            if ($validationJob !== null) {
                $rules = $validationJob->getRules();
                if ($rules !== null) {
                    $sourceMetadata['validation_rules'] = $rules;
                }
            }

            $requestId = $sourceMetadata['request_id'] ?? 'unknown';

            $payload = [
                'message' => $aggregatedResponse,
                'status' => $communication->getReason(),
                'source_metadata' => $sourceMetadata,
            ];

            $this->logger->info('Формируемый payload для отправки в Qolio Backend', [
                'communication_id' => $communication->getId()->toString(),
                'request_id' => $requestId,
                'payload' => $payload,
            ]);

            $this->httpClient->post('/api/v3/ai_evaluation/evaluation_callback', [
                'json' => $payload,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Connection' => 'close',
                ]
            ]);

            $this->logger->info('Данные успешно отправлены в Qolio Backend', [
                'communication_id' => $communication->getId()->toString(),
                'request_id' => $requestId,
                'endpoint' => '/api/v3/ai_evaluation/evaluation_callback',
            ]);

            $interactionId = $payload['source_metadata']['interaction_id'];
            $analyzeJobId = $payload['source_metadata']['analyze_job_id'];

            $this->httpClient->post($this->workerCallbackUrl, [
                'json' => [
                    'status' => $communication->getReason(),
                    'interaction_id' => $interactionId,
                    'job_id' => $analyzeJobId,
                ],
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Connection' => 'close',
                ]
            ]);
            $this->logger->info('Данные успешно отправлены в workerCallbackUrl', [
                'status' => $communication->getReason(),
                'interaction_id' => $interactionId,
                'job_id' => $analyzeJobId,
                'request_id' => $requestId
            ]);

            $this->communicationWorkflow->apply($communication, CommunicationTransition::QOLIO_NOTIFICATION_SUCCEEDED->value);
            $this->databaseService->save($communication);
        } catch (\Exception $e) {
            $requestId = $aiResponseDto->source_metadata['request_id'] ?? 'unknown';
            $this->logger->error('Ошибка при отправке в Qolio Backend', [
                'communication_id' => $communication->getId()->toString(),
                'request_id' => $requestId,
                'error' => $e->getMessage(),
            ]);

            $this->communicationWorkflow->apply($communication, CommunicationTransition::QOLIO_NOTIFICATION_FAILED->value);
            $this->databaseService->save($communication);
        }

        $validationJob = $this->validationJobRepository->find($communication->getValidationJobId());

        if ($this->isValidationJobProcessingCompleted($validationJob)) {
            $validationJob->setStatus(ValidationJobStatus::FINISHED->value);
            $this->databaseService->save($validationJob);
        }
    }

    private function isValidationJobProcessingCompleted(ValidationJob $validationJob): bool
    {
        $communications = $this->communicationRepository->findBy(['validation_job_id' => $validationJob->getId()]);
        $finalStatuses = CommunicationStatus::communicationProcessingFinalStatuses();

        foreach ($communications as $communication) {
            $marking = $this->communicationWorkflow->getMarking($communication);
            $communicationStatus = array_key_first($marking->getPlaces());

            if (!in_array($communicationStatus, $finalStatuses)) {
                return false;
            }
        }

        return true;
    }

    private function aggregateCriteriaResponses(array $criteria, Communication $communication): array
    {
        $aggregatedMessage = [];
        $sourceMetadata = null;
        $totalAnswersQ = 0;
        $naAnswersQ = 0;
        $totalAnswersF = 0;
        $naAnswersF = 0;

        foreach ($criteria as $index => $criterion) {
            $marking = $this->criterionWorkflow->getMarking($criterion);
            $criterionStatus = array_key_first($marking->getPlaces());

            $usedForScoring = $criterionStatus === CriterionStatus::VALIDATION_SUCCEEDED->value;
            $aiResponseDto = AIResponseValidation::fromData($criterion->getAiResponse());

            if ($sourceMetadata === null && isset($aiResponseDto->source_metadata)) {
                $requestId = $aiResponseDto->source_metadata['request_id'] ?? '-';
                if ($requestId !== '-' && !empty($requestId)) {
                    $sourceMetadata = $aiResponseDto->source_metadata;
                }
            }

            $messageKey = $criterion->getPromptId() ?? 'unknown_prompt';
            $isCustomField = str_starts_with($messageKey, 'f_');

            $answer = $this->extractAnswerFromMessage($aiResponseDto->message ?? []);

            if ($isCustomField) {
                $totalAnswersF++;

                if (($answer === 'N/A') || ($answer === 'na')) {
                    $naAnswersF++;
                }

                $aggregatedMessage[$messageKey] = [
                    'answer' => $answer,
                    'used_for_scoring' => $usedForScoring
                ];
            } else {
                $totalAnswersQ++;

                if (($answer === 'N/A') || ($answer === 'na')) {
                    $naAnswersQ++;
                }

                $aggregatedMessage[$messageKey] = [
                    'answer' => $answer,
                    'comment' => $this->extractCommentFromMessage($aiResponseDto->message ?? []),
                    'used_for_scoring' => $usedForScoring
                ];
            }
        } 

        if (($totalAnswersQ > 0 && $totalAnswersQ === $naAnswersQ) && ($totalAnswersF > 0 && $totalAnswersF === $naAnswersF)) {
            $communication->setReason(self::COMMUNICATION_STATUS_AI_EVALUATION_FAILED);
            $this->databaseService->save($communication);
        }

        return [
            'aggregatedMessage' => $aggregatedMessage,
            'sourceMetadata' => $sourceMetadata,
        ];
    }

    private function extractAnswerFromMessage(array $message): string
    {
        if (empty($message)) {
            return 'N/A';
        }

        $firstKey = array_key_first($message);
        if ($firstKey && isset($message[$firstKey]['answer'])) {
            return (string) $message[$firstKey]['answer'];
        }

        return 'N/A';
    }

    private function extractCommentFromMessage(array $message): string
    {
        if (empty($message)) {
            return 'N/A';
        }

        $firstKey = array_key_first($message);
        if ($firstKey && isset($message[$firstKey]['comment'])) {
            return (string) $message[$firstKey]['comment'];
        }

        return 'N/A';
    }

    private function checkAllCriteriaValidationFailed(array $criteria, Communication $communication): void
    {
        $allNa = true;

        foreach ($criteria as $criterion) {
            $result = $criterion->getResult();
            if ($result !== 'N/A') {
                $allNa = false;
                break;
            }
        }

        if ($allNa) {
            $this->logger->info('Все критерии имеют result = N/A, устанавливаем reason = validation_error', [
                'communication_id' => $communication->getId()->toString(),
                'criteria_count' => count($criteria),
            ]);

            $communication->setReason(self::COMMUNICATION_STATUS_VALIDATION_ERROR);
            $this->databaseService->save($communication);
        }
    }

    private function sendErrorStatus(Communication $communication, array $criteria): void
    {
        $sourceMetadata = null;
        foreach ($criteria as $criterion) {
            $aiResponse = $criterion->getAiResponse();
            if ($aiResponse && isset($aiResponse['source_metadata'])) {
                $sourceMetadata = $aiResponse['source_metadata'];
                break;
            }
        }

        $requestId = $sourceMetadata['request_id'];

        $payload = [
            'status' => $communication->getReason(),
            'source_metadata' => $sourceMetadata,
        ];

        $this->logger->info('Отправка упрощенного payload с ошибочным статусом', [
            'communication_id' => $communication->getId()->toString(),
            'request_id' => $requestId,
            'status' => $communication->getReason(),
            'payload' => $payload,
        ]);

        try {
            $this->httpClient->post(getenv('EVALUATION_CALLBACK_ENDPOINT'), [
                'json' => $payload,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Connection' => 'close',
                ]
            ]);

            $this->logger->info('Упрощенные данные успешно отправлены в Qolio Backend', [
                'communication_id' => $communication->getId()->toString(),
                'request_id' => $requestId,
                'status' => $communication->getReason(),
                'endpoint' => getenv('EVALUATION_CALLBACK_ENDPOINT'),
            ]);

            $interactionId = $payload['source_metadata']['interaction_id'];
            $analyzeJobId = $payload['source_metadata']['analyze_job_id'];

            $this->httpClient->post($this->workerCallbackUrl, [
                'json' => [
                    'status' => $communication->getReason(),
                    'interaction_id' => $interactionId,
                    'job_id' => $analyzeJobId,
                ],
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Connection' => 'close',
                ]
            ]);
            $this->logger->info('Данные успешно отправлены в workerCallbackUrl', [
                'status' => $communication->getReason(),
                'interaction_id' => $interactionId,
                'job_id' => $analyzeJobId,
                'request_id' => $requestId,
            ]);
        
        } catch (\Exception $e) {
            $this->logger->error('Ошибка при отправке упрощенного payload в Qolio Backend', [
                'communication_id' => $communication->getId()->toString(),
                'request_id' => $requestId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}