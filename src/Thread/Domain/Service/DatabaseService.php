<?php

declare(strict_types=1);

namespace App\Thread\Domain\Service;
use App\Thread\Domain\Constant\CriterionTransition;
use App\Thread\Domain\Constant\CriterionStatus;
use App\Thread\Domain\Repository\CriterionRepository;
use Symfony\Component\Workflow\WorkflowInterface;
use App\Thread\Application\DTO\AIAnalysis\AnalysisData;

use Doctrine\ORM\EntityManagerInterface;
use Throwable;

class DatabaseService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CriterionRepository $criterionRepository,
        private readonly WorkflowInterface $criterionValidation
    ) 
    {
    }


    public function executeInTransaction(callable $operation): mixed
    {
        $this->entityManager->beginTransaction();
        
        try {
            $result = $operation();
            $this->entityManager->commit();
            return $result;
        } catch (Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }

    public function persist(object $entity): void
    {
        $this->entityManager->persist($entity);
    }

    public function save(object $entity): void
    {
        $this->entityManager->persist($entity);
        $this->entityManager->flush();
    }

    public function saveAll(array $entities): void
    {
        foreach ($entities as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();
    }

    public function flush(): void
    {
        $this->entityManager->flush();
    }

    public function remove(object $entity): void
    {
        $this->entityManager->remove($entity);
    }

    public function setAllCriteriaFailed(string $communicationId, array $errorDetails, AnalysisData $dto): void
    {
        $this->executeInTransaction(function () use ($communicationId, $errorDetails, $dto) {
            $criteria = $this->criterionRepository->findBy([
                'communication_id' => $communicationId,
                'status' => CriterionStatus::AWAITING_AI_CALLBACK->value
            ]);
            foreach ($criteria as $criterion) {
                $criterion->setErrorDetails($errorDetails);
                $criterion->setAiResponse($dto->toArray());
                $this->criterionValidation->apply($criterion, CriterionTransition::CRITERION_PROCESSING_ERROR->value);
                $this->entityManager->persist($criterion);
            }
            $this->entityManager->flush();
        });
    }
}
