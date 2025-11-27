<?php
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}
include "koneksi.php";

// Ambil data produk berdasarkan ID
$id_produk = $_GET['id'];
$produk_query = mysqli_query($conn, "SELECT * FROM produk WHERE id_produk = '$id_produk'");
$produk = mysqli_fetch_object($produk_query);

// Ambil data kategori produk
$kategori_query = mysqli_query($conn, "SELECT * FROM kategori WHERE id_kategori = '$produk->id_kategori'");
$kategori = mysqli_fetch_object($kategori_query);

// Ambil produk saran dari kategori yang sama (kecuali produk saat ini)
$saran_produk = mysqli_query($conn, "SELECT * FROM produk WHERE id_kategori = '$produk->id_kategori' AND id_produk != '$id_produk' ORDER BY id_produk DESC LIMIT 4");

$query_terjual = mysqli_query($conn, "SELECT SUM(qty) AS total_terjual FROM order_items WHERE id_produk = '$id_produk'");
$jumlah_terjual = mysqli_fetch_assoc($query_terjual)['total_terjual'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $produk->namaProduk ?> | Lowkey Bakery</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@100;300;400;700&display=swap"
        rel="stylesheet" />

    <script src="https://unpkg.com/feather-icons"></script>

    <link rel="stylesheet" href="css/cookies.css" />
    <style>
        .detail-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
            margin-top: 100px;
        }

        .product-detail {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            margin-bottom: 4rem;
        }

        .product-image {
            width: 100%;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .product-info h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #333;
        }

        .product-price {
            font-size: 2rem;
            color: #e74c3c;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .product-stats {
            display: flex;
            gap: 2rem;
            margin-bottom: 2rem;
            padding: 1rem 0;
            border-top: 1px solid #eee;
            border-bottom: 1px solid #eee;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
        }

        .stat-label {
            font-size: 0.9rem;
            color: #666;
        }

        .product-description {
            margin-bottom: 2rem;
            line-height: 1.6;
            color: #555;
        }

        .add-to-cart-btn {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 1rem 2rem;
            font-size: 1.1rem;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .add-to-cart-btn:hover {
            background-color: #c0392b;
        }

        .saran-section {
            margin-top: 4rem;
        }

        .saran-section h2 {
            text-align: center;
            margin-bottom: 2rem;
            font-size: 2rem;
            color: #333;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .product-card {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            text-align: center;
        }

        .product-card:hover {
            transform: translateY(-5px);
        }

        .product-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .product-name {
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: #333;
        }

        .product-price-saran {
            color: #e74c3c;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .stars {
            color: #f39c12;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .product-detail {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .product-info h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>

<body>
    <?php include 'navbar.php'; ?>

    <div class="detail-container">
        <!-- Detail Produk -->
        <div class="product-detail">
            <div class="product-image-container">
                <img src="img/<?= $produk->image_url ?>" alt="<?= $produk->namaProduk ?>" class="product-image" />
            </div>
            
            <div class="product-info">
                <h1><?= $produk->namaProduk ?></h1>
                
                <div class="product-price">
                    Rp. <?= number_format($produk->harga, 0, ',', '.') ?>
                </div>
                
                <div class="product-stats">
                    <div class="stat-item">
                        <div class="stat-value"><?= number_format($jumlah_terjual, 0, ',', '.') ?></div>
                        <div class="stat-label">Terjual</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?= number_format($produk->jumlahStok, 0, ',', '.') ?></div>
                        <div class="stat-label">Stok Tersedia</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">
                            <?php
                            // Contoh rating, sesuaikan dengan database Anda
                            $rating = 5;
                            echo $rating;
                            ?>
                        </div>
                        <div class="stat-label">Rating</div>
                    </div>
                </div>
                
                <div class="product-description">
                    <p><?= nl2br($produk->deskripsi ?? 'Deskripsi produk akan segera tersedia.') ?></p>
                </div>
                
                <button class="add-to-cart-btn" onclick="masukkanKeranjang(<?= $produk->id_produk ?>)">
                    <i data-feather="shopping-cart"></i> Masukkan Keranjang
                </button>
            </div>
        </div>

        <!-- Produk Saran -->
        <?php if (mysqli_num_rows($saran_produk) > 0) { ?>
            <div class="saran-section">
                <h2>Produk Lainnya dari <?= $kategori->nama_kategori ?></h2>
                <div class="product-grid">
                    <?php while ($saran = mysqli_fetch_object($saran_produk)) { ?>
                        <div class="product-card">
                            <a href="detail_produk.php?id=<?= $saran->id_produk ?>">
                                <img src="img/<?= $saran->image_url ?>" alt="<?= $saran->namaProduk ?>" />
                                <p class="product-name"><?= $saran->namaProduk ?></p>
                            </a>
                            <p class="product-price-saran">Rp. <?= number_format($saran->harga, 0, ',', '.') ?></p>
                            <p>Stok: <?= number_format($saran->jumlahStok, 0, ',', '.') ?></p>
                            <div class="stars">★★★★★</div>
                            <button type="button" onclick="masukkanKeranjang(<?= $saran->id_produk ?>)">Add to Cart</button>
                        </div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
    </div>

    <script>
        feather.replace();
    </script>

    <script src="js/script.js"></script>
    <script>
        function masukkanKeranjang(id) {
            let xhr = new XMLHttpRequest();
            xhr.open("POST", "masukkan_keranjang.php", true);
            xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    alert(xhr.responseText);
                }
            };
            xhr.send("id_produk=" + id + "&jumlah=1");
        }
    </script>
</body>

</html>