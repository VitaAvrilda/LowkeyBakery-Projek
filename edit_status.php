<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: login.php");
  exit();
}

if (!isset($_GET['id'])) {
  echo "ID pesanan tidak valid.";
  exit();
}

$id_order = intval($_GET['id']);

$query = mysqli_query($conn, "SELECT * FROM orders WHERE id_order = $id_order");
if (!$query || mysqli_num_rows($query) == 0) {
  echo "Pesanan tidak ditemukan.";
  exit();
}

$data = mysqli_fetch_assoc($query);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $status = $_POST['status'];
  mysqli_query($conn, "UPDATE orders SET status='$status', updated_at=NOW() WHERE id_order=$id_order");
  header("Location: status.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Status | Lowkey Bakery</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    body {
      background-color: #fff8f5;
      padding: 50px 20px;
    }

    .form-box {
      max-width: 450px;
      margin: auto;
      background-color: #fff;
      border-radius: 15px;
      padding: 30px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }

    h2 {
      text-align: center;
      color: rgb(252, 63, 63);
      margin-bottom: 25px;
    }

    label {
      font-weight: 500;
      display: block;
      margin-bottom: 10px;
      color: #333;
    }

    select {
      width: 100%;
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 16px;
    }

    button {
      width: 100%;
      background-color: rgb(252, 63, 63);
      color: white;
      border: none;
      padding: 12px;
      border-radius: 8px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: 0.3s;
    }

    button:hover {
      background-color: #e74646;
    }

    .back-link {
      display: block;
      text-align: center;
      margin-top: 15px;
      text-decoration: none;
      color: #333;
      font-size: 14px;
    }

    .back-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>

  <div class="form-box">
    <h2>Edit Status Pesanan</h2>
    <form method="POST">
      <label for="status">Pilih Status Baru:</label>
      <select name="status" id="status" required>
        <option value="Dikemas" <?= ($data['status'] == 'Dikemas') ? 'selected' : '' ?>>Dikemas</option>
        <option value="Dalam Perjalanan" <?= ($data['status'] == 'Dalam Perjalanan') ? 'selected' : '' ?>>Dalam Perjalanan</option>
        <option value="Terkirim" <?= ($data['status'] == 'Terkirim') ? 'selected' : '' ?>>Terkirim</option>
      </select>

      <button type="submit">Simpan Perubahan</button>
    </form>
    <a href="status.php" class="back-link">← Kembali ke Daftar Pesanan</a>
  </div>

</body>
</html>

