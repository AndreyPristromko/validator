<?php

namespace App\Thread\Infrastructure\Messaging\Handler;

use App\Thread\Application\Messaging\AICallbackMessage;
use App\Thread\Application\Service\AI\AICallbackService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class AICallbackMessageHandler
{
    public function __construct(
        private readonly AICallbackService $aiCallbackService,
        private readonly \App\Infrastructure\Logging\ContextualLoggerService $logger,
    ) {}

    public function __invoke(AICallbackMessage $message): void
    {
        try {
            $analysisData = json_decode($message->getJsonData(), true);
            $this->logger->info('AICallbackMessage received', ['message' => $analysisData]);
            $this->aiCallbackService->handle($analysisData);
        } catch (\Throwable $e) {
            $this->logger->error('Error in AICallbackMessageHandler', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
}