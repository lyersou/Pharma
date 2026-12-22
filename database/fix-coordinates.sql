-- One-time fix for databases imported before the coordinates were corrected.
--
-- Older versions of pharmaa.sql stored the latitude in the `longitude` column and
-- the longitude in the `latitude` column. This swaps the two values back for
-- every pharmacist row.
--
-- Run it ONCE, in phpMyAdmin (SQL tab of the `pharmaa` database). Running it a
-- second time swaps the values back again. A database imported from the current
-- pharmaa.sql is already correct and does not need it.

UPDATE `pharmacien`
SET `longitude` = (@old_longitude := `longitude`),
    `longitude` = `latitude`,
    `latitude`  = @old_longitude;
