<?php
session_start();

$host = 'localhost';
$user = 'root';
$password = '';
$database = 'lowkeybakery_app';
$koneksi = new mysqli($host, $user, $password, $database);
if ($koneksi->connect_errno) {
    echo "Gagal koneksi ke database: " . $koneksi->connect_error;
    exit();
}


if (isset($_POST['ubah_status']) && isset($_POST['id_order']) && isset($_POST['status'])) {
    $id_order = $_POST['id_order'];
    $status_baru = $_POST['status'];

   
    if (!empty($status_baru)) {
        $stmt = $koneksi->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id_order = ?");
        $stmt->bind_param("si", $status_baru, $id_order);
        $stmt->execute();
        $stmt->close();
    }

    
    header("Location: riwayat_pesanan.php");
    exit();
}


$query = "SELECT o.id_order, o.tggl_order, o.status, o.total, oi.nama_produk, oi.qty, oi.harga
          FROM orders o
          LEFT JOIN order_items oi ON o.id_order = oi.id_order
          ORDER BY o.tggl_order DESC";
$result = $koneksi->query($query);


$pesanan = [];
while ($row = $result->fetch_assoc()) {
    $id_order = $row['id_order'];
    if (!isset($pesanan[$id_order])) {
        $pesanan[$id_order] = [
            'id_order' => $id_order,
            'tggl_order' => $row['tggl_order'],
            'status' => $row['status'],
            'total' => $row['total'],
            'items' => []
        ];
    }
    $pesanan[$id_order]['items'][] = [
        'nama_produk' => $row['nama_produk'],
        'qty' => $row['qty'],
        'harga' => $row['harga']
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Riwayat Pesanan | Admin</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f9f9f9;
      padding: 20px;
    }
    h1 {
      color: #fc3f3f;
      text-align: center;
    }
    .pesanan-card {
      background: #fff;
      padding: 15px 20px;
      margin-bottom: 20px;
      border-radius: 10px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }
    .pesanan-card h3 {
      margin: 0 0 10px;
    }
    .pesanan-card p {
      margin: 5px 0;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
    }
    th, td {
      border: 1px solid #ddd;
      padding: 6px;
      text-align: left;
    }
    th {
      background-color: #fc3f3f;
      color: white;
    }
    .status-form {
      margin-top: 10px;
    }
    .status-form select {
      padding: 6px 10px;
      border: 1px solid #ccc;
      border-radius: 5px;
    }
    .status-form button {
      padding: 6px 15px;
      background: orange;
      color: white;
      border: none;
      border-radius: 5px;
      font-weight: bold;
      cursor: pointer;
    }
    .status-form button:hover {
      background: darkorange;
    }
    .back-btn {
      display: block;
      width: fit-content;
      margin: 30px auto 0;
      padding: 10px 20px;
      background-color: #fc3f3f;
      color: white;
      text-decoration: none;
      border-radius: 5px;
      font-weight: bold;
    }
    .back-btn:hover {
      background-color: #e33a3a;
    }
  </style>
</head>
<body>

<h1>Riwayat Pesanan</h1>

<?php if (empty($pesanan)) : ?>
  <p style="text-align:center;">Belum ada pesanan.</p>
<?php else : ?>
  <?php foreach ($pesanan as $order): ?>
    <div class="pesanan-card">
      <h3>ID Pesanan: <?= $order['id_order'] ?></h3>
      <p>Tanggal: <?= $order['tggl_order'] ?></p>
      <p>Status: <strong><?= ucfirst($order['status']) ?></strong></p>

      <table>
        <tr>
          <th>Produk</th>
          <th>Jumlah</th>
          <th>Harga</th>
        </tr>
        <?php foreach ($order['items'] as $item): ?>
          <tr>
            <td><?= $item['nama_produk'] ?></td>
            <td><?= $item['qty'] ?></td>
            <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
          </tr>
        <?php endforeach; ?>
      </table>

      <p>Total: <strong>Rp <?= number_format($order['total'], 0, ',', '.') ?></strong></p>

      
      <form method="post" class="status-form">
        <input type="hidden" name="id_order" value="<?= $order['id_order'] ?>">
        <select name="status" required>
          <option value="">--Ubah Status--</option>
          <option value="pending" <?= $order['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
          <option value="dikemas" <?= $order['status'] == 'dikemas' ? 'selected' : '' ?>>Dikemas</option>
          <option value="dalam perjalanan" <?= $order['status'] == 'dalam perjalanan' ? 'selected' : '' ?>>Dalam Perjalanan</option>
          <option value="terkirim" <?= $order['status'] == 'terkirim' ? 'selected' : '' ?>>Selesai</option>
          <option value="batal" <?= $order['status'] == 'batal' ? 'selected' : '' ?>>Batal</option>
        </select>
        <button type="submit" name="ubah_status">Update</button>
      </form>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<a href="status.php" class="back-btn">← Kembali ke Status</a>

</body>
</html>

