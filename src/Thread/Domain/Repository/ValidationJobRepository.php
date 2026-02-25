<?php

namespace App\Thread\Domain\Repository;

use App\Thread\Domain\Entity\ValidationJob;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ValidationJobRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
    )
    {
        parent::__construct($registry, ValidationJob::class);
    }
}