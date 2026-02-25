# Cloud Functions

## Обзор
В инфраструктуре развернуто **9 Cloud Functions** для различных задач обработки данных и интеграций.

## AmoCRM Integration Functions

### send-amo-calls-hooks-to-db
- **ID**: d4e0jigtdrmo0qb9ur81
- **Статус**: ACTIVE
- **Назначение**: Обработка webhook'ов звонков от AmoCRM и сохранение в БД
- **Триггер**: API Gateway (amocrm-call-hook-gateway)
- **БД**: Предположительно restored-prod-dealapp

### send-amo-calls-hooks-to-db-test
- **ID**: d4ekko87nlja6g4btfa5
- **Статус**: ACTIVE
- **Назначение**: Тестовая версия обработки AmoCRM webhook'ов
- **Триггер**: API Gateway (amocrm-call-hook-gateway-test)
- **БД**: Предположительно dev-dealapp

### amo-hook-to-postgres
- **ID**: d4evbj5i52u8mauepggg
- **Статус**: ACTIVE
- **Назначение**: Прямая запись AmoCRM данных в PostgreSQL
- **БД**: restored-prod-dealapp

## Authentication & Authorization

### api-gateway-authorizer
- **ID**: d4e1mum9pr7n62jjkv5e
- **Статус**: ACTIVE
- **Назначение**: Авторизация запросов для API Gateway
- **Роль**: Lambda authorizer для проверки токенов/прав доступа

## Data Processing Functions

### send-to-db-from-datastream
- **ID**: d4esc34u8kavctoi8ves
- **Статус**: ACTIVE
- **Назначение**: Обработка данных из Yandex DataStream
- **Паттерн**: Stream processing → Database

### opensearch-clean-memory
- **ID**: d4e7qnhi98b137ah0lj6
- **Статус**: ACTIVE
- **Назначение**: Очистка памяти OpenSearch кластера
- **Тип**: Maintenance/housekeeping function
- **Триггер**: Предположительно по расписанию

## Test Functions

### test-php
- **ID**: d4e1dm6tm0t3t5e4efs2
- **Статус**: ACTIVE
- **Runtime**: PHP
- **Назначение**: Тестирование PHP runtime

### test-node
- **ID**: d4e20kglfsev8mqn1c0l
- **Статус**: ACTIVE
- **Runtime**: Node.js
- **Назначение**: Тестирование Node.js runtime

### test-py
- **ID**: d4ekti14rp4ti0kcc1gs
- **Статус**: ACTIVE
- **Runtime**: Python
- **Назначение**: Тестирование Python runtime

## Архитектура интеграций

```mermaid
graph TD
    A[AmoCRM] --> B[API Gateway]
    B --> C[send-amo-calls-hooks-to-db]
    B --> D[send-amo-calls-hooks-to-db-test]
    C --> E[PostgreSQL prod]
    D --> F[PostgreSQL dev]
    
    G[DataStream] --> H[send-to-db-from-datastream]
    H --> E
    
    I[API Requests] --> J[api-gateway-authorizer]
    J --> K[Authorization Decision]
    
    L[OpenSearch] --> M[opensearch-clean-memory]
    
    N[amo-hook-to-postgres] --> E
```

## Анализ по runtime

### Production Functions (предположительно Python/Node.js)
- send-amo-calls-hooks-to-db
- send-amo-calls-hooks-to-db-test
- amo-hook-to-postgres
- api-gateway-authorizer
- send-to-db-from-datastream
- opensearch-clean-memory

### Test Functions
- test-php (PHP)
- test-node (Node.js)
- test-py (Python)

## Рекомендации

### Немедленные действия
1. **Удаление тестовых функций**
   - test-php, test-node, test-py не должны быть в production
   - Перенести в отдельную папку или удалить

2. **Мониторинг**
   - Настроить алерты на ошибки выполнения
   - Отслеживать время выполнения и memory usage
   - Логирование всех invocations

### Краткосрочные (1-2 месяца)
1. **Оптимизация производительности**
   - Анализ cold start times
   - Оптимизация размера deployment packages
   - Connection pooling для БД подключений

2. **Error handling**
   - Retry mechanisms
   - Dead letter queues
   - Proper error logging и reporting

### Среднесрочные (3-6 месяцев)
1. **CI/CD automation**
   - Автоматический deploy из Git
   - Environment promotion (dev → prod)
   - Blue-green deployments

2. **Observability**
   - Distributed tracing
   - Custom metrics
   - Performance profiling

### Долгосрочные (6+ месяцев)
1. **Architecture evolution**
   - Event-driven architecture
   - Async processing patterns
   - Microservices decomposition

2. **Advanced features**
   - Custom runtime environments
   - ML model serving
   - Real-time stream processing

## Критические замечания

⚠️ **Тестовые функции в production** - test-* функции не должны быть в production среде

⚠️ **Дублирование логики** - send-amo-calls-hooks-to-db и amo-hook-to-postgres выполняют похожие задачи

ℹ️ **Необходим code review** - отсутствует информация о качестве кода и security practices

⚠️ **OpenSearch dependency** - opensearch-clean-memory указывает на наличие OpenSearch кластера, который не виден в overview

## Требуется дополнительная информация
1. Конфигурация каждой функции (runtime, memory, timeout)
2. Environment variables и secrets
3. IAM роли и permissions
4. Trigger configurations
5. Metrics и error rates
