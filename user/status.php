<?php
require_once '../backend/auth.php';
if (empty($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../backend/db.php';

$pageTitle   = 'Status Peminjaman';
$currentPage = 'status';
$userId      = $_SESSION['user_id'];

$toast = $_SESSION['toast'] ?? ''; unset($_SESSION['toast']);

$query = "SELECT l.*, r.name AS room_name 
          FROM loans l 
          JOIN rooms r ON l.room_id = r.id 
          WHERE l.user_id = ? 
          ORDER BY l.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

require_once '../frontend/header.php';
?>

<?php if ($toast): ?>
<script> document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($toast) ?>')); </script>
<?php endif; ?>

<div class="page-title">⏳ Status Pengajuan Saya</div>
<p class="page-subtitle">Pantau status persetujuan dan cetak tiket QR Code untuk akses ruangan.</p>

<div class="card">
    <?php if (empty($history)): ?>
        <div style="text-align:center; padding:20px; color:var(--text-muted);">
            Anda belum memiliki riwayat pengajuan peminjaman.
        </div>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 2px solid #ddd; text-align:left;">
                        <th style="padding:10px;">Ruangan</th>
                        <th style="padding:10px;">Jadwal</th>
                        <th style="padding:10px;">Keperluan</th>
                        <th style="padding:10px;">Status</th>
                        <th style="padding:10px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $statusLabels = [
                        'pending'  => '<span style="color:#f59e0b; font-weight:bold;">⏳ Menunggu</span>',
                        'approved' => '<span style="color:#10b981; font-weight:bold;">✅ Disetujui</span>',
                        'rejected' => '<span style="color:#ef4444; font-weight:bold;">❌ Ditolak</span>'
                    ];
                    foreach ($history as $h): ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding:10px;">🏢 <?= htmlspecialchars($h['room_name']) ?></td>
                        <td style="padding:10px;">
                            <div>📅 <?= $h['date'] ?></div>
                            <div style="font-size:12px; color:gray;">⏰ <?= substr($h['start_time'],0,5) ?> - <?= substr($h['end_time'],0,5) ?></div>
                        </td>
                        <td style="padding:10px;"><?= htmlspecialchars($h['purpose']) ?></td>
                        <td style="padding:10px;"><?= $statusLabels[$h['status']] ?></td>
                        <td style="padding:10px;">
                            <?php if ($h['status'] === 'approved'): ?>
                                <a href="cetak_tiket.php?id=<?= $h['id'] ?>" target="_blank" class="btn btn-primary btn-sm" style="text-decoration:none; display:inline-block; padding:5px 10px; border-radius:4px; font-size:12px;">🖨️ Cetak Tiket QR</a>
                            <?php elseif ($h['status'] === 'rejected' && !empty($h['note'])): ?>
                                <small style="color:red;">Catatan: <?= htmlspecialchars($h['note']) ?></small>
                            <?php else: ?>
                                <span style="color:#aaa; font-size:12px;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../frontend/footer.php'; ?>