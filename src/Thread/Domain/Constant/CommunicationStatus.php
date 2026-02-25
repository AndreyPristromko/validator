<?php

declare(strict_types=1);

namespace App\Thread\Domain\Constant;

enum CommunicationStatus: string
{
    case PENDING_CREATION = 'pending_creation';
    case INITIALIZING_CRITERIA = 'initializing_criteria';
    case PENDING_AI_SUBMISSION = 'pending_ai_submission';
    case AWAITING_AI_COMPLETION = 'awaiting_ai_completion';
    case VALIDATING_RESULTS = 'validating_results';
    case AGGREGATING_RESULTS = 'aggregating_results';
    case NOTIFYING_QOLIO = 'notifying_qolio';
    case COMPLETED = 'completed';
    case FAILED = 'failed';

    public static function communicationProcessingFinalStatuses(): array
    {
        return [
            self::COMPLETED,
            self::FAILED,
        ];
    }
}