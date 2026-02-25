<?php

declare(strict_types=1);

namespace App\Tests\Thread\Domain\Constant;

use App\Thread\Domain\Constant\CriterionStatus;
use PHPUnit\Framework\TestCase;

class CriterionStatusTest extends TestCase
{
    public function testEnumValues(): void
    {
        $this->assertEquals('pending_ai_submission', CriterionStatus::PENDING_AI_SUBMISSION->value);
        $this->assertEquals('submission_to_ai_in_progress', CriterionStatus::SUBMISSION_TO_AI_IN_PROGRESS->value);
        $this->assertEquals('awaiting_ai_callback', CriterionStatus::AWAITING_AI_CALLBACK->value);
        $this->assertEquals('ai_validated', CriterionStatus::AI_VALIDATED->value);
        $this->assertEquals('ai_failed', CriterionStatus::AI_FAILED->value);
    }

    public function testAnalysisFinalStatuses(): void
    {
        $expected = [
            CriterionStatus::AI_VALIDATED,
            CriterionStatus::AI_FAILED,
            CriterionStatus::SUBMISSION_INITIATION_FAILED,
        ];

        $this->assertEquals($expected, CriterionStatus::analysisFinalStatuses());
    }

    public function testValidationFinalStatuses(): void
    {
        $expected = [
            CriterionStatus::VALIDATION_SUCCEEDED,
            CriterionStatus::VALIDATION_FAILED_FORMAT,
            CriterionStatus::VALIDATION_FAILED_LOGIC,
            CriterionStatus::AI_PROCESSING_HALTED,
        ];

        $this->assertEquals($expected, CriterionStatus::validationFinalStatuses());
    }

    public function testValidationErrorStatuses(): void
    {
        $expected = [
            CriterionStatus::AI_FAILED,
            CriterionStatus::SUBMISSION_INITIATION_FAILED,
            CriterionStatus::VALIDATION_FAILED_FORMAT,
            CriterionStatus::VALIDATION_FAILED_LOGIC,
            CriterionStatus::AI_PROCESSING_HALTED,
        ];

        $this->assertEquals($expected, CriterionStatus::validationErrorStatuses());
    }
}
