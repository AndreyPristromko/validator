<?php

declare(strict_types=1);

namespace App\TextAnalysis\Infrastructure\Serializer;

use App\TextAnalysis\Domain\Entity\TextAnalysisResult;

class TextAnalysisResultSerializer
{
    public function serialize(TextAnalysisResult $result): array
    {
        return [
            'id' => $result->getId(),
            'messageId' => $result->getMessageId(),
            'qolioThreadsMetaKey' => $result->getQolioThreadsMetaKey(),
            'status' => $result->getStatus()->value,
            'originalInvalidAnswers' => $result->getOriginalInvalidAnswers(),
            'originThread' => $result->getOriginThread(),
            'rawData' => $result->getRawData(),
            'qolioOrganizationId' => $result->getQolioOrganizationId(),
            'qolioCommunicationId' => $result->getQolioCommunicationId(),
            'qolioJobId' => $result->getQolioJobId(),
            'qolioAfterValidationUrl' => $result->getQolioAfterValidationUrl(),
            'validationProcess' => $result->getValidationProcess(),
            'retryValidationProcess' => $result->getRetryValidationProcess(),
            'validationRules' => $result->getValidationRules(),
            'outputCurl' => $result->getOutputCurl(),
            'createdAt' => $result->getCreatedAt()->format('c'),
            'updatedAt' => $result->getUpdatedAt()->format('c'),
        ];
    }
} 