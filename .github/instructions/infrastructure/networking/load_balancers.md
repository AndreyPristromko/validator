# Application Load Balancer

## Обзор
В инфраструктуре развернуто **2 Application Load Balancer** для обслуживания различных сред с детальной настройкой маршрутизации и обработчиков.

## Load Balancer 1: widget-amo-loadb-prod

### Основная информация
- **ID**: ds76kot1q1p0m8fsm334
- **Название**: widget-amo-loadb-prod
- **Тип**: Application Load Balancer
- **Статус**: ACTIVE
- **Внешний IP**: 158.160.166.3
- **🌐 Домен**: widget.amo.qolio.ru (DNS запись подтверждена)
- **SSL Сертификат**: fpqnmfdv26jkutbjr4n6 (widgetamo)
- **Сеть**: enpa4l6981k5o9vd77tq
- **Зона развертывания**: ru-central1-a
- **Подсеть**: e9bhvtdncff3u0mps0a3
- **Создан**: 2025-04-18T08:47:36.065638486Z

### Listeners (Обработчики)

#### Listener 1: HTTPS Handler
- **Название**: listener1
- **Порты**: 443
- **Протокол**: HTTPS/TLS
- **Сертификат ID**: fpqnmfdv26jkutbjr4n6
- **HTTP Router ID**: ds7f9b8i7ipbh8hertd5 (widget-amo-prod-rt)

#### Listener 2: HTTP Redirect Handler
- **Название**: redirect-listener
- **Порты**: 80
- **Протокол**: HTTP
- **Функция**: Автоматический редирект HTTP → HTTPS

### Назначение
- Обслуживание production трафика для AmoCRM виджетов
- Балансировка нагрузки между узлами Kubernetes
- SSL/TLS терминация для безопасного соединения

## Load Balancer 2: widget-amo-loadb-dev

### Основная информация
- **ID**: ds7cr5t6jf4cdigbv755
- **Название**: widget-amo-loadb-dev
- **Тип**: Application Load Balancer
- **Статус**: ACTIVE
- **Внешний IP**: 84.252.135.77
- **🌐 Домен**: dev.amo.qolio.ru (DNS запись подтверждена)
- **SSL Сертификат**: fpqbimvsjps53vbqnsmd (devamo)
- **Сеть**: enpa4l6981k5o9vd77tq
- **Регион**: ru-central1
- **Зона развертывания**: ru-central1-a
- **Подсеть**: e9bhvtdncff3u0mps0a3
- **Создан**: 2025-04-23T10:36:44.325018179Z

### Listeners (Обработчики)

#### Listener 1: HTTPS Handler
- **Название**: listener1-dev
- **Порты**: 443
- **Протокол**: HTTPS/TLS
- **Сертификат ID**: fpqbimvsjps53vbqnsmd
- **HTTP Router ID**: ds7tj3g0kstr01kb5iqp (widget-amo-dev-rt)

#### Listener 2: HTTP Redirect Handler
- **Название**: redirect-listener-dev
- **Порты**: 80
- **Протокол**: HTTP
- **Функция**: Автоматический редирект HTTP → HTTPS

### Назначение
- Обслуживание development/testing трафика
- Тестирование новых версий AmoCRM виджетов
- Отдельная среда для разработки с изолированной маршрутизацией

## HTTP Роутеры и Маршрутизация

### Production HTTP Router (widget-amo-prod-rt)
- **ID**: ds7f9b8i7ipbh8hertd5
- **Название**: widget-amo-prod-rt
- **Создан**: 2025-04-18T08:46:58.779504429Z

#### Virtual Host: vh1
Содержит следующие маршруты:

##### Route 1: main-route (Widget Service)
- **Маршрут**: `/widget/*` (prefix_match: /widget/)
- **Назначение**: Основной сервис виджетов AmoCRM
- **Backend Group**: ds7ptufndlkm0bd0gb65 (widget-amo-prod-gr)
- **Prefix Rewrite**: `/` (удаляет /widget/ из пути)
- **Auto Host Rewrite**: false
- **Примеры URL**: 
  - `https://158.160.166.3/widget/api/data` → backend `/api/data`
  - `https://158.160.166.3/widget/config` → backend `/config`

##### Route 2: symfony-backend-route (Backend API)
- **Маршрут**: `/backend/*` (prefix_match: /backend/)
- **Назначение**: Symfony backend API
- **Backend Group**: ds76qejcb7kqpugnh5ph (symfony-backend-prod-group)
- **Timeout**: 60s
- **Prefix Rewrite**: `/` (удаляет /backend/ из пути)
- **Auto Host Rewrite**: false
- **Примеры URL**:
  - `https://158.160.166.3/backend/api/users` → backend `/api/users`
  - `https://158.160.166.3/backend/health` → backend `/health`

### Development HTTP Router (widget-amo-dev-rt)
- **ID**: ds7tj3g0kstr01kb5iqp
- **Название**: widget-amo-dev-rt
- **Создан**: 2025-04-23T10:29:55.137918961Z

#### Virtual Host: dev-vh
Содержит следующие маршруты:

##### Route 1: main-route-dev (Widget Service Dev)
- **Маршрут**: `/widget/*` (prefix_match: /widget/)
- **Назначение**: Тестовая версия сервиса виджетов
- **Backend Group**: ds7s8l1catjg1fevrk7h (widget-amo-dev-gr)
- **Prefix Rewrite**: `/` (удаляет /widget/ из пути)
- **Auto Host Rewrite**: false
- **Примеры URL**:
  - `https://84.252.135.77/widget/test-api` → backend `/test-api`
  - `https://84.252.135.77/widget/debug` → backend `/debug`

##### Route 2: symfony-backend-route (Backend API Dev)
- **Маршрут**: `/backend/*` (prefix_match: /backend/)
- **Назначение**: Тестовая версия Symfony backend API
- **Backend Group**: ds7leqgjtt4nkmns5m8f (symfony-backend-dev-group)
- **Timeout**: 60s
- **Prefix Rewrite**: `/` (удаляет /backend/ из пути)
- **Auto Host Rewrite**: false
- **Примеры URL**:
  - `https://84.252.135.77/backend/api/test-users` → backend `/api/test-users`
  - `https://84.252.135.77/backend/health` → backend `/health`

##### Route 3: validator-dev (Validator Service)
- **Маршрут**: `/validator/*` (prefix_match: /validator/)
- **Назначение**: Сервис валидации (только в dev среде)
- **Backend Group**: ds7o5leou2usmivqu5c0 (ai-validator-dev-group)
- **Prefix Rewrite**: `/` (удаляет /validator/ из пути)
- **Auto Host Rewrite**: false
- **Примеры URL**:
  - `https://84.252.135.77/validator/validate-data` → backend `/validate-data`
  - `https://84.252.135.77/validator/rules` → backend `/rules`

## Backend Groups (Группы Backend'ов)

### Production Backend Groups

#### Widget Backend Group (widget-amo-prod-gr)
- **ID**: ds7ptufndlkm0bd0gb65
- **Название**: widget-amo-prod-gr
- **Создан**: 2025-04-18T08:46:08.197086466Z
- **Backend Name**: backend2
- **Port**: 8889
- **Target Group**: ds72q71m9hupbn7bamlo (widget-amo-prod)
- **Health Check**:
  - Path: `/check`
  - Port: 8889
  - Timeout: 1s
  - Interval: 5s
  - Healthy Threshold: 1
  - Unhealthy Threshold: 1

#### Symfony Backend Group (symfony-backend-prod-group)
- **ID**: ds76qejcb7kqpugnh5ph
- **Название**: symfony-backend-prod-group
- **Описание**: Бэкенд симфони сервиса прод
- **Создан**: 2025-06-16T14:43:47.339418639Z
- **Backend Name**: prod-symfony-backend
- **Port**: 8001
- **Target Group**: ds72q71m9hupbn7bamlo (widget-amo-prod)
- **Health Check**:
  - Path: `/check`
  - Port: 8889
  - Timeout: 1s
  - Interval: 5s

### Development Backend Groups

#### Widget Backend Group (widget-amo-dev-gr)
- **ID**: ds7s8l1catjg1fevrk7h
- **Название**: widget-amo-dev-gr
- **Создан**: 2025-04-23T10:22:23.090852362Z
- **Backend Name**: dev-backend
- **Port**: 8889
- **Target Group**: ds7eqv12nshg6m3bntap (widget-amo-dev)
- **Health Check**:
  - Path: `/check`
  - Port: 8889
  - Timeout: 1s
  - Interval: 5s

#### Symfony Backend Group (symfony-backend-dev-group)
- **ID**: ds7leqgjtt4nkmns5m8f
- **Название**: symfony-backend-dev-group
- **Описание**: группа бэкендов для репозитория symfony backend
- **Создан**: 2025-06-16T11:32:40.736546301Z
- **Backend Name**: symfony-backend-dev-group
- **Port**: 8001
- **Target Group**: ds7eqv12nshg6m3bntap (widget-amo-dev)
- **Health Check**:
  - Path: `/health`
  - Port: 8001
  - Timeout: 1s
  - Interval: 5s

#### AI Validator Backend Group (ai-validator-dev-group)
- **ID**: ds7o5leou2usmivqu5c0
- **Название**: ai-validator-dev-group
- **Создан**: 2025-07-29T11:29:33.142773040Z
- **Backend Name**: validator-dev-backend
- **Port**: 8890
- **Target Group**: ds7eqv12nshg6m3bntap (widget-amo-dev)
- **Health Check**:
  - Path: `/`
  - Port: 8890
  - Timeout: 1s
  - Interval: 5s
  - Healthy Threshold: 1
  - Unhealthy Threshold: 1

## Target Groups (Целевые группы)

### Активные Target Groups
- **widget-amo-prod** (ds72q71m9hupbn7bamlo): 1 target - Production окружение
- **widget-amo-dev** (ds7eqv12nshg6m3bntap): 1 target - Development окружение
- **widget-amo-prod2** (ds73pc4lbhlf3c30s36l): 1 target - Резервная production группа
- **widget-amo-loadb-dev3** (ds78u697oscir7sab8fa): 1 target - Дополнительная dev группа
- **widget-amo-dev2-gr** (ds7od7dbvuunnkjgljm0): 1 target - Вторая dev группа

## Архитектурная схема маршрутизации

```
Internet (HTTP/HTTPS)
    │
    ├─── widget.amo.qolio.ru (158.160.166.3 - Production ALB) ────┐
    │    │                                                         │
    │    ├─── /widget/* ─────────────────────────────────────────┼─── widget-amo-prod-gr:8889
    │    │                                                         │    └─── Target: widget-amo-prod
    │    └─── /backend/* ───────────────────────────────────────┼─── symfony-backend-prod-group:8001
    │                                                              │    └─── Target: widget-amo-prod
    │                                                              │
    └─── dev.amo.qolio.ru (84.252.135.77 - Development ALB) ─────┼─── widget-amo-dev-gr:8889
         │                                                         │    └─── Target: widget-amo-dev
         ├─── /widget/* ──────────────────────────────────────────┤
         ├─── /backend/* ─────────────────────────────────────────┼─── symfony-backend-dev-group:8001
         │                                                         │    └─── Target: widget-amo-dev
         └─── /validator/* ───────────────────────────────────────┼─── ai-validator-dev-group:8890
                                                                   │    └─── Target: widget-amo-dev
                                                                   │
                                                                   └─── Kubernetes Cluster
                                                                        (prod-dealapp-k8s)
```

## Схема обработки запросов

### Production Load Balancer (widget.amo.qolio.ru → 158.160.166.3)
1. **HTTP (Port 80)** → Автоматический редирект на HTTPS
2. **HTTPS (Port 443)** → TLS терминация → HTTP Router (widget-amo-prod-rt)
   - `/widget/*` → Rewrite to `/` → Backend Group (widget-amo-prod-gr) → Port 8889
   - `/backend/*` → Rewrite to `/` → Backend Group (symfony-backend-prod-group) → Port 8001

### Development Load Balancer (dev.amo.qolio.ru → 84.252.135.77)
1. **HTTP (Port 80)** → Автоматический редирект на HTTPS
2. **HTTPS (Port 443)** → TLS терминация → HTTP Router (widget-amo-dev-rt)
   - `/widget/*` → Rewrite to `/` → Backend Group (widget-amo-dev-gr) → Port 8889
   - `/backend/*` → Rewrite to `/` → Backend Group (symfony-backend-dev-group) → Port 8001
   - `/validator/*` → Rewrite to `/` → Backend Group (widget-amo-dev-gr) → Port 8889

## Примеры маршрутизации запросов

### Production Environment (widget.amo.qolio.ru)
```bash
# Widget Service
curl https://widget.amo.qolio.ru/widget/api/config
# → Load Balancer → HTTP Router → widget-amo-prod-gr:8889/api/config

# Symfony Backend
curl https://widget.amo.qolio.ru/backend/api/users/123
# → Load Balancer → HTTP Router → symfony-backend-prod-group:8001/api/users/123

# Health Check
curl https://widget.amo.qolio.ru/widget/check
# → widget-amo-prod-gr:8889/check
```

### Development Environment (dev.amo.qolio.ru)
```bash
# Widget Service
curl https://dev.amo.qolio.ru/widget/test-feature
# → Load Balancer → HTTP Router → widget-amo-dev-gr:8889/test-feature

# Symfony Backend
curl https://dev.amo.qolio.ru/backend/health
# → Load Balancer → HTTP Router → symfony-backend-dev-group:8001/health

# Validator Service (только в dev)
curl https://dev.amo.qolio.ru/validator/
# → Load Balancer → HTTP Router → ai-validator-dev-group:8890/
```

## SSL/TLS Сертификаты

### Production (widget.amo.qolio.ru)
- **Сертификат ID**: fpqnmfdv26jkutbjr4n6
- **Название**: widgetamo
- **Тип**: MANAGED (Let's Encrypt)
- **Статус**: ISSUED
- **Действителен до**: 2025-09-15T05:05:36Z
- **Выдан**: 2025-06-17T06:04:11.068Z
- **Домен**: widget.amo.qolio.ru

### Development (dev.amo.qolio.ru)
- **Сертификат ID**: fpqbimvsjps53vbqnsmd
- **Название**: devamo
- **Тип**: MANAGED (Let's Encrypt)
- **Статус**: ISSUED
- **Действителен до**: 2025-09-07T11:05:19Z
- **Выдан**: 2025-06-09T12:03:54.597Z
- **Домен**: dev.amo.qolio.ru
# → Load Balancer → HTTP Router → widget-amo-dev-gr:8889/rules
```

## Рекомендации по улучшению

### Мониторинг и наблюдаемость
1. **Настроить алерты на доступность**
   - Мониторинг health checks всех backend групп
   - Алерты при недоступности target групп
   - Контроль SSL сертификатов (автообновление до истечения)

2. **Мониторить производительность**
   - Латентность запросов по маршрутам
   - Throughput и RPS по каждому backend
   - Ошибки 4xx/5xx по endpoint'ам
   - Настроить логирование доступа с анализом трафика

3. **Дашборды для визуализации**
   - Grafana дашборды для метрик ALB
   - Мониторинг распределения трафика между env

### Безопасность
1. **Web Application Firewall (WAF)**
   - Защита от OWASP Top 10 атак
   - Rate limiting по IP и endpoint'ам
   - Блокировка подозрительных запросов

2. **Управление доступом**
   - Ограничение доступа к dev окружению по IP
   - Аутентификация для административных endpoint'ов
   - Включить DDoS защиту на уровне провайдера

3. **SSL/TLS конфигурация**
   - Проверить настройки cipher suites
   - Обеспечить автообновление сертификатов
   - Настроить HSTS headers

### Производительность и надежность
1. **Health Checks оптимизация**
   - Различные health check endpoint'ы для разных сервисов
   - Настроить более агрессивные пороги для критичных сервисов
   - Добавить health checks на уровне приложения

2. **Timeout и retry настройки**
   - Оптимизировать таймауты для каждого типа запросов
   - Настроить circuit breaker pattern
   - Implement graceful degradation

3. **Кэширование и CDN**
   - Рассмотреть CDN для статических ресурсов
   - Edge caching для часто запрашиваемых API
   - Browser caching headers оптимизация

### Масштабируемость и отказоустойчивость
1. **Multi-zone deployment**
   - Распределить target группы по разным зонам доступности
   - Настроить cross-zone load balancing
   - Резервные backend группы в других регионах

2. **Auto-scaling**
   - Автоматическое масштабирование backend'ов на основе метрик
   - Настроить предиктивное масштабирование
   - Warm-up периоды для новых инстансов

3. **Disaster Recovery**
   - Backup конфигураций ALB через IaC
   - Runbook для быстрого восстановления
   - Тестирование failover сценариев

### Операционные улучшения
1. **Infrastructure as Code**
   - Перевести конфигурацию ALB в Terraform/Ansible
   - Version control для всех изменений
   - Automated deployment pipeline

2. **Документация**
   - Обновлять схемы при изменениях
   - Troubleshooting guides
   - Операционные процедуры

3. **Тестирование**
   - Automated smoke tests для всех маршрутов
   - Performance testing
   - Chaos engineering для проверки отказоустойчивости
