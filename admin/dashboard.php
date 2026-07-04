<?php
require_once 'auth.php';
requireAdmin();
require_once 'db.php';

$pageTitle   = 'Admin Dashboard';
$currentPage = 'admin_dashboard';

// --- DATA STATISTIK DASAR ---
$totalLoans   = $conn->query("SELECT COUNT(*) c FROM loans")->fetch_assoc()['c'];
$pendingCount = $conn->query("SELECT COUNT(*) c FROM loans WHERE status='pending'")->fetch_assoc()['c'];
$totalRooms   = $conn->query("SELECT COUNT(*) c FROM rooms")->fetch_assoc()['c'];
$totalUsers   = $conn->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'];

// --- DATA UNTUK GRAFIK (CHART.JS) ---
$chartDataQuery = $conn->query("SELECT r.name, COUNT(l.id) as total_dipinjam FROM rooms r LEFT JOIN loans l ON r.id = l.room_id GROUP BY r.id ORDER BY total_dipinjam DESC LIMIT 5");
$roomNames = []; $roomTotals = [];
while ($row = $chartDataQuery->fetch_assoc()) {
    $roomNames[] = $row['name']; $roomTotals[] = $row['total_dipinjam'];
}

// --- MACHINE LEARNING (STATISTICAL PROBABILITY) LOGIC ---
$aiQuery = $conn->query("
    SELECT r.name, COUNT(l.id) as total_req, 
           SUM(CASE WHEN l.status='approved' THEN 1 ELSE 0 END) as approved_req,
           SUM(CASE WHEN l.status='rejected' THEN 1 ELSE 0 END) as rejected_req
    FROM rooms r LEFT JOIN loans l ON r.id = l.room_id GROUP BY r.id
");
$aiAnalytics = [];
while($row = $aiQuery->fetch_assoc()){
    if($row['total_req'] > 0) {
        $prob = round(($row['approved_req'] / $row['total_req']) * 100);
        $status_ai = $prob > 70 ? 'Aman (Tingkat Persetujuan Tinggi)' : ($prob > 40 ? 'Fluktuatif (Banyak Bentrok)' : 'Sangat Sibuk (Rawan Ditolak)');
        $color_ai = $prob > 70 ? '#10b981' : ($prob > 40 ? '#f59e0b' : '#ef4444');
    } else {
        $prob = 100; $status_ai = 'Ruangan Baru (Belum ada data)'; $color_ai = '#06b6d4';
    }
    $row['prob'] = $prob; $row['ai_status'] = $status_ai; $row['color'] = $color_ai;
    $aiAnalytics[] = $row;
}

// Mengambil data pengajuan terbaru
$recentPending = $conn->query(
    "SELECT l.*, r.name AS room_name, u.name AS user_name
     FROM loans l JOIN rooms r ON l.room_id=r.id JOIN users u ON l.user_id=u.id
     WHERE l.status='pending'
     ORDER BY l.created_at DESC LIMIT 5"
)->fetch_all(MYSQLI_ASSOC);

require_once 'header.php';
?>

<div class="page-title">🏠 Admin Dashboard</div>
<p class="page-subtitle">Selamat datang, <strong><?= htmlspecialchars($_SESSION['name']) ?></strong>! Berikut adalah ringkasan sistem hari ini.</p>

<div style="margin-bottom: 24px;">
    <button onclick="exportLaporan()" class="btn btn-primary">📊 Export Laporan PDF</button>
</div>

<div class="stats-grid" style="grid-template-columns:repeat(auto-fit, minmax(200px, 1fr))">
    <div class="stat-card" style="border-top-color:#6366f1"><div class="stat-icon">📁</div><div class="stat-value"><?= $totalLoans ?></div><div class="stat-label">Total Peminjaman</div></div>
    <div class="stat-card" style="border-top-color:#f59e0b"><div class="stat-icon">⏳</div><div class="stat-value"><?= $pendingCount ?></div><div class="stat-label">Menunggu Verifikasi</div></div>
    <div class="stat-card" style="border-top-color:#06b6d4"><div class="stat-icon">🏛️</div><div class="stat-value"><?= $totalRooms ?></div><div class="stat-label">Total Ruangan</div></div>
    <div class="stat-card" style="border-top-color:#10b981"><div class="stat-icon">👥</div><div class="stat-value"><?= $totalUsers ?></div><div class="stat-label">Total Pengguna</div></div>
</div>

<div class="form-row">
    <div>
        <div class="card" style="border: 1px solid var(--primary); box-shadow: 0 0 20px var(--glow-primary);">
            <div class="card-title" style="color: var(--primary);">🧠 AI Predictive Analytics</div>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom:15px;">Sistem mempelajari probabilitas persetujuan berdasarkan riwayat data peminjaman di masa lalu.</p>
            
            <?php foreach($aiAnalytics as $ai): ?>
            <div style="margin-bottom: 16px; padding: 12px; background: rgba(255,255,255,0.03); border-radius: 12px; border-left: 4px solid <?= $ai['color'] ?>;">
                <div style="display:flex; justify-content:space-between; margin-bottom:5px;">
                    <strong style="color:#fff;"><?= htmlspecialchars($ai['name']) ?></strong>
                    <span style="color:<?= $ai['color'] ?>; font-weight:bold;"><?= $ai['prob'] ?>% Approval Rate</span>
                </div>
                <div style="font-size: 12px; color: var(--text-muted);">
                    Total Diajukan: <?= $ai['total_req'] ?> | Status Prediksi: <span style="color:<?= $ai['color'] ?>"><?= $ai['ai_status'] ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($pendingCount > 0): ?>
        <div class="alert alert-warning">
            ⚠️ Ada <strong><?= $pendingCount ?></strong> pengajuan yang menunggu verifikasi.
            <a href="admin_verifikasi.php" style="color:#fbbf24;font-weight:700; text-decoration:underline; margin-left:10px;">Verifikasi Sekarang →</a>
        </div>
        <?php else: ?>
        <div class="alert alert-success">✅ Tidak ada pengajuan yang menunggu verifikasi.</div>
        <?php endif; ?>

        <?php if (!empty($recentPending)): ?>
        <div class="card">
            <div class="card-title">⏳ Pengajuan Terbaru (Menunggu)</div>
            <table>
                <thead>
                    <tr><th>Pemohon</th><th>Ruangan</th><th>Tanggal</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($recentPending as $l): ?>
                <tr>
                    <td>👤 <?= htmlspecialchars($l['user_name']) ?></td>
                    <td>🏛️ <?= htmlspecialchars($l['room_name']) ?></td>
                    <td><?= $l['date'] ?></td>
                    <td>
                        <a href="admin_verifikasi.php" class="btn btn-warning btn-sm">Verifikasi</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div>
        <div class="card">
            <div class="card-title">📊 Statistik Penggunaan Ruangan</div>
            <canvas id="roomChart" height="250"></canvas>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById('roomChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($roomNames) ?>,
            datasets: [{
                label: 'Total Dipinjam',
                data: <?= json_encode($roomTotals) ?>,
                backgroundColor: 'rgba(6, 182, 212, 0.8)',
                borderColor: 'rgba(6, 182, 212, 1)',
                borderWidth: 1, borderRadius: 8
            }]
        },
        options: { 
            responsive: true, 
            scales: { 
                y: { beginAtZero: true, ticks: { precision: 0, color: '#cbd5e1' } },
                x: { ticks: { color: '#cbd5e1' } }
            }, 
            plugins: { legend: { display: false } } 
        }
    });
});

function exportLaporan() {
    // Tampilkan loading toast (SweetAlert2)
    Swal.fire({
        title: 'Mempersiapkan PDF...',
        text: 'Mohon tunggu sebentar',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    const element = document.querySelector('.main-content');
    html2pdf().from(element).set({
        margin: 5, 
        filename: 'Laporan_SIPERLAB_<?= date('Y-m-d') ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, backgroundColor: '#09090b', useCORS: true },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' }
    }).save().then(() => {
        Swal.fire('Berhasil!', 'Laporan PDF telah diunduh.', 'success');
    });
}
</script>

<?php require_once 'footer.php'; ?>