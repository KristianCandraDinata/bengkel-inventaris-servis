<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
wajib_login();

$errors = [];
$input = [
    'nama_pelanggan' => '', 'no_hp' => '', 'plat_nomor' => '', 'merek' => '',
    'tipe' => '', 'tahun' => '', 'tanggal_masuk' => date('Y-m-d'), 'keluhan' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($input as $kolom => $nilai) {
        $input[$kolom] = trim($_POST[$kolom] ?? '');
    }
    // Rapikan plat nomor: huruf besar dan satu spasi antar bagian
    $input['plat_nomor'] = strtoupper(preg_replace('/\s+/', ' ', $input['plat_nomor']));

    if ($input['nama_pelanggan'] === '' || strlen($input['nama_pelanggan']) > 100) {
        $errors[] = 'Nama pelanggan wajib diisi (maksimal 100 karakter).';
    }
    if ($input['no_hp'] !== '' && !preg_match('/^[0-9]{8,15}$/', $input['no_hp'])) {
        $errors[] = 'No. HP hanya boleh berisi angka (8-15 digit).';
    }
    if ($input['plat_nomor'] === '' || strlen($input['plat_nomor']) > 15) {
        $errors[] = 'Plat nomor wajib diisi (maksimal 15 karakter).';
    }
    if ($input['merek'] === '' || strlen($input['merek']) > 50) {
        $errors[] = 'Merek wajib diisi (maksimal 50 karakter).';
    }
    if (strlen($input['tipe']) > 50) {
        $errors[] = 'Tipe maksimal 50 karakter.';
    }
    if ($input['tahun'] !== '' &&
        filter_var($input['tahun'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1980, 'max_range' => (int) date('Y') + 1]]) === false) {
        $errors[] = 'Tahun kendaraan tidak valid.';
    }
    $tgl = DateTime::createFromFormat('Y-m-d', $input['tanggal_masuk']);
    if (!$tgl || $tgl->format('Y-m-d') !== $input['tanggal_masuk']) {
        $errors[] = 'Tanggal masuk tidak valid.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Kendaraan dengan plat yang sama dipakai ulang, tidak dibuat dobel
            $cek = $pdo->prepare('SELECT id FROM kendaraan WHERE plat_nomor = ?');
            $cek->execute([$input['plat_nomor']]);
            $kendaraanId = $cek->fetchColumn();

            if (!$kendaraanId) {
                $stmt = $pdo->prepare('INSERT INTO pelanggan (nama, no_hp) VALUES (?, ?)');
                $stmt->execute([$input['nama_pelanggan'], $input['no_hp'] ?: null]);
                $pelangganId = (int) $pdo->lastInsertId();

                $stmt = $pdo->prepare(
                    'INSERT INTO kendaraan (pelanggan_id, plat_nomor, merek, tipe, tahun) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $pelangganId, $input['plat_nomor'], $input['merek'],
                    $input['tipe'] ?: null, $input['tahun'] ?: null,
                ]);
                $kendaraanId = (int) $pdo->lastInsertId();
            }

            $stmt = $pdo->prepare(
                'INSERT INTO servis (kendaraan_id, user_id, tanggal_masuk, keluhan) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$kendaraanId, $_SESSION['user_id'], $input['tanggal_masuk'], $input['keluhan'] ?: null]);

            $pdo->commit();

            $_SESSION['flash'] = 'Servis baru berhasil dicatat.';
            header('Location: servis.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Terjadi kesalahan saat menyimpan data servis.';
        }
    }
}

$judul = 'Servis Baru';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Servis Baru</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" style="max-width: 640px;">
    <h2 class="h6 text-muted">Pelanggan</h2>
    <div class="row">
        <div class="col-md-7 mb-3">
            <label class="form-label" for="nama_pelanggan">Nama Pelanggan</label>
            <input class="form-control" type="text" id="nama_pelanggan" name="nama_pelanggan" maxlength="100"
                   value="<?= htmlspecialchars($input['nama_pelanggan']) ?>" required>
        </div>
        <div class="col-md-5 mb-3">
            <label class="form-label" for="no_hp">No. HP</label>
            <input class="form-control" type="tel" id="no_hp" name="no_hp" maxlength="15"
                inputmode="numeric" pattern="[0-9]{8,15}" title="Hanya angka, 8 sampai 15 digit"
                oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                value="<?= htmlspecialchars($input['no_hp']) ?>">
        </div>
    </div>

    <h2 class="h6 text-muted">Kendaraan</h2>
    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label" for="plat_nomor">Plat Nomor</label>
            <input class="form-control" type="text" id="plat_nomor" name="plat_nomor" maxlength="15"
                   value="<?= htmlspecialchars($input['plat_nomor']) ?>" required>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label" for="merek">Merek</label>
            <input class="form-control" type="text" id="merek" name="merek" maxlength="50"
                   value="<?= htmlspecialchars($input['merek']) ?>" required>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label" for="tipe">Tipe</label>
            <input class="form-control" type="text" id="tipe" name="tipe" maxlength="50"
                   value="<?= htmlspecialchars($input['tipe']) ?>">
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label" for="tahun">Tahun</label>
            <input class="form-control" type="number" id="tahun" name="tahun" min="1980"
                   value="<?= htmlspecialchars($input['tahun']) ?>">
        </div>
    </div>

    <h2 class="h6 text-muted">Servis</h2>
    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label" for="tanggal_masuk">Tanggal Masuk</label>
            <input class="form-control" type="date" id="tanggal_masuk" name="tanggal_masuk"
                   value="<?= htmlspecialchars($input['tanggal_masuk']) ?>" required>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="keluhan">Keluhan</label>
        <textarea class="form-control" id="keluhan" name="keluhan" rows="3"><?= htmlspecialchars($input['keluhan']) ?></textarea>
    </div>

    <button class="btn btn-primary" type="submit">Simpan</button>
    <a class="btn btn-outline-secondary" href="servis.php">Batal</a>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>