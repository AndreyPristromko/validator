<?php

declare(strict_types=1);

namespace App\Thread\Application\Controller;

use App\Thread\Application\Service\AI\AICallbackService;
use App\Thread\Application\Service\Messaging\InitValidationJobMessageService;
use App\Thread\Application\Service\ValidationJobRequestProcessor;
use App\Thread\Application\Messaging\AICallbackMessage;
use App\Infrastructure\Logging\ContextualLoggerService;
use App\Infrastructure\Logging\RequestIdService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Messenger\MessageBusInterface;

class AIEvaluationController
{
    public function __construct(
        private readonly AICallbackService $aiCallbackService,
        private readonly InitValidationJobMessageService $initValidationJobMessageService,
        private readonly ValidationJobRequestProcessor $validationJobProcessor,
        private readonly ContextualLoggerService $logger,
        private readonly RequestIdService $requestIdService,
        private readonly MessageBusInterface $messageBus,
    ) {
    }

    /**
     * эндпоинт для healthcheck контейнера в виртуальной машине
     */
    public function check(): Response
    {
        return new JsonResponse(
            ['message' => 'ok'],
            Response::HTTP_OK
        );
    }

    /**
     * асинхронная постановка задач на инициализацию ValidationJob, Communication и Criterion,
     * а также постановка задач на отправку критериев в AI в очередь
     */
    public function initValidationJob(Request $request): JsonResponse
    {
        $requestId = $this->requestIdService->getRequestId();
        
        $this->logger->logOperationStart('init_validation_job_async', [
            'endpoint' => '/init-validation-job',
            'content_type' => $request->getContentTypeFormat(),
            'content_length' => strlen($request->getContent()),
        ]);

        try {
            $this->initValidationJobMessageService->sendMessage(
                $request->getContent(),
                $request->headers->get('X-Delay-Key'),
                $request->headers->get('X-Origin-Url'),
            );
            
            $this->logger->logOperationEnd('init_validation_job_async', [
                'result' => 'queued'
            ]);
            
            return new JsonResponse([
                'status' => 'queued',
                'message' => 'Validation job поставлен в очередь на обработку',
                'request_id' => $requestId
            ], 202);
        } catch (\Exception $e) {
            $this->logger->logException($e, 'init_validation_job_async', [
                'endpoint' => '/init-validation-job'
            ]);

            return new JsonResponse([
                'status' => 'error',
                'message' => 'Error queueing validation job request: ' . $e->getMessage(),
                'request_id' => $requestId
            ], 500);
        }
    }

    /**
     * получение ответы от внешнего AI-сервиса, асинхронная постановка в очередь
     */
    public function handleAICallback(Request $request): Response
    {
        $rawJsonData = $request->getContent();
        
        $message = new AICallbackMessage($rawJsonData);
        
        $this->messageBus->dispatch($message);
        
        return new JsonResponse(['status' => 'accepted'], 202);
    }
}