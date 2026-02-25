<?php

declare(strict_types=1);

namespace App\TextAnalysis\Tests\Unit\Service;

use App\TextAnalysis\Domain\Entity\TextAnalysisResult;
use App\TextAnalysis\Domain\Service\RetryService;
use App\TextAnalysis\Domain\Service\TextValidationService;
use App\TextAnalysis\Domain\Service\ThreadService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class RetryServiceTest extends TestCase
{
    private RetryService $service;
    private LoggerInterface $logger;
    private ThreadService $threadService;
    private EntityManagerInterface $entityManager;
    private TextValidationService $textValidationService;
    private string $retryApiUrl;

    protected function setUp(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->threadService = $this->createMock(ThreadService::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->textValidationService = $this->createMock(TextValidationService::class);
        $this->retryApiUrl = 'http://example.com/retry';
        $this->service = new RetryService(
            $this->entityManager,
            $this->logger,
            $this->threadService,
            $this->textValidationService
        );
    }

    public function testHandleRetryValidationWithValidData(): void
    {
        $textAnalysisResult = new TextAnalysisResult(['test' => 'data']);
        $textAnalysisResult->setOriginalInvalidAnswers(['invalid_answer']);
        $textAnalysisResult->setOriginThread(['thread_data']);
        $textAnalysisResult->setMessageId('test_thread_id');
        $textAnalysisResult->setQolioThreadsMetaKey('test_delay_key');

        $threadResponse = [
            'messages' => [
                [
                    'role' => 'assistant',
                    'message' => 'test message'
                ]
            ]
        ];

        $this->threadService
            ->expects($this->once())
            ->method('fetchThread')
            ->with('test_thread_id', 'test_delay_key')
            ->willReturn($threadResponse);

        $this->entityManager
            ->expects($this->atLeastOnce())
            ->method('persist')
            ->with($textAnalysisResult);

        $this->entityManager
            ->expects($this->atLeastOnce())
            ->method('flush');

        $this->service->handleRetryValidation($textAnalysisResult);
    }

    public function testHandleRetryValidationWithInvalidThreadId(): void
    {
        $textAnalysisResult = new TextAnalysisResult(['test' => 'data']);
        $textAnalysisResult->setOriginalInvalidAnswers(['invalid_answer']);
        $textAnalysisResult->setOriginThread(['thread_data']);
        $textAnalysisResult->setMessageId('invalid_thread_id');
        $textAnalysisResult->setQolioThreadsMetaKey('test_delay_key');

        $this->threadService
            ->expects($this->once())
            ->method('fetchThread')
            ->with('invalid_thread_id', 'test_delay_key')
            ->willReturn([]);

        $this->entityManager
            ->expects($this->atLeastOnce())
            ->method('persist')
            ->with($textAnalysisResult);

        $this->entityManager
            ->expects($this->atLeastOnce())
            ->method('flush');

        $this->service->handleRetryValidation($textAnalysisResult);
    }

    public function testHandleRetryValidationWithEmptyPayload(): void
    {
        $textAnalysisResult = new TextAnalysisResult(['test' => 'data']);
        $textAnalysisResult->setOriginalInvalidAnswers(['invalid_answer']);
        $textAnalysisResult->setOriginThread(['thread_data']);
        $textAnalysisResult->setMessageId('test_thread_id');
        $textAnalysisResult->setQolioThreadsMetaKey('test_delay_key');

        $this->threadService
            ->expects($this->once())
            ->method('fetchThread')
            ->with('test_thread_id', 'test_delay_key')
            ->willReturn([]);

        $this->entityManager
            ->expects($this->atLeastOnce())
            ->method('persist')
            ->with($textAnalysisResult);

        $this->entityManager
            ->expects($this->atLeastOnce())
            ->method('flush');

        $this->service->handleRetryValidation($textAnalysisResult);
    }

    public function testHandleRetryValidationWithException(): void
    {
        $textAnalysisResult = new TextAnalysisResult(['test' => 'data']);
        $textAnalysisResult->setOriginalInvalidAnswers(['invalid_answer']);
        $textAnalysisResult->setOriginThread(['thread_data']);
        $textAnalysisResult->setMessageId('test_thread_id');
        $textAnalysisResult->setQolioThreadsMetaKey('test_delay_key');

        $this->threadService
            ->expects($this->once())
            ->method('fetchThread')
            ->with('test_thread_id', 'test_delay_key')
            ->willThrowException(new \Exception('Test exception'));

        $this->entityManager
            ->expects($this->atLeastOnce())
            ->method('persist')
            ->with($textAnalysisResult);

        $this->entityManager
            ->expects($this->atLeastOnce())
            ->method('flush');

        $this->service->handleRetryValidation($textAnalysisResult);
    }
} 