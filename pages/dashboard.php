<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
wajib_login();

$ringkasan = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM suku_cadang) AS total_suku,
        (SELECT COUNT(*) FROM suku_cadang WHERE stok <= stok_minimum) AS menipis,
        (SELECT COUNT(*) FROM servis WHERE status = 'menunggu') AS menunggu,
        (SELECT COUNT(*) FROM servis WHERE status = 'dikerjakan') AS dikerjakan,
        (SELECT COUNT(*) FROM servis WHERE status = 'selesai') AS selesai,
        (SELECT COALESCE(SUM(total_biaya), 0) FROM servis
          WHERE status = 'selesai' AND tanggal_masuk >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS pendapatan_bulan_ini"
)->fetch();

$menipis = $pdo->query(
    'SELECT kode, nama, stok, stok_minimum FROM suku_cadang
     WHERE stok <= stok_minimum ORDER BY (stok - stok_minimum) ASC, nama LIMIT 5'
)->fetchAll();

$judul = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3">Dashboard</h1>
<p>Selamat datang, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong> (<?= htmlspecialchars($_SESSION['role']) ?>).</p>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="text-muted small">Jenis Suku Cadang</div>
            <div class="fs-3 fw-semibold"><?= (int) $ringkasan['total_suku'] ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100 <?= $ringkasan['menipis'] > 0 ? 'border-danger' : '' ?>"><div class="card-body">
            <div class="text-muted small">Stok Menipis</div>
            <div class="fs-3 fw-semibold <?= $ringkasan['menipis'] > 0 ? 'text-danger' : '' ?>"><?= (int) $ringkasan['menipis'] ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="text-muted small">Servis Berjalan</div>
            <div class="fs-3 fw-semibold"><?= (int) $ringkasan['menunggu'] + (int) $ringkasan['dikerjakan'] ?></div>
            <div class="small text-muted"><?= (int) $ringkasan['menunggu'] ?> menunggu, <?= (int) $ringkasan['dikerjakan'] ?> dikerjakan</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="text-muted small">Servis Selesai</div>
            <div class="fs-3 fw-semibold"><?= (int) $ringkasan['selesai'] ?></div>
            <div class="small text-muted">Bulan ini: Rp <?= number_format($ringkasan['pendapatan_bulan_ini'], 0, ',', '.') ?></div>
        </div></div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h5 mb-0">Stok Menipis</h2>
    <a href="laporan-stok.php">Lihat semua</a>
</div>
<div class="table-responsive">
    <table class="table table-bordered align-middle">
        <thead class="table-light">
            <tr><th>Kode</th><th>Nama</th><th class="text-end">Stok</th><th class="text-end">Minimum</th></tr>
        </thead>
        <tbody>
        <?php if (!$menipis): ?>
            <tr><td colspan="4" class="text-center text-muted">Semua stok masih aman.</td></tr>
        <?php endif; ?>
        <?php foreach ($menipis as $m): ?>
            <tr>
                <td><?= htmlspecialchars($m['kode']) ?></td>
                <td><?= htmlspecialchars($m['nama']) ?></td>
                <td class="text-end text-danger fw-semibold"><?= (int) $m['stok'] ?></td>
                <td class="text-end"><?= (int) $m['stok_minimum'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>