<?php


declare(strict_types=1);

namespace App\TextAnalysis\Domain\Service;

class ValidationResult
{
    public function __construct(
        private readonly bool  $isValid,
        private readonly array $validatedData = []
    )
    {
    }

    public function isValid(): bool
    {
        return $this->isValid;
    }

    public function getValidatedData(): array
    {
        if (!$this->isValid) {
            throw new \LogicException('Cannot get validated data for invalid result');
        }

        return $this->validatedData;
    }
}