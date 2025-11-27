<?php
session_start();
include 'koneksi.php';

// Cek login
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

$id_user = $_SESSION['id_users'];
$error = '';

// Ambil data
$alamat_list = mysqli_query($conn, "SELECT * FROM alamat WHERE id_users = '$id_user' ORDER BY id_alamat DESC");
$keranjang_query = "SELECT k.*, p.namaProduk, p.harga, p.image_url, p.deskripsi, p.jumlahStok 
                   FROM keranjang k 
                   JOIN produk p ON k.id_produk = p.id_produk 
                   WHERE k.id_users = '$id_user' 
                   ORDER BY k.created_at DESC";
$keranjang = mysqli_query($conn, $keranjang_query);

// Ambil data rekening bank
$rekening_query = "SELECT * FROM rekening ORDER BY nama_bank ASC";
$rekening = mysqli_query($conn, $rekening_query);

// Ongkos kirim
$ongkos_kirim_express = 10000; // 10k untuk express

// Proses actions (kecuali quantity yang sekarang via AJAX)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Cart actions lainnya (kecuali quantity)
    processCartAction($conn, $id_user);
    header("Location: cart.php");
    exit();
}

// Helper functions
function getAlamatText($conn, $id_alamat, $id_user) {
    $result = mysqli_query($conn, "SELECT * FROM alamat WHERE id_alamat = '$id_alamat' AND id_users = '$id_user'");
    if (mysqli_num_rows($result) > 0) {
        $alamat = mysqli_fetch_assoc($result);
        return $alamat['alamat'] . (!empty($alamat['catatan']) ? " (Catatan: {$alamat['catatan']})" : "");
    }
    return false;
}

function calculateSelectedTotal($conn, $id_user, $selected_items) {
    $items_str = "'" . implode("','", $selected_items) . "'";
    $query = "SELECT SUM(k.quantity * p.harga) as total 
              FROM keranjang k 
              JOIN produk p ON k.id_produk = p.id_produk 
              WHERE k.id_users = '$id_user' AND k.id_produk IN ($items_str)";
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result)['total'] ?? 0;
}

function processCartAction($conn, $id_user) {
    $action = $_POST['action'] ?? '';
    $id_produk = $_POST['id_produk'] ?? '';
    
    switch ($action) {
        case 'hapus':
            mysqli_query($conn, "DELETE FROM keranjang WHERE id_users = '$id_user' AND id_produk = '$id_produk'");
            break;
        case 'hapus_terpilih':
            $selected = $_POST['selected_items'] ?? [];
            foreach ($selected as $item) {
                mysqli_query($conn, "DELETE FROM keranjang WHERE id_users = '$id_user' AND id_produk = '$item'");
            }
            break;
        case 'kosongkan':
            mysqli_query($conn, "DELETE FROM keranjang WHERE id_users = '$id_user'");
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Cart | Lowkey Bakery</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet"/>
    <script src="https://unpkg.com/feather-icons"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="css/cart.css">
    <style>
        .rekening-container {
            margin: 20px 0;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #f9f9f9;
        }
        
        .rekening-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }
        
        .rekening-item {
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }
        
        .rekening-item:hover {
            border-color: #e64227;
            background: #fff5f5;
        }
        
        .rekening-item.selected {
            border-color: #e64227;
            background: #fff5f5;
        }
        
        .rekening-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .bank-logo-small {
            width: 30px;
            height: 30px;
            object-fit: contain;
        }
        
        .bank-name {
            font-weight: bold;
            color: #333;
        }
        
        .rekening-detail {
            font-size: 14px;
            color: #666;
        }
        
        .rekening-number {
            font-weight: bold;
            color: #e64227;
        }
        
        .bukti-upload {
            margin-top: 20px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #f9f9f9;
        }
        
        .upload-preview {
            max-width: 200px;
            max-height: 200px;
            margin-top: 10px;
            display: none;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        
        .payment-method {
            margin: 20px 0;
        }
        
        .payment-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #333;
        }
        
        /* Styling untuk pilihan pengiriman */
        .shipping-options {
            margin: 20px 0;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #f9f9f9;
        }
        
        .shipping-option {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }
        
        .shipping-option:hover {
            border-color: #e64227;
            background: #fff5f5;
        }
        
        .shipping-option.selected {
            border-color: #e64227;
            background: #fff5f5;
        }
        
        .shipping-radio {
            margin: 0;
        }
        
        .shipping-info {
            flex: 1;
        }
        
        .shipping-name {
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .shipping-desc {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .shipping-price {
            font-weight: bold;
            color: #e64227;
        }
        
        .shipping-estimate {
            font-size: 12px;
            color: #888;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <section class="checkout-container">
        <h1>Checkout</h1>
        
        <!-- Progress Indicator -->
        <div class="progress-indicator">
            <div class="progress-line"><div class="progress-line-fill" id="progressFill"></div></div>
            <div class="progress-step active" id="step1"><div class="step-number">1</div><div class="step-label">Keranjang Belanja</div></div>
            <div class="progress-step" id="step2"><div class="step-number">2</div><div class="step-label">Alamat Pengiriman</div></div>
            <div class="progress-step" id="step3"><div class="step-number">3</div><div class="step-label">Pembayaran</div></div>
        </div>

        <?php if (mysqli_num_rows($keranjang) > 0): ?>
        <!-- Form untuk cart actions -->
        <form method="post" id="cartForm" action="cart.php">
            <input type="hidden" name="action" id="actionField" value="">
            <input type="hidden" name="id_produk" id="idProdukField" value="">
        </form>

        <!-- Form untuk checkout -->
        <form method="post" id="checkoutForm" action="checkout.php" enctype="multipart/form-data">
            <!-- Tab Navigation -->
            <div class="tab-navigation">
                <button type="button" class="tab-button active" data-tab="cart">Keranjang Belanja</button>
                <button type="button" class="tab-button" data-tab="address">Alamat Pengiriman</button>
                <button type="button" class="tab-button" data-tab="payment">Pembayaran</button>
            </div>

            <!-- Tab 1: Keranjang Belanja -->
            <div class="tab-content active" id="cart-tab">
                <div class="select-all-container">
                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                    <label for="selectAll"><strong>Pilih Semua</strong></label>
                </div>

                <table class="cart-table">
                    <thead>
                        <tr>
                            <th width="50px">Pilih</th><th>Produk</th><th>Stok</th><th>Harga</th><th>Qty</th><th>Subtotal</th><th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    // Reset pointer untuk loop kedua
                    mysqli_data_seek($keranjang, 0);
                    while ($item = mysqli_fetch_assoc($keranjang)): 
                        $line_total = $item['harga'] * $item['quantity'];
                    ?>
                        <tr id="row-<?= $item['id_produk'] ?>">
                            <td><input type="checkbox" name="selected_items[]" value="<?= $item['id_produk'] ?>" class="product-select" onchange="updateSelectedTotal()"></td>
                            <td>
                                <div class="product-info">
                                    <?php if (!empty($item['image_url'])): ?>
                                        <img src="img/<?= $item['image_url'] ?>" alt="<?= $item['namaProduk'] ?>" class="product-image">
                                    <?php else: ?>
                                        <div class="placeholder-image"><i data-feather="image"></i></div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="product-name"><?= htmlspecialchars($item['namaProduk']) ?></div>
                                        <small><?= substr(htmlspecialchars($item['deskripsi']), 0, 50) ?>...</small>
                                    </div>
                                </div>
                            </td>
                            <td id="stock-<?= $item['id_produk'] ?>"><?= number_format($item['jumlahStok'], 0, ',', '.') ?></td>
                            <td>Rp <span id="price-<?= $item['id_produk'] ?>"><?= number_format($item['harga'], 0, ',', '.') ?></span></td>
                            <td>
                                <div class="product-controls">
                                    <button type="button" class="qty-btn minus-btn" data-id="<?= $item['id_produk'] ?>" <?= $item['quantity'] <= 1 ? 'disabled' : '' ?>> - </button>
                                    <span class="qty-display" id="qty-<?= $item['id_produk'] ?>"><?= $item['quantity'] ?></span>
                                    <button type="button" class="qty-btn plus-btn" data-id="<?= $item['id_produk'] ?>" <?= $item['quantity'] >= $item['jumlahStok'] ? 'disabled' : '' ?>> + </button>
                                </div>
                            </td>
                            <td><strong>Rp <span id="subtotal-<?= $item['id_produk'] ?>"><?= number_format($line_total, 0, ',', '.') ?></span></strong></td>
                            <td>
                                <button type="button" class="delete-btn single-delete-btn" data-id="<?= $item['id_produk'] ?>">Hapus</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>

                <!-- <div class="selected-items-actions" id="selectedActions">
                    <strong>Untuk item terpilih:</strong>
                    <button type="button" class="action-btn" id="deleteSelectedBtn">Hapus Terpilih</button>
                </div> -->

                <div class="cart-actions">
                    <!-- <button type="button" class="action-btn" id="clearCartBtn">Hapus Keranjang</button> -->
                    <a href="user_home.php" class="action-btn">Back to Menu</a>
                    <button type="button" class="nav-btn primary" onclick="nextTab()">Lanjut ke Alamat Pengiriman</button>
                </div>
                
                <div class="navigation-buttons">
                    <div></div>
                </div>
            </div>

            <!-- Tab 2: Alamat Pengiriman -->
            <div class="tab-content" id="address-tab">
                <h2>Alamat Pengiriman</h2>
                
                <?php if (isset($_SESSION['checkout_error'])): ?>
                    <div class="error-message"><?= $_SESSION['checkout_error'] ?></div>
                    <?php unset($_SESSION['checkout_error']); ?>
                <?php endif; ?>
                
                <div class="address-options">
                    <h3>Pilih Alamat Pengiriman</h3>
                    
                    <div class="option-group">
                        <label>
                            <input type="radio" name="alamat_type" value="existing" checked onchange="toggleAddressType()">
                            <div class="option-content">
                                <strong>Gunakan Alamat yang Sudah Ada</strong>
                                <?php if (mysqli_num_rows($alamat_list) > 0): ?>
                                    <select name="selected_alamat" class="address-select" required>
                                        <option value="">Pilih Alamat</option>
                                        <?php $is_first = true; while ($alamat = mysqli_fetch_assoc($alamat_list)): ?>
                                            <option value="<?= $alamat['id_alamat'] ?>" <?= $is_first ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($alamat['penerima']) ?> - <?= htmlspecialchars(substr($alamat['alamat'], 0, 50)) ?>...
                                            </option>
                                        <?php $is_first = false;endwhile; ?>
                                    </select>
                                    <?php mysqli_data_seek($alamat_list, 0); ?>
                                <?php else: ?>
                                    <p style="color: #666; margin-top: 10px;">Belum ada alamat yang tersimpan.</p>
                                <?php endif; ?>
                            </div>
                        </label>
                        
                        <label>
                            <input type="radio" name="alamat_type" value="manual" onchange="toggleAddressType()">
                            <div class="option-content">
                                <strong>Input Alamat Manual</strong>
                                <textarea name="manual_alamat" class="manual-address" placeholder="Masukkan alamat lengkap pengiriman manual"></textarea>
                            </div>
                        </label>
                    </div>
                    
                    <div class="manage-address">
                        <a href="alamat.php">Kelola Alamat Saya</a>
                    </div>
                </div>

                <!-- Pilihan Jenis Pengiriman -->
                <div class="shipping-options">
                    <h3>Pilih Jenis Pengiriman</h3>
                    
                    <div class="shipping-option" onclick="selectShipping(this, 'regular')">
                        <input type="radio" name="jenis_pengiriman" value="regular" class="shipping-radio" checked>
                        <div class="shipping-info">
                            <div class="shipping-name">Regular Delivery</div>
                            <div class="shipping-desc">Pengiriman standar tanpa biaya tambahan</div>
                        </div>
                        <div class="shipping-price">GRATIS</div>
                    </div>
                    
                    <div class="shipping-option" onclick="selectShipping(this, 'express')">
                        <input type="radio" name="jenis_pengiriman" value="express" class="shipping-radio">
                        <div class="shipping-info">
                            <div class="shipping-name">Express Delivery</div>
                            <div class="shipping-desc">Pengiriman cepat dengan prioritas</div>
                        </div>
                        <div class="shipping-price">Rp 10.000</div>
                    </div>
                </div>
                
                <div class="summary-box">
                    <h4>Ringkasan Belanja</h4>
                    <div class="summary-row">
                        <span>Total Item Terpilih:</span>
                        <span id="selectedTotal">Rp 0</span>
                    </div>
                    <div class="summary-row">
                        <span>Ongkos Kirim:</span>
                        <span id="shippingCost">GRATIS</span>
                    </div>
                    <div class="summary-row total">
                        <span>Grand Total:</span>
                        <span id="grandTotal">Rp 0</span>
                    </div>
                </div>
                
                <div class="navigation-buttons">
                    <button type="button" class="nav-btn" onclick="prevTab()">Kembali ke Keranjang</button>
                    <button type="button" class="nav-btn primary" onclick="nextTab()">Lanjut ke Pembayaran</button>
                </div>
            </div>

            <!-- Tab 3: Pembayaran -->
            <div class="tab-content" id="payment-tab">
                <h2>Metode Pembayaran</h2>
                
                <div class="payment-method">
                    <div class="payment-title">Pilih Rekening Bank</div>
                    
                    <div class="rekening-container">
                        <?php if (mysqli_num_rows($rekening) > 0): ?>
                            <div class="rekening-list" id="rekeningList">
                                <?php while ($bank = mysqli_fetch_assoc($rekening)): ?>
                                    <div class="rekening-item" onclick="selectRekening(this, <?= $bank['id'] ?>)">
                                        <div class="rekening-header">
                                            <span class="bank-name"><?= htmlspecialchars($bank['nama_bank']) ?></span>
                                        </div>
                                        <div class="rekening-detail">
                                            <div class="rekening-number"><?= htmlspecialchars($bank['nomor_rekening']) ?></div>
                                            <div>a.n. <?= htmlspecialchars($bank['nama_pemilik']) ?></div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                            <input type="hidden" name="id_rekening" id="selectedRekening" required>
                        <?php else: ?>
                            <p style="color: #666; text-align: center;">Tidak ada rekening bank yang tersedia.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="bukti-upload">
                    <div class="payment-title">Upload Bukti Transfer</div>
                    <p style="color: #666; margin-bottom: 15px;">Silakan transfer sesuai total pembayaran ke rekening yang dipilih dan upload bukti transfer Anda.</p>
                    
                    <div class="form-group">
                        <label for="buktiTransfer">Bukti Transfer (Gambar)</label>
                        <input type="file" id="buktiTransfer" name="bukti_transfer" class="form-control" accept="image/*" required>
                        <img id="previewBukti" class="upload-preview" alt="Preview Bukti Transfer">
                    </div>
                    
                    <div class="form-group">
                        <label for="catatanPembayaran">Catatan Pembayaran (Opsional)</label>
                        <textarea id="catatanPembayaran" name="catatan_pembayaran" class="form-control" placeholder="Tambahkan catatan jika diperlukan..." rows="3"></textarea>
                    </div>
                </div>
                
                <div class="summary-box">
                    <h4>Ringkasan Pembayaran</h4>
                    <div class="summary-row">
                        <span>Total Belanja:</span>
                        <span id="paymentSubtotal">Rp 0</span>
                    </div>
                    <div class="summary-row">
                        <span>Ongkos Kirim:</span>
                        <span id="paymentShipping">GRATIS</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total Pembayaran:</span>
                        <span id="paymentTotal">Rp 0</span>
                    </div>
                    <div class="summary-row">
                        <span>Rekening Tujuan:</span>
                        <span id="selectedBankInfo">- Pilih rekening -</span>
                    </div>
                    <div class="summary-row">
                        <span>Jenis Pengiriman:</span>
                        <span id="selectedShippingInfo">Regular Delivery</span>
                    </div>
                </div>
                
                <div class="navigation-buttons">
                    <button type="button" class="nav-btn" onclick="prevTab()">Kembali ke Alamat</button>
                    <button type="submit" name="checkout" value="1" class="nav-btn primary" id="checkoutBtn">
                        CHECKOUT & UPLOAD BUKTI
                    </button>
                </div>
            </div>
        </form>
        <?php else: ?>
            <div class="empty-cart">
                <p>Keranjang masih kosong.</p>
                <a href="user_home.php" class="action-btn">Back to Menu</a>
            </div>
        <?php endif; ?>
    </section>

    <script>
        feather.replace();
        
        // Variabel ongkos kirim
        const ongkosKirimExpress = 10000;
        
        // Event Listeners untuk semua interaksi
        document.addEventListener('DOMContentLoaded', function() {
            // Tombol quantity
            document.querySelectorAll('.minus-btn, .plus-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const productId = this.getAttribute('data-id');
                    const action = this.classList.contains('minus-btn') ? 'kurangi' : 'tambah';
                    updateQuantity(productId, action);
                });
            });
            
            // Tombol hapus single
            document.querySelectorAll('.single-delete-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const productId = this.getAttribute('data-id');
                    confirmDeleteSingle(productId);
                });
            });
            
            // Tombol hapus terpilih
            document.getElementById('deleteSelectedBtn').addEventListener('click', confirmDeleteSelected);
            
            // Tombol kosongkan keranjang
            document.getElementById('clearCartBtn').addEventListener('click', confirmClearCart);
            
            // Preview bukti transfer
            document.getElementById('buktiTransfer').addEventListener('change', function(e) {
                const preview = document.getElementById('previewBukti');
                if (this.files && this.files[0]) {
                    const file = this.files[0];
                    // Cek jika file adalah PDF
                    if (file.type === 'application/pdf') {
                        preview.style.display = 'none';
                        // Tampilkan nama file PDF
                        const fileName = document.createElement('div');
                        fileName.textContent = 'File PDF: ' + file.name;
                        fileName.style.marginTop = '10px';
                        fileName.style.color = '#666';
                        // Hapus preview sebelumnya jika ada
                        const existingPreview = preview.nextElementSibling;
                        if (existingPreview && existingPreview.classList.contains('pdf-preview')) {
                            existingPreview.remove();
                        }
                        fileName.classList.add('pdf-preview');
                        preview.parentNode.appendChild(fileName);
                    } else {
                        // Untuk file gambar, tampilkan preview
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            preview.src = e.target.result;
                            preview.style.display = 'block';
                            // Hapus preview PDF jika ada
                            const pdfPreview = preview.nextElementSibling;
                            if (pdfPreview && pdfPreview.classList.contains('pdf-preview')) {
                                pdfPreview.remove();
                            }
                        }
                        reader.readAsDataURL(file);
                    }
                }
            });
            
            // Event listener untuk pilihan pengiriman
            document.querySelectorAll('input[name="jenis_pengiriman"]').forEach(radio => {
                radio.addEventListener('change', updateShipping);
            });
            
            // Initialize lainnya
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.addEventListener('click', () => switchTab(btn.dataset.tab));
            });
            updateProgressIndicator('cart');
            toggleAddressType();
            updateSelectedTotal();
            updateShipping(); // Initialize shipping cost
        });
        
        // Fungsi untuk memilih jenis pengiriman
        function selectShipping(element, type) {
            // Hapus seleksi sebelumnya
            document.querySelectorAll('.shipping-option').forEach(item => {
                item.classList.remove('selected');
            });
            
            // Tambah seleksi baru
            element.classList.add('selected');
            
            // Update radio button
            const radio = element.querySelector('input[type="radio"]');
            radio.checked = true;
            
            // Update tampilan ongkos kirim
            updateShipping();
        }
        
        // Fungsi update ongkos kirim
        function updateShipping() {
            const selectedShipping = document.querySelector('input[name="jenis_pengiriman"]:checked').value;
            const shippingCost = selectedShipping === 'express' ? ongkosKirimExpress : 0;
            
            // Update tampilan ongkos kirim
            document.getElementById('shippingCost').textContent = shippingCost > 0 ? 'Rp ' + shippingCost.toLocaleString('id-ID') : 'GRATIS';
            document.getElementById('paymentShipping').textContent = shippingCost > 0 ? 'Rp ' + shippingCost.toLocaleString('id-ID') : 'GRATIS';
            
            // Update info jenis pengiriman
            const shippingInfo = selectedShipping === 'express' ? 'Express Delivery' : 'Regular Delivery';
            document.getElementById('selectedShippingInfo').textContent = shippingInfo;
            
            // Update total
            updateSelectedTotal();
        }
        
        // Fungsi untuk memilih rekening
        function selectRekening(element, idRekening) {
            // Hapus seleksi sebelumnya
            document.querySelectorAll('.rekening-item').forEach(item => {
                item.classList.remove('selected');
            });
            
            // Tambah seleksi baru
            element.classList.add('selected');
            document.getElementById('selectedRekening').value = idRekening;
            
            // Update info bank yang dipilih
            const bankName = element.querySelector('.bank-name').textContent;
            const rekeningNumber = element.querySelector('.rekening-number').textContent;
            document.getElementById('selectedBankInfo').textContent = bankName + ' - ' + rekeningNumber;
        }
        
        // Fungsi update quantity dengan AJAX
        function updateQuantity(productId, action) {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('id_produk', productId);
            formData.append('ajax', 'true');
            
            fetch('update_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update tampilan quantity
                    const qtyElement = document.getElementById(`qty-${productId}`);
                    const subtotalElement = document.getElementById(`subtotal-${productId}`);
                    const priceElement = document.getElementById(`price-${productId}`);
                    const stockElement = document.getElementById(`stock-${productId}`);
                    
                    qtyElement.textContent = data.newQuantity;
                    
                    // Update subtotal
                    const price = parseInt(priceElement.textContent.replace(/[^\d]/g, ''));
                    const newSubtotal = price * data.newQuantity;
                    subtotalElement.textContent = newSubtotal.toLocaleString('id-ID');
                    
                    // Update tombol
                    const minusBtn = document.querySelector(`.minus-btn[data-id="${productId}"]`);
                    const plusBtn = document.querySelector(`.plus-btn[data-id="${productId}"]`);
                    
                    minusBtn.disabled = data.newQuantity <= 1;
                    plusBtn.disabled = data.newQuantity >= parseInt(stockElement.textContent.replace(/[^\d]/g, ''));
                    
                    // Update total terpilih
                    updateSelectedTotal();
                    
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: data.message || 'Terjadi kesalahan'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan sistem'
                });
            });
        }
        
        // Fungsi confirm delete single product
        function confirmDeleteSingle(productId) {
            Swal.fire({
                title: 'Hapus Produk?',
                text: "Produk akan dihapus dari keranjang",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    deleteProduct(productId);
                }
            });
        }
        
        // Fungsi delete single product dengan AJAX
        function deleteProduct(productId) {
            const formData = new FormData();
            formData.append('action', 'hapus');
            formData.append('id_produk', productId);
            formData.append('ajax', 'true');
            
            fetch('update_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Hapus row dari tabel
                    document.getElementById(`row-${productId}`).remove();
                    
                    // Update total terpilih
                    updateSelectedTotal();
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Terhapus!',
                        text: 'Produk berhasil dihapus dari keranjang',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    
                    // Cek jika keranjang kosong
                    if (document.querySelectorAll('.cart-table tbody tr').length === 0) {
                        location.reload(); // Reload untuk tampilkan empty cart
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: data.message || 'Gagal menghapus produk'
                    });
                }
            });
        }
        
        // Fungsi confirm delete selected
        function confirmDeleteSelected() {
            const selected = document.querySelectorAll('.product-select:checked');
            if (selected.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Silakan pilih produk yang akan dihapus.'
                });
                return;
            }
            
            Swal.fire({
                title: 'Hapus Produk Terpilih?',
                text: `${selected.length} produk akan dihapus dari keranjang`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: `Ya, Hapus ${selected.length} Produk!`,
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    deleteSelectedProducts();
                }
            });
        }
        
        // Fungsi delete selected products dengan AJAX
        function deleteSelectedProducts() {
            const selected = document.querySelectorAll('.product-select:checked');
            const productIds = Array.from(selected).map(cb => cb.value);
            
            const formData = new FormData();
            formData.append('action', 'hapus_terpilih');
            formData.append('selected_items', JSON.stringify(productIds));
            formData.append('ajax', 'true');
            
            fetch('update_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Hapus rows dari tabel
                    productIds.forEach(id => {
                        const row = document.getElementById(`row-${id}`);
                        if (row) row.remove();
                    });
                    
                    // Update total terpilih
                    updateSelectedTotal();
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Terhapus!',
                        text: `${productIds.length} produk berhasil dihapus dari keranjang`,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    
                    // Cek jika keranjang kosong
                    if (document.querySelectorAll('.cart-table tbody tr').length === 0) {
                        location.reload(); // Reload untuk tampilkan empty cart
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: data.message || 'Gagal menghapus produk'
                    });
                }
            });
        }
        
        // Fungsi confirm clear cart
        function confirmClearCart() {
            Swal.fire({
                title: 'Kosongkan Keranjang?',
                text: "Semua produk akan dihapus dari keranjang",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Kosongkan!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    clearCart();
                }
            });
        }
        
        // Fungsi clear cart dengan AJAX
        function clearCart() {
            const formData = new FormData();
            formData.append('action', 'kosongkan');
            formData.append('ajax', 'true');
            
            fetch('update_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Keranjang berhasil dikosongkan',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload(); // Reload untuk tampilkan empty cart
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: data.message || 'Gagal mengosongkan keranjang'
                    });
                }
            });
        }
        
        // Fungsi-fungsi lainnya
        function switchTab(tabName) {
            if (tabName === 'address' && !validateSelection()) return;
            if (tabName === 'payment' && !validateAddress()) return;
            
            document.querySelectorAll('.tab-content, .tab-button').forEach(el => {
                el.classList.remove('active');
            });
            document.getElementById(`${tabName}-tab`).classList.add('active');
            document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
            updateProgressIndicator(tabName);
        }
        
        function nextTab() {
            const currentTab = document.querySelector('.tab-content.active').id.replace('-tab', '');
            const tabs = ['cart', 'address', 'payment'];
            const currentIndex = tabs.indexOf(currentTab);
            if (currentIndex < tabs.length - 1) {
                switchTab(tabs[currentIndex + 1]);
            }
        }
        
        function prevTab() {
            const currentTab = document.querySelector('.tab-content.active').id.replace('-tab', '');
            const tabs = ['cart', 'address', 'payment'];
            const currentIndex = tabs.indexOf(currentTab);
            if (currentIndex > 0) {
                switchTab(tabs[currentIndex - 1]);
            }
        }
        
        function updateProgressIndicator(currentTab) {
            const progressFill = document.getElementById('progressFill');
            const steps = {
                'cart': 0,
                'address': 50,
                'payment': 100
            };
            progressFill.style.width = steps[currentTab] + '%';
            
            document.querySelectorAll('.progress-step').forEach(step => {
                step.classList.remove('active');
            });
            document.getElementById(`step${tabs.indexOf(currentTab) + 1}`).classList.add('active');
        }
        
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            document.querySelectorAll('.product-select').forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
            updateSelectedTotal();
        }
        
        function updateSelectedTotal() {
            const selected = document.querySelectorAll('.product-select:checked');
            let total = 0;
            
            selected.forEach(checkbox => {
                const productId = checkbox.value;
                const subtotalElement = document.getElementById(`subtotal-${productId}`);
                if (subtotalElement) {
                    const subtotal = parseInt(subtotalElement.textContent.replace(/[^\d]/g, ''));
                    total += subtotal;
                }
            });
            
            // Update tampilan total
            document.getElementById('selectedTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
            document.getElementById('paymentSubtotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
            
            // Hitung grand total dengan ongkos kirim
            const selectedShipping = document.querySelector('input[name="jenis_pengiriman"]:checked').value;
            const shippingCost = selectedShipping === 'express' ? ongkosKirimExpress : 0;
            const grandTotal = total + shippingCost;
            
            document.getElementById('grandTotal').textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');
            document.getElementById('paymentTotal').textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');
            
            // Toggle tombol aksi untuk item terpilih
            // document.getElementById('selectedActions').style.display = selected.length > 0 ? 'block' : 'none';
        }
        
        function toggleAddressType() {
            const existingRadio = document.querySelector('input[name="alamat_type"][value="existing"]');
            const existingSelect = document.querySelector('.address-select');
            const manualTextarea = document.querySelector('.manual-address');
            
            if (existingRadio.checked) {
                if (existingSelect) existingSelect.required = true;
                if (manualTextarea) manualTextarea.required = false;
            } else {
                if (existingSelect) existingSelect.required = false;
                if (manualTextarea) manualTextarea.required = true;
            }
        }
        
        function validateSelection() {
            const selected = document.querySelectorAll('.product-select:checked');
            if (selected.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Silakan pilih minimal 1 produk untuk checkout.'
                });
                return false;
            }
            return true;
        }
        
        function validateAddress() {
            const alamatType = document.querySelector('input[name="alamat_type"]:checked').value;
            
            if (alamatType === 'existing') {
                const selectedAlamat = document.querySelector('select[name="selected_alamat"]');
                if (!selectedAlamat || !selectedAlamat.value) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: 'Silakan pilih alamat pengiriman.'
                    });
                    return false;
                }
            } else {
                const manualAlamat = document.querySelector('textarea[name="manual_alamat"]');
                if (!manualAlamat || !manualAlamat.value.trim()) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: 'Silakan isi alamat pengiriman manual.'
                    });
                    return false;
                }
            }
            return true;
        }
        
        // Validasi form sebelum submit
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            // Validasi pilihan produk
            if (!validateSelection()) {
                e.preventDefault();
                switchTab('cart');
                return;
            }
            
            // Validasi alamat
            if (!validateAddress()) {
                e.preventDefault();
                switchTab('address');
                return;
            }
            
            // Validasi rekening
            const selectedRekening = document.getElementById('selectedRekening').value;
            if (!selectedRekening) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Silakan pilih rekening bank untuk pembayaran.'
                });
                switchTab('payment');
                return;
            }
            
            // Validasi bukti transfer
            const buktiTransfer = document.getElementById('buktiTransfer');
            if (!buktiTransfer.files || buktiTransfer.files.length === 0) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Silakan upload bukti transfer.'
                });
                return;
            }
            
            // Tampilkan loading
            document.getElementById('checkoutBtn').disabled = true;
            document.getElementById('checkoutBtn').innerHTML = 'PROSES CHECKOUT...';
        });
    </script>
</body>
</html>