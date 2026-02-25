<?php

declare(strict_types=1);

namespace App\MyBusinessFeature\Domain\Repository;

use App\MyBusinessFeature\Domain\Entity\MyEntity;

interface MyEntityRepositoryInterface
{
    public function save(MyEntity $entity): void;
    public function find(int $id): ?MyEntity;
}
