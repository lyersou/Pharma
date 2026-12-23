<?php /* Author: Ilyes Ouarem */
include 'config.php';

// Number of items per page
$itemsPerPage = 9;

// Determine the current page (a whole number, 1 when missing or not a number)
$currentPage = max(1, (int) filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT));




// Count the total number of products
$totalProducts = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM pharmacien WHERE pharmacie_activé='1' AND état='validé'"));
$totalPages = ceil($totalProducts / $itemsPerPage);

// Stay within the existing pages (a huge ?page= number would overflow the offset)
$currentPage = min($currentPage, max(1, (int) $totalPages));

// Calculate the offset for the database query
$offset = ($currentPage - 1) * $itemsPerPage;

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


  <link rel="stylesheet" href="assets/css/style.css">

  <style>
    .sect-contenu {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 60px;
    margin-left: 80px;
    text-align: center;
    margin-top: 1rem;
   }
    
  </style>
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
          <div class="col-md-12 mb-0"><a href="index.php">Accueil</a> <span class="mx-2 mb-0">/</span> <u class="text-black">Pharmacies</u></div>
        </div>
      </div>
    </div>

    <div class="site-section">
      <div class="container">
        <div class="row">
          <div class="title-section text-center col-12">
            <h2 class="text-uppercase">Pharmacies Les Plus Visitées</h2>
          </div>
        </div>

        <div class="row">
          <div class="sect-contenu">
          <?php
            
              // Query the database with pagination
$stmt1 = mysqli_prepare($conn, "SELECT * FROM pharmacien WHERE pharmacie_activé='1' AND état='validé' ORDER BY id LIMIT ? OFFSET ?");
mysqli_stmt_bind_param($stmt1, "ii", $itemsPerPage, $offset);
mysqli_stmt_execute($stmt1);
$result = mysqli_stmt_get_result($stmt1);

              // Display the product information on the webpage
              if (mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                  // Retrieve the product information from the result set
                  $id_phar= $row['id'];
                  $nomph = $row['nom_pharmacie'];
                  $num = $row['num_tel'];

     
     
                  // Display the product information on the webpage
                  echo '<div class="card shadow" style="width: 18rem;">';
                  echo '<div class="card-body" >';
                  echo '<h2 style="height:60px; font-size:24px; font-weight: bold;">' . h($nomph) . '</h2>';
                  echo '<h2 style="height:60px; font-size:20px ">' . h($num) . '</h2>';
                  echo '<a href="pharmacy.php?id='. $id_phar .'" class="btn btn-outline-dark">Détails</a>';
                  echo '</div>';
                  echo '</div>';
                }
              } else {
                  echo "No pharmacie found";
              }
              mysqli_close($conn);
            ?>
          </div> 
          
        </div>
            </div>
      </div>
      <div class="pagination justify-content-center">
          <?php
          // Pagination links
          if ($currentPage > 1) {
            echo '<a class="btn btn-outline-dark" href="pharmacies.php?page=' . h($currentPage - 1) . '">Précédent</a>';
          }
          for ($i = 1; $i <= $totalPages; $i++) {
            if ($i == $currentPage) {
              echo '<span class="btn btn-outline-dark active">' . $i . '</span>';
            } else {
              echo '<a class="btn btn-outline-dark" href="pharmacies.php?page=' . $i . '">' . $i . '</a>';
            }
          }
          if ($currentPage < $totalPages) {
            echo '<a class="btn btn-outline-dark" href="pharmacies.php?page=' . h($currentPage + 1) . '">Suivant</a>';
          }
          ?>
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