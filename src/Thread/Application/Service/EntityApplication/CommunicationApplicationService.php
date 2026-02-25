<?php

declare(strict_types=1);

namespace App\Thread\Application\Service\EntityApplication;

use App\Thread\Application\DTO\JobInitialize\CommunicationData;
use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Service\CommunicationService;
use App\Thread\Domain\Service\DatabaseService;
use Ramsey\Uuid\UuidInterface;

class CommunicationApplicationService implements EntityApplicationInterface
{
    public function __construct(
        private readonly CommunicationService $domainService,
        private readonly DatabaseService $databaseService
    ) {
    }

    public function create(mixed $data, mixed ...$args): mixed
    {
        /** @var CommunicationData $data */
        /** @var UuidInterface $validationJobId */
        $validationJobId = $args[0];
        
        $communication = $this->domainService->createFromData($data, $validationJobId);
        $this->databaseService->save($communication);
        return $communication;
    }
}
