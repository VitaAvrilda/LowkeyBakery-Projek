<?php
session_start();
include "koneksi.php";

if (isset($_SESSION['email']) && $_SESSION['role'] == 'user') {
    header("Location: user_home.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login | Lowkey Bakery</title>
  
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,
    wght@0,100,;0,300;0,400;0,700;1,700&display=swap"
    rel="stylesheet">

    <script src="https://unpkg.com/feather-icons"></script>

    <link rel="stylesheet" href="css/login.css">
    
    <style>
        .login-title {
            font-size: 28px;
            font-weight: bold;
            text-align: center;
            margin-top: 50px; 
            margin-bottom: 20px;
        }
        
        .register-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .register-button {
            background-color: #f8f9fa;
            color: #333;
            border: 1px solid #ddd;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .register-button:hover {
            background-color: #e9ecef;
            border-color: #ccc;
        }
    </style>
</head>
<body>

    <main>
        <div class="login-box">
            <h2 class="login-title">Login</h2>
            <form action="proses_login.php" method="POST">
                <label>Email</label> <br>
                <input type="email" name="email" placeholder="Masukkan Email Anda" required> <br><br>

                <label>Kata Sandi</label> <br>
                <input type="password" name="password" placeholder="Masukkan Kata Sandi Anda" required> <br>

                <div class="forgot-password">
                    <a href="forgot_password.html">Lupa Kata Sandi Anda?</a>
                </div>

                <button type="submit">Login</button>
                
                <div class="register-link">
                    <p>Belum punya akun? <a href="register.php" class="register-button">Daftar di sini</a></p>
                </div>
            </form>
        </div>
    </main>

    <script>
        feather.replace();
    </script>

    <script src="js/script.js"></script>

</body>
</html>