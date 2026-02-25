<?php

declare(strict_types=1);

namespace Tests\Thread\Application\Service;

use App\Thread\Application\Service\EntityApplication\ValidationJobApplicationService;
use App\Thread\Domain\Constant\ValidationJobStatus;
use App\Thread\Domain\Entity\ValidationJob;
use App\Thread\Domain\Service\ValidationJobService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ValidationJobApplicationServiceTest extends TestCase
{
    private ValidationJobApplicationService $service;
    private ValidationJobService&MockObject $domainServiceMock;
    private EntityManagerInterface&MockObject $entityManagerMock;

    protected function setUp(): void
    {
        $this->domainServiceMock = $this->createMock(ValidationJobService::class);
        $this->entityManagerMock = $this->createMock(EntityManagerInterface::class);
        
        $this->service = new ValidationJobApplicationService(
            $this->domainServiceMock,
            $this->entityManagerMock
        );
    }

    /**
     * @dataProvider createRulesDataProvider
     */
    public function testCreate(?array $rules): void
    {
        $validationJob = new ValidationJob();
        
        $this->domainServiceMock
            ->expects($this->once())
            ->method('createNew')
            ->with($rules)
            ->willReturn($validationJob);

        $this->entityManagerMock
            ->expects($this->once())
            ->method('persist')
            ->with($validationJob);

        $this->entityManagerMock
            ->expects($this->once())
            ->method('flush');

        $result = $this->service->create($rules);

        $this->assertSame($validationJob, $result);
    }

    public static function createRulesDataProvider(): array
    {
        return [
            'with_rules' => [
                ['questions_count' => 5, 'complexity' => 'high']
            ],
            'with_empty_rules' => [
                []
            ],
            'without_rules' => [
                null
            ],
        ];
    }

    /**
     * @dataProvider statusUpdateDataProvider
     */
    public function testUpdateStatus(ValidationJobStatus $status): void
    {
        $validationJob = new ValidationJob();
        
        $this->entityManagerMock
            ->expects($this->once())
            ->method('persist')
            ->with($validationJob);

        $this->entityManagerMock
            ->expects($this->once())
            ->method('flush');

        $this->service->updateStatus($validationJob, $status);

        $this->assertEquals($status->value, $validationJob->getStatus());
    }

    public static function statusUpdateDataProvider(): array
    {
        return [
            'processing_status' => [ValidationJobStatus::PROCESSING],
            'finished_status' => [ValidationJobStatus::FINISHED],
        ];
    }

    public function testCreateCallsCorrectMethods(): void
    {
        $rules = ['test' => 'value'];
        $validationJob = new ValidationJob();

        // Проверяем точную последовательность вызовов
        $this->domainServiceMock
            ->expects($this->once())
            ->method('createNew')
            ->with($this->identicalTo($rules))
            ->willReturn($validationJob);

        $this->entityManagerMock
            ->expects($this->once())
            ->method('persist')
            ->with($validationJob);

        $this->entityManagerMock
            ->expects($this->once())
            ->method('flush');

        $result = $this->service->create($rules);
        $this->assertSame($validationJob, $result);
    }

    public function testUpdateStatusChangesJobStatus(): void
    {
        $validationJob = new ValidationJob();
        $initialStatus = ValidationJobStatus::PROCESSING;
        $newStatus = ValidationJobStatus::FINISHED;
        
        $validationJob->setStatus($initialStatus->value);
        
        $this->entityManagerMock
            ->expects($this->once())
            ->method('persist')
            ->with($validationJob);

        $this->entityManagerMock
            ->expects($this->once())
            ->method('flush');

        $this->service->updateStatus($validationJob, $newStatus);

        $this->assertEquals($newStatus->value, $validationJob->getStatus());
        $this->assertNotEquals($initialStatus->value, $validationJob->getStatus());
    }
}
