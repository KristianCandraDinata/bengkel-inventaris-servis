<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Syarat: config/database.php sudah dimuat di halaman sebelum fungsi ini dipanggil
function wajib_login(): void
{
    global $pdo;

    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    // Data sesi bisa basi (peran diubah atau akun dihapus admin lain),
    // jadi selalu cocokkan dengan database
    $stmt = $pdo->prepare('SELECT nama, role FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        // Akun sudah dihapus: akhiri sesi
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit;
    }

    if ($user['role'] !== ($_SESSION['role'] ?? '')) {
        $_SESSION['flash'] = 'Peran akun Anda telah diubah menjadi ' . $user['role'] . '.';
        $_SESSION['flash_tipe'] = 'warning';
    }
    $_SESSION['role'] = $user['role'];
    $_SESSION['nama'] = $user['nama'];
}

// Halaman yang hanya boleh dibuka oleh admin
function wajib_admin(): void
{
    wajib_login();

    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Akses ditolak</title></head>'
           . '<body style="font-family: sans-serif; padding: 2rem;">'
           . '<h1>Akses ditolak</h1><p>Halaman ini hanya untuk admin.</p>'
           . '<p><a href="dashboard.php">Kembali ke dashboard</a></p></body></html>');
    }
}