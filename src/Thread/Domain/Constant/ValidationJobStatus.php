<?php

declare(strict_types=1);

namespace App\Thread\Domain\Constant;

enum ValidationJobStatus: string
{
    case PROCESSING = 'processing';
    case FINISHED = 'finished';
}
