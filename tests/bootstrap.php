<?php
// Loaded once before the PHP tests. It loads config.php the same way every
// page does, so the tests use the real helper functions and database.
// The database needs the sample data from database/pharmaa.sql; set DB_HOST,
// DB_PORT, DB_USER, DB_PASS and DB_NAME if yours is not the WampServer default.

require __DIR__ . '/../vendor/autoload.php';

// Start the session without cookies or cache headers: the tests run on the
// command line, where PHPUnit has already printed text, so headers cannot be sent.
ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');
session_start();

$_SERVER['REMOTE_ADDR'] = '198.51.100.1';

require __DIR__ . '/../config.php';

// Make the database connection available to the test classes
$GLOBALS['conn'] = $conn;
