<?php

declare(strict_types=1);

namespace App\TextAnalysis\Tests\Unit\Service;

use App\TextAnalysis\Domain\Service\AnalysisValidator;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class AnalysisValidatorTest extends TestCase
{
    private AnalysisValidator $service;
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->service = new AnalysisValidator($this->logger);
    }

    public function testValidateValidAnalysis(): void
    {
        $analysis = [
            'text' => 'Sample text',
            'score' => 0.95
        ];

        $result = $this->service->validate($analysis);

        $this->assertTrue($result->isValid());
        $validatedData = $result->getValidatedData();
        $this->assertEquals('Sample text', $validatedData['text']);
        $this->assertEquals(0.95, $validatedData['score']);
        $this->assertArrayHasKey('validated_at', $validatedData);
    }

    public function testValidateInvalidAnalysis(): void
    {
        $analysis = [
            'text' => '',
            'score' => 'not a number'
        ];

        $result = $this->service->validate($analysis);

        $this->assertFalse($result->isValid());
        $this->expectException(\LogicException::class);
        $result->getValidatedData();
    }

    public function testValidateEmptyAnalysis(): void
    {
        $analysis = [];

        $result = $this->service->validate($analysis);

        $this->assertFalse($result->isValid());
        $this->expectException(\LogicException::class);
        $result->getValidatedData();
    }

    public function testValidateAnalysisWithMissingRequiredFields(): void
    {
        $analysis = [
            'text' => 'Sample text'
            // missing score field
        ];

        $result = $this->service->validate($analysis);

        $this->assertFalse($result->isValid());
        $this->expectException(\LogicException::class);
        $result->getValidatedData();
    }

    public function testValidateAnalysisWithInvalidTypes(): void
    {
        $analysis = [
            'text' => 123, // should be string
            'score' => '0.95' // should be numeric but as string is ok due to type casting
        ];

        $result = $this->service->validate($analysis);

        $this->assertFalse($result->isValid());
        $this->expectException(\LogicException::class);
        $result->getValidatedData();
    }
} 