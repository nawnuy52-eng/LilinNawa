<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$adminUser = require_admin();

// Handle POST send chat reply
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_die();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'send_chat') {
        $roomId = trim((string)($_POST['room_id'] ?? ''));
        $recipientName = trim((string)($_POST['recipient_name'] ?? 'Pelanggan'));
        $recipientPhone = trim((string)($_POST['recipient_phone'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));

        if ($roomId !== '' && $message !== '') {
            $stmtIns = $pdo->prepare(
                "INSERT INTO inbox_messages (room_id, sender_role, sender_name, sender_phone, order_number, message, is_admin, is_read, created_at)
                 VALUES (?, 'admin', 'Tim LilinNawa', ?, '', ?, 1, 0, NOW())"
            );
            $stmtIns->execute([$roomId, $recipientPhone, $message]);

            // Notify customer account if phone matches a registered user
            $digits = clean_digits($recipientPhone);
            if ($digits !== '') {
                $stmtUsers = $pdo->query("SELECT id, phone FROM users WHERE role = 'customer'");
                foreach ($stmtUsers->fetchAll() as $u) {
                    if (clean_digits((string)$u['phone']) === $digits) {
                        create_notification(
                            'customer',
                            (int)$u['id'],
                            'chat',
                            'Balasan Baru dari CS LilinNawa',
                            mb_substr($message, 0, 120),
                            '../Communication_U/Inbox%20CS.php',
                            null
                        );
                        break;
                    }
                }
            }
        }
        redirect('Inbox.php?room=' . urlencode($roomId));
    }
}

// Build rooms list from inbox_messages + registered customers
$roomMap = [];
$stmtRooms = $pdo->query(
    "SELECT room_id, sender_role, sender_name, sender_phone, is_admin, is_read, created_at
     FROM inbox_messages
     ORDER BY created_at DESC, id DESC"
);
foreach ($stmtRooms->fetchAll() as $row) {
    $rid = (string)$row['room_id'];
    if ($rid === '') continue;
    $isAdminMsg = ($row['sender_role'] === 'admin' || (int)$row['is_admin'] === 1);

    if (!isset($roomMap[$rid])) {
        $roomMap[$rid] = [
            'room_id'       => $rid,
            'sender_name'   => $isAdminMsg ? 'Pelanggan' : (string)$row['sender_name'],
            'sender_phone'  => (string)$row['sender_phone'],
            'last_at'       => (string)$row['created_at'],
            'unread_count'  => 0,
        ];
    } else {
        if ($roomMap[$rid]['sender_name'] === 'Pelanggan' && !$isAdminMsg && trim((string)$row['sender_name']) !== '') {
            $roomMap[$rid]['sender_name'] = (string)$row['sender_name'];
        }
        if ($roomMap[$rid]['sender_phone'] === '' && trim((string)$row['sender_phone']) !== '') {
            $roomMap[$rid]['sender_phone'] = (string)$row['sender_phone'];
        }
    }

    if (!$isAdminMsg && (int)$row['is_read'] === 0) {
        $roomMap[$rid]['unread_count']++;
    }
}

// Also ensure customers with orders/accounts appear even if no messages yet
$stmtCust = $pdo->query("SELECT name, phone FROM users WHERE role = 'customer' AND phone <> '' ORDER BY id DESC LIMIT 30");
foreach ($stmtCust->fetchAll() as $c) {
    $rid = normalize_room_id((string)$c['phone']);
    if (!isset($roomMap[$rid])) {
        $roomMap[$rid] = [
            'room_id'      => $rid,
            'sender_name'  => (string)$c['name'],
            'sender_phone' => (string)$c['phone'],
            'last_at'      => '',
            'unread_count' => 0,
        ];
    } elseif ($roomMap[$rid]['sender_name'] === 'Pelanggan') {
        $roomMap[$rid]['sender_name'] = (string)$c['name'];
    }
}

$roomList = array_values($roomMap);

$requestedRoom = trim((string)($_GET['room'] ?? ''));
$activeRoom = '';
$activeContact = ['room_id' => '', 'sender_name' => 'Belum Ada Kontak', 'sender_phone' => ''];

if ($requestedRoom !== '' && isset($roomMap[$requestedRoom])) {
    $activeRoom = $requestedRoom;
    $activeContact = $roomMap[$requestedRoom];
} elseif (!empty($roomList)) {
    $activeRoom = $roomList[0]['room_id'];
    $activeContact = $roomList[0];
} elseif ($requestedRoom !== '') {
    $activeRoom = $requestedRoom;
    $activeContact = ['room_id' => $requestedRoom, 'sender_name' => 'Pelanggan', 'sender_phone' => clean_digits($requestedRoom)];
}

$messages = [];
if ($activeRoom !== '') {
    // Mark incoming customer messages as read
    $stmtMark = $pdo->prepare(
        "UPDATE inbox_messages SET is_read = 1 WHERE room_id = ? AND (sender_role = 'customer' AND is_admin = 0) AND is_read = 0"
    );
    $stmtMark->execute([$activeRoom]);

    $stmtMsg = $pdo->prepare(
        "SELECT * FROM inbox_messages WHERE room_id = ? ORDER BY created_at ASC, id ASC"
    );
    $stmtMsg->execute([$activeRoom]);
    $messages = $stmtMsg->fetchAll();
}

$csrfToken = generate_csrf_token();
$activeAdminMenu = 'inbox';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inbox &amp; Chat CS - Admin LilinNawa</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="inbox.css">
</head>
<body class="admin-wrapper">
    <?php include __DIR__ . '/../../includes/admin-sidebar.php'; ?>

    <main class="admin-main" style="padding-bottom:20px;">
        <div class="page-title-box">
            <h2>Inbox &amp; Customer Support Chat</h2>
            <p>Konsultasi desain custom, konfirmasi data acara, dan tanya jawab langsung dengan customer.</p>
        </div>

        <div class="inbox-container">
            <!-- Sidebar Room Chat -->
            <div class="inbox-rooms">
                <div class="rooms-header">
                    <h4>Percakapan Pelanggan</h4>
                    <small style="color:#6B7280; font-size:11px;"><?= count($roomList) ?> Kontak Aktif</small>
                </div>
                <div class="rooms-list">
                    <?php foreach ($roomList as $c): ?>
                    <a href="Inbox.php?room=<?= urlencode($c['room_id']) ?>" class="room-item <?= $activeRoom === $c['room_id'] ? 'active' : '' ?>">
                        <div class="room-avatar"><?= e(strtoupper(mb_substr($c['sender_name'] ?: 'P', 0, 1))) ?></div>
                        <div class="room-info">
                            <strong class="room-name">
                                <?= e($c['sender_name']) ?>
                                <?php if (!empty($c['unread_count']) && $activeRoom !== $c['room_id']): ?>
                                    <span style="background:#701C2F; color:#FAF3DE; font-size:10px; padding:1px 6px; border-radius:999px; margin-left:4px;"><?= (int)$c['unread_count'] ?></span>
                                <?php endif; ?>
                            </strong>
                            <span class="room-phone"><?= e($c['sender_phone']) ?></span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Area Feed Chat -->
            <div class="inbox-chat-panel">
                <div class="chat-header">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div class="room-avatar"><?= e(strtoupper(mb_substr($activeContact['sender_name'] ?: 'P', 0, 1))) ?></div>
                        <div>
                            <h3 style="font-size:15px; margin:0; color:#701C2F;"><?= e($activeContact['sender_name']) ?></h3>
                            <span style="font-size:11px; color:#6B7280;"><?= e($activeContact['sender_phone']) ?></span>
                        </div>
                    </div>

                    <?php if (!empty($activeContact['sender_phone'])): ?>
                    <a href="https://wa.me/<?= e(format_wa_international($activeContact['sender_phone'])) ?>" target="_blank" rel="noopener" class="btn-admin btn-gold" style="font-size:11px;">
                        🟢 Buka di WhatsApp
                    </a>
                    <?php endif; ?>
                </div>

                <!-- Chat Feed -->
                <div class="chat-feed" id="adminChatFeed">
                    <?php if (empty($messages)): ?>
                        <div style="text-align:center; padding:40px; color:#9CA3AF; font-size:13px;">
                            💬 Belum ada pesan dalam room ini. Ketikkan sapaan di bawah untuk memulai percakapan.
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $m):
                            $isAdminMsg = ($m['sender_role'] === 'admin' || (int)$m['is_admin'] === 1);
                        ?>
                        <div class="chat-bubble <?= $isAdminMsg ? 'bubble-admin' : 'bubble-customer' ?>">
                            <span class="bubble-sender"><?= $isAdminMsg ? '👑 Tim LilinNawa' : e($m['sender_name']) ?></span>
                            <div class="bubble-text"><?= nl2br_safe((string)$m['message']) ?></div>
                            <span class="bubble-time"><?= e(format_time_hm($m['created_at'])) ?></span>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Form Kirim Pesan -->
                <form method="POST" class="chat-form">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="send_chat">
                    <input type="hidden" name="room_id" value="<?= e($activeRoom) ?>">
                    <input type="hidden" name="recipient_name" value="<?= e($activeContact['sender_name']) ?>">
                    <input type="hidden" name="recipient_phone" value="<?= e($activeContact['sender_phone']) ?>">

                    <input type="text" name="message" placeholder="Tuliskan pesan balasan untuk <?= e($activeContact['sender_name']) ?>..." required autocomplete="off" <?= $activeRoom === '' ? 'disabled' : '' ?>>
                    <button type="submit" class="btn-admin btn-primary" <?= $activeRoom === '' ? 'disabled' : '' ?>>Kirim</button>
                </form>
            </div>
        </div>
    </main>

    <script src="../assets/js/admin.js"></script>
    <script>
        var feed = document.getElementById('adminChatFeed');
        if (feed) { feed.scrollTop = feed.scrollHeight; }
    </script>
</body>
</html>
