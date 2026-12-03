<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../config/database.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: servis.php');
    exit;
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
if (!$id) {
    flash_redirect('servis.php', 'Permintaan tidak valid.', 'danger');
}

// Cari servis pemilik rincian ini beserta statusnya
$stmt = $pdo->prepare(
    'SELECT d.servis_id, s.status
     FROM detail_servis_layanan d JOIN servis s ON s.id = d.servis_id
     WHERE d.id = ?'
);
$stmt->execute([$id]);
$baris = $stmt->fetch();

if (!$baris) {
    flash_redirect('servis.php', 'Data layanan tidak ditemukan.', 'danger');
}

$servisId = (int) $baris['servis_id'];
$url = 'servis-detail.php?id=' . $servisId;

if ($baris['status'] === 'selesai') {
    flash_redirect($url, 'Servis sudah selesai dan tidak dapat diubah.', 'danger');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('DELETE FROM detail_servis_layanan WHERE id = ?');
    $stmt->execute([$id]);
    hitung_ulang_total($pdo, $servisId);
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_redirect($url, 'Terjadi kesalahan saat menghapus layanan.', 'danger');
}

flash_redirect($url, 'Layanan berhasil dihapus.');