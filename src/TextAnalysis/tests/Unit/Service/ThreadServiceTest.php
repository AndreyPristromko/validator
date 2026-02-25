<?php

declare(strict_types=1);

namespace App\TextAnalysis\Tests\Unit\Service;

use App\TextAnalysis\Domain\Service\ThreadService;
use App\TextAnalysis\Infrastructure\Http\SymfonyExternalHttpClient;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ThreadServiceTest extends TestCase
{
    private ThreadService $service;
    private LoggerInterface $logger;
    private SymfonyExternalHttpClient $httpClient;
    private string $threadApiUrl;

    protected function setUp(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->httpClient = $this->createMock(SymfonyExternalHttpClient::class);
        $this->threadApiUrl = 'http://example.com/thread';
        $this->service = new ThreadService(
            $this->httpClient,
            $this->threadApiUrl,
            $this->logger
        );
    }

    public function testFetchThreadWithValidData(): void
    {
        $threadId = 'test_thread_id';
        $delayKey = 'test_delay_key';
        $expectedResponse = [
            'thread_id' => $threadId,
            'payload' => ['test' => 'data']
        ];

        $this->httpClient
            ->expects($this->once())
            ->method('get')
            ->with(
                sprintf('%s/api/threads/read?id=%s', $this->threadApiUrl, $threadId),
                [
                    'headers' => [
                        'X-Delay-Key' => $delayKey,
                        'accept' => '*/*'
                    ]
                ]
            )
            ->willReturn($expectedResponse);

        $result = $this->service->fetchThread($threadId, $delayKey);

        $this->assertEquals($expectedResponse, $result);
    }

    public function testFetchThreadWithInvalidThreadId(): void
    {
        $threadId = 'invalid_thread_id';
        $delayKey = 'test_delay_key';

        $this->httpClient
            ->expects($this->once())
            ->method('get')
            ->with(
                sprintf('%s/api/threads/read?id=%s', $this->threadApiUrl, $threadId),
                [
                    'headers' => [
                        'X-Delay-Key' => $delayKey,
                        'accept' => '*/*'
                    ]
                ]
            )
            ->willReturn([]);

        $result = $this->service->fetchThread($threadId, $delayKey);

        $this->assertEmpty($result);
    }

    public function testFetchThreadWithEmptyData(): void
    {
        $threadId = 'empty_thread_id';
        $delayKey = 'test_delay_key';

        $this->httpClient
            ->expects($this->once())
            ->method('get')
            ->with(
                sprintf('%s/api/threads/read?id=%s', $this->threadApiUrl, $threadId),
                [
                    'headers' => [
                        'X-Delay-Key' => $delayKey,
                        'accept' => '*/*'
                    ]
                ]
            )
            ->willReturn([]);

        $result = $this->service->fetchThread($threadId, $delayKey);

        $this->assertEmpty($result);
    }

    public function testFetchThreadWithException(): void
    {
        $threadId = 'test_thread_id';
        $delayKey = 'test_delay_key';

        $this->httpClient
            ->expects($this->once())
            ->method('get')
            ->with(
                sprintf('%s/api/threads/read?id=%s', $this->threadApiUrl, $threadId),
                [
                    'headers' => [
                        'X-Delay-Key' => $delayKey,
                        'accept' => '*/*'
                    ]
                ]
            )
            ->willThrowException(new \Exception('Test exception'));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Test exception');

        $this->service->fetchThread($threadId, $delayKey);
    }

    public function testUpdateThreadWithValidData(): void
    {
        $threadId = 'test_thread_id';
        $delayKey = 'test_delay_key';
        $payload = ['test' => 'data'];
        $expectedResponse = ['status' => 'success'];

        $this->httpClient
            ->expects($this->once())
            ->method('post')
            ->with(
                sprintf('%s/api/threads/update', $this->threadApiUrl),
                [
                    'headers' => [
                        'X-Delay-Key' => $delayKey,
                        'accept' => '*/*',
                        'Content-Type' => 'application/json'
                    ],
                    'json' => $payload
                ]
            )
            ->willReturn($expectedResponse);

        $result = $this->service->updateThread($threadId, $delayKey, $payload);

        $this->assertEquals($expectedResponse, $result);
    }

    public function testUpdateThreadWithInvalidData(): void
    {
        $threadId = 'test_thread_id';
        $delayKey = 'test_delay_key';
        $payload = [];
        $expectedResponse = ['status' => 'error'];

        $this->httpClient
            ->expects($this->once())
            ->method('post')
            ->with(
                sprintf('%s/api/threads/update', $this->threadApiUrl),
                [
                    'headers' => [
                        'X-Delay-Key' => $delayKey,
                        'accept' => '*/*',
                        'Content-Type' => 'application/json'
                    ],
                    'json' => $payload
                ]
            )
            ->willReturn($expectedResponse);

        $result = $this->service->updateThread($threadId, $delayKey, $payload);

        $this->assertEquals($expectedResponse, $result);
    }

    public function testUpdateThreadWithException(): void
    {
        $threadId = 'test_thread_id';
        $delayKey = 'test_delay_key';
        $payload = ['test' => 'data'];

        $this->httpClient
            ->expects($this->once())
            ->method('post')
            ->with(
                sprintf('%s/api/threads/update', $this->threadApiUrl),
                [
                    'headers' => [
                        'X-Delay-Key' => $delayKey,
                        'accept' => '*/*',
                        'Content-Type' => 'application/json'
                    ],
                    'json' => $payload
                ]
            )
            ->willThrowException(new \Exception('Test exception'));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Test exception');

        $this->service->updateThread($threadId, $delayKey, $payload);
    }
} 