<?php
session_start();
include 'koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

$id_user = $_SESSION['id_users'];
$id_order = isset($_GET['id_order']) ? intval($_GET['id_order']) : 0;

// Proses ketika user mengklik tombol Selesai
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['selesai'])) {
    $id_order_selesai = $_POST['id_order'];
    
    // Update status pesanan menjadi 'selesai'
    $update_query = "UPDATE orders SET status = 'selesai' WHERE id_order = ? AND id_users = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, 'ii', $id_order_selesai, $id_user);
    
    if (mysqli_stmt_execute($stmt)) {
        // Redirect ke halaman status dengan pesan sukses
        header("Location: status.php?success=1");
        exit();
    } else {
        $error = "Gagal mengupdate status pesanan";
    }
}

// Ambil data order
$query_order = "SELECT o.*, u.username 
               FROM orders o 
               JOIN users u ON o.id_users = u.id_users 
               WHERE o.id_order = ? AND o.id_users = ?";
$stmt = mysqli_prepare($conn, $query_order);
mysqli_stmt_bind_param($stmt, 'ii', $id_order, $id_user);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$order) {
    header("Location: cart.php");
    exit();
}

// Ambil items order
$query_items = "SELECT oi.*, p.namaProduk, p.image_url 
               FROM order_items oi 
               JOIN produk p ON oi.id_produk = p.id_produk 
               WHERE oi.id_order = ?";
$stmt_items = mysqli_prepare($conn, $query_items);
mysqli_stmt_bind_param($stmt_items, 'i', $id_order);
mysqli_stmt_execute($stmt_items);
$items = mysqli_stmt_get_result($stmt_items);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Success | Lowkey Bakery</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .success-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .order-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .order-details, .order-items {
            margin-bottom: 2rem;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            font-size: 14px;
            cursor: not-allowed;
        }
        
        .order-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .order-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 1rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            text-align: center;
            transition: background-color 0.3s;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn:hover {
            opacity: 0.9;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-primary {
            background: #007bff;
        }
        
        .btn-primary:hover {
            background: #0056b3;
        }
        
        .btn-completed {
            background: #6c757d;
            cursor: not-allowed;
        }
        
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 1rem;
        }
        
        .payment-instruction {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 1.5rem 0;
            border-left: 4px solid #007bff;
        }
        
        .payment-instruction h4 {
            margin-top: 0;
            color: #333;
        }
        
        .status-info {
            background: #e7f3ff;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            text-align: center;
            border-left: 4px solid #007bff;
        }
        
        .completed-info {
            background: #d4edda;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            text-align: center;
            border-left: 4px solid #28a745;
            color: #155724;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="success-container">
        <!-- Alert Error -->
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div style="margin-top: 70px;"></div>
        
        <div class="order-details">
            <h3>📦 Detail Order</h3>
            <p><strong>Order ID:</strong> #<?= $order['id_order'] ?></p>
            <p><strong>Tanggal:</strong> <?= date('d/m/Y H:i', strtotime($order['tgl_order'])) ?></p>
            <p><strong>Total:</strong> Rp <?= number_format($order['total'], 0, ',', '.') ?></p>
            <p><strong>Status Pembayaran:</strong> 
                <span style="font-weight: bold; color: 
                    <?= ($order['status_pembayaran'] ?? 'menunggu') == 'dikonfirmasi' ? '#28a745' : 
                       (($order['status_pembayaran'] ?? 'menunggu') == 'ditolak' ? '#dc3545' : '#ffc107') ?>">
                    <?= ucfirst($order['status_pembayaran'] ?? 'menunggu konfirmasi') ?>
                </span>
            </p>
            <p><strong>Status Pesanan:</strong> 
                <span style="font-weight: bold; color: 
                    <?= $order['status'] == 'selesai' ? '#28a745' : 
                       ($order['status'] == 'terkirim' ? '#28a745' : 
                       ($order['status'] == 'batal' ? '#dc3545' : '#007bff')) ?>">
                    <?= ucfirst($order['status']) ?>
                </span>
            </p>
            <p><strong>📍 Alamat Pengiriman:</strong> <?= htmlspecialchars($order['alamat']) ?></p>
            <p><strong>👤 Penerima:</strong> <?= htmlspecialchars($order['penerima']) ?></p>
            <?php if (!empty($order['catatan'])): ?>
                <p><strong>📝 Catatan:</strong> <?= htmlspecialchars($order['catatan']) ?></p>
            <?php endif; ?>
        </div>
        
        <div class="order-items">
            <h3>🛒 Items yang Dipesan</h3>
            <?php while ($item = mysqli_fetch_assoc($items)): ?>
                <div class="order-item">
                    <?php if (!empty($item['image_url'])): ?>
                        <img src="img/<?= $item['image_url'] ?>" alt="<?= $item['namaProduk'] ?>">
                    <?php else: ?>
                        <div style="width: 60px; height: 60px; background: #ddd; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                            <span>📦</span>
                        </div>
                    <?php endif; ?>
                    <div>
                        <strong><?= htmlspecialchars($item['namaProduk']) ?></strong>
                        <p>Qty: <?= $item['qty'] ?> × Rp <?= number_format($item['harga'], 0, ',', '.') ?></p>
                        <p>Subtotal: Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></p>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        
        <div class="action-buttons">
            <a href="user_home.php" class="btn btn-primary">Lanjutkan Belanja</a>
            
            <!-- Tombol Selesai hanya muncul jika status pesanan adalah 'terkirim' -->
            <?php if ($order['status'] == 'dalam perjalanan'): ?>
                <button class="btn btn-secondary" disabled>✅ Selesai</button>
            <?php elseif ($order['status'] == 'terkirim'): ?>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="id_order" value="<?= $order['id_order'] ?>">
                    <button type="submit" name="selesai" class="btn btn-success" 
                            onclick="return confirm('Konfirmasi pesanan sudah diterima?')">
                        ✅ Selesai
                    </button>
                </form>
            <?php elseif ($order['status'] == 'selesai'): ?>
                <button class="btn btn-completed" disabled>✅ Pesanan Selesai</button>
            <?php endif; ?>
        </div>
        
        <!-- Info status jika pesanan belum terkirim -->
        <?php if ($order['status'] != 'terkirim' && $order['status'] != 'selesai' && $order['status_pembayaran'] != 'ditolak'): ?>
        <div class="status-info">
            <p>📦 Pesanan Anda sedang dalam proses. 
            <?php if ($order['status'] == 'pending'): ?>
                Menunggu konfirmasi pembayaran.
            <?php elseif ($order['status'] == 'dikemas'): ?>
                Pesanan sedang dikemas.
            <?php elseif ($order['status'] == 'dikirim' || $order['status'] == 'dalam perjalanan'): ?>
                Pesanan sedang dalam pengiriman.
            <?php endif; ?>
            </p>
            <p>Tombol <strong>"Selesai"</strong> akan muncul ketika pesanan sudah <strong>terkirim</strong>.</p>
        </div>
        <?php endif; ?>

        <!-- Info jika pesanan sudah selesai -->
        <?php if ($order['status'] == 'selesai'): ?>
        <div class="completed-info">
            <p>🎉 Pesanan telah selesai! Terima kasih telah berbelanja di Lowkey Bakery.</p>
            <p>Silakan beri rating dan review untuk produk yang Anda beli.</p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>