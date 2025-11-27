<?php
session_start();
include 'koneksi.php'; 

// Pastikan user sudah login
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

// Pastikan ada item yang dipilih untuk checkout
if (!isset($_SESSION['checkout_items']) || empty($_SESSION['checkout_items'])) {
    header("Location: cart.php");
    exit();
}

$id_user = $_SESSION['id_users'];
$selected_items = $_SESSION['checkout_items'];

// Ambil data alamat user
$query_alamat = "SELECT * FROM alamat WHERE id_users = '$id_user' ORDER BY id_alamat DESC";
$alamat_list = mysqli_query($conn, $query_alamat);

// Proses checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proses_checkout'])) {
    // Validasi data
    $errors = [];
    
    // Validasi alamat
    if ($_POST['alamat_type'] == 'existing') {
        if (empty($_POST['selected_alamat'])) {
            $errors[] = "Pilih alamat pengiriman";
        } else {
            $id_alamat = $_POST['selected_alamat'];
        }
    } else {
        if (empty(trim($_POST['manual_alamat']))) {
            $errors[] = "Masukkan alamat pengiriman manual";
        } else {
            // Simpan alamat manual ke database
            $manual_alamat = mysqli_real_escape_string($conn, $_POST['manual_alamat']);
            $query_manual = "INSERT INTO alamat (id_users, alamat, created_at) 
                            VALUES ('$id_user', '$manual_alamat', NOW())";
            if (mysqli_query($conn, $query_manual)) {
                $id_alamat = mysqli_insert_id($conn);
            } else {
                $errors[] = "Gagal menyimpan alamat manual";
            }
        }
    }
    
    // Validasi metode pembayaran
    if (empty($_POST['metode_pembayaran'])) {
        $errors[] = "Pilih metode pembayaran";
    } else {
        $metode_pembayaran = $_POST['metode_pembayaran'];
    }
    
    // Jika tidak ada error, proses checkout
    if (empty($errors)) {
        // Hitung total harga
        $total_harga = 0;
        $item_details = [];
        
        foreach ($selected_items as $id_produk) {
            $query_produk = "SELECT p.*, k.quantity 
                            FROM produk p 
                            JOIN keranjang k ON p.id_produk = k.id_produk 
                            WHERE k.id_users = '$id_user' AND p.id_produk = '$id_produk'";
            $result = mysqli_query($conn, $query_produk);
            if ($row = mysqli_fetch_assoc($result)) {
                $subtotal = $row['harga'] * $row['quantity'];
                $total_harga += $subtotal;
                $item_details[] = $row;
            }
        }
        
        // Insert ke tabel pesanan
        $query_order = "INSERT INTO pesanan (id_users, id_alamat, total_harga, metode_pembayaran, status, created_at) 
                       VALUES ('$id_user', '$id_alamat', '$total_harga', '$metode_pembayaran', 'pending', NOW())";
        
        if (mysqli_query($conn, $query_order)) {
            $id_pesanan = mysqli_insert_id($conn);
            
            // Insert detail pesanan
            foreach ($item_details as $item) {
                $id_produk = $item['id_produk'];
                $quantity = $item['quantity'];
                $harga = $item['harga'];
                $subtotal = $harga * $quantity;
                
                $query_detail = "INSERT INTO detail_pesanan (id_pesanan, id_produk, quantity, harga) 
                               VALUES ('$id_pesanan', '$id_produk', '$quantity', '$harga')";
                mysqli_query($conn, $query_detail);
                
                // Hapus dari keranjang
                $query_delete_cart = "DELETE FROM keranjang WHERE id_users = '$id_user' AND id_produk = '$id_produk'";
                mysqli_query($conn, $query_delete_cart);
            }
            
            // Hapus session checkout items
            unset($_SESSION['checkout_items']);
            
            // Redirect ke halaman sukses
            $_SESSION['order_success'] = "Pesanan berhasil dibuat dengan ID: #" . $id_pesanan;
            header("Location: order_success.php?id=" . $id_pesanan);
            exit;
        } else {
            $errors[] = "Gagal membuat pesanan: " . mysqli_error($conn);
        }
    }
    
    // Jika ada error, tampilkan
    if (!empty($errors)) {
        $error_message = implode("<br>", $errors);
    }
}

// Ambil data produk yang dipilih untuk checkout
$placeholders = implode(',', array_fill(0, count($selected_items), '?'));
$query = "SELECT k.*, p.namaProduk, p.harga, p.image_url, p.deskripsi 
          FROM keranjang k 
          JOIN produk p ON k.id_produk = p.id_produk 
          WHERE k.id_users = '$id_user' AND k.id_produk IN ($placeholders)
          ORDER BY k.created_at DESC";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, str_repeat('i', count($selected_items)), ...$selected_items);
mysqli_stmt_execute($stmt);
$keranjang = mysqli_stmt_get_result($stmt);

$total_harga = 0;
$jumlah_produk = 0;

// Hitung total harga dan jumlah produk
if (mysqli_num_rows($keranjang) > 0) {
    mysqli_data_seek($keranjang, 0);
    while ($item = mysqli_fetch_assoc($keranjang)) {
        $total_harga += $item['harga'] * $item['quantity'];
        $jumlah_produk += $item['quantity'];
    }
    mysqli_data_seek($keranjang, 0);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Checkout | Lowkey Bakery</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet"/>
<script src="https://unpkg.com/feather-icons"></script>

<style>
    .checkout-container {
        max-width: 1200px;
        margin: 2rem auto;
        padding: 0 1rem;
        font-family: 'Poppins', sans-serif;
    }
    
    .checkout-steps {
        display: flex;
        justify-content: center;
        margin-bottom: 2rem;
    }
    
    .step {
        display: flex;
        align-items: center;
        margin: 0 1rem;
    }
    
    .step-number {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #ddd;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 10px;
    }
    
    .step.active .step-number {
        background: #007bff;
        color: white;
    }
    
    .checkout-content {
        display: grid;
        grid-template-columns: 1fr 400px;
        gap: 2rem;
    }
    
    .checkout-form {
        background: #f8f9fa;
        padding: 2rem;
        border-radius: 10px;
    }
    
    .order-summary {
        background: white;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        position: sticky;
        top: 2rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
    }
    
    .option-group {
        border: 1px solid #ddd;
        border-radius: 5px;
        overflow: hidden;
    }
    
    .option-group label {
        display: block;
        padding: 1rem;
        border-bottom: 1px solid #ddd;
        cursor: pointer;
        margin: 0;
    }
    
    .option-group label:last-child {
        border-bottom: none;
    }
    
    .option-content {
        margin-left: 2rem;
    }
    
    .address-select, .manual-address, .payment-select {
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #ddd;
        border-radius: 5px;
        margin-top: 0.5rem;
    }
    
    .manual-address {
        height: 100px;
        resize: vertical;
    }
    
    .product-item {
        display: flex;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #eee;
    }
    
    .product-image {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 8px;
        margin-right: 1rem;
    }
    
    .product-info {
        flex: 1;
    }
    
    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
    }
    
    .summary-row.total {
        font-weight: bold;
        font-size: 1.2em;
        border-top: 1px solid #ddd;
        padding-top: 1rem;
        margin-top: 1rem;
    }
    
    .checkout-btn {
        background: #28a745;
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 1.1em;
        width: 100%;
        margin-top: 1rem;
    }
    
    .error-message {
        background: #f8d7da;
        color: #721c24;
        padding: 1rem;
        border-radius: 5px;
        margin-bottom: 1rem;
    }
    
    .back-btn {
        display: inline-block;
        background: #6c757d;
        color: white;
        padding: 10px 20px;
        border-radius: 5px;
        text-decoration: none;
        margin-bottom: 1rem;
    }
</style>
</head>
<body>

    <?php include 'navbar.php'; ?>

<section class="checkout-container">
    <a href="cart.php" class="back-btn">← Kembali ke Keranjang</a>
    
    <div class="checkout-steps">
        <div class="step active">
            <div class="step-number">1</div>
            <span>Keranjang</span>
        </div>
        <div class="step active">
            <div class="step-number">2</div>
            <span>Checkout</span>
        </div>
        <div class="step">
            <div class="step-number">3</div>
            <span>Selesai</span>
        </div>
    </div>

    <?php if (isset($error_message)): ?>
        <div class="error-message"><?= $error_message ?></div>
    <?php endif; ?>

    <div class="checkout-content">
        <div class="checkout-form">
            <h2>Informasi Pengiriman & Pembayaran</h2>
            
            <form method="post" action="checkout.php">
                <div class="form-group">
                    <label>Alamat Pengiriman</label>
                    <div class="option-group">
                        <label>
                            <input type="radio" name="alamat_type" value="existing" checked onchange="toggleAddressType()">
                            <div class="option-content">
                                <strong>Gunakan Alamat yang Sudah Ada</strong>
                                
                                <?php if (mysqli_num_rows($alamat_list) > 0): ?>
                                    <select name="selected_alamat" class="address-select" required>
                                        <option value="">Pilih Alamat</option>
                                        <?php while ($alamat = mysqli_fetch_assoc($alamat_list)): ?>
                                            <option value="<?= $alamat['id_alamat'] ?>">
                                                <?= htmlspecialchars($alamat['penerima'] ?? 'Tidak ada nama') ?> - 
                                                <?= htmlspecialchars(substr($alamat['alamat'], 0, 50)) ?>...
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                <?php else: ?>
                                    <p style="color: #666; margin-top: 10px;">Belum ada alamat yang tersimpan.</p>
                                <?php endif; ?>
                            </div>
                        </label>
                        
                        <label>
                            <input type="radio" name="alamat_type" value="manual" onchange="toggleAddressType()">
                            <div class="option-content">
                                <strong>Input Alamat Manual</strong>
                                <textarea name="manual_alamat" class="manual-address" placeholder="Masukkan alamat lengkap pengiriman manual" style="display: none;"></textarea>
                            </div>
                        </label>
                    </div>
                    
                    <div class="manage-address" style="margin-top: 10px;">
                        <a href="alamat.php">Kelola Alamat Saya</a>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Metode Pembayaran</label>
                    <select name="metode_pembayaran" class="payment-select" required>
                        <option value="">Pilih Metode Pembayaran</option>
                        <option value="transfer_bank">Transfer Bank</option>
                        <option value="kartu_kredit">Kartu Kredit</option>
                        <option value="cod">Cash on Delivery (COD)</option>
                        <option value="e-wallet">E-Wallet</option>
                    </select>
                </div>
                
                <button type="submit" name="proses_checkout" class="checkout-btn">
                    PROSES CHECKOUT
                </button>
            </form>
        </div>
        
        <div class="order-summary">
            <h3>Ringkasan Pesanan</h3>
            
            <div class="product-list">
                <?php while ($item = mysqli_fetch_assoc($keranjang)): ?>
                    <div class="product-item">
                        <?php if (!empty($item['image_url'])): ?>
                            <img src="img/<?= $item['image_url'] ?>" alt="<?= $item['namaProduk'] ?>" class="product-image">
                        <?php else: ?>
                            <div style="width: 60px; height: 60px; background: #ddd; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i data-feather="image"></i>
                            </div>
                        <?php endif; ?>
                        <div class="product-info">
                            <div><strong><?= htmlspecialchars($item['namaProduk']) ?></strong></div>
                            <div>Rp <?= number_format($item['harga'], 0, ',', '.') ?> x <?= $item['quantity'] ?></div>
                            <div><strong>Rp <?= number_format($item['harga'] * $item['quantity'], 0, ',', '.') ?></strong></div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <div class="summary-row">
                <span>Subtotal:</span>
                <span>Rp <?= number_format($total_harga, 0, ',', '.') ?></span>
            </div>
            <div class="summary-row">
                <span>Ongkos Kirim:</span>
                <span>Gratis</span>
            </div>
            <div class="summary-row total">
                <span>Total:</span>
                <span>Rp <?= number_format($total_harga, 0, ',', '.') ?></span>
            </div>
        </div>
    </div>
</section>

<script>
    feather.replace();
    
    function toggleAddressType() {
        const existingType = document.querySelector('input[name="alamat_type"][value="existing"]');
        const manualType = document.querySelector('input[name="alamat_type"][value="manual"]');
        const selectAddress = document.querySelector('select[name="selected_alamat"]');
        const manualAddress = document.querySelector('textarea[name="manual_alamat"]');
        
        if (existingType.checked) {
            if (selectAddress) selectAddress.required = true;
            if (manualAddress) {
                manualAddress.required = false;
                manualAddress.style.display = 'none';
            }
        } else {
            if (selectAddress) selectAddress.required = false;
            if (manualAddress) {
                manualAddress.required = true;
                manualAddress.style.display = 'block';
            }
        }
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        toggleAddressType();
    });
</script>
</body>
</html>