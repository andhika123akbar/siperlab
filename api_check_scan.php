<?php
// Jangan pakai session atau auth berlebihan di sini biar eksekusinya super cepat
require 'db.php'; 

// Cukup cari ID paling tinggi (paling baru) di tabel scan_logs
$result = $conn->query("SELECT MAX(id) as last_id FROM scan_logs");
$data = $result->fetch_assoc();

// Kembalikan angka ID-nya saja (contoh: 15)
echo $data['last_id'] ?? 0;
?>