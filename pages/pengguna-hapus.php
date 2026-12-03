<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../config/database.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pengguna.php');
    exit;
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
if (!$id) {
    flash_redirect('pengguna.php', 'Permintaan tidak valid.', 'danger');
}

if ($id === (int) $_SESSION['user_id']) {
    flash_redirect('pengguna.php', 'Akun yang sedang dipakai tidak dapat dihapus.', 'danger');
}

try {
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        flash_redirect('pengguna.php', 'Pengguna tidak ditemukan.', 'danger');
    }
} catch (PDOException $e) {
    // 23000 = pelanggaran foreign key (akun ini tercatat pada data servis)
    if ($e->getCode() === '23000') {
        flash_redirect(
            'pengguna.php',
            'Pengguna tidak dapat dihapus karena sudah mencatat data servis.',
            'danger'
        );
    }
    flash_redirect('pengguna.php', 'Terjadi kesalahan saat menghapus pengguna.', 'danger');
}

flash_redirect('pengguna.php', 'Pengguna berhasil dihapus.');