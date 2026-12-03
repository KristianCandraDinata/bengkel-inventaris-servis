<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Panggil di halaman yang hanya boleh diakses setelah login
function wajib_login(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

// Halaman yang hanya boleh dibuka oleh admin
function wajib_admin(): void
{
    wajib_login();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak. Halaman ini hanya untuk admin.');
    }
}