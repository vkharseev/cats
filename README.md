# Cat Registry

MVP справочника кошек: админ-панель на Filament и API на Laravel Sanctum.

Стек: Laravel 13, PHP 8.5, MySQL 8, Redis, Filament 5, Tailwind CSS 4 + Vite, Sanctum.

## Возможности

- Список кошек с фильтрами по полу и возрасту (0..25), 25 строк на страницу в панели.
- В списке видны имя матери и до трёх имён отцов; если отцов больше — `[... ещё N]`.
- Создание кошки: имя, пол, возраст, режим «родители известны».
- Если родители известны — мать обязательна (только female), отцы опциональны (только male).
- Редактирование и удаление кошки — в панели и через API.
- API: авторизация по email/паролю, список с фильтрами, создание, обновление и удаление кошки.

## Архитектура

Домен лежит в `app/Domains/Cat`:

```
app/Domains/Cat/
├── Contracts/         CatsInterface, CatIndex/Store/Update/DestroyInterface
├── Controllers/       Api/DestroyCatController, IndexCatsController,
│                      LoginController, StoreCatController, UpdateCatController
├── DTO/               CatFilterDTO, CatResponseDTO, CreateCatDTO,
│                      LoginResponseDTO, UpdateCatDTO
├── Enums/Sex.php      1 = male, 2 = female
├── Filament/          CatResource, Pages, Schemas, Tables
├── Migrations/        cats, cat_fathers
├── Models/Cat.php     mother(), children(), fathers(), offspringAsFather()
├── Providers/         ServiceProvider, Filament/AdminPanelProvider
├── Repositories/      CatRepository (запросы, фильтры, опции селектов)
├── Requests/          Api/IndexCatsRequest, Api/LoginRequest,
│                      Api/StoreCatRequest, Api/UpdateCatRequest,
│                      StoreCatRequest, Concerns
├── Resources/         CatResource (API Resource)
├── Routes/            api.php
└── Services/          CatService
```

Провайдеры:

- `App\Providers\DatabaseServiceProvider` подключает `Migrations/` доменов, чей `Providers/ServiceProvider` зарегистрирован в `bootstrap/providers.php`.
- `App\Providers\RouteServiceProvider` подключает доменные `Routes/api.php` (префикс `api/v1`, middleware `api` + `throttle:api`) и `Routes/web.php` (middleware `web`).
- `App\Domains\Cat\Providers\ServiceProvider` — маркер регистрации домена; контракты привязаны к `CatService` атрибутом `#[Bind]`.

## Локальное развёртывание

Требования: Docker, PHP 8.5+ с Composer, Node.js 20+ с npm (для сборки фронтенда).

```bash
cp .env.example .env
composer install
npm install
npm run build
docker compose up -d --build
docker exec cats_app php artisan key:generate
docker exec cats_app php artisan migrate --seed
```

Приложение: `http://localhost:1400`, health-check: `http://localhost:1400/up`.

Через Laravel Sail (сервис `cats_php` указан в `.env` через `APP_SERVICE`):

```bash
composer install
npm install
npm run build
./vendor/bin/sail up -d --build
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
```

Если `sail` пишет `service "laravel.test" is not running`, проверьте, что в `.env` есть `APP_SERVICE=cats_php` и контейнеры подняты.

Полезные команды:

```bash
./vendor/bin/sail ps                 # статус контейнеров
./vendor/bin/sail logs -f cats_php   # логи PHP
./vendor/bin/sail artisan migrate:fresh --seed  # сброс БД (удаляет данные)
```

Если порт `1400` занят, измените маппинг в `docker-compose.yml` и `APP_URL` в `.env`.

## Доступ

### Админ-панель

- Вход: `http://localhost:1400/backend/login`
- Панель: `http://localhost:1400/backend`
- Email: `admin@example.com`
- Пароль: значение `ADMIN_PASSWORD` из `.env` (по умолчанию `password`)

Пользователь `client` не имеет доступа к панели (403).

### API-токен

Токен выдаётся методом `POST /api/v1/login` или сидером:

```bash
./vendor/bin/sail artisan db:seed --class=ClientSeeder
# Client API token: 1|...
```

Повторный запуск `ClientSeeder` инвалидирует прежний токен клиента.

## API

Базовый URL: `http://localhost:1400/api/v1`.

Все методы, кроме `login`, требуют заголовок:

```http
Authorization: Bearer <token>
Accept: application/json
```

| Метод | Путь | Авторизация | Назначение |
|---|---|---|---|
| `POST` | `/login` | нет | Получить Sanctum-токен |
| `GET` | `/cats` | Bearer | Список кошек с фильтрами |
| `POST` | `/cats` | Bearer | Создать кошку |
| `PUT` | `/cats/{id}/update` | Bearer | Обновить кошку |
| `DELETE` | `/cats/{id}` | Bearer | Удалить кошку |

### POST /login

```bash
curl -i -X POST http://localhost:1400/api/v1/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"<ADMIN_PASSWORD>"}'
```

Успех — `200 OK`:

```json
{
  "status": true,
  "data": {
    "token": "1|..."
  }
}
```

Неверный email или пароль — `401 Unauthorized`:

```json
{
  "status": false,
  "data": {
    "token": ""
  }
}
```

### GET /cats

Поддерживаемые query-параметры:

- `sex` — `1` (male) или `2` (female);
- `age_from`, `age_to` — целые `0..25`, причём `age_from <= age_to`;
- без параметров возвращаются все кошки; пагинации в API пока нет — возвращаются все совпадения.

```bash
curl -i "http://localhost:1400/api/v1/cats?sex=2" \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json"
```

Пример ответа на текущих данных БД (`Ася` и `Маша`):

```json
{
  "status": true,
  "data": [
    {
      "id": 2,
      "name": "Ася",
      "sex": 2,
      "age": 6,
      "mother": null,
      "fathers": []
    },
    {
      "id": 3,
      "name": "Маша",
      "sex": 2,
      "age": 0,
      "mother": {
        "id": 2,
        "name": "Ася",
        "sex": 2,
        "age": 6
      },
      "fathers": [
        {
          "id": 1,
          "name": "Миша",
          "sex": 1,
          "age": 3
        },
        {
          "id": 4,
          "name": "Черный",
          "sex": 1,
          "age": 4
        }
      ]
    }
  ]
}
```

`GET /api/v1/cats?age_from=0&age_to=4` вернёт Мишу, Машу и Чёрного, но не Асю (ей 6 лет).

### POST /cats

```bash
curl -i -X POST http://localhost:1400/api/v1/cats \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Мурка",
    "sex": 2,
    "age": 0,
    "has_parents": true,
    "mother_id": 2,
    "father_ids": [1, 4]
  }'
```

Успех — `201 Created`. Пример ответа (id зависит от текущего состояния БД; при данных выше это будет `id = 5`):

```json
{
  "status": true,
  "data": {
    "id": 5,
    "name": "Мурка",
    "sex": 2,
    "age": 0,
    "mother": {
      "id": 2,
      "name": "Ася",
      "sex": 2,
      "age": 6
    },
    "fathers": [
      {
        "id": 1,
        "name": "Миша",
        "sex": 1,
        "age": 3
      },
      {
        "id": 4,
        "name": "Черный",
        "sex": 1,
        "age": 4
      }
    ]
  }
}
```

### PUT /cats/{id}/update

`PUT` передаёт полное состояние кошки, поэтому обязательны те же поля, что и при создании.

```bash
curl -i -X PUT http://localhost:1400/api/v1/cats/4/update \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Черный",
    "sex": 1,
    "age": 4,
    "has_parents": false
  }'
```

Успех — `200 OK`, данные из текущей БД:

```json
{
  "status": true,
  "data": {
    "id": 4,
    "name": "Черный",
    "sex": 1,
    "age": 4,
    "mother": null,
    "fathers": []
  }
}
```

Несуществующий id — `404 Not Found`.

### DELETE /cats/{id}

```bash
curl -i -X DELETE http://localhost:1400/api/v1/cats/4 \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json"
```

Успех — `204 No Content` с пустым телом: в отличие от остальных методов, конверт
`{status, data}` не возвращается. Несуществующий id — `404 Not Found`.

При удалении матери у её потомков `mother_id` становится `null`, а записи
`cat_fathers` с удалённой кошкой удаляются каскадно. Сами потомки остаются
в справочнике.

### Поля создания/обновления

| Поле | Обязательно | Описание |
|---|---|---|
| `name` | да | кличка, до 255 символов |
| `sex` | да | `1` — male, `2` — female |
| `age` | да | целое 0..25 |
| `has_parents` | да | `true` — родители известны, `false` — нет; для кошки с уже сохранёнными родителями `false` отклоняется (`422`) |
| `mother_id` | если `has_parents` | id кошки female не младше `CAT_PARENT_MIN_AGE` |
| `father_ids` | нет | массив id котов male не младше `CAT_PARENT_MIN_AGE` |

### Ошибки

- `401` — нет или невалидный Bearer-токен; для `POST /login` — неверные email/пароль (`status: false`);
- `404` — неизвестный id в `PUT /cats/{id}/update` или `DELETE /cats/{id}`;
- `422` — ошибка валидации (стандартный ответ Laravel `{message, errors}`).

## Бизнес-правила

- `Sex`: `1 = male`, `2 = female`.
- Если родители известны, у кошки ровно одна мать (`cats.mother_id`) и любое число возможных отцов (`cat_fathers`).
- Мать обязательна, если родители известны; отцы опциональны.
- При редактировании `has_parents` вычисляется из данных: `true`, если задана мать или хотя бы один отец; иначе `false`.
- Если у кошки уже сохранены мать или отцы, пометить родителей неизвестными (`has_parents = false`) нельзя — возвращается ошибка, данные не меняются. В форме редактирования у такой кошки radio «Родители известны?» скрыт, а блок родителей показан всегда.
- Мать должна быть `female`, отцы — `male`; возраст родителей не меньше `CAT_PARENT_MIN_AGE` (по умолчанию 1).
- В селектах матери/отцов показываются только подходящие по полу и возрасту кошки.
- Кошка не может быть родителем самой себе; мать не может одновременно быть отцом.
- Нельзя создать цикл родословной: выбранный родитель не может быть потомком редактируемой кошки (проверяется по всей цепочке предков).
- Возраст родителя должен быть больше возраста любого его потомка минимум на `CAT_PARENT_MIN_AGE` (по умолчанию 1 год); проверяется и при правке возраста родителя, и при выборе родителей или изменении возраста потомка.
- Кошка, уже указанная родителем, не может «помолодеть» ниже `CAT_PARENT_MIN_AGE`.
- Пол нельзя сменить, если кошка уже мать (есть котята) или уже указана отцом.
- Удаление доступно в панели и API. Потомки удалённой кошки остаются: у них обнуляется `mother_id`, связи `cat_fathers` удаляются каскадно.
- Проверка циклов выполняется перед записью (check-then-write): одновременные правки теоретически могут её обойти, для админского справочника это приемлемо.

## Тесты и статический анализ

Тесты используют SQLite `:memory:` и `RefreshDatabase`, поэтому dev-БД не затрагивается.

```bash
# Полный набор
./vendor/bin/sail artisan test --compact

# Один файл / один тест
./vendor/bin/sail artisan test --compact tests/Feature/ApiLoginTest.php
./vendor/bin/sail artisan test --compact --filter=test_login_returns_a_sanctum_token

# PHPStan level 5 (larastan, конфиг phpstan.neon)
./vendor/bin/sail php ./vendor/bin/phpstan analyse -c phpstan.neon --no-progress --memory-limit=1G

# Pint
./vendor/bin/sail php ./vendor/bin/pint --format agent
```

Текущий набор: **86 тестов, 455 assertions**. Покрыты авторизация, доступ к панели, CRUD (включая удаление), фильтры/пагинация, правила родителей, циклы родословной, возраст родителей, смена пола и API.

## Переменные окружения

| Переменная | Назначение | По умолчанию |
|---|---|---|
| `APP_SERVICE` | имя сервиса для Sail | `cats_php` |
| `APP_URL` | базовый URL приложения | `http://localhost:1400` |
| `ADMIN_PASSWORD` | пароль сидируемого администратора | `password` |
| `CAT_PARENT_MIN_AGE` | минимальный возраст родителя | `1` |
| `API_RATE_LIMIT_PER_MINUTE` | лимит API-запросов с IP в минуту | `100` |
| `DB_*` | параметры MySQL | значения из `.env.example` |
