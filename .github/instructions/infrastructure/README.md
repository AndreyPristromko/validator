# Инфраструктура проекта Qolio

## 📋 Структура документации

Документация инфраструктуры разбита на логические разделы для удобства навигации и поддержки.

### 🌐 Общий обзор
- [📊 Общая информация](overview/general_info.md) - Базовые данные о проекте и облачной платформе

### 💻 Вычислительные ресурсы
- [🖥️ Виртуальные машины](compute/virtual_machines.md) - Детали всех VM в инфраструктуре
- [☸️ Kubernetes кластер](compute/kubernetes.md) - Конфигурация и состояние K8s кластера

### 🌍 Сетевая инфраструктура
- [🔗 Сети и подсети](networking/networks_and_subnets.md) - VPC, подсети и сетевая архитектура
- [⚖️ Load Balancer](networking/load_balancers.md) - Application Load Balancer конфигурации

### 🗄️ Базы данных
- [🐘 PostgreSQL](databases/postgresql.md) - Управляемые кластеры PostgreSQL

### 💾 Хранилища данных
- [🪣 Object Storage](storage/object_storage.md) - S3 бакеты и файловые хранилища
- [📦 Container Registry](storage/container_registry.md) - Docker образы и реестры

### ⚡ Serverless сервисы
- [🚪 API Gateway](serverless/api_gateway.md) - Шлюзы для внешних интеграций
- [λ Cloud Functions](serverless/cloud_functions.md) - Serverless функции обработки

## 🏗️ Дополнительные ресурсы

### Архитектурные диаграммы
- [📈 Схема архитектуры](architecture_diagram.md) - Визуальное представление инфраструктуры

### Анализ и планирование
- [🔍 Анализ и рекомендации](analysis_and_recommendations.md) - Детальный анализ текущего состояния
- [📝 Инвентарь в YAML](infrastructure_inventory.yml) - Machine-readable инвентарь ресурсов

## 🚀 Quick Start

### Для понимания архитектуры
1. Начните с [общей информации](overview/general_info.md)
2. Изучите [Kubernetes кластер](compute/kubernetes.md) как основу приложения
3. Просмотрите [сетевую архитектуру](networking/networks_and_subnets.md)

### Для операционной поддержки
1. [Виртуальные машины](compute/virtual_machines.md) - для мониторинга серверов
2. [Базы данных](databases/postgresql.md) - для работы с данными
3. [Cloud Functions](serverless/cloud_functions.md) - для отладки интеграций

### Для планирования развития
1. [Анализ и рекомендации](analysis_and_recommendations.md) - приоритеты улучшений
2. [Схема архитектуры](architecture_diagram.md) - понимание взаимосвязей

## 🔧 Техническая информация

### Инструменты исследования
- **YC CLI версия**: 0.143.0 linux/amd64
- **Облако**: indicator (b1gutj3o8ajhhv58llst)
- **Папка**: default (b1gm2fn6dedad2b9is1d)
- **Дата анализа**: 28 июля 2025

### Ключевые метрики инфраструктуры
- **Всего ресурсов**: 31 основных компонента
- **Виртуальные машины**: 7 штук
- **Kubernetes узлы**: 5 штук (в 2 группах)
- **Базы данных**: 2 PostgreSQL кластера
- **S3 бакеты**: 8 штук (~150+ GB данных)
- **Serverless функции**: 9 штук
- **API Gateway**: 4 штука

## ⚠️ Критические замечания

### Немедленные действия требуются
1. **Kubernetes версия 1.28 deprecated** → Обновить до 1.30+
2. **Все VM с внешними IP** → Настроить Security Groups
3. **Single zone deployment** → Рассмотреть multi-zone

### Приоритетные улучшения
1. **Высокая доступность** для Kubernetes мастера
2. **Backup стратегия** для баз данных
3. **Мониторинг и алертинг** всей инфраструктуры

---

*Документация актуальна на 28 июля 2025 года. Для обновления используйте YC CLI команды из соответствующих разделов.*
