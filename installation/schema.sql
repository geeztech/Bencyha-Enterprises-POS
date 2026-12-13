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
--   empties in store = opening empties + crates sold - empties collected (returnable products)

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
    `returnable` TINYINT       NOT NULL DEFAULT 0,  -- glass bottles in returnable crates (empties tracked)
    `bottles_per_case` INT UNSIGNED NOT NULL DEFAULT 0,  -- pack details for the monthly P&L
    `ml_per_bottle`    INT UNSIGNED NOT NULL DEFAULT 0,
    `margin_per_case`  DECIMAL(10,2) NOT NULL DEFAULT 0,  -- distributor margin per case sold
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
    `opening`    DECIMAL(10,2) NULL,                -- keyed in on the first sheet only; later sheets use the previous closing
    `received`   DECIMAL(10,2) NOT NULL DEFAULT 0,  -- halves allowed (2.5 packs)
    `closing`    DECIMAL(10,2) NOT NULL DEFAULT 0,
    `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `empties_opening`   DECIMAL(10,2) NULL,          -- first sheet only (returnable products)
    `empties_collected` DECIMAL(10,2) NOT NULL DEFAULT 0, -- empty crates taken by the supplier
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

-- Delivery documents of the stock received on a day
CREATE TABLE IF NOT EXISTS `sheet_deliveries` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sheet_id`        INT UNSIGNED NOT NULL,
    `invoice_number`  VARCHAR(50)  NOT NULL DEFAULT '',
    `delivery_number` VARCHAR(50)  NOT NULL DEFAULT '',
    `note`            VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (`id`),
    KEY `idx_sheet_deliveries_sheet` (`sheet_id`),
    CONSTRAINT `fk_sheet_deliveries_sheet` FOREIGN KEY (`sheet_id`) REFERENCES `stock_sheets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Costs keyed in once a month on the P&L page (lines in application/config/pnl.php)
CREATE TABLE IF NOT EXISTS `monthly_costs` (
    `month`    CHAR(7)       NOT NULL,  -- YYYY-MM
    `line_key` VARCHAR(40)   NOT NULL,
    `amount`   DECIMAL(12,2) NOT NULL DEFAULT 0,
    PRIMARY KEY (`month`, `line_key`)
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

-- Starting product list with selling prices (per unit counted on the sheet).
-- Products at 0 have no price yet: the owner sets them on the Products page.
INSERT IGNORE INTO `products` (`name`, `unit_price`, `sort_order`) VALUES
    ('200ml', 370, 10), ('300ml', 780, 20), ('500ml', 1200, 30),
    ('350ml PET', 1000, 40), ('500ml PET', 0, 50), ('1 Litre PET', 1050, 60), ('2 Litre PET', 1055, 70),
    ('500ml Dasani', 650, 80), ('1 Litre Dasani', 580, 90),
    ('1 Litre Minute Maid', 1600, 100), ('400ml Minute Maid', 0, 110),
    ('400ml Predator', 0, 120), ('400ml Predator Mayhem', 650, 130), ('400ml Powerplay', 650, 140), ('400ml Charged', 0, 150),
    ('Monster 4-Pack', 800, 160), ('Monster Carton', 4800, 170),
    ('500ml Keringet', 1715, 180), ('1 Litre Keringet', 950, 190), ('18.9 Litre Keringet', 575, 200);

-- Glass bottles in returnable crates
UPDATE `products` SET `returnable` = 1 WHERE `name` IN ('200ml', '300ml', '500ml');

-- Pack details from the distributor P&L template (only filled where still empty;
-- the owner completes the rest on the Products page).
UPDATE `products` p
JOIN (
    SELECT '200ml' AS name, 24 AS bottles, 200 AS ml, 35 AS margin
    UNION ALL SELECT '300ml', 24, 300, 55
    UNION ALL SELECT '500ml', 24, 500, 65
    UNION ALL SELECT '350ml PET', 24, 350, 51
    UNION ALL SELECT '1 Litre PET', 12, 1000, 72
    UNION ALL SELECT '1 Litre Keringet', 12, 1000, 122
    UNION ALL SELECT '18.9 Litre Keringet', 1, 18900, 125.4
) t ON t.name = p.name
SET p.bottles_per_case = IF(p.bottles_per_case = 0, t.bottles, p.bottles_per_case),
    p.ml_per_bottle    = IF(p.ml_per_bottle = 0, t.ml, p.ml_per_bottle),
    p.margin_per_case  = IF(p.margin_per_case = 0, t.margin, p.margin_per_case);
