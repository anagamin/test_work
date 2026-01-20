# Slot Booking API

API для управления бронированием слотов с поддержкой идемпотентности и защиты от оверсела.

## Установка и запуск

### 1. Установка зависимостей

```bash
composer install
```

### 2. Настройка окружения

Скопируйте файл `.env.example` в `.env` и настройте параметры подключения к базе данных:

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Запуск миграций

```bash
php artisan migrate
```

### 4. Запуск сервера разработки

```bash
php artisan serve
```

Сервер будет доступен по адресу: `http://localhost:8000`

## API Endpoints

### 1. Получение доступных слотов

```bash
GET /api/slots/availability
```

### 2. Создание холда

```bash
POST /api/slots/{id}/hold
```

**Параметры:**
- `id` - ID слота (в URL)
- `idempotency_key` - ключ идемпотентности (в теле запроса)

### 3. Подтверждение холда

```bash
POST /api/holds/{id}/confirm
```

**Параметры:**
- `id` - ID холда (в URL)

### 4. Отмена холда

```bash
DELETE /api/holds/{id}
```

**Параметры:**
- `id` - ID холда (в URL)

## Примеры curl-запросов

### 1. Получение доступных слотов

```bash
curl -X GET http://localhost:8000/api/slots/availability
```

**Пример ответа:**
```json
[
  {
    "id": 1,
    "capacity": 10,
    "remaining": 8,
    "created_at": "2026-01-20T16:00:00.000000Z",
    "updated_at": "2026-01-20T16:00:00.000000Z"
  }
]
```

### 2. Создание холда

```bash
curl -X POST http://localhost:8000/api/slots/1/hold \
  -H "Content-Type: application/json" \
  -d '{
    "idempotency_key": "unique-key-12345"
  }'
```

**Пример ответа (201 Created):**
```json
{
  "id": 1,
  "idempotency_key": "unique-key-12345",
  "slot_id": 1,
  "status": "held",
  "expires_at": "2026-01-20T16:05:00.000000Z",
  "created_at": "2026-01-20T16:00:00.000000Z",
  "updated_at": "2026-01-20T16:00:00.000000Z"
}
```

### 3. Повторный запрос с тем же ключом идемпотентности

```bash
curl -X POST http://localhost:8000/api/slots/1/hold \
  -H "Content-Type: application/json" \
  -d '{
    "idempotency_key": "unique-key-12345"
  }'
```

**Пример ответа (201 Created):**
```json
{
  "id": 1,
  "idempotency_key": "unique-key-12345",
  "slot_id": 1,
  "status": "held",
  "expires_at": "2026-01-20T16:05:00.000000Z",
  "created_at": "2026-01-20T16:00:00.000000Z",
  "updated_at": "2026-01-20T16:00:00.000000Z"
}
```

*Примечание: При повторном запросе с тем же `idempotency_key` возвращается существующий холд, новый не создается.*

### 4. Подтверждение холда

```bash
curl -X POST http://localhost:8000/api/holds/1/confirm \
  -H "Content-Type: application/json"
```

**Пример ответа (200 OK):**
```json
{
  "id": 1,
  "idempotency_key": "unique-key-12345",
  "slot_id": 1,
  "status": "confirmed",
  "expires_at": "2026-01-20T16:05:00.000000Z",
  "created_at": "2026-01-20T16:00:00.000000Z",
  "updated_at": "2026-01-20T16:01:00.000000Z"
}
```

### 5. Отмена холда

```bash
curl -X DELETE http://localhost:8000/api/holds/1 \
  -H "Content-Type: application/json"
```

**Пример ответа (200 OK):**
```json
{
  "id": 1,
  "idempotency_key": "unique-key-12345",
  "slot_id": 1,
  "status": "cancelled",
  "expires_at": "2026-01-20T16:05:00.000000Z",
  "created_at": "2026-01-20T16:00:00.000000Z",
  "updated_at": "2026-01-20T16:02:00.000000Z"
}
```

### 6. Конфликт при оверселе (создание холда)

Если слот не имеет доступной емкости (`remaining <= 0`), запрос вернет ошибку:

```bash
curl -X POST http://localhost:8000/api/slots/1/hold \
  -H "Content-Type: application/json" \
  -d '{
    "idempotency_key": "another-key-67890"
  }'
```

**Пример ответа (409 Conflict):**
```json
{
  "message": "Slot has no remaining capacity"
}
```

### 7. Конфликт при оверселе (подтверждение холда)

Если при подтверждении холда слот уже не имеет доступной емкости, запрос вернет ошибку:

```bash
curl -X POST http://localhost:8000/api/holds/2/confirm \
  -H "Content-Type: application/json"
```

**Пример ответа (409 Conflict):**
```json
{
  "message": "Slot has no remaining capacity"
}
```

*Примечание: Это может произойти, если между созданием холда и его подтверждением все доступные места были заняты другими подтвержденными холдами.*

## Статусы холда

- `held` - холд создан и активен (действителен 5 минут)
- `confirmed` - холд подтвержден, место зарезервировано
- `cancelled` - холд отменен

## Особенности

- **Идемпотентность**: Повторные запросы с тем же `idempotency_key` возвращают существующий холд
- **Защита от оверсела**: Проверка доступной емкости при создании и подтверждении холда
- **Транзакции**: Подтверждение и отмена холдов выполняются в транзакциях с блокировками для предотвращения гонок
- **Автоматическое истечение**: Холды автоматически истекают через 5 минут после создания
