# Комментарий к сдаче

## Демо

* Demo URL: TODO
* Repository: TODO
* Login: [test@example.com](mailto:test@example.com)
* Password: password

## Что реализовано

* Laravel API + Vue 3 SPA;
* Sanctum SPA authentication;
* сохранение ссылки на организацию Яндекс.Карт;
* асинхронный parser job;
* parser layer с mock/playwright режимами;
* сохранение рейтинга, счетчиков и отзывов в БД;
* пагинация отзывов по 50;
* loading/error states на фронте;
* feature/unit tests;
* Docker setup.

## Проверки

* Backend tests: 13 passed, 42 assertions
* Frontend build: passed
* Browser smoke-test: passed
* Manual curl-flow: passed
* config:cache / route:cache: passed

## Важное ограничение

Playwright live mode подготовлен, но из-за изменчивой разметки Яндекс.Карт требует проверки и возможной адаптации селекторов под текущую карточку. Для стабильной демонстрации и проверки бизнес-логики доступен mock mode.

## Что бы доделал

* регулярное обновление отзывов по расписанию;
* retry/backoff и мониторинг parser jobs;
* fixtures/e2e tests для live-parser;
* админский экран истории парсинга;
* поддержку нескольких организаций на пользователя;
* экспорт отзывов.
