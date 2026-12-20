<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function startAppSession(): void
{
    // HTTPS-признак только от сервера/окружения, а не от клиентских заголовков
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || getenv('CODESPACES') === 'true';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('reflection_session');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (session_status() !== PHP_SESSION_ACTIVE) {
        if (!session_start()) {
            throw new RuntimeException('Session could not start');
        }
    }

    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
}

function getCsrfToken(): string
{
    return (string) ($_SESSION['csrf'] ?? '');
}

function checkCsrf(mixed $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Регистрация. Возвращает ['errors' => [...]] или ['user' => [...]].
 * Пароль — от 12 символов (UTF-8 chars) до 72 байт (bcrypt limit).
 */
function registerUser(string $login, string $name, string $password, string $password2): array
{
    $errors = [];

    $login = trim($login);
    $name  = trim($name);

    if (text_length($login) < 3 || text_length($login) > 32) {
        $errors['login'] = 'Логин: 3–32 символа';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $login)) {
        $errors['login'] = 'Логин: латиница, цифры, _';
    }

    if (text_length($name) < 2 || text_length($name) > 80) {
        $errors['name'] = 'Имя: 2–80 символов';
    }

    if (mb_strlen($password, 'UTF-8') < 12) {
        $errors['password'] = 'Пароль: минимум 12 символов';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Пароль: максимум 72 байта';
    }

    if ($password !== $password2) {
        $errors['password2'] = 'Пароли не совпадают';
    }

    if ($errors !== []) {
        error_log(sprintf(
            'register reject: login=%s fields=%s',
            $login,
            implode(',', array_keys($errors))
        ));
        return ['errors' => $errors];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO users (login, name, password_hash) VALUES (?, ?, ?)');

    try {
        $stmt->execute([$login, $name, $hash]);
    } catch (PDOException $e) {
        // SQLSTATE 23000 - нарушение UNIQUE
        if ((int) $e->getCode() === 23000) {
            return ['errors' => ['login' => 'Логин уже занят']];
        }
        throw $e;
    }

    return ['user' => [
        'id'    => (int) $pdo->lastInsertId(),
        'login' => $login,
        'name'  => $name,
    ]];
}

function loginUser(string $login, string $password): bool
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, login, name, password_hash FROM users WHERE login = ? LIMIT 1');
    $stmt->execute([$login]);
    $user = $stmt->fetch();

    if ($user === false || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Session ID could not be regenerated');
    }

    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'login' => $user['login'],
        'name'  => $user['name'],
    ];
    // После входа выдаём новый CSRF-токен
    $_SESSION['csrf'] = bin2hex(random_bytes(32));

    return true;
}

function logoutUser(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'],
        ]);
    }

    if (!session_destroy()) {
        throw new RuntimeException('Session could not be destroyed');
    }
}