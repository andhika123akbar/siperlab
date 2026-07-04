# 🧪 SIPERLAB - Smart Lab Management System

Sistem Informasi Peminjaman Ruangan Laboratorium cerdas yang mengintegrasikan aplikasi web dengan perangkat keras Internet of Things (IoT) menggunakan ESP32-CAM.

## ✨ Fitur Utama
- **Sistem Autentikasi Aman:** Dilengkapi dengan *Password Hashing* (Bcrypt), *Session Hardening*, dan perlindungan CSRF.
- **Manajemen Peminjaman:** Sistem *booking* pintar yang mencegah bentrok jadwal (Double Booking).
- **AI Predictive Analytics:** Dashboard admin dilengkapi prediksi probabilitas persetujuan ruangan.
- **Smart Door Lock (IoT):** Otomasi pembukaan palang/pintu lab menggunakan *QR Code Scanner* yang diproses oleh ESP32-CAM.
- **Cetak E-Ticket & Laporan:** Otomatis menghasilkan tiket PDF bagi pengguna dan laporan analitik bagi admin.

## 🛠️ Teknologi yang Digunakan
- **Frontend:** HTML5, CSS3 (Native dengan UI/UX Modern & Dark Mode), Javascript murni.
- **Backend:** PHP 8 (Native) dengan arsitektur berstandar industri.
- **Database:** MySQL (Prepared Statements / Anti SQL-Injection).
- **Hardware IoT:** ESP32-CAM, Servo, Buzzer, LED.
- **Library Tambahan:** Chart.js, SweetAlert2, HTML2PDF, QRCode.js.

## 🚀 Cara Instalasi (Local Development)
1. *Clone repository* ini ke dalam folder `htdocs` (jika menggunakan XAMPP).
2. Buat file `config.php` di *root directory* dan masukkan kredensial database (format terlampir).
3. Buat database baru bernama `siperlab` di phpMyAdmin, lalu jalankan/import query dari file `Siperlab.sql`.
4. Upload kode *firmware* C++ ke perangkat ESP32-CAM Anda melalui Arduino IDE.
5. Akses sistem melalui browser: `http://localhost/siperlab/login.php`.