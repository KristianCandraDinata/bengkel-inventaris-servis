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

// Ambil rincian beserta status servisnya (di luar transaksi hanya untuk menentukan URL kembali)
$stmt = $pdo->prepare('SELECT servis_id FROM detail_servis_suku_cadang WHERE id = ?');
$stmt->execute([$id]);
$servisId = $stmt->fetchColumn();

if ($servisId === false) {
    flash_redirect('servis.php', 'Data suku cadang pada servis tidak ditemukan.', 'danger');
}
$servisId = (int) $servisId;
$url = 'servis-detail.php?id=' . $servisId;

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT status FROM servis WHERE id = ? FOR UPDATE');
    $stmt->execute([$servisId]);
    if ($stmt->fetchColumn() === 'selesai') {
        throw new RuntimeException('Servis sudah selesai dan tidak dapat diubah.');
    }

    $stmt = $pdo->prepare(
        'SELECT suku_cadang_id, jumlah FROM detail_servis_suku_cadang WHERE id = ? FOR UPDATE'
    );
    $stmt->execute([$id]);
    $detail = $stmt->fetch();

    if (!$detail) {
        throw new RuntimeException('Data suku cadang pada servis tidak ditemukan.');
    }

    $stmt = $pdo->prepare('DELETE FROM detail_servis_suku_cadang WHERE id = ?');
    $stmt->execute([$id]);

    // Kembalikan stok
    $stmt = $pdo->prepare('UPDATE suku_cadang SET stok = stok + ? WHERE id = ?');
    $stmt->execute([$detail['jumlah'], $detail['suku_cadang_id']]);

    hitung_ulang_total($pdo, $servisId);
    $pdo->commit();
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_redirect($url, $e->getMessage(), 'danger');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_redirect($url, 'Terjadi kesalahan saat menghapus suku cadang.', 'danger');
}

flash_redirect($url, 'Suku cadang dihapus dari servis dan stok dikembalikan.');