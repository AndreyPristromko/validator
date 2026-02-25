<?php

declare(strict_types=1);

namespace App\MyBusinessFeature\Infrastructure\Repository;

use App\MyBusinessFeature\Domain\Entity\MyEntity;
use App\MyBusinessFeature\Domain\Repository\MyEntityRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

class MyEntityRepository implements MyEntityRepositoryInterface
{
    public function __construct(private EntityManagerInterface $em) {}

    public function save(MyEntity $entity): void
    {
        $this->em->persist($entity);
        $this->em->flush();
    }

    public function find(int $id): ?MyEntity
    {
        return $this->em->getRepository(MyEntity::class)->find($id);
    }
}
