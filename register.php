<?php
require_once 'auth.php';
if (isLoggedIn()) {
    header('Location: ' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php' : 'dashboard.php'));
    exit;
}
require_once 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $nim      = trim($_POST['nim'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? ''; 

    if (!$name || !$nim || !$username || !$password) {
        $error = 'Semua kolom wajib diisi.';
    } else {
        // Cek apakah Username ATAU NIM sudah dipakai orang lain
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR nim = ?");
        $stmt->bind_param("ss", $username, $nim);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Pendaftaran gagal: Username atau NIM sudah terdaftar di sistem.';
        }
        $stmt->close();

        if (!$error) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $role   = 'user';

            $stmt = $conn->prepare("INSERT INTO users (username, password, name, role, nim) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $hashed, $name, $role, $nim);
            
            if ($stmt->execute()) {
                $success = 'Akun berhasil dibuat! Silakan login menggunakan NIM dan password Anda.';
                $_POST = [];
            } else {
                $error = 'Terjadi kesalahan sistem.';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - SIPERLAB</title>
    <link rel="stylesheet" href="style.css?v=<?= time(); ?>">
</head>
<body>
<div class="login-page" style="position: relative;">

    <div style="position: absolute; top: 24px; right: 24px; z-index: 10;">
        <button id="themeToggle" class="theme-toggle" style="width: auto; padding: 8px 16px; margin: 0;">
            <span id="themeIcon">🌙</span> 
            <span id="themeText">Dark Mode</span>
        </button>
    </div>

    <div class="login-card">
        <div class="login-brand">
            <div class="lb-icon">📝</div>
            <div class="lb-title">Daftar Akun</div>
            <div class="lb-sub">Buat akun untuk peminjaman ruangan</div>
        </div>

        <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?><br>
            <a href="login.php" style="font-weight:bold;color:#065f46;">→ Login Sekarang</a></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="name" placeholder="Masukkan nama lengkap" required>
            </div>
            <div class="form-group">
                <label>NIM / NIP</label>
                <input type="text" name="nim" placeholder="Masukkan NIM atau NIP" required>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Buat username pendamping" required>
            </div>
            <div class="form-group">
                <label>Buat Password</label>
                <input type="password" name="password" placeholder="Buat password rahasia" required>
            </div>
            <button type="submit" class="btn btn-success" style="width:100%;margin-top:8px">📝 Daftar</button>
        </form>
        <div style="text-align:center; margin-top:24px; font-size:14px; color:var(--text-muted);">
            <a href="login.php" style="color: var(--primary); font-weight: 700; text-decoration: none;">Kembali ke Login</a>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const themeToggleBtn = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const themeText = document.getElementById('themeText');
        const htmlElement = document.documentElement;

        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            htmlElement.setAttribute('data-theme', 'dark');
            updateToggleUI('dark');
        }

        themeToggleBtn.addEventListener('click', () => {
            if (htmlElement.getAttribute('data-theme') === 'dark') {
                htmlElement.removeAttribute('data-theme');
                localStorage.setItem('theme', 'light');
                updateToggleUI('light');
            } else {
                htmlElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
                updateToggleUI('dark');
            }
        });

        function updateToggleUI(theme) {
            if (theme === 'dark') {
                themeIcon.textContent = '☀️';
                themeText.textContent = 'Light Mode';
            } else {
                themeIcon.textContent = '🌙';
                themeText.textContent = 'Dark Mode';
            }
        }
    });
</script>
</body>
</html>