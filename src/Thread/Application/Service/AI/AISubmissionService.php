<?php

namespace App\Thread\Application\Service\AI;

use App\Thread\Domain\Constant\CriterionStatus;
use App\Thread\Domain\Constant\CriterionTransition;
use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Repository\CriterionRepository;
use App\Thread\Infrastructure\Http\SymfonyExternalHttpClient;
use App\Thread\Application\Service\SummarizeContextService;
use App\Thread\Domain\Service\DatabaseService;
use App\Infrastructure\Logging\ContextualLoggerService;
use App\Infrastructure\Logging\RequestIdService;
use Symfony\Component\Workflow\WorkflowInterface;

class AISubmissionService
{
    public function __construct(
        private readonly SymfonyExternalHttpClient $httpClient,
        private readonly WorkflowInterface $workflow,
        private readonly CriterionRepository $criterionRepository,
        private readonly ContextualLoggerService $logger,
        private readonly RequestIdService $requestIdService,
        private readonly DatabaseService $databaseService,
        private readonly SummarizeContextService $contextService,
    )
    {
    }

    public function submitToAI(Communication $communication, array $metadata): void
    {
        $this->logger->logOperationStart('ai_submission', [
            'communication_id' => $communication->getId()->toString(),
            'current_status' => $communication->getStatus(),
            'assistant_id' => $communication->getAssistantId(),
            'analyze_job_id' => $communication->getAnalyzeJobId()->toString()
        ]);

        try {
            $payload = [
                'conversation' => $communication->getConversation(),
                'speech_id' => $communication->getSpeechId(),
                'call_back_url' => $communication->getCallBackUrl(),
                'system_prompt' => $communication->getSystemPrompt(), // в критериях останется свой system_prompt
                'qolio_interaction_url' => $communication->getQolioInteractionUrl(),
                'source_metadata' => array_merge(
                    [
                        "analyze_job_id" => $communication->getAnalyzeJobId()->toString(),
                        "communication_id" => $communication->getId()->toString(),
                        'request_id' => $this->requestIdService->getRequestId()
                    ], 
                    $metadata
                )
            ];
            $payload = array_filter($payload, fn($value) => $value !== null);

            $this->logger->info('Подготовлен payload для AI', [
                'communication_id' => $communication->getId()->toString(),
                'payload_keys' => array_keys($payload),
                'conversation_length' => strlen($payload['conversation'] ?? ''),
                'system_prompt_length' => strlen($payload['system_prompt'] ?? ''),
                'has_callback_url' => !empty($payload['call_back_url']),
                'backend_url' => $metadata['backend_url'] ?? ''
            ]);

            $assistantId = $communication->getAssistantId();
            $assistantIdForUrl = $assistantId ?? 'null';
            $endpoint = $_ENV['AI_SERVICE_ENDPOINT'] . '/' . $assistantIdForUrl;

            $headers = [
                'X-Delay-Key' => $this->contextService->getDelayKey(),
                'X-Request-ID' => $this->requestIdService->getRequestId()
            ];

            $this->logger->logApiCall('POST', $endpoint, [
                'communication_id' => $communication->getId()->toString(),
                'payload_size' => strlen(json_encode($payload)),
                'headers' => array_keys($headers)
            ]);

            $this->httpClient->post($endpoint, [
                'json' => $payload,
                'headers' => $headers
            ]);

            $this->logger->logApiResponse(200, $endpoint, [
                'communication_id' => $communication->getId()->toString(),
                'result' => 'success'
            ]);

            $criteria = $this->criterionRepository->findBy([
                'communication_id' => $communication->getId()->toString()
            ]);

            foreach ($criteria as $criterion) {
                $this->logger->logStateChange(
                    'Criterion ' . $criterion->getId()->toString(),
                    CriterionStatus::SUBMISSION_TO_AI_IN_PROGRESS->value,
                    CriterionStatus::AWAITING_AI_CALLBACK->value,
                    [
                        'transition' => CriterionTransition::AI_SUBMISSION_INITIATED_SUCCESSFULLY->value
                    ]
                );

                $this->workflow->apply($criterion, CriterionTransition::AI_SUBMISSION_INITIATED_SUCCESSFULLY->value);
            }

            $this->databaseService->flush();

            $this->logger->logOperationEnd('ai_submission', [
                'communication_id' => $communication->getId()->toString(),
                'endpoint' => $endpoint,
                'result' => 'success'
            ]);

        } catch (\Throwable $e) {
            $this->logger->logException($e, 'ai_submission', [
                'communication_id' => $communication->getId()->toString(),
                'endpoint' => $endpoint ?? 'not_set'
            ]);

            $criteria = $this->criterionRepository->findBy([
                'communication_id' => $communication->getId()->toString()
            ]);

            foreach ($criteria as $criterion) {

                $criterion->setErrorDetails([
                    'message' => $e->getMessage(),
                    'code' => $e->getCode(),
                    'trace' => $e->getTraceAsString(),
                    'request_id' => $this->requestIdService->getRequestId()
                ]);

                $this->databaseService->persist($criterion);

                $this->logger->logStateChange(
                    'Criterion ' . $criterion->getId()->toString(),
                    CriterionStatus::SUBMISSION_TO_AI_IN_PROGRESS->value,
                    CriterionStatus::SUBMISSION_INITIATION_FAILED->value,
                    [
                        'transition' => CriterionTransition::AI_SUBMISSION_INITIATION_ERROR->value,
                        'error_message' => $e->getMessage()
                    ]
                );

                $this->workflow->apply($criterion, CriterionTransition::AI_SUBMISSION_INITIATION_ERROR->value);
            }

            $this->databaseService->flush();

            throw $e;
        }
    }
}