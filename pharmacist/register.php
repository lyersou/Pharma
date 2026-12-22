<?php /* Author: Ilyes Ouarem */
include  '../config.php';
// Already logged in as a pharmacist: no need to sign up again
if(!empty($_SESSION["id"])){
  header("Location: dashboard.php");
  exit;
}
if (isset($_POST["submit"])){
  csrf_check();
  $post = function ($field) {
    return trim(post_string($field));
  };
  $username = $post('username');
  $password = post_string('password');
  $confirmpassword = post_string('cpassword');
  $nom = $post('nom');
  $prenom = $post('prenom');
  $address = $post('adresse');
  // Emails are saved in lowercase, so A@x.com and a@x.com count as the same
  $email = strtolower($post('email'));
  $num_tele = $post('num_tel');
  $nomph = $post('nomph');
  // Accept a comma as decimal separator (36,0786)
  $long = str_replace(',', '.', $post('long'));
  $lati = str_replace(',', '.', $post('lati'));

  // At most 10 sign-up submissions per address every 15 minutes: the form
  // says when a username or email is already used, and this keeps anyone
  // from using it to check long lists of accounts
  $signupLimits = [hash('sha256', 'signup|' . client_ip()) => 10];
  $tooMany = attempts_blocked($conn, $signupLimits);
  attempts_record_failure($conn, $signupLimits);

  $error = $tooMany ? 'Trop de tentatives d\'inscription. Réessayez dans 15 minutes.' : pharmacist_form_error($conn, [
    'username' => $username, 'nom' => $nom, 'prenom' => $prenom, 'adresse' => $address,
    'email' => $email, 'num_tel' => $num_tele, 'nomph' => $nomph, 'long' => $long, 'lati' => $lati,
  ]);
  if ($error === null && strlen($password) < 8) {
    $error = 'Le mot de passe doit contenir au moins 8 caractères';
  }
  if ($error === null && $password !== $confirmpassword) {
    $error = 'Le mot de passe ne correspond pas';
  }

  if ($error !== null) {
    $alert = js_alert($error);
  } else {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, "INSERT INTO `pharmacien`(username,password,nom,prenom,adresse,email,num_tel,nom_pharmacie,longitude,latitude,pharmacie_activé,état) VALUES(?,?,?,?,?,?,?,?,?,?,'1','en attente')");
    mysqli_stmt_bind_param($stmt, "ssssssssss", $username, $hash, $nom, $prenom, $address, $email, $num_tele, $nomph, $long, $lati);
    try {
      $saved = mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $e) {
      $saved = false;
    }
    if ($saved) {
      // The account waits for the admin's validation before it can log in
      header("Location: login.php?inscrit=1");
      exit;
    }
    $alert = js_alert("L'inscription a échoué (nom d'utilisateur ou email déjà utilisé ?), veuillez réessayer.");
  }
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
            <li class="active"><a href="../index.php">Accueil</a></li>
            <li><a href="../products.php">Produits</a></li>
            <li><a href="../pharmacies.php">Pharmacies</a></li> 
          </ul>
        </nav>
      </div>
      <div class="icons">
        <div class="main-nav d-none d-lg-block">
          <nav class="site-navigation text-right text-md-center" >
            <ul class="site-menu js-clone-nav d-none d-lg-block">
              <li><a href="#" class="dropdown-toggle " data-toggle="dropdown">S'inscrire</a>
                <ul class="dropdown-menu">
                  <ul class="dropdown">
                    <li><a href="register.php">Pharmacien</a></li>
                  </ul> 
                </ul>
                <a href="#" class="site-menu-toggle js-menu-toggle ml-3 d-inline-block d-lg-none"><span class="icon-menu"></span></a>
              </li>
              <li ><a href="#" class="dropdown-toggle " data-toggle="dropdown">Se connecter</a>
                <ul class="dropdown-menu">
                  <ul class="dropdown">
                    <li><a href="login.php">Pharmacien</a></li>
                  </ul> 
                </ul>
                <a href="#" class="site-menu-toggle js-menu-toggle ml-3 d-inline-block d-lg-none"><span class="icon-menu"></span></a>
              </li>
            </ul>
          </nav>
        </div>
      </div>
    </div>
  </div>
</div>

    <div class="bg-light py-3">
      <div class="container">
        <div class="row">
          <div class="col-md-12 mb-0">
            <a href="../index.php">Home</a> <span class="mx-2 mb-0">/</span>
            <u class="text-black">S'inscrire</u>
          </div>
        </div>
      </div>
    </div>

    <div class="site-section">
      <div class="container">
        <div class="row">
          <div class="col-md-12">
            <h2 class="h3 mb-5 text-black">S'inscrire comme Pharmacien</h2>
          </div>
          <div class="col-md-12">
    
            <form action="#" method="post"><?php echo csrf_field(); ?>
    
              <div class="p-6 p-lg-5 ">
                <div class="form-group row">
                  <div class="col-md-12">
                    <label for="c_fname" class="text-black"style="margin-left:11%;width:800px;">Nom utilisateur</label>
                    <input name ="username" type="text" class="form-control"style="margin-left:11%;width:800px;" required value="<?php echo isset($username) ? h($username) : ''; ?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Mot de passe</label>
                    <input name="password" type="password" class="form-control"style="margin-left:11%;width:800px;" minlength="8" required>
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Confirmer mot de passe</label>
                    <input name="cpassword" type="password" class="form-control"style="margin-left:11%;width:800px;" required  >
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Nom</label>
                    <input name="nom" type="text" class="form-control"style="margin-left:11%;width:800px;" required value="<?php echo isset($nom) ? h($nom) : ''; ?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Prénom</label>
                    <input name="prenom" type="text" class="form-control"style="margin-left:11%;width:800px;" required value="<?php echo isset($prenom) ? h($prenom) : ''; ?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Adresse</label>
                    <input name="adresse" type="text" class="form-control"style="margin-left:11%;width:800px;" required value="<?php echo isset($address) ? h($address) : ''; ?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Email</label>
                    <input name="email" type="email" class="form-control"style="margin-left:11%;width:800px;" required value="<?php echo isset($email) ? h($email) : ''; ?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Num de téléphone</label>
                    <input name="num_tel" type="text" class="form-control"style="margin-left:11%;width:800px;" required value="<?php echo isset($num_tele) ? h($num_tele) : ''; ?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Nom de votre pharmacie</label>
                    <input name="nomph" type="text" class="form-control"style="margin-left:11%;width:800px;" required value="<?php echo isset($nomph) ? h($nomph) : ''; ?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Longitude de votre pharmacie</label>
                    <input name="long" type="text" class="form-control"style="margin-left:11%;width:800px;" required value="<?php echo isset($long) ? h($long) : ''; ?>">
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Latitude de votre pharmacie</label>
                    <input name="lati" type="text" class="form-control"style="margin-left:11%;width:800px;" required value="<?php echo isset($lati) ? h($lati) : ''; ?>">
                  </div>
                </div>
              </div>
              <div class="form-group row">
                <div class="col-lg-12">
                  <input type="submit" name ='submit' class=" btn-lg btn-block"style="margin-left:30%;width: 450px;" value="S'inscrire">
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