<?php

namespace App\TextAnalysis\Infrastructure\Messaging;

use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class MessageFailureListener implements EventSubscriberInterface
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            WorkerMessageFailedEvent::class => 'onMessageFailed',
        ];
    }

    public function onMessageFailed(WorkerMessageFailedEvent $event): void
    {
        $message = $event->getEnvelope()->getMessage();
        $throwable = $event->getThrowable();
        
        $context = [
            'error_type' => 'validation_error',
            'error_class' => get_class($throwable),
            'error_message' => $throwable->getMessage(),
            'error_code' => $throwable->getCode(),
            'error_file' => $throwable->getFile(),
            'error_line' => $throwable->getLine(),
            'trace' => $throwable->getTraceAsString(),
            'file' => __FILE__,
            'line' => __LINE__,
            'handler_location' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
        ];

        if (method_exists($message, 'getId')) {
            $context['message_id'] = $message->getId();
        }
        if (method_exists($message, 'getModel')) {
            $context['model'] = $message->getModel();
        }
        if (method_exists($message, 'getSpeechId')) {
            $context['speech_id'] = $message->getSpeechId();
        }
        if (method_exists($message, 'getSourceMetadata')) {
            $metadata = $message->getSourceMetadata();
            $context['organization_id'] = $metadata['qolio_organization_id'] ?? null;
            $context['communication_id'] = $metadata['qolio_communication_id'] ?? null;
            $context['job_id'] = $metadata['qolio_job_id'] ?? null;
        }
        if (method_exists($message, 'getTokens')) {
            $context['tokens'] = [
                'total' => $message->getTokens(),
                'prompt' => $message->getPromptTokens(),
                'completion' => $message->getCompletionTokens()
            ];
        }
        if (method_exists($message, 'getMessage')) {
            $context['message_data'] = $message->getMessage();
        }
        
        $context['timestamp'] = (new \DateTime())->format('Y-m-d H:i:s.u');
        
        $this->logger->critical('Критическая ошибка при валидации', $context);
    }
} 