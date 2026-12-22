<?php /* Author: Ilyes Ouarem */ include  '../config.php';
// Logged-in admin only (see current_admin() in config.php)
$admin = current_admin($conn);
?>
<?php include_once("./includes/top.php"); ?>
<?php include_once("./includes/navbar.php"); ?>


<div class="container-fluid">
  <div class="row">
    
    <?php include "./includes/sidebar.php"; ?>
    <?php 
if (isset($_GET['msgg'])){

$msgg=get_string('msgg');
echo'
<div class="alert alert-success alert-dismissible fade show" role="alert">
'.h($msgg).'
  <button type="button" class="close" data-dismiss="alert" aria-label="Close" name="alt">
    <span aria-hidden="true">&times;</span>
  </button>
</div>
';

}

?>  
      <div class="row">
      
      

      	<div class="col-10">
      		<h2>Pharmaciens</h2>
      	</div>
      </div>
      
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              
              <th>Nom</th>
							<th>Prénom</th>
              <th>Email</th>
              <th>Téléphone</th>
              <th>Address</th>
              <th>Nom Pharmacie</th>
              <th>Longitude</th>
              <th>Latitude</th>
              <th>État</th>
              <th>Action</th>
            </tr>
          </thead>
          <?php 
          $query= "SELECT * FROM pharmacien WHERE état = 'validé' ";

          $result = mysqli_query($conn,$query);

          while ($row = mysqli_fetch_array($result )) { ?>
          
          <tbody>
            <tr>
              
              <td><?php echo h($row['nom']); ?></td>
              <td><?php echo h($row['prenom']); ?></td>
              <td><?php echo h($row['email']); ?></td>
              <td><?php echo h($row['num_tel']); ?></td>
              <td><?php echo h($row['adresse']); ?></td>
              <td><?php echo h($row['nom_pharmacie']); ?></td>
              <td><?php echo h($row['longitude']); ?></td>
              <td><?php echo h($row['latitude']); ?></td>
              <td><?php echo h($row['état']); ?></td>
              
              <td>

              <?php 
              if($row['pharmacie_activé']==1){
                echo '<p class="mb-1"><span class="badge badge-success">Actif</span></p><form method="POST" action="toggle-pharmacist.php" style="margin:0">' . csrf_field() . '<input type="hidden" name="id" value="' . h($row['id']) . '"><input type="hidden" name="pharmacie_activé" value="0"><p><button type="submit" class="btn btn-danger btn-sm" style="min-width: 96px;">Désactiver</button></p></form>';
              }else{
                echo '<p class="mb-1"><span class="badge badge-secondary">Inactif</span></p><form method="POST" action="toggle-pharmacist.php" style="margin:0">' . csrf_field() . '<input type="hidden" name="id" value="' . h($row['id']) . '"><input type="hidden" name="pharmacie_activé" value="1"><p><button type="submit" class="btn btn-success btn-sm" style="min-width: 96px;">Activer</button></p></form>';
              }
              ?>

              </td>
              
              

              
              
            </tr>
          
          <?php } ?>
          </tbody>

        </table>
      </div>
    </main>
  </div>
</div>


<?php include_once("./includes/footer.php"); ?>


