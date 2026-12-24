<?php
session_start();

require_once '../config/koneksi.php';

// Memeriksa apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Mengambil informasi pengguna
$nama = $_SESSION['nama'];

// Menghitung jumlah barang
$queryBarang = $pdo->query(
    "SELECT COUNT(*) AS total FROM barang"
);
$totalBarang = $queryBarang->fetch()['total'];

// Menghitung jumlah kategori
$queryKategori = $pdo->query(
    "SELECT COUNT(*) AS total FROM kategori"
);
$totalKategori = $queryKategori->fetch()['total'];

// Menghitung jumlah transaksi stok
$queryTransaksi = $pdo->query(
    "SELECT COUNT(*) AS total FROM transaksi_stok"
);
$totalTransaksi = $queryTransaksi->fetch()['total'];

// Mengambil lima transaksi terbaru
$queryRiwayat = $pdo->query(
    "SELECT
        transaksi_stok.jenis,
        transaksi_stok.jumlah,
        transaksi_stok.keterangan,
        transaksi_stok.tanggal,
        barang.kode_barang,
        barang.nama_barang,
        barang.satuan,
        users.nama AS nama_pengguna
    FROM transaksi_stok
    INNER JOIN barang
        ON transaksi_stok.barang_id = barang.id
    INNER JOIN users
        ON transaksi_stok.user_id = users.id
    ORDER BY transaksi_stok.tanggal DESC
    LIMIT 5"
);

$riwayat = $queryRiwayat->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | INVENTRA</title>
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

                <a href="dashboard.php" class="nav-link active">
                    <span>▦</span>
                    Dashboard
                </a>

                <a href="kategori.php" class="nav-link">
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
                    <h1>Dashboard</h1>
                    <p>Ringkasan informasi inventaris barang.</p>
                </div>

                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($nama, 0, 1)) ?>
                    </div>

                    <div>
                        <strong><?= htmlspecialchars($nama) ?></strong>
                        <span>Pengguna</span>
                    </div>
                </div>

            </header>

            <section class="welcome-section">
                <div>
                    <h2>Selamat datang, <?= htmlspecialchars($nama) ?>!</h2>
                    <p>Kelola dan pantau data inventaris barang melalui INVENTRA.</p>
                </div>
            </section>

            <!-- Ringkasan Data -->
            <section class="summary-section">

                <h2>Ringkasan Inventaris</h2>

                <div class="summary-grid">

                    <article class="summary-card">
                        <div class="summary-icon">▣</div>
                        <div>
                            <p>Total Barang</p>
                            <h3><?= number_format($totalBarang, 0, ',', '.') ?></h3>
                        </div>
                    </article>

                    <article class="summary-card">
                        <div class="summary-icon">▤</div>
                        <div>
                            <p>Total Kategori</p>
                            <h3><?= number_format($totalKategori, 0, ',', '.') ?></h3>
                        </div>
                    </article>

                    <article class="summary-card">
                        <div class="summary-icon">⇄</div>
                        <div>
                            <p>Total Transaksi Stok</p>
                            <h3><?= number_format($totalTransaksi, 0, ',', '.') ?></h3>
                        </div>
                    </article>

                </div>

            </section>

            <!-- Riwayat Transaksi -->
            <section class="history-section">

                <div class="section-heading">
                    <div>
                        <h2>Transaksi Terbaru</h2>
                        <p>Lima transaksi stok terakhir.</p>
                    </div>
                </div>

                <div class="table-wrapper">

                    <table class="dashboard-table">

                        <thead>
                            <tr>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Jenis</th>
                                <th>Jumlah</th>
                                <th>Pengguna</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($riwayat) > 0): ?>

                                <?php foreach ($riwayat as $data): ?>

                                    <tr>
                                        <td><?= htmlspecialchars($data['kode_barang']) ?></td>

                                        <td><?= htmlspecialchars($data['nama_barang']) ?></td>

                                        <td>
                                            <span class="transaction-badge <?= htmlspecialchars($data['jenis']) ?>">
                                                <?= $data['jenis'] === 'masuk' ? 'Barang Masuk' : 'Barang Keluar' ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= number_format($data['jumlah'], 0, ',', '.') ?>
                                            <?= htmlspecialchars($data['satuan']) ?>
                                        </td>

                                        <td><?= htmlspecialchars($data['nama_pengguna']) ?></td>

                                        <td>
                                            <?= date('d-m-Y H:i', strtotime($data['tanggal'])) ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" class="empty-data">
                                        Belum ada transaksi stok.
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
