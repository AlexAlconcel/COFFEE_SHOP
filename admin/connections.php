<?php 
$link=mysqli_connect("localhost","root","") or die (mysqli_error($link));
mysqli_select_db($link, "coffeeshop_dtb") or die(mysqli_error($link));
?>