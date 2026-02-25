# Руководство по написанию тестов для Thread Module

## Структура тестов

Структура тестов повторяет структуру каталога src/Thread:
```
tests/
├── Thread/
│   ├── Application/
│   │   ├── Controller/
│   │   ├── DTO/
│   │   └── Service/
│   ├── Domain/
│   │   ├── Entity/
│   │   ├── Service/
│   │   └── Constant/
│   └── Infrastructure/
│       ├── Messaging/
│       └── Http/
└── Unit/
```

## Обязательные паттерны тестирования

### Статические DataProvider'ы
**Всегда используйте статические DataProvider'ы для тестовых случаев:**

```php
<?php
declare(strict_types=1);

namespace Tests\Thread\Domain\Service;

use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Constant\CommunicationStatus;
use App\Thread\Domain\Service\CommunicationService;
use PHPUnit\Framework\TestCase;

class CommunicationServiceTest extends TestCase
{
    /**
     * @dataProvider validationDataProvider
     */
    public function testValidation(string $conversation, bool $expectedResult): void
    {
        $communication = new Communication($conversation);
        $service = new CommunicationService();
        
        $this->assertEquals($expectedResult, $service->validateCommunication($communication));
    }

    public static function validationDataProvider(): array
    {
        return [
            'valid_conversation' => [
                'Valid conversation text', 
                true
            ],
            'empty_conversation' => [
                '', 
                false
            ],
            'short_conversation' => [
                'Hi', 
                false
            ],
        ];
    }
}
```

### Тестирование Entity
```php
<?php
declare(strict_types=1);

namespace Tests\Thread\Domain\Entity;

use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Constant\CommunicationStatus;
use PHPUnit\Framework\TestCase;

class CommunicationTest extends TestCase
{
    /**
     * @dataProvider entityDataProvider
     */
    public function testEntityCreation(string $conversation, string $expectedStatus): void
    {
        $entity = new Communication($conversation);
        
        $this->assertNotEmpty($entity->getId());
        $this->assertEquals($conversation, $entity->getConversation());
        $this->assertEquals($expectedStatus, $entity->getStatus());
    }

    public static function entityDataProvider(): array
    {
        return [
            'basic_conversation' => [
                'Test conversation',
                CommunicationStatus::CREATED
            ],
            'empty_conversation' => [
                '',
                CommunicationStatus::CREATED
            ],
        ];
    }
}
```

### Тестирование Message Handler'ов
```php
<?php
declare(strict_types=1);

namespace Tests\Thread\Infrastructure\Messaging;

use App\Thread\Application\Messaging\CommunicationMessage;
use App\Thread\Infrastructure\Messaging\CommunicationMessageHandler;
use App\Thread\Domain\Service\CommunicationService;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class CommunicationMessageHandlerTest extends TestCase
{
    private CommunicationMessageHandler $handler;
    private MockObject $entityManager;
    private MockObject $communicationService;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->communicationService = $this->createMock(CommunicationService::class);
        
        $this->handler = new CommunicationMessageHandler(
            $this->entityManager,
            $this->communicationService
        );
    }

    /**
     * @dataProvider messageDataProvider
     */
    public function testMessageHandling(array $messageData, bool $shouldPersist): void
    {
        $message = new CommunicationMessage($messageData);
        
        if ($shouldPersist) {
            $this->entityManager->expects($this->once())
                ->method('persist');
            $this->entityManager->expects($this->once())
                ->method('flush');
        }

        $this->handler->__invoke($message);
    }

    public static function messageDataProvider(): array
    {
        return [
            'valid_message' => [
                ['conversation' => 'valid conversation'],
                true
            ],
            'invalid_message' => [
                ['conversation' => ''],
                false
            ],
        ];
    }
}
```

### Организация импортов
**Переместите все операторы `use` в начало файла:**

```php
<?php
declare(strict_types=1);

namespace Tests\Thread\Domain\Service;

use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Constant\CommunicationStatus;
use App\Thread\Domain\Service\CommunicationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;
// ... все остальные импорты

class SomeServiceTest extends TestCase
{
    // Реализация теста
}
```

## Тестирование Repository

### Репозиторий с базой данных
```php
<?php
declare(strict_types=1);

namespace Tests\Thread\Infrastructure\Repository;

use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Constant\CommunicationStatus;
use App\Thread\Infrastructure\Repository\CommunicationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class CommunicationRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private CommunicationRepository $repository;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $this->entityManager = $kernel->getContainer()
            ->get('doctrine')
            ->getManager();
        
        $this->repository = $this->entityManager
            ->getRepository(Communication::class);
    }

    public function testFindByStatus(): void
    {
        // Подготовка тестовых данных
        $communication = new Communication('Test conversation');
        $communication->setStatus(CommunicationStatus::COMPLETED);
        
        $this->entityManager->persist($communication);
        $this->entityManager->flush();

        // Тестирование
        $results = $this->repository->findByStatus(CommunicationStatus::COMPLETED);
        
        $this->assertCount(1, $results);
        $this->assertEquals(CommunicationStatus::COMPLETED, $results[0]->getStatus());
    }
}
```

## Анти-паттерны тестирования

**Не пишите тесты для функций логирования с loggerMock:**
```php
// ❌ Избегайте этого
public function testLogging(): void
{
    $this->loggerMock->expects($this->once())
        ->method('info');
    // ...
}
```

**Не тестируйте приватные методы напрямую:**
```php
// ❌ Избегайте этого
public function testPrivateMethod(): void
{
    $reflection = new \ReflectionClass($this->service);
    $method = $reflection->getMethod('privateMethod');
    $method->setAccessible(true);
    // ...
}
```

**Не делайте тесты зависимыми от порядка выполнения:**
```php
// ❌ Избегайте этого - каждый тест должен быть независимым
public function testFirst(): void { /* ... */ }
public function testSecond(): void { /* зависит от testFirst */ }
```

## Команды тестирования

```bash
# Запустить все тесты (внутри Docker контейнера)
docker compose exec qolio_ai_validation php bin/phpunit

# Запустить конкретный тестовый файл
docker compose exec qolio_ai_validation php bin/phpunit tests/Thread/Domain/Entity/CommunicationTest.php

# Запустить тесты с покрытием
docker compose exec qolio_ai_validation php bin/phpunit --coverage-text

# Запустить тесты определенной группы
docker compose exec qolio_ai_validation php bin/phpunit --group=unit

# Запустить интеграционные тесты
docker compose exec qolio_ai_validation php bin/phpunit tests/Thread/Infrastructure/
```

## Тестирование команд

```bash
# Тестирование консольных команд
docker compose exec qolio_ai_validation php bin/console app:send-test-message
docker compose exec qolio_ai_validation php bin/console app:test-webhook

# Проверка статуса очереди
docker compose exec qolio_ai_validation php bin/console messenger:stats
```

## Конфигурация

Тесты используют `phpunit.xml.dist` с:
- Bootstrap: `tests/bootstrap.php`
- Окружение: `APP_ENV=test`
- Автозагрузка тестов из папки `tests/`
- Кеширование результатов

### Группы тестов
```xml
<!-- В phpunit.xml.dist -->
<testsuites>
    <testsuite name="unit">
        <directory>tests/Unit</directory>
        <directory>tests/Thread/Domain</directory>
    </testsuite>
    <testsuite name="integration">
        <directory>tests/Integration</directory>
        <directory>tests/Thread/Infrastructure</directory>
    </testsuite>
</testsuites>
```

## Моки и фикстуры

### Создание моков для сервисов
```php
private function createCommunicationServiceMock(): MockObject
{
    $mock = $this->createMock(CommunicationService::class);
    $mock->method('validateCommunication')
        ->willReturn(true);
    return $mock;
}
```

### Фикстуры для Entity
```php
private function createCommunication(string $conversation = 'Test conversation'): Communication
{
    return new Communication($conversation);
}
```
