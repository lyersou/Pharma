-- One-time fix for databases imported before the coordinates were corrected.
--
-- Older versions of pharmaa.sql stored the latitude in the `longitude` column and
-- the longitude in the `latitude` column. This swaps the two values back.
--
-- Only rows that are actually reversed are changed: in Algeria the latitude
-- (about 19 to 37) is always larger than the longitude (about -9 to 12), so a row
-- whose `longitude` is larger than its `latitude` has the values swapped.
-- Pharmacies that signed up through the form already have the right values and
-- are left alone, and running the script a second time changes nothing.
--
-- Run it in phpMyAdmin (SQL tab of the `pharmaa` database).

UPDATE `pharmacien`
SET `longitude` = (@old_longitude := `longitude`),
    `longitude` = `latitude`,
    `latitude`  = @old_longitude
-- Rows whose values are not plain numbers are skipped (CASE only compares numbers),
-- so they cannot make the whole UPDATE fail in strict SQL mode.
WHERE CASE
        WHEN `longitude` REGEXP '^-?[0-9]+([.][0-9]+)?$'
         AND `latitude`  REGEXP '^-?[0-9]+([.][0-9]+)?$'
        THEN `longitude` + 0 > `latitude` + 0
        ELSE 0
      END;
