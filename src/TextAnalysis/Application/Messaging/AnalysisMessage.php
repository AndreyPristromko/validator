<?php

declare(strict_types=1);

namespace App\TextAnalysis\Application\Messaging;

final class AnalysisMessage
{
    public function __construct(
        private readonly array $rawAnalysisData
    ) {
    }

    public function getRawAnalysisData(): array
    {
        return $this->rawAnalysisData;
    }
}