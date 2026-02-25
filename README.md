# Qolio AI Validator

Сервис валидации ответов Qolio AI на базе Symfony. Принимает результаты анализа от AI, проверяет их по правилам, сохраняет в БД и отправляет результаты в Qolio Backend.

## Назначение

- Приём и асинхронная обработка данных от AI (коллбэки на `/api/ai-callback`)
- Первичная валидация структуры и кодов ответа
- Вторичная валидация формата и логики ответов по правилам (scale, string, option, integer, select и др.)
- Управление задачами валидации, коммуникациями и критериями (Thread-модуль)
- Отправка результатов на webhook Qolio Backend

## Стек и архитектура

- **PHP / Symfony** — веб-приложение и консоль
- **Domain-Driven Design** — модули с разделением на Application, Domain, Infrastructure
- **Symfony Messenger** — асинхронная обработка сообщений (очередь)
- **Doctrine ORM** — хранение результатов анализа, коммуникаций, критериев
- **Docker** — локальный запуск (приложение + БД)

Модули в `src/`:

- **TextAnalysis** — анализ и валидация текста, повторные попытки (RetryService), отправка результатов
- **Thread** — обработка коммуникаций, критериев, интеграция с AI, отправка в Qolio Backend
- **MyBusinessFeature** — отдельный бизнес-модуль
- **Command** — консольные команды

Подробная структура и описание компонентов — в [docs/project_context.md](docs/project_context.md).

## Требования

- PHP 8.2+
- Composer
- PostgreSQL (или через Docker)
- Docker и Docker Compose — для локальной разработки

## Быстрый старт

### Локальный запуск (Docker)

```bash
# Запуск контейнеров
docker compose -f validation-local-development/docker-compose.yml up -d

# Миграции
docker compose -f validation-local-development/docker-compose.yml exec qolio_ai_validation php bin/console doctrine:migrations:migrate

# Перезапуск обработки сообщений (при необходимости)
./validation-local-development/restart-messenger.sh
```

Контейнеры:

- `qolio_ai_validation` — приложение (веб + воркеры)
- `qolio_ai_validation_db` — PostgreSQL

Messenger (консьюмер очереди) поднимается внутри контейнера через supervisor, отдельно запускать не нужно.

### Переменные окружения

Основные настройки в `.env`, переопределения — в `.env.local`. Примеры:

- `DATABASE_URL` — подключение к PostgreSQL
- `AI_SERVICE_BASE_URL` — базовый URL AI-сервиса
- `DEFAULT_CALLBACK_URL` — URL для callback (например, для Thread)
- `EXTERNAL_API_BASE_URL` — базовый URL внешнего API (отправка результатов)

Полный список и описание — в [docs/project_context.md](docs/project_context.md) (разделы 4.3.5 и 11).

## Валидация (кратко)

1. **Получение данных** — Samaraiz отправляет критерии асинхронно на `POST /api/ai-callback`; контроллер кладёт их в очередь как `AICallbackMessage`.
2. **Первичная валидация** (`AICallbackService`) — проверка DTO, кода ответа (200/403/др.), структуры `message`, поиск коммуникации и критериев, обновление статусов и переходов (workflow).
3. **Вторичная валидация** (`AIResultValidationService`) — проверка формата (`answer`, `comment`) и логики по правилам из `validation_jobs` (scale, string, option, integer, select, multi_select и т.д.).
4. **Отправка в Qolio Backend** (`QolioBackendNotifierService`) — формирование payload с `used_for_scoring`, отправка на `/api/v3/ai_evaluation/evaluation_callback` и на worker callback URL.

Подробное описание шагов, примеры JSON и таблиц — в [.github/instructions/infrastructure/validation.md](.github/instructions/infrastructure/validation.md).

## Полезные команды

Все команды выполняются **внутри контейнера приложения**:

```bash
# Тестовое сообщение в очередь
docker compose -f validation-local-development/docker-compose.yml exec qolio_ai_validation php bin/console app:send-test-message

# Проверка webhook
docker compose -f validation-local-development/docker-compose.yml exec qolio_ai_validation php bin/console app:test-webhook

# Очистка кэша
docker compose -f validation-local-development/docker-compose.yml exec qolio_ai_validation php bin/console cache:clear

# Статистика очереди
docker compose -f validation-local-development/docker-compose.yml exec qolio_ai_validation php bin/console messenger:stats

# Логи
docker compose -f validation-local-development/docker-compose.yml logs -f qolio_ai_validation
```

## Тесты

- Unit- и интеграционные тесты в `tests/` (в т.ч. для доменных сервисов, enum, fallback callback URL).
- Запуск тестов — через PHPUnit (локально или в контейнере).

## Документация

- [docs/project_context.md](docs/project_context.md) — контекст проекта: структура, компоненты, БД, сообщения, логирование, Docker, рекомендации по разработке.
- [.github/instructions/infrastructure/validation.md](.github/instructions/infrastructure/validation.md) — детальное описание первичной и вторичной валидации и отправки в qolio-backend.

## Лицензия

Проприетарный проект.
