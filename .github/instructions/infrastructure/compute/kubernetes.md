# Kubernetes кластер

## Основная информация
- **Название**: prod-dealapp-k8s
- **ID**: catt1tvoh26qsi091v77
- **Версия**: 1.28 ⚠️ (deprecated)
- **Статус**: RUNNING
- **Здоровье**: HEALTHY
- **Зона**: ru-central1-a
- **Тип**: Zonal (одна зона)

## Endpoints
- **Внешний endpoint**: https://84.201.134.205
- **Внутренний endpoint**: https://192.168.2.33
- **IP мастера**: 192.168.2.33

## Сетевая конфигурация
- **VPC**: prod-dealapp-vpc (enpa4l6981k5o9vd77tq)
- **Подсеть мастера**: main-subnet (e9bhvtdncff3u0mps0a3)
- **Pod CIDR**: 10.1.0.0/16
- **Service CIDR**: 10.2.0.0/16
- **Node CIDR mask**: /24

## Группы узлов

### Группа 1: prod-dealapp-k8s-node-medium
- **ID**: cat3icjhq49a5qnb9gsp
- **Instance Group ID**: cl1sfcuskk1ka71i4263
- **Размер**: 3 узла
- **Статус**: RUNNING
- **Создана**: 2019-12-26 18:11:17
- **Тип**: Production workloads

### Группа 2: devstageprod
- **ID**: cat8id7hdhaei112o69s
- **Instance Group ID**: cl1komao1o4jt1fpvlfg
- **Размер**: 2 узла
- **Статус**: RUNNING
- **Создана**: 2025-01-31 11:21:00
- **Тип**: Dev/Stage/Prod mixed

## Настройки мастера
- **Размер etcd кластера**: 1
- **Канал обновлений**: REGULAR
- **Автообновления**: Включены
- **Окно обслуживания**: Воскресенье, 1 час

## Логирование
✅ **Включены логи**:
- Audit logs
- Cluster autoscaler logs
- Kube-apiserver logs
- Events logs
- Папка для логов: b1gm2fn6dedad2b9is1d

## Service Accounts
- **Кластер SA**: aje81iuppe167lr8r7vd
- **Узлы SA**: aje81g0n6i6sl3tgibol

## Критические проблемы
⚠️ **Kubernetes версия 1.28 deprecated** - требует немедленного обновления

⚠️ **Single Point of Failure** - кластер в одной зоне

⚠️ **Отсутствие HA** - мастер в одном экземпляре

## Рекомендации
1. **Немедленно**: Обновить до версии 1.30+
2. **Критично**: Мигрировать на regional кластер
3. **Важно**: Настроить мониторинг кластера
4. **Желательно**: Внедрить GitOps для управления деплойментами
