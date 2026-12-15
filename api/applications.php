<?php

declare(strict_types=1);

require __DIR__ . '/../server/errors.php';
require __DIR__ . '/../server/http.php';
require __DIR__ . '/../server/db.php';
require __DIR__ . '/../server/validation.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    json_response(['error' => 'Метод не поддерживается'], 405);
}

try {
    $raw = file_get_contents('php://input');
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== false) {
        if ($raw === false || trim((string) $raw) === '') {
            json_response(['error' => 'Пустое тело запроса'], 400);
        }
        $decoded = json_decode($raw, false);

        if (!is_object($decoded)) {
            json_response(['error' => 'Тело запроса должно быть JSON-объектом'], 400);
        }
        $data = (array) $decoded;
    } else {
        $data = $_POST;
    }

    [$errors, $clean] = validate_application($data);

    $pdo = db();

    // Серверное правило: код типа съёмки должен быть в справочнике.
    if (!isset($errors['shootType'])) {
        $typeStmt = $pdo->prepare('SELECT id FROM shoot_types WHERE code = ? LIMIT 1');
        $typeStmt->execute([$clean['shootType']]);
        $shootTypeId = $typeStmt->fetchColumn();

        if ($shootTypeId === false) {
            $errors['shootType'] = 'Такого типа съёмки нет';
        }
    }

    if ($errors !== []) {
        json_response([
            'error' => 'Проверьте поля формы',
            'errors' => $errors,
        ], 422);
    }

    $insert = $pdo->prepare(
        'INSERT INTO applications (name, phone, email, shoot_type_id, shoot_date, question)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insert->execute([
        $clean['name'],
        $clean['phone'],
        $clean['email'],
        (int) $shootTypeId,
        $clean['shootDate'],
        $clean['question'] === '' ? null : $clean['question'],
    ]);

    $id = (int) $pdo->lastInsertId();

    // Читаем созданную запись обратно с JOIN, чтобы вернуть код типа съёмки
    $select = $pdo->prepare(
        'SELECT a.id, a.name, a.phone, a.email, a.shoot_date, a.question,
                a.created_at, st.code AS shoot_type
         FROM applications AS a
         INNER JOIN shoot_types AS st ON st.id = a.shoot_type_id
         WHERE a.id = ?'
    );
    $select->execute([$id]);
    $created = $select->fetch();

    json_response([
        'id' => (int) $created['id'],
        'name' => $created['name'],
        'phone' => $created['phone'],
        'email' => $created['email'],
        'shootType' => $created['shoot_type'],
        'shootDate' => $created['shoot_date'],
        'question' => $created['question'],
        'createdAt' => $created['created_at'],
    ], 201);
} catch (Throwable $e) {
    error_log('api/applications.php: ' . $e->getMessage());
    json_response(['error' => 'Не удалось сохранить заявку'], 500);
}