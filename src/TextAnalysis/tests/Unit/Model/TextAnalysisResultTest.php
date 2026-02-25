<?php

declare(strict_types=1);

namespace App\TextAnalysis\Tests\Unit\Model;

use PHPUnit\Framework\TestCase;
use App\TextAnalysis\Domain\Entity\TextAnalysisResult;
use App\TextAnalysis\Domain\Enum\AnalysisStatus;

class TextAnalysisResultTest extends TestCase
{
    public function testSettersAndGetters(): void
    {
        $rawData = ['test' => 'data'];
        $result = new TextAnalysisResult($rawData);
        
        $this->assertNotEmpty($result->getId());
        
        $result->setMessageId('test_message_id');
        $this->assertEquals('test_message_id', $result->getMessageId());

        $result->setQolioThreadsMetaKey('test_key');
        $this->assertEquals('test_key', $result->getQolioThreadsMetaKey());

        $result->markAsValid();
        $this->assertEquals(AnalysisStatus::VALID, $result->getStatus());

        $result->setOriginalInvalidAnswers(['invalid1', 'invalid2']);
        $this->assertEquals(['invalid1', 'invalid2'], $result->getOriginalInvalidAnswers());

        $result->setOriginThread(['thread' => 'data']);
        $this->assertEquals(['thread' => 'data'], $result->getOriginThread());

        $this->assertEquals($rawData, $result->getRawData());
    }
} 