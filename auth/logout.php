<?php

session_start();

// Menghapus seluruh data Session
$_SESSION = [];

// Menghapus Session dari browser
if (ini_get('session.use_cookies')) {
    $parameter = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $parameter['path'],
        $parameter['domain'],
        $parameter['secure'],
        $parameter['httponly']
    );
}

// Mengakhiri Session
session_destroy();

// Mengarahkan kembali ke halaman Login
header('Location: login.php');
exit;

?>
