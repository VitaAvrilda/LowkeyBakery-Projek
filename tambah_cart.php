<?php
session_start();

if (isset($_POST['nama_produk'])) {
    $produk = [
        'nama'  => $_POST['nama_produk'],  // nama produk beneran
        'harga' => (int) $_POST['harga'],
        'qty'   => (int) $_POST['qty']
    ];

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $_SESSION['cart'][] = $produk; // simpan array asosiatif
}

header("Location: cart.php");
exit();
?>
