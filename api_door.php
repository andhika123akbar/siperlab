<?php
require 'db.php'; 
header('Content-Type: application/json');

// ==========================================
// 1. API KEY AUTHENTICATION (Zero Trust Network)
// ==========================================
// Kunci rahasia ini HANYA boleh diketahui oleh server dan kodingan ESP32.
$SECRET_API_KEY = "ESP32_SIPERLAB_SECURE_9988"; 

// Tangkap API Key dari request yang masuk
$incoming_key = isset($_POST['api_key']) ? trim($_POST['api_key']) : '';

// Jika kuncinya salah atau tidak ada, tendang keluar!
if ($incoming_key !== $SECRET_API_KEY) {
    http_response_code(401); // 401 Unauthorized
    echo json_encode([
        "status" => "error", 
        "pesan" => "Akses Ditolak: API Key tidak valid atau kosong!"
    ]);
    exit; // Script langsung mati, hacker gak bisa tembus ke database
}

// ==========================================
// 2. PREPARED STATEMENTS (Anti SQL-Injection)
// ==========================================
$qr_data = isset($_POST['qr_code']) ? trim($_POST['qr_code']) : '';
date_default_timezone_set('Asia/Jakarta');
$waktu_sekarang = date('H:i:s');
$tanggal_sekarang = date('Y-m-d');

if ($qr_data !== '') {
    // Ekstrak ID dan paksa menjadi tipe data Integer (Angka)
    $id_booking = str_replace('LOAN-ID-', '', $qr_data);
    $safe_id = (int)$id_booking; 

    // Mencari data menggunakan parameter '?' (Super Aman)
    $stmt = $conn->prepare("SELECT * FROM loans WHERE id = ? AND date = ? AND status = 'approved'");
    $stmt->bind_param("is", $safe_id, $tanggal_sekarang);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $status_scan = 'Gagal';
    $pesan = '';

    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        
        if ($waktu_sekarang >= $data['start_time'] && $waktu_sekarang <= $data['end_time']) {
            $status_scan = 'Sukses';
            $pesan = 'Akses Diberikan. Palang dibuka.';
            echo json_encode(["status" => "buka", "pesan" => "Akses Diberikan"]);
        } else {
            $pesan = 'Ditolak: Belum masuk jam peminjaman atau sudah lewat.';
            echo json_encode(["status" => "tolak", "pesan" => "Belum masuk jam peminjaman atau sudah lewat"]);
        }
    } else {
        $pesan = 'Ditolak: QR Code bodong, beda hari, atau belum di-approve.';
        echo json_encode(["status" => "tolak", "pesan" => "QR Code tidak valid atau belum di-approve"]);
    }
    $stmt->close(); // Tutup koneksi pencarian

    // --- SIMPAN KE DATABASE SEBAGAI HISTORY ---
    $stmt_log = $conn->prepare("INSERT INTO scan_logs (loan_id, status, message) VALUES (?, ?, ?)");
    $stmt_log->bind_param("iss", $safe_id, $status_scan, $pesan);
    $stmt_log->execute();
    $stmt_log->close();

} else {
    http_response_code(400); // 400 Bad Request
    echo json_encode(["status" => "error", "pesan" => "Data QR kosong"]);
}
?>