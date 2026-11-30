<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$currentUser = require_customer();
$user_id = (int)$currentUser['id'];
$user_phone = (string)$currentUser['phone'];

$active_menu = 'notifikasi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_die();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'mark_all_read') {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE recipient_role = ? AND user_id = ?');
        $stmt->execute(['customer', $user_id]);
    } elseif ($action === 'mark_read') {
        $nid = (int)($_POST['notification_id'] ?? 0);
        if ($nid > 0) {
            $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND recipient_role = ? AND user_id = ?');
            $stmt->execute([$nid, 'customer', $user_id]);
        }
    }
    redirect_to('/User/Communication_U/Notifikasi.php');
}

$sidebarCounts = get_user_sidebar_counts($user_id, $user_phone);
$unread_chat = $sidebarCounts['unread_chat'];
$unread_notif = $sidebarCounts['unread_notif'];

$stmt = $pdo->prepare(
    'SELECT * FROM notifications WHERE recipient_role = ? AND user_id = ? ORDER BY id DESC LIMIT 100'
);
$stmt->execute(['customer', $user_id]);
$notifications = $stmt->fetchAll();

$unread_count = 0;
foreach ($notifications as $n) {
    if ((int)($n['is_read'] ?? 0) === 0) {
        $unread_count++;
    }
}

$iconMap = [
    'order' => '📦',
    'order_baru' => '📦',
    'custom' => '✨',
    'custom_order_baru' => '✨',
    'payment' => '💳',
    'refund' => '💸',
    'review' => '⭐',
    'chat' => '💬',
    'system' => '🔔',
];
$cacheBuster = '20260401';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Saya - LilinNawa</title>
    <link rel="stylesheet" href="../sidebar.css?v=<?= e($cacheBuster) ?>">
    <style>
        body.user-layout {
            margin: 0; padding: 0; background-color: #FAF4E4; display: flex; min-height: 100vh;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: #1F2937;
        }
        .user-main-content {
            margin-left: 290px; flex: 1; padding: 28px 36px; max-width: 1200px; box-sizing: border-box;
        }
        @media (max-width: 900px) {
            .user-main-content { margin-left: 70px; padding: 16px; }
        }
        .notif-header {
            background: #FFFFFF; border: 1px solid #E5D7B7; border-radius: 18px; padding: 22px 26px;
            margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 12px;
        }
        .notif-header h2 {
            font-family: 'Playfair Display', Georgia, serif; color: #701C2F; margin: 0 0 4px 0; font-size: 24px;
        }
        .notif-header p { margin: 0; font-size: 13px; color: #6B7280; }
        .notif-card {
            background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 18px; padding: 20px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.02);
        }
        .notif-item {
            display: flex; justify-content: space-between; align-items: flex-start; gap: 14px;
            padding: 14px 16px; border-radius: 14px; border: 1px solid #F3F4F6; margin-bottom: 10px; background: #FFFFFF;
        }
        .notif-item.unread { background: #FAF3DE; border: 1.5px solid #D4AF37; }
        .notif-badge-new {
            display: inline-block; background: #701C2F; color: #FFFFFF; font-size: 10px;
            font-weight: 800; padding: 2px 8px; border-radius: 999px; margin-left: 6px;
        }
        .btn-maroon {
            background: #701C2F; color: #FFFFFF; border: none; padding: 8px 14px; border-radius: 10px;
            font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-cream {
            background: #FAF3DE; color: #701C2F; border: 1px solid #E2D3AF; padding: 6px 12px;
            border-radius: 8px; font-size: 11px; font-weight: 700; cursor: pointer; text-decoration: none;
        }
    </style>
</head>
<body class="user-layout">
    <?php include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

    <main class="user-main-content">
        <div class="notif-header">
            <div>
                <h2>🔔 Notifikasi Pesanan &amp; Layanan</h2>
                <p>Pemberitahuan otomatis mengenai progres pesanan Reguler, penawaran &amp; preview Custom, verifikasi pembayaran, refund, dan balasan CS.</p>
            </div>
            <?php if ($unread_count > 0): ?>
                <form method="POST" action="Notifikasi.php">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="mark_all_read">
                    <button type="submit" class="btn-maroon">✓ Tandai Semua Dibaca (<?= (int)$unread_count ?>)</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="notif-card">
            <?php if (empty($notifications)): ?>
                <div style="text-align:center; padding:36px 16px; color:#9CA3AF;">
                    <div style="font-size:32px; margin-bottom:8px;">🔕</div>
                    <p style="margin:0; font-size:13px;">Belum ada notifikasi baru untuk akun Anda.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $n):
                    $icon = $iconMap[(string)($n['type'] ?? 'system')] ?? '🔔';
                    $targetHref = !empty($n['target_url']) ? app_url((string)$n['target_url']) : '';
                ?>
                <div class="notif-item <?= (int)($n['is_read'] ?? 0) === 0 ? 'unread' : '' ?>">
                    <div style="display:flex; gap:12px; align-items:flex-start;">
                        <span style="font-size:20px; line-height:1.2;"><?= $icon ?></span>
                        <div>
                            <div style="font-size:13px; font-weight:800; color:#701C2F;">
                                <?= e($n['title']) ?>
                                <?php if ((int)($n['is_read'] ?? 0) === 0): ?>
                                    <span class="notif-badge-new">BARU</span>
                                <?php endif; ?>
                            </div>
                            <p style="margin:4px 0 6px 0; font-size:12px; color:#374151; line-height:1.5;"><?= e($n['message']) ?></p>
                            <small style="font-size:11px; color:#9CA3AF;"><?= e($n['created_at'] ?? '') ?></small>
                        </div>
                    </div>
                    <div style="display:flex; gap:6px; flex-shrink:0; align-items:center;">
                        <?php if ($targetHref !== ''): ?>
                            <a href="<?= e($targetHref) ?>" class="btn-maroon" style="padding:6px 12px; font-size:11px;">Lihat Detail →</a>
                        <?php endif; ?>
                        <?php if ((int)($n['is_read'] ?? 0) === 0): ?>
                            <form method="POST" action="Notifikasi.php" style="margin:0;">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="notification_id" value="<?= (int)$n['id'] ?>">
                                <button type="submit" class="btn-cream">Dibaca</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
