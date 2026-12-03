<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
wajib_login();

$kategori = $pdo->query('SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();
$idKategoriValid = array_map('intval', array_column($kategori, 'id'));

$errors = [];
$input = [
    'kode' => '', 'nama' => '', 'kategori_id' => '',
    'stok' => '0', 'stok_minimum' => '5', 'harga_jual' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($input as $kolom => $nilai) {
        $input[$kolom] = trim($_POST[$kolom] ?? '');
    }
    $input['kode'] = strtoupper($input['kode']);

    if ($input['kode'] === '' || strlen($input['kode']) > 30) {
        $errors[] = 'Kode wajib diisi (maksimal 30 karakter).';
    }
    if ($input['nama'] === '' || strlen($input['nama']) > 150) {
        $errors[] = 'Nama wajib diisi (maksimal 150 karakter).';
    }
    if (!in_array((int) $input['kategori_id'], $idKategoriValid, true)) {
        $errors[] = 'Kategori tidak valid.';
    }
    if (filter_var($input['stok'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
        $errors[] = 'Stok harus berupa bilangan bulat 0 atau lebih.';
    }
    if (filter_var($input['stok_minimum'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
        $errors[] = 'Stok minimum harus berupa bilangan bulat 0 atau lebih.';
    }
    if (!is_numeric($input['harga_jual']) || $input['harga_jual'] < 0) {
        $errors[] = 'Harga jual harus berupa angka 0 atau lebih.';
    }

    // Kode harus unik
    if (!$errors) {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM suku_cadang WHERE kode = ?');
        $cek->execute([$input['kode']]);
        if ($cek->fetchColumn() > 0) {
            $errors[] = 'Kode sudah dipakai suku cadang lain.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO suku_cadang (kode, nama, kategori_id, stok, stok_minimum, harga_jual)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $input['kode'], $input['nama'], (int) $input['kategori_id'],
            (int) $input['stok'], (int) $input['stok_minimum'], $input['harga_jual'],
        ]);

        $_SESSION['flash'] = 'Suku cadang berhasil ditambahkan.';
        header('Location: suku-cadang.php');
        exit;
    }
}

$judul = 'Tambah Suku Cadang';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Tambah Suku Cadang</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" style="max-width: 600px;">
    <div class="mb-3">
        <label class="form-label" for="kode">Kode</label>
        <input class="form-control" type="text" id="kode" name="kode" maxlength="30"
               value="<?= htmlspecialchars($input['kode']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="nama">Nama</label>
        <input class="form-control" type="text" id="nama" name="nama" maxlength="150"
               value="<?= htmlspecialchars($input['nama']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="kategori_id">Kategori</label>
        <select class="form-select" id="kategori_id" name="kategori_id" required>
            <option value="">-- Pilih kategori --</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= (string) $k['id'] === $input['kategori_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($k['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label" for="stok">Stok</label>
            <input class="form-control" type="number" id="stok" name="stok" min="0"
                   value="<?= htmlspecialchars($input['stok']) ?>" required>
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label" for="stok_minimum">Stok Minimum</label>
            <input class="form-control" type="number" id="stok_minimum" name="stok_minimum" min="0"
                   value="<?= htmlspecialchars($input['stok_minimum']) ?>" required>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="harga_jual">Harga Jual (Rp)</label>
        <input class="form-control" type="number" id="harga_jual" name="harga_jual" min="0" step="any"
               value="<?= htmlspecialchars($input['harga_jual']) ?>" required>
    </div>
    <button class="btn btn-primary" type="submit">Simpan</button>
    <a class="btn btn-outline-secondary" href="suku-cadang.php">Batal</a>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>