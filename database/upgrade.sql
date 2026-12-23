-- Upgrade a `pharmaa` database imported from an older copy of pharmaa.sql.
--
-- A database imported from the current pharmaa.sql is already up to date and
-- does not need this script. Every step below only changes what is still out
-- of date, so the script is safe to run again.
--
-- How to run it: in phpMyAdmin, select the `pharmaa` database, open the SQL
-- tab, paste this whole file and click "Go" (Exécuter).

-- --------------------------------------------------------
-- 1. Table for failed logins (used to slow down password guessing)
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `attempt_key` char(64) NOT NULL,
  `attempts` int NOT NULL,
  `first_attempt` bigint NOT NULL,
  PRIMARY KEY (`attempt_key`),
  KEY `idx_first_attempt` (`first_attempt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_bin;

-- A table created by an older copy of this script used an INT, which cannot
-- hold times after January 2038 (safe to run again)
ALTER TABLE `login_attempts` MODIFY `first_attempt` bigint NOT NULL;

-- Index on the attempt time, so deleting old attempts on every login stays
-- fast (safe to run again)
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'login_attempts' AND index_name = 'idx_first_attempt') = 0,
  'ALTER TABLE `login_attempts` ADD KEY `idx_first_attempt` (`first_attempt`)',
  'DO 0');
PREPARE upgrade_step FROM @sql;
EXECUTE upgrade_step;
DEALLOCATE PREPARE upgrade_step;

-- --------------------------------------------------------
-- 2. Pharmacy coordinates
-- --------------------------------------------------------
-- Older data stored the latitude in `longitude` and the longitude in
-- `latitude`. In Algeria the latitude (about 19 to 37) is always larger than
-- the longitude (about -9 to 12), so only rows whose `longitude` is larger
-- than their `latitude` are swapped back. Rows whose values are not plain
-- numbers are skipped, so they cannot make the update fail in strict mode.

UPDATE `pharmacien`
SET `longitude` = (@old_longitude := `longitude`),
    `longitude` = `latitude`,
    `latitude`  = @old_longitude
WHERE CASE
        WHEN `longitude` REGEXP '^-?[0-9]+([.][0-9]+)?$'
         AND `latitude`  REGEXP '^-?[0-9]+([.][0-9]+)?$'
        THEN `longitude` + 0 > `latitude` + 0
        ELSE 0
      END;

-- --------------------------------------------------------
-- 3. Product prices and types
-- --------------------------------------------------------
-- A price written with a comma (965,00) or a type with a trailing space
-- ('Médicament ') left the product edit form empty and blocked saving.

UPDATE `produit`
SET `prix_prod` = REPLACE(TRIM(`prix_prod`), ',', '.'),
    `type_prod` = TRIM(`type_prod`);

-- --------------------------------------------------------
-- 4. One account per username and per email
-- --------------------------------------------------------
-- Emails are now saved in lowercase, so A@x.com and a@x.com are the same.

UPDATE `pharmacien` SET `email` = LOWER(TRIM(`email`));

-- Unique keys, each added only when it does not exist yet.
--
-- If one of these steps fails with "Duplicate entry", two accounts share a
-- username or an email. Find them with the query below, change or delete one
-- of the two in phpMyAdmin, then run this script again:
--   SELECT username, COUNT(*) FROM pharmacien GROUP BY username HAVING COUNT(*) > 1;
--   SELECT email, COUNT(*) FROM pharmacien GROUP BY email HAVING COUNT(*) > 1;
--   SELECT username, COUNT(*) FROM admin GROUP BY username HAVING COUNT(*) > 1;

SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'pharmacien' AND index_name = 'uniq_pharmacien_username') = 0,
  'ALTER TABLE `pharmacien` ADD UNIQUE KEY `uniq_pharmacien_username` (`username`)',
  'DO 0');
PREPARE upgrade_step FROM @sql;
EXECUTE upgrade_step;
DEALLOCATE PREPARE upgrade_step;

SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'pharmacien' AND index_name = 'uniq_pharmacien_email') = 0,
  'ALTER TABLE `pharmacien` ADD UNIQUE KEY `uniq_pharmacien_email` (`email`)',
  'DO 0');
PREPARE upgrade_step FROM @sql;
EXECUTE upgrade_step;
DEALLOCATE PREPARE upgrade_step;

SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'admin' AND index_name = 'uniq_admin_username') = 0,
  'ALTER TABLE `admin` ADD UNIQUE KEY `uniq_admin_username` (`username`)',
  'DO 0');
PREPARE upgrade_step FROM @sql;
EXECUTE upgrade_step;
DEALLOCATE PREPARE upgrade_step;
