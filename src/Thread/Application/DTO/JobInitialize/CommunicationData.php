<?php

namespace App\Thread\Application\DTO\JobInitialize;

use Ramsey\Uuid\UuidInterface;

class CommunicationData
{
    public array $criteria = [];
    public UuidInterface $analyze_job_id;
    public ?string $assistant_id;
    public string $interaction_id;
    public string $conversation;
    public string $speech_id;

    public string $system_prompt;
    public ?string $call_back_url = null;
    public ?string $qolio_interaction_url = null;

    public function __construct()
    {
        $this->criteria = [];
    }
}