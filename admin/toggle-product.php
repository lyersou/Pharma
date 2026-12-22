<?php /* Author: Ilyes Ouarem */ include  '../config.php'; 

if (!isset($_SESSION['id_admin'])) {
  header('Location: login.php');
  exit;
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$produit_activé = (isset($_GET['produit_activé']) && $_GET['produit_activé'] === '1') ? 1 : 0;
$stmt = mysqli_prepare($conn, "UPDATE produit SET produit_activé = ? WHERE id_prod = ?");
mysqli_stmt_bind_param($stmt, "ii", $produit_activé, $id);
mysqli_stmt_execute($stmt);
header("Location:products.php");
exit;
?>