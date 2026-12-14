# Fitness Club — backend

Серверная часть проекта фитнес-клуба (вариант 7): клиенты, абонементы и тренировки.
Приложение построено на **Laravel 13** и **Filament 5**, база данных — **MySQL 8**.
Фронтенд и дизайн выполняются отдельной командой; этот репозиторий предоставляет
административную панель и JSON API.

## Что уже реализовано

- модели предметной области `Client`, `Membership`, `Training` и связующая модель `ClientTraining`;
- миграции, фабрики и демонстрационные данные;
- админ-панель Filament (`/admin`): разделы клиентов, абонементов, тренировок и записей;
- бизнес-правила записи на тренировку на уровне сервиса `EnrollmentService`;
- JSON API для фронтенда (`/api`);
- автоматические тесты бизнес-правил, API и админ-панели.

## Предметная область

| Сущность | Модель | Таблица | Назначение |
|---|---|---|---|
| Клиент | `Client` | `clients` | карточка посетителя клуба |
| Абонемент | `Membership` | `memberships` | период действия и остаток посещений |
| Тренировка | `Training` | `trainings` | групповое занятие, тренер, вместимость |
| Запись | `ClientTraining` | `client_trainings` | связь клиента и тренировки (многие ко многим) |

Правила именования моделей: имя в единственном числе, с заглавной буквы, без
завершающей `s` (`Client`, `Membership`, `Training`). Таблицы базы данных, наоборот,
имеют окончание `s` (`clients`, `memberships`, `trainings`), связующая таблица —
`client_trainings`. Все имена соответствуют соглашению Laravel, поэтому свойство
`$table` в моделях не переопределяется.

### Бизнес-правила

1. Записаться на тренировку можно только с абонементом, который действует на дату
   тренировки и в котором остались посещения.
2. Нельзя записаться с истёкшим абонементом или абонементом другого клиента.
3. Нельзя записаться на тренировку, которая уже началась.
4. Количество записей не может превышать вместимость тренировки.
5. Один клиент не может быть записан на одну тренировку дважды.
6. Абонементы одного клиента не могут пересекаться по датам.
7. При записи посещение резервируется, при отмене записи — возвращается.

## Информация по установке

Требования: PHP 8.3+, Composer 2, MySQL 8 (в составе Laragon), расширения PHP
`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`.

```bash
git clone https://github.com/arseni409/Fitness-Club.git
cd Fitness-Club
composer install
cp .env.example .env
php artisan key:generate
```

Создайте базу данных `fitness_club` (например, через HeidiSQL в Laragon) и проверьте
параметры подключения в `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fitness_club
DB_USERNAME=root
DB_PASSWORD=
```

Затем выполните миграции с демонстрационными данными и подготовьте хранилище:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan filament:assets
php artisan optimize:clear
php artisan serve
```

Приложение будет доступно по адресу http://localhost:8000.

### Административная панель

- Адрес: http://localhost:8000/admin
- Логин: `admin@fitness-club.test`
- Пароль: `password`

Учётная запись создаётся сидером. Дополнительного администратора можно добавить
командой:

```bash
php artisan make:filament-user
```

Разделы панели: **Клиенты** (с абонементами), **Абонементы**, **Тренировки**
(с действием «Записать клиента»), **Записи на тренировки**. На главной странице
выводятся сводные показатели клуба.

## API

Базовый адрес: `http://localhost:8000/api`. Подробное описание маршрутов, полей и
кодов ошибок — в [`docs/contract.md`](docs/contract.md).

| Метод | Маршрут | Назначение |
|---|---|---|
| GET | `/api/clients` | список клиентов (поиск, пагинация) |
| GET | `/api/clients/{client}` | карточка клиента с абонементами и записями |
| GET | `/api/clients/{client}/memberships` | абонементы клиента |
| GET | `/api/clients/{client}/enrollments` | записи клиента |
| GET | `/api/trainings?upcoming=1` | расписание тренировок |
| GET | `/api/trainings/{training}` | карточка тренировки |
| GET | `/api/trainings/{training}/enrollments` | участники тренировки |
| POST | `/api/trainings/{training}/enrollments` | записать клиента |
| DELETE | `/api/enrollments/{enrollment}` | отменить запись |

Пример записи на тренировку:

```bash
curl -X POST http://localhost:8000/api/trainings/1/enrollments \
  -H "Content-Type: application/json" \
  -d '{"client_id": 1}'
```

При нарушении правила API возвращает `409 Conflict` и код ошибки, например
`MEMBERSHIP_EXPIRED`.

## Тесты

```bash
php artisan test
```

Покрыты: правила записи, отмена записи с возвратом посещения, пересечение
абонементов, ответы API и открытие разделов админ-панели.

## Структура проекта

```
app/
├── Enums/MembershipType.php          # типы абонементов
├── Exceptions/EnrollmentDenied.php   # ошибки бизнес-правил
├── Filament/Resources/               # разделы админ-панели
├── Filament/Widgets/                 # сводка на главной
├── Http/Controllers/Api/             # JSON API
├── Http/Requests/Api/                # валидация запросов
├── Http/Resources/                   # представление данных API
├── Models/                           # Client, Membership, Training, ClientTraining
└── Services/EnrollmentService.php    # правила записи на тренировку
database/
├── factories/                        # фабрики для тестов и сидов
├── migrations/                       # схема базы данных
└── seeders/DatabaseSeeder.php        # демонстрационные данные
docs/
├── contract.md                       # контракт API
└── demo.md                           # сценарий демонстрации
```

## Демонстрация

Сценарий показа проекта описан в [`docs/demo.md`](docs/demo.md).
