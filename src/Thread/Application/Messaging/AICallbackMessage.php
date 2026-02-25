<?php

declare(strict_types=1);

namespace App\Thread\Application\Messaging;

final class AICallbackMessage
{
    public function __construct(
        private readonly string $jsonData,
    ) {
    }

    public function getJsonData(): string
    {
        return $this->jsonData;
    }
}