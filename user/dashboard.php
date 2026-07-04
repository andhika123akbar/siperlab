<?php
require_once '../backend/auth.php';
// Pastikan user sudah login
if (empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once '../backend/db.php';

$pageTitle   = 'Dashboard User';
$currentPage = 'dashboard';
$userId      = $_SESSION['user_id'];

// Mengambil statistik peminjaman user
$stmt = $conn->prepare("SELECT 
    COUNT(id) AS total_pinjam,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS total_pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS total_approved
    FROM loans WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

require_once '../frontend/header.php';
?>

<div class="page-title">👋 Selamat Datang, <?= htmlspecialchars($_SESSION['name'] ?? 'User') ?>!</div>
<p class="page-subtitle">Berikut adalah ringkasan aktivitas peminjaman ruanganmu.</p>

<div style="display:flex; gap:20px; flex-wrap:wrap; margin-bottom: 24px;">
    <div class="card" style="flex:1; min-width:200px; text-align:center; border-bottom: 4px solid var(--primary);">
        <div style="font-size: 32px; font-weight: bold; color: var(--primary);"><?= $stats['total_pinjam'] ?? 0 ?></div>
        <div style="color: var(--text-muted); font-size: 14px;">Total Pengajuan</div>
    </div>
    <div class="card" style="flex:1; min-width:200px; text-align:center; border-bottom: 4px solid #f59e0b;">
        <div style="font-size: 32px; font-weight: bold; color: #f59e0b;"><?= $stats['total_pending'] ?? 0 ?></div>
        <div style="color: var(--text-muted); font-size: 14px;">Menunggu Verifikasi</div>
    </div>
    <div class="card" style="flex:1; min-width:200px; text-align:center; border-bottom: 4px solid #10b981;">
        <div style="font-size: 32px; font-weight: bold; color: #10b981;"><?= $stats['total_approved'] ?? 0 ?></div>
        <div style="color: var(--text-muted); font-size: 14px;">Disetujui</div>
    </div>
</div>

<div class="card">
    <div class="card-title">🚀 Akses Cepat</div>
    <div style="display:flex; gap:12px;">
        <a href="ajukan.php" class="btn btn-primary">➕ Ajukan Peminjaman</a>
        <a href="status.php" class="btn btn-secondary">🔍 Cek Status</a>
    </div>
</div>

<?php require_once '../frontend/footer.php'; ?>