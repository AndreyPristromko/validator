<?php

declare(strict_types=1);

namespace Tests\Thread\Domain\Service;

use App\Thread\Domain\Constant\ValidationJobStatus;
use App\Thread\Domain\Entity\ValidationJob;
use App\Thread\Domain\Exception\EntityProcessingException;
use App\Thread\Domain\Service\ValidationJobService;
use PHPUnit\Framework\TestCase;

class ValidationJobServiceTest extends TestCase
{
    private ValidationJobService $service;

    protected function setUp(): void
    {
        $this->service = new ValidationJobService();
    }

    /**
     * @dataProvider rulesDataProvider
     */
    public function testCreateNewWithRules(?array $rules, bool $shouldHaveRules): void
    {
        $validationJob = $this->service->createNew($rules);

        $this->assertInstanceOf(ValidationJob::class, $validationJob);
        $this->assertEquals(ValidationJobStatus::PROCESSING->value, $validationJob->getStatus());
        $this->assertNotEmpty($validationJob->getId());

        if ($shouldHaveRules) {
            $this->assertEquals($rules, $validationJob->getRules());
        } else {
            $this->assertNull($validationJob->getRules());
        }
    }

    public static function rulesDataProvider(): array
    {
        return [
            'with_simple_rules' => [
                ['questions_count' => 5],
                true
            ],
            'with_complex_rules' => [
                [
                    'questions_count' => 10,
                    'answer_rules' => [
                        'q1' => ['bind' => 'question', 'type' => 'scale'],
                        'q2' => ['bind' => 'custom_field', 'type' => 'string']
                    ]
                ],
                true
            ],
            'with_empty_rules' => [
                [],
                true
            ],
            'without_rules' => [
                null,
                false
            ],
        ];
    }

    public function testCreateNewDefaultStatus(): void
    {
        $validationJob = $this->service->createNew();

        $this->assertEquals(ValidationJobStatus::PROCESSING->value, $validationJob->getStatus());
    }

    public function testCreateNewGeneratesId(): void
    {
        $validationJob1 = $this->service->createNew();
        $validationJob2 = $this->service->createNew();

        $this->assertNotEmpty($validationJob1->getId());
        $this->assertNotEmpty($validationJob2->getId());
        $this->assertNotEquals($validationJob1->getId(), $validationJob2->getId());
    }

    /**
     * @dataProvider multipleCreationDataProvider
     */
    public function testMultipleCreation(array $rulesSet): void
    {
        $validationJobs = [];
        
        foreach ($rulesSet as $rules) {
            $validationJobs[] = $this->service->createNew($rules);
        }

        // Проверяем, что все объекты созданы корректно
        $this->assertCount(count($rulesSet), $validationJobs);
        
        foreach ($validationJobs as $index => $validationJob) {
            $this->assertInstanceOf(ValidationJob::class, $validationJob);
            $this->assertEquals(ValidationJobStatus::PROCESSING->value, $validationJob->getStatus());
            $this->assertEquals($rulesSet[$index], $validationJob->getRules());
        }

        // Проверяем уникальность ID
        $ids = array_map(fn($job) => $job->getId()->toString(), $validationJobs);
        $this->assertEquals(count($ids), count(array_unique($ids)));
    }

    public static function multipleCreationDataProvider(): array
    {
        return [
            'multiple_different_rules' => [
                [
                    ['questions_count' => 1],
                    ['questions_count' => 2, 'type' => 'simple'],
                    ['questions_count' => 3, 'complexity' => 'high'],
                ]
            ],
        ];
    }

    public function testCreateNewDoesNotThrowExceptionForValidInput(): void
    {
        // Тест проверяет, что метод не выбрасывает исключения при корректных данных
        $this->expectNotToPerformAssertions();
        
        $this->service->createNew();
        $this->service->createNew(['questions_count' => 5]);
        $this->service->createNew([]);
    }
}
