<?php /* Author: Ilyes Ouarem */ ?> <nav class="navbar navbar-dark fixed-top bg-dark flex-md-nowrap p-0 shadow">
  <a class="navbar-brand col-sm-3 col-md-2 mr-0" href="index.php">Pharma Finder</a>

  <ul class="navbar-nav px-3">
    <li class="nav-item text-nowrap">

    <form method="POST" action="logout.php" class="m-0"><?php echo csrf_field(); ?><button type="submit" class="nav-link btn btn-link">Logout</button></form>
	    	
       
    </li>
  </ul>
</nav>