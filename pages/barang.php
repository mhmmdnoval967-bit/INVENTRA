<?php
session_start();

require_once '../config/koneksi.php';

// Memeriksa session login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Mengambil kata pencarian dan filter kategori
$keyword = trim($_GET['keyword'] ?? '');
$filterKategori = $_GET['kategori'] ?? '';

// Mengambil seluruh kategori untuk pilihan filter
$queryKategori = $pdo->query(
    "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC"
);

$daftarKategori = $queryKategori->fetchAll();

// Mengambil data barang berdasarkan pencarian dan filter
$sql = "
    SELECT
        barang.*,
        kategori.nama_kategori
    FROM barang
    INNER JOIN kategori
        ON barang.kategori_id = kategori.id
    WHERE 1 = 1
";

$params = [];

if ($keyword !== '') {
    $sql .= "
        AND (
            barang.kode_barang LIKE :keyword
            OR barang.nama_barang LIKE :keyword
        )
    ";

    $params['keyword'] = '%' . $keyword . '%';
}

if ($filterKategori !== '' && ctype_digit($filterKategori)) {
    $sql .= " AND barang.kategori_id = :kategori_id";
    $params['kategori_id'] = (int) $filterKategori;
}

$sql .= " ORDER BY barang.id DESC";

$queryBarang = $pdo->prepare($sql);
$queryBarang->execute($params);

$daftarBarang = $queryBarang->fetchAll();

// Menghitung ringkasan barang
$queryRingkasan = $pdo->query("
    SELECT
        COUNT(*) AS total_barang,
        COALESCE(SUM(stok), 0) AS total_stok
    FROM barang
");

$ringkasan = $queryRingkasan->fetch();

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Barang | INVENTRA</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>

<body class="dashboard-body">

    <div class="dashboard-layout">

        <!-- Sidebar -->
        <aside class="sidebar">

            <div class="sidebar-brand">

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
                    <h1>Data Barang</h1>
                    <p>Kelola seluruh barang inventaris.</p>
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

            <!-- Ringkasan Barang -->
            <section class="summary-section">

                <h2>Ringkasan Barang</h2>

                <div class="summary-grid">

                    <article class="summary-card">

                        <div class="summary-icon">▣</div>

                        <div>
                            <p>Total Jenis Barang</p>
                            <h3>
                                <?= number_format(
                                    $ringkasan['total_barang'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </h3>
                        </div>

                    </article>

                    <article class="summary-card">

                        <div class="summary-icon">▤</div>

                        <div>
                            <p>Total Stok Barang</p>
                            <h3>
                                <?= number_format(
                                    $ringkasan['total_stok'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </h3>
                        </div>

                    </article>

                </div>

            </section>

            <!-- Daftar Barang -->
            <section class="history-section">

                <div class="section-heading barang-heading">

                    <div>
                        <h2>Daftar Barang</h2>
                        <p>
                            Total <?= count($daftarBarang) ?>
                            barang ditampilkan.
                        </p>
                    </div>

                    <a href="tambah.php" class="barang-add-button">
                        + Tambah Barang
                    </a>

                </div>

                <!-- Pencarian dan Filter -->
                <form method="GET" action="" class="barang-filter">

                    <input
                        type="text"
                        name="keyword"
                        placeholder="Cari kode atau nama barang..."
                        value="<?= htmlspecialchars($keyword) ?>"
                    >

                    <select name="kategori">

                        <option value="">Semua Kategori</option>

                        <?php foreach ($daftarKategori as $kategori): ?>

                            <option
                                value="<?= $kategori['id'] ?>"
                                <?= $filterKategori == $kategori['id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($kategori['nama_kategori']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <button type="submit" class="barang-search-button">
                        Cari
                    </button>

                    <a href="barang.php" class="barang-reset-button">
                        Reset
                    </a>

                </form>

                <!-- Tabel Barang -->
                <div class="table-wrapper">

                    <table class="dashboard-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Foto</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th>Satuan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($daftarBarang) > 0): ?>

                                <?php foreach ($daftarBarang as $index => $barang): ?>

                                    <tr>

                                        <td><?= $index + 1 ?></td>

                                        <td>
                                            <?php if (!empty($barang['foto'])): ?>

                                                <img
                                                    src="../assets/uploads/<?= rawurlencode($barang['foto']) ?>"
                                                    alt="Foto barang"
                                                    class="barang-photo"
                                                >

                                            <?php else: ?>

                                                <span class="barang-no-photo">-</span>

                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($barang['kode_barang']) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($barang['nama_barang']) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($barang['nama_kategori']) ?>
                                        </td>

                                        <td>
                                            <?= number_format($barang['stok'], 0, ',', '.') ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($barang['satuan']) ?>
                                        </td>

                                        <td>
                                            <?php if ($barang['stok'] > 0): ?>

                                                <span class="barang-status tersedia">
                                                    Tersedia
                                                </span>

                                            <?php else: ?>

                                                <span class="barang-status habis">
                                                    Habis
                                                </span>

                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <div class="barang-actions">

                                                <a href="edit.php?id=<?= (int) $barang['id'] ?>">
                                                    Edit
                                                </a>

                                                <a href="hapus.php?id=<?= (int) $barang['id'] ?>">
                                                    Hapus
                                                </a>

                                            </div>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="9" class="empty-data">
                                        <?= $keyword !== '' || $filterKategori !== ''
                                            ? 'Data barang tidak ditemukan.'
                                            : 'Belum ada barang yang ditambahkan.' ?>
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
