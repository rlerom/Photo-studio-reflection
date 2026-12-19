<?php
declare(strict_types=1);

require __DIR__ . '/../server/errors.php';
require __DIR__ . '/../server/http.php';
require __DIR__ . '/../server/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    json_response(['error' => 'Метод не поддерживается'], 405);
}

try {
    startAppSession();

    $raw = file_get_contents('php://input');
    if ($raw === false || trim((string) $raw) === '') {
        json_response(['error' => 'Пустое тело запроса'], 400);
    }
    $data = json_decode($raw, false);
    if (!is_object($data)) {
        json_response(['error' => 'Тело запроса должно быть JSON-объектом'], 400);
    }
    $data = (array) $data;

    if (!checkCsrf($data['csrf'] ?? null)) {
        json_response(['error' => 'Недействительный CSRF-токен'], 403);
    }

    logoutUser();

    json_response(['ok' => true], 200);
} catch (Throwable $e) {
    error_log('api/logout.php: ' . $e->getMessage());
    json_response(['error' => 'Не удалось выйти'], 500);
}