<?php /* Author: Ilyes Ouarem */
include  '../config.php';
 if(!empty($_SESSION["id"])){
  header("Location: dashboard.php");
  exit;

 }
 if (isset ($_POST["submit"])){
   csrf_check();
  $username = post_string("username");
  $password = post_string("password");

  // Only validated and active accounts may log in
  $row = try_login($conn, 'pharmacien', $username, $password, $blocked);

  if($row){
    session_regenerate_id(true);
    // New CSRF token too: one known before login must not protect this session
    unset($_SESSION['csrf']);
    $_SESSION["id"] = $row["id"];
    $_SESSION["pw_pharmacien"] = password_fingerprint($row["password"]);
    header("Location: dashboard.php");
    exit;
  }
  elseif($blocked){
    $alert = js_alert("Trop de tentatives de connexion. Réessayez dans 15 minutes.");
  }
  else{
    // One message for every failure: it does not reveal whether the username exists
    $alert = js_alert("Nom d'utilisateur ou mot de passe incorrect, ou compte en attente de validation");
  }
}

// Coming from a successful sign-up (not after a login attempt, whose error
// must stay visible: the form posts back to this same URL)
if (empty($alert) && isset($_GET['inscrit'])) {
  $alert = js_alert("Inscription réussie. Votre compte doit être validé par l'administrateur avant de pouvoir vous connecter.");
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
              <li><a href="#" class="dropdown-toggle " data-toggle="dropdown">S'inscrir</a>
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
            <u class="text-black">Se connecter</u>
          </div>
        </div>
      </div>
    </div>

    <div class="site-section">
      <div class="container">
        <div class="row">
          <div class="col-md-12">
            <h2 class="h3 mb-5 text-black">Bienvenue notre Pharmacien</h2>
          </div>
          <div class="col-md-12">
    
            <form action="" method="post"><?php echo csrf_field(); ?>
    
              <div class="p-6 p-lg-5 ">
                <div class="form-group row">
                  <div class="col-md-12">
                    <label for="c_fname" class="text-black"style="margin-left:11%;width:800px;">Nom utilisateur</label>
                    <input type="text" class="form-control"style="margin-left:11%;width:800px;"  name="username" required>
                  </div>
                  <div class="col-md-12">
                    <label for="c_lname" class="text-black"style="margin-left:11%;width:800px;">Mot de passe</label>
                    <input type="password" class="form-control"style="margin-left:11%;width:800px;"  name="password" required>
                  </div>
                </div>
              </div>
              <div class="form-group row">
                <div class="col-lg-12">
                  <input type="submit"     name="submit" class=" btn-lg btn-block"style="margin-left:30%;width: 450px;" value="Se connecter">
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

  <script src="../assets/js/jquery-3.7.1.min.js"></script>
  
  <script src="../assets/js/popper.min.js"></script>
  <script src="../assets/js/bootstrap.min.js"></script>

</body>

</html>