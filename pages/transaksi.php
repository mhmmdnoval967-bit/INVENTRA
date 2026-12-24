<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../config/koneksi.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$pesan = '';
$jenisPesan = '';

$daftarBarang = $pdo->query("
    SELECT id, kode_barang, nama_barang, stok, satuan
    FROM barang
    ORDER BY nama_barang ASC
")->fetchAll();

// Memproses transaksi stok
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barangId = trim($_POST['barang_id'] ?? '');
    $jenis = trim($_POST['jenis'] ?? '');
    $jumlahInput = trim($_POST['jumlah'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    $error = '';

    if (!ctype_digit($barangId) || (int) $barangId <= 0) {
        $error = 'Silakan pilih barang yang valid.';
    } elseif (!in_array($jenis, ['masuk', 'keluar'], true)) {
        $error = 'Jenis transaksi tidak valid.';
    } elseif (!ctype_digit($jumlahInput) || (int) $jumlahInput <= 0) {
        $error = 'Jumlah transaksi harus berupa angka lebih dari 0.';
    } elseif ((float) $jumlahInput > 2147483647) {
        $error = 'Jumlah transaksi terlalu besar.';
    } elseif (strlen($keterangan) > 1000) {
        $error = 'Keterangan maksimal 1000 karakter.';
    }

    if ($error !== '') {
        $_SESSION['pesan_transaksi'] = $error;
        $_SESSION['jenis_pesan_transaksi'] = 'error';
        header("Location: transaksi.php");
        exit;
    }

    $barangId = (int) $barangId;
    $jumlah = (int) $jumlahInput;
    $userId = (int) $_SESSION['user_id'];

    try {
        $pdo->beginTransaction();

        // Mengunci data barang agar stok tidak berubah bersamaan
        $stmtBarang = $pdo->prepare("
            SELECT id, stok
            FROM barang
            WHERE id = ?
            FOR UPDATE
        ");
        $stmtBarang->execute([$barangId]);
        $barang = $stmtBarang->fetch();

        if (!$barang) {
            throw new Exception('Barang tidak ditemukan.');
        }

        $stokSekarang = (int) $barang['stok'];

        if ($jenis === 'masuk') {
            if ($jumlah > 2147483647 - $stokSekarang) {
                throw new Exception('Jumlah stok melebihi batas yang diizinkan.');
            }

            $stokBaru = $stokSekarang + $jumlah;
        } else {
            if ($jumlah > $stokSekarang) {
                throw new Exception('Stok tidak mencukupi untuk transaksi keluar.');
            }

            $stokBaru = $stokSekarang - $jumlah;
        }

        // Memperbarui stok barang
        $updateStok = $pdo->prepare("
            UPDATE barang
            SET stok = ?
            WHERE id = ?
        ");
        $updateStok->execute([$stokBaru, $barangId]);

        // Menyimpan riwayat transaksi
        $insertTransaksi = $pdo->prepare("
            INSERT INTO transaksi_stok
                (barang_id, user_id, jenis, jumlah, keterangan)
            VALUES
                (?, ?, ?, ?, ?)
        ");
        $insertTransaksi->execute([
            $barangId,
            $userId,
            $jenis,
            $jumlah,
            $keterangan !== '' ? $keterangan : null
        ]);

        $pdo->commit();

        $_SESSION['pesan_transaksi'] = 'Transaksi stok berhasil disimpan.';
        $_SESSION['jenis_pesan_transaksi'] = 'success';
    
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['pesan_transaksi'] = 'Terjadi kesalahan saat menyimpan transaksi.';
        $_SESSION['jenis_pesan_transaksi'] = 'error';

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['pesan_transaksi'] = $e->getMessage();
        $_SESSION['jenis_pesan_transaksi'] = 'error';
    }

    header("Location: transaksi.php");
    exit;
}

// Mengambil pesan setelah redirect
if (isset($_SESSION['pesan_transaksi'])) {
    $pesan = $_SESSION['pesan_transaksi'];
    $jenisPesan = $_SESSION['jenis_pesan_transaksi'] ?? 'success';

    unset(
        $_SESSION['pesan_transaksi'],
        $_SESSION['jenis_pesan_transaksi']
    );
}

// Mengambil riwayat transaksi terbaru
$stmtRiwayat = $pdo->query("
    SELECT
        transaksi_stok.id,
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
    ORDER BY transaksi_stok.tanggal DESC, transaksi_stok.id DESC
    LIMIT 50
");
$riwayatTransaksi = $stmtRiwayat->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Stok - INVENTRA</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body class="dashboard-body">

<div class="dashboard-layout">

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

            <a href="kategori.php" class="nav-link">
                <span>▤</span>
                Kategori
            </a>

            <a href="barang.php" class="nav-link">
                <span>□</span>
                Data Barang
            </a>

            <a href="transaksi.php" class="nav-link active">
                <span>⇄</span>
                Transaksi Stok
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php" class="nav-link">
                <span>↪</span>
                Keluar
            </a>
        </div>

    </aside>

    <main class="dashboard-main">

        <div class="transaksi-heading">
            <div>
                <h1>Transaksi Stok</h1>
                <p>Catat setiap barang masuk dan keluar dari persediaan.</p>
            </div>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="transaksi-alert <?= e($jenisPesan) ?>">
                <?= e($pesan) ?>
            </div>
        <?php endif; ?>

        <section class="transaksi-card">

            <div class="transaksi-card-heading">
                <h2>Tambah Transaksi</h2>
                <p>Masukkan informasi transaksi stok barang.</p>
            </div>

            <?php if (count($daftarBarang) > 0): ?>

                <form method="POST" action="transaksi.php">

                    <div class="transaksi-form-grid">

                        <div class="transaksi-form-group">
                            <label for="barang_id">Pilih Barang</label>
                            <select name="barang_id" id="barang_id" required>
                                <option value="">-- Pilih Barang --</option>

                                <?php foreach ($daftarBarang as $item): ?>
                                    <option value="<?= (int) $item['id'] ?>">
                                        <?= e($item['kode_barang']) ?> -
                                        <?= e($item['nama_barang']) ?>
                                        (Stok: <?= (int) $item['stok'] ?>
                                        <?= e($item['satuan']) ?>)
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="transaksi-form-group">
                            <label for="jenis">Jenis Transaksi</label>
                            <select name="jenis" id="jenis" required>
                                <option value="">-- Pilih Jenis --</option>
                                <option value="masuk">Stok Masuk</option>
                                <option value="keluar">Stok Keluar</option>
                            </select>
                        </div>

                        <div class="transaksi-form-group">
                            <label for="jumlah">Jumlah</label>
                            <input
                                type="number"
                                name="jumlah"
                                id="jumlah"
                                min="1"
                                max="2147483647"
                                placeholder="Masukkan jumlah barang"
                                required
                            >
                        </div>

                        <div class="transaksi-form-group">
                            <label for="keterangan">Keterangan</label>
                            <input
                                type="text"
                                name="keterangan"
                                id="keterangan"
                                maxlength="1000"
                                placeholder="Contoh: Pembelian barang baru"
                            >
                        </div>

                    </div>

                    <div class="transaksi-form-actions">
                        <button type="reset" class="transaksi-reset-button">
                            Reset
                        </button>

                        <button type="submit" class="transaksi-submit-button">
                            Simpan Transaksi
                        </button>
                    </div>

                </form>

            <?php else: ?>

                <p class="transaksi-empty">
                    Belum ada data barang. Tambahkan barang terlebih dahulu
                    sebelum membuat transaksi.
                </p>

            <?php endif; ?>

        </section>

        <section class="transaksi-card transaksi-history">

            <div class="transaksi-card-heading">
                <h2>Riwayat Transaksi</h2>
                <p>Menampilkan maksimal 50 transaksi terbaru.</p>
            </div>

            <?php if (count($riwayatTransaksi) > 0): ?>

                <div class="transaksi-table-wrapper">
                    <table class="transaksi-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Tanggal</th>
                                <th>Barang</th>
                                <th>Jenis</th>
                                <th>Jumlah</th>
                                <th>Pengguna</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($riwayatTransaksi as $index => $transaksi): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <?= e(date(
                                            'd-m-Y H:i',
                                            strtotime($transaksi['tanggal'])
                                        )) ?>
                                    </td>

                                    <td>
                                        <strong><?= e($transaksi['nama_barang']) ?></strong>
                                        <small><?= e($transaksi['kode_barang']) ?></small>
                                    </td>

                                    <td>
                                        <?php if ($transaksi['jenis'] === 'masuk'): ?>
                                            <span class="transaksi-badge masuk">
                                                Stok Masuk
                                            </span>
                                        <?php else: ?>
                                            <span class="transaksi-badge keluar">
                                                Stok Keluar
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?= (int) $transaksi['jumlah'] ?>
                                        <?= e($transaksi['satuan']) ?>
                                    </td>

                                    <td><?= e($transaksi['nama_pengguna']) ?></td>

                                    <td>
                                        <?= e($transaksi['keterangan'] ?: '-') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

            <?php else: ?>

                <p class="transaksi-empty">
                    Belum ada riwayat transaksi stok.
                </p>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
