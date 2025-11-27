<?php
$server = "localhost";
$username = "root";
$password = "";
$database = "app_lowkeybakery2";

$conn = mysqli_connect($server, $username, $password, $database);

if (!$conn) {
    die("koneksi gagal: " . mysqli_connect_error());
}
?>
