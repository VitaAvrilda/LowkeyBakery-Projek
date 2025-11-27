<?php
session_start();
include 'koneksi.php';

$cek = mysqli_query($conn, "SELECT COUNT(*) AS jumlah FROM menu");
$jumlah = mysqli_fetch_assoc($cek)['jumlah'];

if ($jumlah == 0) {
    $produk_awal = [
        ['Kue Coklat', 'Cakes', 'coklat.jpg'],
        ['Roti Tawar', 'Bread', 'tawar.jpg'],
        ['Kue Lapis', 'Tradisional Snack', 'lapis.jpg'],
        ['Kue Keju', 'Cookies', 'keju.jpg'],
        ['Croissant', 'Pastry', 'croissant.jpg'],
        ['Brownies', 'Cakes', 'brownies.jpg'],
        ['Donat', 'Bread', 'donat.jpg'],
        ['Kastengel', 'Cookies', 'kastengel.jpg'],
        ['Pastel', 'Tradisional Snack', 'pastel.jpg'],
        ['Cinnamon Roll', 'Pastry', 'cinnamon.jpg'],
        ['Kue Tart', 'Cakes', 'tart.jpg'],
        ['Bagel', 'Bread', 'bagel.jpg'],
        ['Putri Salju', 'Cookies', 'putrisalju.jpg'],
        ['Lemper', 'Tradisional Snack', 'lemper.jpg'],
        ['Pain au Chocolat', 'Pastry', 'painchoco.jpg'],
        ['Cupcake', 'Cakes', 'cupcake.jpg'],
        ['Roti Manis', 'Bread', 'rotimanis.jpg'],
        ['Nastar', 'Cookies', 'nastar.jpg'],
        ['Dadar Gulung', 'Tradisional Snack', 'dadargulung.jpg'],
        ['Eclair', 'Pastry', 'eclair.jpg'],
        ['Cheesecake', 'Cakes', 'cheesecake.jpg'],
        ['Roti Isi', 'Bread', 'rotiisi.jpg'],
        ['Sagu Keju', 'Cookies', 'sagukeju.jpg'],
        ['Kue Cucur', 'Tradisional Snack', 'cucur.jpg'],
        ['Palmier', 'Pastry', 'palmier.jpg'],
        ['Roll Cake', 'Cakes', 'rollcake.jpg'],
        ['French Bread', 'Bread', 'frenchbread.jpg'],
        ['Lidah Kucing', 'Cookies', 'lidahkucing.jpg'],
        ['Kue Lumpur', 'Tradisional Snack', 'lumpur.jpg'],
        ['Danish', 'Pastry', 'danish.jpg'],
        ['Opera Cake', 'Cakes', 'opera.jpg'],
        ['Roti Gandum', 'Bread', 'gandum.jpg'],
        ['Butter Cookies', 'Cookies', 'butter.jpg'],
        ['Bolu Kukus', 'Tradisional Snack', 'bolukukus.jpg'],
        ['Tartlet', 'Pastry', 'tartlet.jpg'],
        ['Tiramisu', 'Cakes', 'tiramisu.jpg'],
        ['Roti Pizza', 'Bread', 'rotipizza.jpg'],
        ['Choco Chip', 'Cookies', 'choco.jpg']
    ];

    foreach ($produk_awal as $produk) {
        mysqli_query($conn, "INSERT INTO menu (nama, kategori, gambar) VALUES ('$produk[0]', '$produk[1]', '$produk[2]')");
    }
}

if (isset($_POST['tambah'])) {
    $nama = $_POST['nama'];
    $kategori = $_POST['kategori'];
    $gambar = $_FILES['gambar']['name'];
    $lokasi = $_FILES['gambar']['tmp_name'];
    move_uploaded_file($lokasi, "image/$gambar");

    mysqli_query($conn, "INSERT INTO menu (nama, kategori, gambar) VALUES ('$nama', '$kategori', '$gambar')");
    header("Location: edit_menu.php");
    exit();
}

if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM menu WHERE id = $id");
    header("Location: edit_menu.php");
    exit();
}

$data = mysqli_query($conn, "SELECT * FROM menu ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Menu | Admin Lowkey Bakery</title>
  <link rel="stylesheet" href="style_admin.css">
  <link href="https://fonts.googleapis.com/css2?family=Quicksand&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Quicksand', sans-serif; background-color: #fff; margin: 0; padding: 0; }
    .container { padding: 30px; }
    h2 { color: rgb(252, 63, 63); text-align: center; }
    form, table { margin-top: 20px; width: 100%; }
    input[type="text"], select { padding: 8px; width: 100%; margin-bottom: 10px; border: 1px solid #ccc; border-radius: 6px; }
    input[type="file"] { margin-bottom: 10px; }
    button { background-color: rgb(252, 63, 63); color: white; padding: 10px 15px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: center; padding: 10px; border-bottom: 1px solid #ccc; }
    th { background-color: rgb(252, 63, 63); color: white; }
    img { width: 60px; height: 60px; object-fit: cover; border-radius: 6px; }
    .action-btns a { margin: 0 5px; text-decoration: none; color: rgb(252, 63, 63); font-weight: bold; }
    .edit-form { background-color: #f9f9f9; border: 1px solid #ccc; padding: 20px; margin-top: 30px; border-radius: 10px; }
    .back-profile { display: inline-block; margin-top: 20px; background-color: rgb(252, 63, 63); color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold; transition: background 0.3s ease; }
    .back-profile:hover { background-color: #ff3d3d; }
  </style>
</head>
<body>
  <div class="container">
    <h2>Edit Menu</h2>
    <form action="" method="POST" enctype="multipart/form-data">
      <input type="text" name="nama" placeholder="Nama Menu" required>
      <select name="kategori" required>
        <option value="Cookies">Cookies</option>
        <option value="Pastry">Pastry</option>
        <option value="Cakes">Cakes</option>
        <option value="Bread">Bread</option>
        <option value="Tradisional Snack">Tradisional Snack</option>
      </select>
      <input type="file" name="gambar" required>
      <button type="submit" name="tambah">Tambah Menu</button>
    </form>

    <table>
      <tr>
        <th>No</th>
        <th>Nama</th>
        <th>Kategori</th>
        <th>Gambar</th>
        <th>Aksi</th>
      </tr>
      <?php $no = 1; foreach ($data as $row): ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><?= $row['nama'] ?></td>
          <td><?= $row['kategori'] ?></td>
          <td><img src="image/<?= $row['gambar'] ?>" alt="<?= $row['nama'] ?>"></td>
          <td class="action-btns">
            <a href="edit_menu.php?edit=<?= $row['id'] ?>">Edit</a> |
            <a href="edit_menu.php?hapus=<?= $row['id'] ?>" onclick="return confirm('Hapus menu ini?')">Hapus</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>

    <?php if (isset($_GET['edit'])):
      $id = $_GET['edit'];
      $edit = mysqli_query($conn, "SELECT * FROM menu WHERE id = $id");
      $dataEdit = mysqli_fetch_assoc($edit);
      ?>
      <div class="edit-form">
        <h3>Edit Menu: <?= $dataEdit['nama'] ?></h3>
        <form action="" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="id_edit" value="<?= $dataEdit['id'] ?>">
          <input type="text" name="nama_edit" value="<?= $dataEdit['nama'] ?>" required>
          <select name="kategori_edit" required>
            <option value="Cookies" <?= $dataEdit['kategori'] == 'Cookies' ? 'selected' : '' ?>>Cookies</option>
            <option value="Pastry" <?= $dataEdit['kategori'] == 'Pastry' ? 'selected' : '' ?>>Pastry</option>
            <option value="Cakes" <?= $dataEdit['kategori'] == 'Cakes' ? 'selected' : '' ?>>Cakes</option>
            <option value="Bread" <?= $dataEdit['kategori'] == 'Bread' ? 'selected' : '' ?>>Bread</option>
            <option value="Tradisional Snack" <?= $dataEdit['kategori'] == 'Tradisional Snack' ? 'selected' : '' ?>>Tradisional Snack</option>
          </select>
          <input type="file" name="gambar_edit">
          <a href="profile.php" class="back-profile">← Kembali ke Profil</a>
          <button type="submit" name="simpan_edit">Simpan Perubahan</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>

<?php
if (isset($_POST['simpan_edit'])) {
    $id_edit = $_POST['id_edit'];
    $nama = $_POST['nama_edit'];
    $kategori = $_POST['kategori_edit'];

    if (!empty($_FILES['gambar_edit']['name'])) {
        $gambar = $_FILES['gambar_edit']['name'];
        $lokasi = $_FILES['gambar_edit']['tmp_name'];
        move_uploaded_file($lokasi, "image/$gambar");
        mysqli_query($conn, "UPDATE menu SET nama='$nama', kategori='$kategori', gambar='$gambar' WHERE id=$id_edit");
    } else {
        mysqli_query($conn, "UPDATE menu SET nama='$nama', kategori='$kategori' WHERE id=$id_edit");
    }

    echo "<script>window.location.href='edit_menu.php';</script>";
}
?>
