<?php

namespace App\Thread\Infrastructure\Messaging\EventListener;

use App\Thread\Application\Service\AI\AISubmissionService;
use App\Infrastructure\Logging\ContextualLoggerService;
use App\Thread\Domain\Entity\Communication;
use Symfony\Component\Workflow\Event\Event;

class AISubmissionEventListener
{
    public function __construct(
        private readonly AISubmissionService $aiSubmissionService,
        private readonly ContextualLoggerService $logger,
    )
    {

    }

    public function onStartAiSubmissionProcess(Event $event): void
    {
        $this->logger->logOperationStart('ai_submission_event', [
            'event_type' => 'workflow_transition',
            'transition_name' => $event->getTransition()->getName(),
            'subject_class' => get_class($event->getSubject()),
            'workflow_name' => $event->getWorkflow()->getName()
        ]);

        $subject = $event->getSubject();

        if ($subject instanceof Communication) {
            $this->logger->info('Обработка коммуникации для отправки в AI', [
                'communication_id' => $subject->getId()->toString(),
                'current_status' => $subject->getStatus()
            ]);
            
            try {
                $this->aiSubmissionService->submitToAI($subject, $event->getContext());
                
                $this->logger->logOperationEnd('ai_submission_event', [
                    'communication_id' => $subject->getId()->toString(),
                    'result' => 'success'
                ]);
            } catch (\Exception $e) {
                $this->logger->logException($e, 'ai_submission_event', [
                    'communication_id' => $subject->getId()->toString()
                ]);
                throw $e;
            }
        } else {
            $this->logger->warning('Объект события не является Communication', [
                'subject_class' => get_class($subject),
                'expected_class' => Communication::class
            ]);
        }
    }
}