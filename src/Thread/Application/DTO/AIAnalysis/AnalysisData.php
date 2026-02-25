<?php

namespace App\Thread\Application\DTO\AIAnalysis;

use Symfony\Component\Validator\Constraints as Assert;

class AnalysisData
{
    #[Assert\NotBlank(message: "Поле code обязательно")]
    #[Assert\Type(type: 'integer', message: "Поле code должно быть числом")]
    public int $code;

    #[Assert\NotBlank(message: "Поле message обязательно")]
    public array $message;

    #[Assert\Type(type: 'string', message: "Поле id должно быть строкой")]
    public string $id;

    #[Assert\Type(type: 'string', message: "Поле speech_id должно быть строкой")]
    public string $speech_id;

    #[Assert\NotBlank(message: "Поле source_metadata обязательно")]
    #[Assert\Type(type: 'array', message: "Поле source_metadata должно быть массивом")]
    #[Assert\Collection([
        'analyze_job_id' => [
            new Assert\NotBlank(message: 'Поле analyze_job_id обязательно'),
            new Assert\Type(type: 'string', message: 'Поле analyze_job_id должно быть строкой')
        ],
        'communication_id' => [
            new Assert\NotBlank(message: 'Поле communication_id обязательно'),
            new Assert\Type(type: 'string', message: 'Поле communication_id должно быть строкой')
        ],
        'request_id' => [
            new Assert\NotBlank(message: 'Поле request_id обязательно'),
            new Assert\Type(type: 'string', message: 'Поле request_id должно быть строкой')
        ],
        'interaction_id' => [
            new Assert\NotBlank(message: 'Поле interaction_id обязательно')
        ],
        'organization_id' => [
            new Assert\NotBlank(message: 'Поле organization_id обязательно')
        ],
        'checklist_id' => [
            new Assert\NotBlank(message: 'Поле checklist_id обязательно')
        ],
        'custom_fields_id' => [
            new Assert\NotBlank(message: 'Поле custom_fields_id обязательно')
        ]
    ], allowExtraFields: true, allowMissingFields: true)]
    public array $source_metadata;

    public static function fromData(array $data): self
    {
        $instance = new self();
        $instance->code = $data['code'];
        $instance->message = $data['message'];
        $instance->id = $data['id'];
        $instance->speech_id = $data['speech_id'];
        $instance->source_metadata = $data['source_metadata'];
        
        return $instance;
    }

    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'message' => $this->message,
            'id' => $this->id,
            'speech_id' => $this->speech_id,
            'source_metadata' => $this->source_metadata,
        ];
    }
}