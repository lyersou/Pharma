<?php /* Author: Ilyes Ouarem */
include '../config.php';
$row = current_pharmacist($conn);
$id = (int) $row["id"];
$id_phar = $id;
$nom = $row["nom"];
$prenom = $row["prenom"];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmer'])) {
    csrf_check();
    $qtValues = (isset($_POST["qt"]) && is_array($_POST["qt"])) ? $_POST["qt"] : [];
    $idProdValues = (isset($_POST["id_prod"]) && is_array($_POST["id_prod"])) ? $_POST["id_prod"] : [];

    // Only active products can be updated from this page
    $active = [];
    $res = mysqli_query($conn, "SELECT id_prod FROM produit WHERE produit_activé='1'");
    while ($p = mysqli_fetch_assoc($res)) {
        $active[(int) $p['id_prod']] = true;
    }

    // Replace the stock of the posted products only: the stock of products
    // not shown here (deactivated ones) is kept
    $delete = mysqli_prepare($conn, "DELETE FROM produit_dans_pharmacie WHERE id = ? AND id_prod = ?");
    $insert = mysqli_prepare($conn, "INSERT INTO produit_dans_pharmacie (id, id_prod, quantite) VALUES (?, ?, ?)");
    mysqli_begin_transaction($conn);
    foreach ($qtValues as $index => $qt) {
        $id_prod = isset($idProdValues[$index]) ? (int) $idProdValues[$index] : 0;
        $qt = is_string($qt) ? trim($qt) : '';
        if (!isset($active[$id_prod]) || !ctype_digit($qt)) {
            continue; // unknown product, empty, negative or non-numeric quantity
        }
        $qt = (int) $qt;
        mysqli_stmt_bind_param($delete, "ii", $id, $id_prod);
        mysqli_stmt_execute($delete);
        mysqli_stmt_bind_param($insert, "iii", $id, $id_prod, $qt);
        mysqli_stmt_execute($insert);
    }
    mysqli_commit($conn);
    $successMessage = 'Confirmation successful!';
}

// Current quantities, to pre-fill the form
$stock = [];
$stmt = mysqli_prepare($conn, "SELECT id_prod, quantite FROM produit_dans_pharmacie WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($s = mysqli_fetch_assoc($res)) {
    $stock[(int) $s['id_prod']] = $s['quantite'];
}
?>
<!DOCTYPE html>
<html lang="">
<head>
    <title>Pharma Finder | <?php echo h(strtoupper("$nom $prenom ")); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="https://fonts.googleapis.com/css?family=Rubik:400,700|Crimson+Text:400,400i" rel="stylesheet">
    <link rel="stylesheet" href="../fonts/icomoon/style.css">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    
    <link rel="stylesheet" href="../assets/css/owl.carousel.min.css">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="site-wrap">
        <div class="site-navbar py-2">
            <div class="container">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="logo">
                        <div class="site-logo">
                            <a href="../index.php"><img src="../assets/images/pharma1.png" alt="Image" width="60"></a>
                        </div>
                    </div>
                    <div class="icons">
                        <a href="#" class="dropdown-toggle " data-toggle="dropdown"><?php echo h(strtoupper("$nom $prenom ")); ?></a>
                        <ul class="dropdown-menu">
                            <ul class="dropdown">
                                <li><a href="edit-profile.php?id=<?php echo "$id_phar"; ?>" >Modifier votre compte</a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</li>
                                <li><form method="POST" action="logout.php" style="display:inline; margin:0"><?php echo csrf_field(); ?><button type="submit" style="background:none; border:none; padding:0; color:inherit; font:inherit; cursor:pointer">Se déconnecter</button></form></li>
                            </ul>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <div class="bg-light py-3">
            <div class="container">
                <div class="row">
                    <div class="col-md-12 mb-0">
                        <u class="text-black">Bienvenue dans votre espace <?php echo h(strtoupper("$nom $prenom ")); ?></u>
                    </div>
                </div>
            </div>
        </div>
        <div class="site-section">
            <div class="container">
                <div class="row mb-5">
                    <form class="col-md-12" method="post"><?php echo csrf_field(); ?>
                        <div class="site-blocks-table">
                        <?php if (!empty($successMessage)) : ?>
                            <div class="alert alert-success"><?php echo $successMessage; ?></div>
                        <?php endif; ?>
                            <h3>Veuillez saisir vos informations</h3>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th class="product-thumbnail">Image</th>
                                        <th class="product-name">Produit</th>
                                        <th class="product-type">Type</th>
                                        <th class="product-price">Prix</th>
                                        <th class="product-quantity">Quantité</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $sql = "SELECT * FROM produit WHERE produit_activé='1'";
                                    $result = mysqli_query($conn, $sql);
                                    if (mysqli_num_rows($result) > 0) {
                                        while ($row = mysqli_fetch_assoc($result)) {
                                            $id_prod = $row['id_prod'];
                                            $nom_prod = $row['nom_prod'];
                                            $type_prod = $row['type_prod'];
                                            $prix_prod = $row['prix_prod'];
                                            $img = $row['img'];
                                    ?>
                                            <tr>
                                                <td class="product-thumbnail">
                                                    <?php echo '<img src="../assets/images/' . h($img) . '" alt="Image" height=200px width=230px>'; ?>
                                                </td>
                                                <td class="product-name">
                                                    <h3><?php echo h($nom_prod); ?></h3>
                                                </td>
                                                <td class="product-type">
                                                    <h4><?php echo h($type_prod); ?></h4>
                                                </td>
                                                <td class="product-price">
                                                    <p><?php echo h($prix_prod); ?> DZ</p>
                                                </td>
                                                <td>
                                                    <div class="input-group mb-3 ml-3">
                                                        <div class="input-group-prepend">
                                                            <div style="text-align: center; ">
                                                                <input type="number" name="qt[]" min="0" step="1" placeholder="Entrer votre quantité" value="<?php echo isset($stock[(int) $id_prod]) ? h($stock[(int) $id_prod]) : ''; ?>" required>
                                                                <input type="hidden" name="id_prod[]" value="<?php echo h($id_prod); ?>">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                    <?php
                                        }
                                    }
                                    ?>
                                </tbody>
                            </table>
                            <button type="submit" name="confirmer" class="btn btn-outline-dark" style="margin-left: 850px;">Confirmer votre liste</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <footer class="site-footer">
            <div class="container">
                <div class="row pt-5 mt-5 text-center">
                    <div class="col-md-12">
                        <p>
                            Bienvenue à <a href="../index.php" target="_blank">Pharma Finder</a> <i class="icon-heart" aria-hidden="true"></i>
                        </p>
                    </div>
                </div>
            </div>
        </footer>
    </div>
    <script src="../assets/js/jquery-3.3.1.min.js"></script>
    <script src="../assets/js/popper.min.js"></script>
    <script src="../assets/js/bootstrap.min.js"></script>
</body>
</html>
