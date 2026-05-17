CREATE DATABASE IF NOT EXISTS `urst_db`
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `urst_db`;

-- Таблица пользователей
CREATE TABLE `users` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('user', 'admin', 'manager') DEFAULT 'user',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `email` (`email`)
);

-- Таблица новостей
CREATE TABLE `news` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(200) NOT NULL,
    `short_text` TEXT,
    `full_text` TEXT,
    `image` VARCHAR(255),
    `is_published` BOOLEAN DEFAULT FALSE,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
);

-- Добавляем администратора (пароль: admin123)
INSERT INTO `users` (`username`, `email`, `password`, `role`) VALUES
('Администратор', 'admin@urst.ru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');