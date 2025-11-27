<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}
include "koneksi.php";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Beranda User | Lowkey Bakery</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;700&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/feather-icons"></script>

    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php
    include 'navbar.php';
    ?>

<style>
    #sosial\&store h2 {
        text-align: center;
    }
    #sosial\&store .Sosial {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 2rem;
        text-align: center;
    }

    #sosial\&store .sosial-item {
        max-width: 300px;
    }

    #sosial\&store .sosial-item .icon {
        display: block;
        margin: 0 auto 0.5rem;
        width: 40px;
    }
</style>

    <section class="hero" id="home">
        <main class="content">
            <h1>Lebih dari Sekadar <span>Kue</span>, Ini Tentang <span>Rasa</span> dan <span>Cerita</span></h1>
            <p>Kami hadirkan kue yang lembut, wangi, dan selalu fresh—untuk menemani momen spesial atau sekadar memanjakan diri.</p>
        </main>
    </section>

    <section id="menu" class="menu">
        <h2><span>Menu</span></h2>
        <div class="menu-grid">
            <?php
            $kategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY id_kategori ASC");
            if(mysqli_num_rows($kategori) > 0){
                while($k = mysqli_fetch_array($kategori)){ ?>
                    <a href="menu.php?kategori=<?= $k['id_kategori'] ?>" class="menu-item">
                        <img src="img/<?= $k['gambar_kategori'] ?>">
                        <p class="active"><?= $k['nama_kategori'] ?></p>
                    </a>
            <?php
                }
            }
            ?>
        </div>
    </section>

    <section id="review" class="review">
        <h2><span>What They Said</span></h2>
        <div class="review-grid">
            <div class="review-box">
                <img src="https://cdn-icons-png.flaticon.com/512/149/149071.png" alt="user" />
                <p class="username">@devanie340</p>
                <p class="text">Enak banget, jadi kesukaan keluarga saya. 
                    Setiap minggu pasti selalu beli. Terina Kasih Lowkey Bakery.</p>
            </div>

            <div class="review-box">
                <img src="https://cdn-icons-png.flaticon.com/512/149/149071.png" alt="user" />
                <p class="username">@momskyani</p>
                <p class="text">Ga pernah bosen pokoknya the best, 
                    next cabang nya dibanyakin biar gampang nyariinya.</p>
            </div>

            <div class="review-box">
                <img src="https://cdn-icons-png.flaticon.com/512/149/149071.png" alt="user" />
                <p class="username">@mamamira</p>
                <p class="text">Mantapssssssssss, cocok buat dijadiin hampers sama temen ngopi kalo pagi pagi.</p>
            </div>

            <div class="review-box">
                <img src="https://cdn-icons-png.flaticon.com/512/149/149071.png" alt="user" />
                <p class="username">@nandaapricil10</p>
                <p class="text">GILAAA???? SEENAK ITU? wajib beli lagi sii, udah harganya murah lagii.</p>
            </div>

            <div class="review-box">
                <img src="https://cdn-icons-png.flaticon.com/512/149/149071.png" alt="user" />
                <p class="username">@momestri_231</p>
                <p class="text">enak... alhamdulillah anak,, suami saya suka,,, Besok besok beli lagi 
                     enak harga murah macam nya banyak mantapp 👍🏻👍🏻👍🏻</p>
            </div>
        </div>
    </section>

    <section id="aboutus" class="aboutus">
        <h2><span>About Us</span></h2>
        <div class="about-container">
            <div class="about-text">
                <h3><strong>Lowkey Bakery</strong></h3>
                <p>Berdiri sejak 2022 dengan membuat berbagai aneka kue dan roti dengan kelembutan yang dibuat dengan sepenuh hati...</p>
            </div>
            <div class="image">
                <img src="image/lowkey toko.png" alt="Toko Lowkey Bakery">
            </div>
        </div>
    </section>

    <section id="sosial&store" class="sosial&store">
        <h2><span>Find Us On</span></h2>
        <div class="Sosial">
            <div class="sosial-item">
                <img src="https://cdn-icons-png.flaticon.com/512/2111/2111463.png" alt="Instagram" class="icon">
                <p><strong>Instagram @lowkeybakery_</strong></p>
                <a href="https://instagram.com/lowkeybakery_/" target="_blank">Instagram kami</a>
            </div>
            <div class="sosial-item">
                <img src="https://cdn-icons-png.flaticon.com/512/733/733547.png" alt="Facebook" class="icon">
                <p><strong>Facebook LOWKEY BAKERY (OFFICIAL)</strong></p>
                <a href="https://www.facebook.com/lowkeybakery/" target="_blank">Facebook kami</a>
            </div>
        </div>

        <div class="location-box">
            <h3>OUR LOCATION</h3>
            <div class="location">
                <h4>PURBLINGGA</h4>
                <p>Jl. Indah Pelajar no. 135, Purbalingga, Jawa Tengah</p>
                <h4>PURWOKERTO</h4>
                <p>SOON</p>
            </div>
        </div>
    </section>

    <script>
        feather.replace();
    </script>
</body>
</html>
