<?php
$conn = mysqli_connect("localhost", "root", "", "app_lowkeybakery");
if (!$conn) {
    echo "Koneksi gagal";
}

if (isset($_POST['tambah'])) {
    $kode = $_POST['kode_barang'];
    $nama = $_POST['nama_barang'];
    $jumlah = $_POST['jumlah'];

    $sql = "INSERT INTO stok (kode_barang, nama_barang, jumlah) VALUES ('$kode','$nama','$jumlah')";
    mysqli_query($conn, $sql);
    header("Location: stok.php");
}

if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $sql = "DELETE FROM stok WHERE id_stok='$id'";
    mysqli_query($conn, $sql);
    header("Location: stok.php");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Stok Barang</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { color: #e64227; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        table, th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
        th { background: #e64227; color: white; }
        form { margin-top: 20px; }
        input, button { padding: 8px; margin: 5px; }
        button { background: #e64227; color: white; border: none; cursor: pointer; }
        button:hover { background: #c12b15; }
    </style>
</head>
<body>
    <h2>Manajemen Stok Barang</h2>

    <form method="post">
        <input type="text" name="kode_barang" placeholder="Kode Barang" required>
        <input type="text" name="nama_barang" placeholder="Nama Barang" required>
        <input type="number" name="jumlah" placeholder="Jumlah" required>
        <button type="submit" name="tambah">Tambah</button>
    </form>

    <table>
        <tr>
            <th>ID</th>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Jumlah</th>
            <th>Terakhir Update</th>
            <th>Aksi</th>
        </tr>
        <?php
        $result = mysqli_query($conn, "SELECT * FROM stok ORDER BY id_stok DESC");
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>
                <td>{$row['id_stok']}</td>
                <td>{$row['kode_barang']}</td>
                <td>{$row['nama_barang']}</td>
                <td>{$row['jumlah']}</td>
                <td>{$row['tanggal_update']}</td>
                <td><a href='stok.php?hapus={$row['id_stok']}' onclick=\"return confirm('Yakin hapus?')\">Hapus</a></td>
            </tr>";
        }
        ?>
    </table>
</body>
</html>
