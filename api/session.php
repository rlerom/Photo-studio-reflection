<?php
declare(strict_types=1);

require __DIR__ . '/../server/errors.php';
require __DIR__ . '/../server/http.php';
require __DIR__ . '/../server/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    json_response(['error' => 'Метод не поддерживается'], 405);
}

try {
    startAppSession();
    $user = currentUser();
    json_response([
        'user' => $user,
        'csrf' => getCsrfToken(),
    ]);
} catch (Throwable $e) {
    error_log('api/session.php: ' . $e->getMessage());
    json_response(['error' => 'Не удалось получить состояние сессии'], 500);
}