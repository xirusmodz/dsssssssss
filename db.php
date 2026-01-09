<?php
$host = "mysql-saurabhxmod.alwaysdata.net";
$user = "442850_key";
$pass = "saurabh";
$dbname = "saurabhxmod_key";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
