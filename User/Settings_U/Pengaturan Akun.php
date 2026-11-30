<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$user = require_customer();
$user_id = (int)$user['id'];
$user_phone = (string)$user['phone'];

$active_menu = 'pengaturan';
$status_msg = '';
$status_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_die();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $name = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));

        if ($name === '' || $phone === '' || $email === '') {
            $status_msg = 'Nama lengkap, nomor WhatsApp, dan email wajib diisi.';
            $status_type = 'danger';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $status_msg = 'Format email tidak valid.';
            $status_type = 'danger';
        } else {
            $chk = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ? LIMIT 1');
            $chk->execute([$email, $user_id]);
            if ($chk->fetch()) {
                $status_msg = 'Email tersebut sudah digunakan oleh akun lain.';
                $status_type = 'danger';
            } else {
                $upd = $pdo->prepare('UPDATE users SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?');
                $upd->execute([$name, $phone, strtolower($email), $address, $user_id]);
                $_SESSION['name'] = $name;
                $_SESSION['phone'] = $phone;
                $_SESSION['email'] = strtolower($email);
                $user['name'] = $name;
                $user['phone'] = $phone;
                $user['email'] = strtolower($email);
                $user['address'] = $address;
                $user_phone = $phone;
                $status_msg = 'Perubahan data profil berhasil disimpan.';
                $status_type = 'success';
            }
        }
    } elseif ($action === 'update_password') {
        $oldPass = (string)($_POST['old_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confPass = (string)($_POST['confirm_password'] ?? '');

        if (!verify_user_password($oldPass, (string)$user['password'])) {
            $status_msg = 'Kata sandi lama tidak sesuai.';
            $status_type = 'danger';
        } elseif (strlen($newPass) < 6) {
            $status_msg = 'Kata sandi baru minimal harus 6 karakter.';
            $status_type = 'danger';
        } elseif ($newPass !== $confPass) {
            $status_msg = 'Konfirmasi kata sandi baru tidak cocok.';
            $status_type = 'danger';
        } else {
            $newHash = hash_user_password($newPass);
            $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $upd->execute([$newHash, $user_id]);
            $user['password'] = $newHash;
            $status_msg = 'Kata sandi akun berhasil diperbarui.';
            $status_type = 'success';
        }
    }
}

$sidebarCounts = get_user_sidebar_counts($user_id, $user_phone);
$unread_chat = $sidebarCounts['unread_chat'];
$unread_notif = $sidebarCounts['unread_notif'];
$cacheBuster = '20260401';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun &amp; Profil - LilinNawa</title>
    <link rel="stylesheet" href="../sidebar.css?v=<?= e($cacheBuster) ?>">
    <link rel="stylesheet" href="pengaturan%20akun.css?v=<?= e($cacheBuster) ?>">
</head>
<body class="user-layout">
    <?php include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

    <main class="user-main-content">
        <div class="settings-container">
            <div class="settings-header">
                <h1 style="font-family:'Playfair Display',serif; font-size:26px; color:#701C2F; margin:0 0 6px 0;">
                    ⚙️ Pengaturan &amp; Profil Akun
                </h1>
                <p style="font-size:13px; color:#6B7280; margin:0;">
                    Kelola data kontak pemesan, keamanan kata sandi, dan preferensi notifikasi status pesanan Anda.
                </p>
            </div>

            <?php if ($status_msg !== ''): ?>
                <div style="background:<?= $status_type === 'danger' ? '#FEE2E2' : '#D1FAE5' ?>; color:<?= $status_type === 'danger' ? '#991B1B' : '#065F46' ?>; padding:14px 18px; border-radius:14px; font-weight:700; font-size:13px; margin-bottom:20px;">
                    <?= $status_type === 'danger' ? '✕' : '✓' ?> <?= e($status_msg) ?>
                </div>
            <?php endif; ?>

            <div class="nav-tabs-user">
                <button type="button" class="user-tab-btn active" onclick="switchUserTab('tab-profile', this)">
                    <span></span> 1. Data Profil &amp; Kontak
                </button>
                <button type="button" class="user-tab-btn" onclick="switchUserTab('tab-security', this)">
                    <span></span> 2. Keamanan &amp; Sandi
                </button>
            </div>

            <div id="tab-profile" class="settings-card user-tab-pane">
                <div style="border-bottom:1px solid #E5E7EB; padding-bottom:12px; margin-bottom:20px;">
                    <h3 style="font-family:'Playfair Display',serif; font-size:18px; color:#701C2F; margin:0;">
                        Informasi Kontak &amp; Pribadi Pemesan
                    </h3>
                    <p style="font-size:12px; color:#6B7280; margin-top:4px;">
                        Data ini digunakan untuk identitas pesanan undangan dan komunikasi nomor WhatsApp dengan desainer.
                    </p>
                </div>

                <form method="POST" action="Pengaturan%20Akun.php">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label>Nama Lengkap Pemesan *</label>
                            <input type="text" name="name" required value="<?= e($user['name']) ?>" class="form-input">
                        </div>
                        <div class="form-group">
                            <label>Nomor WhatsApp Aktif *</label>
                            <input type="text" name="phone" required value="<?= e($user['phone']) ?>" class="form-input" style="font-weight:700;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Alamat Email Akun *</label>
                        <input type="email" name="email" required value="<?= e($user['email']) ?>" class="form-input">
                    </div>

                    <div class="form-group">
                        <label>Alamat Domisili / Kota</label>
                        <textarea name="address" rows="2" placeholder="Kota atau alamat domisili" class="form-input"><?= e($user['address'] ?? '') ?></textarea>
                    </div>

                    <div style="margin-top:20px; display:flex; justify-content:flex-end;">
                        <button type="submit" class="btn-save">Simpan Perubahan Profil</button>
                    </div>
                </form>
            </div>

            <div id="tab-security" class="settings-card user-tab-pane" style="display:none;">
                <div style="border-bottom:1px solid #E5E7EB; padding-bottom:12px; margin-bottom:20px;">
                    <h3 style="font-family:'Playfair Display',serif; font-size:18px; color:#701C2F; margin:0;">
                        Keamanan Kata Sandi Akun
                    </h3>
                    <p style="font-size:12px; color:#6B7280; margin-top:4px;">
                        Ganti kata sandi login Anda secara berkala untuk menjaga keamanan data undangan dan pesanan.
                    </p>
                </div>

                <form method="POST" action="Pengaturan%20Akun.php">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update_password">

                    <div style="background:#FAF3DE; border:1px solid #E5D7B7; border-radius:14px; padding:16px; margin-bottom:14px;">
                        <label style="font-size:12px; font-weight:bold; color:#701C2F; display:block; margin-bottom:4px;">Masukkan Kata Sandi Lama *</label>
                        <div class="password-wrapper">
                            <input type="password" id="user_curr_pass" name="old_password" required placeholder="Kata sandi saat ini" class="form-input" style="background:#FFF;">
                            <button type="button" class="toggle-password" onclick="togglePasswordVisibility('user_curr_pass', this)" title="Lihat Kata Sandi" aria-label="Lihat Kata Sandi">
                                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div style="background:#FAF3DE; border:1px solid #E5D7B7; border-radius:14px; padding:16px;">
                            <label style="font-size:12px; font-weight:bold; color:#701C2F; display:block; margin-bottom:4px;">Kata Sandi Baru *</label>
                            <div class="password-wrapper">
                                <input type="password" id="user_new_pass" name="new_password" required minlength="6" placeholder="Minimal 6 karakter" class="form-input" style="background:#FFF;">
                                <button type="button" class="toggle-password" onclick="togglePasswordVisibility('user_new_pass', this)" title="Lihat Kata Sandi" aria-label="Lihat Kata Sandi">
                                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div style="background:#FAF3DE; border:1px solid #E5D7B7; border-radius:14px; padding:16px;">
                            <label style="font-size:12px; font-weight:bold; color:#701C2F; display:block; margin-bottom:4px;">Ulangi Kata Sandi Baru *</label>
                            <div class="password-wrapper">
                                <input type="password" id="user_conf_pass" name="confirm_password" required minlength="6" placeholder="Ketik ulang kata sandi baru" class="form-input" style="background:#FFF;">
                                <button type="button" class="toggle-password" onclick="togglePasswordVisibility('user_conf_pass', this)" title="Lihat Kata Sandi" aria-label="Lihat Kata Sandi">
                                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top:20px; display:flex; justify-content:flex-end;">
                        <button type="submit" class="btn-save">Simpan Perubahan Sandi</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        function switchUserTab(tabId, clickedButton) {
            document.querySelectorAll('.user-tab-pane').forEach(function(pane) {
                pane.style.display = 'none';
            });
            document.querySelectorAll('.user-tab-btn').forEach(function(btn) {
                btn.classList.remove('active');
            });
            var target = document.getElementById(tabId);
            if (target) target.style.display = 'block';
            if (clickedButton) clickedButton.classList.add('active');
        }

        function togglePasswordVisibility(inputId, btn) {
            var input = document.getElementById(inputId);
            if (!input || !btn) return;
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3L21 21"></path><path d="M10.58 10.58 A2 2 0 0 0 13.42 13.42"></path><path d="M9.88 4.24 A9.77 9.77 0 0 1 12 4 C17 4 21 8 22 12 C21.59 13.63 20.72 15.15 19.53 16.4"></path><path d="M6.61 6.61 C4.62 7.82 3.1 9.7 2 12 C3 16 7 20 12 20 C13.43 20 14.79 19.69 16.03 19.13"></path></svg>';
                btn.title = 'Sembunyikan Kata Sandi';
                btn.setAttribute('aria-label', 'Sembunyikan Kata Sandi');
            } else {
                input.type = 'password';
                btn.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
                btn.title = 'Lihat Kata Sandi';
                btn.setAttribute('aria-label', 'Lihat Kata Sandi');
            }
        }
    </script>
</body>
</html>
