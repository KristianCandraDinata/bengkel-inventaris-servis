<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_login();

$judul = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3">Dashboard</h1>
<p>Selamat datang, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong> (<?= htmlspecialchars($_SESSION['role']) ?>).</p>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>