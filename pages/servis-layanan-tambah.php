<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../config/database.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: servis.php');
    exit;
}

$servisId  = filter_var($_POST['servis_id'] ?? '', FILTER_VALIDATE_INT);
$layananId = filter_var($_POST['layanan_id'] ?? '', FILTER_VALIDATE_INT);

if (!$servisId) {
    flash_redirect('servis.php', 'Permintaan tidak valid.', 'danger');
}
$url = 'servis-detail.php?id=' . $servisId;

$stmt = $pdo->prepare('SELECT status FROM servis WHERE id = ?');
$stmt->execute([$servisId]);
$status = $stmt->fetchColumn();

if ($status === false) {
    flash_redirect('servis.php', 'Data servis tidak ditemukan.', 'danger');
}
if ($status === 'selesai') {
    flash_redirect($url, 'Servis sudah selesai dan tidak dapat diubah.', 'danger');
}
if (!$layananId) {
    flash_redirect($url, 'Pilih layanan terlebih dahulu.', 'danger');
}

$stmt = $pdo->prepare('SELECT biaya FROM layanan WHERE id = ?');
$stmt->execute([$layananId]);
$biaya = $stmt->fetchColumn();

if ($biaya === false) {
    flash_redirect($url, 'Layanan tidak ditemukan.', 'danger');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO detail_servis_layanan (servis_id, layanan_id, biaya) VALUES (?, ?, ?)');
    $stmt->execute([$servisId, $layananId, $biaya]);
    hitung_ulang_total($pdo, $servisId);
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_redirect($url, 'Terjadi kesalahan saat menambah layanan.', 'danger');
}

flash_redirect($url, 'Layanan berhasil ditambahkan.');