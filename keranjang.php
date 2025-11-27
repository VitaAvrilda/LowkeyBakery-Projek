<?php
session_start();
include 'koneksi.php'; 

if (!isset($_POST['produk_baru']) && isset($_POST['nama_produk']) && isset($_POST['harga']) && isset($_POST['qty'])) {
    $_POST['produk_baru'] = $_POST['nama_produk'];
    $_POST['harga_baru']  = $_POST['harga'];
    $_POST['qty_baru']    = $_POST['qty'];
}

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $fixed = [];
    foreach ($_SESSION['cart'] as $key => $val) {
        if (is_int($key)) {
            if (is_array($val)) {
                if (!empty($val['nama'])) {
                    $name = trim($val['nama']);
                } elseif (!empty($val['nama_produk'])) {
                    $name = trim($val['nama_produk']);
                } else {
                    $name = 'Item-' . ($key + 1);
                }

                $harga = isset($val['harga']) ? (int)$val['harga'] : (isset($val['harga_baru']) ? (int)$val['harga_baru'] : 0);
                $qty   = isset($val['qty']) ? (int)$val['qty'] : (isset($val['qty_baru']) ? (int)$val['qty_baru'] : 1);
            } else {
                continue;
            }
        } else {
            $name = trim($key);
            if (is_array($val)) {
                $harga = isset($val['harga']) ? (int)$val['harga'] : (isset($val['harga_baru']) ? (int)$val['harga_baru'] : 0);
                $qty   = isset($val['qty']) ? (int)$val['qty'] : (isset($val['qty_baru']) ? (int)$val['qty_baru'] : 1);
            } else {
                continue;
            }
        }

        if ($name === '') continue;

        if (isset($fixed[$name])) {
            $fixed[$name]['qty'] += $qty;
            if ($fixed[$name]['harga'] == 0 && $harga > 0) $fixed[$name]['harga'] = $harga;
        } else {
            $fixed[$name] = [
                'harga' => $harga,
                'qty'   => $qty
            ];
        }
    }
    $_SESSION['cart'] = $fixed;
}

if (isset($_SESSION['email'])) {
    $email = $_SESSION['email'];
    $query = mysqli_query($conn, "SELECT id_users, role FROM users WHERE email = '$email'");
    if ($row = mysqli_fetch_assoc($query)) {
        $id_users = $row['id_users']; 
        $isAdmin = ($row['role'] === 'admin');
    } else {
        $checkout_error = "User tidak ditemukan.";
    }
} else {
    $checkout_error = "Harap login terlebih dahulu.";
}

if (isset($_POST['produk_baru'])) {
    $nama  = trim($_POST['produk_baru']);
    $harga = (int)($_POST['harga_baru'] ?? 0);
    $qty   = max(1, (int)($_POST['qty_baru'] ?? 1));

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$nama])) {
        $_SESSION['cart'][$nama]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$nama] = [
            'harga' => $harga,
            'qty'   => $qty
        ];
    }
}

if (isset($_POST['tambah']) && isset($_POST['produk'])) {
  $nama = $_POST['produk'];
  if (isset($_SESSION['cart'][$nama])) {
    $_SESSION['cart'][$nama]['qty']++;
  }
}

if (isset($_POST['kurangi']) && isset($_POST['produk'])) {
  $nama = $_POST['produk'];
  if (isset($_SESSION['cart'][$nama])) {
    $_SESSION['cart'][$nama]['qty']--;
    if ($_SESSION['cart'][$nama]['qty'] <= 0) {
      unset($_SESSION['cart'][$nama]);
    }
  }
}

if (isset($_POST['hapus']) && isset($_POST['produk'])) {
  $nama = $_POST['produk'];
  unset($_SESSION['cart'][$nama]);
}

if (isset($_POST['ubah_alamat'])) {
  $alamat = trim($_POST['address']);
  if (!empty($alamat)) {
    $_SESSION['alamat'] = $alamat;
    $alamat_success = true;
  } else {
    $alamat_error = "Alamat tidak boleh kosong.";
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
  $alamat = $_SESSION['alamat'] ?? '';
  $tanggal = date('Y-m-d H:i:s');
  $total = 0;

  if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $nama => $item) {
      $harga = (int)$item['harga'];
      $qty   = (int)$item['qty'];
      $total += $harga * $qty;
    }

    $query_order = "INSERT INTO orders (id_users, tgl_order, status, total) 
                    VALUES ('$id_users', '$tanggal', 'pending', '$total')";

    if (mysqli_query($conn, $query_order)) {
      $order_id = mysqli_insert_id($conn);

      foreach ($_SESSION['cart'] as $nama => $item) {
        $harga = (int)$item['harga'];
        $qty   = (int)$item['qty'];
        $query_item = "INSERT INTO order_items (id_order, nama_produk, harga, qty) 
                       VALUES ('$order_id', '$nama', '$harga', '$qty')";
        mysqli_query($conn, $query_item);
      }

      unset($_SESSION['cart']); 

      header("Location: pembayaran.php?id=$order_id");
      exit;
    } else {
      $checkout_error = "Gagal menyimpan pesanan. Error: " . mysqli_error($conn);
    }
  } else {
    $checkout_error = "Keranjang kosong, tidak bisa checkout.";
  }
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
  <link rel="stylesheet" href="css/checkout.css" />
  <style>
  .shop-btn {
    display: inline-block;
    margin-top: 10px;
    padding: 10px 15px;
    background-color: #fc3f3f;
    color: white;
    text-decoration: none;
    font-weight: bold;
    border-radius: 5px;
    transition: background-color 0.3s ease;
  }
  .shop-btn:hover {
    background-color: #e03838;
  }

  button {
    padding: 5px 10px;
    margin: 2px 3px;
    border: none;
    border-radius: 4px;
    background-color: #fc3f3f;
    color: white;
    cursor: pointer;
  }
  button:hover {
    background-color: #e03838;
  }

  .checkout-container {
    margin-top: 100px;
  }
  </style>
  <script src="https://unpkg.com/feather-icons"></script>
</head>
<body>

  <?php include 'navbar.php'; ?>

<section class="checkout-container">
  <div class="left-box">
    <h3>Delivery</h3>
    <div class="address-box">
      <form method="post">
        <label for="address">Shipping Address</label>
        <textarea id="address" name="address" rows="5"><?= isset($_SESSION['alamat']) ? htmlspecialchars($_SESSION['alamat']) : '' ?></textarea>
        <button type="submit" name="ubah_alamat" class="change-btn">Save Address</button>
      </form>

      <?php if (isset($alamat_success)): ?>
        <p style="color:green;">Alamat berhasil disimpan!</p>
      <?php elseif (isset($alamat_error)): ?>
        <p style="color:red;"><?= $alamat_error ?></p>
      <?php endif; ?>
    </div>

    <div class="order-box">
      <h4>Order Details</h4>
     <?php
      $subtotal = 0;
      $jumlahProduk = 0;

      if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $nama => $item) {
          $harga = (int)$item['harga'];
          $qty   = (int)$item['qty'];
          $total = $harga * $qty;
          $subtotal += $total;
          $jumlahProduk += $qty;

          echo "<form method='post' style='margin-bottom: 10px;'>
                  <input type='hidden' name='produk' value='".htmlspecialchars($nama)."'>
                  <p><strong>".htmlspecialchars($nama)."</strong><br>
                    Rp " . number_format($harga, 0, ',', '.') . "<br>
                    Quantity: <strong>$qty</strong>
                  </p>
                  <button type='submit' name='tambah'>+</button>
                  <button type='submit' name='kurangi'>-</button>
                  <button type='submit' name='hapus'>Hapus</button>
                </form>";
        }
      } else {
        echo "<p>Keranjang kamu kosong.</p>";
      }
      ?>
      <p class="subtotal">Subtotal: <span>Rp <?= number_format($subtotal, 0, ',', '.') ?></span></p>
    </div>
  </div>

  <div class="right-box">
    <div class="info-box">
      <label for="date">Date At</label>
      <input type="datetime-local" id="date" name="date" />

      <div class="info-row">
        <p>Delivery</p>
        <button class="info-btn">From Shop</button>
      </div>

      <div class="info-row">
        <p>Pembayaran</p>
        <button class="info-btn">COD Only</button>
      </div>
    </div>

    <div class="summary-box">
      <h4>Shopping Summary</h4>
      <p>Total Price (<?= $jumlahProduk ?> produk): <span>Rp <?= number_format($subtotal, 0, ',', '.') ?></span></p>
      <p>Grand Total: <span class="total">Rp <?= number_format($subtotal, 0, ',', '.') ?></span></p>

      <form method="post">
        <input type="hidden" name="checkout" value="1">
        <button type="submit" class="pay-btn">BAYAR</button>
      </form>

      <?php if (!empty($isAdmin) && $isAdmin): ?>
        <a href="index.php#menu"><button type="button">Go to Menu </button></a>
      <?php else: ?>
        <a href="user_home.php"><button type="button">Go to Menu</button></a>
      <?php endif; ?>

      <?php if (isset($checkout_error)): ?>
        <p style="color:red; margin-top:10px;"><?= $checkout_error ?></p>
      <?php endif; ?>

    </div>
  </div>
</section>
<script>feather.replace();</script>
</body>
</html>
