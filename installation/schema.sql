-- Bencyha Enterprises - database schema
-- Author: Cynthia Akhangwa (techCynthia), milliecynthia518@gmail.com
--
-- Create the database, then import this file:
--   CREATE DATABASE bencyha CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--   mysql -uroot bencyha < installation/schema.sql
-- Safe to run more than once. The owner account is created in the browser
-- on first visit (the /setup page), so no password is stored in this file.
--
-- Daily figures (see application/libraries/Daily_stock_calculator.php):
--   sold           = previous sheet's closing count + received - closing count
--   sales value    = sold x unit price (price copied onto the count when saved)
--   money received = total sales value - total expenses

CREATE TABLE IF NOT EXISTS `users` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100) NOT NULL,
    `username`   VARCHAR(50)  NOT NULL,
    `phone`      VARCHAR(20)  NOT NULL DEFAULT '',
    `password`   VARCHAR(255) NOT NULL,
    `role`       ENUM('owner','employee') NOT NULL DEFAULT 'employee',
    `is_active`  TINYINT      NOT NULL DEFAULT 1,
    `created_at` DATETIME     NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_history` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `user_name`     VARCHAR(100) NOT NULL,
    `role`          VARCHAR(20)  NOT NULL,
    `ip_address`    VARCHAR(45)  NOT NULL DEFAULT '',
    `user_agent`    VARCHAR(255) NOT NULL DEFAULT '',
    `logged_in_at`  DATETIME     NOT NULL,
    `logged_out_at` DATETIME     NULL,
    PRIMARY KEY (`id`),
    KEY `idx_login_history_logged_in_at` (`logged_in_at`),
    KEY `idx_login_history_user` (`user_id`),
    CONSTRAINT `fk_login_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
    `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100)  NOT NULL,
    `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `sort_order` INT           NOT NULL DEFAULT 0,
    `is_active`  TINYINT       NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_sheets` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sheet_date`     DATE         NOT NULL,
    `notes`          VARCHAR(255) NOT NULL DEFAULT '',
    `entered_by`     INT UNSIGNED NOT NULL,
    `entered_by_name` VARCHAR(100) NOT NULL,
    `created_at`     DATETIME     NOT NULL,
    `updated_at`     DATETIME     NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_stock_sheets_date` (`sheet_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_counts` (
    `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `sheet_id`   INT UNSIGNED  NOT NULL,
    `product_id` INT UNSIGNED  NOT NULL,
    `received`   INT           NOT NULL DEFAULT 0,
    `closing`    INT           NOT NULL DEFAULT 0,
    `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_stock_counts_sheet_product` (`sheet_id`, `product_id`),
    KEY `idx_stock_counts_product` (`product_id`),
    CONSTRAINT `fk_stock_counts_sheet` FOREIGN KEY (`sheet_id`) REFERENCES `stock_sheets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_stock_counts_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sheet_expenses` (
    `id`       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `sheet_id` INT UNSIGNED  NOT NULL,
    `category` VARCHAR(30)   NOT NULL,
    `amount`   DECIMAL(10,2) NOT NULL DEFAULT 0,
    `note`     VARCHAR(255)  NOT NULL DEFAULT '',
    PRIMARY KEY (`id`),
    KEY `idx_sheet_expenses_sheet` (`sheet_id`),
    CONSTRAINT `fk_sheet_expenses_sheet` FOREIGN KEY (`sheet_id`) REFERENCES `stock_sheets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CodeIgniter database sessions
CREATE TABLE IF NOT EXISTS `ci_sessions` (
    `id`         VARCHAR(128) NOT NULL,
    `ip_address` VARCHAR(45)  NOT NULL,
    `timestamp`  INT UNSIGNED NOT NULL DEFAULT 0,
    `data`       BLOB         NOT NULL,
    PRIMARY KEY (`id`),
    KEY `ci_sessions_timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Starting product list. Prices start at 0: the owner sets them on the Products page.
INSERT IGNORE INTO `products` (`name`, `sort_order`) VALUES
    ('200ml', 10), ('300ml', 20), ('500ml', 30),
    ('350ml PET', 40), ('500ml PET', 50), ('1 Litre PET', 60), ('2 Litre PET', 70),
    ('500ml Dasani', 80), ('1 Litre Dasani', 90),
    ('1 Litre Minute Maid', 100), ('400ml Minute Maid', 110),
    ('400ml Predator', 120), ('400ml Predator Mayhem', 130), ('400ml Powerplay', 140), ('400ml Charged', 150),
    ('Monster 4-Pack', 160), ('Monster Carton', 170),
    ('500ml Keringet', 180), ('1 Litre Keringet', 190), ('18.9 Litre Keringet', 200);
