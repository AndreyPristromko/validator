<?php

declare(strict_types=1);

namespace App\Thread\Application\Service;

use App\Thread\Application\DTO\JobInitialize\JobInitializeRequest;
use App\Thread\Application\Service\EntityApplication\EntityApplicationInterface;
use App\Thread\Application\Service\Messaging\ProcessCommunicationMessageService;
use App\Infrastructure\Logging\ContextualLoggerService;
use App\Infrastructure\Logging\RequestIdService;
use App\Thread\Domain\Constant\CommunicationStatus;
use App\Thread\Domain\Constant\CommunicationTransition;
use App\Thread\Domain\Entity\ValidationJob;
use App\Thread\Domain\Service\DatabaseService;
use Symfony\Component\Workflow\WorkflowInterface;
use Throwable;

class JobInitializationService
{
    public function __construct(
        private readonly WorkflowInterface $workflow,
        private readonly EntityApplicationInterface $validationJobService,
        private readonly EntityApplicationInterface $communicationService,
        private readonly EntityApplicationInterface $criterionService,
        private readonly ProcessCommunicationMessageService $processCommunicationMessageService,
        private readonly ContextualLoggerService $logger,
        private readonly RequestIdService $requestIdService,
        private readonly DatabaseService $databaseService,
    ) {
    }

    /**
     * Создание заполненных сущностей ValidationJob, Communication и Criterion,
     * простановка статусов готовности отправки в AI,
     * отправка коммуникаций и критериев в очередь
     * @throws Throwable
     */
    public function initialize(JobInitializeRequest $request, ?string $backendUrl): ValidationJob
    {
        $this->logger->logOperationStart('job_initialization', [
            'communications_count' => count($request->getCommunications())
        ]);
        
        $processedCommunications = 0;
        $totalCriteria = 0;
        
        try {
            $validationJob = $this->validationJobService->create($request->getRules());

            $this->logger->info('ValidationJob создан', [
                'validation_job_id' => $validationJob->getId(),
                'job_status' => $validationJob->getStatus(),
                'rules_included' => $request->getRules() !== null
            ]);

            foreach ($request->getCommunications() as $communicationIndex => $communication) {
                $this->logger->info('Начало обработки коммуникации', [
                    'validation_job_id' => $validationJob->getId(),
                    'communication_index' => $communicationIndex,
                    'criteria_count' => count($communication->criteria ?? [])
                ]);

                try {
                    $result = $this->databaseService->executeInTransaction(function() use ($communication, $validationJob, $communicationIndex, &$totalCriteria) {
                        $communicationEntity = $this->communicationService->create($communication, $validationJob->getId());

                        $this->logger->info('Communication создана', [
                            'communication_id' => $communicationEntity->getId(),
                            'validation_job_id' => $validationJob->getId(),
                            'assistant_id' => $communicationEntity->getAssistantId(),
                            'analyze_job_id' => $communicationEntity->getAnalyzeJobId()->toString()
                        ]);

                        $this->logger->logStateChange(
                            'Communication ' . $communicationEntity->getId()->toString(),
                            CommunicationStatus::PENDING_CREATION->value,
                            CommunicationStatus::INITIALIZING_CRITERIA->value,
                            [
                                'transition' => CommunicationTransition::PROCESS_INITIAL_COMMUNICATION->value,
                                'validation_job_id' => $validationJob->getId()
                            ]
                        );

                        $this->workflow->apply(
                            $communicationEntity,
                            CommunicationTransition::PROCESS_INITIAL_COMMUNICATION->value
                        );

                        $criteriaProcessed = 0;
                        foreach ($communication->criteria as $criterionIndex => $criterion) {
                            $criterionEntity = $this->criterionService->create($criterion, $communicationEntity->getId());

                            $this->logger->info('Criterion создан', [
                                'criterion_id' => $criterionEntity->getId(),
                                'communication_id' => $communicationEntity->getId(),
                                'criterion_index' => $criterionIndex,
                                'system_prompt_preview' => substr($communicationEntity->getSystemPrompt() ?: '', 0, 100)
                            ]);

                            $this->databaseService->persist($criterionEntity);
                            $criteriaProcessed++;
                            $totalCriteria++;
                        }

                        $this->logger->logStateChange(
                            'Communication ' . $communicationEntity->getId()->toString(),
                            CommunicationStatus::INITIALIZING_CRITERIA->value,
                            CommunicationStatus::AWAITING_AI_COMPLETION->value,
                            [
                                'transition' => CommunicationTransition::FINISH_CRITERIA_INITIALIZATION->value,
                                'criteria_created' => $criteriaProcessed
                            ]
                        );

                        $this->workflow->apply(
                            $communicationEntity,
                            CommunicationTransition::FINISH_CRITERIA_INITIALIZATION->value
                        );

                        $this->databaseService->save($communicationEntity);
                        
                        return [$communicationEntity, $criteriaProcessed];
                    });

                    [$communicationEntity, $criteriaProcessed] = $result;

                    $this->logger->info('Communication и критерии сохранены в БД', [
                        'communication_id' => $communicationEntity->getId(),
                        'criteria_count' => $criteriaProcessed
                    ]);

                    $communicationId = $communicationEntity->getId()->toString();
                    $metadata = $request->getMetadata();
                    $metadata['interaction_id'] = $communication->interaction_id;
                    $metadata['backend_url'] = $backendUrl;
                    $this->processCommunicationMessageService->message($communicationId, $metadata);

                    $this->logger->logMessageSent(
                        'ProcessCommunication',
                        [
                            'communication_id' => $communicationEntity->getId(),
                            'queue_name' => 'process_communication'
                        ]
                    );

                    $processedCommunications++;

                } catch (Throwable $e) {
                    $this->logger->logException($e, 'communication_processing', [
                        'validation_job_id' => $validationJob->getId(),
                        'communication_index' => $communicationIndex,
                        'processed_communications' => $processedCommunications
                    ]);
                    
                    throw $e;
                }
            }
            
            $this->logger->logOperationEnd('job_initialization', [
                'validation_job_id' => $validationJob->getId(),
                'processed_communications' => $processedCommunications,
                'total_criteria' => $totalCriteria,
                'result' => 'success'
            ]);
            
            return $validationJob;
        } catch (Throwable $e) {
            $this->logger->logException($e, 'job_initialization', [
                'processed_communications' => $processedCommunications,
                'total_criteria' => $totalCriteria
            ]);
            
            throw $e;
        }
    }
}
