<?php
require_once 'backend/config.php';
require_once 'backend/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . (($_SESSION['role'] ?? '') === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit;
}
require_once 'backend/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? ''); 
    $password   = $_POST['password'] ?? '';

    if (!$identifier || !$password) {
        $error = 'NIM/Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE nim = ? OR username = ?");
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true); 
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['name']     = $user['name'];
            $_SESSION['role']     = $user['role'];

            header('Location: ' . BASE_URL . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
            exit;
        } else {
            $error = 'NIM/Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIPERLAB</title>
    <link rel="stylesheet" href="frontend/style.css?v=<?= time(); ?>">
</head>
<body>
<div class="login-page" style="position: relative;">
    <div style="position: absolute; top: 24px; right: 24px; z-index: 10;">
        <button id="themeToggle" class="theme-toggle" style="width: auto; padding: 8px 16px; margin: 0;">
            <span id="themeIcon">🌙</span> <span id="themeText">Dark Mode</span>
        </button>
    </div>
    <div class="login-card">
        <div class="login-brand">
            <div class="lb-icon">🔬</div>
            <div class="lb-title">SIPERLAB</div>
            <div class="lb-sub">Sistem Informasi Peminjaman Ruangan</div>
        </div>
        <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-group"><label>NIM / Username</label><input type="text" name="identifier" required></div>
            <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
            <button type="submit" class="btn btn-primary" style="width:100%;">🔑 Login</button>
        </form>
        <div style="text-align:center; margin-top:24px; font-size:14px; color:var(--text-muted);">
            Belum punya akun? <a href="register.php" style="color: var(--primary); font-weight:700; text-decoration: none;">Daftar di sini</a>
        </div>
    </div>
</div>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const tBtn = document.getElementById('themeToggle'), tIco = document.getElementById('themeIcon'), tTxt = document.getElementById('themeText'), html = document.documentElement;
        if (localStorage.getItem('theme') === 'dark') { html.setAttribute('data-theme', 'dark'); updateUI('dark'); }
        tBtn.addEventListener('click', () => {
            if (html.getAttribute('data-theme') === 'dark') { html.removeAttribute('data-theme'); localStorage.setItem('theme', 'light'); updateUI('light'); } 
            else { html.setAttribute('data-theme', 'dark'); localStorage.setItem('theme', 'dark'); updateUI('dark'); }
        });
        function updateUI(t) { tIco.textContent = t === 'dark' ? '☀️' : '🌙'; tTxt.textContent = t === 'dark' ? 'Light Mode' : 'Dark Mode'; }
    });
</script>
</body>
</html>