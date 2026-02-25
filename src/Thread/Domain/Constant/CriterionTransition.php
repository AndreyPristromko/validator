<?php

declare(strict_types=1);

namespace App\Thread\Domain\Constant;

enum CriterionTransition: string
{
    case START_AI_SUBMISSION_PROCESS = 'start_ai_submission_process';
    case AI_SUBMISSION_INITIATED_SUCCESSFULLY = 'ai_submission_initiated_successfully';
    case AI_SUBMISSION_INITIATION_ERROR = 'ai_submission_initiation_error';
    case REPORT_AI_SUCCESS = 'report_ai_success';
    case REPORT_AI_FAILURE = 'report_ai_failure';
    case CRITERION_PROCESSING_ERROR = 'criterion_processing_error';
    case VALIDATION_AI_RESPONSE_SUCCESS = 'validation_ai_response_success';
    case VALIDATION_AI_RESPONSE_FORMAT_ERROR = 'validation_ai_response_format_error';
    case VALIDATION_AI_RESPONSE_LOGIC_ERROR = 'validation_ai_response_logic_error';
    case VALIDATION_AI_FAILURE_FATAL_ERROR = 'validation_ai_failure_fatal_error';
}
