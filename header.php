<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($conn)) require_once __DIR__ . '/db.php';

$currentPage = $currentPage ?? '';
$pageTitle   = $pageTitle   ?? 'SIPERLAB';

$userMenu = [
    ['href' => 'dashboard.php', 'icon' => '🏠', 'label' => 'Dashboard',         'key' => 'dashboard'],
    ['href' => 'jadwal.php',    'icon' => '📅', 'label' => 'Jadwal Ruangan',    'key' => 'jadwal'],
    ['href' => 'ajukan.php',    'icon' => '📝', 'label' => 'Ajukan Peminjaman', 'key' => 'ajukan'],
    ['href' => 'status.php',    'icon' => '📋', 'label' => 'Status Peminjaman', 'key' => 'status'],
];

$adminMenu = [
    ['href' => 'admin_dashboard.php',  'icon' => '🏠', 'label' => 'Dashboard',       'key' => 'admin_dashboard'],
    ['href' => 'admin_verifikasi.php', 'icon' => '✅', 'label' => 'Verifikasi',      'key' => 'admin_verifikasi'],
    ['href' => 'admin_kelola.php',     'icon' => '🗄️','label' => 'Kelola Ruangan',  'key' => 'admin_kelola'],
    ['href' => 'admin_scanner.php',    'icon' => '📷', 'label' => 'QR Scanner',      'key' => 'admin_scanner'],
    ['href' => 'jadwal.php',           'icon' => '📅', 'label' => 'Jadwal Ruangan',  'key' => 'jadwal'],
];

$menu = (($_SESSION['role'] ?? '') === 'admin') ? $adminMenu : $userMenu;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - SIPERLAB</title>
    <link rel="stylesheet" href="style.css?v=<?= time(); ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode"></script>
</head>
<body>
<div class="wrapper">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sb-icon">🔬</div>
            <div class="sb-title">SIPERLAB</div>
            <div class="sb-sub">Smart Lab Management</div>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($menu as $item): ?>
            <a href="<?= $item['href'] ?>" class="<?= $currentPage === $item['key'] ? 'active' : '' ?>">
                <span style="font-size: 18px;"><?= $item['icon'] ?></span> <?= $item['label'] ?>
            </a>
            <?php endforeach; ?>
            
            <button id="themeToggle" class="theme-toggle" style="margin-top: 15px; width: 100%; justify-content: center; background: transparent; border: 1px solid var(--border-color, #ccc); color: inherit; padding: 10px; border-radius: 8px; cursor: pointer; display: flex; gap: 10px; align-items: center;">
                <span id="themeIcon">🌙</span> 
                <span id="themeText">Dark Mode</span>
            </button>
            
        </nav>
        <div class="sidebar-user">
            <?php 
                $userName = urlencode($_SESSION['name'] ?? 'User'); 
                $roleColor = (($_SESSION['role'] ?? '') === 'admin') ? 'ef4444' : '6366f1';
            ?>
            <img src="https://ui-avatars.com/api/?name=<?= $userName ?>&background=<?= $roleColor ?>&color=fff&rounded=true&bold=true" 
                 alt="Avatar" 
                 style="width: 48px; height: 48px; border-radius: 50%; border: 2px solid var(--secondary); margin-bottom: 12px; box-shadow: 0 0 15px var(--glow-secondary);">
            <div class="su-name"><?= htmlspecialchars($_SESSION['name'] ?? '') ?></div>
            <a href="logout.php" class="btn-logout">🚪 Logout</a>
        </div>
    </aside>
    <main class="main-content">