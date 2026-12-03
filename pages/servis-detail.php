<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../config/database.php';
wajib_login();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare(
    'SELECT s.*, p.nama AS pelanggan, p.no_hp, k.plat_nomor, k.merek, k.tipe, k.tahun, u.nama AS pencatat
     FROM servis s
     JOIN kendaraan k ON k.id = s.kendaraan_id
     JOIN pelanggan p ON p.id = k.pelanggan_id
     JOIN users u ON u.id = s.user_id
     WHERE s.id = ?'
);
$stmt->execute([$id]);
$servis = $stmt->fetch();

if (!$id || !$servis) {
    flash_redirect('servis.php', 'Data servis tidak ditemukan.', 'danger');
}

$stmt = $pdo->prepare(
    'SELECT d.id, l.nama_layanan, d.biaya
     FROM detail_servis_layanan d JOIN layanan l ON l.id = d.layanan_id
     WHERE d.servis_id = ? ORDER BY d.id'
);
$stmt->execute([$id]);
$daftarLayanan = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT d.id, s.kode, s.nama, d.jumlah, d.harga_satuan
     FROM detail_servis_suku_cadang d JOIN suku_cadang s ON s.id = d.suku_cadang_id
     WHERE d.servis_id = ? ORDER BY d.id'
);
$stmt->execute([$id]);
$daftarSukuCadang = $stmt->fetchAll();

$pilihanLayanan = $pdo->query('SELECT id, nama_layanan, biaya FROM layanan ORDER BY nama_layanan')->fetchAll();

$pilihanSukuCadang = $pdo->query(
    'SELECT id, kode, nama, stok FROM suku_cadang WHERE stok > 0 ORDER BY nama'
)->fetchAll();

$terkunci = $servis['status'] === 'selesai';
$warna = ['menunggu' => 'secondary', 'dikerjakan' => 'warning', 'selesai' => 'success'];

$flash = $_SESSION['flash'] ?? '';
$flashTipe = $_SESSION['flash_tipe'] ?? 'success';
unset($_SESSION['flash'], $_SESSION['flash_tipe']);

$judul = 'Detail Servis #' . $id;
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Servis #<?= (int) $servis['id'] ?>
        <span class="badge bg-<?= $warna[$servis['status']] ?> fs-6"><?= htmlspecialchars(ucfirst($servis['status'])) ?></span>
    </h1>
    <a class="btn btn-outline-secondary" href="servis.php">Kembali</a>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flashTipe) ?>"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="mb-4">
    <?php if ($servis['status'] === 'menunggu'): ?>
        <form class="d-inline" method="post" action="servis-status.php">
            <input type="hidden" name="servis_id" value="<?= (int) $servis['id'] ?>">
            <input type="hidden" name="status_baru" value="dikerjakan">
            <button class="btn btn-warning" type="submit">Mulai Dikerjakan</button>
        </form>
    <?php elseif ($servis['status'] === 'dikerjakan'): ?>
        <form class="d-inline" method="post" action="servis-status.php"
              onsubmit="return confirm('Tandai servis ini selesai? Rincian akan dikunci.');">
            <input type="hidden" name="servis_id" value="<?= (int) $servis['id'] ?>">
            <input type="hidden" name="status_baru" value="selesai">
            <button class="btn btn-success" type="submit">Tandai Selesai</button>
        </form>
    <?php elseif ($_SESSION['role'] === 'admin'): ?>
        <form class="d-inline" method="post" action="servis-status.php"
              onsubmit="return confirm('Buka kembali servis ini untuk koreksi?');">
            <input type="hidden" name="servis_id" value="<?= (int) $servis['id'] ?>">
            <input type="hidden" name="status_baru" value="dikerjakan">
            <button class="btn btn-outline-secondary" type="submit">Buka Kembali (Admin)</button>
        </form>
    <?php endif; ?>
</div>

<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 text-muted">Pelanggan</h2>
            <p class="mb-0"><strong><?= htmlspecialchars($servis['pelanggan']) ?></strong><br>
               <?= htmlspecialchars($servis['no_hp'] ?? '-') ?></p>
        </div></div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 text-muted">Kendaraan</h2>
            <p class="mb-0"><strong><?= htmlspecialchars($servis['plat_nomor']) ?></strong><br>
               <?= htmlspecialchars(trim($servis['merek'] . ' ' . ($servis['tipe'] ?? '') . ' ' . ($servis['tahun'] ?? ''))) ?></p>
        </div></div>
    </div>
    <div class="col-12">
        <div class="card"><div class="card-body">
            <h2 class="h6 text-muted">Keluhan</h2>
            <p class="mb-1"><?= nl2br(htmlspecialchars($servis['keluhan'] ?? '-')) ?></p>
            <small class="text-muted">Masuk <?= htmlspecialchars(date('d/m/Y', strtotime($servis['tanggal_masuk']))) ?>,
                dicatat oleh <?= htmlspecialchars($servis['pencatat']) ?></small>
        </div></div>
    </div>
</div>

<h2 class="h5">Layanan yang Dikerjakan</h2>
<div class="table-responsive mb-3">
    <table class="table table-bordered align-middle">
        <thead class="table-light"><tr><th>Layanan</th><th class="text-end">Biaya</th><?php if (!$terkunci): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
        <?php if (!$daftarLayanan): ?>
            <tr><td colspan="3" class="text-center text-muted">Belum ada layanan.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftarLayanan as $d): ?>
            <tr>
                <td><?= htmlspecialchars($d['nama_layanan']) ?></td>
                <td class="text-end">Rp <?= number_format($d['biaya'], 0, ',', '.') ?></td>
                <?php if (!$terkunci): ?>
                <td>
                    <form class="d-inline" method="post" action="servis-layanan-hapus.php"
                          onsubmit="return confirm('Hapus layanan ini dari servis?');">
                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                        <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (!$terkunci): ?>
<form class="row g-2 mb-4" method="post" action="servis-layanan-tambah.php">
    <input type="hidden" name="servis_id" value="<?= (int) $servis['id'] ?>">
    <div class="col-sm-8 col-md-6">
        <select class="form-select" name="layanan_id" required>
            <option value="">-- Pilih layanan --</option>
            <?php foreach ($pilihanLayanan as $l): ?>
                <option value="<?= (int) $l['id'] ?>">
                    <?= htmlspecialchars($l['nama_layanan']) ?> (Rp <?= number_format($l['biaya'], 0, ',', '.') ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-primary" type="submit">Tambah Layanan</button></div>
</form>
<?php endif; ?>

<h2 class="h5">Suku Cadang yang Dipakai</h2>
<div class="table-responsive mb-3">
    <table class="table table-bordered align-middle">
        <thead class="table-light">
            <tr>
                <th>Kode</th><th>Nama</th><th class="text-end">Jumlah</th>
                <th class="text-end">Harga Satuan</th><th class="text-end">Subtotal</th>
                <?php if (!$terkunci): ?><th>Aksi</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (!$daftarSukuCadang): ?>
            <tr><td colspan="6" class="text-center text-muted">Belum ada suku cadang.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftarSukuCadang as $d): ?>
            <tr>
                <td><?= htmlspecialchars($d['kode']) ?></td>
                <td><?= htmlspecialchars($d['nama']) ?></td>
                <td class="text-end"><?= (int) $d['jumlah'] ?></td>
                <td class="text-end">Rp <?= number_format($d['harga_satuan'], 0, ',', '.') ?></td>
                <td class="text-end">Rp <?= number_format($d['jumlah'] * $d['harga_satuan'], 0, ',', '.') ?></td>
                <?php if (!$terkunci): ?>
                <td>
                    <form class="d-inline" method="post" action="servis-suku-cadang-hapus.php"
                          onsubmit="return confirm('Hapus suku cadang ini dari servis? Stok akan dikembalikan.');">
                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                        <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (!$terkunci): ?>
<form class="row g-2 mb-4" method="post" action="servis-suku-cadang-tambah.php">
    <input type="hidden" name="servis_id" value="<?= (int) $servis['id'] ?>">
    <div class="col-sm-7 col-md-6">
        <select class="form-select" name="suku_cadang_id" required>
            <option value="">-- Pilih suku cadang --</option>
            <?php foreach ($pilihanSukuCadang as $s): ?>
                <option value="<?= (int) $s['id'] ?>">
                    <?= htmlspecialchars($s['kode'] . ' - ' . $s['nama']) ?> (stok <?= (int) $s['stok'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-5 col-sm-2 col-md-2">
        <input class="form-control" type="number" name="jumlah" min="1" value="1" required>
    </div>
    <div class="col-auto"><button class="btn btn-primary" type="submit">Tambah Suku Cadang</button></div>
</form>
<?php endif; ?>

<div class="alert alert-dark d-flex justify-content-between">
    <strong>Total Biaya</strong>
    <strong>Rp <?= number_format($servis['total_biaya'], 0, ',', '.') ?></strong>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>