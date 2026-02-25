<?php

declare(strict_types=1);

namespace App\TextAnalysis\Domain\ValueObject;

final class ValidationMessage
{
    public const QOLIO_AI_INVALID_ANSWER = 'Похоже, Qolio AI не смог дать корректный ответ на данный критерий.';
    public const DEFAULT_ANSWER = 'na';
    public const AUTO_FILLED_ACTION = 'Добавлен ответ по умолчанию';
    public const FIELD_TYPE_QUESTION = 'question';
    public const STATUS_AUTO_FILLED = 'auto_filled';
    public const INVALID_ANSWER_RULE = 'Значение ответа не соответствует правилам валидации.';
    public const MISSING_ANSWER_RULE = 'Значение ответа должно присутствовать в любом случае.';
    public const EXPECTED_FORMAT_ANSWER = 'Ответ на вопрос';
    public const MISSING_ANSWER_REASON = 'В ответе отсутствовал данный вопрос';

    private function __construct()
    {
        // Prevent instantiation
    }
} 