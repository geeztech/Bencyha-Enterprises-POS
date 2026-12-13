-- Monthly Profit & Loss statement (version 1.3.0). Safe to run more than once.
--
-- products: pack details shown on the P&L
--   bottles_per_case  bottles in one case/crate
--   ml_per_bottle     size of one bottle in ml
--   margin_per_case   distributor margin earned on one case (Gross Margin = cases sold x margin)
-- monthly_costs: costs keyed in once a month on the P&L page (salaries, rent, internet,
--   discounts, vehicle replacement figures...). Daily sheet expenses are added automatically.

DROP PROCEDURE IF EXISTS bencyha_add_column;
DELIMITER //
CREATE PROCEDURE bencyha_add_column(IN p_table VARCHAR(64), IN p_column VARCHAR(64), IN p_definition VARCHAR(255))
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_column) THEN
        SET @sql = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE statement FROM @sql;
        EXECUTE statement;
        DEALLOCATE PREPARE statement;
    END IF;
END //
DELIMITER ;

CALL bencyha_add_column('products', 'bottles_per_case', 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER `returnable`');
CALL bencyha_add_column('products', 'ml_per_bottle', 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER `bottles_per_case`');
CALL bencyha_add_column('products', 'margin_per_case', 'DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER `ml_per_bottle`');
DROP PROCEDURE bencyha_add_column;

CREATE TABLE IF NOT EXISTS `monthly_costs` (
    `month`    CHAR(7)       NOT NULL,  -- YYYY-MM
    `line_key` VARCHAR(40)   NOT NULL,  -- see application/config/pnl.php
    `amount`   DECIMAL(12,2) NOT NULL DEFAULT 0,
    PRIMARY KEY (`month`, `line_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
