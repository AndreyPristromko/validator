<?php

declare(strict_types=1);

namespace Tests\Infrastructure\Logging;

use App\Infrastructure\Logging\RequestIdService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class RequestIdServiceTest extends TestCase
{
    private RequestIdService $service;
    private RequestStack $requestStack;

    protected function setUp(): void
    {
        $this->requestStack = new RequestStack();
        $this->service = new RequestIdService($this->requestStack);
    }

    public function testGenerateRequestIdFormat(): void
    {
        $requestId = $this->service->generateRequestId();

        // Проверяем, что ID состоит из 32 hex символов
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $requestId);
        $this->assertEquals(32, strlen($requestId));
    }

    public function testGenerateRequestIdUniqueness(): void
    {
        $requestIds = [];
        
        // Генерируем 100 ID и проверяем уникальность
        for ($i = 0; $i < 100; $i++) {
            $requestId = $this->service->generateRequestId();
            $this->assertNotContains($requestId, $requestIds, 'Generated request_id should be unique');
            $requestIds[] = $requestId;
        }
    }

    /**
     * @dataProvider validRequestIdDataProvider
     */
    public function testSetAndGetRequestId(string $requestId): void
    {
        $this->service->setRequestId($requestId);
        $this->assertEquals($requestId, $this->service->getRequestId());
    }

    public static function validRequestIdDataProvider(): array
    {
        return [
            'example_format' => ['c7c8e63afdb985700023a011bc78dc45'],
            'another_format' => ['1234567890abcdef1234567890abcdef'],
            'all_zeros' => ['00000000000000000000000000000000'],
            'all_f' => ['ffffffffffffffffffffffffffffffff'],
        ];
    }

    public function testGetRequestIdFromHeader(): void
    {
        $expectedRequestId = 'c7c8e63afdb985700023a011bc78dc45';
        
        // Создаем запрос с заголовком X-Request-ID
        $request = new Request();
        $request->headers->set('X-Request-ID', $expectedRequestId);
        $this->requestStack->push($request);
        
        // Создаем новый сервис, который должен инициализироваться из заголовка
        $service = new RequestIdService($this->requestStack);
        
        $this->assertEquals($expectedRequestId, $service->getRequestId());
    }

    public function testGetRequestIdFromAlternativeHeaders(): void
    {
        $expectedRequestId = 'a1b2c3d4e5f6789012345678901234ab';
        
        // Тестируем разные варианты заголовков
        $headerVariants = ['X-REQUEST-ID', 'HTTP_X_REQUEST_ID'];
        
        foreach ($headerVariants as $headerName) {
            $request = new Request();
            $request->headers->set($headerName, $expectedRequestId);
            
            $requestStack = new RequestStack();
            $requestStack->push($request);
            
            $service = new RequestIdService($requestStack);
            
            $this->assertEquals($expectedRequestId, $service->getRequestId(), 
                "Failed for header: {$headerName}");
        }
    }

    public function testGetLoggingContext(): void
    {
        $context = $this->service->getLoggingContext();
        
        $this->assertArrayHasKey('request_id', $context);
        $this->assertArrayHasKey('timestamp', $context);
        
        // Проверяем формат request_id
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $context['request_id']);
        
        // Проверяем формат timestamp (ISO 8601)
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/', $context['timestamp']);
    }

    public function testAutoGenerationWhenNoHeader(): void
    {
        // Создаем запрос без заголовков
        $request = new Request();
        $this->requestStack->push($request);
        
        $service = new RequestIdService($this->requestStack);
        $requestId = $service->getRequestId();
        
        // Должен сгенерироваться новый ID в правильном формате
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $requestId);
    }

    public function testRequestIdPersistence(): void
    {
        $requestId1 = $this->service->getRequestId();
        $requestId2 = $this->service->getRequestId();
        
        // ID должен остаться тем же при повторных вызовах
        $this->assertEquals($requestId1, $requestId2);
    }
}
