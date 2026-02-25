<?php

declare(strict_types=1);

namespace App\Tests\Thread\Application\Service;

use App\Thread\Application\Service\SystemPromptParser;
use PHPUnit\Framework\TestCase;

class SystemPromptParserTest extends TestCase
{
    private SystemPromptParser $parser;

    protected function setUp(): void
    {
        $this->parser = new SystemPromptParser();
    }

    public function testParseValidSingleCriterion(): void
    {
        $systemPrompt = 'criterion1: {system_prompt: "Analyze the conversation", callback_url: "http://example.com/callback"}';
        $result = $this->parser->parse($systemPrompt);

        $this->assertCount(1, $result);
        $this->assertArrayHasKey('criterion1', $result);
        $this->assertEquals('"Analyze the conversation"', $result['criterion1']['system_prompt']);
        $this->assertEquals('"http://example.com/callback"', $result['criterion1']['callback_url']);
    }

    public function testParseMultipleCriteria(): void
    {
        $systemPrompt = 'criterion1: {system_prompt: "First task", callback_url: "http://example.com/cb1"}. criterion2: {system_prompt: "Second task", callback_url: "http://example.com/cb2"}';
        $result = $this->parser->parse($systemPrompt);

        $this->assertCount(2, $result);
        
        $this->assertArrayHasKey('criterion1', $result);
        $this->assertEquals('"First task"', $result['criterion1']['system_prompt']);
        $this->assertEquals('"http://example.com/cb1"', $result['criterion1']['callback_url']);
        
        $this->assertArrayHasKey('criterion2', $result);
        $this->assertEquals('"Second task"', $result['criterion2']['system_prompt']);
        $this->assertEquals('"http://example.com/cb2"', $result['criterion2']['callback_url']);
    }

    public function testParseCriterionWithAdditionalFields(): void
    {
        $systemPrompt = 'criterion1: {system_prompt: "Analyze", callback_url: "http://example.com", speech_id: "speech123", secondary_prompt: "Additional context"}';
        $result = $this->parser->parse($systemPrompt);

        $this->assertArrayHasKey('criterion1', $result);
        $this->assertEquals('"Analyze"', $result['criterion1']['system_prompt']);
        $this->assertEquals('"http://example.com"', $result['criterion1']['callback_url']);
        $this->assertEquals('"speech123"', $result['criterion1']['speech_id']);
        $this->assertEquals('"Additional context"', $result['criterion1']['secondary_prompt']);
    }

    public function testParseWithQuotedValues(): void
    {
        $systemPrompt = 'criterion1: {system_prompt: "Task with, comma", callback_url: "http://example.com/path?param=value&other=123"}';
        $result = $this->parser->parse($systemPrompt);

        $this->assertArrayHasKey('criterion1', $result);
        $this->assertEquals('"Task with, comma"', $result['criterion1']['system_prompt']);
        $this->assertEquals('"http://example.com/path?param=value&other=123"', $result['criterion1']['callback_url']);
    }

    public function testParseEmptyPromptThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('system_prompt не может быть пустым');
        
        $this->parser->parse('');
    }

    public function testParseEmptyBlockThrowsException(): void
    {
        $systemPrompt = 'criterion1: {}';
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('system_prompt не содержит валидных блоков');
        
        $this->parser->parse($systemPrompt);
    }

    public function testParseInvalidFormatThrowsException(): void
    {
        $systemPrompt = 'invalid format without proper structure';
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('system_prompt не содержит валидных блоков');
        
        $this->parser->parse($systemPrompt);
    }

    public function testParseDangerousContentThrowsException(): void
    {
        $systemPrompt = 'criterion1: {system_prompt: "${dangerous}", callback_url: "http://example.com"}';
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('system_prompt содержит потенциально опасные конструкции');
        
        $this->parser->parse($systemPrompt);
    }

    public function testParseJavaScriptThrowsException(): void
    {
        $systemPrompt = 'criterion1: {system_prompt: "javascript:alert(1)", callback_url: "http://example.com"}';
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('system_prompt содержит потенциально опасные конструкции');
        
        $this->parser->parse($systemPrompt);
    }

    public function testParseWithWhitespaceHandling(): void
    {
        $systemPrompt = '  criterion1  : {  system_prompt:  "Test"  ,  callback_url:  "http://example.com"  }  ';
        $result = $this->parser->parse($systemPrompt);

        $this->assertArrayHasKey('criterion1', $result);
        $this->assertEquals('"Test"', $result['criterion1']['system_prompt']);
        $this->assertEquals('"http://example.com"', $result['criterion1']['callback_url']);
    }

    public function testParseComplexPrompt(): void
    {
        $systemPrompt = 'quality: {system_prompt: "Оцените качество разговора", callback_url: "http://qolio.com/callback/quality", secondary_prompt: "Учитывайте вежливость и профессионализм"}. politeness: {system_prompt: "Оцените вежливость", callback_url: "http://qolio.com/callback/politeness"}';
        $result = $this->parser->parse($systemPrompt);

        $this->assertCount(2, $result);
        
        $this->assertArrayHasKey('quality', $result);
        $this->assertEquals('"Оцените качество разговора"', $result['quality']['system_prompt']);
        $this->assertEquals('"http://qolio.com/callback/quality"', $result['quality']['callback_url']);
        $this->assertEquals('"Учитывайте вежливость и профессионализм"', $result['quality']['secondary_prompt']);
        
        $this->assertArrayHasKey('politeness', $result);
        $this->assertEquals('"Оцените вежливость"', $result['politeness']['system_prompt']);
        $this->assertEquals('"http://qolio.com/callback/politeness"', $result['politeness']['callback_url']);
    }
}