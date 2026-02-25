<?php

namespace App\Thread\Application\Messaging;

use Ramsey\Uuid\UuidInterface;

interface ProcessCommunicationMessageInterface
{
    public function getCommunicationId(): UuidInterface;

    public function getMetadata(): ?array;

    public function getRequestId(): ?string;
    
    public function getDelayKey(): ?string;
}