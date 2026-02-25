# Тесты TextAnalysis модуля

## Запуск всех тестов модуля
```bash
php bin/phpunit src/TextAnalysis/tests
```

## Запуск конкретного теста
```bash
php bin/phpunit src/TextAnalysis/tests/Unit/Service/ThreadServiceTest.php
```

## Запуск тестов с подробным выводом
```bash
php bin/phpunit src/TextAnalysis/tests --testdox --debug
```

## Запуск тестов с покрытием кода
```bash
php bin/phpunit src/TextAnalysis/tests --coverage-html coverage
```

## Запуск тестов с фильтрацией по имени класса
```bash
php bin/phpunit --filter ThreadServiceTest
```

## Запуск тестов с фильтрацией по имени метода
```bash
php bin/phpunit --filter ThreadServiceTest::testGetThreadWithValidData
```

## Запуск тестов с выводом в JSON
```bash
php bin/phpunit src/TextAnalysis/tests --log-junit results.xml
```

## Запуск тестов с остановкой при первой ошибке
```bash
php bin/phpunit src/TextAnalysis/tests --stop-on-failure
```

## Запуск тестов с подробным выводом ошибок
```bash
php bin/phpunit src/TextAnalysis/tests --verbose
```

## Структура тестов

- `Unit/` - Юнит-тесты
  - `Service/` - Тесты сервисов
    - `TextValidationServiceTest.php` - Тесты сервиса валидации текста
    - `RetryServiceTest.php` - Тесты сервиса повторной валидации
    - `ThreadServiceTest.php` - Тесты сервиса работы с тредами
    - `ValidationResultSenderTest.php` - Тесты сервиса отправки результатов
    - `AnalysisValidatorTest.php` - Тесты валидатора анализа

## Важные замечания

1. Все тесты должны выполняться внутри контейнера
2. Перед запуском тестов убедитесь, что:
   - Контейнеры запущены
   - База данных доступна
   - Все зависимости установлены
3. Для просмотра логов тестов используйте:
   ```bash
   docker compose logs -f qolio_ai_validation
   ``` 