<?php /* Author: Ilyes Ouarem */
include '../config.php';

// Logged-in admin only (see current_admin() in config.php)
$admin = current_admin($conn);

if (isset($_POST["Modifier"])) {
    csrf_check();
    $id = (int) $_POST["id_admin"];
    $nom = trim(post_string('nom'));
    $pass = post_string('password');

    // The username must be filled in, storable and not used by another admin
    $error = null;
    if ($nom === '' || !storable_text($nom) || strlen($nom) > 255) {
        $error = "Nom d'utilisateur invalide";
    } else {
        $dup = mysqli_prepare($conn, "SELECT id_admin FROM `admin` WHERE username = ? AND id_admin != ?");
        mysqli_stmt_bind_param($dup, "si", $nom, $id);
        mysqli_stmt_execute($dup);
        mysqli_stmt_store_result($dup);
        if (mysqli_stmt_num_rows($dup) > 0) {
            $error = "Ce nom d'utilisateur est déjà pris";
        }
    }
    if ($error === null && $pass !== '' && strlen($pass) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères';
    }
    // Changing a password or a username needs the logged-in admin's own
    // current password, so a session left open cannot be used to take over
    // or lock out an account
    $target = mysqli_prepare($conn, "SELECT username FROM `admin` WHERE id_admin = ?");
    mysqli_stmt_bind_param($target, "i", $id);
    mysqli_stmt_execute($target);
    $targetRow = mysqli_fetch_assoc(mysqli_stmt_get_result($target));
    if ($error === null && !$targetRow) {
        $error = "Cet administrateur n'existe pas";
    }
    $sensitive = $pass !== '' || ($targetRow && $nom !== $targetRow['username']);
    if ($error === null && $sensitive && !check_current_password($conn, 'admin', $admin['id_admin'], post_string('current_password'), $admin['password'], $tooMany)) {
        $error = $tooMany ? 'Trop de tentatives. Réessayez dans 15 minutes.' : 'Votre mot de passe actuel est incorrect';
    }
    if ($error !== null) {
        header("Location:index.php?msg=" . urlencode($error));
        exit;
    }

    if ($pass === '') {
        // An empty password keeps the current one
        $stmt = mysqli_prepare($conn, "UPDATE `admin` SET `username` = ? WHERE id_admin = ?");
        mysqli_stmt_bind_param($stmt, "si", $nom, $id);
    } else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE `admin` SET `username` = ?, `password` = ? WHERE id_admin = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $nom, $hash, $id);
    }
    try {
        $saved = mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $e) {
        $saved = false; // e.g. the username was taken at the same moment
    }
    if (!$saved) {
        header("Location:index.php?msg=" . urlencode("La modification a échoué (nom d'utilisateur déjà pris ?)"));
        exit;
    }
    if ($pass !== '' && $id === (int) $admin['id_admin']) {
        // The admin changed their own password: keep this session, end the others
        session_regenerate_id(true);
        $_SESSION['pw_admin'] = password_fingerprint($hash);
    }
    header("Location:index.php?msg=Modification Terminée");
    exit;
}

// The page's HTML starts here, after every redirect above
include "./includes/top.php";
include "./includes/navbar.php";
?>

<div class="container-fluid">
    <div class="row">
        <?php include "./includes/sidebar.php"; ?>

        <?php if (isset($_GET['msg'])) : ?>
            <div class="alert alert-primary alert-dismissible fade show" role="alert">
                <?php echo h(get_string('msg')); ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close" name="alt">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <h2>Admin</h2>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Id</th>
                        <th>Nom utilisateur</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT * FROM admin";
                    $result = mysqli_query($conn, $sql);
                    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

                    foreach ($rows as $row) {
                        echo '<tr>';
                        echo '<td>' . $row["id_admin"] . '</td>';
                        echo '<td>' . h($row["username"]) . '</td>';
                        echo '<td>
                              <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modifier' . $row['id_admin'] . '">
                                  Modifier
                              </button>
                              </td>';
                        echo '</tr>';
                    }
                    mysqli_free_result($result);
                    ?>
                </tbody>
            </table>
        </div>

        <?php foreach ($rows as $row) : ?>
            <form action="" method="POST"><?php echo csrf_field(); ?>
                <div class="modal fade" id="modifier<?php echo $row['id_admin']; ?>" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="exampleModalLabel">Modifier</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="col-12">
                                    <div class="form-group">
                                        <label>Nom</label>
                                        <input type="text" name="nom" class="form-control" placeholder="Enter Nom" required value="<?php echo h($row['username']); ?>">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label>Password</label>
                                        <input type="password" name="password" class="form-control" placeholder="Laisser vide pour ne pas changer" autocomplete="new-password">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label>Votre mot de passe actuel</label>
                                        <input type="password" name="current_password" class="form-control" placeholder="Obligatoire pour changer un nom ou un mot de passe" autocomplete="current-password">
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <input type="hidden" name="id_admin" value="<?php echo $row['id_admin']; ?>">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                                <button type="submit" class="btn btn-primary" name="Modifier">Modifier</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        <?php endforeach; ?>

    </div>
</div>

<?php include "./includes/footer.php"; ?>