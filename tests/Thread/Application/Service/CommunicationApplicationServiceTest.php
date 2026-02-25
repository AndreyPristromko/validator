<?php

declare(strict_types=1);

namespace Tests\Thread\Application\Service;

use App\Thread\Application\DTO\JobInitialize\CommunicationData;
use App\Thread\Application\Service\EntityApplication\CommunicationApplicationService;
use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Service\CommunicationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

class CommunicationApplicationServiceTest extends TestCase
{
    private CommunicationApplicationService $service;
    private CommunicationService&MockObject $mockDomainService;
    private EntityManagerInterface&MockObject $mockEntityManager;

    protected function setUp(): void
    {
        $this->mockDomainService = $this->createMock(CommunicationService::class);
        $this->mockEntityManager = $this->createMock(EntityManagerInterface::class);
        
        $this->service = new CommunicationApplicationService(
            $this->mockDomainService,
            $this->mockEntityManager
        );
    }

    public function testCreate(): void
    {
        $data = new CommunicationData();
        $data->analyze_job_id = Uuid::uuid4();
        $data->assistant_id = 'test_assistant';
        
        $validationJobId = Uuid::uuid4();
        $expectedCommunication = $this->createMock(Communication::class);

        $this->mockDomainService
            ->expects($this->once())
            ->method('createFromData')
            ->with($data, $validationJobId)
            ->willReturn($expectedCommunication);

        $this->mockEntityManager
            ->expects($this->once())
            ->method('persist')
            ->with($expectedCommunication);

        $this->mockEntityManager
            ->expects($this->once())
            ->method('flush');

        $result = $this->service->create($data, $validationJobId);

        $this->assertSame($expectedCommunication, $result);
    }

    public function testCreateCallsMethodsInCorrectOrder(): void
    {
        $data = new CommunicationData();
        $data->analyze_job_id = Uuid::uuid4();
        $validationJobId = Uuid::uuid4();
        $communication = $this->createMock(Communication::class);

        $callOrder = [];

        $this->mockDomainService
            ->expects($this->once())
            ->method('createFromData')
            ->willReturnCallback(function() use (&$callOrder, $communication) {
                $callOrder[] = 'createFromData';
                return $communication;
            });

        $this->mockEntityManager
            ->expects($this->once())
            ->method('persist')
            ->willReturnCallback(function() use (&$callOrder) {
                $callOrder[] = 'persist';
            });

        $this->mockEntityManager
            ->expects($this->once())
            ->method('flush')
            ->willReturnCallback(function() use (&$callOrder) {
                $callOrder[] = 'flush';
            });

        $this->service->create($data, $validationJobId);

        $this->assertEquals(['createFromData', 'persist', 'flush'], $callOrder);
    }
}
