# Container Registry

## Обзор
В инфраструктуре используется **1 Container Registry** для хранения Docker образов.

## Registry: prod-dealapp-registry

### Основная информация
- **ID**: crpm1ruq6f8od7n35gkr
- **Название**: prod-dealapp-registry
- **Папка**: default (b1gm2fn6dedad2b9is1d)
- **Статус**: Активный

### Назначение
- Хранение Docker образов для Kubernetes кластера
- Версионирование приложений
- CI/CD pipeline интеграция

## Архитектура использования

```
CI/CD Pipeline
     │
     ├─── Build Docker Images
     │
     ├─── Push to Registry ────── prod-dealapp-registry
     │
     └─── Deploy to K8s ─────────── Kubernetes Cluster
                                   (pulls images from registry)
```

## Интеграция с сервисами

### Kubernetes кластер
- **Доступ**: Через service account (aje81g0n6i6sl3tgibol)
- **Использование**: Pull образов для pod'ов
- **Политика**: ImagePullSecrets для приватного registry

### CI/CD системы
- **Push**: Через CI/CD pipeline (GitLab CI, GitHub Actions, и т.д.)
- **Теги**: Версионирование образов по semantic versioning
- **Cleanup**: Автоматическое удаление старых версий

## Предполагаемые образы

### Основные приложения
- `qolio/api`: Backend API сервис
- `qolio/frontend`: Frontend приложение
- `qolio/worker`: Background job worker
- `qolio/scheduler`: Cron job scheduler

### Вспомогательные сервисы
- `qolio/migration`: Database migration runner
- `qolio/monitoring`: Custom monitoring tools
- `qolio/backup`: Backup utilities

## Рекомендации

### Немедленные действия
1. **Аудит содержимого**
   - Получить список всех образов
   - Проанализировать размеры и версии
   - Выявить неиспользуемые образы

2. **Безопасность**
   - Настроить vulnerability scanning
   - Ограничить доступ по IAM ролям
   - Включить audit logging

### Краткосрочные (1-2 месяца)
1. **Политики retention**
   - Автоматическое удаление старых версий
   - Сохранение только последних N версий
   - Lifecycle policies

2. **Мониторинг**
   - Отслеживание использования storage
   - Алерты на критический размер
   - Метрики push/pull операций

### Среднесрочные (3-6 месяцев)
1. **Оптимизация образов**
   - Multi-stage builds для уменьшения размера
   - Использование distroless base images
   - Кэширование слоев

2. **CI/CD интеграция**
   - Автоматические теги на основе git commits
   - Promotion между средами (dev → staging → prod)
   - Rollback capabilities

### Долгосрочные (6+ месяцев)
1. **Multiple registries**
   - Разделение по средам (dev/staging/prod)
   - Geographic replication
   - Cross-region availability

2. **Advanced features**
   - Image signing и verification
   - RBAC на уровне образов
   - Integration с policy engines (OPA Gatekeeper)

## Интеграция с существующей инфраструктурой

### Kubernetes Service Account
```yaml
apiVersion: v1
kind: ServiceAccount
metadata:
  name: registry-puller
  namespace: default
imagePullSecrets:
- name: registry-secret
```

### Возможные команды для анализа
```bash
# Список образов в registry
yc container image list --registry-id crpm1ruq6f8od7n35gkr

# Размер registry
yc container registry get crpm1ruq6f8od7n35gkr

# Настройки доступа
yc iam access-bindings list --resource-type container-registry --resource-id crpm1ruq6f8od7n35gkr
```

## Критические замечания
ℹ️ **Единственный registry** - отсутствует разделение между dev/prod средами

ℹ️ **Необходим анализ** - требуется детальный аудит содержимого и политик доступа

⚠️ **Potential SPOF** - единая точка отказа для всех Docker образов
