-- Run once on an existing database (keeps your data)
USE campus_food;
ALTER TABLE reservations ADD COLUMN quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER code;
