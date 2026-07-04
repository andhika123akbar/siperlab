<?php
require_once 'auth.php';
requireAdmin();
require_once 'db.php';

$pageTitle   = 'Admin Dashboard';
$currentPage = 'admin_dashboard';

$totalLoans   = $conn->query("SELECT COUNT(*) c FROM loans")->fetch_assoc()['c'];
$pendingCount = $conn->query("SELECT COUNT(*) c FROM loans WHERE status='pending'")->fetch_assoc()['c'];
$totalRooms   = $conn->query("SELECT COUNT(*) c FROM rooms")->fetch_assoc()['c'];
$totalUsers   = $conn->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'];

$recentPending = $conn->query(
    "SELECT l.*, r.name AS room_name, u.name AS user_name
     FROM loans l JOIN rooms r ON l.room_id=r.id JOIN users u ON l.user_id=u.id
     WHERE l.status='pending'
     ORDER BY l.created_at DESC LIMIT 5"
)->fetch_all(MYSQLI_ASSOC);

require_once 'header.php';
?>

<div class="page-title">🏠 Admin Dashboard</div>
<p class="page-subtitle">Selamat datang, <strong><?= htmlspecialchars($_SESSION['name']) ?></strong>! 🔧</p>

<div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
    <div class="stat-card" style="border-top-color:#3b82f6">
        <div class="stat-icon">📁</div>
        <div class="stat-value"><?= $totalLoans ?></div>
        <div class="stat-label">Total Peminjaman</div>
    </div>
    <div class="stat-card" style="border-top-color:#f59e0b">
        <div class="stat-icon">⏳</div>
        <div class="stat-value"><?= $pendingCount ?></div>
        <div class="stat-label">Menunggu Verifikasi</div>
    </div>
    <div class="stat-card" style="border-top-color:#8b5cf6">
        <div class="stat-icon">🏛️</div>
        <div class="stat-value"><?= $totalRooms ?></div>
        <div class="stat-label">Total Ruangan</div>
    </div>
    <div class="stat-card" style="border-top-color:#10b981">
        <div class="stat-icon">👥</div>
        <div class="stat-value"><?= $totalUsers ?></div>
        <div class="stat-label">Total Pengguna</div>
    </div>
</div>

<?php if ($pendingCount > 0): ?>
<div class="alert alert-warning">
    ⚠️ Ada <strong><?= $pendingCount ?></strong> pengajuan yang menunggu verifikasi.
    <a href="admin_verifikasi.php" style="color:#92400e;font-weight:700"> Verifikasi Sekarang →</a>
</div>
<?php else: ?>
<div class="alert alert-success">✅ Tidak ada pengajuan yang menunggu verifikasi.</div>
<?php endif; ?>

<?php if (!empty($recentPending)): ?>
<div class="card">
    <div class="card-title">⏳ Pengajuan Terbaru (Menunggu)</div>
    <table>
        <thead>
            <tr><th>Pemohon</th><th>Ruangan</th><th>Tanggal</th><th>Waktu</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($recentPending as $l): ?>
        <tr>
            <td>👤 <?= htmlspecialchars($l['user_name']) ?></td>
            <td>🏛️ <?= htmlspecialchars($l['room_name']) ?></td>
            <td><?= $l['date'] ?></td>
            <td><?= substr($l['start_time'],0,5) ?>–<?= substr($l['end_time'],0,5) ?></td>
            <td>
                <a href="admin_verifikasi.php" class="btn btn-warning btn-sm">✅ Verifikasi</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once 'footer.php'; ?>