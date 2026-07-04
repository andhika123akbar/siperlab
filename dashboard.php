<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php';

$pageTitle   = 'Dashboard';
$currentPage = 'dashboard';
$uid = (int)$_SESSION['user_id'];

$total    = $conn->query("SELECT COUNT(*) c FROM loans WHERE user_id=$uid")->fetch_assoc()['c'];
$approved = $conn->query("SELECT COUNT(*) c FROM loans WHERE user_id=$uid AND status='approved'")->fetch_assoc()['c'];
$pending  = $conn->query("SELECT COUNT(*) c FROM loans WHERE user_id=$uid AND status='pending'")->fetch_assoc()['c'];

$stmt = $conn->prepare(
    "SELECT l.*, r.name AS room_name
     FROM loans l JOIN rooms r ON l.room_id = r.id
     WHERE l.user_id = ?
     ORDER BY l.created_at DESC LIMIT 5"
);
$stmt->bind_param("i", $uid);
$stmt->execute();
$recent = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

require_once 'header.php';
?>

<div class="page-title">🏠 Dashboard</div>
<p class="page-subtitle">Selamat datang, <strong><?= htmlspecialchars($_SESSION['name']) ?></strong>! 👋</p>

<div class="stats-grid">
    <div class="stat-card" style="border-top-color:#3b82f6">
        <div class="stat-icon">📁</div>
        <div class="stat-value"><?= $total ?></div>
        <div class="stat-label">Total Peminjaman</div>
    </div>
    <div class="stat-card" style="border-top-color:#10b981">
        <div class="stat-icon">✅</div>
        <div class="stat-value"><?= $approved ?></div>
        <div class="stat-label">Disetujui</div>
    </div>
    <div class="stat-card" style="border-top-color:#f59e0b">
        <div class="stat-icon">⏳</div>
        <div class="stat-value"><?= $pending ?></div>
        <div class="stat-label">Menunggu</div>
    </div>
</div>

<div class="card">
    <div class="card-title">📋 Peminjaman Terakhir</div>
    <?php if (empty($recent)): ?>
    <p style="color:#94a3b8">Belum ada peminjaman. <a href="ajukan.php">Ajukan sekarang →</a></p>
    <?php else: ?>
    <table>
        <thead>
            <tr><th>Ruangan</th><th>Tanggal</th><th>Waktu</th><th>Keperluan</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php
        $statusLabel = ['pending'=>'⏳ Menunggu','approved'=>'✅ Disetujui','rejected'=>'❌ Ditolak'];
        foreach ($recent as $l): ?>
        <tr>
            <td>🏛️ <?= htmlspecialchars($l['room_name']) ?></td>
            <td><?= $l['date'] ?></td>
            <td><?= substr($l['start_time'],0,5) ?>–<?= substr($l['end_time'],0,5) ?></td>
            <td><?= htmlspecialchars($l['purpose']) ?></td>
            <td><span class="badge badge-<?= $l['status'] ?>"><?= $statusLabel[$l['status']] ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>