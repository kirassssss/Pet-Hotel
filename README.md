# Pet Hotel REST API

Серверная часть REST API для информационной системы «Гостиница для животных», реализованная на чистом **PHP 8.3 + MySQL 8.0** с использованием **PDO** и слоистой архитектуры (Front Controller, Middleware, Controllers, Models).

## Требования

* PHP 8.1+ (с включённым расширением `pdo_mysql`)
* MySQL 8.0+
* Веб-сервер Apache (с модулем `mod_rewrite`) или встроенный сервер PHP

## Структура проекта

* `database/schema.sql` — SQL-скрипт создания базы данных `pet-hotel` и 7 таблиц со связями и ограничениями.
* `database/seed.sql` — заполнение базы начальными тестовыми данными.
* `public/index.php` и `public/.htaccess` — единая точка входа, заголовки CORS и маршрутизация.
* `src/Database.php` и `src/Response.php` — подключение к MySQL через PDO и единый формат JSON-ответов.
* `src/Middleware/RateLimit.php` — ограничение частоты запросов (`429 TOO_MANY_REQUESTS`).
* `src/Middleware/Auth.php` — проверка авторизации по заголовку `X-User-Id` (`401 UNAUTHORIZED`) и ролей доступа (`403 FORBIDDEN`).
* `src/Controllers/` — обработка HTTP-запросов и валидация данных (`AuthController`, `HotelController`).
* `src/Models/` — SQL-запросы к базе данных (`AccountModel`, `HotelModel`).
* `openapi.yaml` — спецификация реализованных эндпоинтов в формате OpenAPI 3.0.

## Развёртывание и запуск

1. **Инициализация базы данных:**
   Выполните в MySQL (через CLI или phpMyAdmin) сначала `database/schema.sql`, затем `database/seed.sql`.
2. **Настройка подключения:**
   При необходимости укажите свои параметры подключения к БД (`$host`, `$dbname`, `$user`, `$pass`) в файле `src/Database.php`.
3. **Запуск сервера:**
   * **Вариант А (через веб-сервер Apache):** настройте корневую директорию виртуального хоста (`DocumentRoot`) на папку `public/`.
   * **Вариант Б (встроенный сервер PHP):** выполните в корне проекта команду:
     ```bash
     php -S localhost:8000 -t public
     ```

## Тестовые учётные записи

Для проверки защищённых эндпоинтов передавайте UUID учётной записи в HTTP-заголовке `X-User-Id`:

| Роль | Email | Пароль | UUID (`X-User-Id`) |
| :--- | :--- | :--- | :--- |
| **ADMIN** | `admin@hotel.example` | `Admin123!` | `44444444-4444-4444-8444-444444444401` |
| **OPERATOR** | `petrov.op@hotel.example` | `Oper12345!` | `44444444-4444-4444-8444-444444444402` |
| **USER** | `smirnova@hotel.example` | `User12345!` | `44444444-4444-4444-8444-444444444403` |
