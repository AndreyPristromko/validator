# Обзор инфраструктуры проекта Qolio

## Общая информация
- **Облако**: indicator (ID: b1gutj3o8ajhhv58llst)
- **Папка**: default (ID: b1gm2fn6dedad2b9is1d)
- **Организация**: bpfpvipnb5jr638p10dq

## Виртуальные машины (7 шт.)
| Имя | ID | Зона | Статус | Внешний IP | Внутренний IP |
|-----|----|----|--------|------------|---------------|
| cl1sfcuskk1ka71i4263-ehoq | fhm23eldav5u5vm4n21p | ru-central1-a | RUNNING | 89.169.132.3 | 192.168.2.20 |
| cl1kphfm8bbaslesi2b5-ajyf | fhm56nri5aietp0hk1m5 | ru-central1-a | RUNNING | 158.160.58.32 | 192.168.2.17 |
| cl1sfcuskk1ka71i4263-agib | fhmepg7649pmffgfskki | ru-central1-a | RUNNING | 51.250.11.244 | 192.168.2.34 |
| cl1komao1o4jt1fpvlfg-ojet | fhmm0ng7kld1vd9rg3vi | ru-central1-a | RUNNING | 46.21.245.173 | 192.168.2.48 |
| cl10vgr7ot789urhtcur-okud | fhmorlut3h555f3d970h | ru-central1-a | RUNNING | 158.160.44.28 | 192.168.2.19 |
| cl1sfcuskk1ka71i4263-amop | fhmp5um80nm1bl9qsgmd | ru-central1-a | RUNNING | 51.250.94.197 | 192.168.2.22 |
| cl1komao1o4jt1fpvlfg-eryg | fhmrib8ivs5fsqflsonb | ru-central1-a | RUNNING | 46.21.246.195 | 192.168.2.7 |

## Kubernetes кластер
- **Название**: prod-dealapp-k8s
- **ID**: catt1tvoh26qsi091v77
- **Версия**: 1.28
- **Статус**: RUNNING / HEALTHY
- **Внешний endpoint**: https://84.201.134.205
- **Внутренний endpoint**: https://192.168.2.33
- **Зона**: ru-central1-a

### Группы узлов
1. **prod-dealapp-k8s-node-medium** (3 узла)
   - ID: cat3icjhq49a5qnb9gsp
   - Instance Group: cl1sfcuskk1ka71i4263
   
2. **devstageprod** (2 узла)
   - ID: cat8id7hdhaei112o69s
   - Instance Group: cl1komao1o4jt1fpvlfg

## Сетевая инфраструктура

### VPC сети
- prod-dealapp-vpc (enpa4l6981k5o9vd77tq)
- test-network (enpahlum29b92a65p0vc)
- qolio-widget-dev2 (enpiqjb57bm3362i5tri)
- widger-amo (enpvpbef4snf2d7hflki)

### Основные подсети
- main-subnet: 192.168.2.0/24 (ru-central1-a)
- helpers: 10.3.0.0/16 (ru-central1-c)
- d-zone: 10.0.0.0/16 (ru-central1-d)
- K8s pod CIDR: 10.1.0.0/16
- K8s service CIDR: 10.2.0.0/16

## Application Load Balancer
- widget-amo-loadb-prod (ds76kot1q1p0m8fsm334) - 2 listener
- widget-amo-loadb-dev (ds7cr5t6jf4cdigbv755) - 2 listener

## Базы данных (PostgreSQL)
- dev-dealapp (c9q04fqh7aju5ib6p37n) - RUNNING
- restored-prod-dealapp (c9qeg27t2onjngrrp3d2) - RUNNING

## Object Storage (S3 бакеты)
- prod-dealapp-uploads
- prod-dealapp-avatars
- prod-dealapp-attachments
- alpha-analytics-production (COLD storage)
- qolio (50GB)
- prod-public-images (1GB)
- testb112233 (50GB)
- qolio-speechkit (50GB)

## Container Registry
- prod-dealapp-registry (crpm1ruq6f8od7n35gkr)

## API Gateway
- amocrm-call-hook-gateway (d5d6uhnskn3cmrpc75hp)
- qolio-ai-validator-gateway (d5d8oqh5ftft7qrje6vv)
- amocrm-call-hook-gateway-test (d5dog6q2tdda1qvql5l1)
- qolio-ai-gateway (d5duudu332ka33c4q3vn)

## Cloud Functions
- send-amo-calls-hooks-to-db
- test-php
- api-gateway-authorizer
- test-node
- opensearch-clean-memory
- send-amo-calls-hooks-to-db-test
- test-py
- send-to-db-from-datastream
- amo-hook-to-postgres

## Архитектурные особенности
1. Используется production-ready Kubernetes кластер с версией 1.28
2. Настроено автообновление и окно обслуживания (воскресенье)
3. Включено логирование мастера с аудитом
4. Используется регулярный канал обновлений
5. Разделение на dev/test/prod среды через разные группы узлов
6. Интеграция с AmoCRM через API Gateway и Cloud Functions
7. Использование Object Storage для различных типов файлов
8. Мультизональное размещение ресурсов
