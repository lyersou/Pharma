<?php /* Author: Ilyes Ouarem */
include '../config.php';

$row = current_pharmacist($conn);
$id = (int) $row["id"];

// The values stored for this account, shown in the form
$stored = function () use ($row) {
  return [$row['username'], $row['nom'], $row['prenom'], $row['adresse'], $row['email'],
    $row['num_tel'], $row['nom_pharmacie'], $row['longitude'], $row['latitude']];
};
list($username, $nom, $prenom, $address, $email, $num_tele, $nomph, $long, $lati) = $stored();

if (isset($_POST["submit"])) {
  csrf_check();
  // A field left empty keeps its current value
  $keep = function ($field, $current) {
    $value = trim(post_string($field));
    return $value === '' ? $current : $value;
  };
  $username = $keep('username', $username);
  $password = post_string('password');
  $confirmpassword = post_string('cpassword');
  $nom = $keep('nom', $nom);
  $prenom = $keep('prenom', $prenom);
  $address = $keep('adresse', $address);
  // Emails are saved in lowercase, so A@x.com and a@x.com count as the same
  $email = strtolower($keep('email', $email));
  $num_tele = $keep('num_tel', $num_tele);
  $nomph = $keep('nomph', $nomph);
  // Accept a comma as decimal separator (36,0786)
  $long = str_replace(',', '.', $keep('long', $long));
  $lati = str_replace(',', '.', $keep('lati', $lati));

  $error = pharmacist_form_error($conn, [
    'username' => $username, 'nom' => $nom, 'prenom' => $prenom, 'adresse' => $address,
    'email' => $email, 'num_tel' => $num_tele, 'nomph' => $nomph, 'long' => $long, 'lati' => $lati,
  ], $id);
  if ($error === null && $password !== '' && strlen($password) < 8) {
    $error = 'Le mot de passe doit contenir au moins 8 caractères';
  }
  if ($error === null && $password !== $confirmpassword) {
    $error = 'Le mot de passe ne correspond pas';
  }
  // Changing the password, the username or the email needs the current
  // password, so a session left open cannot be used to lock the owner out
  $sensitive = $password !== '' || $username !== $row['username'] || $email !== strtolower($row['email']);
  if ($error === null && $sensitive && !check_current_password($conn, 'pharmacien', $id, post_string('current_password'), $row['password'], $tooMany)) {
    $error = $tooMany ? 'Trop de tentatives. Réessayez dans 15 minutes.' : 'Votre mot de passe actuel est incorrect';
  }

  if ($error !== null) {
    $alert = js_alert($error);
  } else {
    // An empty password keeps the current one
    $hash = $password === '' ? $row['password'] : password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, "UPDATE `pharmacien` SET username=?, password=?, nom=?, prenom=?, adresse=?, email=?, num_tel=?, nom_pharmacie=?, longitude=?, latitude=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "ssssssssssi", $username, $hash, $nom, $prenom, $address, $email, $num_tele, $nomph, $long, $lati, $id);
    try {
      $saved = mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $e) {
      $saved = false;
    }
    if ($saved) {
      if ($password !== '') {
        // New password: keep this session, every other one is logged out
        session_regenerate_id(true);
        $_SESSION['pw_pharmacien'] = password_fingerprint($hash);
      }
      header("Location: dashboard.php");
      exit;
    }
    $alert = js_alert("La modification a échoué (nom d'utilisateur ou email déjà utilisé ?), veuillez réessayer.");
  }
  // Nothing was saved (success leaves the page above): show the stored
  // values again, not the rejected ones, so nobody thinks they were changed
  list($username, $nom, $prenom, $address, $email, $num_tele, $nomph, $long, $lati) = $stored();
}

?>



<!DOCTYPE html>
<html lang="fr">

<head>
  <title>Pharma Finder</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

  <link href="https://fonts.googleapis.com/css?family=Rubik:400,700|Crimson+Text:400,400i" rel="stylesheet">

  <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/css/owl.carousel.min.css">
  

  <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>
<?php if (!empty($alert)) { echo $alert; } ?>

<div class="site-wrap">
        <div class="site-navbar py-2">
            <div class="container">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="logo">
                        <div class="site-logo">
                            <a href="../index.php"><img src="../assets/images/pharma1.png" alt="Image" width="60"></a>
                        </div>
                    </div>
                    <div class="main-nav d-none d-lg-block">
            <nav class="site-navigation text-right text-md-center" >
              <ul class="site-menu js-clone-nav d-none d-lg-block">
                <li class="active"><a href="dashboard.php?id=<?php echo "$id"; ?>">Retour à votre espace</a></li>
              </ul>
            </nav>
          </div>
                    <div class="icons">
                        <a href="#" class="dropdown-toggle " data-toggle="dropdown"><?php echo h(strtoupper("$nom $prenom ")); ?></a>
                        <ul class="dropdown-menu">
                            <ul class="dropdown">
                                <li><a href="edit-profile.php?id=<?php echo "$id"; ?>" >Modifier votre compte</a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</li>
                                <li><form method="POST" action="logout.php" style="display:inline; margin:0"><?php echo csrf_field(); ?><button type="submit" style="background:none; border:none; padding:0; color:inherit; font:inherit; cursor:pointer">Se deconnecter</button></form></li>
                            </ul>
                        </ul>
                        <a href="#" class="site-menu-toggle js-menu-toggle ml-3 d-inline-block d-lg-none"><span
                                class="icon-menu"></span></a>
                    </div>
                </div>
            </div>
        </div>

    <div class="bg-light py-3">
      <div class="container">
        <div class="row">
          <div class="col-md-12 mb-0">
            <a >Modifier votre compte</a> 
        </div>
        </div>
      </div>
    </div>

    <div class="site-section">
      <div class="container">
        <div class="row">
          <div class="col-md-12">
            <h2 class="h3 mb-5 text-black">Modifier vos informations</h2>
          </div>
          <div class="col-md-12">
    
            <form action="#" method="post"><?php echo csrf_field(); ?>
    
              <div class="p-6 p-lg-5 ">
                <div class="form-group row">
                  <div class="col-md-12">
                    <label for="c_fname" class="text-black"style="margin-left:11%;width:800px;">Nom utilisateur</label>
                    <input name ="username" type="text" class="form-control"style="margin-left:11%;width:800px;" placeholder="<?php echo h($username);?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                    <input name="password" type="password" class="form-control"style="margin-left:11%;width:800px;" autocomplete="new-password">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Confirmer le nouveau mot de passe</label>
                    <input name="cpassword" type="password" class="form-control"style="margin-left:11%;width:800px;" autocomplete="new-password">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Mot de passe actuel (obligatoire pour changer le mot de passe, le nom d'utilisateur ou l'email)</label>
                    <input name="current_password" type="password" class="form-control"style="margin-left:11%;width:800px;" autocomplete="current-password">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Nom</label>
                    <input name="nom" type="text" class="form-control"style="margin-left:11%;width:800px;" placeholder="<?php echo h($nom);?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Prénom</label>
                    <input name="prenom" type="text" class="form-control"style="margin-left:11%;width:800px;" placeholder="<?php echo h($prenom);?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Adresse</label>
                    <input name="adresse" type="text" class="form-control"style="margin-left:11%;width:800px;" placeholder="<?php echo h($address);?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Email</label>
                    <input name="email" type="email" class="form-control"style="margin-left:11%;width:800px;" placeholder="<?php echo h($email);?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Num de téléphonne</label>
                    <input name="num_tel" type="text" class="form-control"style="margin-left:11%;width:800px;" placeholder="<?php echo h($num_tele);?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Nom de votre pharmacie</label>
                    <input name="nomph" type="text" class="form-control"style="margin-left:11%;width:800px;" placeholder="<?php echo h($nomph);?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Longitude de votre pharmacie</label>
                    <input name="long" type="text" class="form-control"style="margin-left:11%;width:800px;" placeholder="<?php echo h($long);?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Latitude de votre pharmacie</label>
                    <input name="lati" type="text" class="form-control"style="margin-left:11%;width:800px;" placeholder="<?php echo h($lati);?>">
                  </div>
                </div>
              </div>
              <div class="form-group row">
                <div class="col-lg-12">
                  <input type="submit" name ='submit' class=" btn-lg btn-block"style="margin-left:30%;width: 450px;" value="MODIFIER">
                </div>
              </div>
            </form>
          </div>
          
        </div>
      </div>
    </div>

    <footer class="site-footer">
      <div class="container">
        
        <div class="row pt-5 mt-5 text-center">
          <div class="col-md-12">
            <p>
            Bienvenue à <a href="../index.php" target="_blank">Pharma Finder</a> <span aria-hidden="true">&hearts;</span>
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