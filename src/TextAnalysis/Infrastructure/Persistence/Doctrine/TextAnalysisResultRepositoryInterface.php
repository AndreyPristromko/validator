<?php

declare(strict_types=1);

namespace App\TextAnalysis\Infrastructure\Persistence\Doctrine;

use App\TextAnalysis\Entity\TextAnalysisResult;

interface TextAnalysisResultRepositoryInterface
{
    public function save(TextAnalysisResult $analysis): void;

    public function find(string $id): ?TextAnalysisResult;

    /**
     * @return TextAnalysisResult[]
     */
    public function findByStatus(string $status): array;

    public function delete(TextAnalysisResult $analysis): void;
}