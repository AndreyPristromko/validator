<?php

declare(strict_types=1);

namespace Tests\Thread\Domain\Entity;

use App\Thread\Domain\Constant\ValidationJobStatus;
use App\Thread\Domain\Entity\ValidationJob;
use PHPUnit\Framework\TestCase;

class ValidationJobTest extends TestCase
{
    /**
     * @dataProvider validationJobDataProvider
     */
    public function testValidationJobCreation(string $status, ?array $rules, bool $expectsRules): void
    {
        $validationJob = new ValidationJob();
        $validationJob->setStatus($status);
        
        if ($rules !== null) {
            $validationJob->setRules($rules);
        }

        $this->assertEquals($status, $validationJob->getStatus());
        $this->assertNotEmpty($validationJob->getId());
        
        if ($expectsRules) {
            $this->assertEquals($rules, $validationJob->getRules());
        } else {
            $this->assertNull($validationJob->getRules());
        }
    }

    public static function validationJobDataProvider(): array
    {
        return [
            'processing_with_rules' => [
                ValidationJobStatus::PROCESSING->value,
                ['questions_count' => 5, 'answer_rules' => ['q1' => 'rule1']],
                true
            ],
            'processing_without_rules' => [
                ValidationJobStatus::PROCESSING->value,
                null,
                false
            ],
            'finished_with_rules' => [
                ValidationJobStatus::FINISHED->value,
                ['questions_count' => 3, 'answer_rules' => ['q2' => 'rule2']],
                true
            ],
            'finished_without_rules' => [
                ValidationJobStatus::FINISHED->value,
                null,
                false
            ],
        ];
    }

    /**
     * @dataProvider statusUpdateDataProvider
     */
    public function testStatusUpdate(string $initialStatus, string $newStatus): void
    {
        $validationJob = new ValidationJob();
        $validationJob->setStatus($initialStatus);
        
        $this->assertEquals($initialStatus, $validationJob->getStatus());
        
        $validationJob->setStatus($newStatus);
        $this->assertEquals($newStatus, $validationJob->getStatus());
    }

    public static function statusUpdateDataProvider(): array
    {
        return [
            'processing_to_finished' => [
                ValidationJobStatus::PROCESSING->value,
                ValidationJobStatus::FINISHED->value
            ],
        ];
    }

    /**
     * @dataProvider rulesDataProvider
     */
    public function testRulesHandling(array $rules, array $expectedRules): void
    {
        $validationJob = new ValidationJob();
        $validationJob->setRules($rules);

        $this->assertEquals($expectedRules, $validationJob->getRules());
    }

    public static function rulesDataProvider(): array
    {
        return [
            'simple_rules' => [
                ['questions_count' => 1],
                ['questions_count' => 1]
            ],
            'complex_rules' => [
                [
                    'questions_count' => 10,
                    'answer_rules' => [
                        'q1' => ['bind' => 'question', 'type' => 'scale'],
                        'q2' => ['bind' => 'custom_field', 'type' => 'string']
                    ]
                ],
                [
                    'questions_count' => 10,
                    'answer_rules' => [
                        'q1' => ['bind' => 'question', 'type' => 'scale'],
                        'q2' => ['bind' => 'custom_field', 'type' => 'string']
                    ]
                ]
            ],
            'empty_rules' => [
                [],
                []
            ],
        ];
    }
}
