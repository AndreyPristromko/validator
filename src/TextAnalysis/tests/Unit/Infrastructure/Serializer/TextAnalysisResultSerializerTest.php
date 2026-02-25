<?php

declare(strict_types=1);

namespace App\TextAnalysis\Tests\Unit\Infrastructure\Serializer;

use PHPUnit\Framework\TestCase;
use App\TextAnalysis\Domain\Entity\TextAnalysisResult;
use App\TextAnalysis\Infrastructure\Serializer\TextAnalysisResultSerializer;
use App\TextAnalysis\Domain\Enum\AnalysisStatus;

class TextAnalysisResultSerializerTest extends TestCase
{
    private TextAnalysisResultSerializer $serializer;

    protected function setUp(): void
    {
        $this->serializer = new TextAnalysisResultSerializer();
    }

    public function testSerialize(): void
    {
        $rawData = ['test' => 'data'];
        $result = new TextAnalysisResult($rawData);
        
        $result->setMessageId('test_message_id');
        $result->setQolioThreadsMetaKey('test_key');
        $result->markAsValid();
        $result->setOriginalInvalidAnswers(['invalid1']);
        $result->setOriginThread(['thread' => 'data']);
        $result->setQolioOrganizationId('org_id');
        $result->setQolioCommunicationId('comm_id');
        $result->setQolioJobId('job_id');
        $result->setQolioAfterValidationUrl('http://test.com');
        $result->setValidationProcess(['process' => 'data']);
        $result->setRetryValidationProcess(['retry' => 'data']);
        $result->setValidationRules(['rules' => 'data']);
        $result->setOutputCurl(['curl' => 'data']);

        $serialized = $this->serializer->serialize($result);

        $this->assertEquals($result->getId(), $serialized['id']);
        $this->assertEquals('test_message_id', $serialized['messageId']);
        $this->assertEquals('test_key', $serialized['qolioThreadsMetaKey']);
        $this->assertEquals(AnalysisStatus::VALID->value, $serialized['status']);
        $this->assertEquals(['invalid1'], $serialized['originalInvalidAnswers']);
        $this->assertEquals(['thread' => 'data'], $serialized['originThread']);
        $this->assertEquals($rawData, $serialized['rawData']);
        $this->assertEquals('org_id', $serialized['qolioOrganizationId']);
        $this->assertEquals('comm_id', $serialized['qolioCommunicationId']);
        $this->assertEquals('job_id', $serialized['qolioJobId']);
        $this->assertEquals('http://test.com', $serialized['qolioAfterValidationUrl']);
        $this->assertEquals(['process' => 'data'], $serialized['validationProcess']);
        $this->assertEquals(['retry' => 'data'], $serialized['retryValidationProcess']);
        $this->assertEquals(['rules' => 'data'], $serialized['validationRules']);
        $this->assertEquals(['curl' => 'data'], $serialized['outputCurl']);
        $this->assertIsString($serialized['createdAt']);
        $this->assertIsString($serialized['updatedAt']);
    }
} 