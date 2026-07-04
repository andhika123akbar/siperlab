<?php
require_once '../backend/auth.php';
if (empty($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../backend/db.php';

$pageTitle   = 'Jadwal Ruangan';
$currentPage = 'jadwal';

// Ambil data peminjaman yang berstatus 'approved'
$query = "SELECT l.date, l.start_time, l.end_time, r.name AS room_name, u.name AS user_name 
          FROM loans l 
          JOIN rooms r ON l.room_id = r.id 
          JOIN users u ON l.user_id = u.id 
          WHERE l.status = 'approved' AND l.date >= CURDATE()
          ORDER BY l.date ASC, l.start_time ASC";
$schedules = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

require_once '../frontend/header.php';
?>

<div class="page-title">📅 Jadwal Ruangan Terpakai</div>
<p class="page-subtitle">Pastikan mengecek jadwal ini sebelum mengajukan peminjaman agar tidak terjadi bentrok.</p>

<div class="card">
    <?php if (empty($schedules)): ?>
        <div style="text-align:center; padding:20px; color:var(--text-muted);">
            Belum ada jadwal ruangan yang terpakai dalam waktu dekat.
        </div>
    <?php else: ?>
        <table style="width:100%; border-collapse: collapse;">
            <thead>
                <tr style="border-bottom: 2px solid #ddd; text-align:left;">
                    <th style="padding:10px;">Tanggal</th>
                    <th style="padding:10px;">Waktu</th>
                    <th style="padding:10px;">Ruangan</th>
                    <th style="padding:10px;">Peminjam</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schedules as $s): ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding:10px;"><strong><?= htmlspecialchars($s['date']) ?></strong></td>
                    <td style="padding:10px;"><?= substr($s['start_time'], 0, 5) ?> - <?= substr($s['end_time'], 0, 5) ?></td>
                    <td style="padding:10px;">🚪 <?= htmlspecialchars($s['room_name']) ?></td>
                    <td style="padding:10px;">👤 <?= htmlspecialchars($s['user_name']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once '../frontend/footer.php'; ?>