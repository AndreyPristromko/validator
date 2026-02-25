<?php

namespace App\Thread\Infrastructure\Messaging\Handler;

use App\Thread\Application\Messaging\InitValidationJobMessage;
use App\Thread\Application\Service\ValidationJobRequestProcessor;
use App\Infrastructure\Logging\ContextualLoggerService;
use App\Infrastructure\Logging\RequestIdService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class InitValidationJobHandler
{
    public function __construct(
        private readonly ValidationJobRequestProcessor $validationJobProcessor,
        private readonly ContextualLoggerService $logger,
        private readonly RequestIdService $requestIdService,
    ) {
    }

    public function __invoke(InitValidationJobMessage $message): void
    {
        // Устанавливаем request_id из сообщения для поддержания трассировки
        $requestId = $message->getRequestId();
        if ($requestId) {
            $this->requestIdService->setRequestId($requestId);
        } else {
            // Генерируем новый request_id если не передан
            $requestId = $this->requestIdService->generateRequestId();
        }

        $this->logger->logOperationStart('init_validation_job_async', [
            'message_class' => get_class($message),
            'content_length' => strlen($message->getContent()),
            'original_request_id' => $requestId,
        ]);

        $content = json_decode($message->getContent(), true);
        foreach ($content['batch'] as &$item) {
            unset($item['conversation']);
        }
        $this->logger->logMessageReceived(
            'InitValidationJob',
            [
                'content_json' => $content
            ]
        );

        try {
            $result = $this->validationJobProcessor->processRequest(
                $message->getContent(),
                $message->getDelayKey(),
                $message->getBackendUrl()
            );
            
            $this->logger->logOperationEnd('init_validation_job_async', [
                'validation_job_id' => $result['validation_job']->getId(),
                'result' => 'success'
            ]);

            $this->logger->info('Validation job успешно инициализирован через мессенджер', [
                'validation_job_id' => $result['validation_job']->getId(),
                'operation' => 'init_validation_job_async'
            ]);

        } catch (\Exception $e) {
            $this->logger->logException($e, 'init_validation_job_async', [
                'handler' => self::class
            ]);

            // В случае ошибки мы можем либо отправить уведомление, либо просто залогировать
            // В зависимости от бизнес-требований
            $this->logger->error('Ошибка при асинхронной инициализации validation job', [
                'operation' => 'init_validation_job_async',
                'error_message' => $e->getMessage(),
                'error_class' => get_class($e)
            ]);
        }
    }
}
