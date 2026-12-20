SET NAMES utf8mb4;
USE photo_studio;

-- 1. Новая таблица пользователей
CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    login VARCHAR(32) NOT NULL,
    name VARCHAR(80) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. В существующей таблице applications добавляем user_id
ALTER TABLE applications
    ADD COLUMN user_id INT UNSIGNED NULL AFTER id,
    ADD KEY idx_applications_user (user_id),
    ADD CONSTRAINT fk_applications_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL;