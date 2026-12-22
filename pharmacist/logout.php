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

// Log out of the pharmacist role only: an admin logged in with the same
// browser stays logged in
unset($_SESSION['id'], $_SESSION['pw_pharmacien']);
session_regenerate_id(true);
header("Location: ../index.php");
?>