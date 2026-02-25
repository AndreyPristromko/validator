<?php

declare(strict_types=1);

namespace Tests\Thread\Domain\Service;

use App\Thread\Application\DTO\JobInitialize\CommunicationData;
use App\Thread\Domain\Constant\CommunicationStatus;
use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Exception\EntityProcessingException;
use App\Thread\Domain\Service\CommunicationService;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

class CommunicationServiceTest extends TestCase
{
    private CommunicationService $service;

    protected function setUp(): void
    {
        $this->service = new CommunicationService();
    }

    /**
     * @dataProvider communicationDataProvider
     */
    public function testCreateFromData(
        UuidInterface $analyzeJobId,
        ?string $assistantId,
        UuidInterface $validationJobId
    ): void {
        $data = new CommunicationData();
        $data->analyze_job_id = $analyzeJobId;
        $data->assistant_id = $assistantId;
        $data->criteria = [];

        $communication = $this->service->createFromData($data, $validationJobId);

        $this->assertInstanceOf(Communication::class, $communication);
        $this->assertEquals(CommunicationStatus::PENDING_CREATION->value, $communication->getStatus());
        $this->assertEquals($analyzeJobId, $communication->getAnalyzeJobId());
        $this->assertEquals($assistantId, $communication->getAssistantId());
        $this->assertEquals($validationJobId, $communication->getValidationJobId());
        $this->assertNotEmpty($communication->getId());
    }

    public static function communicationDataProvider(): array
    {
        return [
            'with_assistant_id' => [
                Uuid::uuid4(),
                'assistant_123',
                Uuid::uuid4()
            ],
            'without_assistant_id' => [
                Uuid::uuid4(),
                null,
                Uuid::uuid4()
            ],
            'empty_assistant_id' => [
                Uuid::uuid4(),
                '',
                Uuid::uuid4()
            ],
        ];
    }

    public function testCreateFromDataGeneratesUniqueIds(): void
    {
        $data1 = new CommunicationData();
        $data1->analyze_job_id = Uuid::uuid4();
        $data1->assistant_id = 'assistant_1';
        $data1->criteria = [];
        
        $data2 = new CommunicationData();
        $data2->analyze_job_id = Uuid::uuid4();
        $data2->assistant_id = 'assistant_2';
        $data2->criteria = [];

        $validationJobId = Uuid::uuid4();

        $communication1 = $this->service->createFromData($data1, $validationJobId);
        $communication2 = $this->service->createFromData($data2, $validationJobId);

        $this->assertNotEquals($communication1->getId(), $communication2->getId());
        $this->assertNotEquals($communication1->getAnalyzeJobId(), $communication2->getAnalyzeJobId());
    }

    public function testCreateFromDataDefaultStatus(): void
    {
        $data = new CommunicationData();
        $data->analyze_job_id = Uuid::uuid4();
        $data->assistant_id = 'test_assistant';
        $data->criteria = [];

        $communication = $this->service->createFromData($data, Uuid::uuid4());

        $this->assertEquals(CommunicationStatus::PENDING_CREATION->value, $communication->getStatus());
    }

    public function testCreateFromDataSetsAllRequiredFields(): void
    {
        $analyzeJobId = Uuid::uuid4();
        $validationJobId = Uuid::uuid4();
        $assistantId = 'test_assistant_123';

        $data = new CommunicationData();
        $data->analyze_job_id = $analyzeJobId;
        $data->assistant_id = $assistantId;
        $data->criteria = [];

        $communication = $this->service->createFromData($data, $validationJobId);

        // Проверяем все обязательные поля
        $this->assertNotNull($communication->getId());
        $this->assertEquals($validationJobId, $communication->getValidationJobId());
        $this->assertEquals($analyzeJobId, $communication->getAnalyzeJobId());
        $this->assertEquals($assistantId, $communication->getAssistantId());
        $this->assertEquals(CommunicationStatus::PENDING_CREATION->value, $communication->getStatus());
    }
}
