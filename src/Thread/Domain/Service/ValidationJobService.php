<?php

declare(strict_types=1);

namespace App\Thread\Domain\Service;

use App\Thread\Domain\Constant\ValidationJobStatus;
use App\Thread\Domain\Entity\ValidationJob;
use App\Thread\Domain\Exception\EntityProcessingException;

class ValidationJobService
{
    /**
     * Создание нового ValidationJob в статусе PROCESSING
     * 
     * @throws EntityProcessingException
     */
    public function createNew(?array $rules = null): ValidationJob
    {
        try {
            $validationJob = new ValidationJob();
            $validationJob->setStatus(ValidationJobStatus::PROCESSING->value);
            
            if ($rules !== null) {
                $validationJob->setRules($rules);
            }

            return $validationJob;
        } catch (\Throwable $e) {
            throw new EntityProcessingException(
                'Failed to create new validation job',
                ['rules_provided' => $rules !== null],
                $e
            );
        }
    }
}