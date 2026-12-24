
<?php
session_start();

require_once '../config/koneksi.php';

// Jika sudah login, arahkan ke Dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ../pages/dashboard.php');
    exit;
}

$pesan = '';
$jenisPesan = '';
$username = '';

// Mengambil pesan dari Session
if (isset($_SESSION['pesan_login'])) {
    $pesan = $_SESSION['pesan_login'];
    $jenisPesan = $_SESSION['jenis_pesan_login'];

    unset($_SESSION['pesan_login']);
    unset($_SESSION['jenis_pesan_login']);
}

// Mengambil username sebelumnya jika login gagal
if (isset($_SESSION['old_login'])) {
    $username = $_SESSION['old_login'];
    unset($_SESSION['old_login']);
}

// Memproses formulir Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $pesan = 'Username dan password wajib diisi.';
        $jenisPesan = 'error';

    } else {

        try {

            // Mencari akun berdasarkan username
            $query = $pdo->prepare(
                "SELECT id, nama, username, password
                 FROM users
                 WHERE username = :username"
            );

            $query->execute([
                'username' => $username
            ]);

            $user = $query->fetch();

            // Memeriksa password
            if ($user && password_verify($password, $user['password'])) {

                // Memperbarui ID Session untuk keamanan
                session_regenerate_id(true);

                // Menyimpan informasi pengguna ke Session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['username'] = $user['username'];

                // Mengarahkan pengguna ke Dashboard
                header('Location: ../pages/dashboard.php');
                exit;

            } else {

                $pesan = 'Username atau password salah.';
                $jenisPesan = 'error';
            }

        } catch (PDOException $e) {

            $pesan = 'Terjadi kesalahan saat login. Silakan coba lagi.';
            $jenisPesan = 'error';
        }
    }

    // Menyimpan pesan sementara ke Session
    $_SESSION['pesan_login'] = $pesan;
    $_SESSION['jenis_pesan_login'] = $jenisPesan;
    $_SESSION['old_login'] = $username;

    // Mengarahkan kembali ke halaman Login
    header('Location: login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | INVENTRA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="auth-body">

    <main class="auth-container">

        <section class="auth-card">

            <div class="auth-brand">

                <div class="brand-icon">
                    <svg
                        viewBox="0 0 48 48"
                        width="34"
                        height="34"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                    >
                        <path
                            d="M5 20L24 8L43 20V41H5V20Z"
                            stroke="currentColor"
                            stroke-width="2.5"
                            stroke-linejoin="round"
                        />

                        <path
                            d="M16 41V28H32V41"
                            stroke="currentColor"
                            stroke-width="2.5"
                        />

                        <path
                            d="M13 20H21V27H13V20Z"
                            fill="currentColor"
                        />

                        <path
                            d="M27 20H35V27H27V20Z"
                            fill="currentColor"
                        />
                    </svg>
                </div>

                <h1>INVENTRA</h1>
                <label>Inventory Management System</label>

            </div>

            <div class="auth-heading">
                <h2>Selamat Datang</h2>
                <p>Silakan login untuk mengakses INVENTRA.</p>
            </div>

            <?php if ($pesan !== ''): ?>
                <div class="alert <?= htmlspecialchars($jenisPesan) ?>">
                    <?= htmlspecialchars($pesan) ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">

                <div class="form-group">
                    <label for="username">Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Masukkan username"
                        value="<?= htmlspecialchars($username) ?>"
                        minlength="4"
                        maxlength="50"
                        pattern="[a-zA-Z0-9_]+"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit" class="btn-primary">
                    Login
                </button>

            </form>

            <p class="auth-footer">
                Belum punya akun?
                <a href="register.php">Daftar di sini</a>
            </p>

        </section>

    </main>

    <script>
        document.querySelectorAll('form input').forEach(function(input) {

            input.addEventListener('invalid', function() {

                let pesan = '';

                if (input.validity.valueMissing) {
                    pesan = 'Bagian ini wajib diisi.';

                } else if (input.validity.tooShort) {
                    pesan = 'Minimal ' + input.minLength + ' karakter.';

                } else if (input.validity.tooLong) {
                    pesan = 'Maksimal ' + input.maxLength + ' karakter.';

                } else if (input.validity.patternMismatch) {
                    pesan = 'Username hanya boleh berisi huruf, angka, atau underscore.';
                }

                if (pesan !== '') {
                    input.setCustomValidity(pesan);
                }

            });

            input.addEventListener('input', function() {
                input.setCustomValidity('');
            });

        });
    </script>

</body>
</html>
