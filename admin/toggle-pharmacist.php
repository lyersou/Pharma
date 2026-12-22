<?php /* Author: Ilyes Ouarem */ include  '../config.php'; 

if (!isset($_SESSION['id_admin'])) {
  header('Location: login.php');
  exit;
}

// The link passes the new state: 1 = active, 0 = deactivated
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pharmacie_activé = (isset($_GET['pharmacie_activé']) && $_GET['pharmacie_activé'] === '1') ? 1 : 0;
$stmt = mysqli_prepare($conn, "UPDATE pharmacien SET pharmacie_activé = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "ii", $pharmacie_activé, $id);
mysqli_stmt_execute($stmt);
header("Location:pharmacists.php");
exit;
?>