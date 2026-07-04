<?php
require_once '../backend/auth.php';
if (empty($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../backend/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle   = 'Ajukan Peminjaman';
$currentPage = 'ajukan';
$error       = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('<div style="text-align:center; padding:50px;"><h2 style="color:red;">CSRF Token tidak valid!</h2><a href="ajukan.php">Kembali</a></div>');
    }

    $userId    = $_SESSION['user_id'];
    $roomId    = (int)($_POST['room_id'] ?? 0);
    $date      = $_POST['date'] ?? '';
    $startTime = $_POST['start_time'] ?? '';
    $endTime   = $_POST['end_time'] ?? '';
    $purpose   = trim($_POST['purpose'] ?? '');

    if (!$roomId || !$date || !$startTime || !$endTime || !$purpose) {
        $error = 'Semua kolom wajib diisi!';
    } else {
        $stmt = $conn->prepare("INSERT INTO loans (user_id, room_id, date, start_time, end_time, purpose, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("iissss", $userId, $roomId, $date, $startTime, $endTime, $purpose);
        if ($stmt->execute()) {
            $_SESSION['toast'] = '✅ Pengajuan berhasil dikirim! Menunggu verifikasi admin.';
            header('Location: status.php');
            exit;
        } else {
            $error = 'Terjadi kesalahan sistem. Coba lagi.';
        }
        $stmt->close();
    }
}

// Ambil daftar ruangan
$rooms = $conn->query("SELECT * FROM rooms ORDER BY name")->fetch_all(MYSQLI_ASSOC);
require_once '../frontend/header.php';
?>

<div class="page-title">📝 Ajukan Peminjaman Ruangan</div>
<p class="page-subtitle">Isi formulir di bawah ini untuk meminjam fasilitas laboratorium.</p>

<div class="card" style="max-width: 600px;">
    <?php if ($error): ?>
        <div class="alert alert-danger" style="color:red; margin-bottom:15px;">🚨 <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        
        <div class="form-group" style="margin-bottom: 15px;">
            <label style="display:block; margin-bottom:5px;">Pilih Ruangan</label>
            <select name="room_id" required style="width:100%; padding:8px; border-radius:4px; border:1px solid #ccc;">
                <option value="">-- Pilih Ruangan --</option>
                <?php foreach ($rooms as $r): ?>
                    <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?> (Kapasitas: <?= $r['capacity'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group" style="margin-bottom: 15px;">
            <label style="display:block; margin-bottom:5px;">Tanggal Peminjaman</label>
            <input type="date" name="date" required style="width:100%; padding:8px; border-radius:4px; border:1px solid #ccc;">
        </div>
        
        <div style="display:flex; gap:15px; margin-bottom: 15px;">
            <div class="form-group" style="flex:1;">
                <label style="display:block; margin-bottom:5px;">Jam Mulai</label>
                <input type="time" name="start_time" required style="width:100%; padding:8px; border-radius:4px; border:1px solid #ccc;">
            </div>
            <div class="form-group" style="flex:1;">
                <label style="display:block; margin-bottom:5px;">Jam Selesai</label>
                <input type="time" name="end_time" required style="width:100%; padding:8px; border-radius:4px; border:1px solid #ccc;">
            </div>
        </div>
        
        <div class="form-group" style="margin-bottom: 20px;">
            <label style="display:block; margin-bottom:5px;">Keperluan / Tujuan</label>
            <textarea name="purpose" rows="3" required placeholder="Contoh: Praktikum Jaringan Komputer" style="width:100%; padding:8px; border-radius:4px; border:1px solid #ccc;"></textarea>
        </div>
        
        <button type="submit" class="btn btn-primary" style="width:100%; padding:10px;">Kirim Pengajuan 🚀</button>
    </form>
</div>

<?php require_once '../frontend/footer.php'; ?>