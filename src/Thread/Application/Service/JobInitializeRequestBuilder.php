<?php

declare(strict_types=1);

namespace App\Thread\Application\Service;

use App\Thread\Application\DTO\JobInitialize\CommunicationData;
use App\Thread\Application\DTO\JobInitialize\CriterionData;
use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * Строитель для создания JobInitializeRequest из сырых данных
 */
class JobInitializeRequestBuilder
{
    public function __construct(
        private readonly SystemPromptParser $systemPromptParser,
    ) {
    }

    /**
     * Создает массив CommunicationData из сырых данных batch
     * 
     * @param array $batch
     * @param string|null $defaultCallbackUrl
     * @return CommunicationData[]
     * @throws InvalidArgumentException
     */
    public function buildCommunications(array $batch, ?string $defaultCallbackUrl = null): array
    {
        $communications = [];
        
        foreach ($batch as $index => $communicationData) {
            $this->validateCommunicationData($communicationData, $index);
            
            $communication = new CommunicationData();
            $communication->analyze_job_id = Uuid::fromString($communicationData['analyze_job_id']);
            $communication->assistant_id = $communicationData['assistant_id'];
            $communication->interaction_id = $communicationData['interaction_id'];
            $communication->conversation = $communicationData['conversation'];
            $communication->speech_id = $communicationData['speech_id'];
            $communication->call_back_url = $communicationData['call_back_url'] ?? $defaultCallbackUrl;
            $communication->qolio_interaction_url = $communicationData['qolio_interaction_url'] ?? null;
            $communication->system_prompt = $communicationData['system_prompt'];

            $communication->criteria = $this->buildCriteria(
                $communicationData,
                $defaultCallbackUrl
            );

            $communications[] = $communication;
        }

        return $communications;
    }

    private function validateCommunicationData(array $data, int $index): void
    {
        $requiredFields = ['analyze_job_id', 'conversation', 'speech_id', 'system_prompt', 'interaction_id'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty(trim((string)$data[$field]))) {
                throw new InvalidArgumentException("Поле '{$field}' обязательно для коммуникации #{$index}");
            }
        }

        // Валидация assistant_id
        if (isset($data['assistant_id']) && $data['assistant_id'] !== null && empty(trim((string)$data['assistant_id']))) {
            throw new InvalidArgumentException("Поле 'assistant_id' не может быть пустым для коммуникации #{$index}");
        }

        // Валидация UUID
        try {
            Uuid::fromString($data['analyze_job_id']);
        } catch (\Exception $e) {
            throw new InvalidArgumentException("Невалидный UUID для analyze_job_id в коммуникации #{$index}: " . $e->getMessage());
        }
    }

    /**
     * @return CriterionData[]
     */
    private function buildCriteria(array $communicationData, ?string $defaultCallbackUrl): array
    {
        $systemPromptArray = $this->systemPromptParser->parse($communicationData['system_prompt']);
        $criteria = [];

        foreach ($systemPromptArray as $criterionKey => $criterionConfig) {
            $this->validateCriterionConfig($criterionConfig, $criterionKey);

            $criterionData = new CriterionData();
            $criterionData->system_prompt = $this->buildSystemPromptString($criterionKey, $criterionConfig);
            $criterionData->conversation = 'Транскрипция для анализа: ' . $communicationData['conversation'];
            $criterionData->speech_id = $communicationData['speech_id'];
            $criterionData->call_back_url = $communicationData['call_back_url'] ?? $defaultCallbackUrl;
            $criterionData->qolio_interaction_url = $communicationData['qolio_interaction_url'] ?? null;
            $criterionData->prompt_id = $criterionKey;

            $criteria[] = $criterionData;
        }

        return $criteria;
    }

    private function validateCriterionConfig(array $config, string $key): void
    {
        if (!isset($config['question']) || !isset($config['rules'])) {
            throw new InvalidArgumentException("Критерий '{$key}' должен содержать 'question' и 'rules'");
        }

        if (empty(trim($config['question'])) || empty(trim($config['rules']))) {
            throw new InvalidArgumentException("Поля 'question' и 'rules' не могут быть пустыми для критерия '{$key}'");
        }
    }

    private function buildSystemPromptString(string $key, array $config): string
    {
        return "$key: {question: {$config['question']}, rules: {$config['rules']}}";
    }
}
