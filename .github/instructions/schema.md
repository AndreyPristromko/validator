# Схема базы данных Thread Module

## communications - Таблица коммуникаций

### Основные поля
* **id** - Уникальный идентификатор (UUID)
* **validation_job_id** - ID задачи валидации (UUID)
* **status** - Статус коммуникации (varchar(36), see CommunicationStatus constants)
* **analyze_job_id** - ID задачи анализа (varchar(255))

## validation_jobs - Таблица задач валидации

### Основные поля
* **id** - Уникальный идентификатор (UUID)
* **status** - Статус задачи (varchar(36))

## criteria - Таблица критериев

### Основные поля
* **id** - Уникальный идентификатор (UUID)
* **communication_id** - ID коммуникации (UUID)
* **status** - Статус критерия (varchar(36))

### JSON поля
* **error_details** - Детали ошибок (JSON, nullable)

## CommunicationStatus - Возможные статусы коммуникации

```php
class CommunicationStatus
{
    public const PENDING_CREATION = 'pending';
    public const INITIALIZING_CRITERIA = 'initializing_criteria';
    public const AWAITING_AI_COMPLETION = 'awaiting_ai_completion';
    public const VALIDATING_RESULTS = 'validating_results';
    public const AGGREGATING_RESULTS = 'aggregating_results';
    public const NOTIFYING_QOLIO = 'notifying_qolio';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';
}
```

## CriterionStatus - Возможные статусы критерия

```php
class CriterionStatus
{
    public const PENDING_AI_SUBMISSION = 'pending_ai_submission';
    public const SUBMISSION_TO_AI_IN_PROGRESS = 'submission_to_ai_in_progress';
    public const AWAITING_AI_CALLBACK = 'awaiting_ai_callback';
    public const AI_VALIDATED = 'ai_validated';
    public const AI_FAILED = 'ai_failed';
    public const SUBMISSION_INITIATION_FAILED = 'submission_initiation_failed';
}
```

## ValidationJobStatus - Возможные статусы задачи

```php
class ValidationJobStatus
{
    public const NEW = 'new';
    public const PROCESSING = 'processing';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';
}
```

## Структура JSON полей

### error_details (JSON)
Структура деталей ошибок в таблице criteria:
```json
{
    "message": "string",
    "code": "string|integer",
    "trace": "string"
}
```

## Примечания

### Архитектурные решения
- Основные данные для AI запросов хранятся в DTO классах и передаются через параметры
- Сущности содержат только минимально необходимые поля для идентификации и статусов
- Данные для внешних API (conversation, speech_id, etc.) передаются через CriterionData DTO
- analyze_job_id перенесен из ValidationJob в Communication для более логичной структуры

### Связи между таблицами
- `communications.validation_job_id` → `validation_jobs.id`
- `criteria.communication_id` → `communications.id`

### Рекомендации по использованию
- Используйте DTO классы для передачи данных между слоями
- Сущности должны содержать только данные, необходимые для бизнес-логики
- Внешние API данные не дублируются в базе, а передаются через DTO
