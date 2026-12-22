<?php /* Author: Ilyes Ouarem */
include '../config.php';

// Log out only through the logout button (POST with the CSRF token), so another
// website cannot log people out with a simple link
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: dashboard.php");
  exit;
}
// An expired session has no token: there is nothing left to protect, just finish the logout
if (!empty($_SESSION["csrf"])) {
  csrf_check();
}

$_SESSION = [];
session_unset();
session_destroy();
header("Location: ../index.php");
?>