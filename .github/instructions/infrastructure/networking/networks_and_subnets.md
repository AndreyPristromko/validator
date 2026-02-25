# Сетевая инфраструктура

## VPC сети

### prod-dealapp-vpc (основная)
- **ID**: enpa4l6981k5o9vd77tq
- **Назначение**: Производственная среда и Kubernetes кластер
- **Статус**: Активная

### test-network
- **ID**: enpahlum29b92a65p0vc
- **Назначение**: Тестовая среда
- **Статус**: Активная

### qolio-widget-dev2
- **ID**: enpiqjb57bm3362i5tri
- **Назначение**: Разработка виджетов
- **Статус**: Активная

### widger-amo
- **ID**: enpvpbef4snf2d7hflki
- **Назначение**: Интеграция с AmoCRM
- **Статус**: Активная

## Подсети

### Основные подсети prod-dealapp-vpc

#### main-subnet (основная)
- **ID**: e9bhvtdncff3u0mps0a3
- **CIDR**: 192.168.2.0/24
- **Зона**: ru-central1-a
- **Назначение**: Основные ресурсы, VM, Kubernetes узлы

#### helpers
- **ID**: b0ccf9717s4vgggk15k9
- **CIDR**: 10.3.0.0/16
- **Зона**: ru-central1-c
- **Назначение**: Вспомогательные сервисы

#### d-zone
- **ID**: fl8r7jk49hg95kl2628u
- **CIDR**: 10.0.0.0/16
- **Зона**: ru-central1-d
- **Назначение**: Дополнительная зона

#### empty-network
- **ID**: e9bd9fsj7o5sul6vfr2f
- **CIDR**: 192.168.100.0/24
- **Зона**: ru-central1-a
- **Route Table**: enpdm4hr7nu8ktd1b5jj
- **Назначение**: Резерв

### Kubernetes служебные подсети

#### Pod CIDR Reservation
- **ID**: e9biqkgjqj8qhcih3bh1
- **CIDR**: 10.1.0.0/16
- **Зона**: ru-central1-a
- **Назначение**: Kubernetes pods

#### Service CIDR Reservation
- **ID**: e9blhg7thbsrpg6lncaq
- **CIDR**: 10.2.0.0/16
- **Зона**: ru-central1-a
- **Назначение**: Kubernetes services

### Подсети других сетей

#### qolio-widget-dev2 подсети
- **ru-central1-a**: 10.128.0.0/24 (e9bmgjl375v9k0vm4rgi)
- **ru-central1-b**: 10.129.0.0/24 (e2l2rdrckghopqvqbfsr)
- **ru-central1-d**: 10.130.0.0/24 (fl8rgro0vn1fk9ri4brj)

#### widget-amo подсеть
- **ru-central1-d**: 10.0.0.0/16 (fl80g9ba4j7u23l53rcq)

#### test-network подсеть
- **ru-central1-a**: 192.168.1.0/24 (e9bj2qumicmue908abg1)

## Анализ сетевой архитектуры

### Проблемы
⚠️ **Плоская сетевая архитектура** - отсутствует разделение на публичную/приватную зоны

⚠️ **Перекрытие адресного пространства** - несколько сетей используют 10.0.0.0/16

⚠️ **Отсутствие NAT Gateway** - все VM с внешними IP

### Рекомендации

#### Краткосрочные
1. Настроить Security Groups
2. Убрать внешние IP с worker nodes
3. Создать NAT Gateway для исходящего трафика

#### Долгосрочные
1. Реорганизовать сетевую архитектуру:
   ```
   prod-dealapp-vpc:
   ├── public-subnet (192.168.1.0/24) - ALB, NAT Gateway
   ├── private-k8s-subnet (192.168.2.0/24) - K8s nodes
   ├── private-db-subnet (192.168.3.0/24) - Databases
   └── management-subnet (192.168.4.0/24) - Bastion hosts
   ```

2. Внедрить централизованную сетевую политику
3. Настроить мониторинг сетевого трафика
