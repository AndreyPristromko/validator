<?php

declare(strict_types=1);

namespace App\Infrastructure\Logging;

use Psr\Log\LoggerInterface;

/**
 * Сервис для структурированного логирования с контекстом
 */
class ContextualLoggerService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly RequestIdService $requestIdService,
    ) {
    }

    /**
     * Логирование начала операции
     */
    public function logOperationStart(string $operation, array $context = []): void
    {
        $this->info("Operation '$operation' started", array_merge($context, [
            'operation' => $operation,
            'operation_phase' => 'start',
        ]));
    }

    /**
     * Логирование завершения операции
     */
    public function logOperationEnd(string $operation, array $context = []): void
    {
        $this->info("Operation '$operation' completed", array_merge($context, [
            'operation' => $operation,
            'operation_phase' => 'end',
        ]));
    }

    /**
     * Логирование исключения с полным контекстом
     */
    public function logException(\Throwable $exception, string $operation = '', array $context = []): void
    {
        $this->error($exception->getMessage(), array_merge($context, [
            'operation' => $operation,
            'exception_class' => get_class($exception),
            'exception_file' => $exception->getFile(),
            'exception_line' => $exception->getLine(),
            'exception_trace' => $exception->getTraceAsString(),
        ]));
    }

    /**
     * Логирование API вызова
     */
    public function logApiCall(string $method, string $url, array $context = []): void
    {
        $this->info("API call: $method $url", array_merge($context, [
            'call_type' => 'outgoing',
            'api_method' => $method,
            'api_url' => $url,
        ]));
    }

    /**
     * Логирование ответа API
     */
    public function logApiResponse(int $statusCode, string $url, array $context = []): void
    {
        $level = $statusCode >= 400 ? 'error' : 'info';
        $this->log($level, "API response: $statusCode from $url", array_merge($context, [
            'call_type' => 'outgoing',
            'api_status_code' => $statusCode,
            'api_url' => $url,
        ]));
    }

    /**
     * Логирование изменения состояния
     */
    public function logStateChange(string $entity, string $from, string $to, array $context = []): void
    {
        $this->info("State changed: $entity from '$from' to '$to'", array_merge($context, [
            'event_type' => 'state_change',
            'state_from' => $from,
            'state_to' => $to,
        ]));
    }

    /**
     * Логирование отправки сообщения (гибкий интерфейс)
     */
    public function logMessageSent($message, array $context = []): void
    {
        $messageType = is_object($message) ? get_class($message) : (string)$message;
        $this->info('Message sent to queue', array_merge($context, [
            'message_type' => $messageType,
            'queue_action' => 'sent',
        ]));
    }

    /**
     * Логирование получения сообщения (гибкий интерфейс)
     */
    public function logMessageReceived($message, array $context = []): void
    {
        $messageType = is_object($message) ? get_class($message) : (string)$message;
        $this->info('Message received from queue', array_merge($context, [
            'message_type' => $messageType,
            'queue_action' => 'received',
        ]));
    }

    /**
     * Базовое логирование с уровнем info
     */
    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    /**
     * Базовое логирование с уровнем error
     */
    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    /**
     * Базовое логирование с уровнем warning
     */
    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    /**
     * Базовое логирование с уровнем debug
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    /**
     * Универсальное логирование с добавлением метаданных
     */
    public function log(string $level, string $message, array $context = []): void
    {
        // Получаем информацию о вызывающем коде
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
        $caller = $backtrace[2] ?? $backtrace[1] ?? [];

        // Формируем полный контекст
        $fullContext = array_merge(
            $this->requestIdService->getLoggingContext(),
            $context,
            [
                'caller_class' => $caller['class'] ?? 'unknown',
                'caller_method' => $caller['function'] ?? 'unknown',
            ]
        );

        $this->logger->log($level, $message, $fullContext);
    }
}
