# Yandex Maps Reviews SPA

## 1. Название проекта

Laravel + Vue 3 SPA для сохранения ссылки на карточку организации в Яндекс.Картах, фонового парсинга отзывов и отображения результата из локальной базы данных.

## 2. Краткое описание

Пользователь входит через Sanctum SPA auth, сохраняет URL карточки организации, после чего Laravel запускает отдельный parser job. Результат парсинга сохраняется в БД, а интерфейс читает отзывы уже из локального кэша с пагинацией.

## 3. Стек

- Laravel 12
- Laravel Sanctum
- Vue 3
- Vue Router
- Axios
- Vite
- MySQL 8.4
- Redis 7
- Queue workers через database queue
- Docker / docker compose
- Playwright для browser automation в parser layer

## 4. Что реализовано

- SPA login/logout через Sanctum
- сохранение ссылки на карточку организации Яндекс.Карт
- асинхронный парсинг через очередь
- parser layer с mock и Playwright адаптером
- сохранение рейтинга, счетчиков и отзывов в БД
- пагинация отзывов по 50 элементов
- loading/error states на фронтенде
- feature/unit tests
- dockerized локальный запуск

## 5. Демо-доступ

- Login: `test@example.com`
- Password: `password`

Пользователь создается сидом `DatabaseSeeder`.

## 6. Быстрый запуск через Docker

1. Скопируй переменные окружения:

```bash
cp .env.example .env
```

2. Подними контейнеры:

```bash
docker compose up -d --build
```

3. Инициализируй Laravel внутри контейнера `app`:

```bash
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate:fresh --seed
```

4. Проверь приложение в браузере:

- SPA через nginx: `http://localhost:8080`
- Vite dev server: `http://localhost:5173`

5. Для входа используй demo-аккаунт:

- Login: `test@example.com`
- Password: `password`

Для постоянной обработки очереди используется отдельный сервис `queue` из `docker-compose.yml`.

## 7. Команды проверки

Проверенные команды:

```bash
docker compose exec app php artisan test
docker compose exec frontend npm run build
docker compose exec app php artisan config:clear
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:clear
docker compose exec app php artisan route:cache
docker compose exec app php artisan queue:work
docker compose exec app npx playwright install chromium
```

Если нужно прогнать тесты или собрать фронтенд вручную:

```bash
docker compose exec app php artisan test
docker compose exec frontend npm run build
```

Если фронтенд собирается вне Docker, в корне проекта используется обычный `npm run build`.

Для локального frontend dev-режима:

```bash
docker compose exec frontend npm run dev -- --host 0.0.0.0
```

Если страница открывается, но виден белый экран, сначала проверь, что запущен сервис `frontend`. Именно он пишет `public/hot` и поднимает Vite dev server.

## 8. Переменные окружения

Ключевые переменные:

- `APP_URL`
- `APP_KEY`
- `APP_ENV`
- `DB_CONNECTION`
- `DB_HOST`
- `DB_PORT`
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`
- `SESSION_DRIVER`
- `SESSION_DOMAIN`
- `SANCTUM_STATEFUL_DOMAINS`
- `CACHE_STORE`
- `QUEUE_CONNECTION`
- `YANDEX_PARSER_MODE`
- `YANDEX_PARSER_TIMEOUT`
- `YANDEX_PARSER_MAX_REVIEWS`

Фактические значения по умолчанию для локального compose:

- `APP_URL=http://localhost:8080`
- `SESSION_DRIVER=database`
- `CACHE_STORE=database`
- `QUEUE_CONNECTION=database`
- `SANCTUM_STATEFUL_DOMAINS=localhost:8080,localhost:5173,127.0.0.1:8080,127.0.0.1:5173,nginx`
- `YANDEX_PARSER_MODE=mock`
- `YANDEX_PARSER_TIMEOUT=120`
- `YANDEX_PARSER_MAX_REVIEWS=700`

## 9. Auth flow

Проект использует Sanctum SPA authentication с cookie-based session flow.

Схема:

1. Браузер запрашивает `GET /sanctum/csrf-cookie`.
2. Клиент отправляет `POST /api/login`.
3. Laravel создает session и регенерирует ее после успешного входа.
4. `GET /api/user` возвращает текущего пользователя.
5. Все защищенные API идут через `auth:sanctum`.
6. `POST /api/logout` инвалидирует session и сбрасывает CSRF token.

Фронтенд не подставляет ручной `X-CSRF-TOKEN`; используется стандартный Sanctum/XSRF cookie flow.

## 10. API endpoints

`POST /api/login` доступен до авторизации, остальные endpoints защищены `auth:sanctum`.

### Auth

- `GET /sanctum/csrf-cookie`
- `POST /api/login`
- `GET /api/user`
- `POST /api/logout`

### Organization

- `GET /api/organization`
- `POST /api/organization`
- `POST /api/organization/refresh`

### Reviews

- `GET /api/organization/reviews?page=1&per_page=50`

Формат пагинированного ответа:

```json
{
  "data": [
    {
      "id": 1,
      "author": "Иван",
      "reviewed_at": "2026-06-01",
      "text": "Текст отзыва",
      "rating": 5
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 50,
    "total": 600,
    "last_page": 12
  }
}
```

## 11. Архитектура backend

- `app/Http/Controllers` оставлены тонкими и только принимают запросы
- `app/Http/Requests` отвечают за валидацию входных данных
- `app/Actions` инкапсулируют бизнес-операции сохранения и синхронизации
- `app/Jobs/ParseYandexOrganizationJob` выполняет долгий парсинг асинхронно
- `app/Services/YandexMaps` содержит parser adapter слой
- `app/DTO` переносит структуру результата между слоями
- `routes/web.php` отдает SPA entrypoint
- `routes/api.php` содержит auth и API маршруты

## 12. Архитектура frontend

- Vue 3 SPA с Vue Router
- `resources/js/app.js` монтирует приложение и подключает API layer
- `resources/js/router/index.js` управляет публичным и защищенным роутингом
- `resources/js/pages/LoginPage.vue` и `SettingsPage.vue` являются page-level компонентами
- `resources/js/components` содержит форму, summary, таблицу отзывов и пагинацию
- `resources/js/services` инкапсулирует HTTP вызовы
- UI показывает loading, empty и error states
- после сохранения URL страница опрашивает статус парсинга до `success` или `failed`

## 13. Подход к парсингу Яндекс.Карт

Отзывы Яндекс.Карт подгружаются динамически, поэтому парсинг вынесен в отдельный parser layer.

Схема работы:

1. Пользователь сохраняет ссылку на организацию.
2. Laravel валидирует URL и сохраняет организацию.
3. В очередь ставится `ParseYandexOrganizationJob`.
4. Job вызывает `YandexMapsParserInterface`.
5. В `playwright` mode Laravel запускает `parser/yandex-maps-parser.mjs` через `Process`.
6. Скрипт открывает динамически отрисованную public page в headless browser, собирает JSON и возвращает его через stdout.
7. Результат сохраняется в БД и используется UI без повторного обращения к внешнему сайту.

Парсер ожидает:

- название организации
- средний рейтинг
- количество оценок
- количество отзывов
- список отзывов с автором, датой, текстом и рейтингом

## 14. Mock mode и Playwright mode

### Mock mode

- включается через `YANDEX_PARSER_MODE=mock`
- используется по умолчанию
- возвращает детерминированные демонстрационные данные
- стабилен для локальной проверки, smoke-test и презентации

### Playwright mode

- включается через `YANDEX_PARSER_MODE=playwright`
- Laravel вызывает `parser/yandex-maps-parser.mjs`
- передача URL идет как аргумент Node-скрипта
- stdout используется только для JSON
- stderr используется для сообщений об ошибках
- exit code `1` корректно превращается в `parse_status=failed` и заполнение `parse_error`
- режим технически готов, но живые селекторы на динамически отрисованной странице Яндекс.Карт могут меняться и требуют selector maintenance

Проверка браузерного стека:

```bash
docker compose exec app npx playwright install chromium
```

## 15. Почему отзывы кэшируются в БД

- внешний парсинг дороже и медленнее локального чтения
- UI открывается быстро даже при повторном просмотре
- пагинация работает по локальному кэшу
- данные можно повторно обновить по кнопке refresh
- приложение меньше зависит от текущего состояния внешней страницы

## 16. Обработка ошибок

- невалидный URL отклоняется на уровне request validation
- ошибки авторизации идут через стандартные ответы Laravel/Sanctum
- сбой parser job переводит организацию в `parse_status=failed`
- текст ошибки сохраняется в `parse_error`
- UI показывает отдельные ошибки для формы, списка отзывов и загрузки данных
- при сбое live-парсинга приложение не падает и продолжает работать с последним доступным состоянием

## 17. Тесты

Проверено в финальной проверке:

- backend tests: `13 passed, 42 assertions`
- frontend production build: passed
- browser smoke-test через Playwright: passed
- manual backend curl-flow по Sanctum/session: passed
- `config:cache` / `route:cache`: passed

Локальная команда:

```bash
docker compose exec app php artisan test
```

## 18. Production/deploy notes

- для production нужно использовать `APP_ENV=production`
- выполнить `php artisan config:cache` и `php artisan route:cache`
- собрать frontend через `npm run build` в корне проекта или `docker compose exec frontend npm run build`
- запустить queue worker отдельным процессом или сервисом
- для compose уже предусмотрен сервис `queue` с `php artisan queue:work --tries=3 --timeout=180`
- nginx отдает SPA через Laravel blade entrypoint и Vite manifest
- `APP_URL`, `SANCTUM_STATEFUL_DOMAINS` и `SESSION_DOMAIN` должны соответствовать боевому домену
- перед деплоем стоит проверить SSL, CORS и session cookie policy

## 19. Ограничения

- live parser зависит от текущей структуры динамически отрисованной public page Яндекс.Карт
- селекторы могут потребовать периодической адаптации
- `mock` mode предназначен для стабильной демонстрации и тестов
- одна организация привязана к одному пользователю
- лимит парсинга ограничен примерно 700 отзывами за один прогон
- пагинация работает по локальной БД, а не по внешнему источнику

## 20. Что бы я доделал при большем времени

- регулярное обновление отзывов по расписанию
- retry/backoff и мониторинг parser jobs
- дополнительные fixtures и e2e tests для live-parser
- экран истории парсинга и статусов
- поддержку нескольких организаций на одного пользователя
- экспорт отзывов
