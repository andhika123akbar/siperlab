<?php
require_once '../backend/auth.php';
if (empty($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../backend/db.php';
require_once '../backend/config.php'; // Mengambil BASE_URL jika dibutuhkan

$id = (int)($_GET['id'] ?? 0);
$userId = $_SESSION['user_id'];

// Ambil data peminjaman pastikan milik user yang login dan sudah approved
$stmt = $conn->prepare("SELECT l.*, r.name AS room_name, u.name AS user_name, u.email 
                        FROM loans l 
                        JOIN rooms r ON l.room_id = r.id 
                        JOIN users u ON l.user_id = u.id 
                        WHERE l.id = ? AND l.user_id = ? AND l.status = 'approved'");
$stmt->bind_param("ii", $id, $userId);
$stmt->execute();
$ticket = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$ticket) {
    die("Tiket tidak ditemukan atau belum disetujui.");
}

// Data mentah yang akan diubah menjadi QR Code (Format ini yang akan dibaca oleh ESP32-CAM)
// Biasanya ESP32 membaca ID tiket atau token unik. Kita gunakan format: SIPERLAB-[ID]
$qrData = "SIPERLAB-" . $ticket['id'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Tiket - <?= htmlspecialchars($ticket['room_name']) ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f3f4f6; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .ticket-container { background: #fff; width: 400px; padding: 30px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-top: 8px solid #6366f1; text-align: center; }
        .brand { font-size: 24px; font-weight: bold; color: #1e293b; margin-bottom: 5px; }
        .sub-brand { font-size: 14px; color: #64748b; margin-bottom: 25px; }
        .qr-wrapper { margin: 20px auto; padding: 15px; background: #fff; display: inline-block; border: 2px dashed #cbd5e1; border-radius: 8px; }
        .details { text-align: left; margin-top: 20px; border-top: 1px solid #e2e8f0; padding-top: 15px; }
        .detail-item { margin-bottom: 10px; font-size: 14px; }
        .detail-item strong { color: #334155; display: inline-block; width: 100px; }
        .detail-item span { color: #0f172a; }
        .print-btn { margin-top: 25px; background: #6366f1; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: bold; width: 100%; transition: 0.3s;}
        .print-btn:hover { background: #4f46e5; }
        @media print {
            body { background: white; }
            .ticket-container { box-shadow: none; border: 1px solid #ccc; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>

<div class="ticket-container" id="ticketArea">
    <div class="brand">🔬 SIPERLAB TICKET</div>
    <div class="sub-brand">Akses Ruangan Laboratorium Terpadu</div>
    
    <div class="qr-wrapper" id="qrcode"></div>
    <div style="font-family: monospace; letter-spacing: 2px; color: #64748b; font-weight: bold;"><?= $qrData ?></div>

    <div class="details">
        <div class="detail-item"><strong>Peminjam</strong>: <span><?= htmlspecialchars($ticket['user_name']) ?></span></div>
        <div class="detail-item"><strong>Ruangan</strong>: <span><?= htmlspecialchars($ticket['room_name']) ?></span></div>
        <div class="detail-item"><strong>Tanggal</strong>: <span><?= $ticket['date'] ?></span></div>
        <div class="detail-item"><strong>Waktu</strong>: <span><?= substr($ticket['start_time'], 0, 5) ?> - <?= substr($ticket['end_time'], 0, 5) ?> WIB</span></div>
        <div class="detail-item"><strong>Keperluan</strong>: <span><?= htmlspecialchars($ticket['purpose']) ?></span></div>
    </div>

    <button class="print-btn" onclick="window.print()">🖨️ Simpan PDF / Cetak Tiket</button>
</div>

<script>
    // Generate QR Code menggunakan qrcode.js berdasarkan data string $qrData
    document.addEventListener("DOMContentLoaded", function() {
        var qrcode = new QRCode(document.getElementById("qrcode"), {
            text: "<?= $qrData ?>",
            width: 150,
            height: 150,
            colorDark : "#000000",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });
    });
</script>

</body>
</html>