<?php
session_start();
include 'koneksi.php';

date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['email'])) {
  header("Location: login.php");
  exit();
}

$email = $_SESSION['email'];
$id_users = $_SESSION['id_users'] ?? null;
$role = $_SESSION['role'] ?? null;

$isAdmin = ($role === 'admin');

if (!$id_users || !$role) {
  $queryUser = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' LIMIT 1");
  if ($queryUser && mysqli_num_rows($queryUser) > 0) {
    $data = mysqli_fetch_assoc($queryUser);
    $id_users = $data['id_users'];
    $role = $data['role'];
    $_SESSION['id_users'] = $id_users;
    $_SESSION['role'] = $role;
  } else {
    echo "User tidak ditemukan.";
    exit();
  }
}

if ($role === 'admin') {
  $queryOrder = mysqli_query($conn, "SELECT * FROM orders ORDER BY id_order DESC");
} else {
  $queryOrder = mysqli_query($conn, "SELECT * FROM orders WHERE id_users='$id_users' ORDER BY id_order DESC");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Status Pesanan | Lowkey Bakery</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/feather-icons"></script>
  <style>
    * {
      margin: 0;
      padding: 0;
      font-family: 'Poppins', sans-serif;
      box-sizing: border-box;
    }

    body {
      background-color: #fff8f5;
      color: #333;
    }

    nav.navbar {
      height: 80px; 
      background-color: #a8d5e3;
      padding: 0 5%;
      display: flex;
      justify-content: space-between;
      align-items: center;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    nav .navbar-logo {
      display: flex;
      align-items: center;
      height: 100%;
    }

    nav .navbar-logo img {
      height: 120px;
      width: auto;
    }

    nav .navbar-nav a {
      margin: 0 15px;
      color: #333;
      text-decoration: none;
      font-weight: 500;
    }

    nav .navbar-extra a {
      margin-left: 15px;
      color: #333;
    }

    .container {
      max-width: 900px;
      margin: 40px auto;
      background: #fff;
      padding: 30px;
      border-radius: 15px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    h2 {
      text-align: center;
      color: rgb(252, 63, 63);
      margin-bottom: 25px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 20px;
    }

    table th, table td {
      border: 1px solid #ddd;
      padding: 12px;
      text-align: center;
    }

    table th {
      background-color: rgb(252, 63, 63);
      color: white;
    }

    .btn-edit {
      background-color: transparent;
      border: none;
      color: rgb(252, 63, 63);
      font-weight: 600;
      cursor: pointer;
      text-decoration: underline;
    }

    .btn-kembali {
      display: block;
      width: fit-content;
      margin: 30px auto 0;
      padding: 10px 25px;
      background-color: rgb(252, 63, 63);
      color: white;
      text-decoration: none;
      border-radius: 8px;
      font-weight: 500;
      transition: background 0.3s ease;
      text-align: center;
    }

    .btn-kembali:hover {
      background-color: #e74646;
    }

    p {
      text-align: center;
      margin-top: 30px;
      color: #555;
    }

    /* Style untuk status pembayaran ditolak */
    .status-ditolak {
      color: #ff0000;
      font-weight: 600;
    }
  </style>
</head>
<body>

<nav class="navbar">
  <a href="#" class="navbar-logo">
    <img src="image/Logo.png" alt="Lowkey Bakery">
  </a>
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
    <a href="keranjang.php"><i data-feather="shopping-cart"></i></a>
    <a href="profile.php"><i data-feather="user"></i></a>
  </div>
</nav>

<div class="container">
  <h2>Status Pesanan</h2>

  <?php if ($queryOrder && mysqli_num_rows($queryOrder) > 0): ?>
    <table>
      <thead>
        <tr>
          <th>ID Pesanan</th>
          <th>Tanggal</th>
          <th>Status</th>
          <th>Total</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = mysqli_fetch_assoc($queryOrder)): ?>
          <tr>
            <td><?= $row['id_order'] ?></td>
            <td><?= date("d-m-Y H:i:s", strtotime($row['tgl_order'])) ?></td>
            <td class="<?= $row['status_pembayaran'] == 'ditolak' ? 'status-ditolak' : '' ?>">
              <?= $row['status_pembayaran'] == 'ditolak' ? 'Pembayaran Ditolak' : ucfirst($row['status']) ?>
            </td>
            <td>Rp <?= number_format($row['total'], 0, ',', '.') ?></td>
            <td>
            <?php if ($role === 'admin'): ?>
                <a href="edit_status.php?id=<?= $row['id_order'] ?>" class="btn-edit">Edit</a>
                <?php endif; ?>
                <a href="order_success.php?id_order=<?= $row['id_order'] ?>" class="btn-edit">Detail</a>
              </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p>Belum ada pesanan yang dibuat.</p>
  <?php endif; ?>
<a href="<?= ($role === 'admin') ? 'index.php' : 'user_home.php'; ?>" class="btn-kembali">Kembali ke Beranda</a>
</div>

<script>
  feather.replace();
</script>
</body>
</html>