<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username   = $_POST['username'];
    $email  = $_POST['email'];
    $telepon  = $_POST['telepon'];
    $alamat  = $_POST['alamat'];
    $tanggal_lahir  = $_POST['tanggal_lahir'];
    $pass   = md5($_POST['password']);
    $role = 'user';

    $cek = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
    if (mysqli_num_rows($cek) > 0) {
        echo "<script>alert('Email sudah terdaftar!');window.location='register.php';</script>";
        exit;
    }

    $query = "INSERT INTO users (username, email, telepon, password, role, alamat, tanggal_lahir) 
              VALUES ('$username','$email','$telepon','$pass','$role','$alamat','$tanggal_lahir')";
    $result = mysqli_query($conn, $query);

    // insert alamat ke tabel alamat jika diperlukan
    mysqli_query($conn, "INSERT INTO alamat (id_users, alamat, penerima, catatan) VALUES (LAST_INSERT_ID(), '$alamat', '$username', '')");

    if ($result) {
        header("Location: login.php");
        exit;
    } else {
        echo "Gagal daftar: " . mysqli_error($conn);
    }
}
