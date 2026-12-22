<?php /* Author: Ilyes Ouarem */ include  '../config.php'; 

// Logged-in admin only (see current_admin() in config.php)
$admin = current_admin($conn);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: index.php");
  exit;
}
csrf_check();

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$produit_activé = (isset($_POST['produit_activé']) && $_POST['produit_activé'] === '1') ? 1 : 0;
$stmt = mysqli_prepare($conn, "UPDATE produit SET produit_activé = ? WHERE id_prod = ?");
mysqli_stmt_bind_param($stmt, "ii", $produit_activé, $id);
mysqli_stmt_execute($stmt);
header("Location:products.php");
exit;
?>