<?php

namespace App\TextAnalysis\Application\DTO;

class ValidationResponse
{
    public function __construct(
        private readonly array $message,
        private readonly bool $isValid,
        private readonly ?array $errors = null,
        private readonly ?array $validationProcess = null
    ) {}

    public function getMessage(): array
    {
        return $this->message;
    }

    public function isValid(): bool
    {
        return $this->isValid;
    }

    public function getErrors(): ?array
    {
        return $this->errors;
    }

    public function getValidationProcess(): ?array
    {
        return $this->validationProcess;
    }

    public function toArray(): array
    {
        return [
            'message' => $this->message,
            'is_valid' => $this->isValid,
            'errors' => $this->errors,
            'validation_process' => $this->validationProcess
        ];
    }
} 