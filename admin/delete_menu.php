<?php
include 'connections.php';
$id = $_GET['id'];
mysqli_query($link,"delete from menu where id = '$id'");
?>

<script type="text/javascript">
    window.location.href = "display_menu.php";
</script>

