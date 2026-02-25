<?php

namespace App\Thread\Application\Service\AI;

use App\Infrastructure\Logging\ContextualLoggerService;
use App\Thread\Application\DTO\AIAnalysis\AIResponseValidation;
use App\Thread\Domain\Constant\CriterionStatus;
use App\Thread\Domain\Constant\CriterionTransition;
use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Entity\Criterion;
use App\Thread\Domain\Repository\CriterionRepository;
use App\Thread\Domain\Repository\CommunicationRepository;
use App\Thread\Domain\Repository\ValidationJobRepository;
use App\Thread\Domain\Service\DatabaseService;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Workflow\WorkflowInterface;

class AIResultValidationService
{
    public function __construct(
        private readonly WorkflowInterface $workflow,
        private readonly CriterionRepository $criterionRepository,
        private readonly CommunicationRepository $communicationRepository,
        private readonly ValidationJobRepository $validationJobRepository,
        private readonly ContextualLoggerService $logger,
        private readonly ValidatorInterface $validator,
        private readonly DatabaseService $databaseService,
    )
    {

    }

    public function validateCriterion(array $criteria)
    {
        $changedCriteria = [];

        $rules = null;
        $firstCriterion = $criteria[0];
        $communicationId = $firstCriterion->getCommunicationId();
        $communication = $this->communicationRepository->find($communicationId);
        $validationJobId = $communication->getValidationJobId();
        if ($validationJobId) {
            $validationJob = $this->validationJobRepository->find($validationJobId);
            if ($validationJob) {
                $rules = $validationJob->getRules();
            }
        }

        foreach ($criteria as $criterion) {
            try {
                $aiResponse = $criterion->getAiResponse();
                $dto = AIResponseValidation::fromData($aiResponse);
                $requestId = $dto->source_metadata['request_id'] ?? 'unknown';
                $promptId = $criterion->getPromptId();

                $this->logger->logOperationStart('валидация_критерия', [
                    'prompt_id' => $promptId,
                    'communication_id' => $criterion->getCommunicationId()->toString(),
                    'request_id' => $requestId,
                ]);

                $marking = $this->workflow->getMarking($criterion);
                $criterionStatus = array_key_first($marking->getPlaces());

                switch ($criterionStatus) {
                    case CriterionStatus::AI_VALIDATED->value:
                    case CriterionStatus::AI_FAILED->value:
                        $this->validateAnalysisResult($criterion, $changedCriteria, $rules);
                        break;
                    case CriterionStatus::SUBMISSION_INITIATION_FAILED->value:
                        // TODO ретрай-логика, снова отпраляем запрос на анализ критерия
                        break;
                    default:
                        $this->logger->warning('Критерий в неожиданном статусе', [
                            'prompt_id' => $promptId,
                            'status' => $criterionStatus,
                            'request_id' => $requestId,
                        ]);
                        break;
                }

                $this->logger->logOperationEnd('валидация_критерия', [
                    'prompt_id' => $promptId,
                    'communication_id' => $criterion->getCommunicationId()->toString(),
                    'request_id' => $requestId,
                    'result' => 'success',
                ]);
            } catch (\Exception $e) {
                $promptId = $criterion->getPromptId() ?? 'unknown';
                $this->logger->error('Критическая ошибка при валидации критерия', [
                    'prompt_id' => $promptId,
                    'communication_id' => $criterion->getCommunicationId()->toString(),
                    'error_message' => $e->getMessage(),
                    'error_trace' => $e->getTraceAsString(),
                ]);
                continue;
            }
        }

        if (!empty($changedCriteria)) {
            $this->databaseService->saveAll($changedCriteria);
        }
    }

    public function aggregateCriterion(array $criteria)
    {
        $changedCriteria = [];

        foreach ($criteria as $criterion) {
            try {
                $aiResponse = $criterion->getAiResponse();
                $dto = AIResponseValidation::fromData($aiResponse);
                $requestId = $dto->source_metadata['request_id'] ?? 'unknown';
                $promptId = $criterion->getPromptId();
                
                $marking = $this->workflow->getMarking($criterion);
                $criterionStatus = array_key_first($marking->getPlaces());

                if (in_array($criterionStatus, array_map(fn($status) => $status->value, CriterionStatus::validationErrorStatuses()))) {
                    $this->logger->info('Критерий имеет статус ошибки, устанавливаем результат N/A', [
                        'prompt_id' => $promptId,
                        'status' => $criterionStatus,
                        'request_id' => $requestId,
                    ]);

                    $criterion->setResult('N/A');
                    $changedCriteria[] = $criterion;
                } elseif ($criterionStatus === CriterionStatus::VALIDATION_SUCCEEDED->value) {
                    $this->logger->info('Критерий успешно валидирован, устанавливаем результат SUCCESS', [
                        'prompt_id' => $promptId,
                        'status' => $criterionStatus,
                        'request_id' => $requestId,
                    ]);

                    $criterion->setResult('SUCCESS');
                    $changedCriteria[] = $criterion;
                }
            } catch (\Exception $e) {
                $promptId = $criterion->getPromptId() ?? 'unknown';
                $this->logger->error('Ошибка при агрегации критерия', [
                    'prompt_id' => $promptId,
                    'communication_id' => $criterion->getCommunicationId()->toString(),
                    'error' => $e->getMessage(),
                    'error_trace' => $e->getTraceAsString(),
                ]);
                continue;
            }
        }

        if (!empty($changedCriteria)) {
            $this->databaseService->saveAll($changedCriteria);
        }
    }

    private function validateAnalysisResult(Criterion $criterion, array &$changedCriteria = [], ?array $rules = null): void
    {
        $aiResponse = $criterion->getAiResponse();
        $dto = AIResponseValidation::fromData($aiResponse);
        $requestId = $dto->source_metadata['request_id'] ?? 'unknown';
        $promptId = $criterion->getPromptId();

        // Проверяем текущий статус критерия
        $marking = $this->workflow->getMarking($criterion);
        $currentStatus = array_key_first($marking->getPlaces());
        $isAiFailed = $currentStatus === CriterionStatus::AI_FAILED->value;

        $errors = $this->validator->validate($dto);

        // FORMAT ERROR
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getPropertyPath() . ': ' . $error->getMessage();
            }

            $this->logger->error('Ошибка формата AI ответа: ' . implode(', ', $errorMessages), [
                'prompt_id' => $promptId,
                'request_id' => $requestId,
            ]);
            
            if ($isAiFailed) {
                $criterion->setStatus(CriterionStatus::VALIDATION_FAILED_FORMAT->value);
            } else {
                $this->workflow->apply($criterion, CriterionTransition::VALIDATION_AI_RESPONSE_FORMAT_ERROR->value);
            }
            $changedCriteria[] = $criterion;
            return;
        }
        
        // LOGIC ERROR
        $answerRules = null;
        if ($rules && isset($rules['answer_rules']) && isset($rules['answer_rules'][$promptId])) {
            $answerRules = $rules['answer_rules'][$promptId];
        }
        $questionData = $dto->message[$promptId];
        $isQuestionField = str_starts_with($promptId, 'q_');
        
        $answer = $questionData['answer'];

        if (is_string($answer) && ($answer === '' || $answer === 'na')) {
            $this->logger->error('Ошибка валидации: пустой ответ или na', [
                'prompt_id' => $promptId,
                'request_id' => $requestId,
                'answer' => $answer,
            ]);
            
            if ($isAiFailed) {
                $criterion->setStatus(CriterionStatus::VALIDATION_FAILED_LOGIC->value);
            } else {
                $this->workflow->apply($criterion, CriterionTransition::VALIDATION_AI_RESPONSE_LOGIC_ERROR->value);
            }
            $this->databaseService->persist($criterion);
            $changedCriteria[] = $criterion;
            return;
        }
        
        if ($answerRules) {
            $answerTypeRule = $answerRules['type'];
            $answerValueRule = $answerRules['value'];
            
            $isValid = match ($answerTypeRule) {
                'scale' => $this->validateScaleChoice($answer, $answerValueRule),
                'string' => $this->validateString($answer),
                'option', 'boolean' => $this->validateTextChoice($answer, $answerValueRule),
                'text' => true,
                'integer' => $this->validateInteger($answer),
                'select' => $this->validateSelectChoice($answer, $answerValueRule),
                'multi_select' => $this->validateMultiSelectChoice($answer, $answerValueRule),
                default => false,
            };
            
            if (!$isValid) {
                $this->logger->error('Ошибка валидации AI ответа по правилам', [
                    'prompt_id' => $promptId,
                    'answer' => $answer,
                    'rule_type' => $answerTypeRule,
                    'rule_value' => $answerValueRule,
                    'request_id' => $requestId,
                ]);
                
                $this->workflow->apply($criterion, CriterionTransition::VALIDATION_AI_RESPONSE_LOGIC_ERROR->value);
                $this->databaseService->persist($criterion);
                $changedCriteria[] = $criterion;
                return;
            }
        }

        if ($isQuestionField) {
            if (!isset($questionData['comment'])) {
                $this->logger->error('Ошибка валидации: отсутствует ключ comment', [
                    'prompt_id' => $promptId,
                    'request_id' => $requestId,
                ]);
                
                if ($isAiFailed) {
                    $criterion->setStatus(CriterionStatus::VALIDATION_FAILED_LOGIC->value);
                } else {
                    $this->workflow->apply($criterion, CriterionTransition::VALIDATION_AI_RESPONSE_LOGIC_ERROR->value);
                }
                $this->databaseService->persist($criterion);
                $changedCriteria[] = $criterion;
                return;
            }

            $comment = $questionData['comment'];
            if (!is_string($comment) || trim($comment) === '') {
                $this->logger->error('Ошибка валидации comment: должен быть непустой строкой', [
                    'prompt_id' => $promptId,
                    'comment_type' => gettype($comment),
                    'request_id' => $requestId,
                ]);
                
                if ($isAiFailed) {
                    $criterion->setStatus(CriterionStatus::VALIDATION_FAILED_LOGIC->value);
                } else {
                    $this->workflow->apply($criterion, CriterionTransition::VALIDATION_AI_RESPONSE_LOGIC_ERROR->value);
                }
                $this->databaseService->persist($criterion);
                $changedCriteria[] = $criterion;
                return;
            }
        }
        
        // SUCCESS
        $this->workflow->apply($criterion, CriterionTransition::VALIDATION_AI_RESPONSE_SUCCESS->value);
        $this->databaseService->persist($criterion);
        $changedCriteria[] = $criterion;
    }

    public function isCommunicationValidationCompleted(Communication $communication): bool
    {
        $criteria = $this->criterionRepository->findBy([
            'communication_id' => $communication->getId()->__tostring()
        ]);

        foreach ($criteria as $criterion) {
            $marking = $this->workflow->getMarking($criterion);

            $criterionStatus = array_key_first($marking->getPlaces());

            if (!in_array($criterionStatus, array_map(fn($status) => $status->value, CriterionStatus::validationFinalStatuses()))) {
                return false;
            }
        }

        return true;
    }

    private function validateScaleChoice(mixed $answer, string $answerValueRule): bool
    {
        if (!is_numeric($answer)) {
            return false;
        }
        
        $answerValueRule = str_replace(' ', '', $answerValueRule);
        $values = explode(',', $answerValueRule);
        
        $answerFloat = (float)$answer;
        
        foreach ($values as $value) {
            if ((float)$value === $answerFloat) {
                return true;
            }
        }
        
        return false;
    }
    
    private function validateString(mixed $answer): bool
    {
        return is_string($answer);
    }
    
    private function validateInteger(mixed $answer): bool
    {
        return is_numeric($answer) && is_int((int)$answer);
    }
    
    private function validateTextChoice(mixed $answer, string $answerValueRule): bool
    {
        if (!is_string($answer) || empty($answer)) {
            return false;
        }
        
        $elements = array_map(function($value) {
            return mb_strtolower(trim($value), 'UTF-8');
        }, explode(',', $answerValueRule));
        
        $answerLower = mb_strtolower($answer, 'UTF-8');
        
        return in_array($answerLower, $elements);
    }

    private function validateSelectChoice(mixed $answer, string $answerValueRule): bool
    {
        if (!is_string($answer) || empty($answer)) {
            return false;
        }

        $allowed = array_map(function($v) {
            return mb_strtolower(trim($v), 'UTF-8');
        }, explode(',', $answerValueRule));

        $answerLower = mb_strtolower(trim($answer), 'UTF-8');
        return in_array($answerLower, $allowed, true);
    }

    private function validateMultiSelectChoice(mixed $answer, string $answerValueRule): bool
    {
        if (!is_string($answer) || empty($answer)) {
            return false;
        }

        $allowed = array_map(function($v) {
            return mb_strtolower(trim($v), 'UTF-8');
        }, explode(',', $answerValueRule));

        $answers = array_map(function($v) {
            return mb_strtolower(trim($v), 'UTF-8');
        }, explode(',', $answer));

        foreach ($answers as $ans) {
            if (!in_array($ans, $allowed, true)) {
                return false;
            }
        }
        return true;
    }
}