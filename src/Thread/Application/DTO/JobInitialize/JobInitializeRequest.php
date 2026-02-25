<?php

declare(strict_types=1);

namespace App\Thread\Application\DTO\JobInitialize;

/**
 * DTO для запроса инициализации задачи валидации
 * Теперь является простым контейнером данных
 */
class JobInitializeRequest
{
    /** @var CommunicationData[] */
    private array $communications = [];
    
    private ?array $rules;

    private ?array $metadata;

    /**
     * @param CommunicationData[] $communications
     * @param array|null $rules
     */
    public function __construct(array $communications, ?array $rules = null, ?array $metadata = null)
    {
        $this->communications = $communications;
        $this->rules = $rules;
        $this->metadata = $metadata;
    }

    /**
     * @return CommunicationData[]
     */
    public function getCommunications(): array
    {
        return $this->communications;
    }

    public function getRules(): ?array
    {
        return $this->rules;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }
}