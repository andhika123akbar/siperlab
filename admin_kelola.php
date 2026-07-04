<?php
require_once 'auth.php';
requireAdmin();
require_once 'db.php';

// ==========================================
// CSRF PROTECTION (ANTI PEMBAJAKAN RUANGAN)
// ==========================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle   = 'Kelola Ruangan';
$currentPage = 'admin_kelola';

$error    = '';
$editRoom = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validasi Keamanan Token CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('<div style="text-align:center; padding:50px; font-family:sans-serif;"><h2 style="color:red;">Aksi Ditolak: Keamanan CSRF Gagal!</h2><p>Tindakan mencurigakan terdeteksi.</p><a href="admin_kelola.php">Kembali</a></div>');
    }

    $action   = $_POST['action'] ?? '';
    $name     = trim($_POST['name']     ?? '');
    $capacity = (int)($_POST['capacity'] ?? 0);
    $location = trim($_POST['location'] ?? '');

    if ($action === 'add') {
        if (!$name || !$capacity || !$location) {
            $error = 'Semua field wajib diisi.';
        } else {
            $stmt = $conn->prepare("INSERT INTO rooms (name,capacity,location) VALUES (?,?,?)");
            $stmt->bind_param("sis", $name, $capacity, $location);
            $stmt->execute();
            $stmt->close();
            $_SESSION['toast'] = '✅ Ruangan berhasil ditambahkan!';
            header('Location: admin_kelola.php');
            exit;
        }
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        if (!$name || !$capacity || !$location) {
            $error = 'Semua field wajib diisi.';
        } else {
            $stmt = $conn->prepare("UPDATE rooms SET name=?,capacity=?,location=? WHERE id=?");
            $stmt->bind_param("sisi", $name, $capacity, $location, $id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['toast'] = '✅ Ruangan berhasil diperbarui!';
            header('Location: admin_kelola.php');
            exit;
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("DELETE FROM rooms WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['toast'] = '🗑️ Ruangan berhasil dihapus.';
        header('Location: admin_kelola.php');
        exit;
    }
}

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editRoom = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$toast = $_SESSION['toast'] ?? '';
unset($_SESSION['toast']);

$rooms = $conn->query("SELECT * FROM rooms ORDER BY name")->fetch_all(MYSQLI_ASSOC);

require_once 'header.php';
?>

<?php if ($toast): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($toast) ?>'));</script>
<?php endif; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
    <div>
        <div class="page-title" style="margin-bottom:0">🗄️ Kelola Ruangan</div>
        <p class="page-subtitle" style="margin-bottom:0">Tambah, edit, atau hapus data ruangan</p>
    </div>
    <a href="?add=1" class="btn btn-primary">➕ Tambah Ruangan</a>
</div>

<?php if (isset($_GET['add']) || $editRoom): ?>
<div class="card">
    <div class="card-title"><?= $editRoom ? '✏️ Edit Ruangan' : '➕ Tambah Ruangan Baru' ?></div>
    <?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <input type="hidden" name="action" value="<?= $editRoom ? 'edit' : 'add' ?>">
        
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <?php if ($editRoom): ?>
        <input type="hidden" name="id" value="<?= $editRoom['id'] ?>">
        <?php endif; ?>
        <div class="form-row">
            <div class="form-group">
                <label>Nama Ruangan</label>
                <input type="text" name="name" placeholder="Contoh: Lab Komputer A"
                       value="<?= htmlspecialchars($editRoom['name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Kapasitas (orang)</label>
                <input type="number" name="capacity" min="1" placeholder="Contoh: 30"
                       value="<?= htmlspecialchars($editRoom['capacity'] ?? '') ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label>Lokasi</label>
            <input type="text" name="location" placeholder="Contoh: Gedung A Lt.1"
                   value="<?= htmlspecialchars($editRoom['location'] ?? '') ?>" required>
        </div>
        <div style="display:flex;gap:12px">
            <button type="submit" class="btn btn-success">💾 Simpan</button>
            <a href="admin_kelola.php" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="room-grid">
    <?php foreach ($rooms as $r): ?>
    <div class="room-card">
        <h4>🏛️ <?= htmlspecialchars($r['name']) ?></h4>
        <div class="room-meta">📍 <?= htmlspecialchars($r['location']) ?></div>
        <div class="room-meta">👥 Kapasitas: <?= $r['capacity'] ?> orang</div>
        <div style="display:flex;gap:8px;margin-top:12px">
            <a href="?edit=<?= $r['id'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
            <form method="POST" style="display:inline"
                  onsubmit="return confirm('Yakin hapus ruangan <?= addslashes($r['name']) ?>?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id"     value="<?= $r['id'] ?>">
                
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <button type="submit" class="btn btn-danger btn-sm">🗑️ Hapus</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once 'footer.php'; ?>