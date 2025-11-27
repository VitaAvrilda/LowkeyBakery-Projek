<?php
session_start();
include "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $telepon = $_POST['telepon'] ?? '';
    $alamat = $_POST['alamat'] ?? '';
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';

    // Hash password dengan MD5 (sesuai dengan login)
    $hashed_password = md5($password);

    // Set role default sebagai 'user'
    $role = 'user';
    $created_at = date('Y-m-d H:i:s');

    $query = "INSERT INTO users (username, password, email, telepon, alamat, role, tanggal_lahir, _created_at) 
              VALUES ('$username', '$hashed_password', '$email', '$telepon', '$alamat', '$role', '$tanggal_lahir', '$created_at')";
    
    if (mysqli_query($conn, $query)) {
        echo "<script>alert('Registrasi berhasil! Silakan login.'); window.location='login.php';</script>";
        exit;
    } else {
        echo "<script>alert('Registrasi gagal! Silakan coba lagi.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Registrasi | Lowkey Bakery</title>
  
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/feather-icons"></script>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #fffaf5;
            margin: 0;
            padding: 0;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 7%;
            background-color: #fff;
            border-bottom: 1px solid #eee;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 9999;
        }

        .navbar-logo img {
            height: 40px;
        }

        .navbar-nav {
            display: flex;
            gap: 2rem;
        }

        .navbar-nav a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
        }

        .navbar-extra {
            display: flex;
            gap: 1rem;
        }

        .form-box {
            max-width: 450px;
            margin: 120px auto 50px;
            padding: 40px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }

        .form-box h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 32px;
            font-weight: bold;
            color: rgb(252, 63, 63);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        input[type="text"], 
        input[type="email"], 
        input[type="password"], 
        input[type="date"],
        input[type="tel"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
        }

        input:focus {
            outline: none;
            border-color: rgb(252, 63, 63);
        }

        .note {
            font-size: 12px;
            color: #666;
            margin-bottom: 15px;
            line-height: 1.4;
        }

        .checkbox {
            margin-bottom: 25px;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .checkbox input {
            margin-top: 2px;
        }

        .checkbox a {
            color: rgb(252, 63, 63);
            text-decoration: none;
        }

        .checkbox a:hover {
            text-decoration: underline;
        }

        button[type="submit"] {
            width: 100%;
            padding: 14px;
            background-color: rgb(252, 63, 63);
            border: none;
            border-radius: 8px;
            color: #fff;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        button[type="submit"]:hover {
            background-color: #d64747;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        .login-link a {
            color: rgb(252, 63, 63);
            font-weight: bold;
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .navbar-nav {
                display: none;
            }
            
            .form-box {
                margin: 100px 20px 30px;
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>

    <!-- <nav class="navbar">
        <a href="index.html" class="navbar-logo">
            <img src="image/Logo.png" alt="Logo Lowkey Bakery" />
        </a>
        <div class="navbar-nav">
            <a href="index.php#menu">Menu</a>
            <a href="index.php#sosial&store">Sosial&Store</a>
            <a href="index.php#review">Review</a>
            <a href="index.php#about us">About Us</a>
        </div>
        <div class="navbar-extra">
            <a href="keranjang.php" id="shopping-cart"><i data-feather="shopping-cart"></i></a>
            <a href="profile.php" id="user"><i data-feather="user"></i></a>
            <a href="#" id="hamburger-menu"><i data-feather="menu"></i></a>
        </div>
    </nav> -->

    <form action="proses_register.php" method="POST" class="form-box">
        <h2>Registrasi</h2>

        <label for="username">Username</label>
        <input type="text" name="username" placeholder="Masukkan Username Anda" required>

        <label for="email">Email</label>
        <input type="email" name="email" placeholder="Masukkan Email Anda" required>

        <label for="password">Kata Sandi</label>
        <input type="password" name="password" placeholder="Masukkan Kata Sandi Anda" required>

        <label for="telepon">Nomor Telepon</label>
        <input type="tel" name="telepon" placeholder="Masukkan Nomor Telepon" required>

        <label for="alamat">Alamat</label>
        <input type="text" name="alamat" placeholder="Masukkan Alamat Lengkap" required>

        <label for="tanggal_lahir">Tanggal Lahir</label>
        <input type="date" name="tanggal_lahir" required>

        <div class="checkbox">
            <input type="checkbox" required>
            <span>Saya menerima <a href="#">Persyaratan Pengguna</a> & <a href="#">Kebijakan Privasi</a></span>
        </div>

        <button type="submit">Daftar</button>
        
        <div class="login-link">
            <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
        </div>
    </form>

    <script>
        feather.replace();
        
        // Set max date for birth date to today
        const today = new Date().toISOString().split('T')[0];
        document.querySelector('input[name="tanggal_lahir"]').max = today;
    </script>
    <script src="js/script.js"></script>

</body>
</html>