<?php

declare(strict_types=1);

namespace App\Thread\Domain\Constant;

enum CriterionStatus: string
{
    case PENDING_AI_SUBMISSION = 'pending_ai_submission';
    case SUBMISSION_TO_AI_IN_PROGRESS = 'submission_to_ai_in_progress';
    case AWAITING_AI_CALLBACK = 'awaiting_ai_callback';
    case AI_VALIDATED = 'ai_validated';
    case AI_FAILED = 'ai_failed';
    case SUBMISSION_INITIATION_FAILED = 'submission_initiation_failed';
    case VALIDATION_SUCCEEDED = 'validation_succeeded';
    case VALIDATION_FAILED_FORMAT = 'validation_failed_format';
    case VALIDATION_FAILED_LOGIC = 'validation_failed_logic';
    case AI_PROCESSING_HALTED = 'ai_processing_halted';

    public static function analysisFinalStatuses(): array
    {
        return [
            self::AI_VALIDATED,
            self::AI_FAILED,
            self::SUBMISSION_INITIATION_FAILED,
        ];
    }

    public static function validationFinalStatuses(): array
    {
        return [
            self::VALIDATION_SUCCEEDED,
            self::VALIDATION_FAILED_FORMAT,
            self::VALIDATION_FAILED_LOGIC,
            self::AI_PROCESSING_HALTED,
        ];
    }

    public static function validationErrorStatuses(): array
    {
        return [
            self::AI_FAILED,
            self::SUBMISSION_INITIATION_FAILED,
            self::VALIDATION_FAILED_FORMAT,
            self::VALIDATION_FAILED_LOGIC,
            self::AI_PROCESSING_HALTED,
        ];
    }
}