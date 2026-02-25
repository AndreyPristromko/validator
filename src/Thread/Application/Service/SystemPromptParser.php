<?php

declare(strict_types=1);

namespace App\Thread\Application\Service;

use InvalidArgumentException;

/**
 * Парсер для разбора system_prompt строки в структурированный массив
 */
class SystemPromptParser
{
    /**
     * Разбирает строку system_prompt в ассоциативный массив
     * 
     * @throws InvalidArgumentException
     */
    public function parse(string $prompt): array
    {
        $this->validateInput($prompt);
        
        $items = preg_split('/}\s*\.\s*/', trim($prompt, ' .'));
        $result = [];

        foreach ($items as $item) {
            $colonPos = strpos($item, ':');
            if ($colonPos === false) continue;
            $key = trim(substr($item, 0, $colonPos));
            $content = substr($item, $colonPos + 1);
            $questionPos = stripos($content, 'question:');
            $rulesPos = stripos($content, 'rules:');
            if ($questionPos === false || $rulesPos === false || $rulesPos < $questionPos) {
                continue;
            }
            $questionStart = $questionPos + strlen('question:');
            $questionValue = trim(substr($content, $questionStart, $rulesPos - $questionStart), " ,\n\r{}\t");
            $rulesStart = $rulesPos + strlen('rules:');
            $rulesValue = trim(substr($content, $rulesStart), " ,\n\r{}\t");
            $data = [
                'question' => $questionValue,
                'rules' => $rulesValue
            ];
            if (empty($data['question']) || empty($data['rules'])) {
                throw new InvalidArgumentException("Пустой блок данных для ключа: {$key}");
            }
            $result[$key] = $data;
        }

        if (empty($result)) {
            throw new InvalidArgumentException('system_prompt не содержит валидных блоков');
        }

        return $result;
    }

    private function validateInput(string $prompt): void
    {
        if (empty(trim($prompt))) {
            throw new InvalidArgumentException('system_prompt не может быть пустым');
        }

        // Проверка на потенциально опасные конструкции
        $dangerousPatterns = [
            '/\$\{/', // ${
            '/<%/', // <%
            '/<\?/', // <?
            '/javascript:/i',
            '/data:text\/html/i'
        ];

        foreach ($dangerousPatterns as $pattern) {
            if (preg_match($pattern, $prompt)) {
                throw new InvalidArgumentException('system_prompt содержит потенциально опасные конструкции');
            }
        }
    }
}
