<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$currentUser = require_customer();
$user_id = (int)$currentUser['id'];
$user_phone = (string)$currentUser['phone'];

$active_menu = 'bantuan';
$sidebarCounts = get_user_sidebar_counts($user_id, $user_phone);
$unread_chat = $sidebarCounts['unread_chat'];
$unread_notif = $sidebarCounts['unread_notif'];

$store = get_store_settings();
$customSettings = get_custom_service_settings();
$waUrl = whatsapp_link($store['phone_whatsapp'] ?? '081252200386');
$cacheBuster = '20260401';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Bantuan &amp; FAQ - LN Digital</title>
    <link rel="stylesheet" href="../sidebar.css?v=<?= e($cacheBuster) ?>">
    <link rel="stylesheet" href="bantuan.css?v=<?= e($cacheBuster) ?>">
</head>
<body class="user-layout">
    <?php include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

    <main class="user-main-content">
        <div class="help-header">
            <h1>❓ Pusat Bantuan &amp; FAQ</h1>
            <p>Pertanyaan umum seputar pemesanan, kustomisasi desain, dan panduan membagikan undangan digital LilinNawa.</p>
        </div>

        <div class="faq-container">
            <div class="faq-card">
                <h3>1. Berapa lama proses pengerjaan undangan digital?</h3>
                <p>Untuk <strong>Template Reguler</strong>, pengerjaan umumnya memakan waktu <strong><?= e($store['est_process_time'] ?: '1x24 jam kerja') ?></strong> setelah pembayaran dan data acara dilengkapi. Untuk <strong>Custom Full Bespoke</strong>, estimasi pengerjaan adalah <strong><?= e($customSettings['estimated_work_time'] ?: '3 - 7 Hari Kerja') ?></strong> setelah pembayaran penuh diverifikasi Admin.</p>
            </div>

            <div class="faq-card">
                <h3>2. Bagaimana alur pemesanan Undangan Custom Full Bespoke (9 Tahap)?</h3>
                <p>Alur Custom berlangsung terstruktur: (1) Pengisian Form Custom → (2) Konsultasi bersama Admin → (3) Penawaran Harga Resmi &amp; Persetujuan Anda → (4) Pembayaran Penuh 100% &amp; Verifikasi Admin → (5) Mulai Pengerjaan → (6) Upload Preview → (7) Review &amp; Revisi sesuai kuota → (8) Finalisasi Link Undangan → (9) Penyerahan Resmi. Setiap tahap yang selesai terkunci otomatis untuk menjaga kejelasan progres.</p>
            </div>

            <div class="faq-card">
                <h3>3. Bagaimana ketentuan pembatalan dan pengajuan refund?</h3>
                <p>Untuk <strong>Template Reguler</strong>, pembatalan mandiri dan refund dana berlaku sebelum masuk <strong>Step 4 (Pengerjaan)</strong>. Untuk <strong>Custom Full Bespoke</strong>, refund reguler berlaku sebelum Admin memulai pengerjaan; jika pengerjaan sudah berjalan, pengajuan refund tetap dapat dievaluasi oleh Admin dengan potongan progres sesuai ketentuan.</p>
            </div>

            <div class="faq-card">
                <h3>4. Bagaimana cara membagikan undangan ke tamu WhatsApp?</h3>
                <p>Setiap pesanan yang berstatus <em>Undangan Jadi</em> atau <em>Selesai</em> memiliki tautan resmi di halaman <strong>Status &amp; Tracking Order</strong>. Anda cukup menyalin tautan atau menekan tombol <strong>Bagikan ke WA</strong> dan menambahkan parameter nama tamu (misalnya <code>?to=Bapak+Ahmad</code>) agar nama tamu tampil personal.</p>
            </div>

            <div class="faq-card">
                <h3>5. Butuh bantuan khusus atau konsultasi mendesak?</h3>
                <p>Tim Customer Support <strong><?= e($store['store_name'] ?: 'LilinNawa') ?></strong> siap mendampingi Anda pada jam operasional (<strong><?= e($store['operational_hours_weekday'] ?: '09:00 - 21:00 WIB') ?></strong>). Klik menu <strong>Inbox CS</strong> atau hubungi WhatsApp resmi kami di <strong><?= e($store['phone_whatsapp'] ?: '081252200386') ?></strong>.</p>
                <div style="margin-top: 14px; display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="../Communication_U/Inbox%20CS.php" style="background:#721B2F; color:#FFFFFF; padding:9px 18px; border-radius:10px; text-decoration:none; font-size:13px; font-weight:700; display:inline-block;">
                        💬 Buka Chat CS Sekarang
                    </a>
                    <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer" style="background:#25D366; color:#FFFFFF; padding:9px 18px; border-radius:10px; text-decoration:none; font-size:13px; font-weight:700; display:inline-block;">
                        📱 WhatsApp Resmi
                    </a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
