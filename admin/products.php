<?php /* Author: Ilyes Ouarem */
include '../config.php';

// Logged-in admin only (see current_admin() in config.php)
$admin = current_admin($conn);

// The form was larger than PHP accepts: say so instead of silently doing nothing
if (post_too_large()) {
  header("location: products.php?m=" . urlencode("Envoi trop volumineux : choisissez une image plus légère."));
  exit;
}

if (isset($_POST['Ajouter'])) {
  csrf_check();
  $nom = trim(post_string('name'));
  $id_cat = post_string('categorie');
  $desc = post_string('desc');
  $prix = post_string('prix');
  $type = post_string('type');
  $id_cat = (int) $id_cat;

  // Check every field before anything is saved
  $error = product_form_error($conn, $nom, $id_cat, $desc, $prix, $type);
  if ($error !== null) {
    header("location: products.php?m=" . urlencode($error));
    exit;
  }

  $dup = mysqli_prepare($conn, "SELECT id_prod FROM `produit` WHERE `nom_prod` = ?");
  mysqli_stmt_bind_param($dup, "s", $nom);
  mysqli_stmt_execute($dup);
  mysqli_stmt_store_result($dup);
  if (mysqli_stmt_num_rows($dup) > 0) {
    header("location: products.php?m=Nom produit déjà pris");
    exit;
  }

  $image = save_uploaded_image(isset($_FILES['image']) ? $_FILES['image'] : []);
  if ($image === null) {
    header("location: products.php?m=" . urlencode(image_upload_error($_FILES['image'] ?? [])));
    exit;
  }

  $stmt = mysqli_prepare($conn, "INSERT INTO produit (nom_prod, id_cat, description_prod, prix_prod, type_prod, img, produit_activé) VALUES (?, ?, ?, ?, ?, ?, '1')");
  mysqli_stmt_bind_param($stmt, "sissss", $nom, $id_cat, $desc, $prix, $type, $image);
  try {
    $saved = mysqli_stmt_execute($stmt);
  } catch (mysqli_sql_exception $e) {
    $saved = false;
  }
  if (!$saved) {
    // Do not leave the uploaded image behind
    @unlink(__DIR__ . '/../assets/images/' . $image);
    header("location: products.php?m=" . urlencode("L'ajout du produit a échoué, veuillez réessayer."));
    exit;
  }
  header("location: products.php?ms=Nouveau produit ajouté avec succès");
  exit;
}

?>

<?php include_once("./includes/top.php"); ?>
<?php include_once("./includes/navbar.php"); ?>
<div class="container-fluid">
  <div class="row">
    <?php include "./includes/sidebar.php"; ?>

    <?php
    if (isset($_GET['ms'])) {

      $ms = get_string('ms');
      echo '
<div class="alert alert-success alert-dismissible fade show" role="alert">
'.h($ms).'
  <button type="button" class="close" data-dismiss="alert" aria-label="Close" name="alt">
    <span aria-hidden="true">&times;</span>
  </button>
</div>
';
    }

    ?>
    <?php
    if (isset($_GET['m'])) {

      $m = get_string('m');
      echo '
<div class="alert alert-warning alert-dismissible fade show" role="alert">
'.h($m).'
  <button type="button" class="close" data-dismiss="alert" aria-label="Close" name="alt">
    <span aria-hidden="true">&times;</span>
  </button>
</div>
';
    }

    ?>

<?php 
if (isset($_GET['msg'])){

  $msg=get_string('msg');
  echo'
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
  '.h($msg).'
    <button type="button" class="close" data-dismiss="alert" aria-label="Close" name="alt">
      <span aria-hidden="true">&times;</span>
    </button>
  </div>
  ';
  
  }

?>

    <?php
    if (isset($_GET['pd'])) {

      $pd = get_string('pd');
      echo '
<div class="alert alert-primary alert-dismissible fade show" role="alert">
'.h($pd).'
  <button type="button" class="close" data-dismiss="alert" aria-label="Close" name="alt">
    <span aria-hidden="true">&times;</span>
  </button>
</div>
';
    }

    ?>
    <div class="row">
      <div class="col-10">
        <h2>Produits</h2>

      </div>

      <div class="col-2">
        <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#ajouter_produit">
          Ajouter produit
        </button>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover">
        <thead>
          <tr>
            <th>Nom</th>
            <th>Image</th>
            <th>Prix</th>
            <th>Description</th>
            <th>Catégorie</th>
            <th>Type</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php
        $query = "SELECT * FROM produit JOIN categorie ON produit.id_cat = categorie.id_cat";
        $result = mysqli_query($conn, $query);
        while ($row = mysqli_fetch_array($result)) {



        ?>
            <tr>
              <td><?php echo h($row['nom_prod']); ?></td>
              <td><?php echo '<img src="../assets/images/' . h($row["img"]) . '" alt="Image" width="170" height="150">' ?></td>
              <td><?php echo h($row['prix_prod']); ?>DZ</td>
              <td><?php echo nl2br(h($row['description_prod'])); ?></td>
              <td><?php echo h($row['nom_cat']); ?></td>
              <td><?php echo h($row['type_prod']); ?></td>
              <td>
                <a href="edit-product.php?modifier=<?php echo h($row['id_prod']); ?>" class="btn btn-primary btn-sm" style="min-width: 96px;">Modifier</a>
              
                &nbsp;&nbsp;
                <?php

                if ($row['produit_activé'] == 1) {
                  echo '<p class="mb-1"><span class="badge badge-success">Actif</span></p><form method="POST" action="toggle-product.php" style="margin:0">' . csrf_field() . '<input type="hidden" name="id" value="' . h($row['id_prod']) . '"><input type="hidden" name="produit_activé" value="0"><p><button type="submit" class="btn btn-danger btn-sm" style="min-width: 96px;">Désactiver</button></p></form>';
                } else {
                  echo '<p class="mb-1"><span class="badge badge-secondary">Inactif</span></p><form method="POST" action="toggle-product.php" style="margin:0">' . csrf_field() . '<input type="hidden" name="id" value="' . h($row['id_prod']) . '"><input type="hidden" name="produit_activé" value="1"><p><button type="submit" class="btn btn-success btn-sm" style="min-width: 96px;">Activer</button></p></form>';
                }

                ?>
              </td>
            </tr>

          <?php } ?>
          </tbody>
      </table>

    </div>
  </div>

  <form action="" method="POST" enctype="multipart/form-data"><?php echo csrf_field(); ?>
    <div class="modal fade" id="ajouter_produit" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="exampleModalLabel">Ajouter un produit</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <div class="col-12">
              <div class="form-group">
                <label>Produit Nom</label>
                <input type="text" name="name" class="form-control" maxlength="50" required>
              </div>
            </div>

            <div class="col-12">
              <div class="form-group">
                <label>Catégorie Nom</label>
                <select class="form-control category_list" name="categorie" required>
                  <option value="">Sélectionner catégorie</option>
                  <?php
                  $sql = "SELECT * FROM categorie";
                  $result = mysqli_query($conn, $sql);
                  $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
                  mysqli_free_result($result);
                  foreach ($rows as $row) {
                    echo '<option value="' . h($row["id_cat"]) . '">' . h($row["nom_cat"]) . '</option>';
                  }
                  ?>
                </select>
              </div>
            </div>

            <div class="col-12">
              <div class="form-group">
                <label>Produit Description</label>
                <textarea class="form-control" name="desc" maxlength="1000" required></textarea>
              </div>
            </div>

            <div class="col-12">
              <div class="form-group">
                <label>Produit Prix</label>
                <input type="number" name="prix" class="form-control" min="0" step="any" required>
              </div>
            </div>

            <div class="col-12">
              <div class="form-group">
                <label>Produit Type</label>
                <select class="form-control" name="type" required>
                  <option value="">Sélectionner Type</option>
                  <option>Médicament</option>
                  <option>Biopharma</option>
                </select>
              </div>
            </div>

            <div class="col-12">
              <div class="form-group">
                <label>Produit Image</label>
                <input type="file" name="image" class="form-control" required accept="image/jpeg,image/png,image/gif,image/webp">
              </div>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" name="Ajouter">Ajouter</button>
          </div>
        </div>
      </div>
    </div>
  </form>

  <?php include_once("./includes/footer.php"); ?>