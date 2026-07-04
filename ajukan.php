<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php';

// ==========================================
// CSRF PROTECTION (ANTI-PEMBAJAKAN FORM)
// ==========================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle   = 'Ajukan Peminjaman';
$currentPage = 'ajukan';

$rooms = $conn->query("SELECT * FROM rooms ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$error = '';

// Reset / mulai ulang
if (isset($_GET['reset'])) {
    unset($_SESSION['loan_step'], $_SESSION['loan_data']);
    header('Location: ajukan.php');
    exit;
}

$step     = (int)($_SESSION['loan_step'] ?? 1);
$loanData = $_SESSION['loan_data'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validasi Keamanan Token CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('<div style="text-align:center; padding:50px; font-family:sans-serif;"><h2 style="color:red;">Aksi Ditolak: Keamanan CSRF Gagal!</h2><p>Formulir ini telah kadaluarsa atau diakses secara ilegal.</p><a href="ajukan.php">Kembali ke halaman pengajuan</a></div>');
    }

    $action = $_POST['action'] ?? '';

    // ── STEP 1: cek ketersediaan ──
    if ($action === 'step1') {
        $roomId    = (int)($_POST['room_id']    ?? 0);
        $date      = $_POST['date']       ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime   = $_POST['end_time']   ?? '';

        if (!$roomId || !$date || !$startTime || !$endTime) {
            $error = 'Semua field wajib diisi.';
        } elseif ($startTime >= $endTime) {
            $error = 'Jam selesai harus lebih besar dari jam mulai.';
        } else {
            $stmt = $conn->prepare(
                "SELECT id FROM loans
                 WHERE room_id=? AND date=? AND status!='rejected'
                   AND NOT (end_time <= ? OR start_time >= ?)"
            );
            $stmt->bind_param("isss", $roomId, $date, $startTime, $endTime);
            $stmt->execute();
            $conflict = $stmt->get_result()->num_rows;
            $stmt->close();

            if ($conflict > 0) {
                $error = 'ROOM_FULL';
            } else {
                $_SESSION['loan_data'] = compact('roomId','date','startTime','endTime');
                $_SESSION['loan_step'] = 2;
                header('Location: ajukan.php');
                exit;
            }
        }
    }

    // ── STEP 2: submit ──
    elseif ($action === 'step2') {
        $purpose = trim($_POST['purpose'] ?? '');
        $details = trim($_POST['details'] ?? '');

        if (!$purpose) {
            $error = 'Keperluan wajib diisi.';
            $step  = 2;
        } else {
            $d   = $_SESSION['loan_data'];
            $uid = (int)$_SESSION['user_id'];
            $stmt = $conn->prepare(
                "INSERT INTO loans (user_id,room_id,date,start_time,end_time,purpose,details,status)
                 VALUES (?,?,?,?,?,?,?,'pending')"
            );
            $stmt->bind_param("iisssss", $uid, $d['roomId'], $d['date'],
                              $d['startTime'], $d['endTime'], $purpose, $details);
            $stmt->execute();
            $stmt->close();

            unset($_SESSION['loan_step'], $_SESSION['loan_data']);
            $step = 3;
        }
    }
}

require_once 'header.php';

// ── Helper: tampilkan step indicator ──
$stepLabels = ['Pilih Ruangan & Waktu','Detail Keperluan','Selesai'];
?>

<div class="page-title">📝 Ajukan Peminjaman</div>
<p class="page-subtitle">Ikuti langkah berikut untuk mengajukan peminjaman ruangan</p>

<div class="steps">
<?php foreach ($stepLabels as $i => $lbl):
    $n = $i + 1;
    $cc = $step > $n ? 'done' : ($step === $n ? 'active' : '');
    $lc = $step > $n ? 'done' : '';
?>
    <div class="step-item">
        <div class="step-circle <?= $cc ?>"><?= ($step > $n) ? '✓' : $n ?></div>
        <div class="step-label <?= $step===$n ? 'active' : '' ?>"><?= $lbl ?></div>
    </div>
    <?php if ($i < 2): ?>
    <div class="step-line <?= $lc ?>"></div>
    <?php endif; ?>
<?php endforeach; ?>
</div>

<?php if ($step === 1): ?>
<div class="card">
    <div class="card-title">🏛️ Pilih Ruangan & Waktu</div>

    <?php if ($error === 'ROOM_FULL'): ?>
    <div class="alert alert-danger">
        <strong>❌ Peringatan: Ruangan Penuh!</strong><br>
        Ruangan sudah dibooking pada waktu tersebut. Silakan pilih waktu atau ruangan lain.
    </div>
    <?php elseif ($error): ?>
    <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="action" value="step1">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        
        <div class="form-group">
            <label>Ruangan</label>
            <select name="room_id" required>
                <option value="">-- Pilih Ruangan --</option>
                <?php foreach ($rooms as $r): ?>
                <option value="<?= $r['id'] ?>"
                    <?= (($_POST['room_id'] ?? '') == $r['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($r['name']) ?> (Kapasitas: <?= $r['capacity'] ?> orang)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="date" min="<?= date('Y-m-d') ?>"
                   value="<?= htmlspecialchars($_POST['date'] ?? '') ?>" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Jam Mulai</label>
                <input type="time" name="start_time"
                       value="<?= htmlspecialchars($_POST['start_time'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Jam Selesai</label>
                <input type="time" name="end_time"
                       value="<?= htmlspecialchars($_POST['end_time'] ?? '') ?>" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">🔍 Cek Ketersediaan →</button>
    </form>
</div>

<?php elseif ($step === 2):
    $d    = $_SESSION['loan_data'];
    $room = array_values(array_filter($rooms, fn($r) => $r['id'] == $d['roomId']))[0] ?? null;
?>
<div class="card">
    <div class="card-title">📋 Detail Keperluan</div>

    <div class="alert alert-success">
        ✅ Ruangan tersedia! &nbsp;|&nbsp;
        🏛️ <?= htmlspecialchars($room['name'] ?? '-') ?> &nbsp;|&nbsp;
        📅 <?= $d['date'] ?> &nbsp;|&nbsp;
        ⏰ <?= substr($d['startTime'],0,5) ?>–<?= substr($d['endTime'],0,5) ?>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="action" value="step2">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <div class="form-group">
            <label>Keperluan / Tujuan *</label>
            <input type="text" name="purpose" placeholder="Contoh: Praktikum Pemrograman" required>
        </div>
        <div class="form-group">
            <label>Keterangan Tambahan</label>
            <textarea name="details" rows="3" placeholder="Informasi tambahan (opsional)"></textarea>
        </div>
        <div style="display:flex;gap:12px">
            <a href="?reset=1" class="btn btn-secondary">← Kembali</a>
            <button type="submit" class="btn btn-success">📤 Submit Pengajuan</button>
        </div>
    </form>
</div>

<?php elseif ($step === 3): ?>
<div class="card" style="text-align:center;padding:48px 24px">
    <div style="font-size:64px;margin-bottom:16px">🎉</div>
    <h2 style="color:#10b981;margin-bottom:12px">Pengajuan Berhasil Dikirim!</h2>
    <p style="color:#64748b;margin-bottom:24px">
        Notifikasi telah dikirim ke Admin. Silakan tunggu konfirmasi persetujuan.
    </p>
    <a href="status.php"   class="btn btn-primary">📋 Lihat Status Peminjaman</a>
    &nbsp;
    <a href="?reset=1" class="btn btn-secondary">➕ Ajukan Lagi</a>
</div>
<?php endif; ?>

<?php require_once 'footer.php'; ?>