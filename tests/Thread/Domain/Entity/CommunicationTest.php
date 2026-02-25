<?php

declare(strict_types=1);

namespace Tests\Thread\Domain\Entity;

use App\Thread\Domain\Entity\Communication;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

class CommunicationTest extends TestCase
{
    /**
     * @dataProvider communicationDataProvider
     */
    public function testCommunicationCreation(
        string $validationJobId,
        string $status,
        string $analyzeJobId,
        string $assistantId
    ): void {
        $communication = new Communication();
        $validationJobUuid = Uuid::fromString($validationJobId);
        $analyzeJobUuid = Uuid::fromString($analyzeJobId);
        
        $communication->setValidationJobId($validationJobUuid);
        $communication->setStatus($status);
        $communication->setAnalyzeJobId($analyzeJobUuid);
        $communication->setAssistantId($assistantId);

        $this->assertNotEmpty($communication->getId());
        $this->assertEquals($validationJobUuid, $communication->getValidationJobId());
        $this->assertEquals($status, $communication->getStatus());
        $this->assertEquals($analyzeJobUuid, $communication->getAnalyzeJobId());
        $this->assertEquals($assistantId, $communication->getAssistantId());
    }

    public static function communicationDataProvider(): array
    {
        return [
            'processing_communication' => [
                '550e8400-e29b-41d4-a716-446655440001',
                'processing',
                '550e8400-e29b-41d4-a716-446655441001',
                'assistant_456'
            ],
            'completed_communication' => [
                '550e8400-e29b-41d4-a716-446655440002',
                'completed',
                '550e8400-e29b-41d4-a716-446655441002',
                'assistant_abc'
            ],
            'failed_communication' => [
                '550e8400-e29b-41d4-a716-446655440003',
                'failed',
                '550e8400-e29b-41d4-a716-446655441003',
                'assistant_xyz'
            ],
        ];
    }

    /**
     * @dataProvider statusUpdateDataProvider
     */
    public function testStatusUpdate(string $initialStatus, string $newStatus): void
    {
        $communication = new Communication();
        $communication->setStatus($initialStatus);
        
        $this->assertEquals($initialStatus, $communication->getStatus());
        
        $communication->setStatus($newStatus);
        $this->assertEquals($newStatus, $communication->getStatus());
    }

    public static function statusUpdateDataProvider(): array
    {
        return [
            'processing_to_completed' => ['processing', 'completed'],
            'processing_to_failed' => ['processing', 'failed'],
            'completed_to_failed' => ['completed', 'failed'],
        ];
    }

    /**
     * @dataProvider validationJobIdDataProvider
     */
    public function testValidationJobIdHandling(string $validationJobId): void
    {
        $communication = new Communication();
        $validationJobUuid = Uuid::fromString($validationJobId);
        
        $communication->setValidationJobId($validationJobUuid);
        
        $this->assertEquals($validationJobUuid, $communication->getValidationJobId());
        $this->assertEquals($validationJobId, $communication->getValidationJobId()->toString());
    }

    public static function validationJobIdDataProvider(): array
    {
        return [
            'uuid_1' => ['550e8400-e29b-41d4-a716-446655440001'],
            'uuid_2' => ['123e4567-e89b-12d3-a456-426614174000'],
            'uuid_3' => ['6ba7b810-9dad-11d1-80b4-00c04fd430c8'],
        ];
    }

    /**
     * @dataProvider jobIdDataProvider
     */
    public function testAnalyzeJobIdHandling(string $analyzeJobId, string $assistantId): void
    {
        $communication = new Communication();
        $analyzeJobUuid = Uuid::fromString($analyzeJobId);
        
        $communication->setAnalyzeJobId($analyzeJobUuid);
        $communication->setAssistantId($assistantId);
        
        $this->assertEquals($analyzeJobUuid, $communication->getAnalyzeJobId());
        $this->assertEquals($analyzeJobId, $communication->getAnalyzeJobId()->toString());
        $this->assertEquals($assistantId, $communication->getAssistantId());
    }

    public static function jobIdDataProvider(): array
    {
        return [
            'uuid_analyze_job_1' => ['550e8400-e29b-41d4-a716-446655442001', 'asst456'],
            'uuid_analyze_job_2' => ['550e8400-e29b-41d4-a716-446655442002', 'assistant_with_long_name_abcdef'],
            'uuid_analyze_job_3' => ['550e8400-e29b-41d4-a716-446655442003', 'asst_xyz789ghi'],
        ];
    }

    public function testAnalyzeJobIdUuidConversion(): void
    {
        $communication = new Communication();
        $analyzeJobId = '550e8400-e29b-41d4-a716-446655443001';
        $analyzeJobUuid = Uuid::fromString($analyzeJobId);
        
        $communication->setAnalyzeJobId($analyzeJobUuid);
        
        // Проверяем, что возвращается UUID объект
        $this->assertInstanceOf(UuidInterface::class, $communication->getAnalyzeJobId());
        // Проверяем, что toString() возвращает исходную строку
        $this->assertEquals($analyzeJobId, $communication->getAnalyzeJobId()->toString());
        // Проверяем, что UUID объекты равны
        $this->assertTrue($analyzeJobUuid->equals($communication->getAnalyzeJobId()));
    }
}
