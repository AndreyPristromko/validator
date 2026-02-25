<?php

declare(strict_types=1);

namespace App\TextAnalysis\Domain\Service;

use App\TextAnalysis\Application\DTO\ValidationResponse;
use App\TextAnalysis\Domain\ValueObject\ValidationMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Config\Definition\Exception\Exception;

class TextValidationService
{
    private const ERROR_TYPE_RESPONSE = 'response_error';
    private const ERROR_TYPE_ANALYZE_LIMIT = 'analyze_limit_error';
    private const ERROR_TYPE_STRUCTURE = 'structure_error';
    private const ERROR_TYPE_ANSWER_FORMAT = 'answer_format_error';
    private const ERROR_TYPE_DB = 'database_error';
    private const ERROR_TYPE_CUSTOM_FIELDS = 'custom_fields_error';
    private const ERROR_TYPE_SCORING = 'scoring_error';

    private array $errors = [];
    private array $invalidAnswers = [];

    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    public function validate(array $message, array $rules): ValidationResponse
    {
        try {
            $this->logger->info('Начало валидации', [
                'message' => $message,
                'file' => __FILE__,
                'line' => __LINE__,
                'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
            ]);
            $this->errors = []; // Reset errors at the start of validation

            $message = $this->normalizeMessageAnswers($message);
            
            // Step 1: Validate communication request success
            if (!$this->validateCommunicationRequestSuccess($message)) {
                $this->logger->error('Ошибка валидации запроса', [
                    'error_type' => self::ERROR_TYPE_RESPONSE,
                    'errors' => $this->getErrors(),
                    'file' => __FILE__,
                    'line' => __LINE__,
                    'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
                ]);
                return new ValidationResponse(
                    message: [],
                    isValid: false,
                    errors: $this->getErrors(),
                    validationProcess: [
                        'status' => 'error',
                        'error_type' => self::ERROR_TYPE_RESPONSE,
                        'timestamp' => (new \DateTime())->format('Y-m-d H:i:s.u')
                    ]
                );
            }
            
            // Step 2: Validate communication response limit
            if (!$this->validateCommunicationResponseLimit($message)) {
                $this->logger->error('Превышен лимит ресурсов', [
                    'error_type' => self::ERROR_TYPE_ANALYZE_LIMIT,
                    'errors' => $this->getErrors(),
                    'file' => __FILE__,
                    'line' => __LINE__,
                    'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
                ]);
                return new ValidationResponse(
                    message: [],
                    isValid: false,
                    errors: $this->getErrors(),
                    validationProcess: [
                        'status' => 'error',
                        'error_type' => self::ERROR_TYPE_ANALYZE_LIMIT,
                        'timestamp' => (new \DateTime())->format('Y-m-d H:i:s.u')
                    ]
                );
            }

            // Step 3: Validate communication response structure
            if (!$this->validateCommunicationResponseStructure($message, $rules)) {
                $this->logger->error('Ошибка структуры ответа', [
                    'error_type' => self::ERROR_TYPE_STRUCTURE,
                    'errors' => $this->getErrors(),
                    'file' => __FILE__,
                    'line' => __LINE__,
                    'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
                ]);
                return new ValidationResponse(
                    message: [],
                    isValid: false,
                    errors: $this->getErrors(),
                    validationProcess: [
                        'status' => 'error',
                        'error_type' => self::ERROR_TYPE_STRUCTURE,
                        'timestamp' => (new \DateTime())->format('Y-m-d H:i:s.u')
                    ]
                );
            }
            
            // Step 4: Validate and process answers
            $validatedData = $this->validateCommunicationResponseAnswers($message, $rules);

            $validationProcess = [
                'status' => 'success',
                'validation_steps' => $message['validation_steps'] ?? [],
                'summary' => [
                    'total_fields' => count($rules['summarize_job_validation_rules']['answer_rules']),
                    'valid_fields' => 0,
                    'invalid_fields' => 0,
                    'skipped_fields' => 0,
                    'missing_fields' => 0,
                    'total_validated' => 0,
                    'error_count' => 0,
                    'is_valid' => true
                ],
                'timestamp' => (new \DateTime())->format('Y-m-d H:i:s.u')
            ];

            // Count validation results
            foreach ($validatedData['message'] as $id => $value) {
                if (!isset($validationProcess['validation_steps'][$id])) {
                    $validationProcess['validation_steps'][$id] = [
                        'field_type' => str_starts_with($id, 'q') ? 'question' : 'custom_field',
                        'status' => isset($value['answer']) && $value['answer'] !== null ? 'valid' : 'invalid',
                        'received_value' => $value['answer'],
                        'reason' => isset($value['answer']) && $value['answer'] !== null ? 'Ответ валиден' : 'Некорректный формат ответа'
                    ];
                }

                if (isset($value['answer']) && $value['answer'] !== null) {
                    $validationProcess['summary']['valid_fields']++;
                } else {
                    $validationProcess['summary']['invalid_fields']++;
                }
            }

            // Count skipped and missing fields
            foreach ($validationProcess['validation_steps'] as $step) {
                if ($step['status'] === 'skipped') {
                    $validationProcess['summary']['skipped_fields']++;
                } elseif ($step['status'] === 'auto_filled') {
                    $validationProcess['summary']['missing_fields']++;
                }
            }

            $validationProcess['summary']['total_validated'] = count($validatedData['message']);
            $validationProcess['summary']['error_count'] = count($this->errors['text'] ?? []);
            $validationProcess['summary']['is_valid'] = empty($this->errors['text']);

            if (!empty($this->errors['text'])) {
                $this->logger->error('Ошибки валидации', [
                    'error_type' => self::ERROR_TYPE_ANSWER_FORMAT,
                    'errors' => $this->getErrors(),
                    'validation_process' => $validationProcess,
                    'file' => __FILE__,
                    'line' => __LINE__,
                    'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
                ]);
            }

            return new ValidationResponse(
                message: $validatedData['message'],
                isValid: empty($this->errors['text']),
                errors: empty($this->errors['text']) ? null : $this->getErrors(),
                validationProcess: $validationProcess
            );
        } catch (\Throwable $e) {
            throw $e; // Rethrow the exception to be handled by MessageFailureListener
        }
    }

    private function validateCommunicationRequestSuccess(array $message): bool
    {
        // Check if message has error flag
        if (isset($message['is_error']) && $message['is_error']) {
            $this->logger->error('Ошибка при выполнении запроса анализа', [
                'error_type' => self::ERROR_TYPE_RESPONSE,
                'message' => $message,
                'file' => __FILE__,
                'line' => __LINE__,
                'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
            ]);
            $this->setError(self::ERROR_TYPE_RESPONSE, 'Failed to complete the analysis request', ['communication_response' => $message]);
            return false;
        }

        // Check if message has required structure
        if (!isset($message['message']) || !is_array($message['message'])) {
            $this->logger->error('Некорректная структура сообщения', [
                'error_type' => self::ERROR_TYPE_RESPONSE,
                'message' => $message,
                'file' => __FILE__,
                'line' => __LINE__,
                'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
            ]);
            $this->setError(self::ERROR_TYPE_RESPONSE, 'Invalid message structure', ['message' => $message]);
            return false;
        }

        return true;
    }

    private function validateCommunicationResponseLimit(array $message): bool
    {
        // Check if message has limit and code
        if (isset($message['limit']) && isset($message['code']) && $message['code'] === 403) {
            $this->logger->error('Превышен лимит ресурсов для анализа', [
                'error_type' => self::ERROR_TYPE_ANALYZE_LIMIT,
                'message' => $message,
                'file' => __FILE__,
                'line' => __LINE__,
                'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
            ]);
            $this->setError(self::ERROR_TYPE_ANALYZE_LIMIT, 'Failed to complete the analysis request due insufficient analyze resource', ['communication_response' => $message]);
            return false;
        }
        
        return true;
    }

    private function validateCommunicationResponseStructure(array &$message, array $rules): bool
    {
        try {
            // Get the actual message content
            $messageContent = $message['message'];
            
            if (!$this->validateMessageContentStructure($messageContent)) {
                return false;
            }

            if (!$this->validateRulesStructure($rules)) {
                return false;
            }

            $validationSteps = [];
            $job_questions_count = $rules['summarize_job_validation_rules']['questions_count'] ?? 0;
            $summarize_answers_count = count($messageContent);
            $answer_rules = $rules['summarize_job_validation_rules']['answer_rules'] ?? [];

            // Обработка существующих полей
            $this->processExistingFields($messageContent, $answer_rules, $validationSteps);

            // Обработка отсутствующих полей
            if ($job_questions_count !== $summarize_answers_count) {
                $this->processMissingFields($messageContent, $answer_rules, $validationSteps);
            }

            $message['message'] = $messageContent;
            $message['validation_steps'] = $validationSteps;

            return true;
        } catch (\Throwable $e) {
            $this->logger->error('Ошибка при проверке структуры ответа', [
                'error_type' => self::ERROR_TYPE_STRUCTURE,
                'error' => $e->getMessage(),
                'file' => __FILE__,
                'line' => __LINE__,
                'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
            ]);
            throw $e;
        }
    }

    /**
     * Проверяет структуру содержимого сообщения
     */
    private function validateMessageContentStructure(mixed $messageContent): bool
    {
        if (!is_array($messageContent)) {
            $this->logger->error('Некорректная структура ответа', [
                'error_type' => self::ERROR_TYPE_STRUCTURE,
                'message' => $messageContent,
                'file' => __FILE__,
                'line' => __LINE__,
                'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
            ]);
            $this->setError(self::ERROR_TYPE_STRUCTURE, 'Ответ содержит некорректную структуру или отсутствует сообщение', ['message' => $messageContent]);
            return false;
        }
        
        return true;
    }

    /**
     * Проверяет структуру правил валидации
     */
    private function validateRulesStructure(array $rules): bool
    {
        if (!array_key_exists('summarize_job_validation_rules', $rules)) {
            $this->logger->error('Отсутствуют правила валидации в сообщении', [
                'error_type' => self::ERROR_TYPE_STRUCTURE,
                'rules' => $rules,
                'file' => __FILE__,
                'line' => __LINE__,
                'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
            ]);
            $this->setError(self::ERROR_TYPE_STRUCTURE, 'В сообщении отсутствуют правила валидации', ['rules' => $rules]);
            return false;
        }
        
        return true;
    }

    /**
     * Обрабатывает существующие поля в сообщении
     */
    private function processExistingFields(array &$messageContent, array $answer_rules, array &$validationSteps): void
    {
        foreach ($messageContent as $id => $value) {
            // Удаляем поля, которых нет в правилах
            if (!array_key_exists($id, $answer_rules)) {
                unset($messageContent[$id]);
                $validationSteps[$id] = [
                    'field_type' => str_starts_with($id, 'q') ? 'question' : 'custom_field',
                    'status' => 'removed',
                    'action' => 'Поле удалено',
                    'received_value' => $value,
                    'reason' => 'Поле отсутствует в правилах валидации'
                ];
                continue;
            }

            if (!is_array($value) || !array_key_exists('answer', $value)) {
                $this->handleInvalidFieldStructure($id, $value, $messageContent, $validationSteps);
            }
        }
    }

    /**
     * Обрабатывает отсутствующие поля в сообщении
     */
    private function processMissingFields(array &$messageContent, array $answer_rules, array &$validationSteps): void
    {
        foreach ($answer_rules as $shortenedId => $rule) {
            if (array_key_exists($shortenedId, $messageContent)) {
                continue;
            }
            
            if (str_starts_with($shortenedId, 'q')) {
                $this->invalidAnswers[$shortenedId] = [
                    'origin_answer' => '',
                    'rule' => ValidationMessage::MISSING_ANSWER_RULE
                ];
                $messageContent[$shortenedId] = [
                    'answer' => ValidationMessage::DEFAULT_ANSWER, 
                    'comment' => ValidationMessage::QOLIO_AI_INVALID_ANSWER
                ];
                $validationSteps[$shortenedId] = [
                    'field_type' => ValidationMessage::FIELD_TYPE_QUESTION,
                    'status' => ValidationMessage::STATUS_AUTO_FILLED,
                    'action' => ValidationMessage::AUTO_FILLED_ACTION,
                    'received_value' => null,
                    'expected_format' => ValidationMessage::EXPECTED_FORMAT_ANSWER,
                    'reason' => ValidationMessage::MISSING_ANSWER_REASON
                ];
            }
        }
    }

    /**
     * Обрабатывает поле с некорректной структурой
     */
    private function handleInvalidFieldStructure(string $id, mixed $value, array &$messageContent, array &$validationSteps): void
    {
        if (str_starts_with($id, 'q')) {
            $this->invalidAnswers[$id] = [
                'origin_answer' => $value,
                'rule' => 'Значение ответа должно содержаться в ключе answer.'
            ];
            $messageContent[$id] = [
                'answer' => 'na',
                'comment' => 'Похоже, Qolio AI не смог дать ответ на данный критерий.'
            ];
            $validationSteps[$id] = [
                'field_type' => 'question',
                'status' => 'auto_filled',
                'action' => 'Добавлен ответ по умолчанию',
                'received_value' => $value,
                'expected_format' => 'Ответ на вопрос',
                'reason' => 'Некорректная структура ответа - нет ключа answer'
            ];
        } elseif (str_starts_with($id, 'f')) {
            $this->invalidAnswers[$id] = [
                'origin_answer' => $value,
                'rule' => 'Значение ответа должно содержаться в ключе answer.'
            ];
            unset($messageContent[$id]);
            $validationSteps[$id] = [
                'field_type' => 'custom_field',
                'status' => 'skipped',
                'action' => 'Поле пропущено',
                'received_value' => $value,
                'expected_format' => 'Ответ на дополнительное поле',
                'reason' => 'Некорректная структура ответа для дополнительного поля'
            ];
        } else {
            unset($messageContent[$id]);
            $validationSteps[$id] = [
                'field_type' => 'unknown',
                'status' => 'skipped',
                'action' => 'пропущено',
                'received_value' => $value,
                'expected_format' => 'no format is expected',
                'reason' => 'Некорректное ID'
            ];
        }
    }

    private function validateCommunicationResponseAnswers(array $message, array $rules): array
    {
        $communication_response_answers = $message['message'];
        $validationSteps = $message['validation_steps'] ?? [];

        foreach ($communication_response_answers as $question_id => $answer_data) {
            
            $answer = $answer_data['answer'];
            
            // Проверяем неотвеченные ответы
            if ($answer === 'na') {
                continue;
            }
            
            // Проверяем наличие правил валидации для вопроса
            if (!$this->hasValidationRules($question_id, $rules['summarize_job_validation_rules'])) {
                continue;
            }
            
            $answer_rules = $rules['summarize_job_validation_rules']['answer_rules'][$question_id];
            $answer_type_rule = $answer_rules['type'];
            $answer_value_rule = $answer_rules['value'];
            
            // Валидируем ответ в зависимости от типа
            $isValid = match ($answer_type_rule) {
                'scale' => $this->validateScaleChoice($answer, $answer_value_rule, $question_id),
                'string' => $this->validateString($answer, $question_id),
                'option', 'boolean' => $this->validateTextChoice($answer, $answer_value_rule, $question_id),
                'text' => true, // Text fields don't need validation
                'integer' => $this->validateInteger($answer, $question_id),
                default => false,
            };
            
            if (!$isValid) {
                $this->handleInvalidAnswerValidation($question_id, $answer, $communication_response_answers, $validationSteps);
            }
        }

        $message['message'] = $communication_response_answers;
        $message['validation_steps'] = $validationSteps;

        return $message;
    }
    
    /**
     * Обрабатывает ответ, не соответствующий правилам валидации
     */
    private function handleInvalidAnswerValidation(string $id, mixed $answer, array &$messageContent, array &$validationSteps): void
    {
        if (str_starts_with($id, 'q')) {
            $this->invalidAnswers[$id] = [
                'origin_answer' => $answer,
                'rule' => ValidationMessage::INVALID_ANSWER_RULE
            ];
            $messageContent[$id] = [
                'answer' => ValidationMessage::DEFAULT_ANSWER,
                'comment' => ValidationMessage::QOLIO_AI_INVALID_ANSWER
            ];
            $validationSteps[$id] = [
                'field_type' => ValidationMessage::FIELD_TYPE_QUESTION,
                'status' => ValidationMessage::STATUS_AUTO_FILLED,
                'action' => ValidationMessage::AUTO_FILLED_ACTION,
                'received_value' => $answer,
                'expected_format' => 'Ответ на вопрос',
                'reason' => 'Некорректное значение ответа'
            ];
        } elseif (str_starts_with($id, 'f')) {
            $this->invalidAnswers[$id] = [
                'origin_answer' => $answer,
                'rule' => 'Значение ответа не соответствует правилам валидации.'
            ];
            unset($messageContent[$id]);
            $validationSteps[$id] = [
                'field_type' => 'custom_field',
                'status' => 'skipped',
                'action' => 'Поле пропущено',
                'received_value' => $answer,
                'expected_format' => 'Ответ на дополнительное поле',
                'reason' => 'Некорректное значение ответа'
            ];
        } else {
            unset($messageContent[$id]);
            $validationSteps[$id] = [
                'field_type' => 'unknown',
                'status' => 'skipped',
                'action' => 'пропущено',
                'received_value' => $answer,
                'expected_format' => 'no format is expected',
                'reason' => 'Некорректное ID'
            ];
        }
    }

    /**
     * Проверяет наличие правил валидации для вопроса
     */
    private function hasValidationRules(string $question_id, array $rules): bool
    {
        if (!array_key_exists('answer_rules', $rules) || !array_key_exists($question_id, $rules['answer_rules'])) {
            $this->logger->error('Отсутствует правило валидации для вопроса', [
                'error_type' => self::ERROR_TYPE_SCORING,
                'question_id' => $question_id,
                'rules' => $rules
            ]);
            $this->setError(self::ERROR_TYPE_SCORING, 'Missing validation rule for question', ['question_id' => $question_id]);
            return false;
        }
        
        return true;
    }

    private function validateScaleChoice(mixed $answer, string $answer_value_rule, string $question_id): bool
    {
        if (!is_numeric($answer)) {
            return false;
        }

        $answer_value_rule = str_replace(' ', '', $answer_value_rule);
        $values = explode(',', $answer_value_rule);

        // Convert answer to float for comparison
        $answer_float = (float)$answer;
        
        // Check if the answer is in the allowed values
        $is_valid = false;
        foreach ($values as $value) {
            if ((float)$value === $answer_float) {
                $is_valid = true;
                break;
            }
        }

        return $is_valid;
    }

    private function validateString(mixed $answer, string $question_id): bool
    {
        return is_string($answer);
    }

    private function validateInteger(mixed $answer, string $question_id): bool
    {
        return is_numeric($answer) && is_int((int)$answer);
    }

    private function validateTextChoice(mixed $answer, string $answer_value_rule, string $question_id): bool
    {
        if (!is_string($answer) || empty($answer)) {
            return false;
        }

        // Приводим все значения к нижнему регистру для регистронезависимого сравнения
        $elements = array_map(function($value) {
            return mb_strtolower(trim($value), 'UTF-8');
        }, explode(',', $answer_value_rule));
        
        $answer_lower = mb_strtolower($answer, 'UTF-8');

        return in_array($answer_lower, $elements);
    }

    /**
     * Нормализует различные форматы неотвеченных ответов к единому формату 'na'
     */
    private function normalizeUnansweredValue(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $normalized = mb_strtolower(trim($value), 'UTF-8');
        
        // Массив возможных значений, означающих отсутствие ответа
        $unansweredValues = [
            'na',
            'n/a',
            'n\a',
            'unanswered',
            'нет ответа',
            'не отвечено',
            'пусто',
            'empty',
            'null',
            'none',
            'отсутствует',
            'missing'
        ];

        return in_array($normalized, $unansweredValues, true) ? 'na' : null;
    }

    private function normalizeMessageAnswers(array $message): array
    {
        if (!isset($message['message']) || !is_array($message['message'])) {
            return $message;
        }

        foreach ($message['message'] as $id => &$answerData) {
            if (isset($answerData['answer'])) {
                $normalizedAnswer = $this->normalizeUnansweredValue($answerData['answer']);
                if ($normalizedAnswer === 'na') {
                    $answerData['answer'] = 'na';
                }
            }
        }

        return $message;
    }
    
    private function setError(string $type, string $message, array $context = []): void
    {
        if (!isset($this->errors[$type])) {
            $this->errors[$type] = [];
        }
        $this->errors[$type][] = [
            'message' => $message,
            'context' => $context,
            'timestamp' => (new \DateTime())->format('Y-m-d H:i:s.u')
        ];

        // Если ошибка связана с форматом ответа, добавляем её также в text массив
        if ($type === self::ERROR_TYPE_ANSWER_FORMAT) {
            if (!isset($this->errors['text'])) {
                $this->errors['text'] = [];
            }
            $this->errors['text'][] = [
                'message' => $message,
                'context' => $context,
                'timestamp' => (new \DateTime())->format('Y-m-d H:i:s.u')
            ];
        }
    }

    private function getErrors(): array
    {
        return $this->errors;
    }

    public function getInvalidAnswers(): array
    {
        return $this->invalidAnswers;
    }
} 