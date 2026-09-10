<?php
include 'connections.php';

$id = $_GET["id"];
mysqli_query($link, "delete from menu_categories where id=$id");
?>

<script type="text/javascript"> 
    window.location = "menu_categories.php";
</script>


