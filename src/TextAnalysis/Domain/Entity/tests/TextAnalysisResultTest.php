<?php

declare(strict_types=1);

namespace App\TextAnalysis\Domain\Entity\Tests;

use App\TextAnalysis\Domain\Entity\TextAnalysisResult;
use App\TextAnalysis\Domain\Enum\AnalysisStatus;
use PHPUnit\Framework\TestCase;

class TextAnalysisResultTest extends TestCase
{
    private array $testRawData;

    protected function setUp(): void
    {
        $this->testRawData = [
            'text' => 'Тестовый текст',
            'score' => 0.85
        ];
    }

    public function testCreateEntity(): void
    {
        $entity = new TextAnalysisResult($this->testRawData);

        $this->assertNotEmpty($entity->getId());
        $this->assertEquals(AnalysisStatus::CREATED, $entity->getStatus());
        $this->assertEquals($this->testRawData, $entity->getRawData());
        $this->assertNull($entity->getBeforeRetryData());
        $this->assertInstanceOf(\DateTimeImmutable::class, $entity->getCreatedAt());
        $this->assertInstanceOf(\DateTimeImmutable::class, $entity->getUpdatedAt());
    }

    public function testMarkValidating(): void
    {
        $entity = new TextAnalysisResult($this->testRawData);
        $initialUpdatedAt = $entity->getUpdatedAt();

        $entity->markValidating();

        $this->assertEquals(AnalysisStatus::VALIDATING, $entity->getStatus());
        $this->assertGreaterThan($initialUpdatedAt, $entity->getUpdatedAt());
    }

    public function testMarkValid(): void
    {
        $entity = new TextAnalysisResult($this->testRawData);
        $initialUpdatedAt = $entity->getUpdatedAt();
        $validatedData = [
            'text' => 'Валидированный текст',
            'score' => 0.9
        ];

        $entity->markValid($validatedData);

        $this->assertEquals(AnalysisStatus::VALID, $entity->getStatus());
        $this->assertEquals($validatedData, $entity->getBeforeRetryData());
        $this->assertGreaterThan($initialUpdatedAt, $entity->getUpdatedAt());
    }

    public function testMarkInvalid(): void
    {
        $entity = new TextAnalysisResult($this->testRawData);
        $initialUpdatedAt = $entity->getUpdatedAt();

        $entity->markInvalid();

        $this->assertEquals(AnalysisStatus::INVALID, $entity->getStatus());
        $this->assertGreaterThan($initialUpdatedAt, $entity->getUpdatedAt());
    }

    public function testGetRawData(): void
    {
        $entity = new TextAnalysisResult($this->testRawData);

        $this->assertEquals($this->testRawData, $entity->getRawData());
    }

    public function testGetValidatedData(): void
    {
        $entity = new TextAnalysisResult($this->testRawData);
        $validatedData = [
            'text' => 'Валидированный текст',
            'score' => 0.9
        ];

        $this->assertNull($entity->getBeforeRetryData());

        $entity->markValid($validatedData);
        $this->assertEquals($validatedData, $entity->getBeforeRetryData());
    }

    public function testOutputCurl(): void
    {
        $entity = new TextAnalysisResult($this->testRawData);
        $initialUpdatedAt = $entity->getUpdatedAt();

        $curlCommand = [
            'url' => 'https://example.com/webhook',
            'method' => 'POST',
            'headers' => ['Content-Type: application/json'],
            'body' => json_encode(['test' => 'data'])
        ];

        $this->assertNull($entity->getOutputCurl());

        $entity->setOutputCurl($curlCommand);
        $this->assertEquals($curlCommand, $entity->getOutputCurl());
        $this->assertGreaterThan($initialUpdatedAt, $entity->getUpdatedAt());
    }
} 