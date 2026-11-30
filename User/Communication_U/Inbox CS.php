<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$currentUser = require_customer();
$user_id = (int)$currentUser['id'];
$user_name = (string)$currentUser['name'];
$user_phone = (string)$currentUser['phone'];

$active_menu = 'inbox';
$store = get_store_settings();
$room_id = normalize_phone_room_id($user_phone);
$orderContext = trim((string)($_GET['order'] ?? ''));

// Mark admin messages in this room as read
$markStmt = $pdo->prepare('UPDATE inbox_messages SET is_read = 1 WHERE room_id = ? AND is_admin = 1 AND is_read = 0');
$markStmt->execute([$room_id]);

// Handle sending a new message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_message') {
    require_csrf_or_die();

    $message = trim((string)($_POST['message'] ?? ''));
    $orderNum = trim((string)($_POST['order_number'] ?? $orderContext));

    if ($message !== '') {
        $ins = $pdo->prepare(
            'INSERT INTO inbox_messages (room_id, sender_role, sender_name, sender_phone, order_number, message, is_admin, is_read, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 0, 0, NOW())'
        );
        $ins->execute([
            $room_id,
            'customer',
            $user_name,
            $user_phone,
            $orderNum,
            $message,
        ]);

        create_notification(
            'admin',
            null,
            'chat',
            'Pesan CS Baru dari ' . $user_name,
            mb_substr($message, 0, 140),
            '/Admin/COMMUNICATION_A/Inbox.php?room=' . urlencode($room_id),
            null
        );
    }

    $redir = '/User/Communication_U/Inbox%20CS.php' . ($orderNum !== '' ? ('?order=' . urlencode($orderNum)) : '');
    redirect_to($redir);
}

$sidebarCounts = get_user_sidebar_counts($user_id, $user_phone);
$unread_chat = $sidebarCounts['unread_chat'];
$unread_notif = $sidebarCounts['unread_notif'];

$msgStmt = $pdo->prepare('SELECT * FROM inbox_messages WHERE room_id = ? ORDER BY id ASC');
$msgStmt->execute([$room_id]);
$messages = $msgStmt->fetchAll();

$waUrl = whatsapp_link(
    $store['phone_whatsapp'] ?? '081252200386',
    'Halo Admin LilinNawa, saya ingin konsultasi pesanan ' . $orderContext
);
$cacheBuster = '20260401';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inbox CS - LN Digital</title>
    <link rel="stylesheet" href="../sidebar.css?v=<?= e($cacheBuster) ?>">
    <link rel="stylesheet" href="inbox%20cs.css?v=<?= e($cacheBuster) ?>">
</head>
<body class="user-layout">
    <?php include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

    <main class="user-main-content">
        <div class="inbox-header">
            <h1>💬 Inbox CS &amp; Konsultasi Desain</h1>
            <p>Ruang diskusi langsung antara Anda dan tim desainer LilinNawa untuk revisi materi, musik latar, dan koordinasi preview undangan.</p>
        </div>

        <div class="chat-window">
            <div class="chat-window-head">
                <div class="cs-info">
                    <div class="cs-avatar">CS</div>
                    <div>
                        <div class="cs-name">Customer Support LilinNawa</div>
                        <div class="cs-status">
                            Online • Membantu Klien
                            <?php if ($orderContext !== ''): ?>
                                • <strong style="color:#701C2F;">Konsultasi <?= e($orderContext) ?></strong>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer" style="background:#25D366; color:#FFFFFF; padding:6px 14px; border-radius:10px; font-size:12px; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                        <span>Chat via WA</span>
                    </a>
                    <div class="room-id-tag">ID: <?= e($room_id) ?></div>
                </div>
            </div>

            <div class="chat-messages" id="chatBox">
                <?php if (empty($messages)): ?>
                    <div style="text-align:center; padding:32px 16px; color:#9CA3AF; font-size:13px;">
                        Belum ada percakapan. Kirim pesan pertama Anda ke tim Customer Support LilinNawa!
                    </div>
                <?php endif; ?>
                <?php foreach ($messages as $m): ?>
                    <div class="chat-bubble <?= ($m['sender_role'] ?? '') === 'customer' ? 'customer' : 'admin' ?>">
                        <span class="sender-label"><?= e($m['sender_name']) ?><?php if (!empty($m['order_number'])): ?> • <?= e($m['order_number']) ?><?php endif; ?></span>
                        <div><?= nl2br(e($m['message'])) ?></div>
                        <span class="msg-time"><?= e(format_time_hm($m['created_at'] ?? '')) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <form method="POST" action="Inbox%20CS.php<?= $orderContext !== '' ? ('?order=' . urlencode($orderContext)) : '' ?>" class="chat-input-bar">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="send_message">
                <input type="hidden" name="order_number" value="<?= e($orderContext) ?>">
                <input type="text" name="message" required placeholder="Ketik pesan Anda ke desainer LilinNawa..." autocomplete="off">
                <button type="submit" class="btn-send-chat">Kirim Pesan</button>
            </form>
        </div>
    </main>

    <script>
        const box = document.getElementById('chatBox');
        if (box) {
            box.scrollTop = box.scrollHeight;
        }
    </script>
</body>
</html>
