<?php

namespace App\Thread\Application\DTO\AIAnalysis;

use Symfony\Component\Validator\Constraints as Assert;

class AIResponseValidation
{
    #[Assert\NotBlank(message: "Поле message обязательно")]
    #[Assert\Type(type: 'array', message: "Поле message должно быть массивом")]
    #[Assert\All([
        new Assert\Collection([
            'answer' => [
                new Assert\NotBlank(message: 'Поле answer обязательно'),
                new Assert\NotNull(message: 'Поле answer не может быть null'),
                new Assert\Expression('this != ""', message: 'Поле answer не может быть пустой строкой')
            ],
            'comment' => new Assert\Optional([
                new Assert\Type(type: 'string', message: 'Поле comment должно быть строкой')
            ])
        ], allowExtraFields: true, allowMissingFields: false)
    ])]
    public array $message;
    public int $code;
    public array $source_metadata;

    public static function fromData(array $aiResponse): self
    {
        $instance = new self();
        $instance->message = $aiResponse['message'] ?? [];
        $instance->code = $aiResponse['code'];
        $instance->source_metadata = $aiResponse['source_metadata'];
        return $instance;
    }
}
