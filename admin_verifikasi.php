<?php
require_once 'auth.php';
requireAdmin();
require_once 'db.php';

// ==========================================
// CSRF PROTECTION (ANTI-PEMBAJAKAN TOMBOL APPROVE/REJECT)
// ==========================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle   = 'Verifikasi Peminjaman';
$currentPage = 'admin_verifikasi';

// Handle POST: approve atau reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validasi Keamanan Token CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('<div style="text-align:center; padding:50px; font-family:sans-serif;"><h2 style="color:red;">Aksi Ditolak: Keamanan CSRF Gagal!</h2><p>Sesi kadaluarsa atau tindakan mencurigakan terdeteksi.</p><a href="admin_verifikasi.php">Kembali</a></div>');
    }

    $id     = (int)$_POST['id'];
    $action = $_POST['action']; // 'approve' | 'reject'
    $note   = trim($_POST['note'] ?? '');
    $status = ($action === 'approve') ? 'approved' : 'rejected';

    if ($status === 'rejected' && empty($note)) {
        $note = 'Tidak disetujui oleh admin.';
    }

    $stmt = $conn->prepare("UPDATE loans SET status=?, note=? WHERE id=?");
    $stmt->bind_param("ssi", $status, $note, $id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['toast'] = ($status === 'approved')
        ? '✅ Peminjaman berhasil disetujui!'
        : '❌ Peminjaman berhasil ditolak.';
    header('Location: admin_verifikasi.php');
    exit;
}

$toast = $_SESSION['toast'] ?? '';
unset($_SESSION['toast']);

$pending = $conn->query(
    "SELECT l.*, r.name AS room_name, u.name AS user_name
     FROM loans l JOIN rooms r ON l.room_id=r.id JOIN users u ON l.user_id=u.id
     WHERE l.status='pending' ORDER BY l.created_at ASC"
)->fetch_all(MYSQLI_ASSOC);

$history = $conn->query(
    "SELECT l.*, r.name AS room_name, u.name AS user_name
     FROM loans l JOIN rooms r ON l.room_id=r.id JOIN users u ON l.user_id=u.id
     WHERE l.status!='pending' ORDER BY l.created_at DESC LIMIT 20"
)->fetch_all(MYSQLI_ASSOC);

require_once 'header.php';
?>

<?php if ($toast): ?>
<script>
document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($toast) ?>'));
</script>
<?php endif; ?>

<div class="page-title">✅ Verifikasi Peminjaman</div>
<p class="page-subtitle">Setujui atau tolak pengajuan peminjaman ruangan</p>

<?php if (empty($pending)): ?>
<div class="card" style="text-align:center;padding:40px">
    <div style="font-size:48px;margin-bottom:12px">✅</div>
    <p style="color:#10b981;font-weight:600;font-size:16px">Semua pengajuan sudah diverifikasi!</p>
</div>
<?php else: ?>
    <?php foreach ($pending as $l): ?>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px">
            <div>
                <div style="font-weight:700;font-size:16px;color:#1e293b">
                    👤 <?= htmlspecialchars($l['user_name']) ?>
                </div>
                <div style="color:var(--text-muted);font-size:13px">
                    🏛️ <?= htmlspecialchars($l['room_name']) ?> &nbsp;|&nbsp;
                    📅 <?= $l['date'] ?> &nbsp;|&nbsp;
                    ⏰ <?= substr($l['start_time'],0,5) ?>–<?= substr($l['end_time'],0,5) ?>
                </div>
                <div style="color:var(--text-muted);font-size:13px">📌 <?= htmlspecialchars($l['purpose']) ?></div>
                <?php if ($l['details']): ?>
                <div style="color:var(--text-muted);font-size:13px">📝 <?= htmlspecialchars($l['details']) ?></div>
                <?php endif; ?>
                <div style="color:var(--text-muted);font-size:11px;margin-top:4px">
                    Diajukan: <?= $l['created_at'] ?>
                </div>
            </div>
            <span class="badge badge-pending">⏳ Menunggu</span>
        </div>
        
        <form method="POST" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
            <input type="hidden" name="id" value="<?= $l['id'] ?>">
            
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            
            <div class="form-group" style="flex:1;min-width:220px;margin:0">
                <label>Catatan untuk Pemohon (opsional)</label>
                <input type="text" name="note" placeholder="Tulis catatan...">
            </div>
            <button type="submit" name="action" value="approve" class="btn btn-success">✅ Setujui</button>
            <button type="submit" name="action" value="reject"  class="btn btn-danger">❌ Tolak</button>
        </form>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php if (!empty($history)): ?>
<div class="card" style="margin-top:28px">
    <div class="card-title">📂 Riwayat Verifikasi</div>
    <table>
        <thead>
            <tr><th>Pemohon</th><th>Ruangan</th><th>Tanggal & Waktu</th><th>Keperluan</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php
        $sl = ['approved'=>'✅ Disetujui','rejected'=>'❌ Ditolak'];
        foreach ($history as $l): ?>
        <tr>
            <td><?= htmlspecialchars($l['user_name']) ?></td>
            <td><?= htmlspecialchars($l['room_name']) ?></td>
            <td><?= $l['date'] ?> <?= substr($l['start_time'],0,5) ?>–<?= substr($l['end_time'],0,5) ?></td>
            <td><?= htmlspecialchars($l['purpose']) ?></td>
            <td><span class="badge badge-<?= $l['status'] ?>"><?= $sl[$l['status']] ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once 'footer.php'; ?>