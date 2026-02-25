<?php

declare(strict_types=1);

namespace App\TextAnalysis\Domain\Service;

use App\TextAnalysis\Infrastructure\Http\SymfonyExternalHttpClient;
use Symfony\Component\HttpFoundation\Response;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

class ThreadService
{
    public function __construct(
        private readonly SymfonyExternalHttpClient $httpClient,
        private readonly string $threadApiUrl,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @throws \RuntimeException
     */
    public function fetchThread(string $threadId, string $delayKey): array
    {
        $response = $this->httpClient->get(
            sprintf('%s/api/threads/read?id=%s', $this->threadApiUrl, $threadId),
            [
                'headers' => [
                    'X-Delay-Key' => $delayKey,
                    'accept' => '*/*'
                ]
            ]
        );

        if (!is_array($response)) {
            throw new \RuntimeException('Invalid response format');
        }

        return $response;
    }

    public function buildRetryPrompt(array $invalidAnswers): string
    {
        $prompt = "Исправь следующие ответы, используя правила и формат из контекста треда:\n\n";
        
        // Собираем ID вопросов с ошибками
        $questionIds = [];
        foreach ($invalidAnswers as $fieldId => $errorData) {
            $questionIds[] = $fieldId;
        }
        
        // Добавляем список ID вопросов с ошибками
        if (!empty($questionIds)) {
            $prompt .= "Вопросы с ошибками: " . implode(", ", $questionIds) . "\n\n";
        }
        
        $prompt .= "Ответ должен содержать ТОЛЬКО JSON-объект в markdown-блоке кода без дополнительных пояснений.";
        return $prompt;
    }

    /**
     * Формирует полный payload для отправки в API с промптом для повторной валидации
     * 
     * @param array $invalidAnswers Невалидные ответы
     * @return array Полный payload для отправки в API
     */
    public function buildRetryPayload(
        string $threadId,
        array $invalidAnswers
    ): array
    {
        // Формируем промпт для повторной валидации
        $prompt = $this->buildRetryPrompt($invalidAnswers);
        
        // Формируем полный payload для отправки в API
        return [
            'id' => $threadId,
            'messages' => [
                [
                    'text' => $prompt
                ]
            ]
        ];
    }

    /**
     * Обновляет тред с новыми сообщениями
     *
     * @param string $threadId ID треда для обновления
     * @param string $delayKey Ключ задержки для API
     * @param array $retryPayload
     * @return array Ответ от API
     * @throws ClientExceptionInterface
     * @throws DecodingExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ServerExceptionInterface
     * @throws TransportExceptionInterface
     */
    public function updateThread(string $threadId, string $delayKey, array $retryPayload): array
    {
        $this->logger->info('Отправляем запрос на обновление треда', [
            'thread_id' => $threadId,
            'request_body' => $retryPayload,
            'delay_key' => $delayKey
        ]);

        $response = $this->httpClient->post(
            sprintf('%s/api/threads/update', $this->threadApiUrl),
            [
                'headers' => [
                    'X-Delay-Key' => $delayKey,
                    'accept' => '*/*',
                    'Content-Type' => 'application/json'
                ],
                'json' => $retryPayload
            ]
        );

        if (!is_array($response)) {
            throw new \RuntimeException('Invalid response format');
        }

        return $response;
    }

    /**
     * Получает последний ответ ассистента из треда
     *
     * @param array $threadData Данные треда
     * @return array|null Последний ответ ассистента или null, если ответ не найден
     */
    public function getLastAssistantResponse(array $threadData): ?array
    {
        if (!isset($threadData['data']) || !is_array($threadData['data'])) {
            $this->logger->error('Некорректная структура данных треда', [
                'thread_data' => $threadData
            ]);
            return null;
        }

        // Ищем последнее сообщение от ассистента
        for ($i = count($threadData['data']) - 1; $i >= 0; $i--) {
            $message = $threadData['data'][$i];
            if (isset($message['role']) && $message['role'] === 'assistant') {
                return $message;
            }
        }

        return null;
    }

    /**
     * Парсит JSON из ответа ассистента
     *
     * @param string $message Сообщение ассистента
     * @return array|null Распарсенный JSON или null в случае ошибки
     */
    public function parseAssistantResponse(string $message): ?array
    {
        // Ищем JSON в markdown-блоке кода
        if (preg_match('/```json\s*(\{.*?\})\s*```/s', $message, $matches)) {
            try {
                $jsonData = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
                return $jsonData;
            } catch (\JsonException $e) {
                $this->logger->error('Ошибка при парсинге JSON из ответа ассистента', [
                    'error' => $e->getMessage(),
                    'message' => $message
                ]);
                return null;
            }
        }

        $this->logger->error('JSON не найден в ответе ассистента', [
            'message' => $message
        ]);
        return null;
    }
} 