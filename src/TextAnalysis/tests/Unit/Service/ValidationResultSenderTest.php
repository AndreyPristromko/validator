<?php

declare(strict_types=1);

namespace App\TextAnalysis\Tests\Unit\Service;

use App\TextAnalysis\Domain\Entity\TextAnalysisResult;
use App\TextAnalysis\Domain\Enum\AnalysisStatus;
use App\TextAnalysis\Domain\Exception\ValidationResultSendException;
use App\TextAnalysis\Domain\Service\ValidationResultSender;
use App\TextAnalysis\Infrastructure\Http\SymfonyExternalHttpClient;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class ValidationResultSenderTest extends TestCase
{
    private ValidationResultSender $validationResultSender;
    private MockObject|SymfonyExternalHttpClient $httpClient;
    private MockObject|LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->httpClient = $this->createMock(SymfonyExternalHttpClient::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->validationResultSender = new ValidationResultSender($this->httpClient, $this->logger);
    }

    public function testSendResultWithValidData(): void
    {
        $textAnalysisResult = new TextAnalysisResult(['test' => 'data']);
        $textAnalysisResult->setQolioAfterValidationUrl('http://test.com');
        $textAnalysisResult->markAsValid();
        $textAnalysisResult->setBeforeRetryData(['validated' => 'data']);
        $textAnalysisResult->setValidationProcess([
            'response' => [
                'errors' => [
                    'response_error' => [
                        [
                            'message' => 'Test error message',
                            'context' => ['test' => 'context']
                        ]
                    ]
                ]
            ]
        ]);

        $response = $this->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getContent')->willReturn('{"status": "success"}');
        $response->method('toArray')->willReturn(['status_code' => 200]);

        $this->httpClient
            ->expects($this->once())
            ->method('post')
            ->with(
                'http://test.com',
                [
                    'json' => [
                        'id' => $textAnalysisResult->getId(),
                        'validated_data' => ['validated' => 'data'],
                        'status' => AnalysisStatus::VALID,
                        'qolio_organization_id' => null,
                        'qolio_communication_id' => null,
                        'qolio_job_id' => null,
                        'message_id' => null,
                        'error_message' => 'Test error message',
                        'error_context' => ['test' => 'context'],
                        'original_code' => null
                    ]
                ]
            )
            ->willReturn($response->toArray());

        $this->validationResultSender->send($textAnalysisResult);
    }

    public function testSendResultWithInvalidData(): void
    {
        $textAnalysisResult = new TextAnalysisResult(['test' => 'data']);
        $textAnalysisResult->setQolioAfterValidationUrl('http://test.com');
        $textAnalysisResult->markAsInvalid();
        $textAnalysisResult->setBeforeRetryData(['validated' => 'data']);
        $textAnalysisResult->setValidationProcess([
            'response' => [
                'errors' => [
                    'response_error' => [
                        [
                            'message' => 'Test error message',
                            'context' => ['test' => 'context']
                        ]
                    ]
                ]
            ]
        ]);

        $response = $this->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getContent')->willReturn('{"status": "success"}');
        $response->method('toArray')->willReturn(['status_code' => 200]);

        $this->httpClient
            ->expects($this->once())
            ->method('post')
            ->with(
                'http://test.com',
                [
                    'json' => [
                        'id' => $textAnalysisResult->getId(),
                        'validated_data' => ['validated' => 'data'],
                        'status' => AnalysisStatus::INVALID,
                        'qolio_organization_id' => null,
                        'qolio_communication_id' => null,
                        'qolio_job_id' => null,
                        'message_id' => null,
                        'error_message' => 'Test error message',
                        'error_context' => ['test' => 'context'],
                        'original_code' => null
                    ]
                ]
            )
            ->willReturn($response->toArray());

        $this->validationResultSender->send($textAnalysisResult);
    }

    public function testSendResultWithException(): void
    {
        $textAnalysisResult = new TextAnalysisResult(['test' => 'data']);
        $textAnalysisResult->setQolioAfterValidationUrl('http://test.com');
        $textAnalysisResult->markAsValid();

        $this->httpClient
            ->expects($this->once())
            ->method('post')
            ->willThrowException(new \Exception('Test exception'));

        $this->expectException(ValidationResultSendException::class);
        $this->expectExceptionMessage('Failed to send validation results: Test exception');

        $this->validationResultSender->send($textAnalysisResult);
    }
} 