# Schedule Service — Система управления учебным расписанием

Веб-сервис для просмотра, фильтрации и оперативного управления расписанием занятий и заменами, дополненный готовым Kotlin/Retrofit API-клиентом для мобильных приложений. Проект построен на PHP 8.2, реляционной БД MySQL 8.0 и развёртывается в Docker.

## Основные возможности

* **Адаптивный интерфейс (`web/public/`):** Отображение занятий в виде карточек (Tailwind CSS) с цветовой индикацией («По плану» / «Замена») и подсветкой текущего дня.
* **Быстрый поиск и фильтрация:** Выбор группы и даты, а также мгновенный клиентский поиск по предмету, аудитории или времени без перезагрузки страницы (`app.js`).
* **Панель администратора и диспетчера:** Управление заменами через модальные окна, Toast-уведомления о статусе операций и безопасное подтверждение действий.
* **REST API (`web/public/api/`):** Набор JSON-эндпоинтов для получения расписания, замен, справочников и управления записями.
* **Мобильный API-контракт (`android/ApiService.kt`):** Готовый интерфейс на Kotlin (Retrofit) для интеграции с Android-приложением.

## Безопасность и архитектура

* **Авторизация и сессии:** Строгие параметры cookie (`HttpOnly`, `SameSite=Lax`, `use_only_cookies`), обновление ID сессии при входе (`session_regenerate_id`), защита от брутфорса с временной блокировкой.
* **CSRF и ролевой доступ:** Проверка CSRF-токенов через `hash_equals` во всех формах и API, разграничение прав между ролями `admin` и `dispatcher`, удаление записей строго через `POST`.
* **Валидация и защита от XSS:** Строгая проверка дат через `DateTimeImmutable`, проверка существования записей в справочниках БД, безопасный вывод данных через `htmlspecialchars` и `textContent`.
* **Инфраструктура:** Изоляция порта MySQL внутри сети Docker, запуск от непривилегированного пользователя БД, профиль `dev` для phpMyAdmin и `healthcheck` сервисов.

## Технологический стек

* **Frontend:** HTML5, Tailwind CSS, Vanilla JavaScript (ES6+), Inter
* **Backend:** PHP 8.2 (PDO, сессии, REST API)
* **Database:** MySQL 8.0 (индексы выборок, `CHECK`-ограничения)
* **Mobile API:** Kotlin, Retrofit
* **DevOps:** Docker, Docker Compose

## Структура проекта

```text
schedule-website/
├── android/
│   └── ApiService.kt              # Retrofit-интерфейс для Android-клиента
├── database/
│   ├── schema.sql                 # Схема БД MySQL (таблицы, индексы, ограничения)
│   └── seed.sql                   # Тестовые данные
├── web/
│   ├── public/                    # Публичная директория веб-сервера
│   │   ├── api/                   # REST API эндпоинты
│   │   │   ├── bells.php
│   │   │   ├── groups.php
│   │   │   ├── replacements.php
│   │   │   ├── rooms.php
│   │   │   ├── save_replacement.php
│   │   │   ├── schedule.php
│   │   │   ├── subjects.php
│   │   │   └── teachers.php
│   │   ├── pages/                 # PHP-страницы (UI)
│   │   │   ├── admin.php
│   │   │   ├── login.php
│   │   │   ├── logout.php
│   │   │   ├── replacements.php
│   │   │   └── schedule.php
│   │   ├── footer.php
│   │   ├── header.php
│   │   ├── index.php              # Единая точка входа веб-приложения
│   │   ├── setup.php              # Первичная инициализация администратора
│   │   └── style.css              # Пользовательские стили
│   └── src/
│       ├── api_helpers.php        # Единый JSON-формат и хелперы API
│       ├── db.php                 # Подключение к БД (PDO)
│       └── helpers.php            # Сессии, CSRF, роли и валидация
├── .env.example                   # Пример конфигурации окружения
├── docker-compose.yml             # Конфигурация Docker-сервисов
└── LICENSE                        # Лицензия MIT
```

## Интерфейс проекта

### Главная страница с расписанием и поиском
<img width="1185" height="935" alt="скрин1" src="https://github.com/user-attachments/assets/5f2aecf4-1386-4fd7-933e-766f839858bd" />


### Раздел актуальных замен
<img width="1348" height="936" alt="скрин2" src="https://github.com/user-attachments/assets/e4ee72ea-a52f-464a-8c1c-f7db227088db" />


### Панель администратора
<img width="1310" height="942" alt="Скрин3" src="https://github.com/user-attachments/assets/3b6d0313-5470-4848-9fe0-0b94ccb6121f" />


## Быстрый запуск через Docker

### Требования
* Установленный **Docker** и **Docker Compose** (Docker Desktop для Windows/macOS или Docker Engine для Linux).

### Пошаговый запуск
1. **Клонируйте репозиторий и перейдите в папку проекта:**
   ```bash
   git clone https://github.com
   cd schedule-website
   ```

2. **Создайте файл конфигурации окружения из шаблона:**
   ```bash
   cp .env.example .env
   ```
   *(На Windows в PowerShell используйте `copy .env.example .env`).*

3. **Настройте переменные окружения (опционально):**
   Откройте файл `.env` и задайте свои пароли для базы данных (`MYSQL_ROOT_PASSWORD`, `DB_PASS`) и начального администратора (`INIT_ADMIN_PASSWORD`).

4. **Запустите контейнеры в фоновом режиме:**
   ```bash
   docker compose up -d
   ```
   При первом запуске база данных MySQL, таблицы (`schema.sql`) и тестовое расписание (`seed.sql`) создадутся автоматически.

5. **Откройте приложение в браузере:**
   * **Веб-интерфейс:** `http://localhost:8080`
   * **Первичное создание администратора:** перейдите по адресу `http://localhost:8080/setup.php` (после создания первого администратора доступ к этому скрипту автоматически блокируется).

### Полезные команды для управления
* **Запуск вместе с phpMyAdmin** (доступен только локально по адресу `http://127.0.0.1:8081`):
  ```bash
  docker compose --profile dev up -d
  ```
* **Остановка контейнеров:**
  ```bash
  docker compose down
  ```
* **Полный сброс базы данных и перезапуск с нуля:**
  ```bash
  docker compose down -v && docker compose up -d
  ```
