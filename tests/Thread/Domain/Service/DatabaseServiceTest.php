<?php

declare(strict_types=1);

namespace App\Tests\Thread\Domain\Service;

use App\Thread\Domain\Service\DatabaseService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Exception;

class DatabaseServiceTest extends TestCase
{
    private DatabaseService $service;
    private EntityManagerInterface|MockObject $entityManager;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->service = new DatabaseService($this->entityManager);
    }

    public function testSaveCallsPersistAndFlush(): void
    {
        $entity = new \stdClass();

        $this->entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($entity);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $this->service->save($entity);
    }

    public function testPersistCallsEntityManagerPersist(): void
    {
        $entity = new \stdClass();

        $this->entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($entity);

        $this->service->persist($entity);
    }

    public function testFlushCallsEntityManagerFlush(): void
    {
        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $this->service->flush();
    }

    public function testExecuteInTransactionCommitsOnSuccess(): void
    {
        $expectedResult = 'test-result';
        $callback = function () use ($expectedResult) {
            return $expectedResult;
        };

        $this->entityManager
            ->expects($this->once())
            ->method('beginTransaction');

        $this->entityManager
            ->expects($this->once())
            ->method('commit');

        $this->entityManager
            ->expects($this->never())
            ->method('rollback');

        $result = $this->service->executeInTransaction($callback);

        $this->assertEquals($expectedResult, $result);
    }

    public function testExecuteInTransactionRollsBackOnException(): void
    {
        $exception = new Exception('Test exception');
        $callback = function () use ($exception) {
            throw $exception;
        };

        $this->entityManager
            ->expects($this->once())
            ->method('beginTransaction');

        $this->entityManager
            ->expects($this->never())
            ->method('commit');

        $this->entityManager
            ->expects($this->once())
            ->method('rollback');

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Test exception');

        $this->service->executeInTransaction($callback);
    }

    public function testExecuteInTransactionWithVoidCallback(): void
    {
        $callbackExecuted = false;
        $callback = function () use (&$callbackExecuted) {
            $callbackExecuted = true;
            // Void callback - не возвращает значение
        };

        $this->entityManager
            ->expects($this->once())
            ->method('beginTransaction');

        $this->entityManager
            ->expects($this->once())
            ->method('commit');

        $result = $this->service->executeInTransaction($callback);

        $this->assertTrue($callbackExecuted);
        $this->assertNull($result); // Void callback должен возвращать null
    }

    public function testExecuteInTransactionPreservesExceptionType(): void
    {
        $customException = new \InvalidArgumentException('Custom message', 123);
        $callback = function () use ($customException) {
            throw $customException;
        };

        $this->entityManager
            ->expects($this->once())
            ->method('beginTransaction');

        $this->entityManager
            ->expects($this->once())
            ->method('rollback');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Custom message');
        $this->expectExceptionCode(123);

        $this->service->executeInTransaction($callback);
    }
}
