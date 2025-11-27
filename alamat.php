<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id_users'])) {
    header("Location: login.php");
    exit();
}

$id_users = $_SESSION['id_users'];
$alamatList = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM alamat WHERE id_users = $id_users"), MYSQLI_ASSOC);

$message = '';
$message_type = ''; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $penerima = mysqli_real_escape_string($conn, $_POST['penerima']);
        $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
        $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);
        
        $query = "INSERT INTO alamat (penerima, alamat, catatan, id_users) 
                  VALUES ('$penerima', '$alamat', '$catatan', '$id_users')";
        
        if (mysqli_query($conn, $query)) {
            $message = "Alamat berhasil ditambahkan!";
            $message_type = "success";
            header("Location: alamat.php?message=" . urlencode($message) . "&type=success");
            exit();
        } else {
            $message = "Gagal menambahkan alamat: " . mysqli_error($conn);
            $message_type = "error";
        }
    }

    if (isset($_POST['edit'])) {
        $id_alamat = (int)$_POST['id_alamat'];
        $penerima = mysqli_real_escape_string($conn, $_POST['penerima']);
        $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
        $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);
        
        $check_query = "SELECT * FROM alamat WHERE id_alamat = $id_alamat AND id_users = $id_users";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $query = "UPDATE alamat SET penerima = '$penerima', alamat = '$alamat', catatan = '$catatan' 
                      WHERE id_alamat = $id_alamat AND id_users = $id_users";
            
            if (mysqli_query($conn, $query)) {
                $message = "Alamat berhasil diupdate!";
                $message_type = "success";
                header("Location: alamat.php?message=" . urlencode($message) . "&type=success");
                exit();
            } else {
                $message = "Gagal mengupdate alamat: " . mysqli_error($conn);
                $message_type = "error";
            }
        } else {
            $message = "Alamat tidak ditemukan atau tidak memiliki akses!";
            $message_type = "error";
        }
    }

    if (isset($_POST['delete'])) {
        $id_alamat = (int)$_POST['id_alamat'];
        
        $check_query = "SELECT * FROM alamat WHERE id_alamat = $id_alamat AND id_users = $id_users";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $query = "DELETE FROM alamat WHERE id_alamat = $id_alamat AND id_users = $id_users";
            
            if (mysqli_query($conn, $query)) {
                $message = "Alamat berhasil dihapus!";
                $message_type = "success";
                header("Location: alamat.php?message=" . urlencode($message) . "&type=success");
                exit();
            } else {
                $message = "Gagal menghapus alamat: " . mysqli_error($conn);
                $message_type = "error";
            }
        } else {
            $message = "Alamat tidak ditemukan atau tidak memiliki akses!";
            $message_type = "error";
        }
    }

    if (isset($_POST['set_utama'])) {
        $id_alamat = (int)$_POST['id_alamat'];
        
        $reset_query = "UPDATE alamat SET is_utama = 0 WHERE id_users = $id_users";
        mysqli_query($conn, $reset_query);
        
        $query = "UPDATE alamat SET is_utama = 1 WHERE id_alamat = $id_alamat AND id_users = $id_users";
        
        if (mysqli_query($conn, $query)) {
            $message = "Alamat utama berhasil diubah!";
            $message_type = "success";
            header("Location: alamat.php?message=" . urlencode($message) . "&type=success");
            exit();
        } else {
            $message = "Gagal mengubah alamat utama: " . mysqli_error($conn);
            $message_type = "error";
        }
    }

    if (isset($_POST['go_purchase'])) {
        header("Location: checkout.php");
        exit;
    }
}

if (isset($_GET['message']) && isset($_GET['type'])) {
    $message = urldecode($_GET['message']);
    $message_type = $_GET['type'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Alamat | Lowkey Bakery</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;700&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/feather-icons"></script>
  <link rel="stylesheet" href="css/style.css">
  <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }

    body {
        background-color: #f5f5f5;
        color: #333;
    }

    .container {
        max-width: 1200px;
        margin: 100px auto 50px;
        padding: 20px;
    }

    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        text-align: center;
        transition: all 0.3s ease;
        font-size: 14px;
        margin: 5px;
    }

    .btn.grey {
        background-color: #6c757d;
        color: white;
    }

    .btn.primary {
        background-color: #fc3f3f;
        color: white;
    }

    .btn.success {
        background-color: #28a745;
        color: white;
    }

    .btn.warning {
        background-color: #ffc107;
        color: black;
    }

    .btn.danger {
        background-color: #dc3545;
        color: white;
    }

    .btn.purchase {
        background-color: #28a745;
        color: white;
        padding: 15px 30px;
        font-size: 16px;
        margin-top: 20px;
    }

    .btn:hover {
        opacity: 0.9;
        transform: translateY(-2px);
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin: 20px 0;
        background: white;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    th, td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }

    th {
        background-color: #fc3f3f;
        color: white;
        font-weight: 600;
    }

    tr:hover {
        background-color: #f8f9fa;
    }

    .action-buttons {
        display: flex;
        gap: 5px;
        flex-wrap: wrap;
    }

    .form-container {
        background: white;
        padding: 20px;
        border-radius: 10px;
        margin: 20px 0;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    input[type="text"], textarea {
        width: 100%;
        padding: 10px;
        margin: 10px 0;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
    }

    textarea {
        height: 100px;
        resize: vertical;
    }

    .message {
        padding: 15px;
        margin: 20px 0;
        border-radius: 5px;
        text-align: center;
        font-weight: 600;
    }

    .message.success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .message.error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .address-card {
        background: white;
        border: 1px solid #ddd;
        border-radius: 10px;
        padding: 20px;
        margin: 15px 0;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    .address-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }

    .address-utama {
        background-color: #fff3cd;
        border-left: 4px solid #ffc107;
    }

    .utama-badge {
        background-color: #28a745;
        color: white;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 12px;
        margin-left: 10px;
    }

    @media (max-width: 768px) {
        .container {
            margin: 80px auto 30px;
            padding: 10px;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .btn {
            width: 100%;
            margin: 2px 0;
        }
        
        table {
            font-size: 14px;
        }
        
        th, td {
            padding: 10px 5px;
        }
    }
  </style>
</head>
<body>
  <?php include 'navbar.php'; ?>

  <div class="container">
    <?php if ($message): ?>
        <div class="message <?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <button type="button" onclick="toggleForm('form-tambah')" class="btn grey">
        <i data-feather="plus"></i> Tambahkan Alamat Baru
    </button>

    <div id="form-tambah" class="form-container" style="display:none;">
        <h3>Tambah Alamat Baru</h3>
        <form method="POST">
            <input type="text" name="penerima" placeholder="Nama Penerima" required>
            <textarea name="alamat" placeholder="Alamat Lengkap" required></textarea>
            <input type="text" name="catatan" placeholder="Catatan (opsional)">
            <div style="display: flex; gap: 10px;">
                <button type="submit" name="add" class="btn success">Simpan Alamat</button>
                <button type="button" onclick="toggleForm('form-tambah')" class="btn grey">Batal</button>
            </div>
        </form>
    </div>

    <h2 style="margin: 30px 0 20px;">Daftar Alamat Saya</h2>

    <?php if (count($alamatList) === 0): ?>
        <div class="address-card">
            <p style="text-align: center; color: #666;">Belum ada alamat. Silakan tambahkan alamat baru.</p>
        </div>
    <?php else: ?>
        <?php foreach ($alamatList as $index => $alamat): ?>
            <div class="address-card <?= (isset($alamat['is_utama']) && $alamat['is_utama'] == 1) ? 'address-utama' : '' ?>">
                <div class="address-header">
                    <h3>
                        <?= htmlspecialchars($alamat['penerima']) ?>
                        <?php if (isset($alamat['is_utama']) && $alamat['is_utama'] == 1): ?>
                            <span class="utama-badge">Utama</span>
                        <?php endif; ?>
                    </h3>
                    <div class="action-buttons">
                        
                        <!-- <?php if (!isset($alamat['is_utama']) || $alamat['is_utama'] == 0): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="id_alamat" value="<?= $alamat['id_alamat'] ?>">
                                <button type="submit" name="set_utama" class="btn warning" title="Jadikan Alamat Utama">
                                    <i data-feather="star"></i>
                                </button>
                            </form>
                        <?php endif; ?> -->
                        
                        <button type="button" onclick="toggleEditForm(<?= $alamat['id_alamat'] ?>)" class="btn primary">
                            <i data-feather="edit"></i> Edit
                        </button>
                        
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus alamat ini?')">
                            <input type="hidden" name="id_alamat" value="<?= $alamat['id_alamat'] ?>">
                            <button type="submit" name="delete" class="btn danger">
                                <i data-feather="trash-2"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>
                
                <p><strong>Alamat:</strong> <?= nl2br(htmlspecialchars($alamat['alamat'])) ?></p>
                <?php if (!empty($alamat['catatan'])): ?>
                    <p><strong>Catatan:</strong> <?= htmlspecialchars($alamat['catatan']) ?></p>
                <?php endif; ?>
            </div>

            <div id="form-edit-<?= $alamat['id_alamat'] ?>" class="form-container" style="display:none;">
                <h3>Edit Alamat</h3>
                <form method="POST">
                    <input type="hidden" name="id_alamat" value="<?= $alamat['id_alamat'] ?>">
                    <input type="text" name="penerima" value="<?= htmlspecialchars($alamat['penerima']) ?>" placeholder="Nama Penerima" required>
                    <textarea name="alamat" placeholder="Alamat Lengkap" required><?= htmlspecialchars($alamat['alamat']) ?></textarea>
                    <input type="text" name="catatan" value="<?= htmlspecialchars($alamat['catatan']) ?>" placeholder="Catatan (opsional)">
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" name="edit" class="btn success">Update Alamat</button>
                        <button type="button" onclick="toggleEditForm(<?= $alamat['id_alamat'] ?>)" class="btn grey">Batal</button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- <?php if (count($alamatList) > 0): ?>
        <form method="POST" style="text-align: center;">
            <button type="submit" name="go_purchase" class="btn purchase">
                <i data-feather="shopping-cart"></i> Lanjutkan ke Checkout
            </button>
        </form>
    <?php endif; ?> -->
  </div>

  <script>
    feather.replace();
    
    function toggleForm(formId) {
        const form = document.getElementById(formId);
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    }
    
    function toggleEditForm(id) {
        const formId = 'form-edit-' + id;
        toggleForm(formId);
    }

    <?php if ($message): ?>
        setTimeout(() => {
            const messageEl = document.querySelector('.message');
            if (messageEl) {
                messageEl.style.display = 'none';
            }
        }, 5000);
    <?php endif; ?>
  </script>
</body>
</html>