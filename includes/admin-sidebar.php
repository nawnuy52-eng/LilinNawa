<?php
/**
 * Admin Sidebar Partial (PHP Native — exact match to AI Studio Preview)
 * Expects: $current_admin (array), $current_page (string)
 */
$admin_name = (string)($current_admin['name'] ?? ($_SESSION['name'] ?? 'Administrator'));
$admin_avatar = strtoupper(substr(trim($admin_name) ?: 'A', 0, 1));
$admin_counts = get_admin_sidebar_counts();
$new_orders_count = $admin_counts['new_orders_count'];
$pending_custom_count = $admin_counts['pending_custom_count'];
$unreplied_reviews_count = $admin_counts['unreplied_reviews_count'];
$unread_chats_count = $admin_counts['unread_chats_count'];
$unread_admin_notifications = $admin_counts['unread_admin_notifications'];
?>
<link rel="stylesheet" href="<?= e(app_url('/Admin/sidebar.css')) ?>?v=20261130">

<aside class="admin-sidebar">
    <div class="sidebar-top">
        <div class="sidebar-logo">
            <img src="<?= e(app_url('/PV/Logo%20LN.png')) ?>" alt="Logo LilinNawa">
        </div>

        <div class="sidebar-divider"></div>

        <div class="sidebar-profile">
            <div class="profile-avatar"><?= e($admin_avatar) ?></div>
            <div class="profile-information">
                <div class="profile-name"><?= e($admin_name) ?></div>
                <div class="profile-role">Super Administrator</div>
            </div>
            <?php if ($new_orders_count > 0): ?>
                <div class="profile-badge"><?= (int)$new_orders_count ?> Baru</div>
            <?php endif; ?>
        </div>

        <div class="sidebar-divider profile-divider"></div>
    </div>

    <div class="sidebar-menu-scroll">
        <nav class="sidebar-nav">
            <section class="menu-section" id="admin-sec-main">
                <div class="menu-section-title" onclick="toggleAdminMenu(this)">
                    <div class="menu-title-left">
                        <span class="menu-arrow">▾</span>
                        <span>MAIN</span>
                    </div>
                </div>
                <div class="menu-items">
                    <a href="<?= e(app_url('/Admin/MAIN_A/Home.php')) ?>" class="menu-item <?= ($current_page === 'Home.php') ? 'active' : '' ?>">
                        <span>Home</span>
                    </a>
                    <a href="<?= e(app_url('/Admin/MAIN_A/Order.php')) ?>" class="menu-item <?= ($current_page === 'Order.php') ? 'active' : '' ?>">
                        <span>Manajemen Order</span>
                        <?php if ($new_orders_count > 0): ?><span class="notification-dot"></span><?php endif; ?>
                    </a>
                    <a href="<?= e(app_url('/Admin/MAIN_A/Template.php')) ?>" class="menu-item <?= ($current_page === 'Template.php') ? 'active' : '' ?>">
                        <span>Katalog Template</span>
                    </a>
                    <a href="<?= e(app_url('/Admin/MAIN_A/Layanan%20Custom.php')) ?>" class="menu-item <?= ($current_page === 'Layanan Custom.php') ? 'active' : '' ?>">
                        <span>Layanan Custom</span>
                        <?php if ($pending_custom_count > 0): ?><span class="notification-dot"></span><?php endif; ?>
                    </a>
                    <a href="<?= e(app_url('/Admin/MAIN_A/Analytics.php')) ?>" class="menu-item <?= ($current_page === 'Analytics.php') ? 'active' : '' ?>">
                        <span>Analytics &amp; Omset</span>
                    </a>
                    <a href="<?= e(app_url('/Admin/MAIN_A/Ulasan.php')) ?>" class="menu-item <?= ($current_page === 'Ulasan.php') ? 'active' : '' ?>">
                        <span>Ulasan Pelanggan</span>
                        <?php if ($unreplied_reviews_count > 0): ?><span class="notification-dot"></span><?php endif; ?>
                    </a>
                </div>
            </section>

            <section class="menu-section" id="admin-sec-communication">
                <div class="menu-section-title" onclick="toggleAdminMenu(this)">
                    <div class="menu-title-left">
                        <span class="menu-arrow">▾</span>
                        <span>COMMUNICATION</span>
                    </div>
                </div>
                <div class="menu-items">
                    <a href="<?= e(app_url('/Admin/COMMUNICATION_A/Inbox.php')) ?>" class="menu-item <?= ($current_page === 'Inbox.php') ? 'active' : '' ?>">
                        <span>Inbox Chat CS</span>
                        <?php if ($unread_chats_count > 0): ?><span class="notification-dot green"></span><?php endif; ?>
                    </a>
                    <a href="<?= e(app_url('/Admin/COMMUNICATION_A/Notifikasi.php')) ?>" class="menu-item <?= ($current_page === 'Notifikasi.php') ? 'active' : '' ?>">
                        <span>Notifikasi</span>
                        <?php if ($unread_admin_notifications > 0): ?><span class="notification-dot"></span><?php endif; ?>
                    </a>
                </div>
            </section>

            <section class="menu-section" id="admin-sec-management">
                <div class="menu-section-title" onclick="toggleAdminMenu(this)">
                    <div class="menu-title-left">
                        <span class="menu-arrow">▾</span>
                        <span>MANAGEMENT</span>
                    </div>
                </div>
                <div class="menu-items">
                    <a href="<?= e(app_url('/Admin/MANAGEMENT_A/Customer.php')) ?>" class="menu-item <?= ($current_page === 'Customer.php') ? 'active' : '' ?>">
                        <span>Daftar Customer</span>
                    </a>
                    <a href="<?= e(app_url('/Admin/INVOICE_A/Invoice.php')) ?>" class="menu-item <?= ($current_page === 'Invoice.php') ? 'active' : '' ?>">
                        <span>Invoice</span>
                    </a>
                </div>
            </section>

            <section class="menu-section" id="admin-sec-settings">
                <div class="menu-section-title" onclick="toggleAdminMenu(this)">
                    <div class="menu-title-left">
                        <span class="menu-arrow">▾</span>
                        <span>SETTINGS</span>
                    </div>
                </div>
                <div class="menu-items">
                    <a href="<?= e(app_url('/Admin/SETTINGS_A/Pengaturan.php')) ?>" class="menu-item <?= ($current_page === 'Pengaturan.php') ? 'active' : '' ?>">
                        <span>Pengaturan &amp; Profil</span>
                    </a>
                    <a href="<?= e(app_url('/Admin/SETTINGS_A/Help.php')) ?>" class="menu-item <?= ($current_page === 'Help.php') ? 'active' : '' ?>">
                        <span>Bantuan &amp; Panduan</span>
                    </a>
                </div>
            </section>
        </nav>
    </div>

    <div class="sidebar-footer">
        <a href="<?= e(app_url('/Login/Logout.php')) ?>" class="logout-button">LOGOUT</a>
    </div>
</aside>

<script>
function toggleAdminMenu(element) {
    var section = element.closest('.menu-section');
    if (!section) return;
    var items = section.querySelector('.menu-items');
    var arrow = section.querySelector('.menu-arrow');
    if (!items) return;
    var closed = items.style.display === 'none';
    if (closed) {
        items.style.display = 'block';
        if (arrow) arrow.textContent = '▾';
        localStorage.setItem('admin_menu_' + section.id, 'open');
    } else {
        items.style.display = 'none';
        if (arrow) arrow.textContent = '▸';
        localStorage.setItem('admin_menu_' + section.id, 'closed');
    }
}
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.admin-sidebar .menu-section').forEach(function(section) {
        var items = section.querySelector('.menu-items');
        var arrow = section.querySelector('.menu-arrow');
        var active = section.querySelector('.menu-item.active');
        var saved = localStorage.getItem('admin_menu_' + section.id);
        if (active) {
            items.style.display = 'block';
            if (arrow) arrow.textContent = '▾';
        } else if (saved === 'closed') {
            items.style.display = 'none';
            if (arrow) arrow.textContent = '▸';
        } else {
            items.style.display = 'block';
            if (arrow) arrow.textContent = '▾';
        }
    });
});
</script>
