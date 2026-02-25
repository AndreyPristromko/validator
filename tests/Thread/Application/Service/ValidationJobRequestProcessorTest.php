<?php

declare(strict_types=1);

namespace Tests\Thread\Application\Service;

use App\Thread\Application\DTO\JobInitialize\ValidationJobRequest;
use App\Thread\Application\Service\JobInitializeRequestBuilder;
use App\Thread\Application\Service\JobInitializationService;
use App\Thread\Application\Service\Validation\DtoValidatorService;
use App\Thread\Application\Service\ValidationJobRequestProcessor;
use App\Thread\Domain\Entity\ValidationJob;
use App\Infrastructure\Logging\ContextualLoggerService;
use InvalidArgumentException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;

class ValidationJobRequestProcessorTest extends TestCase
{
    private ValidationJobRequestProcessor $processor;
    private DtoValidatorService&MockObject $mockDtoValidator;
    private JobInitializationService&MockObject $mockJobInitializationService;
    private JobInitializeRequestBuilder&MockObject $mockRequestBuilder;
    private ContextualLoggerService&MockObject $mockLogger;
    private string $defaultCallbackUrl;

    protected function setUp(): void
    {
        $this->mockDtoValidator = $this->createMock(DtoValidatorService::class);
        $this->mockJobInitializationService = $this->createMock(JobInitializationService::class);
        $this->mockRequestBuilder = $this->createMock(JobInitializeRequestBuilder::class);
        $this->mockLogger = $this->createMock(ContextualLoggerService::class);
        $this->defaultCallbackUrl = 'https://example.com/callback';
        
        $this->processor = new ValidationJobRequestProcessor(
            $this->mockDtoValidator,
            $this->mockJobInitializationService,
            $this->mockRequestBuilder,
            $this->mockLogger,
            $this->defaultCallbackUrl
        );
    }

    public function testProcessRequestSuccess(): void
    {
        $jsonContent = '{"batch": [{"analyze_job_id": "123e4567-e89b-12d3-a456-426614174000"}], "rules": {"questions_count": 5}}';
        
        $mockDto = $this->createMock(ValidationJobRequest::class);
        $mockValidationJob = $this->createMock(ValidationJob::class);

        $this->mockDtoValidator
            ->expects($this->once())
            ->method('validateDto')
            ->with(ValidationJobRequest::class, ['batch' => [['analyze_job_id' => '123e4567-e89b-12d3-a456-426614174000']], 'rules' => ['questions_count' => 5]])
            ->willReturn(['dto' => $mockDto, 'response' => null]);

        $this->mockJobInitializationService
            ->expects($this->once())
            ->method('initialize')
            ->willReturn($mockValidationJob);

        $result = $this->processor->processRequest($jsonContent);

        $this->assertTrue($result['success']);
        $this->assertSame($mockValidationJob, $result['validation_job']);
        $this->assertNull($result['error_response']);
    }

    public function testProcessRequestInvalidJson(): void
    {
        $invalidJsonContent = '{"batch": [{"analyze_job_id": "123e4567-e89b-12d3-a456-426614174000"}';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Некорректный JSON в запросе');

        $this->processor->processRequest($invalidJsonContent);
    }

    public function testProcessRequestDtoValidationFailure(): void
    {
        $jsonContent = '{"batch": []}';
        
        $errorResponse = new JsonResponse(['error' => 'Validation failed'], 400);

        $this->mockDtoValidator
            ->expects($this->once())
            ->method('validateDto')
            ->willReturn(['dto' => null, 'response' => $errorResponse]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('DTO validation failed');

        $this->processor->processRequest($jsonContent);
    }

    /**
     * @dataProvider jsonDataProvider
     */
    public function testParseJsonDifferentInputs(string $input, array $expectedOutput): void
    {
        $reflectionClass = new \ReflectionClass($this->processor);
        $parseJsonMethod = $reflectionClass->getMethod('parseJson');
        $parseJsonMethod->setAccessible(true);

        $result = $parseJsonMethod->invoke($this->processor, $input);

        $this->assertEquals($expectedOutput, $result);
    }

    public static function jsonDataProvider(): array
    {
        return [
            'simple_object' => [
                '{"test": "value"}',
                ['test' => 'value']
            ],
            'empty_object' => [
                '{}',
                []
            ],
            'array_with_objects' => [
                '{"batch": [{"id": 1}, {"id": 2}]}',
                ['batch' => [['id' => 1], ['id' => 2]]]
            ],
            'nested_structure' => [
                '{"rules": {"questions_count": 5, "nested": {"key": "value"}}}',
                ['rules' => ['questions_count' => 5, 'nested' => ['key' => 'value']]]
            ],
        ];
    }

    /**
     * @dataProvider invalidJsonProvider
     */
    public function testParseJsonInvalidInputs(string $invalidJson): void
    {
        $reflectionClass = new \ReflectionClass($this->processor);
        $parseJsonMethod = $reflectionClass->getMethod('parseJson');
        $parseJsonMethod->setAccessible(true);

        $this->expectException(InvalidArgumentException::class);

        $parseJsonMethod->invoke($this->processor, $invalidJson);
    }

    public static function invalidJsonProvider(): array
    {
        return [
            'malformed_object' => ['{"test": value}'],
            'unclosed_object' => ['{"test": "value"'],
            'trailing_comma' => ['{"test": "value",}'],
            'single_quotes' => ["{'test': 'value'}"],
            'empty_string' => [''],
        ];
    }
}
