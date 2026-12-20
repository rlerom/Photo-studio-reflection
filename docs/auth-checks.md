| # | Состояние | Действие | Ожидаемый результат | Фактический |
|---|---|---|---|---|
| 1 | Гость | GET /api/reviews.php | 200, отзывы | 200 |
| 2 | Гость | POST /api/applications.php без сессии | 401, «Требуется вход», новой строки нет | 401, COUNT(*) не изменился |
| 3 | Гость | POST /api/login.php неверный пароль | 401, «Неверный логин или пароль» | 401 |
| 4 | Гость | POST /api/login.php верный пароль | 200 + Set-Cookie, session_id изменился | 200, ID изменился |
| 5 | Залогинен | F5 (перезагрузка) | Остаётся залогинен | Остаётся |
| 6 | Гость, второе окно | GET /api/session.php | user: null | null |
| 7 | Залогинен | POST /api/applications.php без csrf | 403 | 403, строки нет |
| 8 | Залогинен | POST /api/applications.php с верным csrf | 201 | 201, user_id = id сессии |
| 9 | Залогинен | POST /api/applications.php с user_id=999 в теле | 201, user_id = id сессии (999 игнорируется) | Проверено: автор = я |
| 10 | Залогинен | POST /api/logout.php | 200, cookie протух, сессия разрушена | 200 |
| 11 | После logout | POST /api/applications.php | 401 | 401, строки нет |
| 12 | Гость | POST /api/register.php, пароль 5 символов | 422, errors.password | 422 |
| 13 | Гость | POST /api/register.php, дубль логина | 422, «Логин уже занят» | 422, новая строка не создана |
| 14 | Неверный пароль БД в config.php | любой API | 500 JSON, страница показывает ошибку, форма не теряет ввод | 500, данные сохранены в форме |
| 15 | Гость (или залогинен) | POST /api/login.php с паролем > 72 байт, свежий CSRF | 401, {"error":"Неверный логин или пароль"} - то же сообщение, что при неверном пароле | 401 сообщение то же |
| 16 | Чистая база | Импорт database/schema.sql (порядок: users до applications), затем database/seed.sql через phpMyAdmin -> SQL | Оба файла выполняются без ошибок; в базе 5 таблиц (shoot_types, users, applications, reviewers, reviews); applications.user_id имеет внешний ключ на users.id | Оба файла выполнены без ошибок; 5 таблиц; FK fk_applications_user -> users(id); SHOW TABLES возвращает 5 строк |
| 17 | Гость (новый cookie jar) | POST /api/register.php с password="Password123456", password2="Password999999" (не совпадают), login="diffuser", name="Тест", свежий csrf | **422**, {"error":"Проверьте поля формы","errors":{"password2":"Пароли не совпадают"}}; в users новой строки нет | **422**, errors.password2 = "Пароли не совпадают"; COUNT(*) FROM users до = после |
| 18 | Гость (новый cookie jar) | POST /api/register.php с name=123 (число), login="numuser", password="Password123456", password2="Password123456", свежий csrf | **422**,  {"error":"Проверьте поля формы","errors":{"name":"Имя должно быть строкой"}}; в users новой строки нет | **422**, errors.name = "Имя должно быть строкой"; COUNT(*) FROM users до = после |