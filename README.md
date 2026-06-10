# Notification Service

Микросервис массовой рассылки уведомлений (SMS / Email) с приоритезацией трафика,
гарантией доставки, идемпотентностью и детализацией статусов.

Построен на **Laravel 13 / PHP 8.4**, очередь — **RabbitMQ** (через штатную систему
очередей Laravel), хранилище — **PostgreSQL**, дедубликация/кэш — **Redis**.
Внешние шлюзы провайдеров реализованы мок-классами.

---

## Содержание
- [Стек](#стек)
- [Быстрый старт](#быстрый-старт)
- [Порты](#порты)
- [API](#api)
- [Очередь, воркер и надёжность](#очередь-воркер-и-надёжность)
- [Переменные окружения](#переменные-окружения)
- [Тесты](#тесты)
- [Архитектурные решения](#архитектурные-решения)
- [Структура проекта](#структура-проекта)

---

## Стек

| Компонент | Технология |
|-----------|------------|
| Язык / фреймворк | PHP 8.4, Laravel 13 |
| База данных | PostgreSQL 17 |
| Брокер сообщений | RabbitMQ 3.13 (`vladimir-yuldashev/laravel-queue-rabbitmq`) |
| Кэш / dedup | Redis 7 |
| Веб-сервер | Nginx + PHP-FPM |

---

## Быстрый старт

Требуется только **Docker** (с Docker Compose).

```bash
# 1. Подготовить .env (значения по умолчанию уже настроены под docker-стек)
cp .env.example .env

# 2. Поднять весь стек одной командой
docker compose up -d --build
```

Что произойдёт автоматически при старте:
- соберётся образ приложения (PHP 8.4 + расширения), поднимутся PostgreSQL, RabbitMQ, Redis;
- контейнер `app` дождётся БД, сгенерирует `APP_KEY` и применит миграции;
- контейнер `worker` начнёт разбирать очереди уведомлений.

Проверка готовности:

```bash
curl http://localhost:8080/up           # health-check → 200
open http://localhost:15672             # RabbitMQ UI (guest / guest)
```

> На чистом клоне `APP_KEY` создаётся автоматически при первом `docker compose up`.

Остановка / полная очистка:

```bash
docker compose down          # остановить
docker compose down -v       # остановить и удалить тома (БД, очереди)
```

---

## Порты

| Сервис | Внутри сети | На хосте | Настройка |
|--------|-------------|----------|-----------|
| Приложение (Nginx) | 80 | 8080 | `APP_PORT` |
| PostgreSQL | 5432 | 5432 | `DB_PORT_HOST` |
| RabbitMQ (AMQP) | 5672 | 5672 | `RABBITMQ_PORT_HOST` |
| RabbitMQ (UI) | 15672 | 15672 | `RABBITMQ_UI_PORT` |
| Redis | 6379 | 6379 | `REDIS_PORT_HOST` |

Базовый URL API: `http://localhost:8080/api`.

---

## API

### 1. Массовая рассылка

```
POST /api/notifications/bulk
```

Тело запроса:

| Поле | Тип | Обяз. | Описание |
|------|-----|:----:|----------|
| `channel` | string | да | `sms` или `email` |
| `message` | string | да | текст сообщения (до 2000 символов) |
| `recipients` | string[] | да | список получателей (1..10000) |
| `priority` | string | нет | `transactional` (вне очереди) или `marketing` (по умолчанию) |

Заголовок `Idempotency-Key` (необязательный, но рекомендуемый) защищает от повторной
отправки при ретраях запроса.

Пример:

```bash
curl -X POST http://localhost:8080/api/notifications/bulk \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Idempotency-Key: 7f1c-2025-0001" \
  -d '{
    "channel": "email",
    "message": "Ваш код подтверждения: 4242",
    "priority": "transactional",
    "recipients": ["user1@example.com", "user2@example.com"]
  }'
```

Ответ `202 Accepted`:

```json
{ "total": 2, "accepted": 2, "duplicates": 0, "notification_ids": [1, 2] }
```

Повтор с тем же `Idempotency-Key` вернёт `200 OK` без создания дублей:

```json
{ "idempotent_replay": true, "total": 2, "accepted": 2, "duplicates": 0, "notification_ids": [1, 2] }
```

Ошибка валидации — `422` с полем `errors`.

### 2. Статусы доставки по подписчику

```
GET /api/subscribers/{recipient}/notifications
```

Параметры запроса (необязательные): `status` (`queued|sent|delivered|failed`),
`channel` (`sms|email`), `per_page` (1..100, по умолчанию 20).

```bash
curl "http://localhost:8080/api/subscribers/user1@example.com/notifications?status=delivered&per_page=20" \
  -H "Accept: application/json"
```

Ответ `200 OK` (пагинированная коллекция):

```json
{
  "data": [
    {
      "id": 1,
      "channel": "email",
      "recipient": "user1@example.com",
      "message": "Ваш код подтверждения: 4242",
      "priority": "transactional",
      "status": "delivered",
      "attempts": 1,
      "provider_response": { "provider": "email", "code": "ok" },
      "created_at": "2026-06-10T12:00:00+00:00",
      "sent_at": "2026-06-10T12:00:01+00:00",
      "delivered_at": "2026-06-10T12:00:01+00:00",
      "failed_at": null
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 1 }
}
```

### Статусы доставки

| Статус | Значение |
|--------|----------|
| `queued` | принято, ожидает отправки |
| `sent` | передано шлюзу провайдера |
| `delivered` | доставка подтверждена провайдером |
| `failed` | ошибка доставки (неверный адрес / исчерпаны попытки) |

Готовые запросы для ручной проверки — в файле [`requests.http`](./requests.http).

---

## Очередь, воркер и надёжность

Отправка каждого уведомления — это job `App\Jobs\SendNotificationJob`, поставленный
в очередь RabbitMQ в зависимости от приоритета:

- `transactional` → очередь `notifications.high`
- `marketing` → очередь `notifications.low`

Воркер (`docker compose` сервис `worker`) запускает:

```bash
php artisan queue:work rabbitmq --queue=notifications.high,notifications.low --tries=3
```

Порядок очередей задаёт приоритет: `high` всегда вычитывается раньше `low`.

**Надёжность:**
- **Персистентность** — durable-очереди и persistent-сообщения переживают рестарт RabbitMQ.
- **At-least-once** — сообщение подтверждается (ack) только после успешной обработки.
- **Retry с backoff** — временная недоступность шлюза приводит к повтору с экспоненциальной
  задержкой (`NOTIFICATIONS_RETRY_DELAYS`, по умолчанию 5с, 15с).
- **Dead-letter** — после исчерпания `NOTIFICATIONS_MAX_ATTEMPTS` попыток уведомление
  получает статус `failed`, а job попадает в штатную таблицу `failed_jobs`.
- **Exactly-once на уровне бизнес-логики** — при обработке уведомление блокируется
  (`lockForUpdate`); повторная доставка уже завершённого сообщения пропускается без
  повторной отправки.
- **Идемпотентность приёма** — `Idempotency-Key` (Redis) + детерминированный
  `idempotency_key` под уникальным индексом PostgreSQL.

Полезные команды:

```bash
# Масштабировать воркеры
docker compose up -d --scale worker=3

# Посмотреть упавшие задачи и повторить их
docker compose exec app php artisan queue:failed
docker compose exec app php artisan queue:retry all
```

---

## Переменные окружения

| Переменная | По умолчанию | Описание |
|------------|--------------|----------|
| `APP_PORT` | `8080` | порт приложения на хосте |
| `QUEUE_CONNECTION` | `rabbitmq` | драйвер очереди |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | `notifications` / `notifications` / `secret` | доступ к PostgreSQL |
| `RABBITMQ_USER` / `RABBITMQ_PASSWORD` / `RABBITMQ_VHOST` | `guest` / `guest` / `/` | доступ к RabbitMQ |
| `REDIS_HOST` | `redis` | хост Redis |
| `NOTIFICATIONS_MAX_ATTEMPTS` | `3` | число попыток отправки |
| `NOTIFICATIONS_RETRY_DELAYS` | `5,15` | задержки backoff между повторами (сек) |

Полный список — в [`.env.example`](./.env.example).

---

## Тесты

Тесты используют **отдельную БД** `notifications_test` и **отдельный vhost** `/test`
(чтобы рабочий воркер не перехватывал тестовые сообщения).

Разовая подготовка тестового окружения:

```bash
docker compose exec postgres psql -U notifications -d notifications -c "CREATE DATABASE notifications_test;"
docker compose exec rabbitmq rabbitmqctl add_vhost /test
docker compose exec rabbitmq rabbitmqctl set_permissions -p /test guest ".*" ".*" ".*"
```

Запуск:

```bash
docker compose exec app php artisan test
```

Покрытие: unit (приоритеты/статусы), feature (API рассылки и статусов, логика job),
интеграционные (полная цепочка `dispatch → queue:work → мок-шлюз → статус в БД`,
приоритезация, идемпотентность) — на реальных PostgreSQL и RabbitMQ.

---

## Архитектурные решения

- **Нативная очередь Laravel** вместо самописного транспорта — задача отправки
  оформлена как job, повторы/таймауты/DLQ обеспечивает фреймворк
  (`vladimir-yuldashev/laravel-queue-rabbitmq`).
- **Приоритезация раздельными очередями** (`high`/`low`) и порядком их чтения воркером —
  надёжнее и нагляднее priority-queue.
- **Двухуровневая идемпотентность приёма** — Redis (быстрый отказ от дублей запроса) +
  уникальный индекс в PostgreSQL (финальный барьер от гонок).
- **Exactly-once на уровне бизнес-логики** = at-least-once транспорта + идемпотентный
  обработчик (блокировка строки и пропуск терминальных статусов).
- **Мок-шлюзы** с детерминированным поведением по получателю — воспроизводимые тесты.

---

## Структура проекта

```
app/
├── Enums/                       — Channel, Status, Priority, GatewayOutcome
├── Exceptions/                  — TemporaryGatewayException
├── Http/
│   ├── Controllers/             — NotificationController, SubscriberNotificationController
│   ├── Requests/                — валидация запросов
│   └── Resources/               — NotificationResource
├── Jobs/                        — SendNotificationJob (обработка отправки)
├── Messaging/Gateways/          — мок-шлюзы SMS/Email + GatewayManager
├── Models/                      — Notification
└── Services/                    — BulkNotificationService (приём рассылки)

.docker/                         — Dockerfile, конфиги php/nginx, entrypoint
config/                          — queue.php (rabbitmq), notifications.php
tests/                           — Unit, Feature, Integration
docker-compose.yml               — app, nginx, worker, postgres, rabbitmq, redis
```
