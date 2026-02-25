# Структура Thread Module с описанием компонентов

## 🔄 Thread - Модуль обработки коммуникаций и валидации

### Application Layer - Слой приложения

#### 🎮 Controller - Контроллеры
- **AIEvaluationController.php** - Контроллер для AI оценки  
  [src/Thread/Application/Controller/AIEvaluationController.php](./src/Thread/Application/Controller/AIEvaluationController.php)

#### � DTO - Объекты передачи данных
- **AIAnalysis/** - DTO для AI анализа  
  [src/Thread/Application/DTO/AIAnalysis/](./src/Thread/Application/DTO/AIAnalysis/)
- **JobInitialize/** - DTO для инициализации задач  
  [src/Thread/Application/DTO/JobInitialize/](./src/Thread/Application/DTO/JobInitialize/)
- **Request/** - DTO для запросов  
  [src/Thread/Application/DTO/Request/](./src/Thread/Application/DTO/Request/)

#### �🔌 Messaging - Обработка сообщений
- **CommunicationMessage.php** - DTO для сообщений коммуникаций  
  [src/Thread/Application/Messaging/CommunicationMessage.php](./src/Thread/Application/Messaging/CommunicationMessage.php)

#### 🛠️ Service Interfaces - Интерфейсы сервисов
- **Интерфейсы для доменных сервисов**  
  [src/Thread/Application/Service/](./src/Thread/Application/Service/)

### Domain Layer - Доменный слой

#### � Constant - Константы домена
- **CommunicationStatus.php** - Статусы коммуникаций (CREATED, PROCESSING, COMPLETED, FAILED)  
  [src/Thread/Domain/Constant/CommunicationStatus.php](./src/Thread/Domain/Constant/CommunicationStatus.php)
- **CommunicationTransition.php** - Переходы состояний коммуникаций  
  [src/Thread/Domain/Constant/CommunicationTransition.php](./src/Thread/Domain/Constant/CommunicationTransition.php)
- **CriterionStatus.php** - Статусы критериев (PENDING, PROCESSING, COMPLETED, FAILED)  
  [src/Thread/Domain/Constant/CriterionStatus.php](./src/Thread/Domain/Constant/CriterionStatus.php)
- **CriterionTransition.php** - Переходы состояний критериев  
  [src/Thread/Domain/Constant/CriterionTransition.php](./src/Thread/Domain/Constant/CriterionTransition.php)

#### 📊 Entity - Сущности домена
- **Communication.php** - Основная сущность коммуникации  
  [src/Thread/Domain/Entity/Communication.php](./src/Thread/Domain/Entity/Communication.php)
- **ValidationJob.php** - Сущность задачи валидации  
  [src/Thread/Domain/Entity/ValidationJob.php](./src/Thread/Domain/Entity/ValidationJob.php)
- **Criterion.php** - Сущность критерия оценки  
  [src/Thread/Domain/Entity/Criterion.php](./src/Thread/Domain/Entity/Criterion.php)

#### 🗂️ Repository - Интерфейсы репозиториев
- **CommunicationRepositoryInterface.php** - Интерфейс репозитория коммуникаций  
  [src/Thread/Domain/Repository/CommunicationRepositoryInterface.php](./src/Thread/Domain/Repository/CommunicationRepositoryInterface.php)

#### 🔧 Service - Доменные сервисы
- **CommunicationService.php** - Сервис управления коммуникациями  
  [src/Thread/Domain/Service/CommunicationService.php](./src/Thread/Domain/Service/CommunicationService.php)
- **ValidationJobService.php** - Сервис управления задачами валидации  
  [src/Thread/Domain/Service/ValidationJobService.php](./src/Thread/Domain/Service/ValidationJobService.php)
- **CriterionService.php** - Сервис управления критериями  
  [src/Thread/Domain/Service/CriterionService.php](./src/Thread/Domain/Service/CriterionService.php)

### Infrastructure Layer - Инфраструктурный слой

#### 🌐 Http - HTTP реализации
- **ExternalApiClient.php** - Клиент для внешних API  
  [src/Thread/Infrastructure/Http/ExternalApiClient.php](./src/Thread/Infrastructure/Http/ExternalApiClient.php)

#### 📨 Messaging - Обработчики сообщений
- **CommunicationMessageHandler.php** - Обработчик сообщений коммуникаций  
  [src/Thread/Infrastructure/Messaging/CommunicationMessageHandler.php](./src/Thread/Infrastructure/Messaging/CommunicationMessageHandler.php)

#### ⚙️ Configuration - Конфигурация
- **di.php** - Конфигурация dependency injection для модуля  
  [src/Thread/di.php](./src/Thread/di.php)
- **routing.php** - Конфигурация маршрутизации модуля  
  [src/Thread/routing.php](./src/Thread/routing.php)

## 🏗️ Infrastructure - Общая инфраструктура

### Core Infrastructure
- **Kernel.php** - Ядро приложения Symfony  
  [src/Infrastructure/Kernel.php](./src/Infrastructure/Kernel.php)

#### 📝 Logging - Логирование
- **MessageFailureListener.php** - Слушатель для обработки ошибок сообщений  
  [src/Infrastructure/Logging/MessageFailureListener.php](./src/Infrastructure/Logging/MessageFailureListener.php)

#### 📨 Messaging - Мессенджер
- **Компоненты для обработки сообщений и очередей**  
  [src/Infrastructure/Messaging/](./src/Infrastructure/Messaging/)

## ⚡ Command - Консольные команды

### Available Commands
- **TestEncodingCommand.php** - Команда для тестирования кодировок  
  [src/Command/TestEncodingCommand.php](./src/Command/TestEncodingCommand.php)

### Команды для тестирования
```bash
# Отправка тестового сообщения
docker compose exec qolio_ai_validation php bin/console app:send-test-message

# Тестирование webhook
docker compose exec qolio_ai_validation php bin/console app:test-webhook

# Тестирование кодировки
docker compose exec qolio_ai_validation php bin/console app:test-encoding
```

## 🗂️ Entity & Repository - Базовые компоненты

### Base Entities
- Базовые сущности для расширения другими модулями
- Общие интерфейсы и абстрактные классы

### Base Repositories  
- Базовые репозитории с общими методами
- Интерфейсы для работы с данными

## 🧪 Tests - Тестирование

### Структура тестов
```
tests/
├── Thread/
│   ├── Application/
│   │   ├── Controller/
│   │   └── DTO/
│   ├── Domain/
│   │   ├── Entity/
│   │   ├── Service/
│   │   └── Constant/
│   └── Infrastructure/
│       ├── Messaging/
│       └── Http/
└── Unit/
```

## 📁 Configuration Files - Конфигурационные файлы

### Symfony Configuration
- **config/services.yaml** - Основная конфигурация Symfony
- **config/packages/** - Конфигурации пакетов
- **config/routes/** - Конфигурация маршрутов

### Environment Configuration
- **.env** - Базовые переменные окружения
- **.env.local** - Локальные переопределения  
- **.env.test** - Настройки для тестирования

### Database Configuration
- **migrations/** - Миграции базы данных
- **phpunit.xml.dist** - Конфигурация PHPUnit

### Docker Configuration
- **validation-local-development/** - Локальная разработка в Docker
  - **docker-compose.yml** - Конфигурация Docker Compose
  - **restart-messenger.sh** - Скрипт перезапуска messenger

## 🔄 Message Flow - Поток обработки сообщений

### Основной поток
1. **Входящий запрос** → `AIEvaluationController`
2. **Создание коммуникации** → `Communication` entity
3. **Обработка критериев** → `CriterionService`
4. **Валидация** → `CommunicationService`
5. **Сохранение результатов** → `ValidationJobService`

### Поток AI оценки
1. **Получение критериев** → `Criterion` entity
2. **Отправка в AI** → внешний API
3. **Обработка ответа** → `CriterionService`
4. **Обновление статуса** → `CommunicationStatus`

## 🛡️ Security & Validation - Безопасность и валидация

### Validation Rules
- Проверка структуры входящих данных
- Валидация критериев оценки
- Проверка статусов и переходов состояний
- Валидация AI ответов

### Security Measures
- Строгая типизация во всех компонентах
- Валидация входных данных
- Безопасное хранение данных в JSON полях
- Управление API ключами через переменные окружения

## 📊 Monitoring & Logging - Мониторинг и логирование

### Logging Configuration
- **Monolog** для структурированного логирования
- Логирование в stdout/stderr
- Контекстное логирование с трассировкой стека
- Отдельные каналы для различных компонентов

### Message Queue Monitoring
- **Symfony Messenger** для асинхронной обработки
- Мониторинг очереди через `messenger:stats`
- Обработка ошибок через `MessageFailureListener`
- Перезапуск worker'ов через supervisor

## 🔧 Development Tools - Инструменты разработки

### Available Commands
```bash
# Очистка кеша
docker compose exec qolio_ai_validation php bin/console cache:clear

# Прогрев кеша  
docker compose exec qolio_ai_validation php bin/console cache:warmup

# Статус очереди сообщений
docker compose exec qolio_ai_validation php bin/console messenger:stats

# Запуск тестов
docker compose exec qolio_ai_validation php bin/phpunit

# Миграции базы данных
docker compose exec qolio_ai_validation php bin/console doctrine:migrations:migrate
```
