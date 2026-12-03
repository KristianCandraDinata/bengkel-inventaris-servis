<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../config/database.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: servis.php');
    exit;
}

$servisId = filter_var($_POST['servis_id'] ?? '', FILTER_VALIDATE_INT);
$sukuId   = filter_var($_POST['suku_cadang_id'] ?? '', FILTER_VALIDATE_INT);
$jumlah   = filter_var($_POST['jumlah'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!$servisId) {
    flash_redirect('servis.php', 'Permintaan tidak valid.', 'danger');
}
$url = 'servis-detail.php?id=' . $servisId;

if (!$sukuId || !$jumlah) {
    flash_redirect($url, 'Pilih suku cadang dan isi jumlah minimal 1.', 'danger');
}

try {
    $pdo->beginTransaction();

    // Kunci baris servis agar statusnya tidak berubah selama proses
    $stmt = $pdo->prepare('SELECT status FROM servis WHERE id = ? FOR UPDATE');
    $stmt->execute([$servisId]);
    $status = $stmt->fetchColumn();

    if ($status === false) {
        throw new RuntimeException('Data servis tidak ditemukan.');
    }
    if ($status === 'selesai') {
        throw new RuntimeException('Servis sudah selesai dan tidak dapat diubah.');
    }

    // Kunci baris suku cadang agar dua pengguna tidak mengurangi stok bersamaan
    $stmt = $pdo->prepare('SELECT nama, stok, harga_jual FROM suku_cadang WHERE id = ? FOR UPDATE');
    $stmt->execute([$sukuId]);
    $suku = $stmt->fetch();

    if (!$suku) {
        throw new RuntimeException('Suku cadang tidak ditemukan.');
    }
    if ($suku['stok'] < $jumlah) {
        throw new RuntimeException('Stok ' . $suku['nama'] . ' tidak cukup (tersisa ' . (int) $suku['stok'] . ').');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO detail_servis_suku_cadang (servis_id, suku_cadang_id, jumlah, harga_satuan) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$servisId, $sukuId, $jumlah, $suku['harga_jual']]);

    $stmt = $pdo->prepare('UPDATE suku_cadang SET stok = stok - ? WHERE id = ?');
    $stmt->execute([$jumlah, $sukuId]);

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
    flash_redirect($url, 'Terjadi kesalahan saat menambah suku cadang.', 'danger');
}

flash_redirect($url, 'Suku cadang berhasil ditambahkan dan stok diperbarui.');