# Инструкции для AI агента - Thread Module

## 🎯 Общие принципы

Это модуль Thread для обработки коммуникаций и валидации в Symfony-приложении, построенный на принципах Domain-Driven Design. При работе с модулем следуйте этим ключевым правилам:

### ⚠️ КРИТИЧЕСКИ ВАЖНО
1. **НЕ ИЗМЕНЯЙТЕ КОД** без явного запроса на изменения
2. **ВСЕ КОМАНДЫ** выполняются только внутри Docker контейнера
3. **СТРОГАЯ ТИПИЗАЦИЯ** - всегда используйте `declare(strict_types=1)`
4. **DOMAIN-DRIVEN DESIGN** - соблюдайте архитектурные границы

## 🏗️ Архитектурные принципы

### Структура модуля Thread
```
src/Thread/
├── Application/        # Интерфейсы и DTO
│   ├── Controller/     # HTTP контроллеры
│   ├── DTO/           # Объекты передачи данных
│   ├── Messaging/     # Сообщения
│   └── Service/       # Интерфейсы сервисов
├── Domain/            # Бизнес-логика
│   ├── Constant/      # Константы статусов
│   ├── Entity/        # Доменные сущности  
│   ├── Repository/    # Интерфейсы репозиториев
│   └── Service/       # Доменные сервисы
├── Infrastructure/    # Реализации
│   ├── Http/          # HTTP клиенты
│   └── Messaging/     # Обработчики сообщений
├── di.php            # Конфигурация DI
└── routing.php       # Маршруты
```

### Слои приложения
- **Domain** - бизнес-логика, сущности, константы, события
- **Application** - интерфейсы сервисов, DTO, контроллеры
- **Infrastructure** - реализации интерфейсов, внешние зависимости

## 📋 Основные сущности

### Communication (Domain Entity)
Центральная сущность для хранения коммуникаций:
- Хранит разговор и связанные данные
- Отслеживает статус через CommunicationStatus константы
- Содержит validation_job_id для связи с задачами
- Поддерживает JSON данные критериев

### ValidationJob (Domain Entity)
Сущность для задач валидации:
- Управляет жизненным циклом валидации
- Связана с analyze_job_id внешней системы
- Отслеживает время создания и завершения

### Criterion (Domain Entity)
Сущность для критериев оценки:
- Содержит вопросы и правила оценки
- Хранит результаты AI анализа
- Связана с коммуникацией через communication_id

### CommunicationStatus (Constants)
```php
class CommunicationStatus 
{
    public const CREATED = 'created';       // Создана
    public const PROCESSING = 'processing'; // Обрабатывается  
    public const COMPLETED = 'completed';   // Завершена
    public const FAILED = 'failed';         // Ошибка
}
```

## 🔄 Ключевые процессы

### Поток создания коммуникации
1. Получение запроса → `AIEvaluationController`
2. Создание коммуникации → `Communication` entity
3. Создание задачи валидации → `ValidationJob` entity
4. Обработка → `CommunicationService`
5. Сохранение → через EntityManager

### Поток обработки критериев
1. Создание критериев → `Criterion` entity
2. AI анализ → `CriterionService`
3. Обработка ответов от AI → `AiResultValidationService`
4. Изменение статуса → `CriterionStatus`
5. Завершение → обновление Communication

## 🛠️ Рабочие команды

### Основные команды (внутри контейнера)
```bash
# Тестирование функциональности
docker compose exec qolio_ai_validation php bin/console app:send-test-message
docker compose exec qolio_ai_validation php bin/console app:test-webhook

# Тестирование
docker compose exec qolio_ai_validation php bin/phpunit
docker compose exec qolio_ai_validation php bin/phpunit --coverage-text

# Очередь сообщений
docker compose exec qolio_ai_validation php bin/console messenger:stats

# База данных
docker compose exec qolio_ai_validation php bin/console doctrine:migrations:migrate
docker compose exec qolio_ai_validation php bin/console doctrine:migrations:status

# Кеш
docker compose exec qolio_ai_validation php bin/console cache:clear
docker compose exec qolio_ai_validation php bin/console cache:warmup
```

## 📝 Стандарты разработки

### PHP Code Style
```php
<?php
declare(strict_types=1);

namespace App\Thread\Domain\Service;

use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Constant\CommunicationStatus;
use Psr\Log\LoggerInterface;

class CommunicationService
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    public function processCommunication(Communication $communication): bool
    {
        try {
            // Бизнес-логика
            $this->logger->info('Processing communication', ['id' => $communication->getId()]);
            $communication->setStatus(CommunicationStatus::PROCESSING);
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Processing failed', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
}
```

### Dependency Injection (di.php)
```php
<?php
declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;

return static function (ContainerConfigurator $di): void {
    $services = $di->services();
    
    $services->set(CommunicationService::class)
        ->args([
            '$logger' => new Reference('logger'),
            '$entityManager' => new Reference('doctrine.orm.entity_manager')
        ])
        ->tag('app.service');
};
```

### Тестирование
```php
<?php
declare(strict_types=1);

namespace Tests\Thread\Domain\Service;

use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Service\CommunicationService;
use PHPUnit\Framework\TestCase;

class CommunicationServiceTest extends TestCase
{
    /**
     * @dataProvider communicationDataProvider
     */
    public function testProcessCommunication(string $conversation, bool $expected): void
    {
        $communication = new Communication($conversation);
        $service = new CommunicationService();
        
        $this->assertEquals($expected, $service->processCommunication($communication));
    }

    public static function communicationDataProvider(): array
    {
        return [
            'valid_conversation' => ['Valid conversation', true],
            'empty_conversation' => ['', false],
        ];
    }
}
```

## 🔍 Отладка и мониторинг

### Логирование
- Все ошибки логируются с полным контекстом
- Используйте структурированное логирование
- Включайте трассировку стека для исключений

### Очередь сообщений
- Мониторинг через `messenger:stats`
- Обработка ошибок через `MessageFailureListener`
- Перезапуск через `restart-messenger.sh`

### База данных
- Основные таблицы: `communications`, `validation_jobs`, `criteria`
- JSON поля для гибкого хранения данных
- UUID для всех ID полей
- Индексы на часто используемые поля

## 🔐 Безопасность

### Валидация данных
- Строгая проверка входящих данных
- Типизированные методы валидации
- Проверка статусов и переходов состояний
- Валидация AI ответов

### HTTP клиенты  
- Используйте `ExternalApiClient` для внешних API
- Настройка таймаутов и SSL
- Логирование всех HTTP запросов

## 📊 Ключевые метрики

### Валидация коммуникаций
- Проверка структуры данных коммуникации
- Валидация критериев оценки
- Проверка AI ответов
- Управление статусами

### Производительность
- Асинхронная обработка через Messenger
- Индексация часто запрашиваемых полей
- Оптимизированные запросы к БД
- Связи через внешние ключи

## 🚀 Деплой и окружения

### Docker
- Локальная разработка: `validation-local-development/`
- Основной контейнер: `qolio_ai_validation`
- БД контейнер: `qolio_ai_validation_db`

### Переменные окружения
- `.env` - базовые настройки
- `.env.local` - локальные переопределения
- `.env.test` - настройки для тестов

## 📚 Дополнительные ресурсы

- **Документация проекта**: `/docs/project_context.md`
- **Тесты**: `/tests/Thread/` - следуют структуре `/src/Thread/`
- **Миграции**: `/migrations/` - версионирование схемы БД
- **Конфигурация**: `/config/` - настройки Symfony
- **Модульная конфигурация**: `/src/Thread/di.php` и `/src/Thread/routing.php`

---

При работе с модулем Thread всегда помните о принципах DDD, используйте строгую типизацию, выполняйте команды только в контейнере и логируйте все значимые операции с контекстом. Фокусируйтесь только на функциональности модуля Thread - других модулей в проекте для вас не существует.
