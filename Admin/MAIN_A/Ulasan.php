<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$adminUser = require_admin();

$ratingFilter = trim((string)($_GET['rating'] ?? 'all'));
if (!in_array($ratingFilter, ['all', '5', '4', '3', '2', '1'], true)) {
    $ratingFilter = 'all';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_die();
    $action = (string)($_POST['action'] ?? '');
    $reviewId = (int)($_POST['review_id'] ?? 0);

    if ($action === 'reply_review' && $reviewId > 0) {
        $adminReply = trim((string)($_POST['admin_reply'] ?? ''));
        if ($adminReply !== '') {
            $stmtGet = $pdo->prepare("SELECT id, user_id, order_id, order_number, template_name FROM reviews WHERE id = ? LIMIT 1");
            $stmtGet->execute([$reviewId]);
            $rev = $stmtGet->fetch();

            if ($rev) {
                $stmtUpd = $pdo->prepare("UPDATE reviews SET admin_reply = ? WHERE id = ?");
                $stmtUpd->execute([$adminReply, $reviewId]);

                if (!empty($rev['user_id'])) {
                    create_notification(
                        'customer',
                        (int)$rev['user_id'],
                        'review',
                        'Balasan Admin untuk Ulasan Anda',
                        'Tim LilinNawa telah membalas ulasan Anda pada pesanan ' . ($rev['order_number'] ?? '') . '.',
                        '../Main_U/Ulasan.php',
                        !empty($rev['order_id']) ? (int)$rev['order_id'] : null
                    );
                }
                set_flash('success', 'Balasan resmi admin untuk ulasan pelanggan berhasil disimpan.');
            }
        }
        redirect('Ulasan.php?rating=' . urlencode($ratingFilter));
    }

    if ($action === 'delete_review' && $reviewId > 0) {
        $stmtGet = $pdo->prepare("SELECT id, template_name FROM reviews WHERE id = ? LIMIT 1");
        $stmtGet->execute([$reviewId]);
        $rev = $stmtGet->fetch();

        if ($rev) {
            $stmtDel = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
            $stmtDel->execute([$reviewId]);
            if (!empty($rev['template_name'])) {
                recalculate_template_rating((string)$rev['template_name']);
            }
            set_flash('success', 'Ulasan berhasil dihapus dan rating template telah disinkronkan ulang.');
        }
        redirect('Ulasan.php?rating=' . urlencode($ratingFilter));
    }
}

$flash = get_flash();
$alert = $flash['message'] ?? '';

if ($ratingFilter === 'all') {
    $stmtList = $pdo->query("SELECT * FROM reviews ORDER BY created_at DESC, id DESC");
    $reviews = $stmtList->fetchAll();
} else {
    $stmtList = $pdo->prepare("SELECT * FROM reviews WHERE rating = ? ORDER BY created_at DESC, id DESC");
    $stmtList->execute([(int)$ratingFilter]);
    $reviews = $stmtList->fetchAll();
}

$csrfToken = generate_csrf_token();
$activeAdminMenu = 'ulasan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ulasan Pelanggan - Admin LilinNawa</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-wrapper">
    <?php include __DIR__ . '/../../includes/admin-sidebar.php'; ?>

    <main class="admin-main">
        <div class="page-title-box">
            <h2>Ulasan &amp; Testimoni Pelanggan</h2>
            <p>Kelola testimoni yang diberikan pembeli, berikan respon balasan resmi LilinNawa yang tampil di portal publik.</p>
        </div>

        <?php if ($alert !== ''): ?>
        <div class="alert-box alert-success alert-dismissible" style="background:#D1FAE5; color:#065F46; padding:12px; border-radius:12px; margin-bottom:20px; font-weight:600;">
            ✓ <?= e($alert) ?>
        </div>
        <?php endif; ?>

        <!-- Toolbar Filter Rating -->
        <div class="table-card" style="padding:14px 20px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                <span style="font-size:12px; font-weight:bold; color:#701C2F;">Filter Rating:</span>
                <a href="Ulasan.php?rating=all" class="btn-admin <?= $ratingFilter === 'all' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:11px; padding:4px 10px;">Semua</a>
                <a href="Ulasan.php?rating=5" class="btn-admin <?= $ratingFilter === '5' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:11px; padding:4px 10px;">⭐⭐⭐⭐⭐ (5)</a>
                <a href="Ulasan.php?rating=4" class="btn-admin <?= $ratingFilter === '4' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:11px; padding:4px 10px;">⭐⭐⭐⭐ (4)</a>
                <a href="Ulasan.php?rating=3" class="btn-admin <?= $ratingFilter === '3' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:11px; padding:4px 10px;">⭐⭐⭐ (3)</a>
            </div>
            <span style="font-size:12px; color:#6B7280; font-weight:600;"><?= count($reviews) ?> Ulasan Ditemukan</span>
        </div>

        <!-- Daftar Kartu Ulasan -->
        <div style="display:flex; flex-direction:column; gap:16px;">
            <?php if (empty($reviews)): ?>
            <div class="table-card" style="text-align:center; padding:36px; color:#9CA3AF;">
                Belum ada ulasan untuk filter yang dipilih.
            </div>
            <?php else: ?>
            <?php foreach ($reviews as $r): ?>
            <div class="table-card" style="margin-bottom:0;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:10px;">
                    <div>
                        <strong style="font-size:15px; color:#701C2F;"><?= e($r['customer_name']) ?></strong>
                        <span class="admin-badge admin-badge-green" style="margin-left:8px;">Pembeli Terverifikasi</span>
                        <div style="font-size:12px; color:#6B7280; margin-top:2px;">
                            Pesanan: <strong><?= e($r['order_number']) ?></strong> &bull; Template: <strong><?= e($r['template_name']) ?></strong>
                        </div>
                    </div>
                    <span style="color:#F59E0B; font-size:18px; font-weight:bold;">
                        <?= str_repeat('★', max(1, min(5, (int)($r['rating'] ?? 5)))) ?>
                    </span>
                </div>

                <div style="background:#F9FAFB; border-left:3px solid #D4AF37; padding:12px 16px; border-radius:4px; font-size:13px; color:#374151; margin-bottom:14px; font-style:italic;">
                    "<?= e($r['comment']) ?>"
                </div>

                <!-- Respon Admin -->
                <?php if (!empty($r['admin_reply'])): ?>
                <div style="background:#FAF3DE; border:1px solid #E2D3AF; border-radius:10px; padding:12px 14px; margin-bottom:12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:4px;">
                        <strong style="color:#701C2F; font-size:11px; text-transform:uppercase;">Balasan Resmi Admin:</strong>
                        <div style="display:flex; gap:10px; align-items:center;">
                            <button type="button" data-id="<?= (int)$r['id'] ?>" data-reply="<?= e((string)$r['admin_reply']) ?>" onclick="openReplyModal(this.dataset.id, this.dataset.reply)" style="background:none; border:none; color:#701C2F; font-size:11px; font-weight:bold; cursor:pointer;">✏️ Ubah Balasan</button>
                            <form method="POST" style="display:inline; margin:0;" onsubmit="return confirm('Yakin ingin menghapus ulasan ini?');">
                                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="delete_review">
                                <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" style="background:none; border:none; color:#BE123C; font-size:11px; font-weight:bold; cursor:pointer;">🗑️ Hapus</button>
                            </form>
                        </div>
                    </div>
                    <p style="font-size:12px; color:#4A101E; margin:0;"><?= e($r['admin_reply']) ?></p>
                </div>
                <?php else: ?>
                <div style="display:flex; gap:10px; align-items:center;">
                    <button type="button" class="btn-admin btn-primary" style="font-size:11px;" data-id="<?= (int)$r['id'] ?>" data-reply="" onclick="openReplyModal(this.dataset.id, this.dataset.reply)">
                        💬 Balas Ulasan Ini
                    </button>
                    <form method="POST" style="display:inline; margin:0;" onsubmit="return confirm('Yakin ingin menghapus ulasan ini?');">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="delete_review">
                        <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                        <button type="submit" class="btn-admin btn-secondary" style="font-size:11px; color:#BE123C; border-color:#FECDD3; background:#FFF1F2;">
                            🗑️ Hapus Ulasan
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Modal Balas Ulasan -->
        <div id="modalReplyReview" class="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>💬 Tanggapan / Balasan Admin</h3>
                    <button type="button" class="btn-close-modal" onclick="closeModal('modalReplyReview')">✕</button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="reply_review">
                        <input type="hidden" name="review_id" id="reply_review_id">

                        <div class="form-field">
                            <label>Pesan Balasan Anda untuk Pelanggan (Tampil di Website)</label>
                            <textarea name="admin_reply" id="reply_admin_text" rows="5" placeholder="Terima kasih banyak atas kepercayaannya Kak! Semoga pernikahannya lancar dan bahagia selalu..." required></textarea>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn-admin btn-secondary" onclick="closeModal('modalReplyReview')">Batal</button>
                        <button type="submit" class="btn-admin btn-primary">Simpan Balasan</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script src="../assets/js/admin.js"></script>
    <script>
    function openReplyModal(id, currentReply) {
        document.getElementById('reply_review_id').value = id;
        document.getElementById('reply_admin_text').value = currentReply || '';
        openModal('modalReplyReview');
    }
    </script>
</body>
</html>
