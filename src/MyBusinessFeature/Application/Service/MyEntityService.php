<?php

declare(strict_types=1);

namespace App\MyBusinessFeature\Application\Service;

use App\MyBusinessFeature\Domain\Entity\MyEntity;
use App\MyBusinessFeature\Domain\Repository\MyEntityRepositoryInterface;

class MyEntityService
{
    public function __construct(private MyEntityRepositoryInterface $repository) {}

    public function createEntity(string $name): MyEntity
    {
        $entity = new MyEntity($name);
        $this->repository->save($entity);
        return $entity;
    }

    public function getEntity(int $id): ?MyEntity
    {
        return $this->repository->find($id);
    }
}
