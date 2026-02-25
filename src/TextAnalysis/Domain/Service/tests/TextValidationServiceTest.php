<?php

namespace App\TextAnalysis\Domain\Service\Tests;

use App\TextAnalysis\Domain\Service\TextValidationService;
use App\TextAnalysis\Application\DTO\ValidationResponse;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class TextValidationServiceTest extends TestCase
{
    private TextValidationService $service;
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->service = new TextValidationService($this->logger);
    }

    public function testValidateSuccessfulResponse(): void
    {
        $response = [
            'message' => [
                'q_0a9' => ['answer' => '3'],
                'q_1f1' => ['answer' => '4'],
                'q_2c9' => ['answer' => '1'],
                'f_116' => ['answer' => 'Да'],
                'f_241' => ['answer' => 'Alert']
            ],
            'is_error' => false
        ];

        $rules = [
            'summarize_job_validation_rules' => [
                'questions_count' => 3,
                'answer_rules' => [
                    'q_0a9' => ['bind' => 'question', 'type' => 'scale', 'value' => '0,1,2,3,4,5'],
                    'q_1f1' => ['bind' => 'question', 'type' => 'scale', 'value' => '0,1,2,3,4,5'],
                    'q_2c9' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                    'f_116' => ['bind' => 'custom_field', 'type' => 'boolean', 'value' => 'Да,Нет'],
                    'f_241' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'Alert,не Alert']
                ]
            ]
        ];

        $result = $this->service->validate($response, $rules);

        $this->assertInstanceOf(ValidationResponse::class, $result);
        $this->assertTrue($result->isValid());
        $this->assertNull($result->getErrors());
    }

    public function testValidateErrorResponse(): void
    {
        $response = [
            'code' => 400,
            'message' => 'test',
            'is_error' => true
        ];

        $rules = [
            'summarize_job_validation_rules' => [
                'questions_count' => 0,
                'answer_rules' => []
            ]
        ];

        $result = $this->service->validate($response, $rules);

        $this->assertInstanceOf(ValidationResponse::class, $result);
        $this->assertFalse($result->isValid());
        $this->assertEquals(['Invalid response code'], $result->getErrors());
    }

    public function testValidateMissingMessage(): void
    {
        $response = [
            'is_error' => false
        ];

        $rules = [
            'summarize_job_validation_rules' => [
                'questions_count' => 0,
                'answer_rules' => []
            ]
        ];

        $result = $this->service->validate($response, $rules);

        $this->assertInstanceOf(ValidationResponse::class, $result);
        $this->assertFalse($result->isValid());
        $this->assertEquals(['Missing message key'], $result->getErrors());
    }

    public function testValidateMissingAnswers(): void
    {
        $response = [
            'message' => [
                'q_0a9' => ['answer' => '3']
            ],
            'is_error' => false
        ];

        $rules = [
            'summarize_job_validation_rules' => [
                'questions_count' => 3,
                'answer_rules' => [
                    'q_0a9' => ['bind' => 'question', 'type' => 'scale', 'value' => '0,1,2,3,4,5'],
                    'q_1f1' => ['bind' => 'question', 'type' => 'scale', 'value' => '0,1,2,3,4,5'],
                    'q_2c9' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1']
                ]
            ]
        ];
        

        $result = $this->service->validate($response, $rules);

        $this->assertInstanceOf(ValidationResponse::class, $result);
        $this->assertTrue($result->isValid());
        $this->assertNull($result->getErrors());
        
        $message = $result->getMessage();
        $this->assertArrayHasKey('q_1f1', $message);
        $this->assertArrayHasKey('q_2c9', $message);
        $this->assertEquals('na', $message['q_1f1']['answer']);
        $this->assertEquals('na', $message['q_2c9']['answer']);
    }

    public function testValidateInvalidAnswer(): void
    {
        $response = [
            'message' => [
                'q_0a9' => ['answer' => '6'],
                'f_241' => ['answer' => 'Invalid']
            ],
            'is_error' => false
        ];

        $rules = [
            'summarize_job_validation_rules' => [
                'questions_count' => 1,
                'answer_rules' => [
                    'q_0a9' => ['bind' => 'question', 'type' => 'scale', 'value' => '0,1,2,3,4,5'],
                    'f_241' => ['bind' => 'custom_field', 'type' => 'string', 'value' => 'Alert,не Alert']
                ]
            ]
        ];

        $result = $this->service->validate($response, $rules);

        $this->assertInstanceOf(ValidationResponse::class, $result);
        $this->assertFalse($result->isValid());
        $this->assertCount(2, $result->getErrors());
        $this->assertContains('Invalid answer for field q_0a9', $result->getErrors());
        $this->assertContains('Invalid answer for field f_241', $result->getErrors());
    }

    public function testNormalizeUnansweredAnswers(): void
    {
        $response = [
            'message' => [
                'q_0a9' => ['answer' => 'n/a'],
                'q_1f1' => ['answer' => 'nA'],
                'q_2c9' => ['answer' => 'unanswered'],
                'q_3d1' => ['answer' => 'нет ответа'],
                'q_4e1' => ['answer' => 'пусто'],
                'q_5f1' => ['answer' => 'empty'],
                'q_6g1' => ['answer' => 'null'],
                'q_7h1' => ['answer' => 'none'],
                'q_8i1' => ['answer' => 'отсутствует'],
                'q_9j1' => ['answer' => 'missing']
            ],
            'is_error' => false
        ];

        $rules = [
            'summarize_job_validation_rules' => [
                'questions_count' => 10,
                'answer_rules' => [
                    'q_0a9' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                    'q_1f1' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                    'q_2c9' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                    'q_3d1' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                    'q_4e1' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                    'q_5f1' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                    'q_6g1' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                    'q_7h1' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                    'q_8i1' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1'],
                    'q_9j1' => ['bind' => 'question', 'type' => 'option', 'value' => 'na,0,1']
                ]
            ]
        ];

        $result = $this->service->validate($response, $rules);

        $this->assertInstanceOf(ValidationResponse::class, $result);
        $this->assertTrue($result->isValid());
        $this->assertNull($result->getErrors());
        
        $message = $result->getMessage();
        
        // Проверяем, что все неотвеченные ответы нормализованы в 'na'
        foreach ($message as $id => $value) {
            $this->assertEquals('na', $value['answer'], "Ответ для поля $id не нормализован в 'na'");
        }
    }
} 