<?php

declare(strict_types=1);

namespace App\TextAnalysis\Application\Service;

use App\TextAnalysis\Domain\Entity\TextAnalysisResult;

interface RetryServiceInterface
{
    /**
     * Обрабатывает повторную валидацию результата анализа
     */
    public function handleRetryValidation(TextAnalysisResult $result): void;
} 