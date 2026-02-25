# Виртуальные машины

## Обзор
Всего развернуто **7 виртуальных машин**, все в зоне `ru-central1-a`.

## Список виртуальных машин

### VM 1: cl1sfcuskk1ka71i4263-ehoq
- **ID**: fhm23eldav5u5vm4n21p
- **Зона**: ru-central1-a
- **Статус**: RUNNING
- **Внешний IP**: 89.169.132.3
- **Внутренний IP**: 192.168.2.20
- **Группа**: Kubernetes node group 1

### VM 2: cl1kphfm8bbaslesi2b5-ajyf
- **ID**: fhm56nri5aietp0hk1m5
- **Зона**: ru-central1-a
- **Статус**: RUNNING
- **Внешний IP**: 158.160.58.32
- **Внутренний IP**: 192.168.2.17
- **Группа**: Standalone

### VM 3: cl1sfcuskk1ka71i4263-agib
- **ID**: fhmepg7649pmffgfskki
- **Зона**: ru-central1-a
- **Статус**: RUNNING
- **Внешний IP**: 51.250.11.244
- **Внутренний IP**: 192.168.2.34
- **Группа**: Kubernetes node group 1

### VM 4: cl1komao1o4jt1fpvlfg-ojet
- **ID**: fhmm0ng7kld1vd9rg3vi
- **Зона**: ru-central1-a
- **Статус**: RUNNING
- **Внешний IP**: 46.21.245.173
- **Внутренний IP**: 192.168.2.48
- **Группа**: Kubernetes node group 2

### VM 5: cl10vgr7ot789urhtcur-okud
- **ID**: fhmorlut3h555f3d970h
- **Зона**: ru-central1-a
- **Статус**: RUNNING
- **Внешний IP**: 158.160.44.28
- **Внутренний IP**: 192.168.2.19
- **Группа**: Standalone

### VM 6: cl1sfcuskk1ka71i4263-amop
- **ID**: fhmp5um80nm1bl9qsgmd
- **Зона**: ru-central1-a
- **Статус**: RUNNING
- **Внешний IP**: 51.250.94.197
- **Внутренний IP**: 192.168.2.22
- **Группа**: Kubernetes node group 1

### VM 7: cl1komao1o4jt1fpvlfg-eryg
- **ID**: fhmrib8ivs5fsqflsonb
- **Зона**: ru-central1-a
- **Статус**: RUNNING
- **Внешний IP**: 46.21.246.195
- **Внутренний IP**: 192.168.2.7
- **Группа**: Kubernetes node group 2

## Анализ размещения

### По группам
- **Kubernetes node group 1**: 3 VM (cl1sfcuskk1ka71i4263)
- **Kubernetes node group 2**: 2 VM (cl1komao1o4jt1fpvlfg)
- **Standalone**: 2 VM

### Проблемы безопасности
⚠️ **Все VM имеют внешние IP адреса** - потенциальная угроза безопасности

### Рекомендации
1. Убрать внешние IP с worker nodes Kubernetes
2. Использовать NAT Gateway для исходящего трафика
3. Настроить Security Groups с минимальными правилами
4. Рассмотреть размещение в разных зонах для отказоустойчивости
