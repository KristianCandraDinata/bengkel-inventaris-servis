<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../config/database.php';
wajib_admin();

$errors = [];
$input = ['nama' => '', 'username' => '', 'role' => 'kasir'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input['nama']     = trim($_POST['nama'] ?? '');
    $input['username'] = trim($_POST['username'] ?? '');
    $input['role']     = $_POST['role'] ?? '';
    $password          = $_POST['password'] ?? '';
    $konfirmasi        = $_POST['konfirmasi'] ?? '';

    if ($input['nama'] === '' || strlen($input['nama']) > 100) {
        $errors[] = 'Nama wajib diisi (maksimal 100 karakter).';
    }
    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $input['username'])) {
        $errors[] = 'Username 3-50 karakter, hanya huruf, angka, titik, dan garis bawah.';
    }
    if (!in_array($input['role'], ['admin', 'kasir'], true)) {
        $errors[] = 'Peran tidak valid.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $cek->execute([$input['username']]);
        if ($cek->fetchColumn() > 0) {
            $errors[] = 'Username sudah dipakai.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([
                $input['nama'], $input['username'],
                password_hash($password, PASSWORD_DEFAULT), $input['role'],
            ]);
            flash_redirect('pengguna.php', 'Pengguna ' . $input['username'] . ' berhasil ditambahkan.');
        } catch (PDOException $e) {
            $errors[] = 'Terjadi kesalahan saat menyimpan pengguna.';
        }
    }
}

$judul = 'Tambah Pengguna';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Tambah Pengguna</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" style="max-width: 520px;">
    <div class="mb-3">
        <label class="form-label" for="nama">Nama</label>
        <input class="form-control" type="text" id="nama" name="nama" maxlength="100"
               value="<?= htmlspecialchars($input['nama']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="username">Username</label>
        <input class="form-control" type="text" id="username" name="username" maxlength="50"
               value="<?= htmlspecialchars($input['username']) ?>" required autocomplete="off">
        <div class="form-text">Huruf, angka, titik, dan garis bawah. Contoh: kasir.budi</div>
    </div>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" minlength="8"
                   required autocomplete="new-password">
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label" for="konfirmasi">Ulangi Password</label>
            <input class="form-control" type="password" id="konfirmasi" name="konfirmasi" minlength="8"
                   required autocomplete="new-password">
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="role">Peran</label>
        <select class="form-select" id="role" name="role" required>
            <option value="kasir" <?= $input['role'] === 'kasir' ? 'selected' : '' ?>>Kasir</option>
            <option value="admin" <?= $input['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>
    </div>
    <button class="btn btn-primary" type="submit">Simpan Pengguna</button>
    <a class="btn btn-outline-secondary" href="pengguna.php">Batal</a>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>