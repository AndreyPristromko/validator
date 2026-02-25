<?php

declare(strict_types=1);

namespace App\Thread\Domain\Service;

use App\Thread\Application\DTO\JobInitialize\CriterionData;
use App\Thread\Domain\Constant\CriterionStatus;
use App\Thread\Domain\Entity\Criterion;
use App\Thread\Domain\Exception\EntityProcessingException;
use Ramsey\Uuid\UuidInterface;

class CriterionService
{
    public function __construct()
    {

    }

    /**
     * Создание нового Criterion в статусе PENDING_AI_SUBMISSION
     * 
     * @throws EntityProcessingException
     */
    public function createFromData(CriterionData $data, UuidInterface $communicationId): Criterion
    {
        try {
            $criterion = new Criterion();
            $criterion->setCommunicationId($communicationId);
            $criterion->setStatus(CriterionStatus::PENDING_AI_SUBMISSION->value);
            $criterion->setSystemPrompt($data->system_prompt);
            $criterion->setPromptId($data->prompt_id);

            return $criterion;
        } catch (\Throwable $e) {
            throw new EntityProcessingException(
                'Failed to create criterion from data',
                [
                    'communication_id' => $communicationId->toString(),
                    'speech_id' => $data->speech_id,
                    'prompt_id' => $data->prompt_id
                ],
                $e
            );
        }
    }
}