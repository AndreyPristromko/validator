<?php

namespace App\Thread\Application\Messaging;

use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

final class ProcessCommunicationMessage implements ProcessCommunicationMessageInterface
{
    private string $communicationId;
    private ?array $metadata = null;
    private ?string $requestId = null;
    private ?string $delayKey = null;

    public function __construct(
        string $communicationId, 
        ?array $metadata = null, 
        ?string $requestId = null, 
        ?string $delayKey = null
    ) {
        $this->communicationId = $communicationId;
        $this->metadata = $metadata;
        $this->requestId = $requestId;
        $this->delayKey = $delayKey;
    }

    public function getCommunicationId(): UuidInterface
    {
        return Uuid::fromString($this->communicationId);
    }

    public function getCommunicationIdAsString(): string
    {
        return $this->communicationId;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    public function getDelayKey(): ?string
    {
        return $this->delayKey;
    }
}