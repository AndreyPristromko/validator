<?php

namespace App\TextAnalysis\Application\DTO;

class TextAnalysisMessage
{
    public function __construct(
        private readonly string $model,
        private readonly int $tokens,
        private readonly int $code,
        private readonly array $message,
        private readonly string $id,
        private readonly int $promptTokens,
        private readonly int $completionTokens,
        private readonly string $speechId,
        private readonly ?string $callCreationDate,
        private readonly array $sourceMetadata
    ) {}

    public function getModel(): string
    {
        return $this->model;
    }

    public function getTokens(): int
    {
        return $this->tokens;
    }

    public function getCode(): int
    {
        return $this->code;
    }

    public function getMessage(): array
    {
        return $this->message;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getPromptTokens(): int
    {
        return $this->promptTokens;
    }

    public function getCompletionTokens(): int
    {
        return $this->completionTokens;
    }

    public function getSpeechId(): string
    {
        return $this->speechId;
    }

    public function getCallCreationDate(): ?string
    {
        return $this->callCreationDate;
    }

    public function getSourceMetadata(): array
    {
        return $this->sourceMetadata;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            model: $data['model'],
            tokens: $data['tokens'],
            code: $data['code'],
            message: $data['message'],
            id: $data['id'],
            promptTokens: $data['prompt_tokens'],
            completionTokens: $data['completion_tokens'],
            speechId: $data['speech_id'],
            callCreationDate: $data['call_creation_date'],
            sourceMetadata: $data['source_metadata']
        );
    }
} 