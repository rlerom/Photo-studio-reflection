<?php
declare(strict_types=1);

require __DIR__ . '/../server/errors.php';
require __DIR__ . '/../server/http.php';
require __DIR__ . '/../server/db.php';
require __DIR__ . '/../server/validation.php';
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

    $result = registerUser(
        string_field($data, 'login'),
        string_field($data, 'name'),
        (string) ($data['password'] ?? '')
    );

    if (isset($result['errors'])) {
        json_response([
            'error' => 'Проверьте поля формы',
            'errors' => $result['errors'],
        ], 422);
    }

    loginUser($result['user']['login'], (string) $data['password']);

    json_response([
        'user' => $result['user'],
        'csrf' => getCsrfToken(),
    ], 201);
} catch (Throwable $e) {
    error_log('api/register.php: ' . $e->getMessage());
    json_response(['error' => 'Не удалось зарегистрироваться'], 500);
}