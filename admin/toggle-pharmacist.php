<?php /* Author: Ilyes Ouarem */ include  '../config.php'; 

// Logged-in admin only (see current_admin() in config.php)
$admin = current_admin($conn);

// The form sends the new state: 1 = active, 0 = deactivated
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: index.php");
  exit;
}
csrf_check();

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$pharmacie_activé = (isset($_POST['pharmacie_activé']) && $_POST['pharmacie_activé'] === '1') ? 1 : 0;
$stmt = mysqli_prepare($conn, "UPDATE pharmacien SET pharmacie_activé = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "ii", $pharmacie_activé, $id);
mysqli_stmt_execute($stmt);
header("Location:pharmacists.php");
exit;
?>