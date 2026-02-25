<?php

declare(strict_types=1);

namespace App\Tests\Thread\Domain\Constant;

use App\Thread\Domain\Constant\CommunicationStatus;
use PHPUnit\Framework\TestCase;

class CommunicationStatusTest extends TestCase
{
    public function testEnumValues(): void
    {
        $this->assertEquals('pending_creation', CommunicationStatus::PENDING_CREATION->value);
        $this->assertEquals('initializing_criteria', CommunicationStatus::INITIALIZING_CRITERIA->value);
        $this->assertEquals('awaiting_ai_completion', CommunicationStatus::AWAITING_AI_COMPLETION->value);
        $this->assertEquals('validating_results', CommunicationStatus::VALIDATING_RESULTS->value);
        $this->assertEquals('aggregating_results', CommunicationStatus::AGGREGATING_RESULTS->value);
        $this->assertEquals('notifying_qolio', CommunicationStatus::NOTIFYING_QOLIO->value);
        $this->assertEquals('completed', CommunicationStatus::COMPLETED->value);
        $this->assertEquals('failed', CommunicationStatus::FAILED->value);
    }

    public function testCommunicationProcessingFinalStatuses(): void
    {
        $expected = [
            CommunicationStatus::COMPLETED,
            CommunicationStatus::FAILED,
        ];

        $this->assertEquals($expected, CommunicationStatus::communicationProcessingFinalStatuses());
    }
}
