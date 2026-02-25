<?php

declare(strict_types=1);

namespace App\TextAnalysis\Domain\Service;

use App\TextAnalysis\Application\Service\RetryServiceInterface;
use App\TextAnalysis\Domain\Entity\TextAnalysisResult;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class RetryService implements RetryServiceInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
        private readonly ThreadService $threadService,
        private readonly TextValidationService $textValidationService
    ) {
    }

    public function handleRetryValidation(TextAnalysisResult $result): void
    {
        try {
            $this->logger->info('Начинаем процесс повторной валидации', [
                'result_id' => $result->getId(),
                'message_id' => $result->getMessageId(),
                'invalid_answers_count' => count($result->getOriginalInvalidAnswers())
            ]);
            
            // Получаем оригинальный тред
            $this->logger->debug('Запрашиваем оригинальный тред', [
                'result_id' => $result->getId(),
                'message_id' => $result->getMessageId(),
                'thread_meta_key' => $result->getQolioThreadsMetaKey()
            ]);
            
            $originThread = $this->threadService->fetchThread(
                $result->getMessageId(),
                $result->getQolioThreadsMetaKey()
            );
            
            $this->logger->debug('Оригинальный тред успешно получен', [
                'result_id' => $result->getId(),
                'thread_messages_count' => count($originThread['messages'] ?? [])
            ]);
            
            // Сохраняем оригинальный тред
            $result->setOriginThread($originThread);
            $this->entityManager->persist($result);
            $this->entityManager->flush();
            
            // Формируем retry payload
            $this->logger->debug('Формируем payload для повторной валидации', [
                'result_id' => $result->getId()
            ]);
            
            $retryPayload = $this->threadService->buildRetryPayload(
                $result->getMessageId(),
                $result->getOriginalInvalidAnswers()
            );
            
            $this->logger->debug('Payload для повторной валидации сформирован', [
                'result_id' => $result->getId(),
                'payload_messages_count' => count($retryPayload['messages'] ?? [])
            ]);
            
            // Сохраняем retry payload
            $result->setThreadRetryPayload($retryPayload);
            $this->entityManager->persist($result);
            $this->entityManager->flush();
            
            // Отправляем запрос на повторный анализ невалидных ответов
            $this->logger->info('Отправляем запрос на повторную валидацию', [
                'result_id' => $result->getId(),
                'message_id' => $result->getMessageId()
            ]);
            
            $retryResult = $this->threadService->updateThread(
                $result->getMessageId(),
                $result->getQolioThreadsMetaKey(),
                $retryPayload
            );
            
            $this->logger->info('Ответ на запрос повторной валидации получен', [
                'result_id' => $result->getId(),
                'retry_result_status' => $retryResult['status'] ?? 'unknown'
            ]);
            
            // Получаем последний ответ ассистента из треда
            $this->logger->debug('Получаем последний ответ ассистента из треда', [
                'result_id' => $result->getId()
            ]);
            
            $lastAssistantResponse = $this->threadService->getLastAssistantResponse($retryResult);
            
            if ($lastAssistantResponse === null) {
                $this->logger->error('Не удалось получить ответ ассистента из треда', [
                    'result_id' => $result->getId()
                ]);
                throw new \RuntimeException('Не удалось получить ответ ассистента из треда');
            }
            
            $this->logger->debug('Последний ответ ассистента получен', [
                'result_id' => $result->getId(),
                'message_created_at' => $lastAssistantResponse['created_at'] ?? 'unknown'
            ]);
            
            // Парсим JSON из ответа ассистента
            $this->logger->debug('Парсим JSON из ответа ассистента', [
                'result_id' => $result->getId()
            ]);
            
            $parsedJson = $this->threadService->parseAssistantResponse($lastAssistantResponse['message']);
            
            if ($parsedJson === null) {
                $this->logger->error('Не удалось распарсить JSON из ответа ассистента', [
                    'result_id' => $result->getId(),
                    'message' => $lastAssistantResponse['message']
                ]);
                throw new \RuntimeException('Не удалось распарсить JSON из ответа ассистента');
            }
            
            $this->logger->debug('JSON из ответа ассистента успешно распарсен', [
                'result_id' => $result->getId(),
                'parsed_json_keys' => array_keys($parsedJson)
            ]);
            
            // Валидируем ответы после повторной попытки
            $this->logger->debug('Валидируем ответы после повторной попытки', [
                'result_id' => $result->getId()
            ]);
            
            // Получаем правила валидации из сохраненных данных
            $validationRules = $result->getValidationRules();
            
            if (empty($validationRules)) {
                $this->logger->error('Не удалось получить правила валидации из сохраненных данных', [
                    'result_id' => $result->getId()
                ]);
                throw new \RuntimeException('Не удалось получить правила валидации из сохраненных данных');
            }
            
            // Формируем сообщение для валидации
            $validationMessage = [
                'message' => $parsedJson,
                'is_error' => false
            ];
            
            // Валидируем ответы
            $validationResponse = $this->textValidationService->validate($validationMessage, $validationRules);
            
            $this->logger->debug('Результаты валидации получены', [
                'result_id' => $result->getId(),
                'is_valid' => $validationResponse->isValid(),
                'error_count' => count($validationResponse->getErrors() ?? [])
            ]);
            
            // Добавляем ключ validity в каждый ответ
            $validatedData = [];
            foreach ($parsedJson as $fieldId => $fieldData) {
                $validatedData[$fieldId] = $fieldData;
                $validatedData[$fieldId]['validity'] = $validationResponse->isValid() && 
                    !isset($validationResponse->getValidationProcess()['validation_steps'][$fieldId]['status']) || 
                    $validationResponse->getValidationProcess()['validation_steps'][$fieldId]['status'] === 'valid';
            }
            
            // Объединяем результаты валидации - формируем ответ после retry
            $mergedData = $this->mergeValidationResults(
                $result->getBeforeRetryData(),
                $validatedData,
            );
            
            // Сохраняем данные после повторной попытки с результатами валидации
            $result->setAfterRetryData($mergedData);
            
            // Сохраняем процесс валидации
            $result->setRetryValidationProcess($validationResponse->getValidationProcess());
            
            // Сохраняем ответ retry запроса
            $result->setThreadRetryAnswer($retryResult);
            $this->entityManager->persist($result);
            $this->entityManager->flush();
            
            $this->logger->info('Процесс повторной валидации успешно завершен', [
                'result_id' => $result->getId(),
                'is_valid' => $validationResponse->isValid()
            ]);
            
        } catch (\Throwable $e) {
            // Логируем ошибку, но продолжаем выполнение
            $this->logger->error('Ошибка при получении треда для повторной валидации', [
                'result_id' => $result->getId(),
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Сохраняем текущее состояние перед продолжением
            try {
                $this->entityManager->persist($result);
                $this->entityManager->flush();
            } catch (\Throwable $flushError) {
                $this->logger->error('Ошибка при сохранении состояния после исключения', [
                    'result_id' => $result->getId(),
                    'error' => $flushError->getMessage()
                ]);
            }
            
            // Не прерываем выполнение, просто продолжаем без повторной валидации
        }
    }

    /**
     * Объединяет результаты валидации первого этапа с результатами после retry
     * 
     * @param array $beforeRetryData Данные первого этапа валидации
     * @param array $retryValidatedData Валидированные данные после retry
     * @param array $retryValidationProcess Процесс валидации retry
     * @return array Объединенные данные
     */
    private function mergeValidationResults(
        array $beforeRetryData,
        array $retryValidatedData,
    ): array {
        $mergedData = $beforeRetryData;
        
        foreach ($retryValidatedData as $fieldId => $fieldData) {
            // Проверяем, был ли ответ валидным после retry
            $isValidAfterRetry = $fieldData['validity'] ?? false;
            
            if ($isValidAfterRetry) {
                // Если ответ стал валидным после retry, заменяем его
                $mergedData[$fieldId] = $fieldData;
                // Добавляем метку о том, что ответ был исправлен через retry
                $mergedData[$fieldId]['fixed_by_retry'] = true;
                
                $this->logger->debug('Ответ был исправлен через retry', [
                    'field_id' => $fieldId,
                    'original_value' => $beforeRetryData[$fieldId] ?? null,
                    'new_value' => $fieldData
                ]);
            }
        }
        
        return $mergedData;
    }
} 