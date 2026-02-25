# API Gateway

## Обзор
В инфраструктуре развернуто **4 API Gateway** для различных интеграций и сервисов.

## Gateway 1: amocrm-call-hook-gateway

### Основная информация
- **ID**: d5d6uhnskn3cmrpc75hp
- **Название**: amocrm-call-hook-gateway
- **Статус**: ACTIVE
- **Среда**: Production

### Назначение
- Обработка webhook'ов от AmoCRM для звонков
- Production среда для интеграции с телефонией
- Маршрутизация на Cloud Functions

### Интеграция
```
AmoCRM → amocrm-call-hook-gateway → send-amo-calls-hooks-to-db
```

## Gateway 2: amocrm-call-hook-gateway-test

### Основная информация
- **ID**: d5dog6q2tdda1qvql5l1
- **Название**: amocrm-call-hook-gateway-test
- **Статус**: ACTIVE
- **Среда**: Testing

### Назначение
- Тестовая версия webhook'ов от AmoCRM
- Разработка и отладка интеграций
- Безопасное тестирование изменений

### Интеграция
```
AmoCRM (test) → amocrm-call-hook-gateway-test → send-amo-calls-hooks-to-db-test
```

## Gateway 3: qolio-ai-validator-gateway

### Основная информация
- **ID**: d5d8oqh5ftft7qrje6vv
- **Название**: qolio-ai-validator-gateway
- **Статус**: ACTIVE
- **Среда**: Production

### Назначение
- Валидация данных с использованием AI
- Проверка качества входящих данных
- ML-powered обработка запросов

### Интеграция
```
Applications → qolio-ai-validator-gateway → AI Validation Services
```

## Gateway 4: qolio-ai-gateway

### Основная информация
- **ID**: d5duudu332ka33c4q3vn
- **Название**: qolio-ai-gateway
- **Статус**: ACTIVE
- **Среда**: Production

### Назначение
- Основной AI-сервис gateway
- Маршрутизация AI запросов
- Интеграция с различными AI сервисами

### Возможные интеграции
- Yandex SpeechKit (связь с qolio-speechkit bucket)
- Text analysis и processing
- Machine learning inference

## Архитектура интеграций

```
External Systems
     │
     ├─── AmoCRM ──────────┬─── amocrm-call-hook-gateway (prod)
     │                    └─── amocrm-call-hook-gateway-test
     │
     └─── Applications ────┬─── qolio-ai-validator-gateway
                          └─── qolio-ai-gateway
                                   │
                                   ├─── AI Services
                                   ├─── SpeechKit
                                   └─── ML Models
```

## Связанные Cloud Functions

### AmoCRM Integration
- `send-amo-calls-hooks-to-db` ← amocrm-call-hook-gateway
- `send-amo-calls-hooks-to-db-test` ← amocrm-call-hook-gateway-test
- `amo-hook-to-postgres` ← возможная связь

### AI/Auth Services
- `api-gateway-authorizer` ← авторизация для gateways
- Другие AI-функции (не видны в списке)

## Рекомендации

### Немедленные действия
1. **Документирование API**
   - Создать OpenAPI спецификации
   - Задокументировать endpoints
   - Описать authentication схемы

2. **Мониторинг**
   - Настроить алерты на доступность
   - Отслеживать латентность
   - Логирование запросов и ошибок

### Краткосрочные (1-2 месяца)
1. **Безопасность**
   - Rate limiting для предотвращения abuse
   - API key management
   - CORS настройки

2. **Версионирование**
   - Версионирование API endpoints
   - Backward compatibility
   - Graceful deprecation

### Среднесрочные (3-6 месяцев)
1. **Performance optimization**
   - Кэширование ответов
   - Connection pooling
   - Async processing где возможно

2. **Integration patterns**
   - Circuit breaker для внешних сервисов
   - Retry policies с exponential backoff
   - Dead letter queues для failed requests

### Долгосрочные (6+ месяцев)
1. **Advanced features**
   - GraphQL endpoints
   - Webhook delivery guarantees
   - Real-time subscriptions

2. **Multi-region**
   - Geographic routing
   - Failover между регионами
   - Global load balancing

## Анализ архитектуры

### Сильные стороны
✅ **Разделение сред** - есть отдельные gateway для prod/test

✅ **Специализация** - каждый gateway имеет четкое назначение

✅ **Serverless approach** - использование managed сервисов

### Области для улучшения
⚠️ **Отсутствие единой точки входа** - множество gateway без API management

⚠️ **Неясная схема авторизации** - как работает api-gateway-authorizer

ℹ️ **Необходим анализ трафика** - понимание нагрузки и patterns использования

## Детальный анализ (требуется)
Для полного понимания архитектуры необходимо получить:
1. Конфигурацию каждого gateway
2. Список endpoints и их назначение
3. Authentication и authorization схемы
4. Метрики использования и производительности
