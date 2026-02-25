<?php

declare(strict_types=1);

namespace App\Thread\Application\Service\EntityApplication;

use App\Thread\Domain\Constant\ValidationJobStatus;
use App\Thread\Domain\Entity\ValidationJob;
use App\Thread\Domain\Service\DatabaseService;
use App\Thread\Domain\Service\ValidationJobService;

class ValidationJobApplicationService implements EntityApplicationInterface
{
    public function __construct(
        private readonly ValidationJobService $domainService,
        private readonly DatabaseService $databaseService
    ) {
    }

    public function create(mixed $data, mixed ...$args): mixed
    {
        /** @var array|null $rules */
        $rules = $data;
        
        $validationJob = $this->domainService->createNew($rules);
        $this->databaseService->save($validationJob);
        return $validationJob;
    }

    public function updateStatus(ValidationJob $validationJob, ValidationJobStatus $status): void
    {
        $validationJob->setStatus($status->value);
        $this->databaseService->save($validationJob);
    }
}
