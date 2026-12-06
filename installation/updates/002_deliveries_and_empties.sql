-- Opening stock for the first sheet, delivery documents and empty crates (version 1.2.0).
-- Safe to run more than once.
--
-- Empties (crates) are tracked for returnable glass-bottle products (products.returnable = 1):
--   empties in store = opening empties + crates sold - empties collected by the supplier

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

CALL bencyha_add_column('products', 'returnable', 'TINYINT NOT NULL DEFAULT 0 AFTER `unit_price`');
CALL bencyha_add_column('stock_counts', 'opening', 'DECIMAL(10,2) NULL AFTER `product_id`');
CALL bencyha_add_column('stock_counts', 'empties_opening', 'DECIMAL(10,2) NULL');
CALL bencyha_add_column('stock_counts', 'empties_collected', 'DECIMAL(10,2) NOT NULL DEFAULT 0');
DROP PROCEDURE bencyha_add_column;

-- Glass bottles that come in returnable crates
UPDATE `products` SET `returnable` = 1 WHERE `name` IN ('200ml', '300ml', '500ml');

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
