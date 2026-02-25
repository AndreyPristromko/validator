# Стандарты написания кода для Thread Module

## Стандарты PHP

**Строгие требования PHP 8.2+:**
- Всегда добавлять `declare(strict_types=1);` во все PHP файлы
- Типизация обязательна для всех параметров и возвращаемых значений
- Использовать nullsafe оператор `?->` для проверки на null
- Использовать enum для константных значений
- Обязательное использование атрибутов PHP 8+ вместо аннотаций

**Соглашения об именовании:**
- **PascalCase** для: классов, интерфейсов, enum'ов, exception'ов
- **camelCase** для: переменных, методов, свойств
- **snake_case** для: имен таблиц базы данных, столбцов
- Пример: `Communication`, `ValidationService`, `getCommunicationStatus()`

## Архитектурные паттерны

### Паттерн Domain-Driven Design
```php
<?php
declare(strict_types=1);

namespace App\Thread\Domain\Service;

use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Constant\CommunicationStatus;

class CommunicationService
{
    public function validateCommunication(Communication $communication): bool
    {
        // Доменная логика валидации
        // Изменение статуса через доменные методы
        return true;
    }
}
```

### Паттерн конфигурации DI (di.php)
Каждый доменный модуль имеет файл `di.php`, импортируемый через `config/services.php`:

```php
// В di.php модуля
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;

return static function (ContainerConfigurator $di): void {
    $services = $di->services();
    
    $services->set(CommunicationService::class)
        ->args([
            '$repository' => new Reference(CommunicationRepository::class),
            '$logger' => new Reference('logger')
        ]);
};
```

### Паттерн Message Handler (Symfony Messenger)
```php
<?php
declare(strict_types=1);

namespace App\Thread\Infrastructure\Messaging;

use App\Thread\Application\Messaging\CommunicationMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class CommunicationMessageHandler
{
    public function __invoke(CommunicationMessage $message): void
    {
        // Обработка сообщения
        // Валидация и сохранение результатов
    }
}
```

## Работа с данными

### Doctrine ORM
```php
<?php
declare(strict_types=1);

namespace App\Thread\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;

#[ORM\Entity]
#[ORM\Table(name: 'communications')]
class Communication
{
    #[ORM\Id]
    #[ORM\Column(type: "uuid", unique: true)]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    private UuidInterface $id;

    #[ORM\Column(type: 'uuid')]
    private UuidInterface $validation_job_id;

    #[ORM\Column(type: 'string', length: 36)]
    private string $status;

    #[ORM\Column(type: 'string', length: 255)]
    private string $analyze_job_id;

    public function __construct()
    {
        $this->status = CommunicationStatus::PENDING_CREATION;
    }
}
```

### Repository Pattern
```php
<?php
declare(strict_types=1);

namespace App\Thread\Infrastructure\Repository;

use App\Thread\Domain\Entity\Communication;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

class CommunicationRepository extends ServiceEntityRepository
{
    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.status = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getResult();
    }
}
```

## Обработка ошибок

### Domain Exceptions
```php
<?php
declare(strict_types=1);

namespace App\Thread\Domain\Exception;

class CommunicationProcessingException extends \RuntimeException
{
    public function __construct(
        string $message,
        private readonly array $context = [],
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function getContext(): array
    {
        return $this->context;
    }
}
```

### Логирование
```php
<?php
declare(strict_types=1);

use Psr\Log\LoggerInterface;

class SomeService
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    public function process(): void
    {
        try {
            // Основная логика
            $this->logger->info('Processing started', ['context' => $data]);
        } catch (\Exception $e) {
            $this->logger->error('Processing failed', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'context' => $data
            ]);
            throw $e;
        }
    }
}
```

## Дополнительные стандарты

### HTTP Client Usage
- Всегда использовать `ExternalHttpClientInterface` для внешних запросов
- Настраивать таймауты и параметры безопасности
- Логировать все HTTP коммуникации

### Value Objects (Константы)
```php
<?php
declare(strict_types=1);

namespace App\Thread\Domain\Constant;

class CommunicationStatus
{
    public const CREATED = 'created';
    public const PROCESSING = 'processing';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';
    
    private function __construct() {}
}
```

### Структура проекта

### Организация по доменам
```
src/
├── Thread/               # Основной домен
│   ├── Application/      # Слой приложения (интерфейсы)
│   ├── Domain/          # Доменный слой (бизнес-логика)
│   ├── Infrastructure/  # Инфраструктурный слой (реализации)
│   ├── di.php          # Конфигурация зависимостей
│   └── routing.php     # Конфигурация маршрутов
└── Infrastructure/      # Общая инфраструктура
```

### Тестирование
- Структура тестов повторяет структуру src/Thread/
- Обязательное использование статических DataProvider'ов
- Избегать тестирования логирования с моками
- Все команды выполнять внутри Docker контейнера
