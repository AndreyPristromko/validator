<?php

namespace App\Thread\Infrastructure\Messaging\EventListener;

use App\Thread\Application\Service\QolioBackendNotifierService;
use App\Thread\Domain\Entity\Communication;
use Symfony\Component\Workflow\Event\Event;

class NotifyQolioEventListener
{
    public function __construct(
        private readonly QolioBackendNotifierService $qolioBackendNotifierService,
    )
    {

    }

    public function onNotifyQolioProcess(Event $event): void
    {
        $subject = $event->getSubject();

        if ($subject instanceof Communication) {
            $this->qolioBackendNotifierService->notify($subject);
        }
    }
}