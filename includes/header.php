<?php
// Dipanggil setelah semua logika dan redirect di halaman selesai.
$judul = $judul ?? 'Bengkel Inventaris';
$aktif = fn(string $awalan): string =>
    str_starts_with(basename($_SERVER['SCRIPT_NAME']), $awalan) ? 'active' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul) ?> | Bengkel Inventaris</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="app-body">
<nav class="navbar navbar-expand-lg navbar-dark app-nav mb-4 d-print-none">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Bengkel Inventaris</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link <?= $aktif('dashboard') ?>" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link <?= $aktif('suku-cadang') ?>" href="suku-cadang.php">Suku Cadang</a></li>
                <li class="nav-item"><a class="nav-link <?= $aktif('servis') ?>" href="servis.php">Servis</a></li>
                <li class="nav-item"><a class="nav-link <?= $aktif('laporan') ?>" href="laporan-stok.php">Laporan</a></li>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link <?= $aktif('pengguna') ?>" href="pengguna.php">Pengguna</a></li>
                <?php endif; ?>
            </ul>
            <span class="navbar-text me-3"><?= htmlspecialchars($_SESSION['nama'] ?? '') ?></span>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
        </div>
    </div>
</nav>
<main class="container">