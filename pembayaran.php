<?php
session_start();
include 'koneksi.php';

$isAdmin = false;

if (isset($_SESSION['email'])) {
    $email = $_SESSION['email'];
    $query = mysqli_query($conn, "SELECT level FROM users WHERE email = '$email'");

    if ($query && mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        $isAdmin = ($data['level'] === 'admin');
    } else {
        $isAdmin = false;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran | Lowkey Bakery</title>
  
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,
    wght@0,100,;0,300;0,400;0,700;1,700&display=swap"
    rel="stylesheet">

    <script src="https://unpkg.com/feather-icons"></script>

    <link rel="stylesheet" href="css/pembayaran.css">

    <style>
      .thankyou-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
        text-align: center;
        padding-top: 80px; 
      }

      .thankyou-container h1 {
        font-size: 48px;
        margin-bottom: 20px;
        color: rgb(252, 63, 63);
      }

      .btn-status {
        background-color: rgb(252, 63, 63);
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
        margin-top: 10px;
        transition: background-color 0.3s ease;
      }

      .btn-status:hover {
        background-color: rgb(200, 50, 50);
      }

      .thankyou-container .title {
        font-size: 16px;
        color: #555;
        margin-bottom: 10px;
      }

      .thankyou-container .footer {
        margin-top: 30px;
        font-size: 14px;
        color: #aaa;
      }
    </style>
</head>

<body>

    <nav class="navbar">
        <a href="index.html" class="navbar-logo">
            <img src="image/Logo.png" alt="Logo Lowkey Bakery"/></a>
          
        <div class="navbar-nav">
  <?php if ($isAdmin): ?>
    <a href="index.php#menu">Menu</a>
    <a href="index.php#sosial&store">Sosial&Store</a>
    <a href="index.php#review">Review</a>
    <a href="index.php#about us">About Us</a>
  <?php else: ?>
    <a href="user_home.php#menu">Menu</a>
    <a href="user_home.php#sosial&store">Sosial&Store</a>
    <a href="user_home.php#review">Review</a>
    <a href="user_home.php#about us">About Us</a>
  <?php endif; ?>
</div>

        <div class="navbar-extra">
            <a href="cart.php" id="shopping-cart"><i data-feather="shopping-cart"></i></a>
            <a href="profile.php" id="user"><i data-feather="user"></i></a>
            <a href="#" id="hamburger-menu"><i data-feather="menu"></i></a>
        </div>
    </nav>

    <section class="thankyou-container">
        <p class="title">PESANAN BERHASIL DIBUAT</p>
        <h1>THANK YOU</h1>
        <a href="status.php"><button class="btn-status">Status</button></a>
        <p class="footer">Lowkey Bakery</p>
    </section>

    <script>
        feather.replace();
    </script>

    <script src="js/script.js"></script>

</body>
</html>
