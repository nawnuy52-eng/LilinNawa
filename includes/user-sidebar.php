<?php
/**
 * User Sidebar Partial (PHP Native — exact match to AI Studio Preview)
 * Expects: $current_user (array), $current_page (string)
 */
$user_name = (string)($current_user['name'] ?? ($_SESSION['name'] ?? 'Pelanggan'));
$user_phone = (string)($current_user['phone'] ?? ($_SESSION['phone'] ?? ''));
$user_avatar = strtoupper(substr(trim($user_name) ?: 'U', 0, 1));
$sidebar_counts = get_user_sidebar_counts((int)($current_user['id'] ?? 0), $user_phone);
$unread_user_chat = $sidebar_counts['unread_user_chat'];
$unread_user_notifications = $sidebar_counts['unread_user_notifications'];
?>
<aside class="user-sidebar">
    <div class="user-sidebar-brand">
        <a href="<?= e(app_url('/User/Main_U/Home.php')) ?>" class="user-sidebar-logo-link">
            <img src="<?= e(app_url('/PV/Logo%20LN.png')) ?>" alt="Logo LilinNawa" class="user-sidebar-logo">
        </a>
    </div>

    <div class="user-sidebar-profile">
        <div class="user-avatar-circle">
            <?= e($user_avatar) ?>
        </div>
        <div class="user-profile-details">
            <div class="user-profile-name"><?= e($user_name) ?></div>
            <div class="user-profile-status"><?= e($user_phone) ?></div>
        </div>
    </div>

    <nav class="user-sidebar-nav">
        <div class="user-nav-group">
            <div class="user-nav-heading">MAIN</div>
            <a href="<?= e(app_url('/User/Main_U/Home.php')) ?>" class="user-nav-item <?= ($current_page === 'Home.php') ? 'active' : '' ?>">
                <span>Home</span>
            </a>
            <a href="<?= e(app_url('/User/Main_U/Katalog%20Template.php')) ?>" class="user-nav-item <?= ($current_page === 'Katalog Template.php') ? 'active' : '' ?>">
                <span>Katalog Template</span>
            </a>
            <a href="<?= e(app_url('/User/Main_U/Layanan%20Custom.php')) ?>" class="user-nav-item <?= ($current_page === 'Layanan Custom.php') ? 'active' : '' ?>">
                <span>Layanan Custom</span>
            </a>
            <a href="<?= e(app_url('/User/Main_U/Status%20%26%20TrackingOrder.php')) ?>" class="user-nav-item <?= (strpos((string)$current_page, 'Status') !== false) ? 'active' : '' ?>">
                <span>Status &amp; Tracking Order</span>
            </a>
            <a href="<?= e(app_url('/User/Main_U/Ulasan.php')) ?>" class="user-nav-item <?= ($current_page === 'Ulasan.php') ? 'active' : '' ?>">
                <span>Ulasan</span>
            </a>
        </div>

        <div class="user-nav-group">
            <div class="user-nav-heading">COMMUNICATION</div>
            <a href="<?= e(app_url('/User/Communication_U/Inbox%20CS.php')) ?>" class="user-nav-item <?= ($current_page === 'Inbox CS.php') ? 'active' : '' ?>">
                <span>Inbox CS</span>
                <?php if ($unread_user_chat > 0): ?>
                    <span class="user-nav-badge"><?= (int)$unread_user_chat ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= e(app_url('/User/Communication_U/Notifikasi.php')) ?>" class="user-nav-item <?= ($current_page === 'Notifikasi.php') ? 'active' : '' ?>">
                <span>Notifikasi</span>
                <?php if ($unread_user_notifications > 0): ?>
                    <span class="user-nav-badge"><?= (int)$unread_user_notifications ?></span>
                <?php endif; ?>
            </a>
        </div>

        <div class="user-nav-group">
            <div class="user-nav-heading">SETTINGS</div>
            <a href="<?= e(app_url('/User/Settings_U/Pengaturan%20Akun.php')) ?>" class="user-nav-item <?= ($current_page === 'Pengaturan Akun.php') ? 'active' : '' ?>">
                <span>Pengaturan &amp; Profil</span>
            </a>
            <a href="<?= e(app_url('/User/Settings_U/Bantuan.php')) ?>" class="user-nav-item <?= ($current_page === 'Bantuan.php') ? 'active' : '' ?>">
                <span>Bantuan &amp; Panduan</span>
            </a>
        </div>
    </nav>

    <div class="user-sidebar-footer">
        <a href="<?= e(app_url('/Login/Logout.php')) ?>" class="btn-sidebar-logout">
            <span>LOGOUT</span>
        </a>
    </div>
</aside>

<script>
window.openModal = function(id) {
    var modal = document.getElementById(id);
    if (modal) modal.style.display = 'flex';
};
window.closeModal = function(id) {
    var modal = document.getElementById(id);
    if (modal) modal.style.display = 'none';
};
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.modal-overlay').forEach(function(overlay) {
        overlay.addEventListener('click', function(ev) {
            if (ev.target === overlay) overlay.style.display = 'none';
        });
    });
    window.addEventListener('keydown', function(ev) {
        if (ev.key === 'Escape') {
            document.querySelectorAll('.modal-overlay').forEach(function(modal) {
                modal.style.display = 'none';
            });
        }
    });
});
</script>
