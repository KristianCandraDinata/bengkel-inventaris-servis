<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, nama, password, role FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['role']    = $user['role'];
        header('Location: dashboard.php');
        exit;
    }

    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Bengkel Inventaris</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="app-body">
<div class="row g-0 login-page">

    <div class="col-12 col-lg-6 login-brand">
        <svg class="login-gear d-none d-lg-block" viewBox="0 0 240 240" aria-hidden="true">
            <circle cx="120" cy="120" r="100" stroke-width="22" stroke-dasharray="15.7 15.7"/>
            <circle cx="120" cy="120" r="88" stroke-width="2"/>
            <circle cx="120" cy="120" r="34" stroke-width="2"/>
            <circle cx="120" cy="120" r="12" stroke-width="2"/>
        </svg>
        <div class="login-brand-inner">
            <h1>Bengkel Inventaris</h1>
            <p class="login-desc">
                Pengelolaan inventaris suku cadang dan layanan servis untuk bengkel mobil.
            </p>
            <div class="login-points d-none d-md-block">
                <p>Stok suku cadang terpantau, termasuk yang mulai menipis.</p>
                <p>Servis dicatat dari kendaraan masuk sampai selesai dikerjakan.</p>
                <p>Biaya jasa dan suku cadang dihitung otomatis.</p>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6 login-form-side">
        <div class="login-form-box">
            <h2 class="h4 mb-1">Login</h2>
            <p class="text-muted mb-4">Masuk dengan akun yang diberikan admin bengkel.</p>

            <div class="card">
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label" for="username">Username</label>
                            <input class="form-control" type="text" id="username" name="username"
                                   value="<?= htmlspecialchars($username) ?>" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">Password</label>
                            <input class="form-control" type="password" id="password" name="password" required>
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Masuk</button>
                    </form>
                </div>
            </div>

            <p class="login-foot">Project UAS Pemrograman Web, Teknik Informatika</p>
        </div>
    </div>

</div>
</body>
</html>