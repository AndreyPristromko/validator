<?php

namespace App\Thread\Application\DTO\JobInitialize;

class CriterionData
{
    public string $system_prompt;
    public string $conversation;
    public string $speech_id;
    public string $call_back_url;
    public ?string $qolio_interaction_url = null;
    public string $prompt_id;
}