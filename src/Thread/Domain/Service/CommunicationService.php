<?php

declare(strict_types=1);

namespace App\Thread\Domain\Service;

use App\Thread\Application\DTO\JobInitialize\CommunicationData;
use App\Thread\Domain\Constant\CommunicationStatus;
use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Exception\EntityProcessingException;
use Ramsey\Uuid\UuidInterface;

class CommunicationService
{
    public function __construct(
        private readonly string $defaultCallbackUrl,
    ) {
    }

    /**
     * Создание новой Communication в статусе PENDING_CREATION
     * 
     * @throws EntityProcessingException
     */
    public function createFromData(CommunicationData $data, UuidInterface $validationJobId): Communication
    {
        try {
            $communication = new Communication();
            $communication->setStatus(CommunicationStatus::PENDING_CREATION->value);
            $communication->setAnalyzeJobId($data->analyze_job_id);
            $communication->setAssistantId($data->assistant_id);
            $communication->setValidationJobId($validationJobId);

            $communication->setConversation($data->conversation);
            $communication->setSpeechId($data->speech_id);
            $communication->setSystemPrompt($data->system_prompt);
            $callbackUrl = !empty($data->call_back_url) ? $data->call_back_url : $this->defaultCallbackUrl;
            $communication->setCallBackUrl($callbackUrl);
            
            if ($data->qolio_interaction_url !== null) {
                $communication->setQolioInteractionUrl($data->qolio_interaction_url);
            }

            return $communication;
        } catch (\Throwable $e) {
            throw new EntityProcessingException(
                'Failed to create communication from data',
                [
                    'validation_job_id' => $validationJobId->toString(),
                    'analyze_job_id' => $data->analyze_job_id->toString(),
                    'assistant_id' => $data->assistant_id
                ],
                $e
            );
        }
    }
}