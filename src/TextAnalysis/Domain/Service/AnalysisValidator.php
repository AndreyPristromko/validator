<?php


declare(strict_types=1);

namespace App\TextAnalysis\Domain\Service;

class AnalysisValidator
{
    public function validate(array $rawData): ValidationResult
    {
        $isValid = $this->checkDataValidity($rawData);
        $validatedData = $isValid ? $this->normalizeData($rawData) : [];

        return new ValidationResult($isValid, $validatedData);
    }

    private function checkDataValidity(array $data): bool
    {
        return isset($data['text'], $data['score'])
            && is_string($data['text'])
            && is_numeric($data['score']);
    }

    private function normalizeData(array $data): array
    {
        return [
            'text' => trim($data['text']),
            'score' => (float)$data['score'],
            'validated_at' => time()
        ];
    }
}