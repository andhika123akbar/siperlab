<?php
require_once 'auth.php';

if (isLoggedIn()) {
    header('Location: ' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php' : 'dashboard.php'));
    exit;
}

require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Tangkap input, bisa berupa NIM atau Username
    $identifier = trim($_POST['identifier'] ?? ''); 
    $password   = $_POST['password'] ?? '';

    if (!$identifier || !$password) {
        $error = 'NIM/Username dan password wajib diisi.';
    } else {
        // Query pintar: Cari user berdasarkan NIM ATAU Username
        $stmt = $conn->prepare("SELECT * FROM users WHERE nim = ? OR username = ?");
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Jika user ketemu dan password cocok
        if ($user && password_verify($password, $user['password'])) {
            
            // Keamanan: Acak ulang ID Sesi untuk mencegah pembajakan
            session_regenerate_id(true); 
            
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['name']     = $user['name'];
            $_SESSION['role']     = $user['role'];

            header('Location: ' . ($user['role'] === 'admin' ? 'admin_dashboard.php' : 'dashboard.php'));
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
            <div class="lb-icon">🔬</div>
            <div class="lb-title">SIPERLAB</div>
            <div class="lb-sub">Sistem Informasi Peminjaman Ruangan</div>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>NIM / Username</label>
                <input type="text" name="identifier" placeholder="Contoh: B421230012 atau admin" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Masukkan password Anda" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">🔑 Login</button>
        </form>

        <div style="text-align:center; margin-top:24px; font-size:14px; color:var(--text-muted);">
            Belum punya akun? <a href="register.php" style="color: var(--primary); font-weight:700; text-decoration: none;">Daftar di sini</a>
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