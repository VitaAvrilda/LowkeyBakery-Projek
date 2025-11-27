<?php
session_start();

if (isset($_POST['nama_produk']) && isset($_POST['jumlah'])) {
    $produk = $_POST['nama_produk'];
    $jumlah = (int) $_POST['jumlah'];

    if ($jumlah > 0) {
        if (isset($_SESSION['keranjang'][$produk])) {
            $_SESSION['keranjang'][$produk] = (int)$_SESSION['keranjang'][$produk] + $jumlah;
        } else {
            $_SESSION['keranjang'][$produk] = $jumlah;
        }
    }
}

header("Location: keranjang.php");
exit;
