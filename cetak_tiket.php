<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php';

$id = (int)$_GET['id'];
$stmt = $conn->prepare("SELECT l.*, r.name as room_name, u.name as user_name, u.nim FROM loans l JOIN rooms r ON l.room_id = r.id JOIN users u ON l.user_id = u.id WHERE l.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data || ($data['user_id'] != $_SESSION['user_id'] && $_SESSION['role'] != 'admin')) {
    die("Akses ditolak.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>E-Ticket SIPERLAB</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        body { background: #fff; color: #000; padding: 0; }
        .ticket-box { width: 500px; margin: 30px auto; border: 2px dashed #ccc; padding: 30px; border-radius: 20px; position: relative; }
        .ticket-header { text-align: center; border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 20px; }
        #qrcode { margin: 20px auto; display: block; width: 128px; }
    </style>
</head>
<body>
    <div id="ticket" class="ticket-box">
        <div class="ticket-header">
            <h2 style="color:#4f46e5">E-TICKET SIPERLAB</h2>
            <p>Sistem Informasi Peminjaman Ruangan</p>
        </div>
        <table style="width:100%; color:#333">
            <tr><td><b>Nama</b></td><td>: <?= $data['user_name'] ?></td></tr>
            <tr><td><b>NIM/NIP</b></td><td>: <?= $data['nim'] ?></td></tr>
            <tr><td><b>Ruangan</b></td><td>: <?= $data['room_name'] ?></td></tr>
            <tr><td><b>Waktu</b></td><td>: <?= $data['date'] ?> (<?= $data['start_time'] ?>)</td></tr>
        </table>
        <div id="qrcode"></div>
        <p style="text-align:center; font-size:12px; color:gray">Tunjukkan QR Code ini kepada petugas laboratorium.</p>
    </div>

    <div style="text-align:center; margin-top:20px">
        <button onclick="downloadPDF()" class="btn btn-success">📥 Download PDF</button>
        <a href="status.php" class="btn btn-secondary">Kembali</a>
    </div>

    <script>
        new QRCode(document.getElementById("qrcode"), "LOAN-ID-<?= $data['id'] ?>");
        
        function downloadPDF() {
            const element = document.getElementById('ticket');
            html2pdf().from(element).set({
                margin: 10,
                filename: 'Tiket_SIPERLAB_<?= $data['id'] ?>.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'mm', format: 'a5', orientation: 'portrait' }
            }).save();
        }
    </script>
</body>
</html>