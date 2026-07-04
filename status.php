<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php';

$pageTitle   = 'Status Peminjaman';
$currentPage = 'status';
$uid = (int)$_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT l.*, r.name AS room_name
     FROM loans l JOIN rooms r ON l.room_id = r.id
     WHERE l.user_id = ?
     ORDER BY l.created_at DESC"
);
$stmt->bind_param("i", $uid);
$stmt->execute();
$loans = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$statusLabel = ['pending'=>'⏳ Menunggu','approved'=>'✅ Disetujui','rejected'=>'❌ Ditolak'];
$statusBorder= ['pending'=>'#f59e0b','approved'=>'#10b981','rejected'=>'#ef4444'];

require_once 'header.php';
?>

<div class="page-title">📋 Status Peminjaman Saya</div>
<p class="page-subtitle">Riwayat dan status semua pengajuan peminjaman Anda</p>

<?php if (empty($loans)): ?>
<div class="card" style="text-align:center;padding:40px">
    <div style="font-size:48px;margin-bottom:12px">📭</div>
    <p style="color:var(--text-muted);margin-bottom:16px">Belum ada pengajuan peminjaman.</p>
    <a href="ajukan.php" class="btn btn-primary">➕ Ajukan Sekarang</a>
</div>
<?php else: ?>
    <?php foreach ($loans as $l): ?>
    <div class="card" style="border-left:5px solid <?= $statusBorder[$l['status']] ?>">
        <div style="display:flex;justify-content:space-between;align-items:flex-start; flex-wrap:wrap; gap:15px;">
            <div>
                <div style="font-weight:800;font-size:18px;color:#fff">
                    🏛️ <?= htmlspecialchars($l['room_name']) ?>
                </div>
                <div style="color:var(--text-muted);font-size:14px;margin-top:6px">
                    📅 <?= $l['date'] ?> &nbsp;|&nbsp;
                    ⏰ <?= substr($l['start_time'],0,5) ?>–<?= substr($l['end_time'],0,5) ?>
                </div>
                <div style="color:var(--secondary);font-size:14px;font-weight:600;margin-top:4px">
                    📌 <?= htmlspecialchars($l['purpose']) ?>
                </div>
                <?php if ($l['note']): ?>
                <div style="color:#ef4444;font-size:13px;margin-top:6px">
                    💬 <?= htmlspecialchars($l['note']) ?>
                </div>
                <?php endif; ?>
                <div style="color:var(--text-muted);font-size:12px;margin-top:8px">
                    Diajukan: <?= $l['created_at'] ?>
                </div>
            </div>
            
            <div style="text-align:right">
                <span class="badge badge-<?= $l['status'] ?>"><?= $statusLabel[$l['status']] ?></span>
                
                <?php if($l['status'] === 'approved'): ?>
                    <div style="margin-top:15px">
                        <a href="cetak_tiket.php?id=<?= $l['id'] ?>" class="btn btn-primary btn-sm">🎟️ Cetak Tiket</a>
                    </div>
                <?php endif; ?>
                
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once 'footer.php'; ?>