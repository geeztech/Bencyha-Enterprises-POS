-- Allow half quantities (e.g. 2.5 packs: a half pack of 500ml Dasani).
-- For databases created from schema.sql before version 1.1.0. Safe to run more than once.
ALTER TABLE `stock_counts`
    MODIFY `received` DECIMAL(10,2) NOT NULL DEFAULT 0,
    MODIFY `closing`  DECIMAL(10,2) NOT NULL DEFAULT 0;
