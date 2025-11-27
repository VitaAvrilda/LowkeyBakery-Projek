<?php
session_start();
include "koneksi.php";

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$hashedPassword = md5($password);

$queryAdmin = mysqli_query($conn, "SELECT * FROM admin WHERE email='$email' AND password='$hashedPassword' LIMIT 1");
$admin = mysqli_fetch_assoc($queryAdmin);

if ($admin) {
    $_SESSION['email'] = $admin['email'];
    $_SESSION['role'] = 'admin';
    $_SESSION['id_admin'] = $admin['id_admin'];

    header("Location: admin/index.php");
    exit;
}

$queryUser = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' AND password='$hashedPassword' LIMIT 1");
$user = mysqli_fetch_assoc($queryUser);

if ($user) {
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['id_users'] = $user['id_users'];

    header("Location: user_home.php");
    exit;
}

echo "<script>alert('Email atau password salah!'); window.location.href='login.php';</script>";
?>
