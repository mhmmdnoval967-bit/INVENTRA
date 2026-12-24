
<?php
session_start();

require_once '../config/koneksi.php';

// Memeriksa Session Login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$pesan = '';
$jenisPesan = '';
$namaKategori = '';
$deskripsi = '';
$kategoriEdit = null;

// Mengambil pesan dari Session
if (isset($_SESSION['pesan_kategori'])) {
    $pesan = $_SESSION['pesan_kategori'];
    $jenisPesan = $_SESSION['jenis_pesan_kategori'];

    unset($_SESSION['pesan_kategori']);
    unset($_SESSION['jenis_pesan_kategori']);
}

// Fungsi untuk menampilkan data dengan aman
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Memproses form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    // ==============================
    // TAMBAH KATEGORI
    // ==============================
    if ($aksi === 'tambah') {

        $namaKategori = trim($_POST['nama_kategori'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($namaKategori === '') {
            $pesan = 'Nama kategori wajib diisi.';
            $jenisPesan = 'error';

        } elseif (strlen($namaKategori) > 100) {
            $pesan = 'Nama kategori maksimal 100 karakter.';
            $jenisPesan = 'error';

        } else {
            try {
                $cek = $pdo->prepare(
                    "SELECT id FROM kategori
                     WHERE nama_kategori = :nama"
                );

                $cek->execute(['nama' => $namaKategori]);

                if ($cek->fetch()) {
                    $pesan = 'Nama kategori sudah terdaftar.';
                    $jenisPesan = 'error';

                } else {
                    $query = $pdo->prepare(
                        "INSERT INTO kategori (nama_kategori, deskripsi)
                         VALUES (:nama, :deskripsi)"
                    );

                    $query->execute([
                        'nama' => $namaKategori,
                        'deskripsi' => $deskripsi
                    ]);

                    $pesan = 'Kategori berhasil ditambahkan.';
                    $jenisPesan = 'success';
                }

            } catch (PDOException $e) {
                $pesan = 'Terjadi kesalahan saat menambahkan kategori.';
                $jenisPesan = 'error';
            }
        }

    // ==============================
    // EDIT KATEGORI
    // ==============================
    } elseif ($aksi === 'edit') {

        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        $namaKategori = trim($_POST['nama_kategori'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if (!$id || $id <= 0) {
            $pesan = 'Data kategori tidak valid.';
            $jenisPesan = 'error';

        } elseif ($namaKategori === '') {
            $pesan = 'Nama kategori wajib diisi.';
            $jenisPesan = 'error';

        } elseif (strlen($namaKategori) > 100) {
            $pesan = 'Nama kategori maksimal 100 karakter.';
            $jenisPesan = 'error';

        } else {
            try {
                // Memastikan kategori tersedia
                $cekData = $pdo->prepare(
                    "SELECT id FROM kategori WHERE id = :id"
                );
                $cekData->execute(['id' => $id]);

                if (!$cekData->fetch()) {
                    $pesan = 'Kategori tidak ditemukan.';
                    $jenisPesan = 'error';

                } else {
                    // Memeriksa nama kategori duplikat
                    $cekNama = $pdo->prepare(
                        "SELECT id FROM kategori
                         WHERE nama_kategori = :nama
                         AND id != :id"
                    );

                    $cekNama->execute([
                        'nama' => $namaKategori,
                        'id' => $id
                    ]);

                    if ($cekNama->fetch()) {
                        $pesan = 'Nama kategori sudah digunakan.';
                        $jenisPesan = 'error';

                    } else {
                        $update = $pdo->prepare(
                            "UPDATE kategori
                             SET nama_kategori = :nama,
                                 deskripsi = :deskripsi
                             WHERE id = :id"
                        );

                        $update->execute([
                            'nama' => $namaKategori,
                            'deskripsi' => $deskripsi,
                            'id' => $id
                        ]);

                        $pesan = 'Kategori berhasil diperbarui.';
                        $jenisPesan = 'success';
                    }
                }

            } catch (PDOException $e) {
                $pesan = 'Terjadi kesalahan saat memperbarui kategori.';
                $jenisPesan = 'error';
            }
        }

    // ==============================
    // HAPUS KATEGORI
    // ==============================
    } elseif ($aksi === 'hapus') {

        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            $pesan = 'Data kategori tidak valid.';
            $jenisPesan = 'error';

        } else {
            try {
                // Memeriksa apakah kategori masih digunakan
                $cekBarang = $pdo->prepare(
                    "SELECT COUNT(*) FROM barang
                     WHERE kategori_id = :id"
                );

                $cekBarang->execute(['id' => $id]);
                $jumlahBarang = (int) $cekBarang->fetchColumn();

                if ($jumlahBarang > 0) {
                    $pesan = 'Kategori tidak bisa dihapus karena masih digunakan oleh barang.';
                    $jenisPesan = 'error';

                } else {
                    $hapus = $pdo->prepare(
                        "DELETE FROM kategori WHERE id = :id"
                    );

                    $hapus->execute(['id' => $id]);

                    if ($hapus->rowCount() > 0) {
                        $pesan = 'Kategori berhasil dihapus.';
                        $jenisPesan = 'success';
                    } else {
                        $pesan = 'Kategori tidak ditemukan.';
                        $jenisPesan = 'error';
                    }
                }

            } catch (PDOException $e) {
                $pesan = 'Kategori gagal dihapus karena masih memiliki data terkait.';
                $jenisPesan = 'error';
            }
        }
    }

    // Menyimpan pesan sementara
    $_SESSION['pesan_kategori'] = $pesan;
    $_SESSION['jenis_pesan_kategori'] = $jenisPesan;

    // Mengarahkan kembali ke halaman kategori
    header('Location: kategori.php');
    exit;
}

// ==============================
// MENGAMBIL DATA UNTUK EDIT
// ==============================
if (isset($_GET['edit'])) {

    $idEdit = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($idEdit && $idEdit > 0) {
        $queryEdit = $pdo->prepare(
            "SELECT * FROM kategori WHERE id = :id"
        );

        $queryEdit->execute(['id' => $idEdit]);
        $kategoriEdit = $queryEdit->fetch();

        if (!$kategoriEdit) {
            $pesan = 'Kategori yang ingin diedit tidak ditemukan.';
            $jenisPesan = 'error';
        }
    }
}

// Mengambil seluruh data kategori
$queryKategori = $pdo->query(
    "SELECT * FROM kategori ORDER BY id DESC"
);

$daftarKategori = $queryKategori->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori | INVENTRA</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>

<body class="dashboard-body">

    <div class="dashboard-layout">

        <!-- Sidebar -->
        <aside class="sidebar">

            <div class="sidebar-brand">

                <div class="brand-icon">
                    <svg viewBox="0 0 48 48"
                        width="34" height="34"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg">

                        <path d="M5 20L24 8L43 20V41H5V20Z"
                            stroke="currentColor"
                            stroke-width="2.5"
                            stroke-linejoin="round"/>

                        <path d="M16 41V28H32V41"
                            stroke="currentColor"
                            stroke-width="2.5"/>

                        <path d="M13 20H21V27H13V20Z"
                            fill="currentColor"/>

                        <path d="M27 20H35V27H27V20Z"
                            fill="currentColor"/>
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

                <a href="kategori.php" class="nav-link active">
                    <span>▤</span>
                    Kategori
                </a>

                <a href="barang.php" class="nav-link">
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
                    <h1>Data Kategori</h1>
                    <p>Kelola kategori barang inventaris.</p>
                </div>

                <div class="user-info">
                    <div class="user-avatar">
                        <?= e(strtoupper(substr($_SESSION['nama'], 0, 1))) ?>
                    </div>

                    <div>
                        <strong><?= e($_SESSION['nama']) ?></strong>
                        <span>Pengguna</span>
                    </div>
                </div>

            </header>

            <!-- Form Tambah / Edit Kategori -->
            <section class="category-form-section">

                <div class="section-heading">
                    <h2>
                        <?= $kategoriEdit ? 'Edit Kategori' : 'Tambah Kategori' ?>
                    </h2>

                    <p>
                        <?= $kategoriEdit
                            ? 'Perbarui informasi kategori barang.'
                            : 'Masukkan informasi kategori barang baru.' ?>
                    </p>
                </div>

                <?php if ($pesan !== ''): ?>
                    <div class="alert <?= e($jenisPesan) ?>">
                        <?= e($pesan) ?>
                    </div>
                <?php endif; ?>

                <form action="kategori.php" method="POST" class="category-form">

                    <input
                        type="hidden"
                        name="aksi"
                        value="<?= $kategoriEdit ? 'edit' : 'tambah' ?>"
                    >

                    <?php if ($kategoriEdit): ?>
                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int) $kategoriEdit['id'] ?>"
                        >
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="nama_kategori">Nama Kategori</label>

                        <input
                            type="text"
                            id="nama_kategori"
                            name="nama_kategori"
                            placeholder="Contoh: Elektronik"
                            value="<?= e($kategoriEdit['nama_kategori'] ?? '') ?>"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>

                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            placeholder="Masukkan deskripsi kategori (opsional)"
                            rows="3"
                        ><?= e($kategoriEdit['deskripsi'] ?? '') ?></textarea>
                    </div>

                    <div class="category-form-actions">

                        <?php if ($kategoriEdit): ?>

                            <a href="kategori.php" class="category-cancel-button">
                                Batal
                            </a>

                            <button type="submit" class="btn-primary category-submit">
                                Simpan Perubahan
                            </button>

                        <?php else: ?>

                            <button type="submit" class="btn-primary category-submit">
                                Tambah Kategori
                            </button>

                        <?php endif; ?>

                    </div>

                </form>

            </section>

            <!-- Daftar Kategori -->
            <section class="history-section">

                <div class="section-heading">
                    <h2>Daftar Kategori</h2>
                    <p>Total <?= count($daftarKategori) ?> kategori terdaftar.</p>
                </div>

                <div class="table-wrapper">

                    <table class="dashboard-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Kategori</th>
                                <th>Deskripsi</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($daftarKategori) > 0): ?>

                                <?php foreach ($daftarKategori as $index => $kategori): ?>

                                    <tr>
                                        <td><?= $index + 1 ?></td>

                                        <td>
                                            <?= e($kategori['nama_kategori']) ?>
                                        </td>

                                        <td>
                                            <?= e($kategori['deskripsi'] ?? '-') ?: '-' ?>
                                        </td>

                                        <td>
                                            <?= date(
                                                'd-m-Y',
                                                strtotime($kategori['created_at'])
                                            ) ?>
                                        </td>

                                        <td>
                                            <div class="category-action-buttons">

                                                <a
                                                    href="kategori.php?edit=<?= (int) $kategori['id'] ?>"
                                                    class="category-edit-button"
                                                >
                                                    Edit
                                                </a>

                                                <form
                                                    action="kategori.php"
                                                    method="POST"
                                                    onsubmit="return confirm('Yakin ingin menghapus kategori ini?');"
                                                >
                                                    <input
                                                        type="hidden"
                                                        name="aksi"
                                                        value="hapus"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="id"
                                                        value="<?= (int) $kategori['id'] ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="category-delete-button"
                                                    >
                                                        Hapus
                                                    </button>
                                                </form>

                                            </div>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="5" class="empty-data">
                                        Belum ada kategori yang ditambahkan.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

            <footer class="dashboard-footer">
                &copy; <?= date('Y') ?> INVENTRA - Inventory Management System
            </footer>

        </main>

    </div>

</body>
</html>
