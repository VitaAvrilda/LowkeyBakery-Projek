<?php
session_start();
include 'koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

$id_user = $_SESSION['id_users'];
$error = '';
$success = '';



// Proses checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    var_dump($_POST);
    // Validasi item terpilih
    if (!isset($_POST['selected_items']) || empty($_POST['selected_items'])) {
        $error = "Pilih minimal satu produk untuk checkout!";
    } else {
        $selected_items = $_POST['selected_items'];
        
        // Validasi alamat
        $alamat_type = $_POST['alamat_type'];
        $alamat_pengiriman = '';
        $penerima = $_SESSION['nama'] ?? 'Customer';
        
        if ($alamat_type == 'existing') {
            // Gunakan alamat yang sudah ada
            if (!isset($_POST['selected_alamat']) || empty($_POST['selected_alamat'])) {
                $error = "Pilih alamat pengiriman!";
            } else {
                $id_alamat = $_POST['selected_alamat'];
                $query_alamat = "SELECT * FROM alamat WHERE id_alamat = '$id_alamat' AND id_users = '$id_user'";
                $result_alamat = mysqli_query($conn, $query_alamat);
                
                if (mysqli_num_rows($result_alamat) > 0) {
                    $alamat_data = mysqli_fetch_assoc($result_alamat);
                    $alamat_pengiriman = $alamat_data['alamat'];
                    $penerima = $alamat_data['penerima'];
                } else {
                    $error = "Alamat tidak valid!";
                }
            }
        } else {
            // Gunakan alamat manual
            if (!isset($_POST['manual_alamat']) || empty(trim($_POST['manual_alamat']))) {
                $error = "Masukkan alamat pengiriman manual!";
            } else {
                $alamat_pengiriman = trim($_POST['manual_alamat']);
            }
        }
        
        // Validasi rekening
        if (!isset($_POST['id_rekening']) || empty($_POST['id_rekening'])) {
            $error = "Pilih rekening bank untuk pembayaran!";
        } else {
            $id_rekening = $_POST['id_rekening'];
        }
        
        // Validasi bukti transfer
        if (empty($_FILES['bukti_transfer']['name'])) {
            $error = "Upload bukti transfer!";
        }
        
        // Validasi jenis pengiriman
        $jenis_pengiriman = $_POST['jenis_pengiriman'] ?? 'regular';
        $ongkos_kirim = ($jenis_pengiriman === 'express') ? 10000 : 0;
        
        if (empty($error)) {
            // Mulai transaction
            mysqli_begin_transaction($conn);
            
            try {
                // 1. Ambil data produk yang dipilih dari keranjang
                $items_str = "'" . implode("','", $selected_items) . "'";
                
                $query_keranjang = "SELECT k.*, p.namaProduk, p.harga, p.jumlahStok 
                                   FROM keranjang k 
                                   JOIN produk p ON k.id_produk = p.id_produk 
                                   WHERE k.id_users = '$id_user' AND k.id_produk IN ($items_str)";
                
                $result_keranjang = mysqli_query($conn, $query_keranjang);
                
                $items_checkout = [];
                $total_order = 0;
                
                // 2. Validasi stok dan hitung total
                while ($item = mysqli_fetch_assoc($result_keranjang)) {
                    if ($item['quantity'] > $item['jumlahStok']) {
                        throw new Exception("Stok produk '" . $item['namaProduk'] . "' tidak mencukupi. Stok tersedia: " . $item['jumlahStok']);
                    }
                    
                    $subtotal = $item['harga'] * $item['quantity'];
                    $total_order += $subtotal;
                    
                    $items_checkout[] = $item;
                }
                
                if (empty($items_checkout)) {
                    throw new Exception("Tidak ada item valid untuk checkout!");
                }
                
                // Hitung total akhir dengan ongkos kirim
                $total_akhir = $total_order + $ongkos_kirim;
                
                // 3. Handle upload bukti transfer
                $bukti_transfer = '';
                if (!empty($_FILES['bukti_transfer']['name'])) {
                    $file_name = $_FILES['bukti_transfer']['name'];
                    $file_tmp = $_FILES['bukti_transfer']['tmp_name'];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $allowed_ext = array('jpg', 'jpeg', 'png', 'gif', 'pdf');
                    
                    if (in_array($file_ext, $allowed_ext)) {
                        $new_file_name = 'bukti_' . uniqid() . '.' . $file_ext;
                        $upload_path = "img/bukti_transfer/" . $new_file_name;
                        
                        // Pastikan folder tujuan ada
                        if (!file_exists('img/bukti_transfer')) {
                            mkdir('img/bukti_transfer', 0777, true);
                        }
                        
                        // Pindahkan file upload
                        if (move_uploaded_file($file_tmp, $upload_path)) {
                            $bukti_transfer = $new_file_name;
                        } else {
                            throw new Exception("Gagal mengupload bukti transfer.");
                        }
                    } else {
                        throw new Exception("Format file tidak didukung. Hanya JPG, PNG, GIF, dan PDF yang diizinkan.");
                    }
                }
                
                // 4. Insert data ke tabel orders
                $catatan_pembayaran = $_POST['catatan_pembayaran'] ?? '';
                $status = 'pending';
                
                $query_order = "INSERT INTO orders (id_users, tgl_order, status, total, alamat, penerima, catatan, id_rekening, bukti_transfer, catatan_pembayaran, jenis_pengiriman, ongkos_kirim, created_at, updated_at) 
                               VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
                
                $stmt_order = mysqli_prepare($conn, $query_order);
                
                mysqli_stmt_bind_param($stmt_order, 'isssssisssd', 
                    $id_user,               // i (integer)
                    $status,                // s (string)
                    $total_akhir,           // s (string/double)
                    $alamat_pengiriman,     // s (string)
                    $penerima,              // s (string)
                    $catatan_pembayaran,    // s (string)
                    $id_rekening,           // i (integer)
                    $bukti_transfer,        // s (string)
                    $catatan_pembayaran,    // s (string)
                    $jenis_pengiriman,      // s (string)
                    $ongkos_kirim           // d (double)
                );
                
                $insert_order = mysqli_stmt_execute($stmt_order);
                
                if (!$insert_order) {
                    throw new Exception("Gagal membuat order: " . mysqli_error($conn));
                }
                
                $id_order = mysqli_insert_id($conn);
                
                // 5. Insert data ke tabel order_items dan update stok
                foreach ($items_checkout as $item) {
                    // Insert ke order_items
                    $query_order_item = "INSERT INTO order_items (id_order, id_produk, qty, harga, subtotal) 
                                        VALUES (?, ?, ?, ?, ?)";
                    
                    $stmt_item = mysqli_prepare($conn, $query_order_item);
                    $subtotal = $item['harga'] * $item['quantity'];
                    mysqli_stmt_bind_param($stmt_item, 'iiidd', 
                        $id_order, 
                        $item['id_produk'], 
                        $item['quantity'], 
                        $item['harga'], 
                        $subtotal
                    );
                    $insert_item = mysqli_stmt_execute($stmt_item);
                    
                    if (!$insert_item) {
                        throw new Exception("Gagal menambahkan item ke order: " . mysqli_error($conn));
                    }
                    
                    // Update stok produk
                    $new_stok = $item['jumlahStok'] - $item['quantity'];
                    $query_update_stok = "UPDATE produk SET jumlahStok = ? WHERE id_produk = ?";
                    
                    $stmt_stok = mysqli_prepare($conn, $query_update_stok);
                    mysqli_stmt_bind_param($stmt_stok, 'ii', $new_stok, $item['id_produk']);
                    $update_stok = mysqli_stmt_execute($stmt_stok);
                    
                    if (!$update_stok) {
                        throw new Exception("Gagal update stok produk: " . mysqli_error($conn));
                    }
                }
                
                // 6. Hapus item yang sudah di-checkout dari keranjang
                $query_delete_keranjang = "DELETE FROM keranjang 
                                          WHERE id_users = '$id_user' AND id_produk IN ($items_str)";
                
                $delete_keranjang = mysqli_query($conn, $query_delete_keranjang);
                
                if (!$delete_keranjang) {
                    throw new Exception("Gagal menghapus item dari keranjang: " . mysqli_error($conn));
                }
                
                // Commit transaction jika semua berhasil
                mysqli_commit($conn);
                
                $success = "Checkout berhasil! Order ID: #" . $id_order;
                
                // Redirect ke halaman sukses
                header("Location: order_success.php?id_order=" . $id_order);
                exit();
                
            } catch (Exception $e) {
                // Rollback transaction jika ada error
                mysqli_rollback($conn);
                
                // Hapus file bukti transfer jika sudah terupload
                if (!empty($bukti_transfer) && file_exists("img/bukti_transfer/" . $bukti_transfer)) {
                    unlink("img/bukti_transfer/" . $bukti_transfer);
                }
                
                $error = $e->getMessage();
            }
        }
    }
}

// Jika ada error, simpan di session dan redirect kembali ke cart
if (!empty($error)) {
    $_SESSION['checkout_error'] = $error;
    var_dump($error);
    // header("Location: cart.php");
    exit();
}
exit();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Lowkey Bakery</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .error-message {
            background: #fee;
            border: 1px solid #fcc;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            color: #d63031;
        }
        
        .success-message {
            background: #efe;
            border: 1px solid #cfc;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            color: #00b894;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #e64227;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-right: 10px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s ease;
        }
        
        .btn:hover {
            background: #d63031;
        }
        
        .btn-secondary {
            background: #636e72;
        }
        
        .btn-secondary:hover {
            background: #2d3436;
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .order-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .order-summary h3 {
            margin-top: 0;
            color: #2d3436;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ddd;
        }
        
        .summary-total {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            font-size: 18px;
            color: #e64227;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 2px solid #ddd;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <h1>Proses Checkout</h1>
        
        <?php if (!empty($error)): ?>
            <div class="error-message">
                <p><strong>Error:</strong> <?= htmlspecialchars($error) ?></p>
                <a href="cart.php" class="btn">Kembali ke Keranjang</a>
            </div>
        <?php elseif (!empty($success)): ?>
            <div class="success-message">
                <p><strong>Sukses!</strong> <?= htmlspecialchars($success) ?></p>
                
                <!-- Order Summary -->
                <div class="order-summary">
                    <h3>Ringkasan Order</h3>
                    <div class="summary-item">
                        <span>Order ID:</span>
                        <span>#<?= $id_order ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Total Pembayaran:</span>
                        <span>Rp <?= number_format($total_akhir, 0, ',', '.') ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Status:</span>
                        <span>Pending</span>
                    </div>
                    <div class="summary-item">
                        <span>Alamat Pengiriman:</span>
                        <span><?= htmlspecialchars($alamat_pengiriman) ?></span>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <a href="order_history.php" class="btn">Lihat Riwayat Order</a>
                    <a href="user_home.php" class="btn btn-secondary">Lanjutkan Belanja</a>
                </div>
            </div>
        <?php else: ?>
            <div class="processing">
                <p>Memproses checkout Anda...</p>
                <div class="loading"></div>
            </div>
            
            <script>
                // Redirect otomatis jika halaman ini diakses tanpa proses POST
                setTimeout(function() {
                    window.location.href = 'cart.php';
                }, 3000);
            </script>
        <?php endif; ?>
    </div>

    <script>
        // Tampilkan loading state pada tombol jika form disubmit
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function() {
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<div class="loading"></div>Memproses...';
                    }
                });
            });
        });
    </script>
</body>
</html>