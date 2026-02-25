<?php

declare(strict_types=1);

namespace App\TextAnalysis\Domain\Enum;

enum AnalysisStatus: string
{
    case CREATED = 'created';
    case VALIDATING = 'validating';
    case VALID = 'valid';
    case INVALID = 'invalid';
    case SENT = 'sent';
}