<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$adminUser = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_die();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'mark_all_read') {
        $pdo->exec("UPDATE notifications SET is_read = 1 WHERE recipient_role = 'admin' AND is_read = 0");
        redirect('Notifikasi.php');
    }

    if ($action === 'mark_read') {
        $notifId = (int)($_POST['notification_id'] ?? 0);
        if ($notifId > 0) {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND recipient_role = 'admin'");
            $stmt->execute([$notifId]);
        }
        redirect('Notifikasi.php');
    }
}

$stmtNotif = $pdo->query(
    "SELECT * FROM notifications WHERE recipient_role = 'admin' ORDER BY created_at DESC, id DESC LIMIT 100"
);
$adminNotifications = $stmtNotif->fetchAll();

$unreadCount = 0;
foreach ($adminNotifications as $n) {
    if ((int)$n['is_read'] === 0) {
        $unreadCount++;
    }
}

$stmtLatest = $pdo->query(
    "SELECT id, order_number, customer_name, template_name, type, total_price, created_at
     FROM orders
     ORDER BY created_at DESC, id DESC
     LIMIT 15"
);
$latestOrders = $stmtLatest->fetchAll();

$iconMap = [
    'order'   => '📦',
    'custom'  => '✨',
    'payment' => '💳',
    'refund'  => '💸',
    'review'  => '⭐',
    'chat'    => '💬',
    'system'  => '🔔',
];

$csrfToken = generate_csrf_token();
$activeAdminMenu = 'notifikasi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Sistem - Admin LilinNawa</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-wrapper">
    <?php include __DIR__ . '/../../includes/admin-sidebar.php'; ?>

    <main class="admin-main">
        <div class="page-title-box" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div>
                <h2>Notifikasi &amp; Log Aktivitas Sistem</h2>
                <p>Pemberitahuan real-time pesanan Reguler &amp; Custom, verifikasi pembayaran, pengajuan refund, chat CS, dan ulasan pelanggan.</p>
            </div>
            <?php if ($unreadCount > 0): ?>
                <form method="POST" action="" style="margin:0;">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="mark_all_read">
                    <button type="submit" class="btn-admin btn-primary">✓ Tandai Semua Dibaca (<?= (int)$unreadCount ?>)</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="table-card">
            <h3 style="font-family:'Playfair Display',serif; font-size:18px; color:#701C2F; margin-bottom:16px;">
                🔔 Pusat Notifikasi Admin (<?= (int)$unreadCount ?> Belum Dibaca)
            </h3>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <?php if (empty($adminNotifications)): ?>
                    <p style="color:#9CA3AF; font-size:13px; text-align:center; padding:18px;">Belum ada notifikasi sistem.</p>
                <?php else: ?>
                    <?php foreach ($adminNotifications as $n):
                        $icon = $iconMap[$n['type'] ?? 'system'] ?? '🔔';
                        $isUnread = ((int)$n['is_read'] === 0);
                        $targetUrl = trim((string)($n['target_url'] ?? ''));
                        // Normalize absolute root target_url if stored with leading /Admin/
                        if ($targetUrl !== '' && strpos($targetUrl, '/Admin/') === 0) {
                            $targetUrl = '..' . substr($targetUrl, strlen('/Admin'));
                        }
                    ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; padding:13px 16px; background:<?= $isUnread ? '#FAF3DE' : '#FFFFFF' ?>; border:<?= $isUnread ? '1.5px solid #D4AF37' : '1px solid #E5E7EB' ?>; border-radius:12px;">
                        <div style="display:flex; align-items:flex-start; gap:12px;">
                            <span style="font-size:20px;"><?= $icon ?></span>
                            <div>
                                <strong style="color:#701C2F; font-size:13px;">
                                    <?= e($n['title']) ?>
                                    <?php if ($isUnread): ?>
                                        <span class="admin-badge admin-badge-maroon" style="margin-left:6px; font-size:9px;">BARU</span>
                                    <?php endif; ?>
                                </strong>
                                <p style="font-size:12px; color:#4A101E; margin:3px 0 4px 0;"><?= e($n['message']) ?></p>
                                <small style="font-size:11px; color:#9CA3AF;"><?= e($n['created_at']) ?></small>
                            </div>
                        </div>
                        <div style="display:flex; gap:6px; align-items:center;">
                            <?php if ($targetUrl !== ''): ?>
                                <a href="<?= e($targetUrl) ?>" class="btn-admin btn-primary" style="font-size:11px; padding:6px 12px;">Buka &rarr;</a>
                            <?php endif; ?>
                            <?php if ($isUnread): ?>
                                <form method="POST" action="" style="margin:0;">
                                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="mark_read">
                                    <input type="hidden" name="notification_id" value="<?= (int)$n['id'] ?>">
                                    <button type="submit" class="btn-admin btn-secondary" style="font-size:11px; padding:6px 10px;">Tandai Dibaca</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="table-card">
            <h3 style="font-family:'Playfair Display',serif; font-size:18px; color:#701C2F; margin-bottom:16px;">Log Aktivitas Pesanan Terakhir</h3>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <?php foreach ($latestOrders as $o): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 16px; background:#FFFFFF; border:1px solid #E5E7EB; border-radius:12px;">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <span style="font-size:18px;"><?= ($o['type'] ?? '') === 'custom' ? '✨' : '📦' ?></span>
                        <div>
                            <strong style="color:#701C2F; font-size:13px;"><?= e($o['order_number']) ?> &mdash; <?= e($o['customer_name']) ?></strong>
                            <p style="font-size:12px; color:#6B7280; margin:2px 0 0 0;">
                                <?= e($o['template_name']) ?> &bull; <?= (($o['type'] ?? '') === 'custom' && (int)($o['total_price'] ?? 0) === 0) ? 'Menunggu Penawaran' : e(format_rupiah($o['total_price'])) ?>
                            </p>
                        </div>
                    </div>
                    <a href="<?= ($o['type'] ?? '') === 'custom' ? ('../MAIN_A/Layanan%20Custom.php?detail=' . (int)$o['id']) : ('../MAIN_A/Order.php?search=' . urlencode((string)$o['order_number'])) ?>" class="btn-admin btn-secondary" style="font-size:11px;">Kelola</a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <script src="../assets/js/admin.js"></script>
</body>
</html>
