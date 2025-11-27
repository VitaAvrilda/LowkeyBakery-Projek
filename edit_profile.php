<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include 'koneksi.php';

if (!isset($_SESSION['email'])) {
  echo "<script>alert('Silakan login terlebih dahulu.'); window.location.href='login.php';</script>";
  exit;
}

$isAdmin = isset($_SESSION['level']) && $_SESSION['level'] === 'admin';

$emailSession = $_SESSION['email'];
$queryUser = mysqli_query($conn, "SELECT * FROM users WHERE email='$emailSession'");
$dataUser = mysqli_fetch_assoc($queryUser);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = mysqli_real_escape_string($conn, $_POST['email']);
  $telepon = mysqli_real_escape_string($conn, $_POST['telepon']);
  $tanggal_lahir = mysqli_real_escape_string($conn, $_POST['tanggal_lahir']);
  $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);

  $update = mysqli_query($conn, "UPDATE users SET email='$email', telepon='$telepon', tanggal_lahir='$tanggal_lahir', alamat='$alamat' WHERE id_users='{$dataUser['id_users']}'");

  if ($update) {
    $_SESSION['email'] = $email;
    $_SESSION['telepon'] = $telepon;
    $_SESSION['tanggal_lahir'] = $tanggal_lahir;
    $_SESSION['alamat'] = $alamat;

    echo "<script>alert('Perubahan profil berhasil disimpan.'); window.location.href='profile.php';</script>";
    exit;
  } else {
    echo "<script>alert('Gagal menyimpan perubahan.');</script>";
  }
}

$user = [
  "email" => $dataUser['email'],
  "telepon" => $dataUser['telepon'],
  "tanggal_lahir" => $dataUser['tanggal_lahir'],
  "alamat" => $dataUser['alamat']
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Edit Profil | Lowkey Bakery</title>

  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet"/>

  <style>
    :root {
      --primary: #e64227;
      --background: #f2f0ea;
    }
    * {
      font-family: "Poppins", sans-serif;
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      text-decoration: none;
    }
    body {
      background-color: var(--background);
      min-height: 100vh;
      color: #000;
    }
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 1rem 5%;
      background-color: #a8d5e3;
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      height: 70px;
      z-index: 999;
    }
    .navbar-logo img {
      width: 120px;
    }
    .navbar-nav a {
      margin: 0 10px;
      color: #000;
      font-size: 1rem;
    }
    .navbar-nav a:hover {
      color: var(--primary);
    }
    .navbar-extra a {
      color: var(--primary);
      margin-left: 10px;
      font-size: 1.2rem;
    }
    .dropdown-menu {
      display: none;
      position: absolute;
      top: 70px;
      right: 30px;
      background: white;
      border: 1px solid #ccc;
      border-radius: 6px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.15);
      width: 180px;
      z-index: 1000;
    }
    .dropdown-menu a {
      display: block;
      padding: 12px 16px;
      color: #333;
      font-size: 14px;
    }
    .dropdown-menu a:hover {
      background-color: #f7f7f7;
    }
    main {
      padding: 120px 30px 60px;
    }
    .edit-profile {
      max-width: 500px;
      margin: auto;
      background: white;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    .edit-profile h2 {
      text-align: center;
      margin-bottom: 20px;
      color: var(--primary);
    }
    .input-group {
      display: flex;
      align-items: center;
      border: 1px solid #ccc;
      padding: 10px 15px;
      border-radius: 5px;
      background: #fff;
      margin-bottom: 15px;
    }
    .input-group i {
      margin-right: 10px;
    }
    .input-group input,
    .input-group textarea {
      width: 100%;
      font-size: 15px;
      border: none;
      background: transparent;
    }
    .btn-edit {
      width: 100%;
      padding: 12px;
      background: var(--primary);
      color: #fff;
      border-radius: 5px;
      font-weight: bold;
      cursor: pointer;
      margin-top: 15px;
    }
    @media (max-width: 600px) {
      .navbar-nav { display: none; }
    }
  </style>
</head>
<body>
  <nav class="navbar">
    <a href="index.html" class="navbar-logo">
      <img src="image/Logo.png" alt="Logo Lowkey Bakery"/>
    </a>
    <div class="navbar-nav">
      <a href="index.php#menu">Menu</a>
      <a href="index.php#sosial&store">Sosial&Store</a>
      <a href="index.php#review">Review</a>
      <a href="index.php#about us">About Us</a>
    </div>
    <div class="navbar-extra">
      <a href="keranjang.php"><i data-feather="shopping-cart"></i></a>
      <a href="profile.php"><i data-feather="user"></i></a>
      <?php if ($isAdmin): ?>
        <a href="#" id="dropdown-toggle"><i data-feather="menu"></i></a>
      <?php endif; ?>
    </div>
  </nav>

  <main>
    <section class="edit-profile">
      <h2>Edit Profil</h2>
      <form method="POST">
        <div class="input-group">
          <i data-feather="mail"></i>
          <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>
        <div class="input-group">
          <i data-feather="phone"></i>
          <input type="text" name="telepon" value="<?php echo htmlspecialchars($user['telepon']); ?>" required>
        </div>
        <div class="input-group">
          <i data-feather="calendar"></i>
          <input type="date" name="tanggal_lahir" value="<?php echo htmlspecialchars($user['tanggal_lahir']); ?>" required>
        </div>
        <div class="input-group">
          <i data-feather="map-pin"></i>
          <textarea name="alamat" required><?php echo htmlspecialchars($user['alamat']); ?></textarea>
        </div>
        <button class="btn-edit" type="submit">Simpan Perubahan</button>
      </form>
    </section>
  </main>

  <script src="https://unpkg.com/feather-icons"></script>
  <script>feather.replace();</script>
</body>
</html>
