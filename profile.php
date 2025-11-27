<?php
include 'koneksi.php';
session_start();

if (!isset($_SESSION['email'])) {
  echo "<script>alert('Silahkan login terlebih dahulu.'); window.location.href='login.php';</script>";
  exit;
}

$email = $_SESSION['email'];
$query = "SELECT * FROM users WHERE email = '$email'";
$result = mysqli_query($conn, $query);
$userData = mysqli_fetch_assoc($result);

if (!$userData) {
  echo "<script>alert('Akun tidak ditemukan. Silahkan daftar terlebih dahulu.'); window.location.href='register.php';</script>";
  exit;
}

$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profile | Lowkey Bakery</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,300;0,400;0,700;1,700&display=swap" rel="stylesheet" />

  <script src="https://unpkg.com/feather-icons"></script>

  <link rel="stylesheet" href="css/profile.css" />
  <style>
    .profile-data h2 {
      margin-top: 15px;
    }

    .edit,
    .logout,
    .cek-pesanan {
      background-color: rgb(252, 63, 63);
      border: none;
      padding: 10px 20px;
      border-radius: 8px;
      color: white;
      cursor: pointer;
      font-weight: bold;
      transition: 0.3s;
      margin-right: 10px;
    }

    .edit:hover,
    .logout:hover,
    .cek-pesanan:hover {
      background-color: rgb(252, 63, 63);
    }

    .actions {
      margin-top: 20px;
    }

    .dropdown-menu {
      display: none;
      position: absolute;
      top: 70px;
      right: 30px;
      background-color: white;
      border: 1px solid #ccc;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
      z-index: 999;
      width: 200px;
    }

    .dropdown-menu a {
      display: block;
      padding: 12px 16px;
      font-size: 14px;
      color: #333;
      text-decoration: none;
    }

    .dropdown-menu a:hover {
      background-color: #f5f5f5;
    }
  </style>
</head>

<body>

  <?php include 'navbar.php'; ?>

  <?php if ($isAdmin): ?>
    <div class="dropdown-menu" id="dropdown-menu">
      <a href="edit_menu.php">Menu</a>
      <a href="edit_sosial.php">Social & Store</a>
      <a href="edit_review.php">Review</a>
      <a href="edit_aboutus.php">About Us</a>
      <a href="status.php">Status</a>
      <a href="laporan_penjualan.php">Laporan Penjualan</a>
    </div>
  <?php endif; ?>

  <section class="profile-box">
    <div class="profile-container">
      <img src="image/profile (2).png" alt="Foto Profil" class="profile-img" />
      <div class="profile-data">
        <h2>Profile</h2>
        <p><i data-feather="mail"></i> <?= htmlspecialchars($userData['email']) ?></p>
        <p><i data-feather="phone"></i> <?= htmlspecialchars($userData['telepon']) ?></p>
        <p><i data-feather="calendar"></i> <?= htmlspecialchars($userData['tanggal_lahir'] ?? '-') ?></p>
        <p><i data-feather="map-pin"></i> <?= htmlspecialchars($userData['alamat'] ?? '-') ?></p>

        <div class="actions">
          <a href="edit_profile.php"><button class="edit">Edit Profile</button></a>
          <a href="alamat.php"><button class="edit">Alamat</button></a>
          <?php if (!$isAdmin): ?>
            <a href="status.php"><button class="cek-pesanan">Cek Pesanan</button></a>
          <?php endif; ?>
          <a href="logout.php"><button class="logout">Logout</button></a>
        </div>
      </div>
    </div>
  </section>

  <script>
    feather.replace();

    <?php if ($isAdmin): ?>
      document.addEventListener('DOMContentLoaded', function() {
        const toggle = document.getElementById('dropdown-toggle');
        const menu = document.getElementById('dropdown-menu');

        toggle.addEventListener('click', function(e) {
          e.preventDefault();
          menu.style.display = (menu.style.display === 'none' || menu.style.display === '') ? 'block' : 'none';
        });

        document.addEventListener('click', function(e) {
          if (!toggle.contains(e.target) && !menu.contains(e.target)) {
            menu.style.display = 'none';
          }
        });
      });
    <?php endif; ?>
  </script>

  <script src="js/script.js"></script>

</body>

</html>