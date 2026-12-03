<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
wajib_login();

$statusValid = ['menunggu', 'dikerjakan', 'selesai'];
$filter = $_GET['status'] ?? '';
if (!in_array($filter, $statusValid, true)) {
    $filter = '';
}

$sql = 'SELECT s.id, s.tanggal_masuk, s.status, s.total_biaya,
               p.nama AS pelanggan, k.plat_nomor, k.merek, k.tipe
        FROM servis s
        JOIN kendaraan k ON k.id = s.kendaraan_id
        JOIN pelanggan p ON p.id = k.pelanggan_id';
$params = [];
if ($filter !== '') {
    $sql .= ' WHERE s.status = ?';
    $params[] = $filter;
}
$sql .= ' ORDER BY s.tanggal_masuk DESC, s.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

$warna = ['menunggu' => 'secondary', 'dikerjakan' => 'warning', 'selesai' => 'success'];

$flash = $_SESSION['flash'] ?? '';
$flashTipe = $_SESSION['flash_tipe'] ?? 'success';
unset($_SESSION['flash'], $_SESSION['flash_tipe']);

$judul = 'Data Servis';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Data Servis</h1>
    <a class="btn btn-primary" href="servis-tambah.php">+ Servis Baru</a>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flashTipe) ?>"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<form class="row g-2 mb-3" method="get">
    <div class="col-sm-6 col-md-4">
        <select class="form-select" name="status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <?php foreach ($statusValid as $st): ?>
                <option value="<?= $st ?>" <?= $filter === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<div class="table-responsive">
    <table class="table table-bordered table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>No. Servis</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Kendaraan</th>
                <th>Status</th>
                <th class="text-end">Total Biaya</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$data): ?>
            <tr><td colspan="7" class="text-center text-muted">Belum ada data servis.</td></tr>
        <?php endif; ?>
        <?php foreach ($data as $row): ?>
            <tr>
                <td>#<?= (int) $row['id'] ?></td>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($row['tanggal_masuk']))) ?></td>
                <td><?= htmlspecialchars($row['pelanggan']) ?></td>
                <td><?= htmlspecialchars($row['plat_nomor']) ?><br>
                    <small class="text-muted"><?= htmlspecialchars(trim($row['merek'] . ' ' . $row['tipe'])) ?></small></td>
                <td><span class="badge bg-<?= $warna[$row['status']] ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></span></td>
                <td class="text-end">Rp <?= number_format($row['total_biaya'], 0, ',', '.') ?></td>
                <td><a class="btn btn-sm btn-primary" href="servis-detail.php?id=<?= (int) $row['id'] ?>">Detail</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>