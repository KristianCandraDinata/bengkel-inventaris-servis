<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../config/database.php';
wajib_admin();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare('SELECT id, nama, username, role FROM users WHERE id = ?');
$stmt->execute([$id]);
$lama = $stmt->fetch();

if (!$id || !$lama) {
    flash_redirect('pengguna.php', 'Pengguna tidak ditemukan.', 'danger');
}

$diriSendiri = (int) $lama['id'] === (int) $_SESSION['user_id'];

$errors = [];
$input = ['nama' => $lama['nama'], 'username' => $lama['username'], 'role' => $lama['role']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input['nama']     = trim($_POST['nama'] ?? '');
    $input['username'] = trim($_POST['username'] ?? '');
    // Peran akun sendiri tidak boleh diubah, apa pun yang dikirim form
    $input['role']     = $diriSendiri ? $lama['role'] : ($_POST['role'] ?? '');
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
    if ($password !== '') {
        if (strlen($password) < 8) {
            $errors[] = 'Password baru minimal 8 karakter.';
        }
        if ($password !== $konfirmasi) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }
    }

    // Username harus unik, kecuali milik akun ini sendiri
    if (!$errors) {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?');
        $cek->execute([$input['username'], $id]);
        if ($cek->fetchColumn() > 0) {
            $errors[] = 'Username sudah dipakai pengguna lain.';
        }
    }

    if (!$errors) {
        try {
            if ($password !== '') {
                $stmt = $pdo->prepare('UPDATE users SET nama = ?, username = ?, role = ?, password = ? WHERE id = ?');
                $stmt->execute([
                    $input['nama'], $input['username'], $input['role'],
                    password_hash($password, PASSWORD_DEFAULT), $id,
                ]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET nama = ?, username = ?, role = ? WHERE id = ?');
                $stmt->execute([$input['nama'], $input['username'], $input['role'], $id]);
            }

            if ($diriSendiri) {
                $_SESSION['nama'] = $input['nama'];
            }
            flash_redirect('pengguna.php', 'Data pengguna berhasil diperbarui.');
        } catch (PDOException $e) {
            $errors[] = 'Terjadi kesalahan saat menyimpan perubahan.';
        }
    }
}

$judul = 'Ubah Pengguna';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Ubah Pengguna</h1>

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
    </div>
    <div class="mb-3">
        <label class="form-label" for="role">Peran</label>
        <select class="form-select" id="role" name="role" <?= $diriSendiri ? 'disabled' : '' ?>>
            <option value="kasir" <?= $input['role'] === 'kasir' ? 'selected' : '' ?>>Kasir</option>
            <option value="admin" <?= $input['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>
        <?php if ($diriSendiri): ?>
            <div class="form-text">Peran akun yang sedang dipakai tidak dapat diubah.</div>
        <?php endif; ?>
    </div>

    <h2 class="h6 text-muted mt-4">Ganti Password</h2>
    <p class="text-muted small">Kosongkan kalau password tidak ingin diganti.</p>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label" for="password">Password Baru</label>
            <input class="form-control" type="password" id="password" name="password" minlength="8"
                   autocomplete="new-password">
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label" for="konfirmasi">Ulangi Password Baru</label>
            <input class="form-control" type="password" id="konfirmasi" name="konfirmasi" minlength="8"
                   autocomplete="new-password">
        </div>
    </div>

    <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
    <a class="btn btn-outline-secondary" href="pengguna.php">Batal</a>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>