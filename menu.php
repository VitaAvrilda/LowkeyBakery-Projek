<?php
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}
include "koneksi.php";
$produk = mysqli_query($conn, "SELECT * FROM produk where id_kategori = " . $_GET['kategori'] . " ORDER BY id_produk DESC");
$kategori = mysqli_query($conn, "SELECT * FROM kategori WHERE id_kategori = " . $_GET['kategori'] . "");
$k = mysqli_fetch_object($kategori);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $k->nama_kategori ?> | Lowkey Bakery</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@100;300;400;700&display=swap"
        rel="stylesheet" />

    <script src="https://unpkg.com/feather-icons"></script>

    <link rel="stylesheet" href="css/cookies.css" />
</head>

<body>
    <?php include 'navbar.php'; ?>

    <section class="product-section" id="cookies">
        <h2><span><?= $k->nama_kategori ?></span></h2>
        <div class="product-grid">

            <?php if (mysqli_num_rows($produk) > 0) { ?>
                <?php while ($p = mysqli_fetch_array($produk)) { ?>

                    <div class="product-card">
                        <a href="detail_produk.php?id=<?= $p['id_produk'] ?>">
                            <img src="img/<?= $p['image_url'] ?>" alt="Heart Cookies" />
                            <p class="product-name"><?= $p['namaProduk'] ?></p>
                        </a>
                        <p class="product-price">Rp. <?= number_format($p['harga'], 0, ',', '.') ?></p>
                        <p>Stok: <?= number_format($p['jumlahStok'], 0, ',', '.') ?></p>
                        <div class="stars">★★★★★</div>
                        <button type="submit" onclick="masukkanKeranjang(<?= $p['id_produk'] ?>)">Add to Cart</button>
                    </div>
                <?php } ?>
            <?php } else { ?>
                <p>Produk tidak ada</p>
            <?php } ?>

        </div>
    </section>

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