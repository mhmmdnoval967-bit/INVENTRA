<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../config/koneksi.php';

// Mengambil ID barang dari URL
$id = $_GET['id'] ?? '';

if (!ctype_digit((string) $id) || (int) $id <= 0) {
    header("Location: barang.php");
    exit;
}

$id = (int) $id;

// Mengambil data barang
$stmt = $pdo->prepare("
    SELECT id, kode_barang, nama_barang, foto
    FROM barang
    WHERE id = ?
");
$stmt->execute([$id]);
$barang = $stmt->fetch();

if (!$barang) {
    header("Location: barang.php");
    exit;
}

$pesan = '';
$berhasil = false;

// Proses penghapusan setelah konfirmasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['konfirmasi']) && $_POST['konfirmasi'] === 'ya') {
        try {
            $pdo->beginTransaction();

            $hapus = $pdo->prepare("
                DELETE FROM barang
                WHERE id = ?
            ");
            $hapus->execute([$id]);

            $pdo->commit();

            // Menghapus foto setelah data berhasil dihapus
            if (!empty($barang['foto'])) {
                $lokasiFoto = '../assets/uploads/' . basename($barang['foto']);

                if (is_file($lokasiFoto)) {
                    unlink($lokasiFoto);
                }
            }

            $berhasil = true;
            $pesan = "Barang berhasil dihapus.";

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $pesan = "Barang tidak dapat dihapus karena masih memiliki riwayat transaksi stok.";
        }
    } else {
        header("Location: barang.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus Barang - INVENTRA</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=3">
</head>
<body>

<div class="add-item-section">
    <div class="add-item-card">

        <div class="add-item-heading">
            <h2><?= $berhasil ? 'Penghapusan Berhasil' : 'Konfirmasi Hapus Barang' ?></h2>
            <p>
                <?= $berhasil
                    ? 'Data barang telah berhasil dihapus dari sistem.'
                    : 'Pastikan barang yang dipilih sudah benar sebelum dihapus.' ?>
            </p>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="item-alert">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if (!$berhasil): ?>

            <div class="item-form-group">
                <label>Kode Barang</label>
                <p><?= htmlspecialchars($barang['kode_barang']) ?></p>
            </div>

            <div class="item-form-group" style="margin-top: 16px;">
                <label>Nama Barang</label>
                <p><?= htmlspecialchars($barang['nama_barang']) ?></p>
            </div>

            <div class="item-form-actions" style="margin-top: 24px;">
                <a href="barang.php" class="item-cancel-button">
                    Batal
                </a>

                <form method="POST">
                    <input type="hidden" name="konfirmasi" value="ya">
                    <button type="submit" class="item-submit-button">
                        Ya, Hapus Barang
                    </button>
                </form>
            </div>

        <?php else: ?>

            <div class="item-form-actions">
                <a href="barang.php" class="item-submit-button">
                    Kembali ke Data Barang
                </a>
            </div>

        <?php endif; ?>

    </div>
</div>

</body>
</html>
