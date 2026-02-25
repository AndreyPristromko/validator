<?php

declare(strict_types=1);

namespace App\Thread\Application\Service;

class SummarizeContextService
{
    private ?string $delayKey = null;

    public function setDelayKey(?string $delayKey): void
    {
        $this->delayKey = $delayKey;
    }

    public function getDelayKey(): ?string
    {
        return $this->delayKey;
    }

    public function hasDelayKey(): bool
    {
        return !empty($this->delayKey);
    }

    public function clear(): void
    {
        $this->delayKey = null;
    }
}
