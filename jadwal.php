<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php';

$pageTitle   = 'Jadwal Ruangan';
$currentPage = 'jadwal';

$selDate = $_GET['date'] ?? date('Y-m-d');
$rooms   = $conn->query("SELECT * FROM rooms ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare(
    "SELECT l.*, r.name AS room_name, u.name AS user_name
     FROM loans l
     JOIN rooms r ON l.room_id = r.id
     JOIN users u ON l.user_id = u.id
     WHERE l.date = ? AND l.status != 'rejected'
     ORDER BY l.start_time"
);
$stmt->bind_param("s", $selDate);
$stmt->execute();
$dayLoans = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$byRoom = [];
foreach ($dayLoans as $l) {
    $byRoom[$l['room_id']][] = $l;
}

require_once 'header.php';
?>

<div class="page-title">📅 Jadwal Ruangan</div>
<p class="page-subtitle">Cek ketersediaan ruangan per tanggal</p>

<div class="card" style="max-width:320px;margin-bottom:24px">
    <form method="GET" style="display:flex;gap:10px;align-items:flex-end">
        <div class="form-group" style="flex:1;margin:0">
            <label>Pilih Tanggal</label>
            <input type="date" name="date" value="<?= $selDate ?>">
        </div>
        <button type="submit" class="btn btn-primary">🔍</button>
    </form>
</div>

<div class="room-grid">
    <?php foreach ($rooms as $room): ?>
    <div class="room-card">
        <h4>🏛️ <?= htmlspecialchars($room['name']) ?></h4>
        <div class="room-meta">
            📍 <?= htmlspecialchars($room['location']) ?> &nbsp;|&nbsp; 👥 <?= $room['capacity'] ?> orang
        </div>
        <?php if (empty($byRoom[$room['id']])): ?>
            <div class="room-free">✅ Tersedia / Kosong</div>
        <?php else: ?>
            <?php foreach ($byRoom[$room['id']] as $b): ?>
            <div class="booking-item">
                ⏰ <?= substr($b['start_time'],0,5) ?>–<?= substr($b['end_time'],0,5) ?>
                | <?= htmlspecialchars($b['purpose']) ?><br>
                <small>👤 <?= htmlspecialchars($b['user_name']) ?></small>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once 'footer.php'; ?>