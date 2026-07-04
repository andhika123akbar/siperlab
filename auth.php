<?php
// ==========================================
// PENGAMANAN SESI (SESSION HARDENING)
// ==========================================
// Mencegah hacker mencuri data login lewat script jahat (XSS)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
// ini_set('session.cookie_secure', 1); // Buka komen ini nanti kalau web lu udah pakai HTTPS/SSL

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==========================================
// SETTING ZONA WAKTU GLOBAL (SANGAT PENTING!)
// ==========================================
// Memastikan semua fungsi tanggal dan jam mengikuti waktu Indonesia
date_default_timezone_set('Asia/Jakarta');

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(string $redirect = 'login.php'): void {
    if (!isLoggedIn()) {
        header("Location: $redirect");
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}
?>