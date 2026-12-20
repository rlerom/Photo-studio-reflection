# Photo-studio-reflection
## Идея проекта
Создать сайт фотостудии «Отражение». Это площадка для знакомства с творчеством студии и её возможностями. Здесь представлены услуги, портфолио с примерами работ, отзывы клиентов, актуальные цены, контакты, адрес и часы работы. Сайт поможет быстрее сориентироваться и выбрать подходящий вариант для фото.
## Планируемый стек
HTML, CSS, JavaScript, PHP, MySQL.
## Запуск
Проверено в GitHub Codespaces
1. Настройки БД: скопировать config/config.example.php в config/config.php и вписать хост/логин/пароль из среды. Файл config/config.php в Git не попадает.
2. 1. Запуск с нуля:
      1. phpMyAdmin -> SQL -> database/schema.sql -> Go.
      2. phpMyAdmin -> SQL -> database/seed.sql -> Go.
      3. (всё, users уже в схеме)
  2. Обновление существующей базы с практики №7
      1. Создание резервной копии (phpMyAdmin -> Экспорт).
      2. phpMyAdmin -> SQL -> database/03_auth.sql -> Go.
      3. Проверка: SHOW TABLES LIKE 'users' и SHOW COLUMNS FROM applications LIKE 'user_id' возвращают строки.
3. Запустить PHP из корня проекта: php -S 0.0.0.0:8080 (или открыть проект через Apache в OpenServer/MAMP).
4. Страница: порт 8080. Проверка API: /api/reviews.php должен вернуть JSON.
5. В Codespaces: вкладка PORTS - удаление старых пробросов, добавление 8080 (сайт) и 8081 (phpMyAdmin).
## Регистрация, вход, защищённая заявка
1. Миграция: database/03_auth.sql (создаёт users, добавляет applications.user_id).
2. Защищённое действие: POST /api/applications.php - требует вход, CSRF-токен, user_id берёт из сессии.
3. Публичное чтение: GET /api/reviews.php - как раньше, без авторизации.
4. Аккаунты для демо создаются через форму регистрации на странице; пароль от 12 символов.
5. CSRF-токен выдаётся в GET /api/session.php и обязателен для /api/register.php, /api/login.php, /api/logout.php, /api/applications.php.
## Макет
https://www.figma.com/design/ZPSgVDHoR8p8HY3RsDNVZr/Untitled?node-id=0-1&t=qQgGSK074iVZ3txw-1
## Автор: 
Рыжакова Валерия Алексеевна