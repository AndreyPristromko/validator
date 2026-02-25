<?php

declare(strict_types=1);

namespace App\Thread\Application\Service\EntityApplication;

use App\Thread\Application\DTO\JobInitialize\CriterionData;
use App\Thread\Domain\Entity\Criterion;
use App\Thread\Domain\Service\CriterionService;
use App\Thread\Domain\Service\DatabaseService;
use Ramsey\Uuid\UuidInterface;

class CriterionApplicationService implements EntityApplicationInterface
{
    public function __construct(
        private readonly CriterionService $domainService,
        private readonly DatabaseService $databaseService
    ) {
    }

    public function create(mixed $data, mixed ...$args): mixed
    {
        /** @var CriterionData $data */
        /** @var UuidInterface $communicationId */
        $communicationId = $args[0];
        
        $criterion = $this->domainService->createFromData($data, $communicationId);
        $this->databaseService->save($criterion);
        return $criterion;
    }
}
