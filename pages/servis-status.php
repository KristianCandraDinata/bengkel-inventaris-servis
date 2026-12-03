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
$baru     = $_POST['status_baru'] ?? '';

if (!$servisId) {
    flash_redirect('servis.php', 'Permintaan tidak valid.', 'danger');
}
$url = 'servis-detail.php?id=' . $servisId;

// Alur status yang diizinkan: dari status lama ke status baru
$alur = [
    'menunggu'   => ['dikerjakan'],
    'dikerjakan' => ['selesai'],
    'selesai'    => ['dikerjakan'],
];

$stmt = $pdo->prepare('SELECT status FROM servis WHERE id = ?');
$stmt->execute([$servisId]);
$lama = $stmt->fetchColumn();

if ($lama === false) {
    flash_redirect('servis.php', 'Data servis tidak ditemukan.', 'danger');
}
if (!in_array($baru, $alur[$lama], true)) {
    flash_redirect($url, 'Perubahan status tidak diizinkan.', 'danger');
}
if ($lama === 'selesai' && ($_SESSION['role'] ?? '') !== 'admin') {
    flash_redirect($url, 'Hanya admin yang dapat membuka kembali servis yang sudah selesai.', 'danger');
}

// Servis hanya boleh diselesaikan jika sudah ada rincian pekerjaan
if ($baru === 'selesai') {
    $stmt = $pdo->prepare(
        'SELECT (SELECT COUNT(*) FROM detail_servis_layanan WHERE servis_id = ?)
              + (SELECT COUNT(*) FROM detail_servis_suku_cadang WHERE servis_id = ?)'
    );
    $stmt->execute([$servisId, $servisId]);
    if ((int) $stmt->fetchColumn() === 0) {
        flash_redirect($url, 'Tambahkan minimal satu layanan atau suku cadang sebelum menyelesaikan servis.', 'danger');
    }
}

// WHERE status = lama: kalau status sudah berubah di tempat lain, update tidak jalan
$stmt = $pdo->prepare('UPDATE servis SET status = ? WHERE id = ? AND status = ?');
$stmt->execute([$baru, $servisId, $lama]);

if ($stmt->rowCount() === 0) {
    flash_redirect($url, 'Status servis sudah berubah. Muat ulang halaman.', 'danger');
}

if ($baru === 'selesai') {
    hitung_ulang_total($pdo, $servisId);
}

flash_redirect($url, 'Status servis diubah menjadi ' . $baru . '.');