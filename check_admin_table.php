<?php
$link=mysqli_connect("localhost","root","") or die (mysqli_error($link));
mysqli_select_db($link, "coffeeshop_dtb") or die(mysqli_error($link));

echo "<h3>Admin Login Table Structure:</h3>";
$result = mysqli_query($link, "DESCRIBE admin_login");
echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
while($row = mysqli_fetch_assoc($result)) {
    echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td></tr>";
}
echo "</table>";

echo "<h3>Current Admin Login Records:</h3>";
$result = mysqli_query($link, "SELECT id, username, role, password FROM admin_login");
echo "<table border='1'><tr><th>ID</th><th>Username</th><th>Role</th><th>Password</th></tr>";
while($row = mysqli_fetch_assoc($result)) {
    echo "<tr><td>{$row['id']}</td><td>{$row['username']}</td><td>{$row['role']}</td><td>{$row['password']}</td></tr>";
}
echo "</table>";
?>
