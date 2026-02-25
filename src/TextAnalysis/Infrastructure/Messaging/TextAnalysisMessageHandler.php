<?php

namespace App\TextAnalysis\Infrastructure\Messaging;

use App\TextAnalysis\Application\Messaging\AnalysisMessage;
use App\TextAnalysis\Domain\Entity\TextAnalysisResult;
use App\TextAnalysis\Domain\Service\TextValidationService;
use App\TextAnalysis\Domain\Service\ValidationResultSender;
use App\TextAnalysis\Domain\Service\ThreadService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use App\TextAnalysis\Application\Service\RetryServiceInterface;

#[AsMessageHandler(fromTransport: 'async')]
class TextAnalysisMessageHandler implements MessageHandlerInterface
{
    public function __construct(
        private readonly TextValidationService $validationService,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
        private readonly ValidationResultSender $validationResultSender,
        private readonly ThreadService $threadService,
        private readonly RetryServiceInterface $retryService
    ) {}

    private function handleRetryValidation(TextAnalysisResult $result): void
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
            
            // Получаем оригинальный тред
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
            
            $this->logger->debug('Формируем payload для повторной валидации', [
                'result_id' => $result->getId()
            ]);

            // Формируем retry payload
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
            
            $this->logger->info('Отправляем запрос на повторную валидацию', [
                'result_id' => $result->getId(),
                'message_id' => $result->getMessageId()
            ]);

            // Отправляем запрос на повторный анализ невалидных ответов
            $retryResult = $this->threadService->updateThread(
                $result->getMessageId(),
                $result->getQolioThreadsMetaKey(),
                $retryPayload
            );
            
            $this->logger->info('Ответ на запрос повторной валидации получен', [
                'result_id' => $result->getId(),
                'retry_result_status' => $retryResult['status'] ?? 'unknown'
            ]);
            
            //Сохраняем ответ retry запроса
            $result->setThreadRetryAnswer($retryResult);
            $this->entityManager->persist($result);
            $this->entityManager->flush();
            
            $this->logger->info('Процесс повторной валидации успешно завершен', [
                'result_id' => $result->getId()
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

    public function __invoke(AnalysisMessage $message): void
    {
        $rawData = $message->getRawAnalysisData();
        
        $this->logger->debug('🔍 Проверка содержимого rawData', [
            'rawData' => $rawData,
            'file' => __FILE__,
            'line' => __LINE__,
            'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
        ]);

        // Извлекаем правила валидации из source_metadata
        $validationRules = $rawData['source_metadata']['qolio_validation_rules'] ?? null;
        if (!$validationRules) {
            $this->logger->error('❌ Отсутствуют правила валидации', [
                'message_id' => $rawData['id'] ?? null,
                'model' => $rawData['model'] ?? null,
                'speech_id' => $rawData['speech_id'] ?? null,
                'organization_id' => $rawData['source_metadata']['qolio_organization_id'] ?? null,
                'communication_id' => $rawData['source_metadata']['qolio_communication_id'] ?? null,
                'job_id' => $rawData['source_metadata']['qolio_job_id'] ?? null,
                'timestamp' => (new \DateTime())->format('Y-m-d H:i:s.u'),
                'tokens' => [
                    'total' => $rawData['tokens'] ?? 0,
                    'prompt' => $rawData['prompt_tokens'] ?? 0,
                    'completion' => $rawData['completion_tokens'] ?? 0
                ],
                'error_type' => 'validation_rules_missing',
                'file' => __FILE__,
                'line' => __LINE__,
                'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
            ]);
            return;
        }

        // Извлекаем метаданные
        $metadata = $rawData['source_metadata'] ?? [];
        $organizationId = $metadata['qolio_organization_id'] ?? null;
        $communicationId = $metadata['qolio_communication_id'] ?? null;
        $jobId = $metadata['qolio_job_id'] ?? null;
        $afterValidationUrl = $metadata['qolio_after_validation_url'] ?? null;

        $context = [
            'message_id' => $rawData['id'] ?? null,
            'model' => $rawData['model'] ?? null,
            'speech_id' => $rawData['speech_id'] ?? null,
            'organization_id' => $organizationId,
            'communication_id' => $communicationId,
            'job_id' => $jobId,
            'timestamp' => (new \DateTime())->format('Y-m-d H:i:s.u'),
            'tokens' => [
                'total' => $rawData['tokens']['total'] ?? 0,
                'prompt' => $rawData['tokens']['prompt'] ?? 0,
                'completion' => $rawData['tokens']['completion'] ?? 0
            ],
            'file' => __FILE__,
            'line' => __LINE__,
            'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
        ];

        try {
            $this->logger->info('🔄 Начало обработки сообщения', $context);

            $validationResponse = $this->validationService->validate(
                [
                    'message' => $rawData['message'],
                    'is_error' => $rawData['code'] !== 200
                ],
                $validationRules
            );

            $result = new TextAnalysisResult($rawData['message']);
            $result->setBeforeRetryData($validationResponse->getMessage());
            
            // Сохраняем правила валидации
            $result->setValidationRules($validationRules);
            
            // Set Qolio IDs from source metadata
            if (isset($organizationId)) {
                $result->setQolioOrganizationId($organizationId);
            }
            if (isset($communicationId)) {
                $result->setQolioCommunicationId($communicationId);
            }
            if (isset($jobId)) {
                $result->setQolioJobId($jobId);
            }
            
            // Set message ID and validation URLs if present
            if (isset($rawData['id'])) {
                $result->setMessageId($rawData['id']);
            }
            
            if (isset($rawData['source_metadata']['qolio_after_validation_url'])) {
                $result->setQolioAfterValidationUrl($rawData['source_metadata']['qolio_after_validation_url']);
            }
            
            if (isset($rawData['source_metadata']['qolio_threads_meta_key'])) {
                $result->setQolioThreadsMetaKey($rawData['source_metadata']['qolio_threads_meta_key']);
            }

            if (isset($rawData['code'])) {
                $result->setOriginalCode($rawData['code']);
            }
            
            $result->setOriginalInvalidAnswers($this->validationService->getInvalidAnswers());
            
            // Store detailed validation process in database
            $validationProcess = [
                'response' => [
                    'is_valid' => $validationResponse->isValid(),
                    'message' => $validationResponse->getMessage(),
                    'errors' => $validationResponse->getErrors(),
                    'validation_steps' => $validationResponse->getValidationProcess()['validation_steps'] ?? [],
                    'summary' => $validationResponse->getValidationProcess()['summary'] ?? []
                ],
                'timestamp' => (new \DateTime())->format('Y-m-d H:i:s.u')
            ];

            $result->setValidationProcess($validationProcess);

            if ($validationResponse->isValid()) {
                $result->markAsValid();
                $this->logger->info('✅ Сообщение успешно валидировано', array_merge($context, [
                    'validation_summary' => $validationProcess['response']['summary'],
                    'file' => __FILE__,
                    'line' => __LINE__,
                    'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
                ]));
            } else {
                $result->markAsInvalid();
                $this->logger->warning('⚠️ Сообщение не прошло валидацию', array_merge($context, [
                    'validation_summary' => $validationProcess['response']['summary'],
                    'errors' => $validationResponse->getErrors(),
                    'file' => __FILE__,
                    'line' => __LINE__,
                    'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
                ]));
            }

            try {
                $this->entityManager->persist($result);
                $this->entityManager->flush();
            } catch (\Throwable $e) {
                // Let MessageFailureListener handle the error logging
                throw $e;
            }

            // Вызываем обработку повторной валидации через сервис
            if ($result->getOriginalCode() === 200 && !empty($result->getOriginalInvalidAnswers())) {
                $this->retryService->handleRetryValidation($result);
            }
            
            // Если есть URL для отправки, отправляем результаты независимо от статуса валидации
            if ($afterValidationUrl) {
                try {
                    $this->validationResultSender->send($result);
                } catch (\Throwable $e) {
                    $this->logger->error('❌ Ошибка при отправке результатов валидации', array_merge($context, [
                        'error_message' => $e->getMessage(),
                        'error_class' => get_class($e),
                        'error_file' => $e->getFile(),
                        'error_line' => $e->getLine(),
                        'trace' => $e->getTraceAsString()
                    ]));
                    // Продолжаем выполнение, так как основная валидация уже выполнена
                }
            }

        } catch (\Throwable $e) {
            // Let MessageFailureListener handle the error logging
            throw $e;
        }
    }
} 