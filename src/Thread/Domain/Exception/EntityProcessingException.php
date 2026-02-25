<?php

declare(strict_types=1);

namespace App\Thread\Domain\Exception;

use RuntimeException;
use Throwable;

class EntityProcessingException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly array $context = [],
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function getContext(): array
    {
        return $this->context;
    }
}
