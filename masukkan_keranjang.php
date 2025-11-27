<?php
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

include "koneksi.php";

$id_produk = $_POST['id_produk'] ?? '';
$quantity = $_POST['quantity'] ?? 1;
$id_user = $_SESSION['id_users'] ?? '';

if (empty($id_produk) || empty($id_user)) {
    echo "<script>alert('Data tidak lengkap!'); window.history.back();</script>";
    exit();
}

// Cek apakah produk sudah ada di keranjang user
$query_check = "SELECT * FROM keranjang WHERE id_users = '$id_user' AND id_produk = '$id_produk'";
$result_check = mysqli_query($conn, $query_check);

$pesan = "";

if (mysqli_num_rows($result_check) > 0) {
    // Jika produk sudah ada, update quantity
    $row = mysqli_fetch_assoc($result_check);
    $new_quantity = $row['quantity'] + $quantity;
    
    $query_update = "UPDATE keranjang SET quantity = '$new_quantity', created_at = NOW() 
                     WHERE id_keranjang = '{$row['id_keranjang']}'";
    
    if (mysqli_query($conn, $query_update)) {
        $pesan = "Produk berhasil ditambahkan ke keranjang!";
    } else {
        $pesan = "Gagal update keranjang: " . mysqli_error($conn);
    }
} else {
    // Jika produk belum ada, insert baru
    $query_insert = "INSERT INTO keranjang (id_users, id_produk, quantity, created_at) 
                     VALUES ('$id_user', '$id_produk', '$quantity', NOW())";
    
    if (mysqli_query($conn, $query_insert)) {
        $pesan = "Produk berhasil ditambahkan ke keranjang!";
    } else {
        $pesan = "Gagal menambahkan ke keranjang: " . mysqli_error($conn);
    }
}

// Tampilkan pesan dan redirect kembali
echo $pesan;
?>