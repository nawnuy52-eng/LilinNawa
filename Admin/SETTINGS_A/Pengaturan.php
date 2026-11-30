<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$adminUser = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_die();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save_store_profile') {
        $storeName = trim((string)($_POST['store_name'] ?? 'LilinNawa'));
        $tagline = trim((string)($_POST['tagline'] ?? ''));
        $phoneWa = trim((string)($_POST['phone_whatsapp'] ?? ''));
        $emailOfficial = trim((string)($_POST['email_official'] ?? ''));
        $addressStudio = trim((string)($_POST['address_studio'] ?? ''));
        $instagram = trim((string)($_POST['instagram'] ?? ''));
        $tiktok = trim((string)($_POST['tiktok'] ?? ''));

        $stmt = $pdo->prepare(
            "UPDATE store_settings
             SET store_name = ?, tagline = ?, phone_whatsapp = ?, email_official = ?, address_studio = ?, instagram = ?, tiktok = ?, updated_at = NOW()
             WHERE id = 1"
        );
        $stmt->execute([$storeName, $tagline, $phoneWa, $emailOfficial, $addressStudio, $instagram, $tiktok]);
        set_flash('success', 'Profil toko & kontak resmi berhasil disimpan ke database MySQL.');
        redirect('Pengaturan.php?tab=profil');
    }

    if ($action === 'save_payment_settings') {
        $bankName = trim((string)($_POST['bank_name'] ?? 'BCA'));
        $bankAccountNo = trim((string)($_POST['bank_account_no'] ?? ''));
        $bankAccountHolder = trim((string)($_POST['bank_account_holder'] ?? ''));
        $bankMandiriNo = trim((string)($_POST['bank_mandiri_no'] ?? ''));
        $bankBriNo = trim((string)($_POST['bank_bri_no'] ?? ''));
        $qrisUrl = trim((string)($_POST['qris_image_url'] ?? ''));
        $qrisActive = isset($_POST['qris_active']) ? 1 : 0;

        $stmt = $pdo->prepare(
            "UPDATE store_settings
             SET bank_name = ?, bank_account_no = ?, bank_account_holder = ?, bank_mandiri_no = ?, bank_bri_no = ?, qris_image_url = ?, qris_active = ?, updated_at = NOW()
             WHERE id = 1"
        );
        $stmt->execute([$bankName, $bankAccountNo, $bankAccountHolder, $bankMandiriNo, $bankBriNo, $qrisUrl, $qrisActive]);
        set_flash('success', 'Pengaturan rekening bank & QRIS pembayaran berhasil diperbarui.');
        redirect('Pengaturan.php?tab=rekening');
    }

    if ($action === 'change_password_3step') {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        $stmtUser = $pdo->prepare("SELECT id, password FROM users WHERE id = ? LIMIT 1");
        $stmtUser->execute([(int)$adminUser['id']]);
        $userRow = $stmtUser->fetch();

        if (!$userRow || !verify_user_password($currentPassword, (string)$userRow['password'])) {
            set_flash('danger', 'Kata sandi lama tidak sesuai. Silakan periksa kembali.');
            redirect('Pengaturan.php?tab=keamanan');
        }
        if (strlen($newPassword) < 6) {
            set_flash('danger', 'Kata sandi baru minimal harus terdiri dari 6 karakter.');
            redirect('Pengaturan.php?tab=keamanan');
        }
        if ($newPassword !== $confirmPassword) {
            set_flash('danger', 'Konfirmasi kata sandi baru tidak cocok.');
            redirect('Pengaturan.php?tab=keamanan');
        }

        $newHash = hash_user_password($newPassword);
        $stmtUpd = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
        $stmtUpd->execute([$newHash, (int)$adminUser['id']]);
        set_flash('success', 'Kata sandi Administrator berhasil diperbarui.');
        redirect('Pengaturan.php?tab=keamanan');
    }
}

$store = get_store_settings();
$flash = get_flash();
$alert = $flash['message'] ?? '';
$alertType = $flash['type'] ?? 'success';
$csrfToken = generate_csrf_token();
$safeAdminQris = safe_http_url((string)($store['qris_image_url'] ?? ''));

// Environment info for XAMPP tab
$phpVersion = PHP_VERSION;
$mysqlVersion = '';
$tableCount = 0;
try {
    $mysqlVersion = (string)$pdo->query("SELECT VERSION()")->fetchColumn();
    $tableCount = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()")->fetchColumn();
} catch (Throwable $e) {
    $mysqlVersion = 'Terhubung';
}

$activeAdminMenu = 'pengaturan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan &amp; Profil - Admin LilinNawa</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .settings-tab-btn {
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 700;
            border-radius: 12px;
            border: 1px solid #E5D7B7;
            background: #FFFFFF;
            color: #701C2F;
            cursor: pointer;
            transition: all 0.15s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .settings-tab-btn.active {
            background: #701C2F;
            color: #FFFFFF;
            border-color: #701C2F;
            box-shadow: 0 4px 12px rgba(112, 28, 47, 0.2);
        }
        .settings-tab-pane {
            display: none;
        }
        .settings-tab-pane.active {
            display: block;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #374151;
            margin-bottom: 6px;
        }
        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #D1D5DB;
            border-radius: 10px;
            font-size: 13px;
            color: #1F2937;
            box-sizing: border-box;
            background: #FFFFFF;
        }
        .form-control:focus {
            outline: none;
            border-color: #701C2F;
            box-shadow: 0 0 0 3px rgba(112, 28, 47, 0.1);
        }
        .password-wrapper {
            position: relative;
            width: 100%;
        }
        .password-wrapper .form-control {
            padding-right: 52px !important;
        }
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            margin: 0;
            background: transparent;
            border: none;
            outline: none;
            cursor: pointer;
            color: #701C2F;
            border-radius: 8px;
            transition: background 0.2s ease, color 0.2s ease, transform 0.2s ease;
        }
        .password-toggle:hover {
            background: rgba(112, 28, 47, 0.08);
        }
        .password-toggle:focus-visible {
            outline: 2px solid #701C2F;
            outline-offset: 2px;
        }
        .password-toggle:active {
            transform: translateY(-50%) scale(0.92);
        }
        .password-toggle svg {
            width: 23px;
            height: 23px;
            display: block;
            fill: none;
            stroke: currentColor;
            stroke-width: 2.4;
            stroke-linecap: round;
            stroke-linejoin: round;
            pointer-events: none;
        }
        .password-toggle .eye-off-icon {
            display: none;
        }
        .password-toggle.is-visible .eye-icon {
            display: none;
        }
        .password-toggle.is-visible .eye-off-icon {
            display: block;
        }
        @media (max-width: 768px) {
            .password-toggle {
                right: 8px;
            }
            .password-toggle svg {
                width: 22px;
                height: 22px;
            }
        }
    </style>
</head>
<body class="admin-wrapper">
    <?php include __DIR__ . '/../../includes/admin-sidebar.php'; ?>

    <main class="admin-main">
        <!-- PAGE TITLE -->
        <div class="page-title-box">
            <h2>⚙️ Pengaturan Sistem &amp; Profil Terpadu</h2>
            <p>
                Kelola profil usaha &amp; kontak WhatsApp, rekening bank &amp; QRIS, &amp; keamanan kata sandi.
            </p>
        </div>

        <!-- ALERT -->
        <?php if ($alert !== ''): ?>
            <div class="alert-box"
                 style="padding:14px 18px; border-radius:12px; margin-bottom:20px; font-weight:600; font-size:13px; display:flex; align-items:center; gap:8px; <?= $alertType === 'danger' ? 'background:#FEE2E2; color:#991B1B; border:1px solid #FCA5A5;' : 'background:#D1FAE5; color:#065F46; border:1px solid #A7F3D0;' ?>">
                <span><?= $alertType === 'danger' ? '⚠️' : '✓' ?></span>
                <span><?= e($alert) ?></span>
            </div>
        <?php endif; ?>

        <!-- NAVIGASI TAB -->
        <div style="display:flex; gap:10px; margin-bottom:24px; flex-wrap:wrap;">
            <button type="button" class="settings-tab-btn active" onclick="switchSettingsTab('tab-profil')">
                <span>1. Profil Toko &amp; Kontak</span>
            </button>
            <button type="button" class="settings-tab-btn" onclick="switchSettingsTab('tab-rekening')">
                <span>2. Rekening Bank &amp; QRIS</span>
            </button>
            <button type="button" class="settings-tab-btn" onclick="switchSettingsTab('tab-keamanan')">
                <span>3. Keamanan &amp; Sandi</span>
            </button>
            <button type="button" class="settings-tab-btn" onclick="switchSettingsTab('tab-system')">
                <span>🗄️ 4. Info XAMPP &amp; MySQL</span>
            </button>
        </div>

        <!-- 1. TAB PROFIL TOKO & KONTAK -->
        <div id="tab-profil" class="settings-tab-pane active">
            <div style="display:grid; grid-template-columns:2fr 1fr; gap:24px; align-items:start;">
                <!-- FORM PROFIL -->
                <div class="table-card">
                    <h3 style="font-family:'Playfair Display',serif; font-size:17px; color:#701C2F; margin-bottom:16px;">
                        Profil Toko &amp; Kontak Resmi LilinNawa
                    </h3>

                    <form method="POST">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="save_store_profile">

                        <div class="form-group">
                            <label>Nama Usaha / Brand Toko</label>
                            <input type="text" name="store_name" value="<?= e($store['store_name']) ?>" required class="form-control">
                        </div>

                        <div class="form-group">
                            <label>Tagline / Slogan Usaha</label>
                            <input type="text" name="tagline" value="<?= e($store['tagline']) ?>" required class="form-control">
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div class="form-group">
                                <label>Nomor WhatsApp Resmi Admin (Direct Chat)</label>
                                <input type="text" name="phone_whatsapp" value="<?= e($store['phone_whatsapp']) ?>" required class="form-control" style="font-weight:bold; color:#059669;">
                                <small style="font-size:11px; color:#6B7280;">
                                    Format: 081252200386 (Akan dihubungkan ke wa.me klien)
                                </small>
                            </div>

                            <div class="form-group">
                                <label>Email Resmi Admin LilinNawa</label>
                                <input type="email" name="email_official" value="<?= e($store['email_official']) ?>" required class="form-control">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Alamat Lengkap Studio LilinNawa</label>
                            <textarea name="address_studio" rows="3" required class="form-control"><?= e($store['address_studio'] ?: '') ?></textarea>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div class="form-group">
                                <label>Instagram Official</label>
                                <input type="text" name="instagram" value="<?= e($store['instagram'] ?? '') ?>" class="form-control">
                            </div>
                            <div class="form-group">
                                <label>TikTok Official</label>
                                <input type="text" name="tiktok" value="<?= e($store['tiktok'] ?? '') ?>" class="form-control">
                            </div>
                        </div>

                        <button type="submit" class="btn-admin btn-primary" style="margin-top:8px;">
                            Simpan Profil &amp; Kontak Resmi
                        </button>
                    </form>
                </div>

                <!-- PREVIEW KARTU TOKO -->
                <div style="display:flex; flex-direction:column; gap:16px;">
                    <div class="table-card" style="background:#FAF3DE; border:1px solid #E5D7B7;">
                        <span style="background:#701C2F; color:#FFF; font-size:10px; font-weight:bold; padding:2px 8px; border-radius:6px; display:inline-block; margin-bottom:10px;">
                            PREVIEW KARTU TOKO
                        </span>
                        <h4 style="color:#701C2F; font-size:16px; margin:0 0 4px 0;"><?= e($store['store_name']) ?></h4>
                        <p style="font-size:12px; color:#6B7280; margin:0 0 12px 0;"><?= e($store['tagline']) ?></p>
                        <div style="font-size:12px; color:#374151; line-height:1.6;">
                            <div>📍 <?= e($store['address_studio'] ?: '') ?></div>
                            <div style="margin-top:4px;">💬 WA: <b><?= e($store['phone_whatsapp']) ?></b></div>
                            <div>✉️ <?= e($store['email_official']) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. TAB REKENING BANK & QRIS -->
        <div id="tab-rekening" class="settings-tab-pane">
            <div style="display:grid; grid-template-columns:2fr 1fr; gap:24px; align-items:start;">
                <div class="table-card">
                    <h3 style="font-family:'Playfair Display',serif; font-size:17px; color:#701C2F; margin-bottom:16px;">
                        Rekening Bank Transfer &amp; QRIS Pembayaran
                    </h3>

                    <form method="POST">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="save_payment_settings">

                        <div style="background:#FAF3DE; padding:14px; border-radius:12px; border:1px solid #E5D7B7; margin-bottom:18px;">
                            <strong style="color:#701C2F; font-size:13px; display:block; margin-bottom:4px;">
                                Rekening Utama (Bank BCA):
                            </strong>

                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                                <div>
                                    <label style="font-size:11px; font-weight:bold;">Nama Bank</label>
                                    <input type="text" name="bank_name" value="<?= e($store['bank_name']) ?>" required class="form-control">
                                </div>
                                <div>
                                    <label style="font-size:11px; font-weight:bold;">Nomor Rekening</label>
                                    <input type="text" name="bank_account_no" value="<?= e($store['bank_account_no']) ?>" required class="form-control" style="font-weight:bold;">
                                </div>
                            </div>

                            <div style="margin-top:10px;">
                                <label style="font-size:11px; font-weight:bold;">Atas Nama Pemilik Rekening</label>
                                <input type="text" name="bank_account_holder" value="<?= e($store['bank_account_holder']) ?>" required class="form-control">
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:18px;">
                            <div class="form-group">
                                <label>Nomor Rekening Mandiri (Opsional)</label>
                                <input type="text" name="bank_mandiri_no" value="<?= e($store['bank_mandiri_no'] ?? '') ?>" class="form-control">
                            </div>
                            <div class="form-group">
                                <label>Nomor Rekening BRI (Opsional)</label>
                                <input type="text" name="bank_bri_no" value="<?= e($store['bank_bri_no'] ?? '') ?>" class="form-control">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>URL Gambar QRIS Interaktif</label>
                            <input type="text" name="qris_image_url" value="<?= e($store['qris_image_url'] ?? '') ?>" class="form-control">
                        </div>

                        <div style="margin-bottom:20px;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="checkbox" name="qris_active" value="1" <?= !empty($store['qris_active']) ? 'checked' : '' ?> style="width:16px; height:16px;">
                                <span style="font-size:13px; font-weight:600; color:#1F2937;">
                                    Aktifkan Pembayaran Otomatis QRIS di Halaman Pelanggan
                                </span>
                            </label>
                        </div>

                        <button type="submit" class="btn-admin btn-primary">
                            Simpan Pengaturan Pembayaran
                        </button>
                    </form>
                </div>

                <!-- PREVIEW QRIS -->
                <div class="table-card" style="text-align:center;">
                    <h4 style="color:#701C2F; font-size:14px; margin-bottom:12px;">Preview QRIS LilinNawa</h4>
                    <?php if ($safeAdminQris !== ''): ?>
                    <img src="<?= e($safeAdminQris) ?>" alt="QRIS LilinNawa" style="max-width:220px; border-radius:12px; border:2px solid #E5D7B7; padding:8px; background:#FFF; margin:0 auto; display:block;">
                    <?php else: ?>
                    <div style="padding:24px; background:#FAF3DE; border-radius:12px; color:#6B7280; font-size:12px;">URL QRIS belum disetel</div>
                    <?php endif; ?>
                    <p style="font-size:11px; color:#6B7280; margin-top:8px;">
                        Pelanggan dapat scan QRIS ini langsung dari HP untuk pembayaran kilat.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. TAB KEAMANAN & SANDI 3-STEP -->
        <div id="tab-keamanan" class="settings-tab-pane">
            <div style="max-width:600px;" class="table-card">
                <div style="display:flex; align-items:center; gap:10px; margin-bottom:16px;">
                    <div style="width:36px; height:36px; border-radius:10px; background:#FAF3DE; color:#701C2F; display:flex; align-items:center; justify-content:center; font-size:18px;">
                        🔒
                    </div>
                    <div>
                        <h3 style="font-family:'Playfair Display',serif; font-size:17px; color:#701C2F; margin:0;">
                            Ubah Kata Sandi Administrator
                        </h3>
                        <p style="font-size:12px; color:#6B7280; margin:2px 0 0 0;">
                            Masukkan kata sandi baru untuk akun administrator.
                        </p>
                    </div>
                </div>

                <form method="POST">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="change_password_3step">

                    <!-- STEP 1: PASSWORD LAMA -->
                    <div style="background:#FAF3DE; padding:16px; border-radius:12px; border:1px solid #E5D7B7; margin-bottom:14px;">
                        <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                            <label style="font-size:12px; font-weight:bold; color:#701C2F; margin:0;">
                                Masukkan Kata Sandi Lama
                            </label>
                        </div>

                        <div class="password-wrapper">
                            <input type="password" id="admin_curr_pass" name="current_password" required placeholder="Masukkan kata sandi lama Anda saat ini" class="form-control">
                            <button type="button" class="password-toggle" onclick="togglePasswordVisibility('admin_curr_pass', this)" aria-label="Tampilkan kata sandi" title="Tampilkan Kata Sandi">
                                <svg class="eye-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"></path>
                                    <circle cx="12" cy="12" r="3.2"></circle>
                                </svg>
                                <svg class="eye-off-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M3 3l18 18"></path>
                                    <path d="M10.6 5.7A10.7 10.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16.8 16.8 0 0 1-3.2 3.9"></path>
                                    <path d="M6.6 6.8C4 8.4 2.5 12 2.5 12s3.5 6.5 9.5 6.5c1.4 0 2.7-.3 3.8-.8"></path>
                                    <path d="M9.9 9.9a3.2 3.2 0 0 0 4.2 4.2"></path>
                                </svg>
                            </button>
                        </div>

                        <small style="font-size:11px; color:#6B7280; display:block; margin-top:4px;">
                            Kata sandi bawaan awal: <code>admin123</code>
                        </small>
                    </div>

                    <!-- STEP 2: PASSWORD BARU -->
                    <div style="background:#FAF3DE; padding:16px; border-radius:12px; border:1px solid #E5D7B7; margin-bottom:14px;">
                        <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                            <label style="font-size:12px; font-weight:bold; color:#701C2F; margin:0;">
                                Masukkan Kata Sandi Baru
                            </label>
                        </div>

                        <div class="password-wrapper">
                            <input type="password" id="admin_new_pass" name="new_password" required minlength="6" placeholder="Minimal 6 karakter kombinasi huruf &amp; angka" class="form-control">
                            <button type="button" class="password-toggle" onclick="togglePasswordVisibility('admin_new_pass', this)" aria-label="Tampilkan kata sandi" title="Tampilkan Kata Sandi">
                                <svg class="eye-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"></path>
                                    <circle cx="12" cy="12" r="3.2"></circle>
                                </svg>
                                <svg class="eye-off-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M3 3l18 18"></path>
                                    <path d="M10.6 5.7A10.7 10.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16.8 16.8 0 0 1-3.2 3.9"></path>
                                    <path d="M6.6 6.8C4 8.4 2.5 12 2.5 12s3.5 6.5 9.5 6.5c1.4 0 2.7-.3 3.8-.8"></path>
                                    <path d="M9.9 9.9a3.2 3.2 0 0 0 4.2 4.2"></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- STEP 3: KONFIRMASI PASSWORD -->
                    <div style="background:#FAF3DE; padding:16px; border-radius:12px; border:1px solid #E5D7B7; margin-bottom:20px;">
                        <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                            <label style="font-size:12px; font-weight:bold; color:#701C2F; margin:0;">
                                Ulangi / Konfirmasi Kata Sandi Baru
                            </label>
                        </div>

                        <div class="password-wrapper">
                            <input type="password" id="admin_conf_pass" name="confirm_password" required minlength="6" placeholder="Ketik ulang kata sandi baru yang sama persis" class="form-control">
                            <button type="button" class="password-toggle" onclick="togglePasswordVisibility('admin_conf_pass', this)" aria-label="Tampilkan kata sandi" title="Tampilkan Kata Sandi">
                                <svg class="eye-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"></path>
                                    <circle cx="12" cy="12" r="3.2"></circle>
                                </svg>
                                <svg class="eye-off-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M3 3l18 18"></path>
                                    <path d="M10.6 5.7A10.7 10.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16.8 16.8 0 0 1-3.2 3.9"></path>
                                    <path d="M6.6 6.8C4 8.4 2.5 12 2.5 12s3.5 6.5 9.5 6.5c1.4 0 2.7-.3 3.8-.8"></path>
                                    <path d="M9.9 9.9a3.2 3.2 0 0 0 4.2 4.2"></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-admin btn-primary" style="width:100%; padding:12px; font-size:13px; font-weight:bold;">
                        Simpan Sandi Baru
                    </button>
                </form>
            </div>
        </div>

        <!-- 4. TAB INFO XAMPP & MYSQL -->
        <div id="tab-system" class="settings-tab-pane">
            <div style="display:grid; grid-template-columns:1.5fr 1fr; gap:24px; align-items:start;">
                <div class="table-card" style="border:1.5px solid #D4AF37;">
                    <h3 style="font-family:'Playfair Display',serif; font-size:18px; color:#701C2F; margin:0 0 14px 0;">
                        🗄️ Status Lingkungan PHP Native &amp; MySQL (XAMPP)
                    </h3>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:16px;">
                        <div style="background:#FAF3DE; border:1px solid #E5D7B7; border-radius:10px; padding:12px;">
                            <div style="font-size:11px; color:#6B7280; font-weight:700; text-transform:uppercase;">Versi PHP</div>
                            <div style="font-size:15px; font-weight:800; color:#701C2F; margin-top:4px;">PHP <?= e($phpVersion) ?></div>
                        </div>
                        <div style="background:#FAF3DE; border:1px solid #E5D7B7; border-radius:10px; padding:12px;">
                            <div style="font-size:11px; color:#6B7280; font-weight:700; text-transform:uppercase;">Server MySQL / MariaDB</div>
                            <div style="font-size:15px; font-weight:800; color:#047857; margin-top:4px;"><?= e($mysqlVersion) ?></div>
                        </div>
                        <div style="background:#FAF3DE; border:1px solid #E5D7B7; border-radius:10px; padding:12px;">
                            <div style="font-size:11px; color:#6B7280; font-weight:700; text-transform:uppercase;">Database Aktif</div>
                            <div style="font-size:15px; font-weight:800; color:#701C2F; margin-top:4px;"><code><?= e($db_name ?? 'lilinawa_db') ?></code></div>
                        </div>
                        <div style="background:#FAF3DE; border:1px solid #E5D7B7; border-radius:10px; padding:12px;">
                            <div style="font-size:11px; color:#6B7280; font-weight:700; text-transform:uppercase;">Jumlah Tabel Terpasang</div>
                            <div style="font-size:15px; font-weight:800; color:#047857; margin-top:4px;"><?= (int)$tableCount ?> Tabel Relasional</div>
                        </div>
                    </div>
                    <p style="font-size:12px; color:#4B5563; line-height:1.65; margin:0;">
                        Aplikasi ini berjalan 100% secara native pada <strong>Apache + PHP + MySQL (XAMPP)</strong> tanpa ketergantungan Node.js atau npm. Konfigurasi koneksi berada pada file <code>config/koneksi.php</code>.
                    </p>
                </div>

                <div class="table-card" style="background:#FAF3DE; border:1px solid #E5D7B7;">
                    <span style="background:#701C2F; color:#F3DC96; font-size:10px; font-weight:bold; padding:3px 9px; border-radius:6px; display:inline-block; margin-bottom:10px;">
                        TIPS BACKUP DATABASE
                    </span>
                    <ol style="font-size:12px; color:#374151; line-height:1.7; padding-left:18px; margin:0;">
                        <li>Buka <strong>phpMyAdmin</strong> di <code>http://localhost/phpmyadmin</code>.</li>
                        <li>Pilih database <code><?= e($db_name ?? 'lilinawa_db') ?></code>.</li>
                        <li>Klik tab <strong>Export</strong> lalu pilih format <strong>SQL</strong> untuk menyimpan cadangan berkala.</li>
                        <li>Skema awal lengkap tersedia pada <code>migrations/lilinawa_xampp_php.sql</code>.</li>
                    </ol>
                </div>
            </div>
        </div>
    </main>

    <script src="../assets/js/admin.js"></script>
    <script>
        function switchSettingsTab(tabId) {
            var panes = document.querySelectorAll('.settings-tab-pane');
            panes.forEach(function(p) { p.classList.remove('active'); });

            var btns = document.querySelectorAll('.settings-tab-btn');
            btns.forEach(function(b) { b.classList.remove('active'); });

            var target = document.getElementById(tabId);
            if (target) target.classList.add('active');

            var activeBtn = document.querySelector('[onclick="switchSettingsTab(\'' + tabId + '\')"]');
            if (activeBtn) activeBtn.classList.add('active');
        }

        function togglePasswordVisibility(inputId, btn) {
            var input = document.getElementById(inputId);
            if (!input || !btn) return;

            var isPasswordHidden = input.type === 'password';
            if (isPasswordHidden) {
                input.type = 'text';
                btn.classList.add('is-visible');
                btn.setAttribute('aria-label', 'Sembunyikan kata sandi');
                btn.setAttribute('title', 'Sembunyikan Kata Sandi');
            } else {
                input.type = 'password';
                btn.classList.remove('is-visible');
                btn.setAttribute('aria-label', 'Tampilkan kata sandi');
                btn.setAttribute('title', 'Tampilkan Kata Sandi');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            var passwordInputs = document.querySelectorAll('.password-wrapper input[type="password"]');
            passwordInputs.forEach(function(input) {
                input.setAttribute('autocomplete', 'off');
            });
            var params = new URLSearchParams(window.location.search);
            var initialTab = params.get('tab');
            if (initialTab === 'rekening') {
                switchSettingsTab('tab-rekening');
            } else if (initialTab === 'keamanan') {
                switchSettingsTab('tab-keamanan');
            } else if (initialTab === 'system') {
                switchSettingsTab('tab-system');
            }
        });
    </script>
</body>
</html>
