<?php

declare(strict_types=1);

namespace Tests\Thread\Application\Controller;

use App\Thread\Application\Controller\AIEvaluationController;
use App\Thread\Application\Service\AI\AICallbackService;
use App\Thread\Application\Service\ValidationJobRequestProcessor;
use App\Thread\Domain\Entity\ValidationJob;
use App\Infrastructure\Logging\ContextualLoggerService;
use App\Infrastructure\Logging\RequestIdService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

class AIEvaluationControllerTest extends TestCase
{
    private AIEvaluationController $controller;
    private ValidationJobRequestProcessor&MockObject $processorMock;
    private AICallbackService&MockObject $callbackServiceMock;
    private ContextualLoggerService&MockObject $loggerMock;
    private RequestIdService&MockObject $requestIdServiceMock;

    protected function setUp(): void
    {
        $this->processorMock = $this->createMock(ValidationJobRequestProcessor::class);
        $this->callbackServiceMock = $this->createMock(AICallbackService::class);
        $this->loggerMock = $this->createMock(ContextualLoggerService::class);
        $this->requestIdServiceMock = $this->createMock(RequestIdService::class);

        $this->controller = new AIEvaluationController(
            $this->processorMock,
            $this->callbackServiceMock,
            $this->loggerMock,
            $this->requestIdServiceMock
        );
    }

    public function testCheck(): void
    {
        $response = $this->controller->check();

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(200, $response->getStatusCode());
        
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(['message' => 'ok'], $content);
    }

    /**
     * @dataProvider initValidationJobSuccessDataProvider
     */
    public function testInitValidationJobSuccess(string $requestContent, string $requestId): void
    {
        $validationJob = new ValidationJob();
        $result = ['validation_job' => $validationJob];

        $request = new Request([], [], [], [], [], [], $requestContent);

        $this->requestIdServiceMock
            ->expects($this->once())
            ->method('getRequestId')
            ->willReturn($requestId);

        $this->loggerMock
            ->expects($this->once())
            ->method('logOperationStart')
            ->with('init_validation_job', $this->isType('array'));

        $this->processorMock
            ->expects($this->once())
            ->method('processRequest')
            ->with($requestContent)
            ->willReturn($result);

        $this->loggerMock
            ->expects($this->once())
            ->method('logOperationEnd')
            ->with('init_validation_job', $this->isType('array'));

        $response = $this->controller->initValidationJob($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(201, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertEquals('success', $content['status']);
        $this->assertEquals($validationJob->getId()->toString(), $content['validation_job_id']);
        $this->assertEquals($requestId, $content['request_id']);
    }

    public static function initValidationJobSuccessDataProvider(): array
    {
        return [
            'simple_request' => [
                '{"rules": {"questions_count": 5}}',
                'a1b2c3d4e5f6789012345678901234ab'
            ],
            'complex_request' => [
                '{"rules": {"questions_count": 10, "complexity": "high"}}',
                'c7c8e63afdb985700023a011bc78dc45'
            ],
        ];
    }

    /**
     * @dataProvider initValidationJobErrorDataProvider
     */
    public function testInitValidationJobError(string $requestContent, string $exceptionMessage, string $requestId): void
    {
        $request = new Request([], [], [], [], [], [], $requestContent);
        $exception = new \Exception($exceptionMessage);

        $this->requestIdServiceMock
            ->expects($this->once())
            ->method('getRequestId')
            ->willReturn($requestId);

        $this->loggerMock
            ->expects($this->once())
            ->method('logOperationStart');

        $this->processorMock
            ->expects($this->once())
            ->method('processRequest')
            ->with($requestContent)
            ->willThrowException($exception);

        $this->loggerMock
            ->expects($this->once())
            ->method('logException')
            ->with($exception, 'init_validation_job', $this->isType('array'));

        $response = $this->controller->initValidationJob($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(500, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertEquals('error', $content['status']);
        $this->assertStringContainsString($exceptionMessage, $content['message']);
        $this->assertEquals($requestId, $content['request_id']);
    }

    public static function initValidationJobErrorDataProvider(): array
    {
        return [
            'invalid_json' => [
                'invalid json',
                'Invalid JSON format',
                '1234567890abcdef1234567890abcdef'
            ],
            'processing_error' => [
                '{"valid": "json"}',
                'Processing failed',
                'fedcba0987654321fedcba0987654321'
            ],
        ];
    }

    /**
     * @dataProvider handleAICallbackDataProvider
     */
    public function testHandleAICallback(array $analysisData): void
    {
        $requestContent = json_encode($analysisData);
        $request = new Request([], [], [], [], [], [], $requestContent);

        $this->callbackServiceMock
            ->expects($this->once())
            ->method('handle')
            ->with($analysisData);

        $this->controller->handleAICallback($request);
    }

    public static function handleAICallbackDataProvider(): array
    {
        return [
            'simple_analysis' => [
                ['status' => 'completed', 'result' => 'success']
            ],
            'complex_analysis' => [
                [
                    'status' => 'completed',
                    'result' => 'success',
                    'data' => [
                        'score' => 85,
                        'feedback' => 'Good performance'
                    ]
                ]
            ],
        ];
    }

    public function testInitValidationJobLogsCorrectly(): void
    {
        $validationJob = new ValidationJob();
        $result = ['validation_job' => $validationJob];
        $requestContent = '{"test": "data"}';
        $requestId = 'abcdef1234567890abcdef1234567890';

        $request = new Request([], [], [], [], [], [], $requestContent);

        $this->requestIdServiceMock
            ->method('getRequestId')
            ->willReturn($requestId);

        $this->processorMock
            ->method('processRequest')
            ->willReturn($result);

        // Проверяем логирование начала операции
        $this->loggerMock
            ->expects($this->once())
            ->method('logOperationStart')
            ->with(
                'init_validation_job',
                $this->callback(function ($context) {
                    return isset($context['endpoint']) && 
                           $context['endpoint'] === '/init-validation-job' &&
                           isset($context['content_length']);
                })
            );

        // Проверяем логирование конца операции
        $this->loggerMock
            ->expects($this->once())
            ->method('logOperationEnd')
            ->with(
                'init_validation_job',
                $this->callback(function ($context) use ($validationJob) {
                    return isset($context['validation_job_id']) && 
                           $context['validation_job_id'] === $validationJob->getId() &&
                           $context['result'] === 'success';
                })
            );

        $this->controller->initValidationJob($request);
    }
}
