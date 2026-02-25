<?php

namespace App\Thread\Application\Service\Messaging;

use App\Thread\Application\Messaging\InitValidationJobMessage;
use App\Infrastructure\Logging\ContextualLoggerService;
use App\Infrastructure\Logging\RequestIdService;
use Symfony\Component\Messenger\MessageBusInterface;

class InitValidationJobMessageService
{
    public function __construct(
        private readonly MessageBusInterface $messageBus,
        private readonly ContextualLoggerService $logger,
        private readonly RequestIdService $requestIdService,
    ) {
    }

    /**
     * Отправляет сообщение инициализации validation job в очередь для асинхронной обработки
     */
    public function sendMessage(string $content, ?string $delayKey, ?string $backendUrl): void
    {
        $this->logger->logOperationStart('dispatch_init_validation_job_message', [
            'content_length' => strlen($content)
        ]);

        try {
            $message = new InitValidationJobMessage(
                $content, 
                $this->requestIdService->getRequestId(),
                $delayKey,
                $backendUrl
            );
            
            $this->messageBus->dispatch($message);
            
            $this->logger->logMessageSent(
                'InitValidationJob',
                [
                    'message_class' => get_class($message),
                    'content_preview' => substr($content, 0, 100) . '...',
                    'request_id' => $this->requestIdService->getRequestId()
                ]
            );

            $this->logger->logOperationEnd('dispatch_init_validation_job_message', [
                'result' => 'success'
            ]);
            
        } catch (\Exception $e) {
            $this->logger->logException($e, 'dispatch_init_validation_job_message', [
                'content_length' => strlen($content)
            ]);
            throw $e;
        }
    }
}
