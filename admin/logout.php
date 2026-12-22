<?php /* Author: Ilyes Ouarem */
include '../config.php';

// Log out only through the logout button (POST with the CSRF token), so another
// website cannot log people out with a simple link
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: index.php");
  exit;
}
// An expired session has no token: there is nothing left to protect, just finish the logout
if (!empty($_SESSION["csrf"])) {
  csrf_check();
}

// Log out of the admin role only: a pharmacist logged in with the same
// browser stays logged in
unset($_SESSION['id_admin'], $_SESSION['pw_admin']);
session_regenerate_id(true);
header("Location: login.php");
?>