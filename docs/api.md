# API фотостудии «Отражение»

## GET /api/reviews.php

Отзывы из двух связанных таблиц (`reviews` JOIN `reviewers`).

- 200 - JSON-массив: `[{ "id": 1, "name": "…", "description": "…" }]`
- 500 - `{ "error": "Не удалось загрузить отзывы" }`

## GET /api/reviews.php?id=1

Одна запись.

- 200 - `{ "id": 1, "name": "…", "description": "…" }`
- 404 - `{ "error": "Запись не найдена" }`

## POST /api/applications.php

Заголовок: `Content-Type: application/json`.

Тело:

{
  "name": "Иван",
  "phone": "+7 900 123-45-67",
  "email": "ivan@example.com",
  "shootType": "documents",
  "shootDate": "2026-12-29",
  "question": "Сколько по времени?",
  "timezone": "Europe/Moscow"
}