<?php

namespace App\TextAnalysis\Application\DTO;

class ValidationRule
{
    public function __construct(
        private readonly string $bind,
        private readonly string $type,
        private readonly ?string $value
    ) {}

    public function getBind(): string
    {
        return $this->bind;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            bind: $data['bind'],
            type: $data['type'],
            value: $data['value']
        );
    }
} 