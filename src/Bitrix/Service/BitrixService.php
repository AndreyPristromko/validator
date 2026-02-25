<?php

declare(strict_types=1);

namespace App\Bitrix\Service;

use App\Bitrix\Entities\ClientInteraction;
use App\Bitrix\Entities\Integration;
use App\Bitrix\Repository\IntegrationRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

class BitrixService
{
    public function __construct(
        // private IntegrationRepositoryInterface $repository,
        private EntityManagerInterface $em
    ) {}

    // public function createEntity(string $name): Integration
    // {
    //     $entity = new Integration($name);
    //     $this->repository->save($entity);
    //     return $entity;
    // }

    public function getIntegration(): ?Integration
    {
        $id = 'c02d6be9-983e-44de-9aad-e6338c1d9c69';
        $integration = $this->em->getRepository(Integration::class)->find($id);
        return $integration;
    }

    public function getInteractions(): array
    {
        $id = 'c02d6be9-983e-44de-9aad-e6338c1d9c69';
        $clientInteractions = $this->em->getRepository(ClientInteraction::class)
            ->createQueryBuilder('ci')
            ->where('ci.origin_integration_id = :id')
            ->setParameter('id', $id)
            ->setMaxResults(100) // Аналог LIMIT 100
            ->getQuery()
            ->getResult();
        return $clientInteractions;
    }
}
