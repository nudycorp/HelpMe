# HelpMe

**Русский** | [English](#english)

Веб-платформа взаимопомощи. Люди, которым нужна поддержка, публикуют свои счета (на лечение, учёбу, жильё, еду), а состоятельные благотворители закрывают их полностью или частично. Каждый платёж фиксируется, прогресс сбора виден всем.

## Возможности

* Регистрация и вход с двумя ролями: нуждающийся и благотворитель
* Нуждающийся создаёт счёт: название, категория, сумма, описание, фото
* Благотворитель пополняет баланс (демо) и закрывает счета целиком или частями
* Шкала прогресса, автоматическое закрытие счёта при достижении цели
* Публичная история пожертвований с комментариями
* Поиск по тексту, фильтр по категории, постраничная навигация
* Статистика на главной: количество счетов, закрытых счетов, собранная сумма
* Личный кабинет: аватар, баланс, история пожертвований или список своих счетов
* Удаление своего счёта, пока по нему нет пожертвований
* Адаптивный интерфейс для компьютера и телефона

## Технологии

| Часть | Что используется |
|---|---|
| Язык | PHP 7.0 и новее (рекомендуется 7.4 или 8.x) |
| База данных | MySQL, InnoDB, кодировка utf8mb4 |
| Доступ к БД | PDO, подготовленные запросы |
| Фронтенд | HTML, CSS без библиотек и фреймворков |
| Окружение | OpenServer Panel (подойдут также XAMPP и подобные) |

## Структура проекта

```
helpme/
  index.php       главная: список счетов, поиск, фильтр, пагинация
  register.php    регистрация
  login.php       вход
  logout.php      выход
  create.php      создание счёта
  request.php     страница счёта, оплата, удаление
  profile.php     личный кабинет
  inc.php         подключение к БД, сессии, общие функции, шапка и подвал
  style.css       оформление
  database.sql    схема базы данных
  update.sql      обновление старой базы (колонки для фото)
  uploads/        загруженные фото и аватары
```

## Установка

1. Скопируйте папку `helpme` в каталог сайтов веб-сервера (для OpenServer это `OSPanel/domains/`).
2. Запустите OpenServer и откройте phpMyAdmin.
3. Откройте вкладку «Импорт», выберите `database.sql` и выполните импорт. Будут созданы база `helpme` и три таблицы.
4. При необходимости измените параметры подключения в `inc.php`:
   ```php
   new PDO('mysql:host=localhost;dbname=helpme;charset=utf8mb4', 'root', '', [...]);
   ```
5. Убедитесь, что у веб-сервера есть право записи в папку `uploads/`.
6. Откройте сайт в браузере, например `http://localhost/helpme/`.

Если у вас уже есть база без полей для фото, выполните `update.sql`.

## Как пользоваться

1. Зарегистрируйте два аккаунта: нуждающегося и благотворителя.
2. Войдите как нуждающийся, нажмите «Создать счёт» и опубликуйте счёт.
3. Войдите как благотворитель, пополните баланс в профиле и откройте счёт.
4. Внесите сумму. Когда цель достигнута, счёт автоматически получает статус «Закрыт».

## База данных

Три связанные таблицы:

| Таблица | Назначение |
|---|---|
| `users` | пользователи, роли, баланс, аватар |
| `requests` | счета: цель, собранная сумма, статус, фото |
| `donations` | журнал пожертвований: кто, кому, сколько, комментарий |

Связи заданы внешними ключами с каскадным удалением. Суммы хранятся в `DECIMAL(10,2)`. В базе хранятся только имена файлов изображений, сами файлы лежат в `uploads/`.

## Безопасность

* Пароли хранятся в виде хешей (`password_hash`, `password_verify`)
* Все запросы к БД выполняются через PDO с подготовленными выражениями (защита от SQL-инъекций)
* Весь вывод пользовательских данных экранируется функцией `htmlspecialchars` (защита от XSS)
* CSRF-токены во всех формах, изменяющих данные
* Платёж выполняется в транзакции с блокировкой строк (`FOR UPDATE`), поэтому баланс и сумма сбора не расходятся при одновременных запросах
* Проверка ролей и владельца на стороне сервера
* Загрузка изображений: проверка реального типа файла через `getimagesize`, лимит 3 МБ, случайные имена, запрет выполнения PHP в `uploads/`
* Смена идентификатора сессии при входе

## Ограничения

Проект учебный. Пополнение баланса сделано в демонстрационном виде, реальные платёжные системы не подключены. Для боевого использования потребуются платёжный шлюз, подтверждение email, восстановление пароля, модерация счетов и HTTPS.

---

<a name="english"></a>

# HelpMe (English)

[Русский](#helpme) | **English**

A mutual aid web platform. People in need publish their bills (medical care, education, housing, food), and wealthy donors close them in full or in part. Every payment is recorded and the fundraising progress is visible to everyone.

## Features

* Registration and login with two roles: person in need and donor
* A person in need creates a request: title, category, amount, description, photo
* A donor tops up a balance (demo) and pays requests fully or in parts
* Progress bar, and the request closes automatically when the goal is reached
* Public donation history with comments
* Text search, category filter, pagination
* Statistics on the home page: total requests, closed requests, amount collected
* Personal account: avatar, balance, donation history or the list of own requests
* A request can be deleted by its author while it has no donations
* Responsive layout for desktop and mobile

## Tech stack

| Part | Used |
|---|---|
| Language | PHP 7.0 or newer (7.4 or 8.x recommended) |
| Database | MySQL, InnoDB, utf8mb4 encoding |
| DB access | PDO, prepared statements |
| Frontend | Plain HTML and CSS, no libraries or frameworks |
| Environment | OpenServer Panel (XAMPP and similar also work) |

## Project structure

```
helpme/
  index.php       home: request list, search, filter, pagination
  register.php    registration
  login.php       login
  logout.php      logout
  create.php      create a request
  request.php     request page, payment, deletion
  profile.php     personal account
  inc.php         DB connection, sessions, shared functions, header and footer
  style.css       styles
  database.sql    database schema
  update.sql      upgrade for an older database (photo columns)
  uploads/        uploaded photos and avatars
```

## Installation

1. Copy the `helpme` folder into your web server document root (for OpenServer it is `OSPanel/domains/`).
2. Start OpenServer and open phpMyAdmin.
3. Open the Import tab, choose `database.sql` and run the import. This creates the `helpme` database and three tables.
4. If needed, change the connection settings in `inc.php`:
   ```php
   new PDO('mysql:host=localhost;dbname=helpme;charset=utf8mb4', 'root', '', [...]);
   ```
5. Make sure the web server can write to the `uploads/` folder.
6. Open the site in a browser, for example `http://localhost/helpme/`.

If you already have a database without the photo fields, run `update.sql`.

## Usage

1. Register two accounts: one person in need and one donor.
2. Log in as the person in need, click "Создать счёт" (Create request) and publish a request.
3. Log in as the donor, top up the balance in the profile and open the request.
4. Enter an amount. When the goal is reached, the request is automatically marked as closed.

## Database

Three related tables:

| Table | Purpose |
|---|---|
| `users` | users, roles, balance, avatar |
| `requests` | requests: goal, collected amount, status, photo |
| `donations` | donation log: who, to which request, how much, comment |

Relations are defined with foreign keys and cascading deletes. Money is stored as `DECIMAL(10,2)`. The database stores only image file names, the files themselves are kept in `uploads/`.

## Security

* Passwords are stored as hashes (`password_hash`, `password_verify`)
* All database queries use PDO prepared statements (SQL injection protection)
* All user data is escaped with `htmlspecialchars` on output (XSS protection)
* CSRF tokens in every form that changes data
* A payment runs in a transaction with row locking (`FOR UPDATE`), so the balance and the collected amount stay consistent under concurrent requests
* Roles and ownership are verified on the server side
* Image upload: real file type check with `getimagesize`, 3 MB limit, random file names, PHP execution disabled in `uploads/`
* Session ID is regenerated on login

## Limitations

This is a learning project. Balance top up is a demo, and no real payment provider is connected. Production use would require a payment gateway, email confirmation, password recovery, request moderation and HTTPS.
