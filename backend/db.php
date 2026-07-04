<?php
$config = require_once __DIR__ . '/config.php';

$conn = new mysqli($config['DB_HOST'], $config['DB_USER'], $config['DB_PASS'], $config['DB_NAME']);

if ($conn->connect_error) {
    die('<div style="text-align:center; padding:50px; font-family:sans-serif;"><h2 style="color:red;">Sistem Sedang Gangguan</h2><p>Tidak dapat terhubung ke database. Silakan coba beberapa saat lagi.</p></div>');
}

$conn->set_charset('utf8mb4');
?>