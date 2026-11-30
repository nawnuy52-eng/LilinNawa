# LilinNawa Digital Invitation — PHP Native + MySQL (XAMPP Ready)

Aplikasi lengkap manajemen & pemesanan undangan digital **LilinNawa** (Template Reguler + Layanan Custom Full Bespoke 9-Tahap) berbasis **PHP Native (PDO + MySQLi) & MySQL/MariaDB**, siap dijalankan langsung di **XAMPP** tanpa Node.js atau npm.

---

## Fitur Utama yang Tersedia

1. **Autentikasi & Role-Based Access Control (`Login/`)**
   - Login, Registrasi akun baru, Tentang Studio (`about.php`), dan Logout.
   - Proteksi CSRF token pada seluruh form POST, password hashing `password_hash()` (bcrypt), dan pemisahan sesi `admin` vs `customer`.
2. **Portal Pelanggan (`User/`)**
   - **Beranda (`Main_U/Home.php`)**: Ringkasan pesanan aktif, statistik, katalog unggulan, dan ulasan pelanggan.
   - **Katalog Template (`Main_U/Katalog Template.php`)**: Pencarian & filter kategori, preview modal, dan pemesanan langsung.
   - **Layanan Custom Full Bespoke (`Main_U/Layanan Custom.php`)**: Form dinamis yang dikelola admin, pilihan fitur custom, upload foto referensi, dan auto-create pesanan 9-tahap.
   - **Status & Tracking Order (`Main_U/Status & TrackingOrder.php`)**:
     - Alur 6 langkah untuk **Template Reguler** (kirim data acara, upload bukti bayar, refund sebelum Step 4, link undangan jadi).
     - Alur 9 langkah terkunci otomatis untuk **Custom Full Bespoke** (Form → Konsultasi → Penawaran → Full Payment → Pengerjaan → Preview → Revisi/ACC → Finalisasi → Penyerahan + Refund Custom).
   - **Invoice (`Main_U/Invoice.php`)**, **Ulasan (`Main_U/Ulasan.php`)**, **Inbox CS (`Communication_U/Inbox CS.php`)**, **Notifikasi (`Communication_U/Notifikasi.php`)**, **Pengaturan Akun (`Settings_U/Pengaturan Akun.php`)**, dan **Bantuan (`Settings_U/Bantuan.php`)**.
3. **Panel Administrator (`Admin/`)**
   - **Dashboard (`MAIN_A/Home.php`)**, **Manajemen Order & Refund Reguler (`MAIN_A/Order.php`)**, **Katalog Template & Master Fitur (`MAIN_A/Template.php` + `api/admin/features.php`)**.
   - **Layanan Custom 9-Tahap (`MAIN_A/Layanan Custom.php`)**: Workbench 9 langkah, Offer Builder versi bertingkat, pengelolaan pertanyaan form dinamis + live preview, katalog fitur custom, dan kebijakan refund.
   - **Analytics & Omset (`MAIN_A/Analytics.php`)**, **Ulasan (`MAIN_A/Ulasan.php`)**, **Inbox CS (`COMMUNICATION_A/Inbox.php`)**, **Notifikasi (`COMMUNICATION_A/Notifikasi.php`)**, **Data Customer (`MANAGEMENT_A/Customer.php`)**, **Invoice Printable (`INVOICE_A/Invoice.php`)**, **Pengaturan Toko/Bank/QRIS/Sandi (`SETTINGS_A/Pengaturan.php`)**, dan **Panduan Admin (`SETTINGS_A/Help.php`)**.

---

## Cara Instalasi di XAMPP (Windows / macOS / Linux)

### 1. Ekstrak Folder Proyek
- Ekstrak isi file **`LilinNawa-PHP-Native-XAMPP.zip`** ke dalam folder htdocs XAMPP:
  - **Windows**: `C:\xampp\htdocs\LILINNAWA\`
  - **macOS**: `/Applications/XAMPP/htdocs/LILINNAWA/`
  - **Linux**: `/opt/lampp/htdocs/LILINNAWA/`
- Pastikan di dalam `C:\xampp\htdocs\LILINNAWA\` langsung terlihat file `index.php`, `.htaccess`, folder `Admin/`, `User/`, `Login/`, `config/`, `includes/`, `api/`, `migrations/`, `PV/`, `uploads/`, dan `assets/`.

### 2. Jalankan Apache & MySQL di XAMPP Control Panel
- Buka **XAMPP Control Panel**.
- Klik **Start** pada modul **Apache** dan **MySQL**.

### 3. Import Database MySQL di phpMyAdmin
1. Buka browser ke `http://localhost/phpmyadmin`.
2. Klik menu **Import** (atau buat database bernama `lilinawa_db` terlebih dahulu — file SQL sudah menyertakan `CREATE DATABASE IF NOT EXISTS lilinawa_db`).
3. Pilih file:
   ```
   migrations/lilinawa_xampp_php.sql
   ```
4. Klik **Import / Go** dan tunggu hingga 24 tabel + data awal selesai dibuat.

### 4. Cek Koneksi Database (Opsional)
Buka `config/koneksi.php`. Pengaturan default XAMPP sudah siap pakai:
```php
$db_host = '127.0.0.1';
$db_port = 3306;
$db_user = 'root';
$db_pass = '';
$db_name = 'lilinawa_db';
```
Sesuaikan `$db_user`, `$db_pass`, atau `$db_port` jika konfigurasi MySQL lokal Anda berbeda.

### 5. Buka Aplikasi di Browser
Akses alamat:
```
http://localhost/LILINNAWA/
```

---

## Akun Demo Bawaan

| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@lilinawa.com` | `admin123` |
| **Pelanggan (Customer)** | `dimas.aditya@gmail.com` | `user123` |

> **Rekomendasi Keamanan**: Segera ganti kata sandi akun Administrator melalui menu **Pengaturan → 3. Keamanan & Sandi** sebelum digunakan pada lingkungan produksi.

---

## Persyaratan Sistem & Troubleshooting

- **PHP**: Versi **7.4 atau 8.0 / 8.1 / 8.2 / 8.3** (ekstensi `pdo_mysql`, `mysqli`, `mbstring`, `fileinfo` aktif — default aktif di XAMPP).
- **MySQL / MariaDB**: MySQL 8.0+ atau MariaDB 10.4+.
- **Folder Upload**: Pastikan folder `uploads/` (beserta subfolder `uploads/templates/`, `uploads/payments/`, `uploads/custom/`) memiliki izin tulis (writable).
- **Jika gambar/CSS tidak muncul**: Pastikan nama folder di `htdocs` tidak mengandung karakter khusus atau cek deteksi `BASE_URL` di `config/koneksi.php`.
