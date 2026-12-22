<?php /* Author: Ilyes Ouarem */
include  '../config.php';



if(!empty($_SESSION["id_admin"])){
  header("Location: index.php");
  exit;

 }

 if (isset ($_POST["submit"])){
   csrf_check();
  $username = post_string("username");
  $password = post_string("password");
  $row = try_login($conn, 'admin', $username, $password, $blocked);
  if($row){
    session_regenerate_id(true);
    $_SESSION["id_admin"] = $row["id_admin"];
    $_SESSION["pw_admin"] = password_fingerprint($row["password"]);
    header("Location:index.php");
    exit;
  }
  elseif($blocked){
    $alert = js_alert("Trop de tentatives de connexion. Réessayez dans 15 minutes.");
  }
  else{
    // One message for every failure: it does not reveal whether the username exists
    $alert = js_alert("Nom d'utilisateur ou mot de passe incorrect");
  }

}
 ?>


<?php include "./includes/top.php"; ?>
<?php if (!empty($alert)) { echo $alert; } ?>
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

<div class="container">
	<div class="row justify-content-center" style="margin:100px 0;">
		<div class="col-md-4">
      <br><br>
			<h4>Bienvenue notre Admin</h4>  
			<p class="message"></p>
			<form method="post"><?php echo csrf_field(); ?>
			  <div class="form-group">
			    <label for="text">Nom utilisateur</label>
			    <input type="text" class="form-control" placeholder="Nom utilisateur" name="username">
			    
			  </div>
			  <div class="form-group">
			    <label for="password">Mot de passe</label>
			    <input type="password" class="form-control"  placeholder="Mot de passe" name="password">
			  </div>
			  <input type="submit"class="btn btn-primary login-btn"   name="submit" value="Se connecter" >
			</form>
		</div>
	</div>
</div>






