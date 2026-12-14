# Контракт API — Fitness Club

Базовый адрес: `http://localhost:8000/api`
Формат данных: JSON (`Content-Type: application/json`, UTF-8).
Аутентификация: для публичных маршрутов не требуется.

## Сущности

### Клиент (Client)

| Поле | Тип | Описание |
|---|---|---|
| `id` | integer | идентификатор |
| `full_name` | string | фамилия, имя и отчество |
| `last_name`, `first_name`, `middle_name` | string | части имени |
| `phone` | string | телефон, уникальный |
| `email` | string | почта, уникальная |
| `birth_date` | date (`Y-m-d`) \| null | дата рождения |
| `notes` | string \| null | заметки администратора |
| `memberships_count` | integer | количество абонементов (в списке) |
| `active_membership` | object \| null | действующий абонемент |
| `memberships` | array | абонементы (в карточке) |
| `enrollments` | array | записи на тренировки (в карточке) |

### Абонемент (Membership)

| Поле | Тип | Описание |
|---|---|---|
| `id` | integer | идентификатор |
| `client_id` | integer | владелец абонемента |
| `type` | object | `{ "value": "single" \| "monthly" \| "yearly", "label": "..." }` |
| `starts_at`, `ends_at` | date (`Y-m-d`) | период действия |
| `price` | number | стоимость |
| `visits_total` | integer | куплено посещений |
| `visits_left` | integer | осталось посещений |
| `is_active` | boolean | действует сегодня и есть посещения |
| `is_expired` | boolean | срок закончился |
| `status` | string | `Действует`, `Истёк`, `Ожидает начала`, `Посещения закончились` |

### Тренировка (Training)

| Поле | Тип | Описание |
|---|---|---|
| `id` | integer | идентификатор |
| `title` | string | название |
| `trainer_name` | string | тренер |
| `starts_at`, `ends_at` | datetime (ISO 8601) | начало и окончание |
| `duration_minutes` | integer | длительность |
| `capacity` | integer | всего мест |
| `booked_count` | integer | записано клиентов |
| `seats_left` | integer | свободных мест |
| `is_full` | boolean | мест нет |
| `is_past` | boolean | тренировка прошла |
| `hall` | string \| null | зал |
| `description` | string \| null | описание |

### Запись (ClientTraining)

| Поле | Тип | Описание |
|---|---|---|
| `id` | integer | идентификатор |
| `client_id` | integer | клиент |
| `training_id` | integer | тренировка |
| `membership_id` | integer \| null | абонемент, по которому записались |
| `attended` | boolean | посещение подтверждено |
| `client`, `training`, `membership` | object | связанные объекты (если загружены) |
| `created_at` | datetime | дата записи |

## Маршруты

### `GET /api/clients`

Параметры: `search` — поиск по фамилии, имени, телефону или почте; `page` — страница.

```json
{
  "data": [
    {
      "id": 1,
      "full_name": "Иванов Пётр Сергеевич",
      "phone": "+7 (900) 111-22-33",
      "email": "ivanov@example.com",
      "birth_date": "1990-05-14",
      "memberships_count": 1,
      "active_membership": {
        "id": 1,
        "type": { "value": "monthly", "label": "Месячный" },
        "starts_at": "2026-12-04",
        "ends_at": "2027-01-03",
        "visits_left": 7,
        "visits_total": 12,
        "is_active": true,
        "status": "Действует"
      }
    }
  ],
  "links": { "...": "..." },
  "meta": { "...": "..." }
}
```

### `GET /api/clients/{client}`

Возвращает клиента с массивами `memberships` и `enrollments`.

### `GET /api/clients/{client}/memberships`

Список абонементов клиента, новые сверху.

### `GET /api/clients/{client}/enrollments`

Записи клиента с тренировками и абонементами.

### `GET /api/trainings`

Параметры: `upcoming=1` — только будущие тренировки, `trainer` — фильтр по тренеру,
`page` — страница. Сортировка по времени начала.

### `GET /api/trainings/{training}`

Карточка тренировки с полем `booked_count` и `seats_left`.

### `GET /api/trainings/{training}/enrollments`

Список записей на тренировку.

### `POST /api/trainings/{training}/enrollments`

Тело запроса:

```json
{
  "client_id": 1,
  "membership_id": 1
}
```

`membership_id` необязателен: если не передан, сервер выбирает действующий
абонемент клиента. Ответ `201 Created`, заголовок `Location` и созданная запись:

```json
{
  "data": {
    "id": 9,
    "client_id": 1,
    "training_id": 1,
    "membership_id": 1,
    "attended": false,
    "created_at": "2026-12-14T15:00:00+00:00"
  }
}
```

Ошибки:

| HTTP | `code` | Причина |
|---|---|---|
| 422 | — | не передан или не существует `client_id` / `membership_id` |
| 409 | `MEMBERSHIP_REQUIRED` | у клиента нет абонемента |
| 409 | `MEMBERSHIP_EXPIRED` | абонемент не действует на дату тренировки |
| 409 | `MEMBERSHIP_NOT_OWNED` | абонемент принадлежит другому клиенту |
| 409 | `NO_VISITS_LEFT` | в абонементе не осталось посещений |
| 409 | `TRAINING_STARTED` | тренировка уже началась |
| 409 | `TRAINING_FULL` | нет свободных мест |
| 409 | `ALREADY_ENROLLED` | клиент уже записан на эту тренировку |
| 404 | — | тренировка не найдена |

Тело ошибки бизнес-правила:

```json
{
  "code": "MEMBERSHIP_EXPIRED",
  "message": "Абонемент не действует на дату тренировки (период: 01.10.2026 – 04.12.2026).",
  "field": "membership_id"
}
```

Поле `field` указывает, к какому полю формы относится ошибка.

### `DELETE /api/enrollments/{enrollment}`

Отменяет запись и возвращает посещение в абонемент. Ответ `204 No Content`.

## Общие коды ответа

| HTTP | Значение |
|---|---|
| 200 | успешный запрос |
| 201 | запись создана |
| 204 | удалено, тела нет |
| 404 | объект не найден |
| 409 | нарушено бизнес-правило |
| 422 | ошибка валидации входных данных |
| 500 | внутренняя ошибка сервера |

## Бизнес-правила

Правила проверяются в `App\Services\EnrollmentService` и одинаково действуют для
админ-панели и API:

1. абонемент должен принадлежать клиенту;
2. тренировка ещё не началась;
3. абонемент покрывает дату тренировки;
4. в абонементе есть свободные посещения;
5. на тренировке есть свободные места;
6. клиент ещё не записан на эту тренировку.

Дополнительно модель `Membership` не разрешает создавать абонементы с
пересекающимися датами у одного клиента и с остатком посещений больше общего
количества.
