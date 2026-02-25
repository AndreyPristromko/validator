<?php

declare(strict_types=1);

namespace App\TextAnalysis\Infrastructure\Persistence\Doctrine;

use App\TextAnalysis\Infrastructure\Persistence\Doctrine\TextAnalysisResultRepositoryInterface;
use App\TextAnalysis\Entity\TextAnalysisResult;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

class TextAnalysisResultRepository implements TextAnalysisResultRepositoryInterface
{
    private EntityRepository $repository;

    public function __construct(private EntityManagerInterface $em)
    {
        $this->repository = $this->em->getRepository(TextAnalysisResult::class);
    }

    public function save(TextAnalysisResult $analysis): void
    {
        $this->em->persist($analysis);
        $this->em->flush();
    }

    public function find(string $id): ?TextAnalysisResult
    {
        return $this->repository->find($id);
    }

    public function findByStatus(string $status): array
    {
        return $this->repository->createQueryBuilder('t')
            ->andWhere('t.status = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getResult();
    }

    public function delete(TextAnalysisResult $analysis): void
    {
        $this->em->remove($analysis);
        $this->em->flush();
    }
}
