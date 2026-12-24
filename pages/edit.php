<?php
session_start();

require_once '../config/koneksi.php';

// Memeriksa login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Memeriksa ID barang
$id = $_GET['id'] ?? '';

if (!ctype_digit((string) $id) || (int) $id < 1) {
    header('Location: barang.php');
    exit;
}

$id = (int) $id;

// Mengambil data barang berdasarkan ID
$queryBarang = $pdo->prepare("
    SELECT *
    FROM barang
    WHERE id = :id
");

$queryBarang->execute(['id' => $id]);
$barang = $queryBarang->fetch();

// Jika barang tidak ditemukan
if (!$barang) {
    header('Location: barang.php');
    exit;
}

// Mengambil daftar kategori
$queryKategori = $pdo->query("
    SELECT id, nama_kategori
    FROM kategori
    ORDER BY nama_kategori ASC
");

$daftarKategori = $queryKategori->fetchAll();

// Mengisi formulir dengan data barang saat ini
$errors = [];

$kode_barang = $barang['kode_barang'];
$nama_barang = $barang['nama_barang'];
$kategori_id = (string) $barang['kategori_id'];
$deskripsi = $barang['deskripsi'] ?? '';
$stok = (string) $barang['stok'];
$satuan = $barang['satuan'];
$fotoLama = $barang['foto'];

// Format foto yang diperbolehkan
$formatFoto = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

$fotoBaru = null;
$ekstensiFoto = null;

// Memproses formulir
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $kode_barang = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $nama_barang = trim($_POST['nama_barang'] ?? '');
    $kategori_id = $_POST['kategori_id'] ?? '';
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $stok = trim($_POST['stok'] ?? '');
    $satuan = trim($_POST['satuan'] ?? '');

    // Validasi kode barang
    if ($kode_barang === '') {
        $errors[] = 'Kode barang wajib diisi.';
    } elseif (
        strlen($kode_barang) > 30 ||
        !preg_match('/^[A-Z0-9_-]+$/', $kode_barang)
    ) {
        $errors[] = 'Kode barang hanya boleh berisi huruf, angka, garis bawah, dan tanda hubung (maksimal 30 karakter).';
    }

    // Validasi nama barang
    if ($nama_barang === '') {
        $errors[] = 'Nama barang wajib diisi.';
    } elseif (strlen($nama_barang) > 150) {
        $errors[] = 'Nama barang maksimal 150 karakter.';
    }

    // Validasi kategori
    $kategoriValid = false;

    if (ctype_digit((string) $kategori_id)) {
        foreach ($daftarKategori as $kategori) {
            if ((int) $kategori['id'] === (int) $kategori_id) {
                $kategoriValid = true;
                break;
            }
        }
    }

    if (!$kategoriValid) {
        $errors[] = 'Silakan pilih kategori yang tersedia.';
    }

    // Validasi stok
    if (
        $stok === '' ||
        !ctype_digit($stok) ||
        (float) $stok > 2147483647
    ) {
        $errors[] = 'Stok harus berupa angka bulat dan tidak boleh negatif.';
    }

    // Validasi satuan
    if ($satuan === '') {
        $errors[] = 'Satuan barang wajib diisi.';
    } elseif (strlen($satuan) > 30) {
        $errors[] = 'Satuan maksimal 30 karakter.';
    }

    // Validasi foto jika pengguna mengunggah foto baru
    if (
        isset($_FILES['foto']) &&
        $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {

            $errors[] = 'Terjadi masalah saat mengunggah foto.';

        } else {

            $fotoBaru = $_FILES['foto'];

            if ($fotoBaru['size'] > 2 * 1024 * 1024) {

                $errors[] = 'Ukuran foto maksimal 2 MB.';

            } else {

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($fotoBaru['tmp_name']);

                if (
                    !isset($formatFoto[$mime]) ||
                    getimagesize($fotoBaru['tmp_name']) === false
                ) {
                    $errors[] = 'Format foto harus JPG, PNG, atau WEBP.';
                } else {
                    $ekstensiFoto = $formatFoto[$mime];
                }
            }
        }
    }

    // Memeriksa kode barang duplikat
    if ($kode_barang !== '') {

        $cekKode = $pdo->prepare("
            SELECT id
            FROM barang
            WHERE kode_barang = :kode
            AND id != :id
        ");

        $cekKode->execute([
            'kode' => $kode_barang,
            'id' => $id
        ]);

        if ($cekKode->fetch()) {
            $errors[] = 'Kode barang sudah digunakan oleh barang lain.';
        }
    }

    // Menyimpan perubahan jika tidak ada kesalahan
    if (empty($errors)) {

        $namaFoto = $fotoLama;
        $lokasiFotoBaru = null;

        // Memproses foto baru jika ada
        if ($fotoBaru !== null && $ekstensiFoto !== null) {

            $namaFoto = bin2hex(random_bytes(16)) . '.' . $ekstensiFoto;

            $folderUpload = '../assets/uploads/';
            $lokasiFotoBaru = $folderUpload . $namaFoto;

            if (
                !is_dir($folderUpload) ||
                !is_writable($folderUpload)
            ) {

                $errors[] = 'Folder penyimpanan foto tidak tersedia atau tidak dapat ditulis.';

            } elseif (
                !move_uploaded_file(
                    $fotoBaru['tmp_name'],
                    $lokasiFotoBaru
                )
            ) {

                $errors[] = 'Foto baru gagal disimpan.';

            }
        }

        // Memperbarui database
        if (empty($errors)) {

            try {

                $queryUpdate = $pdo->prepare("
                    UPDATE barang
                    SET
                        kategori_id = :kategori_id,
                        kode_barang = :kode_barang,
                        nama_barang = :nama_barang,
                        deskripsi = :deskripsi,
                        stok = :stok,
                        satuan = :satuan,
                        foto = :foto
                    WHERE id = :id
                ");

                $queryUpdate->execute([
                    'kategori_id' => (int) $kategori_id,
                    'kode_barang' => $kode_barang,
                    'nama_barang' => $nama_barang,
                    'deskripsi' => $deskripsi,
                    'stok' => (int) $stok,
                    'satuan' => $satuan,
                    'foto' => $namaFoto,
                    'id' => $id
                ]);

                // Menghapus foto lama setelah perubahan berhasil
                if (
                    $lokasiFotoBaru !== null &&
                    !empty($fotoLama)
                ) {

                    $lokasiFotoLama = '../assets/uploads/' .
                        basename($fotoLama);

                    if (is_file($lokasiFotoLama)) {
                        unlink($lokasiFotoLama);
                    }
                }

                $_SESSION['pesan_barang'] = 'Data barang berhasil diperbarui.';
                $_SESSION['jenis_pesan_barang'] = 'success';

                header('Location: barang.php');
                exit;

            } catch (PDOException $e) {

                // Menghapus foto baru jika database gagal diperbarui
                if (
                    $lokasiFotoBaru !== null &&
                    is_file($lokasiFotoBaru)
                ) {
                    unlink($lokasiFotoBaru);
                }

                if ($e->getCode() === '23000') {
                    $errors[] = 'Kode barang sudah digunakan.';
                } else {
                    $errors[] = 'Data barang gagal diperbarui. Silakan coba kembali.';
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Barang | INVENTRA</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="sidebar-brand">

            <div class="brand-icon">
                <svg viewBox="0 0 48 48" width="34" height="34"
                    fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M5 20L24 8L43 20V41H5V20Z"
                        stroke="currentColor" stroke-width="2.5"
                        stroke-linejoin="round"/>
                    <path d="M16 41V28H32V41"
                        stroke="currentColor" stroke-width="2.5"/>
                    <path d="M13 20H21V27H13V20Z" fill="currentColor"/>
                    <path d="M27 20H35V27H27V20Z" fill="currentColor"/>
                </svg>
            </div>

            <div>
                <h2>INVENTRA</h2>
                <span>Inventory Management System</span>
            </div>

        </div>

        <nav class="sidebar-nav">

            <p class="nav-heading">MENU UTAMA</p>

            <a href="dashboard.php" class="nav-link">
                <span>▦</span>
                Dashboard
            </a>

            <a href="kategori.php" class="nav-link">
                <span>▤</span>
                Kategori
            </a>

            <a href="barang.php" class="nav-link active">
                <span>□</span>
                Data Barang
            </a>

            <a href="transaksi.php" class="nav-link">
                <span>⇄</span>
                Transaksi
            </a>

            <p class="nav-heading">AKUN</p>

            <a href="../auth/logout.php" class="nav-link logout-link">
                <span>↪</span>
                Logout
            </a>

        </nav>

        <div class="sidebar-footer">
            Sistem Manajemen Inventaris
        </div>

    </aside>

    <!-- Konten Utama -->
    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>
                <h1>Edit Barang</h1>
                <p>Perbarui informasi barang inventaris.</p>
            </div>

            <div class="user-info">

                <div class="user-avatar">
                    <?= htmlspecialchars(
                        strtoupper(substr($_SESSION['nama'], 0, 1))
                    ) ?>
                </div>

                <div>
                    <strong>
                        <?= htmlspecialchars($_SESSION['nama']) ?>
                    </strong>
                    <span>Pengguna</span>
                </div>

            </div>

        </header>

        <section class="add-item-section">

            <div class="add-item-card">

                <div class="add-item-heading">
                    <h2>Informasi Barang</h2>
                    <p>Ubah informasi barang sesuai data terbaru.</p>
                </div>

                <?php if (!empty($errors)): ?>

                    <div class="item-alert error">

                        <strong>Periksa kembali formulir:</strong>

                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>

                    </div>

                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data"
                    class="add-item-form">

                    <div class="item-form-grid">

                        <div class="item-form-group">

                            <label for="kode_barang">Kode Barang</label>

                            <input
                                type="text"
                                id="kode_barang"
                                name="kode_barang"
                                maxlength="30"
                                pattern="[A-Za-z0-9_-]+"
                                value="<?= htmlspecialchars($kode_barang) ?>"
                                required
                            >

                        </div>

                        <div class="item-form-group">

                            <label for="nama_barang">Nama Barang</label>

                            <input
                                type="text"
                                id="nama_barang"
                                name="nama_barang"
                                maxlength="150"
                                value="<?= htmlspecialchars($nama_barang) ?>"
                                required
                            >

                        </div>

                        <div class="item-form-group">

                            <label for="kategori_id">Kategori</label>

                            <select id="kategori_id" name="kategori_id" required>

                                <option value="">Pilih Kategori</option>

                                <?php foreach ($daftarKategori as $kategori): ?>

                                    <option
                                        value="<?= $kategori['id'] ?>"
                                        <?= $kategori_id == $kategori['id'] ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($kategori['nama_kategori']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="item-form-group">

                            <label for="stok">Jumlah Stok</label>

                            <input
                                type="number"
                                id="stok"
                                name="stok"
                                min="0"
                                step="1"
                                value="<?= htmlspecialchars($stok) ?>"
                                required
                            >

                        </div>

                        <div class="item-form-group">

                            <label for="satuan">Satuan</label>

                            <input
                                type="text"
                                id="satuan"
                                name="satuan"
                                maxlength="30"
                                value="<?= htmlspecialchars($satuan) ?>"
                                required
                            >

                        </div>

                        <div class="item-form-group">

                            <label for="foto">Foto Barang</label>

                            <?php if (!empty($fotoLama)): ?>

                                <div>
                                    <img
                                        src="../assets/uploads/<?= rawurlencode($fotoLama) ?>"
                                        alt="Foto barang saat ini"
                                        class="barang-photo"
                                    >
                                </div>

                                <small>
                                    Foto saat ini. Pilih file baru jika ingin menggantinya.
                                </small>

                            <?php endif; ?>

                            <input
                                type="file"
                                id="foto"
                                name="foto"
                                accept=".jpg,.jpeg,.png,.webp"
                            >

                            <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small>

                        </div>

                        <div class="item-form-group full-width">

                            <label for="deskripsi">Deskripsi</label>

                            <textarea
                                id="deskripsi"
                                name="deskripsi"
                                rows="4"
                                placeholder="Masukkan deskripsi barang (opsional)"
                            ><?= htmlspecialchars($deskripsi) ?></textarea>

                        </div>

                    </div>

                    <div class="item-form-actions">

                        <a href="barang.php" class="item-cancel-button">
                            Batal
                        </a>

                        <button type="submit" class="item-submit-button">
                            Simpan Perubahan
                        </button>

                    </div>

                </form>

            </div>

        </section>

        <footer class="dashboard-footer">
            &copy; <?= date('Y') ?> INVENTRA - Inventory Management System
        </footer>

    </main>

</div>

</body>
</html>
