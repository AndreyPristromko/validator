# QolioAIValidation Project Context

## ⚠️ ВАЖНОЕ ПРЕДУПРЕЖДЕНИЕ
**Без явного указания на изменение кода, НЕ ВНОСИТЬ ИЗМЕНЕНИЯ в существующий код проекта.**
Все изменения должны быть согласованы и явно запрошены.

## 1. Project Overview
This is a Symfony-based validation service for Qolio AI responses. The service processes, validates, and stores analysis results from Qolio AI, ensuring data quality and consistency. The project follows Domain-Driven Design principles and implements clean architecture.

## 2. Core Components

### 2.1 Project Structure
```
.
├── bin/                            # Symfony binary directory
├── config/                         # Symfony configuration
│   ├── packages/                  # Package configurations
│   ├── routes/                    # Route definitions
│   └── services.yaml             # Base Symfony configuration
├── docker/                        # Docker configuration
├── docs/                          # Project documentation
├── migrations/                    # Database migrations
├── public/                        # Public web directory
├── src/                           # Application source code
│   ├── Command/                  # Console commands
│   ├── Entity/                   # Base entities
│   ├── Infrastructure/           # Infrastructure implementations
│   ├── MyBusinessFeature/        # Business feature module
│   ├── Repository/               # Base repositories
│   └── TextAnalysis/             # Main feature module
│       ├── Application/         # Application layer
│       │   ├── Http/           # HTTP interfaces
│       │   └── Messaging/      # Message handling
│       ├── Domain/             # Domain layer
│       │   ├── Entity/        # Domain entities
│       │   │   └── TextAnalysisResult.php
│       │   ├── Enum/          # Domain enums
│       │   │   └── AnalysisStatus.php
│       │   ├── Event/         # Domain events
│       │   │   └── AnalysisValidatedEvent.php
│       │   ├── Exception/     # Domain exceptions
│       │   │   └── ValidationResultSendException.php
│       │   ├── Repository/    # Domain repositories
│       │   ├── Service/       # Domain services
│       │   │   ├── AnalysisValidator.php
│       │   │   ├── TextValidationService.php
│       │   │   ├── ValidationResult.php
│       │   │   └── ValidationResultSender.php
│       │   └── ValueObject/   # Domain value objects
│       ├── Infrastructure/    # Infrastructure implementations
│       │   ├── Http/         # HTTP implementations
│       │   └── Messaging/    # Message handling implementations
│       └── di.php            # Service configuration
├── tests/                       # Test suite
│   ├── Unit/                  # Unit tests
│   └── Integration/           # Integration tests
├── translations/               # Translation files
├── var/                       # Runtime files
├── vendor/                    # Composer dependencies
├── .env                       # Environment configuration
├── .env.local                 # Local environment overrides
├── .env.test                  # Test environment configuration
├── composer.json              # Composer configuration
├── composer.lock              # Composer lock file
├── phpunit.xml.dist          # PHPUnit configuration
├── phpunit.dist.xml          # Alternative PHPUnit configuration
├── README.md                  # Project documentation
└── symfony.lock              # Symfony lock file
```

### 2.2 New Components Description

#### 2.2.1 Command Module
- Расположение: `src/Command/`
- Назначение: Консольные команды для различных задач
- Основные компоненты:
  - `TestEncodingCommand.php`: Команда для тестирования кодировок

#### 2.2.2 MyBusinessFeature Module
- Расположение: `src/MyBusinessFeature/`
- Назначение: Отдельный бизнес-модуль с собственной архитектурой
- Структура:
  - `Application/`: Слой приложения
  - `Controller/`: Контроллеры
  - `Domain/`: Доменный слой
  - `Infrastructure/`: Инфраструктурный слой
  - `di.php`: Конфигурация зависимостей
  - `routing.php`: Конфигурация маршрутизации

#### 2.2.3 TextAnalysis Module
- Расположение: `src/TextAnalysis/`
- Назначение: Основной модуль анализа и валидации текста
- Структура:
  - `Application/`: Слой приложения
    - `Service/`: Интерфейсы сервисов
      - `RetryServiceInterface.php`: Интерфейс для повторной валидации
  - `Domain/`: Доменный слой
    - `Service/`: Сервисы домена
      - `RetryService.php`: Сервис повторной валидации
      - `TextValidationService.php`: Сервис валидации текста
      - `ValidationResultSender.php`: Сервис отправки результатов
      - `ThreadService.php`: Сервис работы с тредами
  - `Infrastructure/`: Инфраструктурный слой

#### 2.2.4 Thread Module
- Расположение: `src/Thread/`
- Назначение: Модуль обработки коммуникаций и валидации критериев с использованием AI
- Структура:
  - `Application/`: Слой приложения
    - `Controller/`: HTTP контроллеры
      - `AIEvaluationController.php`: Контроллер для AI оценки
    - `DTO/`: Объекты передачи данных
      - `AIAnalysis/`: DTO для AI анализа
        - `AnalysisData.php`: DTO для данных анализа
      - `JobInitialize/`: DTO для инициализации задач
        - `JobInitializeRequest.php`: DTO для запроса инициализации задач
        - `ValidationJobRequest.php`: DTO для валидации запроса
        - `CommunicationData.php`: DTO для данных коммуникации
        - `CriterionData.php`: DTO для данных критерия (упрощенный, без устаревших полей)
    - `Messaging/`: Сообщения и обработчики
      - `ProcessCommunicationMessage.php`: Сообщение для обработки коммуникации
      - `ProcessPriorityCommunicationMessage.php`: Приоритетное сообщение для обработки
      - `ProcessCommunicationMessageInterface.php`: Интерфейс сообщений
    - `Service/`: Сервисы приложения
      - `AI/`: AI-сервисы
        - `AICallbackService.php`: Сервис обработки коллбэков от AI
        - `AIResultValidationService.php`: Сервис валидации результатов AI
        - `AISubmissionService.php`: Сервис отправки данных в AI
      - `Messaging/`: Сервисы сообщений
        - `ProcessCommunicationMessageService.php`: Сервис отправки сообщений
      - `Validation/`: Сервисы валидации
        - `DtoValidatorService.php`: Сервис валидации DTO
      - `JobInitializationService.php`: Сервис инициализации задач
      - `QolioBackendNotifierService.php`: Сервис уведомлений в Qolio Backend
  - `Domain/`: Доменный слой
    - `Constant/`: Константы (переведены на современные PHP enums)
      - `CommunicationStatus.php`: Enum статусов коммуникаций со статическими методами
      - `CommunicationTransition.php`: Enum переходов состояний коммуникаций
      - `CriterionStatus.php`: Enum статусов критериев со статическими методами
      - `CriterionTransition.php`: Enum переходов состояний критериев
    - `Entity/`: Доменные сущности (упрощенные)
      - `Communication.php`: Основная сущность коммуникации (id, validation_job_id, status, analyze_job_id, assistant_id)
      - `ValidationJob.php`: Сущность задачи валидации (id, status)
      - `Criterion.php`: Сущность критерия оценки (очищена от устаревших полей: context, call_creation_date, transcription_service)
    - `Repository/`: Интерфейсы репозиториев
      - `CommunicationRepository.php`: Репозиторий коммуникаций
      - `ValidationJobRepository.php`: Репозиторий задач валидации
      - `CriterionRepository.php`: Репозиторий критериев
    - `Service/`: Доменные сервисы
      - `CommunicationService.php`: Сервис управления коммуникациями
      - `ValidationJobService.php`: Сервис управления задачами валидации
      - `CriterionService.php`: Сервис управления критериями (с поддержкой DEFAULT_CALLBACK_URL)
  - `Infrastructure/`: Инфраструктурный слой
    - `Http/`: HTTP клиенты
      - `ExternalHttpClientInterface.php`: Интерфейс внешнего HTTP клиента
      - `SymfonyExternalHttpClient.php`: Реализация HTTP клиента
    - `Messaging/`: Обработчики сообщений
      - `Handler/`: Обработчики
        - `ProcessCommunicationHandler.php`: Обработчик сообщений коммуникаций
      - `EventListener/`: Слушатели событий
        - `AISubmissionEventListener.php`: Слушатель событий отправки в AI
        - `NotifyQolioEventListener.php`: Слушатель событий уведомлений
  - `di.php`: Конфигурация зависимостей (полная регистрация всех сервисов модуля)
  - `routing.php`: Конфигурация маршрутизации
- Основные функции:
  - Обработка коммуникаций с AI
  - Валидация критериев оценки
  - Управление жизненным циклом задач валидации
  - Интеграция с внешними AI сервисами
  - Поддержка fallback URL для callback
- Архитектурные изменения:
  - **Удаленные поля из Criterion entity**: `context`, `call_creation_date`, `transcription_service`
  - **Конвертация в PHP enums**: Все константы переведены на современные PHP enums с методами для получения групп статусов
  - **DEFAULT_CALLBACK_URL**: Автоматическое использование URL из переменных окружения, если не передан явно
  - **Упрощенные DTO**: CriterionData очищен от устаревших полей
  - **Полная DI конфигурация**: Автоматическая регистрация всех сервисов, контроллеров, обработчиков
- Взаимодействие:
  - Использует Doctrine ORM для работы с БД
  - Интегрируется с Symfony Messenger для асинхронной обработки
  - Использует Symfony Workflow для управления состояниями
  - Логирует все операции через LoggerInterface с русскими комментариями
- Особенности:
  - Следует принципам DDD с четким разделением слоев
  - Использует UUID для всех идентификаторов
  - Поддерживает JSON поля для гибкого хранения данных
  - Управляет состояниями через enum с правильным использованием `->value`
  - Все комментарии переведены на русский язык
- Тестирование:
  - Unit тесты для доменных сервисов
  - Тесты enum констант и их статических методов
  - Покрытие логики fallback для callback URL
  - Тесты создания и валидации сущностей

#### 2.2.5 RetryService Component
- Расположение: `src/TextAnalysis/Domain/Service/RetryService.php`
- Интерфейс: `src/TextAnalysis/Application/Service/RetryServiceInterface.php`
- Назначение: Обработка повторной валидации невалидных ответов
- Основные функции:
  - Получение оригинального треда
  - Формирование payload для повторной валидации
  - Отправка запроса на повторный анализ
  - Сохранение результатов повторной валидации
- Взаимодействие:
  - Использует ThreadService для работы с тредами
  - Работает с EntityManager для сохранения результатов
  - Логирует все этапы процесса через LoggerInterface
- Особенности:
  - Обработка ошибок с сохранением состояния
  - Детальное логирование каждого этапа
  - Сохранение промежуточных результатов
  - Независимость от основного процесса валидации

#### 2.2.6 Base Components
- `src/Entity/`: Базовые сущности проекта
- `src/Repository/`: Базовые репозитории
- `src/Infrastructure/`: Общая инфраструктура

### 2.3 Service Configuration
The project follows a strict Domain-Driven Design approach for service configuration:

1. **Domain-Specific Configuration**:
   - Each domain module (e.g., TextAnalysis) has its own `di.php` file
   - All services related to a domain are configured in its `di.php`
   - Services are organized by their domain context

2. **Configuration Rules**:
   - DO NOT use `config/services.yaml` for custom services
   - `services.yaml` is used only for base Symfony configuration
   - New services must be added to the appropriate domain's `di.php`
   - Service dependencies are resolved using `Reference` objects
   - Environment variables are accessed using `%env(VAR_NAME)%`

3. **Example Configuration**:
```php
// In domain's di.php
$services->set(SomeService::class)
    ->args([
        '$dependency' => new Reference(OtherService::class),
        '$config' => '%env(SOME_CONFIG)%'
    ])
    ->tag('some.tag');
```

4. **Service Organization**:
   - Application layer interfaces are aliased to Infrastructure implementations
   - Services are grouped by their domain responsibility
   - Default autowiring and autoconfiguration are enabled
   - Tags are used for framework integration (e.g., messenger, console)

5. **di.php Maintenance Rules**:
   - When moving a class between layers (e.g., Application to Infrastructure):
     * Update namespace imports in `di.php`
     * Update service references if needed
     * Verify service aliases are still correct
   - When creating a new class:
     * Add it to appropriate `di.php` if it's a service
     * Configure dependencies and tags
     * Ensure proper layer placement (Application/Infrastructure)
   - When deleting a class:
     * Remove its configuration from `di.php`
     * Update any services that depended on it
     * Remove unused imports
   - Always verify:
     * All services have proper type hints
     * Dependencies are correctly referenced
     * Environment variables are properly configured
     * Tags are correctly applied
     * Service visibility (public/private) is appropriate

6. **HTTP Client Configuration**:
   - For all external HTTP requests, use `ExternalHttpClientInterface`
   - Implementation is provided by `SymfonyExternalHttpClient`
   - Default configuration in `di.php`:
     ```php
     $services->set(SymfonyExternalHttpClient::class)
         ->args([
             '$httpClient' => new Reference('http_client'),
             '$baseUrl' => '%env(EXTERNAL_API_BASE_URL)%',
             '$defaultHeaders' => [
                 'Content-Type' => 'application/json',
                 'Accept' => 'application/json'
             ],
             '$defaultOptions' => [
                 'timeout' => 30,
                 'verify_peer' => true,
                 'verify_host' => true
             ]
         ]);
     ```
   - Usage example:
     ```php
     $response = $httpClient->post('/endpoint', [
         'json' => ['data' => 'value']
     ]);
     ```
   - Environment variables required:
     - `EXTERNAL_API_BASE_URL`: Base URL for external API calls

### 2.4 Message Processing
- **AnalysisMessage**: DTO for incoming analysis data
- **TextAnalysisMessage**: Detailed DTO with validation metadata
- **ValidationResponse**: DTO for validation results

### 2.5 Message Handlers
- **TextAnalysisMessageHandler**: Main handler for processing analysis messages
- **AnalysisResultHandler**: Handles the final processing of validated results
- **MessageFailureListener**: Global error handler for message processing failures

### 2.5 Entity
- **TextAnalysisResult**: Main entity for storing analysis results
  - Stores raw data, validated data, and validation process
  - Tracks validation status
  - Contains Qolio-specific IDs
  - Includes timestamps and metadata

### 2.5 Domain Layer

#### 2.5.1 Domain Entities
- **TextAnalysisResult**: Основная сущность для хранения результатов анализа
  - Хранит сырые данные и валидированные данные
  - Отслеживает статус валидации
  - Содержит Qolio-специфичные ID
  - Включает временные метки и метаданные
  - Хранит оригинальный код ответа (original_code) из входящего сообщения
  - Содержит оригинальные невалидные ответы (original_invalid_answers)
  - Хранит данные оригинального треда (origin_thread)
  - Содержит данные для повторной попытки (thread_retry_payload)
  - Хранит ответ после повторной попытки (thread_retry_answer)
  - Содержит данные после повторной попытки (after_retry_data)

#### 2.5.2 Domain Value Objects
- **ValidationMessage**: Value Object для сообщений валидации
  - Содержит константы для всех повторяющихся строковых значений
  - Предотвращает дублирование строк в коде
  - Обеспечивает единую точку изменения текстов
  - Примеры констант:
    - `QOLIO_AI_INVALID_ANSWER`: Сообщение о невалидном ответе
    - `DEFAULT_ANSWER`: Значение по умолчанию
    - `AUTO_FILLED_ACTION`: Действие автозаполнения
    - `FIELD_TYPE_QUESTION`: Тип поля
    - `STATUS_AUTO_FILLED`: Статус автозаполнения
    - `INVALID_ANSWER_RULE`: Правило невалидного ответа

#### 2.5.3 Domain Services
- **TextValidationService**: Основной сервис валидации текстового анализа
  - Проверяет структуру и формат ответов
  - Валидирует поля согласно правилам
  - Генерирует сводку валидации
- **AnalysisValidator**: Сервис валидации анализа
  - Проверяет базовые требования к анализу
  - Валидирует метаданные
- **ValidationResult**: Представление результатов валидации
  - Содержит статус валидации
  - Включает детали ошибок
- **ValidationResultSender**: Сервис отправки результатов
  - Отправляет результаты на внешний webhook
  - Обрабатывает ответы
  - Логирует процесс отправки

#### 2.5.4 Domain Events
- **AnalysisValidatedEvent**: Событие успешной валидации анализа
  - Содержит ID результата анализа
  - Включает статус валидации
  - Содержит метаданные валидации

#### 2.5.5 Domain Exceptions
- **ValidationResultSendException**: Исключение при отправке результатов
  - Содержит детали ошибки отправки
  - Включает контекст отправки
  - Предоставляет трассировку стека

#### 2.5.6 Domain Enums
- **AnalysisStatus**: Статусы анализа
  - CREATED: Создан
  - VALIDATING: В процессе валидации
  - VALID: Валидный
  - INVALID: Невалидный
  - SENT: Отправлен

## 3. Validation Process

### 3.1 Validation Steps
1. Communication Request Success Check
2. Resource Limit Validation
3. Response Structure Validation
4. Answer Format Validation

### 3.2 Validation Rules
- Scale validation
- String validation
- Integer validation
- Text choice validation
- Custom fields validation

### 3.3 Error Types
```php
const ERROR_TYPE_RESPONSE = 'response_error';
const ERROR_TYPE_ANALYZE_LIMIT = 'analyze_limit_error';
const ERROR_TYPE_STRUCTURE = 'structure_error';
const ERROR_TYPE_ANSWER_FORMAT = 'answer_format_error';
const ERROR_TYPE_DB = 'database_error';
const ERROR_TYPE_CUSTOM_FIELDS = 'custom_fields_error';
const ERROR_TYPE_SCORING = 'scoring_error';
```

## 4. Database Structure

### 4.1 TextAnalysisResult Table
```sql
CREATE TABLE text_analysis_results (
    id VARCHAR(36) NOT NULL,
    raw_data JSONB NOT NULL,
    validated_data JSONB DEFAULT NULL,
    validation_process JSONB DEFAULT NULL,
    status VARCHAR(20) NOT NULL,
    output_curl JSONB DEFAULT NULL,
    qolio_organization_id VARCHAR(255) NOT NULL,
    qolio_communication_id VARCHAR(255) NOT NULL,
    qolio_job_id VARCHAR(255) NOT NULL,
    message_id VARCHAR(255) DEFAULT NULL,
    qolio_after_validation_url VARCHAR(255) DEFAULT NULL,
    qolio_threads_meta_key VARCHAR(255) DEFAULT NULL,
    original_code INTEGER DEFAULT NULL,
    original_invalid_answers JSONB DEFAULT NULL,
    origin_thread JSONB DEFAULT NULL,
    thread_retry_payload JSONB DEFAULT NULL,
    thread_retry_answer JSONB DEFAULT NULL,
    after_retry_data JSONB DEFAULT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
    PRIMARY KEY(id)
)
```

### 4.2 Analysis Statuses
```php
enum AnalysisStatus: string
{
    case CREATED = 'created';
    case VALIDATING = 'validating';
    case VALID = 'valid';
    case INVALID = 'invalid';
    case SENT = 'sent';
}
```

### 4.3 Thread Module Database Structure

#### 4.3.1 Communications Table
```sql
CREATE TABLE communications (
    id UUID NOT NULL,
    validation_job_id UUID NOT NULL,
    status VARCHAR(36) NOT NULL,
    conversation VARCHAR(255) NOT NULL,
    speech_id VARCHAR(255) NOT NULL,
    call_back_url VARCHAR(255) NOT NULL,
    context TEXT DEFAULT NULL,
    system_prompt TEXT DEFAULT NULL,
    call_creation_date INTEGER DEFAULT NULL,
    qolio_interaction_url VARCHAR(255) DEFAULT NULL,
    transcription_service VARCHAR(50) DEFAULT NULL,
    criteria_data JSON DEFAULT NULL,
    PRIMARY KEY(id),
    FOREIGN KEY (validation_job_id) REFERENCES validation_jobs(id)
)
```

#### 4.3.2 Validation Jobs Table
```sql
CREATE TABLE validation_jobs (
    id UUID NOT NULL,
    status VARCHAR(36) NOT NULL,
    analyze_job_id VARCHAR(255) NOT NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NOT NULL,
    completed_at TIMESTAMP WITHOUT TIME ZONE DEFAULT NULL,
    PRIMARY KEY(id)
)
```

#### 4.3.3 Criteria Table (обновлено)
```sql
CREATE TABLE criteria (
    id UUID NOT NULL,
    communication_id UUID NOT NULL,
    status VARCHAR(36) NOT NULL,
    error_details JSON DEFAULT NULL,
    system_prompt TEXT NOT NULL,
    conversation VARCHAR(255) NOT NULL,
    speech_id VARCHAR(255) NOT NULL,
    call_back_url VARCHAR(255) NOT NULL,
    qolio_interaction_url VARCHAR(255) DEFAULT NULL,
    source_metadata JSON DEFAULT NULL,
    PRIMARY KEY(id),
    FOREIGN KEY (communication_id) REFERENCES communications(id)
)
```

**Примечание**: Из таблицы удалены устаревшие поля:
- `question` - больше не используется
- `rules` - больше не используется  
- `context` - больше не используется
- `call_creation_date` - больше не используется
- `transcription_service` - больше не используется
- `result` - больше не используется
- `ai_response` - больше не используется

#### 4.3.4 Thread Module Status Constants (обновлено до PHP enums)
```php
// CommunicationStatus - теперь enum
enum CommunicationStatus: string
{
    case PENDING_CREATION = 'pending';
    case INITIALIZING_CRITERIA = 'initializing_criteria';
    case AWAITING_AI_COMPLETION = 'awaiting_ai_completion';
    case VALIDATING_RESULTS = 'validating_results';
    case AGGREGATING_RESULTS = 'aggregating_results';
    case NOTIFYING_QOLIO = 'notifying_qolio';
    case COMPLETED = 'completed';
    case FAILED = 'failed';

    public static function communicationProcessingFinalStatuses(): array
    {
        return [self::COMPLETED, self::FAILED];
    }
}

// CriterionStatus - теперь enum
enum CriterionStatus: string
{
    case PENDING_AI_SUBMISSION = 'pending_ai_submission';
    case SUBMISSION_TO_AI_IN_PROGRESS = 'submission_to_ai_in_progress';
    case AWAITING_AI_CALLBACK = 'awaiting_ai_callback';
    case AI_VALIDATED = 'ai_validated';
    case AI_FAILED = 'ai_failed';
    case SUBMISSION_INITIATION_FAILED = 'submission_initiation_failed';
    case VALIDATION_SUCCEEDED = 'validation_succeeded';
    case VALIDATION_FAILED_FORMAT = 'validation_failed_format';
    case VALIDATION_FAILED_LOGIC = 'validation_failed_logic';
    case AI_PROCESSING_HALTED = 'ai_processing_halted';

    public static function analysisFinalStatuses(): array
    {
        return [self::AI_VALIDATED, self::AI_FAILED, self::SUBMISSION_INITIATION_FAILED];
    }

    public static function validationFinalStatuses(): array
    {
        return [self::VALIDATION_SUCCEEDED, self::VALIDATION_FAILED_FORMAT, 
                self::VALIDATION_FAILED_LOGIC, self::AI_PROCESSING_HALTED];
    }

    public static function validationErrorStatuses(): array
    {
        return [self::AI_FAILED, self::SUBMISSION_INITIATION_FAILED, 
                self::VALIDATION_FAILED_FORMAT, self::VALIDATION_FAILED_LOGIC, self::AI_PROCESSING_HALTED];
    }
}

// CommunicationTransition - теперь enum
enum CommunicationTransition: string
{
    case PROCESS_INITIAL_COMMUNICATION = 'process_initial_communication';
    case FINISH_CRITERIA_INITIALIZATION = 'finish_criteria_initialization';
    case ALL_CRITERIA_FINALIZED = 'all_criteria_finalized';
    case ALL_CRITERIA_VALIDATED = 'all_criteria_validated';
    case PREPARE_FOR_QOLIO_NOTIFICATION = 'prepare_for_qolio_notification';
    case QOLIO_NOTIFICATION_SUCCEEDED = 'qolio_notification_succeeded';
    case QOLIO_NOTIFICATION_FAILED = 'qolio_notification_failed';
    case COMMUNICATION_PROCESSING_ERROR = 'communication_processing_error';
}

// CriterionTransition - теперь enum
enum CriterionTransition: string
{
    case START_AI_SUBMISSION_PROCESS = 'start_ai_submission_process';
    case AI_SUBMISSION_INITIATED_SUCCESSFULLY = 'ai_submission_initiated_successfully';
    case AI_SUBMISSION_INITIATION_ERROR = 'ai_submission_initiation_error';
    case REPORT_AI_SUCCESS = 'report_ai_success';
    case REPORT_AI_FAILURE = 'report_ai_failure';
    case CRITERION_PROCESSING_ERROR = 'criterion_processing_error';
    case VALIDATION_AI_RESPONSE_SUCCESS = 'validation_ai_response_success';
    case VALIDATION_AI_RESPONSE_FORMAT_ERROR = 'validation_ai_response_format_error';
    case VALIDATION_AI_RESPONSE_LOGIC_ERROR = 'validation_ai_response_logic_error';
    case VALIDATION_AI_FAILURE_FATAL_ERROR = 'validation_ai_failure_fatal_error';
}
```

#### 4.3.5 Thread Module Environment Variables
```bash
# Основные переменные
AI_SERVICE_BASE_URL=http://ai-service.local
DEFAULT_CALLBACK_URL=http://localhost:8000/api/thread/callback

# Дополнительные настройки
DATABASE_URL=postgresql://username:password@localhost:5432/database_name
```

## 5. Message Structure

### 5.1 Input Message Format
```php
{
    'model': string,
    'tokens': int,
    'code': int,
    'message': array,
    'id': string,
    'prompt_tokens': int,
    'completion_tokens': int,
    'speech_id': string,
    'call_creation_date': ?string,
    'source_metadata': array
}
```

### 5.2 Validation Process Format
```json
{
    "validation_steps": {
        "field_id": {
            "field_type": "question|custom_field",
            "status": "valid|invalid|skipped|auto_filled|error|warning",
            "received_value": "actual value",
            "expected_format": "validation rule",
            "reason": "detailed explanation"
        }
    },
    "summary": {
        "total_fields": "number",
        "valid_fields": "number",
        "invalid_fields": "number",
        "skipped_fields": "number",
        "missing_fields": "number",
        "total_validated": "number",
        "error_count": "number",
        "is_valid": "boolean"
    },
    "timestamp": "ISO datetime"
}
```

## 6. Logging Configuration

### 6.1 Log Handlers
```yaml
monolog:
    handlers:
        main:
            type: stream
            path: "php://stdout"
            level: debug
            channels: ["!event"]
            formatter: monolog.formatter.unicode_line
            include_stacktraces: true
            bubble: true
        console:
            type: console
            process_psr_3_messages: false
            channels: ["!event", "!doctrine", "!console"]
            formatter: monolog.formatter.unicode_line
            include_stacktraces: true
            bubble: true
        error:
            type: stream
            path: "php://stderr"
            level: error
            channels: ["!event"]
            formatter: monolog.formatter.unicode_line
            include_stacktraces: true
            bubble: true
        messenger:
            type: stream
            path: "php://stdout"
            level: debug
            channels: ["!event", "!doctrine", "!console"]
            formatter: monolog.formatter.unicode_line
            include_stacktraces: true
            bubble: true
```

### 6.2 Log Context
Every log entry includes:
- File and line information
- Stack trace
- Timestamp
- Error type (if applicable)
- Message context
- Validation process details (if applicable)

## 7. Messenger Configuration

### 7.1 Transport Setup
```yaml
framework:
    messenger:
        transports:
            async:
                dsn: 'doctrine://default?queue_name=analysis_queue'
                options:
                    table_name: 'messenger_messages'
            # https://symfony.com/doc/current/messenger.html#transport-configuration
            # sync: 'sync://'

        routing:
            'App\TextAnalysis\Application\Messaging\AnalysisMessage': async
            # Route your messages to the transports
            # 'App\Message\YourMessage': async

# when@test:
#    framework:
#        messenger:
#            transports:
#                # replace with your transport name here (e.g., my_transport: 'in-memory://')
#                # For more Messenger testing tools, see https://github.com/zenstruck/messenger-test
#                async: 'in-memory://'

```

## 8. Important Notes

### 8.1 Validation Rules
- Must be present in `source_metadata.qolio_validation_rules`
- Define answer types and expected formats
- Include question counts and field rules

### 8.2 Error Handling
- All errors are logged with full context
- Errors are propagated to MessageFailureListener
- Validation failures are stored in the database

### 8.3 Data Flow
1. Message received
2. Validation rules extracted
3. Message validated
4. Results stored
5. Valid results sent to third-party service

### 8.4 Security Considerations
- All input data is validated
- Sensitive data is stored securely
- API keys and credentials are managed via environment variables

### 8.5 Performance Considerations
- Async message processing
- Database indexing on frequently queried fields
- Efficient validation process
- Resource limit checks

## 9. Testing

### 9.1 Unit Tests
- Entity tests
- Validation service tests
- Message handler tests

### 9.2 Integration Tests
- Message processing flow
- Database operations
- Third-party service integration

### 9.3 Test Commands
The project includes test commands to validate different aspects of the system. **IMPORTANT: All commands must be executed strictly within the application container.**

1. Test Message Processing:
```bash
# Run inside the container
php bin/console app:send-test-message
```

2. Test Webhook:
```bash
# Run inside the container
php bin/console app:test-webhook
```

These commands should be executed within the application container to verify:
- Message processing flow
- Validation rules application
- Database storage
- Error handling
- Logging functionality
- External HTTP communication

### 9.4 Container Requirements
- All commands must be executed within the application container
- When running commands, always specify the container name:
  ```bash
  # Format: docker compose exec [container_name] [command]
  docker compose exec qolio_ai_validation php bin/console app:send-test-message
  docker compose exec qolio_ai_validation php bin/console app:test-webhook
  ```
- The container must have access to:
  - Database connection
  - Environment variables
  - External service endpoints
  - Message queue
- Container must be properly configured with all required services
- Environment variables must be properly set in the container
- Available container names:
  - `qolio_ai_validation`: Main application container
  - `qolio_ai_validation_db`: Database container

### 9.5 Command Execution Examples

#### 9.5.1 Важные замечания по выполнению команд
1. **Проверка контейнеров перед выполнением команд**:
   ```bash
   # Всегда проверяйте список запущенных контейнеров перед выполнением команд
   docker ps
   ```
   Это поможет определить:
   - Какие контейнеры запущены
   - Правильные имена контейнеров
   - Текущее состояние контейнеров

2. **Консьюмер сообщений**:
   - Консьюмер уже запущен через supervisor в контейнере
   - НЕ нужно запускать консьюмер вручную
   - Логи консьюмера пишутся в stdout
   - Для просмотра логов используйте:
     ```bash
     docker compose logs -f qolio_ai_validation
     ```

#### 9.5.2 Примеры выполнения команд
1. **Running Test Commands**:
   ```bash
   # Test message processing
   docker compose exec qolio_ai_validation php bin/console app:send-test-message
   
   # Test webhook
   docker compose exec qolio_ai_validation php bin/console app:test-webhook
   ```

2. **Checking Logs**:
   ```bash
   # View application logs
   docker compose exec qolio_ai_validation tail -f var/log/dev.log
   
   # View messenger logs
   docker compose exec qolio_ai_validation tail -f var/log/messenger.log
   ```

3. **Database Operations**:
   ```bash
   # Run migrations
   docker compose exec qolio_ai_validation php bin/console doctrine:migrations:migrate
   
   # Check database status
   docker compose exec qolio_ai_validation_db psql -U postgres -d qolio_ai_validation_db
   ```

4. **Cache Operations**:
   ```bash
   # Clear cache
   docker compose exec qolio_ai_validation php bin/console cache:clear
   
   # Warm up cache
   docker compose exec qolio_ai_validation php bin/console cache:warmup
   ```

5. **Queue Operations**:
   ```bash
   # Check queue status
   docker compose exec qolio_ai_validation php bin/console messenger:stats
   ```

## 10. Development Guidelines

### 10.1 Code Style
- Follow PSR-12
- Use strict types
- Document public methods
- Use type hints

### 10.2 Error Handling
- Use specific exceptions
- Log all errors with context
- Maintain error traceability

### 10.3 Database Operations
- Use repositories
- Implement proper indexing
- Handle transactions correctly

### 10.4 Logging
- Include context in all logs
- Use appropriate log levels
- Maintain stack traces
- Include timestamps

### 10.5 HTTP Client Usage
- Always use `ExternalHttpClientInterface` for external requests
- Configure base URL via environment variables
- Set appropriate timeouts and security options
- Handle both JSON and non-JSON responses
- Log all HTTP communication

### 10.6 Безопасность при работе с кодом
⚠️ **КРИТИЧЕСКИ ВАЖНО**: При любых изменениях кода необходимо строго следовать следующим правилам:

1. **Проверка зависимостей**:
   - Перед любыми изменениями проверить все зависимости изменяемого кода
   - Составить список всех классов/методов, которые могут быть затронуты
   - Проверить все места использования изменяемого кода
   - Убедиться, что изменения не нарушают контракты интерфейсов

2. **Тестирование перед изменениями**:
   - Запустить все тесты перед внесением изменений
   - Зафиксировать текущее состояние тестов
   - Особое внимание уделить тестам, связанным с изменяемой функциональностью
   - Проверить покрытие тестами изменяемого кода

3. **Процесс внесения изменений**:
   - Делать изменения небольшими, атомарными коммитами
   - Каждый коммит должен быть самодостаточным
   - После каждого значимого изменения запускать тесты
   - Документировать все изменения в коде
   - Обновлять документацию при необходимости

4. **Проверка после изменений**:
   - Запустить полный набор тестов
   - Проверить логирование новой функциональности
   - Проверить производительность
   - Проверить безопасность (если применимо)
   - Проверить обратную совместимость

5. **Откат изменений**:
   - Иметь четкий план отката изменений
   - Знать, как откатить каждое изменение
   - Иметь резервные копии критических файлов
   - Знать порядок отката зависимых изменений

6. **Мониторинг после деплоя**:
   - Внимательно следить за логами
   - Мониторить метрики производительности
   - Отслеживать ошибки и предупреждения
   - Быть готовым к быстрому откату при проблемах

7. **Документирование изменений**:
   - Описывать все изменения в CHANGELOG
   - Обновлять документацию API
   - Документировать новые зависимости
   - Описывать потенциальные риски

8. **Коммуникация**:
   - Информировать команду о планируемых изменениях
   - Обсуждать потенциальные риски
   - Согласовывать время деплоя
   - Быть готовым к быстрой реакции на проблемы

9. **Чек-лист перед деплоем**:
   - [ ] Все тесты проходят
   - [ ] Код прошел code review
   - [ ] Документация обновлена
   - [ ] План отката подготовлен
   - [ ] Команда проинформирована
   - [ ] Время деплоя согласовано
   - [ ] Мониторинг настроен
   - [ ] Резервные копии созданы

10. **Экстренные ситуации**:
    - Иметь четкий план действий при проблемах
    - Знать контакты ответственных лиц
    - Иметь доступ к системам мониторинга
    - Знать процедуры отката изменений
    - Иметь доступ к логам и метрикам

⚠️ **ПОМНИТЕ**: 
- Каждое изменение может иметь непредвиденные последствия
- Всегда лучше перестраховаться, чем исправлять проблемы в production
- В случае сомнений - консультируйтесь с командой
- При критических изменениях - проводите дополнительное тестирование
- Всегда имейте план Б на случай проблем

## 11. Docker Configuration

### 11.1 Local Development Environment
Проект использует Docker для локальной разработки. Основная конфигурация находится в директории `validation-local-development/`:

#### 11.1.1 Основные компоненты
- `docker-compose.yml`: Основной файл конфигурации Docker
- `restart-messenger.sh`: Скрипт для перезапуска messenger
- `src/`: Исходный код проекта
- `symfony-local/`: Локальные настройки Symfony
- `logs/`: Директория для логов

#### 11.1.2 Важные замечания
1. Все команды должны выполняться внутри контейнера
2. Messenger запускается автоматически через supervisor
3. Логи доступны через Docker logs
4. Для перезапуска messenger используйте скрипт `restart-messenger.sh`

#### 11.1.3 Основные команды
```bash
# Запуск проекта
docker compose -f validation-local-development/docker-compose.yml up -d

# Перезапуск messenger
./validation-local-development/restart-messenger.sh

# Просмотр логов
docker compose -f validation-local-development/docker-compose.yml logs -f
```

### 11.2 Контейнеры
- `qolio_ai_validation`: Основной контейнер приложения
- `qolio_ai_validation_db`: Контейнер базы данных

### 11.3 Переменные окружения
Все необходимые переменные окружения определены в:
- `.env`: Базовые настройки
- `.env.local`: Локальные переопределения
- `.env.test`: Настройки для тестов

# Требования к логированию нового кода:

1. Контекст логов:
   - ID операции/транзакции
   - Временная метка
   - Уровень логирования (DEBUG, INFO, WARNING, ERROR)
   - Имя класса и метода
   - Стек вызовов для ошибок
   
2. Структура лога:
   {
       "timestamp": "ISO 8601",
       "level": "INFO|DEBUG|WARNING|ERROR",
       "context": {
           "operation_id": "uuid",
           "class": "Fully\\Qualified\\ClassName",
           "method": "methodName",
           "trace_id": "trace-id-if-available",
           "user_id": "if-applicable",
           "request_id": "if-http-request"
       },
       "message": "Человекочитаемое сообщение",
       "data": {
           // Дополнительные данные
       }
   }
   
3. Обязательные точки логирования:
   - Начало и конец каждой операции
   - Все внешние API вызовы
   - Все изменения состояния
   - Все ошибки и исключения
   - Все критические бизнес-операции
   
4. Пример использования:
   ```php
   use Psr\Log\LoggerInterface;
   
   class SomeService
   {
       public function __construct(
           private readonly LoggerInterface $logger
       ) {}
       
       public function someOperation(): void
       {
           $operationId = Uuid::v4();
           
           $this->logger->info('Начало операции', [
               'operation_id' => $operationId,
               'class' => self::class,
               'method' => __METHOD__,
               'data' => [
                   // релевантные данные
               ]
           ]);
           
           try {
               // бизнес-логика
               
               $this->logger->info('Операция успешно завершена', [
                   'operation_id' => $operationId,
                   'result' => $result
               ]);
           } catch (\Exception $e) {
               $this->logger->error('Ошибка при выполнении операции', [
                   'operation_id' => $operationId,
                   'error' => $e->getMessage(),
                   'trace' => $e->getTraceAsString()
               ]);
               throw $e;
           }
       }
   }
   ```