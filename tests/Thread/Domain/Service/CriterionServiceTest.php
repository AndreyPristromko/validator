<?php

declare(strict_types=1);

namespace App\Tests\Thread\Domain\Service;

use App\Thread\Application\DTO\JobInitialize\CriterionData;
use App\Thread\Domain\Constant\CriterionStatus;
use App\Thread\Domain\Entity\Criterion;
use App\Thread\Domain\Service\CriterionService;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

class CriterionServiceTest extends TestCase
{
    private CriterionService $service;
    private string $defaultCallbackUrl = 'http://localhost:8000/api/thread/callback';

    protected function setUp(): void
    {
        $this->service = new CriterionService($this->defaultCallbackUrl);
    }

    public function testCreateFromDataWithCallbackUrl(): void
    {
        $data = new CriterionData();
        $data->system_prompt = 'Test prompt';
        $data->conversation = 'Test conversation';
        $data->speech_id = 'speech-123';
        $data->call_back_url = 'http://custom-callback.com';
        $data->prompt_id = 'q_1c1';

        $communicationId = Uuid::uuid4();
        
        $criterion = $this->service->createFromData($data, $communicationId);

        $this->assertEquals($communicationId, $criterion->getCommunicationId());
        $this->assertEquals($data->system_prompt, $criterion->getSystemPrompt());
        $this->assertEquals($data->conversation, $criterion->getConversation());
        $this->assertEquals($data->speech_id, $criterion->getSpeechId());
        $this->assertEquals($data->call_back_url, $criterion->getCallBackUrl());
        $this->assertEquals($data->prompt_id, $criterion->getPromptId());
        $this->assertEquals(CriterionStatus::PENDING_AI_SUBMISSION->value, $criterion->getStatus());
    }

    public function testCreateFromDataWithDefaultCallbackUrl(): void
    {
        $data = new CriterionData();
        $data->system_prompt = 'Test prompt';
        $data->conversation = 'Test conversation';
        $data->speech_id = 'speech-123';
        $data->call_back_url = ''; // Empty callback URL
        $data->prompt_id = 'q_2a2';

        $communicationId = Uuid::uuid4();
        
        $criterion = $this->service->createFromData($data, $communicationId);

        $this->assertEquals($this->defaultCallbackUrl, $criterion->getCallBackUrl());
        $this->assertEquals($data->prompt_id, $criterion->getPromptId());
    }

    public function testCreateFromDataWithOptionalFields(): void
    {
        $data = new CriterionData();
        $data->system_prompt = 'Test prompt';
        $data->conversation = 'Test conversation';
        $data->speech_id = 'speech-123';
        $data->call_back_url = 'http://test.com';
        $data->qolio_interaction_url = 'http://qolio.com';
        $data->prompt_id = 'q_3b3';

        $communicationId = Uuid::uuid4();
        
        $criterion = $this->service->createFromData($data, $communicationId);

        $this->assertEquals($data->qolio_interaction_url, $criterion->getQolioInteractionUrl());
        $this->assertEquals($data->prompt_id, $criterion->getPromptId());
    }
}
