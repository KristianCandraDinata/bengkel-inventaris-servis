<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
wajib_login();

function kembali(string $pesan, string $tipe): void
{
    $_SESSION['flash'] = $pesan;
    $_SESSION['flash_tipe'] = $tipe;
    header('Location: suku-cadang.php');
    exit;
}

// Hanya menerima POST; akses langsung lewat URL dialihkan
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: suku-cadang.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    kembali('Hanya admin yang dapat menghapus data.', 'danger');
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
if (!$id) {
    kembali('Permintaan tidak valid.', 'danger');
}

try {
    $stmt = $pdo->prepare('DELETE FROM suku_cadang WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        kembali('Suku cadang berhasil dihapus.', 'success');
    }
    kembali('Data suku cadang tidak ditemukan.', 'danger');
} catch (PDOException $e) {
    // 23000 = pelanggaran foreign key (sudah dipakai pada data servis)
    if ($e->getCode() === '23000') {
        kembali('Tidak dapat dihapus karena sudah dipakai pada data servis.', 'danger');
    }
    kembali('Terjadi kesalahan saat menghapus data.', 'danger');
}