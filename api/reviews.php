<?php

declare(strict_types=1);

require __DIR__ . '/../server/errors.php';
require __DIR__ . '/../server/http.php';
require __DIR__ . '/../server/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    json_response(['error' => 'Метод не поддерживается'], 405);
}

$baseSql = 'SELECT r.id, rev.name, r.text
            FROM reviews AS r
            INNER JOIN reviewers AS rev ON rev.id = r.reviewer_id';

try {
    if (array_key_exists('id', $_GET)) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false) {
            json_response(['error' => 'Запись не найдена'], 404);
        }

        $stmt = db()->prepare($baseSql . ' WHERE r.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row === false) {
            json_response(['error' => 'Запись не найдена'], 404);
        }

        json_response([
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'description' => $row['text'],
        ]);
    }

    $rows = db()->query($baseSql . ' ORDER BY r.id ASC')->fetchAll();

    json_response(array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'description' => $row['text'],
        ];
    }, $rows));
} catch (Throwable $e) {
    error_log('api/reviews.php: ' . $e->getMessage());
    json_response(['error' => 'Не удалось загрузить отзывы'], 500);
}