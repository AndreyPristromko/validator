<?php

declare(strict_types=1);

namespace App\Tests\Thread\Application\Service;

use App\Thread\Application\Service\JobInitializeRequestBuilder;
use App\Thread\Application\Service\SystemPromptParser;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class JobInitializeRequestBuilderTest extends TestCase
{
    private JobInitializeRequestBuilder $builder;
    private SystemPromptParser|MockObject $systemPromptParser;

    protected function setUp(): void
    {
        $this->systemPromptParser = $this->createMock(SystemPromptParser::class);
        $this->builder = new JobInitializeRequestBuilder($this->systemPromptParser);
    }

    public function testBuildCommunicationsWithValidData(): void
    {
        $this->systemPromptParser
            ->expects($this->exactly(2))
            ->method('parse')
            ->willReturnMap([
                ['System prompt 1', ['criterion1' => ['system_prompt' => '"System prompt 1"', 'callback_url' => '"http://cb1.com"', 'question' => '"Question 1"', 'rules' => '"Rules 1"']]],
                ['System prompt 2', ['criterion1' => ['system_prompt' => '"System prompt 2"', 'callback_url' => '"http://cb2.com"', 'question' => '"Question 2"', 'rules' => '"Rules 2"']]]
            ]);

        $batch = [
            [
                'analyze_job_id' => '123e4567-e89b-12d3-a456-426614174000',
                'assistant_id' => 'assistant1',
                'conversation' => 'Hello world',
                'speech_id' => 'speech1',
                'system_prompt' => 'System prompt 1',
                'call_back_url' => 'http://callback1.com'
            ],
            [
                'analyze_job_id' => '223e4567-e89b-12d3-a456-426614174001', 
                'assistant_id' => 'assistant2',
                'conversation' => 'Hello again',
                'speech_id' => 'speech2', 
                'system_prompt' => 'System prompt 2',
                'call_back_url' => 'http://callback2.com'
            ]
        ];

        $result = $this->builder->buildCommunications($batch);

        $this->assertCount(2, $result);
        
        // Первая communication
        $firstComm = $result[0];
        $this->assertEquals('123e4567-e89b-12d3-a456-426614174000', $firstComm->analyze_job_id->toString());
        $this->assertEquals('assistant1', $firstComm->assistant_id);
        $this->assertEquals('Hello world', $firstComm->conversation);
        $this->assertCount(1, $firstComm->criteria);

        // Вторая communication
        $secondComm = $result[1];
        $this->assertEquals('223e4567-e89b-12d3-a456-426614174001', $secondComm->analyze_job_id->toString());
        $this->assertEquals('assistant2', $secondComm->assistant_id);
        $this->assertEquals('Hello again', $secondComm->conversation);
        $this->assertCount(1, $secondComm->criteria);
    }

    public function testBuildCommunicationsWithEmptyData(): void
    {
        $batch = [];
        $result = $this->builder->buildCommunications($batch);

        $this->assertCount(0, $result);
    }

    public function testBuildCommunicationsWithDefaultCallback(): void
    {
        $this->systemPromptParser
            ->expects($this->once())
            ->method('parse')
            ->willReturn(['criterion1' => ['system_prompt' => '"Test prompt"', 'question' => '"Test question"', 'rules' => '"Test rules"']]);

        $batch = [
            [
                'analyze_job_id' => '123e4567-e89b-12d3-a456-426614174000',
                'assistant_id' => 'assistant1',
                'conversation' => 'Test conversation',
                'speech_id' => 'speech1',
                'system_prompt' => 'Test prompt'
                // call_back_url отсутствует - должен использоваться defaultCallbackUrl
            ]
        ];

        $result = $this->builder->buildCommunications($batch, 'http://default-callback.com');

        $this->assertCount(1, $result);
        $this->assertCount(1, $result[0]->criteria);
    }

    public function testBuildCommunicationsWithInvalidUuid(): void
    {
        $batch = [
            [
                'analyze_job_id' => 'invalid-uuid',
                'assistant_id' => 'assistant1',
                'conversation' => 'Test conversation',
                'speech_id' => 'speech1',
                'system_prompt' => 'Test prompt',
                'call_back_url' => 'http://callback.com'
            ]
        ];

        $this->expectException(\InvalidArgumentException::class);
        
        $this->builder->buildCommunications($batch);
    }
}
