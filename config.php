<?php /* Author: Ilyes Ouarem */


if(!isset($_SESSION))

{
    session_start();
}
$conn = mysqli_connect($servername='localhost:3307', 'root', $password='',$db='pharmaa');


?>