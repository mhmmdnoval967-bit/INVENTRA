<?php
session_start();

// Jika sudah login, arahkan ke Dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}

// Jika belum login, arahkan ke halaman Login
header('Location: auth/login.php');
exit;
?>
