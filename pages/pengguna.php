<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
wajib_admin();

$data = $pdo->query('SELECT id, nama, username, role, created_at FROM users ORDER BY role, nama')->fetchAll();

$flash = $_SESSION['flash'] ?? '';
$flashTipe = $_SESSION['flash_tipe'] ?? 'success';
unset($_SESSION['flash'], $_SESSION['flash_tipe']);

$judul = 'Pengguna';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Pengguna</h1>
    <a class="btn btn-primary" href="pengguna-tambah.php">+ Tambah Pengguna</a>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flashTipe) ?>"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr><th>Nama</th><th>Username</th><th>Peran</th><th>Dibuat</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($data as $u): ?>
            <?php $diriSendiri = (int) $u['id'] === (int) $_SESSION['user_id']; ?>
            <tr>
                <td>
                    <?= htmlspecialchars($u['nama']) ?>
                    <?php if ($diriSendiri): ?><span class="badge status-menunggu">Anda</span><?php endif; ?>
                </td>
                <td><?= htmlspecialchars($u['username']) ?></td>
                <td><?= htmlspecialchars(ucfirst($u['role'])) ?></td>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($u['created_at']))) ?></td>
                <td>
                    <a class="btn btn-sm btn-outline-secondary" href="pengguna-ubah.php?id=<?= (int) $u['id'] ?>">Ubah</a>
                    <?php if (!$diriSendiri): ?>
                    <form class="d-inline" method="post" action="pengguna-hapus.php"
                          onsubmit="return confirm('Hapus pengguna ini?');">
                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>