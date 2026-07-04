<?php
require_once '../backend/auth.php';
requireAdmin();
require_once '../frontend/header.php';
?>

<div class="page-title">📷 Live Monitoring ESP32</div>
<p class="page-subtitle">Pantau aktivitas palang otomatis dan riwayat scan QR Code secara real-time</p>

<div class="card" style="border-top: 4px solid var(--secondary);">
    <div class="card-title" style="display:flex; justify-content:space-between;">
        <span>📜 Riwayat Aktivitas Perangkat</span>
        <span style="font-size: 13px; font-weight:normal; color:#10b981;">🟢 Sistem Online</span>
    </div>
    
    <div id="history-container" style="overflow-x: auto;">
        <div style="text-align:center; padding: 40px; color:var(--text-muted);">
            <div style="font-size:30px; margin-bottom:10px;">⏳</div>
            Mencari koneksi ke ESP32...
        </div>
    </div>
</div>

<script>
let lastScanId = 0;

function loadHistory() {
    fetch('ajax_history.php')
        .then(response => response.text())
        .then(data => { document.getElementById('history-container').innerHTML = data; })
        .catch(error => console.error('Error fetching history:', error));
}

function checkNewScan() {
    // API Check berada di folder backend
    fetch('<?= BASE_URL ?>backend/api_check_scan.php')
        .then(response => response.text())
        .then(latestId => {
            let currentId = parseInt(latestId);
            if (currentId > lastScanId) {
                lastScanId = currentId;
                loadHistory(); 
            }
        })
        .catch(error => console.error('Error checking new scan:', error));
}

loadHistory();
setInterval(checkNewScan, 2000);
</script>

<?php require_once '../frontend/footer.php'; ?>