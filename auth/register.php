
<?php
session_start();

require_once '../config/koneksi.php';

$pesan = '';
$jenisPesan = '';

$nama = '';
$username = '';

// Mengambil pesan dan data sebelumnya dari Session
if (isset($_SESSION['pesan_register'])) {
    $pesan = $_SESSION['pesan_register'];
    $jenisPesan = $_SESSION['jenis_pesan_register'];

    unset($_SESSION['pesan_register']);
    unset($_SESSION['jenis_pesan_register']);
}

if (isset($_SESSION['old_register'])) {
    $nama = $_SESSION['old_register']['nama'];
    $username = $_SESSION['old_register']['username'];

    unset($_SESSION['old_register']);
}

// Memproses formulir pendaftaran
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (
        $nama === '' ||
        $username === '' ||
        $password === '' ||
        $konfirmasi === ''
    ) {

        $pesan = 'Semua kolom wajib diisi.';
        $jenisPesan = 'error';

    } elseif (strlen($nama) > 100) {

        $pesan = 'Nama maksimal 100 karakter.';
        $jenisPesan = 'error';

    } elseif (!preg_match('/^[a-zA-Z0-9_]{4,50}$/', $username)) {

        $pesan = 'Username harus 4-50 karakter dan hanya boleh berisi huruf, angka, atau underscore.';
        $jenisPesan = 'error';

    } elseif (strlen($password) < 8) {

        $pesan = 'Password minimal 8 karakter.';
        $jenisPesan = 'error';

    } elseif ($password !== $konfirmasi) {

        $pesan = 'Konfirmasi password tidak cocok.';
        $jenisPesan = 'error';

    } else {

        try {

            // Memeriksa apakah username sudah digunakan
            $cek = $pdo->prepare(
                "SELECT id FROM users WHERE username = :username"
            );

            $cek->execute([
                'username' => $username
            ]);

            if ($cek->fetch()) {

                $pesan = 'Username sudah digunakan. Silakan gunakan username lain.';
                $jenisPesan = 'error';

            } else {

                // Mengenkripsi password
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Menyimpan akun baru
                $query = $pdo->prepare(
                    "INSERT INTO users (nama, username, password)
                     VALUES (:nama, :username, :password)"
                );

                $query->execute([
                    'nama' => $nama,
                    'username' => $username,
                    'password' => $passwordHash
                ]);

                $pesan = 'Registrasi berhasil! Silakan login menggunakan akun kamu.';
                $jenisPesan = 'success';

                // Mengosongkan data setelah berhasil
                $nama = '';
                $username = '';
            }

        } catch (PDOException $e) {

            $pesan = 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi.';
            $jenisPesan = 'error';
        }
    }

    // Menyimpan pesan sementara ke Session
    $_SESSION['pesan_register'] = $pesan;
    $_SESSION['jenis_pesan_register'] = $jenisPesan;

    // Menyimpan nama dan username jika pendaftaran gagal
    if ($jenisPesan === 'error') {
        $_SESSION['old_register'] = [
            'nama' => $nama,
            'username' => $username
        ];
    }

    // Mengarahkan kembali ke halaman Register
    header('Location: register.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | INVENTRA</title>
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
                <h2>Buat Akun</h2>
                <p>Daftarkan akun untuk mulai menggunakan Inventra.</p>
            </div>

            <?php if ($pesan !== ''): ?>
                <div class="alert <?= htmlspecialchars($jenisPesan) ?>">
                    <?= htmlspecialchars($pesan) ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>

                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        placeholder="Masukkan nama lengkap"
                        value="<?= htmlspecialchars($nama) ?>"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="username">Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Buat username"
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
                        placeholder="Minimal 8 karakter"
                        minlength="8"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="konfirmasi">Konfirmasi Password</label>

                    <input
                        type="password"
                        id="konfirmasi"
                        name="konfirmasi"
                        placeholder="Ulangi password"
                        required
                    >
                </div>

                <button type="submit" class="btn-primary">
                    Daftar Sekarang
                </button>

            </form>

            <p class="auth-footer">
                Sudah punya akun?
                <a href="login.php">Login di sini</a>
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

                } else if (input.validity.typeMismatch) {
                    pesan = 'Format yang dimasukkan tidak valid.';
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
