<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
wajib_login();

$data = $pdo->query(
    'SELECT s.kode, s.nama, k.nama_kategori, s.stok, s.stok_minimum
     FROM suku_cadang s JOIN kategori k ON k.id = s.kategori_id
     WHERE s.stok <= s.stok_minimum
     ORDER BY (s.stok - s.stok_minimum) ASC, s.nama'
)->fetchAll();

$judul = 'Laporan Stok Menipis';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Laporan Stok Menipis</h1>
    <button class="btn btn-outline-secondary d-print-none" type="button" onclick="window.print()">Cetak</button>
</div>
<p class="text-muted">Per <?= date('d/m/Y H:i') ?>, <?= count($data) ?> suku cadang berada di bawah atau sama dengan stok minimum.</p>

<div class="table-responsive">
    <table class="table table-bordered align-middle">
        <thead class="table-light">
            <tr>
                <th>Kode</th><th>Nama</th><th>Kategori</th>
                <th class="text-end">Stok</th><th class="text-end">Minimum</th><th class="text-end">Perlu Dipesan</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$data): ?>
            <tr><td colspan="6" class="text-center text-muted">Semua stok masih aman.</td></tr>
        <?php endif; ?>
        <?php foreach ($data as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['kode']) ?></td>
                <td><?= htmlspecialchars($row['nama']) ?></td>
                <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
                <td class="text-end text-danger fw-semibold"><?= (int) $row['stok'] ?></td>
                <td class="text-end"><?= (int) $row['stok_minimum'] ?></td>
                <td class="text-end"><?= (int) $row['stok_minimum'] - (int) $row['stok'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>