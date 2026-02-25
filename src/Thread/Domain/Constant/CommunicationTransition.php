<?php

declare(strict_types=1);

namespace App\Thread\Domain\Constant;

enum CommunicationTransition: string
{
    case PROCESS_INITIAL_COMMUNICATION = 'process_initial_communication';
    case FINISH_CRITERIA_INITIALIZATION = 'finish_criteria_initialization';
    case START_AI_SUBMISSION_PROCESS = 'start_ai_submission_process';
    case ALL_CRITERIA_FINALIZED = 'all_criteria_finalized';
    case ALL_CRITERIA_VALIDATED = 'all_criteria_validated';
    case PREPARE_FOR_QOLIO_NOTIFICATION = 'prepare_for_qolio_notification';
    case QOLIO_NOTIFICATION_SUCCEEDED = 'qolio_notification_succeeded';
    case QOLIO_NOTIFICATION_FAILED = 'qolio_notification_failed';
    case AI_CALLBACK_PROCESSING_FAILED = 'ai_callback_processing_failed';
    case COMMUNICATION_PROCESSING_ERROR = 'communication_processing_error';
}
