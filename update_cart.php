<?php
session_start();
include 'koneksi.php';

// Cek login
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'user') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$id_user = $_SESSION['id_users'];
$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';
    $id_produk = $_POST['id_produk'] ?? '';
    
    switch ($action) {
        case 'tambah':
            // Cek stok tersedia
            $stock_check = mysqli_query($conn, 
                "SELECT jumlahStok FROM produk WHERE id_produk = '$id_produk'");
            $current_cart = mysqli_query($conn, 
                "SELECT quantity FROM keranjang WHERE id_users = '$id_user' AND id_produk = '$id_produk'");
            
            if (mysqli_num_rows($stock_check) > 0 && mysqli_num_rows($current_cart) > 0) {
                $stock = mysqli_fetch_assoc($stock_check)['jumlahStok'];
                $current_qty = mysqli_fetch_assoc($current_cart)['quantity'];
                
                if ($current_qty < $stock) {
                    $update = mysqli_query($conn, 
                        "UPDATE keranjang SET quantity = quantity + 1 
                         WHERE id_users = '$id_user' AND id_produk = '$id_produk'");
                    
                    if ($update) {
                        $new_qty = $current_qty + 1;
                        $response = ['success' => true, 'newQuantity' => $new_qty];
                    } else {
                        $response = ['success' => false, 'message' => 'Gagal update quantity'];
                    }
                } else {
                    $response = ['success' => false, 'message' => 'Stok tidak mencukupi'];
                }
            }
            break;
            
        case 'kurangi':
            $current = mysqli_fetch_assoc(mysqli_query($conn, 
                "SELECT quantity FROM keranjang 
                 WHERE id_users = '$id_user' AND id_produk = '$id_produk'"));
            
            if ($current) {
                if ($current['quantity'] > 1) {
                    $update = mysqli_query($conn, 
                        "UPDATE keranjang SET quantity = quantity - 1 
                         WHERE id_users = '$id_user' AND id_produk = '$id_produk'");
                    
                    if ($update) {
                        $new_qty = $current['quantity'] - 1;
                        $response = ['success' => true, 'newQuantity' => $new_qty];
                    } else {
                        $response = ['success' => false, 'message' => 'Gagal update quantity'];
                    }
                } else {
                    $response = ['success' => false, 'message' => 'Quantity minimal 1'];
                }
            }
            break;
            
        case 'hapus':
            $delete = mysqli_query($conn, 
                "DELETE FROM keranjang WHERE id_users = '$id_user' AND id_produk = '$id_produk'");
            $response = ['success' => $delete];
            break;
            
        case 'hapus_terpilih':
            $selected_items = json_decode($_POST['selected_items'] ?? '[]', true);
            if (!empty($selected_items)) {
                $items_str = "'" . implode("','", $selected_items) . "'";
                $delete = mysqli_query($conn, 
                    "DELETE FROM keranjang WHERE id_users = '$id_user' AND id_produk IN ($items_str)");
                $response = ['success' => $delete];
            }
            break;
            
        case 'kosongkan':
            $delete = mysqli_query($conn, "DELETE FROM keranjang WHERE id_users = '$id_user'");
            $response = ['success' => $delete];
            break;
            
        default:
            $response = ['success' => false, 'message' => 'Action tidak valid'];
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>