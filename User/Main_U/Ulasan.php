<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$currentUser = require_customer();
$user_id = (int)$currentUser['id'];
$user_name = (string)$currentUser['name'];
$user_phone = (string)$currentUser['phone'];

$active_menu = 'ulasan';
$sidebarCounts = get_user_sidebar_counts($user_id, $user_phone);
$unread_chat = $sidebarCounts['unread_chat'];
$unread_notif = $sidebarCounts['unread_notif'];

$msg_status = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'kirim_ulasan') {
    require_csrf_or_die();

    $orderNumber = trim((string)($_POST['order_number'] ?? ''));
    $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $comment = trim((string)($_POST['comment'] ?? ''));

    if ($comment === '') {
        $msg_status = 'Mohon isi teks ulasan Anda terlebih dahulu.';
        $msg_type = 'danger';
    } else {
        $ordStmt = $pdo->prepare('SELECT * FROM orders WHERE order_number = ? AND user_id = ? LIMIT 1');
        $ordStmt->execute([$orderNumber, $user_id]);
        $ord = $ordStmt->fetch();

        $orderIdVal = $ord ? (int)$ord['id'] : null;
        $templateName = $ord ? (string)($ord['template_name'] ?: 'Undangan Digital LilinNawa') : 'Undangan Digital LilinNawa';

        $ins = $pdo->prepare(
            'INSERT INTO reviews (order_id, user_id, order_number, customer_name, template_name, rating, comment, is_published, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())'
        );
        $ins->execute([
            $orderIdVal,
            $user_id,
            $orderNumber !== '' ? $orderNumber : '#LN-BARU',
            $user_name,
            $templateName,
            $rating,
            $comment,
        ]);

        if ($templateName !== '') {
            recalculate_template_rating($templateName);
        }

        create_notification(
            'admin',
            null,
            'review',
            'Ulasan Baru (' . $rating . '/5) dari ' . $user_name,
            mb_substr($comment, 0, 120),
            '/Admin/MAIN_A/Ulasan.php',
            $orderIdVal
        );

        $msg_status = 'Terima kasih! Ulasan dan rating Anda telah berhasil dipublikasikan.';
        $msg_type = 'success';
    }
}

$ordStmt = $pdo->prepare('SELECT id, order_number, template_name FROM orders WHERE user_id = ? ORDER BY id DESC');
$ordStmt->execute([$user_id]);
$my_orders = $ordStmt->fetchAll();

$reviews = $pdo->query('SELECT * FROM reviews WHERE is_published = 1 ORDER BY id DESC')->fetchAll();
$cacheBuster = '20260401';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ulasan &amp; Testimoni - LilinNawa</title>
    <link rel="stylesheet" href="../sidebar.css?v=<?= e($cacheBuster) ?>">
    <link rel="stylesheet" href="ulasan.css?v=<?= e($cacheBuster) ?>">
</head>
<body class="user-layout">
    <?php include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

    <main class="user-main-content">
        <div class="review-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
            <div>
                <h1>⭐ Ulasan &amp; Pengalaman Klien</h1>
                <p>Bagikan kesan dan ulasan Anda tentang kualitas undangan pernikahan digital serta pelayanan tim LN Digital.</p>
            </div>
            <button type="button" onclick="openModal('modalTulisUlasan')" style="background: #721B2F; color: #FFFFFF; border: none; padding: 12px 24px; border-radius: 12px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                ✍️ Tulis Ulasan Pesanan
            </button>
        </div>

        <?php if ($msg_status !== ''): ?>
        <div style="background: <?= $msg_type === 'danger' ? '#FEE2E2' : '#10B981' ?>; color: <?= $msg_type === 'danger' ? '#991B1B' : '#FFFFFF' ?>; border: 1px solid <?= $msg_type === 'danger' ? '#FECACA' : '#059669' ?>; padding: 14px 18px; border-radius: 14px; font-weight: 700; font-size: 13px; margin-bottom: 20px;">
            <?= $msg_type === 'danger' ? '✕' : '✓' ?> <?= e($msg_status) ?>
        </div>
        <?php endif; ?>

        <div class="reviews-grid">
            <?php if (empty($reviews)): ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 48px; background: #FFFFFF; border-radius: 16px; color: #9CA3AF;">
                Belum ada ulasan yang dipublikasikan. Jadilah yang pertama memberikan testimoni!
            </div>
            <?php else: ?>
            <?php foreach ($reviews as $rev):
                $r = min(5, max(0, (int)($rev['rating'] ?? 5)));
            ?>
            <div class="review-item-card">
                <div class="review-card-head">
                    <span class="reviewer-name"><?= e($rev['customer_name']) ?></span>
                    <span class="reviewer-template"><?= e($rev['template_name']) ?></span>
                </div>
                <div class="review-stars">
                    <?= str_repeat('★', $r) . str_repeat('☆', 5 - $r) ?>
                </div>
                <p class="review-comment">"<?= e($rev['comment']) ?>"</p>
                <?php if (!empty($rev['admin_reply'])): ?>
                <div class="admin-reply-box">
                    <strong>Balasan Tim LilinNawa:</strong> <?= e($rev['admin_reply']) ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div id="modalTulisUlasan" class="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>⭐ Tulis Ulasan &amp; Pengalaman</h3>
                    <button type="button" class="btn-close-modal" onclick="closeModal('modalTulisUlasan')">✕</button>
                </div>
                <form method="POST" action="Ulasan.php">
                    <div class="modal-body">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="kirim_ulasan">

                        <div style="display: flex; flex-direction: column; gap: 14px;">
                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #374151; display: block; margin-bottom: 6px;">Pilih Pesanan Anda</label>
                                <select name="order_number" required style="width: 100%; padding: 10px 12px; border: 1px solid #D1D5DB; border-radius: 10px; font-size: 13px; box-sizing: border-box;">
                                    <?php if (!empty($my_orders)): ?>
                                        <?php foreach ($my_orders as $ord): ?>
                                        <option value="<?= e($ord['order_number']) ?>">
                                            <?= e($ord['order_number']) ?> - <?= e($ord['template_name'] ?: 'Undangan') ?>
                                        </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="#LN-BARU">Pesanan Undangan Digital LilinNawa</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #374151; display: block; margin-bottom: 6px;">Beri Rating Bintang</label>
                                <select name="rating" style="width: 100%; padding: 10px 12px; border: 1px solid #D1D5DB; border-radius: 10px; font-size: 13px; box-sizing: border-box;">
                                    <option value="5">⭐⭐⭐⭐⭐ (5/5) Sangat Puas &amp; Elegan</option>
                                    <option value="4">⭐⭐⭐⭐ (4/5) Bagus Sekali &amp; Cepat</option>
                                    <option value="3">⭐⭐⭐ (3/5) Cukup Baik</option>
                                    <option value="2">⭐⭐ (2/5) Perlu Peningkatan</option>
                                    <option value="1">⭐ (1/5) Kurang Puas</option>
                                </select>
                            </div>

                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #374151; display: block; margin-bottom: 6px;">Ulasan &amp; Testimoni Anda *</label>
                                <textarea name="comment" required rows="4" placeholder="Ceritakan pengalaman Anda mengenai tampilan desain, kecepatan pengerjaan, dan kemudahan membagikan undangan..." style="width: 100%; padding: 12px; border: 1px solid #D1D5DB; border-radius: 12px; font-size: 13px; box-sizing: border-box;"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn-admin btn-secondary" onclick="closeModal('modalTulisUlasan')">Batal</button>
                        <button type="submit" class="btn-save-event">Kirim Ulasan</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
    if (typeof window.openModal !== 'function') {
        window.openModal = function(id) {
            var el = document.getElementById(id);
            if (el) { el.style.display = 'flex'; el.classList.add('active'); }
        };
    }
    if (typeof window.closeModal !== 'function') {
        window.closeModal = function(id) {
            var el = document.getElementById(id);
            if (el) { el.style.display = 'none'; el.classList.remove('active'); }
        };
    }
    </script>
</body>
</html>
