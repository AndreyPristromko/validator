<?php

declare(strict_types=1);

namespace App\Thread\Application\Service;

use App\Thread\Application\DTO\JobInitialize\JobInitializeRequest;
use App\Thread\Application\DTO\JobInitialize\ValidationJobRequest;
use App\Thread\Application\Service\Validation\DtoValidatorService;
use App\Thread\Domain\Entity\ValidationJob;
use App\Thread\Domain\Exception\ValidationJobException;
use App\Infrastructure\Logging\ContextualLoggerService;
use InvalidArgumentException;
use JsonException;
use Throwable;

class ValidationJobRequestProcessor
{
    public function __construct(
        private readonly DtoValidatorService $dtoValidator,
        private readonly JobInitializationService $jobInitializationService,
        private readonly JobInitializeRequestBuilder $requestBuilder,
        private readonly ContextualLoggerService $logger,
        private readonly string $defaultCallbackUrl,
    ) {
    }

    /**
     * @throws Throwable
     */
    public function processRequest(string $content, ?string $delayKey, ?string $backendUrl): array
    {
        $this->logger->debug('Получен запрос на инициализацию validation job', [
            'content_preview' => substr($content, 0, 200) . (strlen($content) > 200 ? '...' : ''),
            'full_content_length' => strlen($content)
        ]);

        $data = $this->parseJson($content);
        $dto = $this->validateDto($data);

        $metadata = $dto->getMetadata();
        $metadata['x_delay_key'] = $delayKey;
        $dto = $dto->setMetadata($metadata);

        $validationJob = $this->initializeJob($dto, $backendUrl);

        return [
            'success' => true,
            'validation_job' => $validationJob,
            'error_response' => null
        ];
    }

    private function parseJson(string $content): array
    {
        try {
            $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $this->logger->error('Некорректный JSON в запросе', [
                'json_error' => $e->getMessage(),
                'json_error_code' => $e->getCode(),
                'content_preview' => substr($content, 0, 500),
                'validation_step' => 'json_decode'
            ]);

            throw new InvalidArgumentException('Некорректный JSON в запросе: ' . $e->getMessage(), previous: $e);
        }

        $this->logger->info('JSON успешно декодирован', [
            'data_keys' => array_keys($data),
            'validation_step' => 'json_decode_success'
        ]);

        return $data;
    }

    private function validateDto(array $data): ValidationJobRequest
    {
        $validationResult = $this->dtoValidator->validateDto(
            ValidationJobRequest::class,
            $data,
        );

        if ($validationResult['response'] !== null) {
            $this->logger->warning('Валидация DTO не пройдена', [
                'validation_step' => 'dto_validation_failed',
                'response_status' => $validationResult['response']->getStatusCode()
            ]);
            
            throw new InvalidArgumentException(
                'DTO validation failed: ' . $validationResult['response']->getContent()
            );
        }

        $this->logger->info('DTO успешно провалидирован', [
            'validation_step' => 'dto_validation_success',
            'dto_class' => ValidationJobRequest::class
        ]);

        return $validationResult['dto'];
    }

    /**
     * @throws Throwable
     */
    private function initializeJob(ValidationJobRequest $dto, ?string $backendUrl): ValidationJob
    {
        $communications = $this->requestBuilder->buildCommunications($dto->getBatch(), $this->defaultCallbackUrl);
        $jobRequest = new JobInitializeRequest($communications, $dto->getRules(), $dto->getMetadata());
        
        $this->logger->info('Инициализация validation job', [
            'callback_url' => $this->defaultCallbackUrl,
            'communications_count' => count($communications),
            'rules_questions_count' => $dto->getRules()['questions_count'] ?? 0,
            'rules_answer_rules_count' => count($dto->getRules()['answer_rules'] ?? [])
        ]);

        return $this->jobInitializationService->initialize($jobRequest, $backendUrl);
    }
}
