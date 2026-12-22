<?php /* Author: Ilyes Ouarem */ include  '../config.php';

// Logged-in admin only (see current_admin() in config.php)
$admin = current_admin($conn);

         if (isset($_POST['valide'])){
           csrf_check();
            $id = (int) $_POST['id'];
            $stmt = mysqli_prepare($conn, "UPDATE pharmacien SET état = 'validé' WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            header("Location:pharmacists.php?msgg=Le Pharmacien est validé");
            exit;
         } 
         if (isset($_POST['supprimer'])){
           csrf_check();
          // Only pending requests can be deleted from this page
          $id = (int) $_POST['id'];
          $stmt = mysqli_prepare($conn, "DELETE FROM pharmacien WHERE id = ? AND état = 'en attente'");
          mysqli_stmt_bind_param($stmt, "i", $id);
          mysqli_stmt_execute($stmt);
          header("Location:requests.php?msg=Suppression terminée");
          exit;
         }
        ?>
<?php include_once("./includes/top.php"); ?>
<?php include_once("./includes/navbar.php"); ?>



<div class="container-fluid">



  <div class="row">
    

  
    <?php include "./includes/sidebar.php"; ?>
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
      <div class="row">
      	<div class="col-10">
      		<h2>Demandes Pharmaciens</h2>
      	</div>
      </div>
      
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              
              <th>Nom</th>
							<th>Prénom</th>
              <th>Address</th>
              <th>Email</th>
              <th>Téléphone</th>
              <th>Nom Pharmacie</th>
              <th>Longitude</th>
              <th>Latitude</th>
              <th>État</th>
              <th>Action</th>
            </tr>
          </thead>
          <?php 
          $query= "SELECT * FROM pharmacien WHERE état = 'en attente' ORDER BY id ASC";

          $result = mysqli_query($conn,$query);          

          if($result == FALSE){

            echo "Echec de l'exécution de la requête";

          }else{         

                    while ($row = mysqli_fetch_array($result)) { ?>
                          
                          <tbody>
                            <tr> 
                              <td><?php echo h($row['nom']); ?></td>
                              <td><?php echo h($row['prenom']); ?></td>
                              <td><?php echo h($row['adresse']); ?></td>
                              <td><?php echo h($row['email']); ?></td>
                              <td><?php echo h($row['num_tel']); ?></td>
                              <td><?php echo h($row['nom_pharmacie']); ?></td>
                              <td><?php echo h($row['longitude']); ?></td>
                              <td><?php echo h($row['latitude']); ?></td>
                              <td><?php echo h($row['état']); ?></td>

                              <td>
                                <form action="" method="POST"><?php echo csrf_field(); ?>
                                  <input type="hidden" name="id" value="<?php echo h($row['id']); ?>"/>
                                  <input type="submit" name="valide" value="Accepter"class="btn btn-success btn-sm"> &nbsp;&nbsp; 
                                  <input type="submit" name="supprimer" value="Supprimer" class="btn btn-danger btn-sm">
                                </form>                
                              </td>
                            </tr>
                          </tbody>
                          <?php 
                          }
          }
          ?>
        </table>
      </div>
      
  </div>
</div>


<?php include_once("./includes/footer.php"); ?>

