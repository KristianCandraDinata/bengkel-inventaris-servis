<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
wajib_login();

$cari = trim($_GET['cari'] ?? '');

$sql = 'SELECT s.id, s.kode, s.nama, k.nama_kategori, s.stok, s.stok_minimum, s.harga_jual
        FROM suku_cadang s
        JOIN kategori k ON k.id = s.kategori_id';
$params = [];

if ($cari !== '') {
    $sql .= ' WHERE s.kode LIKE ? OR s.nama LIKE ?';
    $params = ["%$cari%", "%$cari%"];
}
$sql .= ' ORDER BY s.nama';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

// Pesan sekali tampil (diisi oleh halaman tambah, ubah, dan hapus)
$flash = $_SESSION['flash'] ?? '';
$flashTipe = $_SESSION['flash_tipe'] ?? 'success';
unset($_SESSION['flash'], $_SESSION['flash_tipe']);

$judul = 'Data Suku Cadang';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Data Suku Cadang</h1>
    <a class="btn btn-primary" href="suku-cadang-tambah.php">+ Tambah</a>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flashTipe) ?>"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<form class="row g-2 mb-3" method="get">
    <div class="col-sm-8 col-md-6">
        <input class="form-control" type="text" name="cari" placeholder="Cari kode atau nama"
               value="<?= htmlspecialchars($cari) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary" type="submit">Cari</button>
    </div>
</form>

<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Kategori</th>
                <th class="text-end">Stok</th>
                <th class="text-end">Harga Jual</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$data): ?>
            <tr><td colspan="6" class="text-center text-muted">Belum ada data suku cadang.</td></tr>
        <?php endif; ?>
        <?php foreach ($data as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['kode']) ?></td>
                <td><?= htmlspecialchars($row['nama']) ?></td>
                <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
                <td class="text-end">
                    <?= (int) $row['stok'] ?>
                    <?php if ($row['stok'] <= $row['stok_minimum']): ?>
                        <span class="badge badge-menipis">Menipis</span>
                    <?php endif; ?>
                </td>
                <td class="text-end">Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?></td>
                <td>
                    <a class="btn btn-sm btn-outline-secondary" href="suku-cadang-ubah.php?id=<?= (int) $row['id'] ?>">Ubah</a>
                    <form class="d-inline" method="post" action="suku-cadang-hapus.php"
                        onsubmit="return confirm('Yakin ingin menghapus suku cadang ini?');">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>