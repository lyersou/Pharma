<?php /* Author: Ilyes Ouarem */
include 'config.php';


$id_prod = isset($_GET["id_prod"]) ? (int) $_GET["id_prod"] : 0; // Retrieve the id_prod from the previous page

$stmt1 = mysqli_prepare($conn, "SELECT * FROM produit WHERE id_prod = ? AND produit_activé='1'");
mysqli_stmt_bind_param($stmt1, "i", $id_prod);
mysqli_stmt_execute($stmt1);
$results = mysqli_stmt_get_result($stmt1);
$rows = mysqli_fetch_assoc($results);
if (!$rows) {
  header("Location: products.php");
  exit;
}

// Validated, active pharmacies that have this product in stock (one query
// instead of one per pharmacy)
$stmt = mysqli_prepare($conn, "SELECT DISTINCT p.id, p.nom_pharmacie, p.latitude, p.longitude
  FROM pharmacien p
  JOIN produit_dans_pharmacie s ON s.id = p.id
  WHERE p.état = 'validé' AND p.pharmacie_activé = '1' AND s.id_prod = ? AND s.quantite > 0");
mysqli_stmt_bind_param($stmt, "i", $id_prod);
mysqli_stmt_execute($stmt);
$pharmacies = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);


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

  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css"
     integrity="sha256-kLaT2GOSpHechhsozzB+flnD+zUyjE2LlfWPgU04xyI="
     crossorigin=""/>

  <style>
    .sect-contenu {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 60px;
      margin-left: 80px;
      text-align: center;
      margin-top: 1rem;
    }

    #map { height: 450px; width: 1200px; }
  </style>
  <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"
     integrity="sha256-WBkoXOwTeyKclOHuWtc+i2uENFpDZ9YPdf5Hf+D7ewM="
     crossorigin=""></script>

  <link rel="stylesheet" href="assets/css/style.css">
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
            <nav class="site-navigation text-right text-md-center">
              <ul class="site-menu js-clone-nav d-none d-lg-block">
                <li class="active"><a href="index.php">Accueil</a></li>
                <li><a href="products.php">Produits</a></li>
                <li><a href="pharmacies.php">Pharmacies</a></li>
              </ul>
            </nav>
          </div>
          <div class="icons">
            <div class="main-nav d-none d-lg-block">
              <nav class="site-navigation text-right text-md-center">
                <ul class="site-menu js-clone-nav d-none d-lg-block">
                  <li><a href="#" class="dropdown-toggle " data-toggle="dropdown">S'inscrire</a>
                    <ul class="dropdown-menu">
                      <ul class="dropdown">
                        <li><a href="pharmacist/register.php">Pharmacien</a></li>
                      </ul>
                    </ul>
                    <a href="#" class="site-menu-toggle js-menu-toggle ml-3 d-inline-block d-lg-none"><span class="icon-menu"></span></a>
                  </li>
                  <li><a href="#" class="dropdown-toggle " data-toggle="dropdown">Se connecter</a>
                    <ul class="dropdown-menu">
                      <ul class="dropdown">
                        <li><a href="pharmacist/login.php">Pharmacien</a></li>
                      </ul>
                    </ul>
                    <a href="#" class="site-menu-toggle js-menu-toggle ml-3 d-inline-block d-lg-none"><span class="icon-menu"></span></a>
                  </li>
                </ul>
                <a href="#" class="site-menu-toggle js-menu-toggle ml-3 d-inline-block d-lg-none"><span class="icon-menu"></span></a>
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
            <h3 class="text-black">Votre résultat pour " <?php echo h($rows['nom_prod']); ?> "</h3>
            <?php if (!$pharmacies) : ?>
              <p class="mb-0">Aucune pharmacie n'a ce produit en stock pour le moment.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="site-section">
      <div class="container" style="height:500px">
        <div class="row align-items-stretch">
          <div class="col-lg-6 mb-5 mb-lg-0">
            <a class="banner-1 h-100 d-flex " style="height:800px; width:1200px ; margin-left:-50px; border: 1px solid black; ">
              <div id="map" style="height: 500px;"></div>

              <!-- Leaflet map initialization script -->
              <script>
                var map = L.map('map').setView([36.0740, 4.7630], 14);

                // Add OpenStreetMap France as the base layer
                var OpenStreetMap_France = L.tileLayer('https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', {
                  maxZoom: 20,
                  attribution: '&copy; OpenStreetMap France | &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);

                <?php


foreach ($pharmacies as $row) {
  $id_phar = (int) $row['id'];
  $coords = json_encode([(float) $row['latitude'], (float) $row['longitude']]);
  $popup = json_encode('<a href="pharmacy.php?id=' . $id_phar . '">' . h($row['nom_pharmacie']) . '</a>', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
  echo "var marker$id_phar = L.marker($coords).addTo(map); marker$id_phar.bindPopup($popup).on('click', function() { window.location.href = 'pharmacy.php?id=$id_phar'; }).openPopup();";
}
?>



              </script>
            </a>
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

  <script src="assets/js/jquery-3.3.1.min.js"></script>
  <script src="assets/js/popper.min.js"></script>
  <script src="assets/js/bootstrap.min.js"></script>
</body>

</html>
