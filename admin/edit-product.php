<?php /* Author: Ilyes Ouarem */
include '../config.php';
// Logged-in admin only (see current_admin() in config.php)
$admin = current_admin($conn);

$id = isset($_GET['modifier']) ? (int) $_GET['modifier'] : 0;

// The product must exist, both to show the form and to save it
$stmt = mysqli_prepare($conn, "SELECT id_prod FROM produit WHERE id_prod = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) === 0) {
  flash("Ce produit n'existe pas", 'danger'); header("Location: products.php");
  exit;
}
// The form was larger than PHP accepts: say so instead of silently losing the changes
if (post_too_large()) {
  flash("Envoi trop volumineux : choisissez une image plus légère.", 'danger'); header("Location: products.php");
  exit;
}
if (isset($_POST['Modifier'])) {
  csrf_check();
  $nom = trim(post_string('name'));
  $id_cat = (int) post_string('categorie');
  $desc = post_string('desc');
  $prix = post_string('prix');
  $type = post_string('type');

  // Check every field before anything is saved
  $error = product_form_error($conn, $nom, $id_cat, $desc, $prix, $type);
  if ($error !== null) {
    flash($error, 'danger'); header("Location: products.php");
    exit;
  }

  // Another product with the same name? (the product itself does not count)
  $duplicate = mysqli_prepare($conn, "SELECT id_prod FROM `produit` WHERE `nom_prod` = ? AND id_prod != ?");
  mysqli_stmt_bind_param($duplicate, "si", $nom, $id);
  mysqli_stmt_execute($duplicate);
  mysqli_stmt_store_result($duplicate);
  if (mysqli_stmt_num_rows($duplicate) > 0) {
    flash("Le nom du produit existe déjà.", 'danger'); header("Location: products.php");
    exit;
  }

  $newImage = !empty($_FILES['image']['name']);
  if ($newImage) {
    // A new image was uploaded
    $image = save_uploaded_image(isset($_FILES['image']) ? $_FILES['image'] : []);
    if ($image === null) {
      flash(image_upload_error($_FILES['image']), 'danger'); header("Location: products.php");
      exit;
    }
  } else {
    // No new image: keep the current one
    $stmt = mysqli_prepare($conn, "SELECT img FROM produit WHERE id_prod = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $current = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $image = $current ? $current['img'] : '';
  }

  $stmt = mysqli_prepare($conn, "UPDATE produit SET nom_prod = ?, id_cat = ?, description_prod = ?, prix_prod = ?, type_prod = ?, img = ? WHERE id_prod = ?");
  mysqli_stmt_bind_param($stmt, "sissssi", $nom, $id_cat, $desc, $prix, $type, $image, $id);
  try {
    $saved = mysqli_stmt_execute($stmt);
  } catch (mysqli_sql_exception $e) {
    $saved = false;
  }
  if (!$saved) {
    if ($newImage) {
      // Do not leave the uploaded image behind
      @unlink(__DIR__ . '/../assets/images/' . $image);
    }
    flash("La modification a échoué, veuillez réessayer.", 'danger'); header("Location: products.php");
    exit;
  }

  flash("Modification Terminée", 'success'); header("Location: products.php");
  exit;
}

include_once("./includes/top.php");
include_once("./includes/navbar.php");
?>

 

<div class="container-fluid">
  <div class="row">
    <?php include "./includes/sidebar.php"; ?>

    <div class="col-10">
      <h2>Modifier Produit</h2>
    </div>
  </div>

  <!-- Edit Product Modal start -->
  <?php
  $stmt1 = mysqli_prepare($conn, "SELECT * FROM produit JOIN categorie ON produit.id_cat = categorie.id_cat WHERE id_prod = ?");
  mysqli_stmt_bind_param($stmt1, "i", $id);
  mysqli_stmt_execute($stmt1);
  $result = mysqli_stmt_get_result($stmt1);
  $row = mysqli_fetch_assoc($result);
  ?>
  <form action="" method="POST" enctype="multipart/form-data"><?php echo csrf_field(); ?>
    <div class="modal-body" style="margin-left:35%;width: 650px;">
      <div class="col-12">
        <div class="form-group">
          <label>Produit Nom</label>
          <input type="text" name="name" class="form-control" maxlength="50" required value="<?php echo htmlspecialchars($row['nom_prod']); ?>">
        </div>
      </div>

      <div class="col-12">
        <div class="form-group">
          <label>Catégorie Nom</label>
          <select class="form-control category_list" name="categorie" required>
            <option value="">Sélectionner catégorie</option>
            <?php
            $sql = "SELECT * FROM categorie";
            $result_cat = mysqli_query($conn, $sql);
            while ($cat = mysqli_fetch_assoc($result_cat)) {
              $selected = ($cat['id_cat'] == $row['id_cat']) ? 'selected' : '';
              echo '<option value="' . h($cat["id_cat"]) . '" ' . $selected . '>' . htmlspecialchars($cat["nom_cat"]) . '</option>';
            }
            mysqli_free_result($result_cat);
            ?>
          </select>
        </div>
      </div>

      <div class="col-12">
        <div class="form-group">
          <label>Produit Description</label>
          <textarea name="desc" class="form-control" maxlength="1000" required><?php echo htmlspecialchars($row['description_prod']); ?></textarea>
        </div>
      </div>

      <div class="col-12">
        <div class="form-group">
          <label>Produit Prix</label>
          <input type="number" name="prix" class="form-control" min="0" step="any" required value="<?php echo htmlspecialchars($row['prix_prod']); ?>">
        </div>
      </div>

      <div class="col-12">
        <div class="form-group">
          <label>Produit Type</label>
          <select class="form-control" name="type" required>
            <option value="">Sélectionner Type</option>
            <option <?php echo ($row['type_prod'] == 'Médicament') ? 'selected' : ''; ?>>Médicament</option>
            <option <?php echo ($row['type_prod'] == 'Biopharma') ? 'selected' : ''; ?>>Biopharma</option>
          </select>
        </div>
      </div>

      <div class="col-12">
        <div class="form-group">
          
            <img src="../assets/images/<?php echo h($row['img']); ?>" alt="<?php echo h($row['img']); ?>" style="width: 200px;">
          
          <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
        </div>
      </div>
      <br>
      <button type="submit" class="btn btn-primary" name="Modifier" style="margin-left:73%;">Modifier</button>
      <a href="products.php" class="btn btn-secondary">Fermer</a>
    </div>
  </form>
</div>

<?php include_once("./includes/footer.php"); ?>