<?php
require_once __DIR__ . '/includes/auth.php';

// Arahkan ke dashboard kalau sudah login, kalau belum ke halaman login
$tujuan = empty($_SESSION['user_id']) ? 'pages/login.php' : 'pages/dashboard.php';
header('Location: ' . $tujuan);
exit;