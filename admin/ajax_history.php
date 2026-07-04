<?php
require_once 'auth.php';
requireAdmin();
require_once 'db.php';

// Ambil 10 data scan terakhir, gabungkan dengan data user dan ruangan
$query = "SELECT s.*, l.purpose, u.name AS user_name, r.name AS room_name 
          FROM scan_logs s
          LEFT JOIN loans l ON s.loan_id = l.id
          LEFT JOIN users u ON l.user_id = u.id
          LEFT JOIN rooms r ON l.room_id = r.id
          ORDER BY s.scan_time DESC LIMIT 10";
          
$result = $conn->query($query);
?>

<table>
    <thead>
        <tr>
            <th>Waktu Scan</th>
            <th>Pemohon</th>
            <th>Ruangan</th>
            <th>Status Alat</th>
            <th>Keterangan ESP32</th>
        </tr>
    </thead>
    <tbody>
        <?php if($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= date('d/m/Y H:i:s', strtotime($row['scan_time'])) ?></td>
                <td>
                    <strong><?= $row['user_name'] ? htmlspecialchars($row['user_name']) : 'Tidak Diketahui' ?></strong>
                    <div style="font-size:12px; color:var(--text-muted);">
                        ID Tiket: <?= $row['loan_id'] ?>
                    </div>
                </td>
                <td><?= $row['room_name'] ? htmlspecialchars($row['room_name']) : '-' ?></td>
                <td>
                    <?php if($row['status'] == 'Sukses'): ?>
                        <span class="badge badge-approved">✅ Buka Palang</span>
                    <?php else: ?>
                        <span class="badge badge-rejected">❌ Tetap Tutup</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row['message']) ?></td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="5" style="text-align:center; padding: 30px; color:#94a3b8">
                    Menunggu ESP32 melakukan scan QR Code pertama kalinya...
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>