<?php

namespace App\Thread\Application\Service\Messaging;

use App\Thread\Application\Messaging\ProcessCommunicationMessage;
use App\Infrastructure\Logging\ContextualLoggerService;
use App\Infrastructure\Logging\RequestIdService;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class ProcessCommunicationMessageService
{
    public function __construct(
        private readonly MessageBusInterface $messageBus,
        private readonly ContextualLoggerService $logger,
        private readonly RequestIdService $requestIdService,
        private readonly RequestStack $requestStack,
    )
    {

    }

    public function message(string $communicationId, ?array $metadata = null): void
    {
        $this->logger->logOperationStart('dispatch_communication_message', [
            'communication_id' => $communicationId
        ]);

        try {
            if ($request = $this->requestStack->getCurrentRequest()) {
                $this->logger->info('Got headers from request stack', [
                    'headers' => $request->headers->all()
                ]);
                $delayKey = $request->headers->get('X-Delay-Key');
            } else {
                $delayKey = $metadata['x_delay_key'] ?? null;
            }

            $message = new ProcessCommunicationMessage(
                $communicationId,
                $metadata,
                $this->requestIdService->getRequestId(),
                $delayKey
            );
            $this->messageBus->dispatch($message);

            $this->logger->logMessageSent(
                'ProcessCommunication',
                [
                    'communication_id' => $communicationId,
                    'message_class' => get_class($message),
                    'has_delay_key' => !empty($delayKey),
                    'delay_key_source' => $delayKey ? ($request ? 'request_header' : 'env_var') : 'missing',
                ]
            );

            $this->logger->logOperationEnd('dispatch_communication_message', [
                'communication_id' => $communicationId,
                'result' => 'success'
            ]);
        } catch (\Exception $e) {
            $this->logger->logException($e, 'dispatch_communication_message', [
                'communication_id' => $communicationId
            ]);
            throw $e;
        }

//        switch ($communication->getPlan()) {
//            // Условное обозначение приоритетного тарифа организации
//            case 'VIP':
//                $this->messageBus->dispatch(new ProcessPriorityCommunicationMessage($communicationId->toString()));
//                break;
//            default:
//                $this->messageBus->dispatch(new ProcessCommunicationMessage($communicationId->toString()));
//                break;
//        }
    }
}