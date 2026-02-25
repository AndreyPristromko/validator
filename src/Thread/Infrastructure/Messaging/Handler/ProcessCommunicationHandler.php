<?php

namespace App\Thread\Infrastructure\Messaging\Handler;

use App\Thread\Application\Messaging\ProcessCommunicationMessageInterface;
use App\Thread\Application\Service\AI\AIResultValidationService;
use App\Thread\Application\Service\SummarizeContextService;
use App\Infrastructure\Logging\ContextualLoggerService;
use App\Infrastructure\Logging\RequestIdService;
use App\Thread\Domain\Constant\CommunicationStatus;
use App\Thread\Domain\Constant\CommunicationTransition;
use App\Thread\Domain\Constant\CriterionStatus;
use App\Thread\Domain\Constant\CriterionTransition;
use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Entity\Criterion;
use App\Thread\Domain\Repository\CommunicationRepository;
use App\Thread\Domain\Repository\CriterionRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Workflow\WorkflowInterface;

#[AsMessageHandler]
class ProcessCommunicationHandler
{
    public function __construct(
        private readonly WorkflowInterface $communicationWorkflow,
        private readonly WorkflowInterface $criterionWorkflow,
        private readonly CommunicationRepository $communicationRepository,
        private readonly CriterionRepository $criterionRepository,
        private readonly AIResultValidationService $aiResultValidationService,
        private readonly ContextualLoggerService $logger,
        private readonly RequestIdService $requestIdService,
        private readonly SummarizeContextService $contextService,
    )
    {

    }

    public function __invoke(ProcessCommunicationMessageInterface $message): void
    {
        // Устанавливаем request_id из сообщения для поддержания трассировки
        $requestId = $message->getRequestId();
        if ($requestId) {
            $this->requestIdService->setRequestId($requestId);
        } else {
            // Генерируем новый request_id если не передан
            $requestId = $this->requestIdService->generateRequestId();
        }

        // Устанавливаем x-delay-key в контекст для использования в других сервисах
        $delayKey = $message->getDelayKey();
        $this->contextService->setDelayKey($delayKey);
        
        $communicationId = $message->getCommunicationId();
        
        $this->logger->logOperationStart('process_communication_message', [
            'communication_id' => $communicationId->toString(),
            'message_class' => get_class($message),
            'original_request_id' => $requestId,
            'has_delay_key' => !empty($delayKey)
        ]);

        $this->logger->logMessageReceived(
            'ProcessCommunication',
            [
                'communication_id' => $communicationId->toString()
            ]
        );

        $communication = $this->communicationRepository->find($communicationId);
        
        if (!$communication) {
            $this->logger->error('Communication не найдена', [
                'communication_id' => $communicationId->toString(),
                'operation' => 'process_communication_message'
            ]);
            return;
        }

        $this->logger->info('Communication найдена, проверка статуса', [
            'communication_id' => $communicationId->toString(),
            'current_status' => $communication->getStatus()
        ]);

        $criteria = $this->criterionRepository->findBy([
            'communication_id' => $communication->getId()
        ]);

        $this->logger->info('Найдены критерии для обработки', [
            'communication_id' => $communicationId->toString(),
            'criteria_count' => count($criteria)
        ]);

        if ($this->communicationWorkflow->getMarking($communication)->has(CommunicationStatus::PENDING_AI_SUBMISSION->value)) {
            $this->logger->info('Обработка статуса PENDING_AI_SUBMISSION', [
                'communication_id' => $communicationId->toString(),
                'criteria_to_process' => count($criteria)
            ]);
            
            $this->processCriteriaBatch($criteria, $communication, $message->getMetadata());

        } elseif ($this->communicationWorkflow->getMarking($communication)->has(CommunicationStatus::VALIDATING_RESULTS->value)) {
            $this->aiResultValidationService->validateCriterion($criteria);

            if ($this->aiResultValidationService->isCommunicationValidationCompleted($communication)) {
                $this->communicationWorkflow->apply($communication, CommunicationTransition::ALL_CRITERIA_VALIDATED->value);
                $this->aiResultValidationService->aggregateCriterion($criteria);

                $this->communicationWorkflow->apply($communication, CommunicationTransition::PREPARE_FOR_QOLIO_NOTIFICATION->value);
            }
        } elseif ($this->communicationWorkflow->getMarking($communication)->has(CommunicationStatus::AGGREGATING_RESULTS->value)) {
            $this->communicationWorkflow->apply($communication, CommunicationTransition::PREPARE_FOR_QOLIO_NOTIFICATION->value);
        } else {
            $this->logger->warning('Неизвестный статус коммуникации', [
                'communication_id' => $communicationId->toString(),
                'current_status' => $communication->getStatus(),
                'available_transitions' => array_map(
                    fn($transition) => $transition->getName(),
                    $this->communicationWorkflow->getEnabledTransitions($communication)
                )
            ]);
        }
        
        $this->logger->logOperationEnd('process_communication_message', [
            'communication_id' => $communicationId->toString(),
            'final_status' => $communication->getStatus(),
            'result' => 'success'
        ]);
    }

    /**
     * Обрабатывает критерии батчами для оптимизации производительности
     * 
     * @param Criterion[] $criteria
     * @param \Ramsey\Uuid\UuidInterface $communicationId
     */
    private function processCriteriaBatch(array $criteria, Communication $communication, ?array $metadata): void
    {
        $processedCriteria = 0;
        $pendingCriteria = [];
        
        // Фильтруем критерии, которые нужно обработать
        foreach ($criteria as $criterion) {
            if ($this->criterionWorkflow->getMarking($criterion)->has(CriterionStatus::PENDING_AI_SUBMISSION->value)) {
                $pendingCriteria[] = $criterion;
            }
        }

        // Обрабатываем отфильтрованные критерии
        foreach ($pendingCriteria as $criterion) {
            $this->logger->info('Применение перехода START_AI_SUBMISSION_PROCESS', [
                'communication_id' => $communication->getId()->toString(),
                'criterion_id' => $criterion->getId()->toString(),
                'current_criterion_status' => $criterion->getStatus()
            ]);

            $this->logger->logStateChange(
                'Criterion ' . $criterion->getId()->toString(),
                CriterionStatus::PENDING_AI_SUBMISSION->value,
                CriterionStatus::SUBMISSION_TO_AI_IN_PROGRESS->value,
                [
                    'transition' => CriterionTransition::START_AI_SUBMISSION_PROCESS->value
                ]
            );

            $this->criterionWorkflow->apply($criterion, CriterionTransition::START_AI_SUBMISSION_PROCESS->value);
            $processedCriteria++;
        }

        $this->communicationWorkflow->apply(
            $communication, 
            CommunicationTransition::START_AI_SUBMISSION_PROCESS->value,
            $metadata ?? []
        );

        $this->logger->info('Обработка AWAITING_AI_COMPLETION завершена', [
            'communication_id' => $communication->getId()->toString(),
            'processed_criteria' => $processedCriteria,
            'total_criteria' => count($criteria),
            'pending_criteria' => count($pendingCriteria)
        ]);
    }
}
