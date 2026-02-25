<?php

declare(strict_types=1);

namespace App\TextAnalysis\Application\Service;

use App\TextAnalysis\Domain\Entity\TextAnalysisResult;

interface ValidationResultSenderInterface
{
    /**
     * Sends validation results to the specified URL
     *
     * @param TextAnalysisResult $result The validation result to send
     * @return array The response from the external service
     */
    public function send(TextAnalysisResult $result): array;
} 