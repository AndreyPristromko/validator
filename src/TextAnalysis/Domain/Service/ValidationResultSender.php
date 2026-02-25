<?php

declare(strict_types=1);

namespace App\TextAnalysis\Domain\Service;

use App\TextAnalysis\Domain\Entity\TextAnalysisResult;
use App\TextAnalysis\Domain\Exception\ValidationResultSendException;
use App\TextAnalysis\Infrastructure\Http\SymfonyExternalHttpClient;
use Psr\Log\LoggerInterface;
class ValidationResultSender
{
    public function __construct(
        private readonly SymfonyExternalHttpClient $httpClient,
        private readonly LoggerInterface $logger
    ) {
    }

    public function send(TextAnalysisResult $result): array
    {
        $this->logger->info('🔄 Отправка результатов валидации', [
            'result_id' => $result->getId(),
            'status' => $result->getStatus(),
            'organization_id' => $result->getQolioOrganizationId(),
            'communication_id' => $result->getQolioCommunicationId(),
            'job_id' => $result->getQolioJobId(),
            'file' => __FILE__,
            'line' => __LINE__,
            'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
        ]);

        try {
            $response = $this->httpClient->post($result->getQolioAfterValidationUrl(), [
                'json' => [
                    'id' => $result->getId(),
                    'validated_data' => is_null($result->getAfterRetryData()) 
                        ? $result->getBeforeRetryData()
                        : $result->getAfterRetryData(),
                    'status' => $result->getStatus(),
                    'qolio_organization_id' => $result->getQolioOrganizationId(),
                    'qolio_communication_id' => $result->getQolioCommunicationId(),
                    'qolio_job_id' => $result->getQolioJobId(),
                    'message_id' => $result->getMessageId(),
                    'error_message' => $result->getValidationProcess()['response']['errors']['response_error'][0]['message'] ?? null,
                    'error_context' => $result->getValidationProcess()['response']['errors']['response_error'][0]['context'] ?? null,
                    'original_code' => $result->getOriginalCode()
                ]
            ]);

            $this->logger->info('✅ Результаты валидации успешно отправлены', [
                'result_id' => $result->getId(),
                'response_status' => $response['status_code'],
                'file' => __FILE__,
                'line' => __LINE__,
                'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
            ]);

            return $response;
        } catch (\Throwable $e) {
            $this->logger->error('❌ Ошибка при отправке результатов валидации', [
                'result_id' => $result->getId(),
                'error_message' => $e->getMessage(),
                'error_class' => get_class($e),
                'error_code' => $e->getCode(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'file' => __FILE__,
                'line' => __LINE__,
                'handler_location' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
            ]);

            throw new ValidationResultSendException(
                'Failed to send validation results: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }
} 