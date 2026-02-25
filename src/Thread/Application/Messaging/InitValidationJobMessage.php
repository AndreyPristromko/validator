<?php

namespace App\Thread\Application\Messaging;

final class InitValidationJobMessage
{
    private string $content;
    private ?string $requestId = null;
    private ?string $delayKey = null;
    private ?string $backendUrl = null;

    public function __construct(
        string $content,
        ?string $requestId = null,
        ?string $delayKey = null,
        ?string $backendUrl = null
    )
    {
        $this->content = $content;
        $this->requestId = $requestId;
        $this->delayKey = $delayKey;
        $this->backendUrl = $backendUrl;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    public function getDelayKey(): ?string
    {
        return $this->delayKey;
    }

    public function getBackendUrl(): ?string
    {
        return $this->backendUrl;
    }
}
