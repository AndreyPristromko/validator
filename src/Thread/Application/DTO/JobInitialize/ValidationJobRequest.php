<?php

declare(strict_types=1);

namespace App\Thread\Application\DTO\JobInitialize;

use Symfony\Component\Validator\Constraints as Assert;

class ValidationJobRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'batch is required')]
        #[Assert\Type(type: 'array', message: 'batch must be an array')]
        #[Assert\Count(min: 1, minMessage: 'At least one communication is required in batch')]
        #[Assert\All([
            new Assert\Collection([
                'analyze_job_id' => [
                    new Assert\NotBlank(message: 'analyze_job_id is required'),
                    new Assert\Type(type: 'string', message: 'analyze_job_id must be a string'),
                    new Assert\Uuid(message: 'analyze_job_id must be a valid UUID')
                ],
                'assistant_id' => [
                    new Assert\Type(type: ['string', 'null'], message: 'assistant_id must be a string or null'),
                    new Assert\Length(max: 255, maxMessage: 'assistant_id cannot be longer than {{ limit }} characters')
                ],
                'interaction_id' => [
                    new Assert\NotBlank(message: 'interaction_id is required'),
                    new Assert\Type(type: 'string', message: 'interaction_id must be a string'),
                    new Assert\Uuid(message: 'interaction_id must be a valid UUID')
                ],
                'conversation' => [
                    new Assert\Type(type: 'string', message: 'conversation must be a string'),
                ],
                'speech_id' => [
                    new Assert\Type(type: 'string', message: 'speech_id must be a string'),
                    new Assert\Length(max: 255, maxMessage: 'speech_id cannot be longer than {{ limit }} characters')
                ],
                'call_back_url' => [
                    new Assert\Type(type: 'string', message: 'call_back_url must be a string'),
                    new Assert\Url(message: 'call_back_url must be a valid URL')
                ],
                'system_prompt' => [
                    new Assert\NotBlank(message: 'system_prompt is required'),
                    new Assert\Type(type: 'string', message: 'system_prompt must be a string'),
                ],
                'qolio_interaction_url' => [
                    new Assert\Type(type: 'string', message: 'qolio_interaction_url must be a string'),
                    new Assert\Url(message: 'qolio_interaction_url must be a valid URL')
                ],
            ], allowExtraFields: true, allowMissingFields: true)
        ])]
        public readonly array $batch,

        #[Assert\NotBlank(message: 'rules is required')]
        #[Assert\Type(type: 'array', message: 'rules must be an array')]
        #[Assert\Collection([
            'questions_count' => [
                new Assert\NotBlank(message: 'questions_count is required'),
                new Assert\Type(type: 'int', message: 'questions_count must be an integer'),
                new Assert\GreaterThanOrEqual(value: 1, message: 'questions_count must be at least 1')
            ],
            'answer_rules' => [
                new Assert\NotBlank(message: 'answer_rules is required'),
                new Assert\Type(type: 'array', message: 'answer_rules must be an array'),
                new Assert\Count(min: 1, minMessage: 'At least one answer rule is required')
            ]
        ], allowExtraFields: true, allowMissingFields: false)]
        public readonly array $rules,

        #[Assert\NotBlank(message: 'metadata is required')]
        #[Assert\Type(type: 'array', message: 'metadata must be an array')]
        #[Assert\Collection([
            'organization_id' => [
                new Assert\NotBlank(message: 'organization_id is required'),
                new Assert\Type(type: 'string', message: 'organization_id must be a string'),
                new Assert\Uuid(message: 'organization_id must be a valid UUID')
            ],
            'checklist_id' => [
                new Assert\NotBlank(message: 'checklist_id is required'),
                new Assert\Type(type: 'string', message: 'checklist_id must be a string')
            ],
            'custom_fields_ids' => [
                new Assert\NotBlank(message: 'custom_fields_ids is required'),
                new Assert\Type(type: ['array', 'string'], message: 'custom_fields_ids must be an array or a string')
            ],
        ], allowExtraFields: true, allowMissingFields: false)]
        public array $metadata,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            batch: $data['batch'] ?? [],
            rules: $data['rules'] ?? [],
            metadata: $data['metadata'] ?? []
        );
    }

    public function toArray(): array
    {
        return [
            'batch' => $this->batch,
            'rules' => $this->rules,
            'metadata' => $this->metadata
        ];
    }

    public function getCommunications(): array
    {
        return $this->batch;
    }

    public function getRules(): array
    {
        return $this->rules;
    }

    public function getBatch(): array
    {
        return $this->batch;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }
}