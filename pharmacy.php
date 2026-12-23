<?php /* Author: Ilyes Ouarem */
include 'config.php';

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$stmt1 = mysqli_prepare($conn, "SELECT * FROM pharmacien WHERE id = ? AND pharmacie_activé='1' AND état='validé'");
mysqli_stmt_bind_param($stmt1, "i", $id);
mysqli_stmt_execute($stmt1);
$result = mysqli_stmt_get_result($stmt1);
$phar = mysqli_fetch_assoc($result);
if (!$phar) {
  header("Location: pharmacies.php");
  exit;
}

$nom = $phar['nom_pharmacie'];
$lat = $phar['latitude'];
$lon = $phar['longitude'];



?>

<!DOCTYPE html>
<html lang="fr">

<head>
  <title>Pharma Finder</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

  <link href="https://fonts.googleapis.com/css?family=Rubik:400,700|Crimson+Text:400,400i" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/owl.carousel.min.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css" integrity="sha256-kLaT2GOSpHechhsozzB+flnD+zUyjE2LlfWPgU04xyI=" crossorigin=""/>
  <link rel="stylesheet" href="assets/css/style.css">

    
  <style>
    
  .section{
    display: flex;
  }
  .table{
    width: 500px;
  }


    #map { height: 300px; width: 500px;}
  </style>
  <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"
    integrity="sha256-WBkoXOwTeyKclOHuWtc+i2uENFpDZ9YPdf5Hf+D7ewM="
    crossorigin="">
  </script>

</head>
<body>
  <div class="site-wrap">
    <div class="site-navbar py-2">
      <div class="container">
        <div class="d-flex align-items-center justify-content-between">
          <div class="logo">
            <div class="site-logo">
              <a href="index.php"><img src="assets/images/pharma1.png" alt="Image" width="60"></a>
            </div>
          </div>
          <div class="main-nav d-none d-lg-block">
            <nav class="site-navigation text-right text-md-center" >
              <ul class="site-menu js-clone-nav d-none d-lg-block">
                <li class="active"><a href="index.php">Accueil</a></li>
                <li><a href="products.php">Produits</a></li>
                <li><a href="pharmacies.php">Pharmacies</a></li> 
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
                        <li><a href="pharmacist/register.php">Pharmacien</a></li>
                      </ul> 
                    </ul>
                    <a href="#" class="site-menu-toggle js-menu-toggle ml-3 d-inline-block d-lg-none"><span class="icon-menu"></span></a>
                  </li>
                  <li ><a href="#" class="dropdown-toggle " data-toggle="dropdown">Se connecter</a>
                    <ul class="dropdown-menu">
                      <ul class="dropdown">
                        <li><a href="pharmacist/login.php">Pharmacien</a></li>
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
          <div class="col-md-12 mb-0"><a href="index.php">Accueil</a> / <u class="text-black"><?php echo h($phar['nom_pharmacie']); ?></u></div>
        </div>
      </div>
    </div>
    <div class="site-section">
      <div class="container">
        <div class="row">
          <div class="col-md-6">
            <h2 class="text-black" style="font-size:35px; text-decoration: underline; "><?php echo h($phar['nom_pharmacie']); ?></h2>
              <div class="mt-5">
                <section class="section" >
                  <div class="tab-content" id="pills-tabContent">
                    <div class="tab-pane fade show active" id="pills-home" role="tabpanel" aria-labelledby="pills-home-tab">
                      <table class="table custom-table" id="table">
                        <thead>
                          <th style="font-weight: bold; font-size:16px">COORDONNÉES :</th>
                        </thead>
                        <tbody>
                          <tr>
                            <td><b>Adresse :</b>  <?php echo h($phar['adresse']); ?></td>
                          </tr>
                          <tr>
                            <td><b>Email :</b>  <?php echo h($phar['email']); ?></td>
                          </tr>
                          <tr>
                            <td><b>Numero du téléphone :</b>  <?php echo h($phar['num_tel']); ?></td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </div>
                  <div class="col-lg-6 mb-5 mb-lg-0" id="mapbanner">
                    <a  class="banner-1 h-100 d-flex " style="height: 300px; width: 500px;; margin-left:200px; border: 1px solid black; ">
                    <div id="map"></div>
                      <script>
                        var map = L.map('map').setView(<?php echo json_encode([(float) $lat, (float) $lon]); ?>, 15);
                        var OpenStreetMap_France = L.tileLayer('https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', {
                        maxZoom: 20,
                        attribution: '&copy; OpenStreetMap France | &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                        }).addTo(map);
                        <?php

                          $stmt2 = mysqli_prepare($conn, "SELECT * FROM pharmacien WHERE id = ?");
                          mysqli_stmt_bind_param($stmt2, "i", $id);
                          mysqli_stmt_execute($stmt2);
                          $result = mysqli_stmt_get_result($stmt2);
                           // Loop through location data and create marker for each location
                             while ($row = mysqli_fetch_assoc($result)) {
                                $id_phar = $row['id'];
                                $nom = $row['nom_pharmacie'];
                                $lat = $row['latitude'];
                                $lon = $row['longitude'];
                                $id_phar = (int) $id_phar;
                                $coords = json_encode([(float) $lat, (float) $lon]);
                                $popup = json_encode('<a>' . h($nom) . '</a>', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                                echo "var marker$id_phar = L.marker($coords).addTo(map); marker$id_phar.bindPopup($popup);";
                              }
                          ?>
                      </script>
                    </a>
                  </div>
                </section>
              </div>
          </div>
        </div>
      </div>
      <footer class="site-footer">
        <div class="container">
          <div class="row pt-5 mt-5 text-center">
            <div class="col-md-12">
              <p>
                Bienvenue à <a href="index.php" target="_blank">Pharma Finder</a> <span aria-hidden="true">&hearts;</span>
              </p>
            </div>
          </div>
        </div>
      </footer>
    </div>
  </div>
  <script src="assets/js/jquery-3.3.1.min.js"></script>
  
  <script src="assets/js/popper.min.js"></script>
  <script src="assets/js/bootstrap.min.js"></script>

</body>
</html>