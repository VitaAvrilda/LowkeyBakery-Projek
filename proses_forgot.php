<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];

    if (!empty($email)) {
            header("Location: login.php");
            exit;
    } else {
        echo "
        <script>
            alert('Email tidak boleh kosong!');
            window.history.back();
        </script>";
    }
}
?>