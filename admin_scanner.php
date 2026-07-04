<?php
require_once 'auth.php';
requireAdmin();
require_once 'header.php';
?>

<div class="page-title">📷 Live Monitoring ESP32</div>
<p class="page-subtitle">Pantau aktivitas palang otomatis dan riwayat scan QR Code secara real-time</p>

<div class="card" style="border-top: 4px solid var(--secondary);">
    <div class="card-title" style="display:flex; justify-content:space-between;">
        <span>🔄 Riwayat Aktivitas Perangkat</span>
        <span style="font-size: 13px; font-weight:normal; color:#10b981;">🟢 Sistem Online</span>
    </div>
    
    <div id="history-container" style="overflow-x: auto;">
        <div style="text-align:center; padding: 40px; color:var(--text-muted);">
            <div style="font-size:30px; margin-bottom:10px;">📡</div>
            Mencari koneksi ke ESP32...
        </div>
    </div>
</div>

<script>
// ==========================================
// LOGIKA SMART POLLING (ANTI SERVER CRASH)
// ==========================================
let lastScanId = 0; // Mengingat ID terakhir

// 1. Fungsi tugas BERAT (hanya dieksekusi jika ada data baru)
function loadHistory() {
    fetch('ajax_history.php')
        .then(response => response.text())
        .then(data => {
            document.getElementById('history-container').innerHTML = data;
        })
        .catch(error => console.error('Error fetching history:', error));
}

// 2. Fungsi tugas SANGAT RINGAN (Ping setiap 2 detik)
function checkNewScan() {
    fetch('api_check_scan.php')
        .then(response => response.text())
        .then(latestId => {
            let currentId = parseInt(latestId);
            // Jika ID di server lebih besar dari ID di browser, muat ulang tabel HTML!
            if (currentId > lastScanId) {
                lastScanId = currentId;
                loadHistory(); 
            }
        })
        .catch(error => console.error('Error checking new scan:', error));
}

// Panggil tabel penuh satu kali saat halaman pertama dibuka
loadHistory();

// Ping database secara ringan setiap 2 detik
setInterval(checkNewScan, 2000);
</script>

<?php require_once 'footer.php'; ?>