<?php
/**
 * Manajemen Order & Kelola Refund — Admin LilinNawa (PHP Native + MySQL)
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

$current_admin = require_admin();
$current_page = 'Order.php';
$store = get_store_settings();
$alert = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_die();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_order') {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $stCheck = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stCheck->execute([$orderId]);
        $existing = $stCheck->fetch();

        if ($existing && $existing['status'] !== 'dibatalkan' && $existing['type'] !== 'custom') {
            $customerName = trim((string)($_POST['customer_name'] ?? $existing['customer_name']));
            $customerPhone = trim((string)($_POST['customer_phone'] ?? $existing['customer_phone']));
            $status = (string)($_POST['status'] ?? $existing['status']);
            $allowedStatuses = ['pilih_template','konsultasi','data_terkirim','diproses','undangan_jadi','dikirim','selesai','dibatalkan'];
            if (!in_array($status, $allowedStatuses, true)) {
                $status = (string)$existing['status'];
            }
            $payStatus = (string)($_POST['payment_status'] ?? $existing['payment_status']);
            if (!in_array($payStatus, ['pending','lunas','dibatalkan'], true)) {
                $payStatus = (string)$existing['payment_status'];
            }
            $totalPrice = max(0, (int)($_POST['total_price'] ?? $existing['total_price']));
            $stepIndex = max(0, min(5, (int)($_POST['step_index'] ?? $existing['step_index'])));
            $resultLink = trim((string)($_POST['result_link'] ?? ''));
            if ($resultLink !== '' && !is_valid_http_url($resultLink)) {
                $resultLink = (string)($existing['result_link'] ?? '');
            }
            $cancelReason = trim((string)($_POST['cancel_reason'] ?? ''));

            if ($status === 'dibatalkan') {
                $stepIndex = 0;
            }

            $pdo->beginTransaction();
            try {
                $upd = $pdo->prepare(
                    'UPDATE orders
                     SET customer_name = ?, customer_phone = ?, status = ?, step_index = ?,
                         payment_status = ?, total_price = ?, result_link = ?, cancel_reason = ?,
                         updated_at = NOW()
                     WHERE id = ?'
                );
                $upd->execute([
                    $customerName,
                    $customerPhone,
                    $status,
                    $stepIndex,
                    $payStatus,
                    $totalPrice,
                    $resultLink,
                    $cancelReason !== '' ? $cancelReason : null,
                    $orderId,
                ]);

                // Sync invoice status & total
                $invPay = ($status === 'dibatalkan') ? 'dibatalkan' : ($payStatus === 'lunas' ? 'lunas' : 'pending');
                $invUpd = $pdo->prepare(
                    'UPDATE invoices
                     SET subtotal = ?, total_amount = ?, payment_status = ?,
                         paid_at = IF(? = "lunas" AND paid_at IS NULL, NOW(), paid_at)
                     WHERE order_id = ?'
                );
                $invUpd->execute([$totalPrice, $totalPrice, $invPay, $invPay, $orderId]);

                if (!empty($existing['user_id'])) {
                    $notifMsg = 'Pesanan ' . $existing['order_number'] . ' diperbarui oleh Admin (Status: ' . $status . ', Pembayaran: ' . strtoupper($payStatus) . ').';
                    if ($resultLink !== '') {
                        $notifMsg .= ' Link website undangan Anda sudah siap dibuka!';
                    }
                    create_notification(
                        'customer',
                        (int)$existing['user_id'],
                        'order_update',
                        'Pembaruan Pesanan ' . $existing['order_number'],
                        $notifMsg,
                        '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode((string)$existing['order_number']),
                        $orderId
                    );
                }

                $pdo->commit();
                $alert = 'Pesanan ' . $existing['order_number'] . ' berhasil diperbarui dan disinkronkan ke dashboard customer.';
            } catch (Throwable $ex) {
                $pdo->rollBack();
                $alert = 'Gagal memperbarui pesanan: ' . $ex->getMessage();
            }
        }
    } elseif ($action === 'manage_refund') {
        $refundId = (int)($_POST['refund_id'] ?? 0);
        $stRf = $pdo->prepare(
            'SELECT r.*, o.user_id, o.order_number AS ord_no, o.status AS ord_status
             FROM refund_requests r
             LEFT JOIN orders o ON o.id = r.order_id
             WHERE r.id = ? LIMIT 1'
        );
        $stRf->execute([$refundId]);
        $rf = $stRf->fetch();

        if ($rf && !in_array($rf['status'], ['selesai', 'ditolak'], true)) {
            $newStatus = (string)($_POST['refund_status'] ?? $rf['status']);
            if (!in_array($newStatus, ['diajukan','disetujui','diproses_transfer','selesai','ditolak'], true)) {
                $newStatus = (string)$rf['status'];
            }
            $proof = trim((string)($_POST['transfer_proof'] ?? ''));
            $adminNotes = trim((string)($_POST['admin_notes'] ?? ''));
            $ordId = (int)$rf['order_id'];

            $pdo->beginTransaction();
            try {
                $pdo->prepare(
                    'UPDATE refund_requests SET status = ?, transfer_proof = ?, admin_notes = ?, processed_at = NOW() WHERE id = ?'
                )->execute([$newStatus, $proof !== '' ? $proof : '', $adminNotes !== '' ? $adminNotes : null, $refundId]);

                $pdo->prepare(
                    'UPDATE orders SET refund_status = ?, refund_amount = ?, updated_at = NOW() WHERE id = ?'
                )->execute([$newStatus, (int)$rf['refund_amount'], $ordId]);

                if ($newStatus === 'selesai') {
                    $pdo->prepare("UPDATE orders SET status = 'dibatalkan' WHERE id = ?")->execute([$ordId]);
                }

                if (!empty($rf['user_id'])) {
                    $ordNo = (string)($rf['order_number'] ?: $rf['ord_no']);
                    create_notification(
                        'customer',
                        (int)$rf['user_id'],
                        'refund',
                        'Update Status Refund ' . $ordNo,
                        'Status pengajuan refund Anda berubah menjadi: ' . strtoupper(str_replace('_', ' ', $newStatus)) . ($adminNotes !== '' ? ' — ' . $adminNotes : ''),
                        '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode($ordNo),
                        $ordId
                    );
                }

                $pdo->commit();
                $alert = 'Status refund berhasil diperbarui menjadi ' . strtoupper(str_replace('_', ' ', $newStatus)) . '.';
            } catch (Throwable $ex) {
                $pdo->rollBack();
                $alert = 'Gagal memproses refund: ' . $ex->getMessage();
            }
        }
    }
}

$active_tab = (($_GET['tab'] ?? 'orders') === 'refunds') ? 'refunds' : 'orders';
$search = trim((string)($_GET['search'] ?? ''));
$status_filter = (string)($_GET['status_filter'] ?? 'all');

$metrics = compute_revenue_metrics();
$total_revenue = (int)$metrics['netRevenue'];
$topTemplates = $pdo->query(
    "SELECT template_name AS name, COUNT(*) AS cnt
     FROM orders
     WHERE payment_status = 'lunas' AND status != 'dibatalkan' AND template_name IS NOT NULL AND template_name != ''
     GROUP BY template_name
     ORDER BY cnt DESC
     LIMIT 3"
)->fetchAll();

// Query orders
$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.template_name LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($status_filter === 'baru') {
    $where[] = "o.status IN ('pilih_template','konsultasi','data_terkirim')";
} elseif ($status_filter === 'proses') {
    $where[] = "o.status IN ('diproses','undangan_jadi')";
} elseif ($status_filter === 'selesai') {
    $where[] = "o.status IN ('dikirim','selesai')";
} elseif ($status_filter === 'dibatalkan') {
    $where[] = "o.status = 'dibatalkan'";
}

$sqlOrders = 'SELECT o.*, d.nama_acara
              FROM orders o
              LEFT JOIN order_event_details d ON d.order_id = o.id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY o.id DESC';
$stOrders = $pdo->prepare($sqlOrders);
$stOrders->execute($params);
$orders_list = $stOrders->fetchAll();

// Query refunds
$refunds_list = $pdo->query(
    'SELECT r.*, o.order_number AS ord_no, o.customer_name AS ord_customer_name, o.customer_phone AS ord_customer_phone
     FROM refund_requests r
     LEFT JOIN orders o ON o.id = r.order_id
     ORDER BY r.id DESC'
)->fetchAll();

$pending_refund_count = 0;
$refund_transfer_count = 0;
$refund_selesai_count = 0;
$refund_total_nominal = 0;
foreach ($refunds_list as &$rfItem) {
    if (empty($rfItem['customer_name'])) $rfItem['customer_name'] = $rfItem['ord_customer_name'] ?? '-';
    if (empty($rfItem['customer_phone'])) $rfItem['customer_phone'] = $rfItem['ord_customer_phone'] ?? '';
    $st = (string)($rfItem['status'] ?? 'diajukan');
    if ($st === 'diajukan') $pending_refund_count++;
    elseif ($st === 'diproses_transfer' || $st === 'disetujui') $refund_transfer_count++;
    elseif ($st === 'selesai') {
        $refund_selesai_count++;
        $refund_total_nominal += (int)$rfItem['refund_amount'];
    }
}
unset($rfItem);
$est_process_time = (string)($store['est_process_time'] ?? '24 - 48 Jam');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Order &amp; Kelola Refund - Admin LilinNawa</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="order.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .nav-tabs-bar { display:flex; gap:10px; margin-bottom:24px; border-bottom:2px solid #E5E7EB; padding-bottom:12px; flex-wrap:wrap; }
        .tab-btn { padding:10px 20px; border-radius:12px; font-size:13px; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:8px; transition:all 0.2s ease; }
        .tab-btn.active { background:#701C2F; color:#FFFFFF; box-shadow:0 4px 12px rgba(112,28,47,0.2); }
        .tab-btn.inactive { background:#FFFFFF; color:#4B5563; border:1px solid #D1D5DB; }
        .tab-btn.inactive:hover { background:#F9FAFB; color:#111827; }
        .kpi-cards-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-bottom:24px; }
        .kpi-card { background:#FFFFFF; border-radius:18px; padding:18px 20px; border:1px solid #E5E7EB; box-shadow:0 4px 14px rgba(0,0,0,0.03); display:flex; flex-direction:column; justify-content:space-between; }
        .kpi-title { font-size:11px; font-weight:700; color:#6B7280; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:4px; display:block; }
        .kpi-value { font-size:22px; font-weight:800; color:#701C2F; font-family:'Playfair Display', serif; }
        .step-colored-badge { display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:9999px; font-size:11px; font-weight:700; white-space:nowrap; }
        .step-dot { width:7px; height:7px; border-radius:50%; display:inline-block; }
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); backdrop-filter:blur(4px); z-index:9999; align-items:center; justify-content:center; padding:16px; }
        .modal-content { background:#FFFFFF; width:100%; max-width:650px; max-height:90vh; overflow-y:auto; border-radius:20px; padding:26px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25); box-sizing:border-box; }
    </style>
</head>
<body class="admin-wrapper" style="margin:0; font-family:'Plus Jakarta Sans',sans-serif; background-color:#F8FAFC;">
    <?php include dirname(__DIR__, 2) . '/includes/admin-sidebar.php'; ?>

    <main class="admin-main" style="padding:24px 32px; max-width:1300px; box-sizing:border-box;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
            <div>
                <h1 style="font-family:'Playfair Display',serif; font-size:26px; color:#111827; margin:0;">
                    Manajemen Order &amp; Kelola Refund LilinNawa
                </h1>
                <p style="font-size:13px; color:#6B7280; margin:4px 0 0;">
                    Kelola tahapan pesanan, bagikan link website ke customer, serta kelola dan setujui pengajuan refund pelanggan secara lengkap.
                </p>
            </div>
        </div>

        <?php if ($alert !== ''): ?>
        <div style="padding:14px 18px; border-radius:12px; background:#ECFDF5; border:1px solid #A7F3D0; color:#065F46; font-size:13px; font-weight:700; margin-bottom:20px; display:flex; align-items:center; gap:8px;">
            <span>✓</span>
            <div><?= e($alert) ?></div>
        </div>
        <?php endif; ?>

        <div class="nav-tabs-bar">
            <a href="Order.php?tab=orders" class="tab-btn <?= $active_tab === 'orders' ? 'active' : 'inactive' ?>">
                <span>📦 Manajemen Semua Pesanan</span>
            </a>
            <a href="Order.php?tab=refunds" class="tab-btn <?= $active_tab === 'refunds' ? 'active' : 'inactive' ?>">
                <span>💸 Kelola Pengajuan Refund Pelanggan</span>
                <?php if ($pending_refund_count > 0): ?>
                    <span style="background:#EF4444; color:#FFF; font-size:10px; font-weight:800; padding:2px 7px; border-radius:99px;"><?= (int)$pending_refund_count ?> Butuh Review</span>
                <?php endif; ?>
            </a>
        </div>

        <?php if ($active_tab === 'orders'): ?>
        <div class="kpi-cards-grid">
            <div class="kpi-card" style="border-left:4px solid #701C2F;">
                <div>
                    <span class="kpi-title">Total Omset Bersih (Net)</span>
                    <div class="kpi-value"><?= e(format_rupiah($total_revenue)) ?></div>
                </div>
                <div style="font-size:11px; color:#059669; font-weight:600; margin-top:6px;">
                    Gross <?= e(format_rupiah($metrics['grossPaidRevenue'])) ?> &minus; Refund <?= e(format_rupiah($metrics['completedRefundAmount'])) ?>
                </div>
            </div>

            <div class="kpi-card" style="border-left:4px solid #059669;">
                <div>
                    <span class="kpi-title">Waktu Target Selesai</span>
                    <div class="kpi-value" style="color:#059669; font-size:17px;"><?= e($est_process_time) ?></div>
                </div>
                <div style="font-size:11px; color:#059669; margin-top:6px;">Target pengerjaan reguler</div>
            </div>

            <div class="kpi-card" style="border-left:4px solid #F59E0B;">
                <div>
                    <span class="kpi-title">Pengajuan Refund Reguler</span>
                    <div class="kpi-value" style="color:#D97706;"><?= count($refunds_list) ?> Pengajuan</div>
                </div>
                <div style="font-size:11px; color:#D97706; margin-top:6px;"><?= (int)$pending_refund_count ?> menunggu persetujuan</div>
            </div>

            <div class="kpi-card" style="border-left:4px solid #3B82F6;">
                <div>
                    <span class="kpi-title">Pilihan Favorit Pelanggan</span>
                    <div style="font-size:12px; font-weight:700; color:#1F2937; margin-top:4px; line-height:1.4;">
                        <?php if (!empty($topTemplates)): ?>
                            <?php foreach (array_slice($topTemplates, 0, 2) as $idx => $tp): ?>
                                <?= ($idx + 1) . '. ' . e($tp['name']) . ' (' . (int)$tp['cnt'] . 'x)' ?><?php if ($idx === 0 && count($topTemplates) > 1): ?><br><?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            Belum ada transaksi lunas
                        <?php endif; ?>
                    </div>
                </div>
                <div style="font-size:10px; color:#6B7280; margin-top:4px;">Top template terlaris (live)</div>
            </div>
        </div>

        <div style="background:#FFFFFF; padding:14px; border-radius:16px; border:1px solid #E5E7EB; margin-bottom:20px;">
            <form method="GET" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
                <input type="hidden" name="tab" value="orders">
                <input type="text" name="search" id="orderLiveSearch" oninput="filterOrdersLive()" value="<?= e($search) ?>" placeholder="Cari: No. Order, Nama, WhatsApp, Template..." style="flex:1; min-width:240px; padding:10px 14px; border:1px solid #D1D5DB; border-radius:10px; font-size:13px;">
                <select name="status_filter" style="padding:10px 14px; border:1px solid #D1D5DB; border-radius:10px; font-size:13px; font-weight:600; cursor:pointer;" onchange="this.form.submit()">
                    <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>Semua Status</option>
                    <option value="baru" <?= $status_filter === 'baru' ? 'selected' : '' ?>>Order Baru (Step 1-3)</option>
                    <option value="proses" <?= $status_filter === 'proses' ? 'selected' : '' ?>>Sedang Pengerjaan (Step 4-5)</option>
                    <option value="selesai" <?= $status_filter === 'selesai' ? 'selected' : '' ?>>Selesai (Jadi)</option>
                    <option value="dibatalkan" <?= $status_filter === 'dibatalkan' ? 'selected' : '' ?>>🚫 Dibatalkan</option>
                </select>
                <button type="submit" class="btn-admin btn-primary" style="padding:10px 20px; background:#701C2F; color:#FFF; border:none; border-radius:10px; font-weight:700; cursor:pointer;">Cari</button>
                <?php if ($search !== '' || $status_filter !== 'all'): ?>
                    <a href="Order.php?tab=orders" class="btn-admin btn-secondary" style="padding:10px 16px; background:#F3F4F6; color:#374151; border:1px solid #D1D5DB; border-radius:10px; text-decoration:none; font-weight:700;">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div style="background:#FFFFFF; border-radius:18px; border:1px solid #E5E7EB; padding:20px; box-shadow:0 4px 16px rgba(0,0,0,0.02); overflow-x:auto;">
            <table class="admin-table" style="width:100%; border-collapse:collapse; font-size:13px;">
                <thead>
                    <tr style="border-bottom:2px solid #F3F4F6; text-align:left; color:#6B7280; font-size:11px; text-transform:uppercase;">
                        <th style="padding:12px 10px;">No. Order</th>
                        <th style="padding:12px 10px;">Pelanggan &amp; Kontak</th>
                        <th style="padding:12px 10px;">Layanan / Acara</th>
                        <th style="padding:12px 10px;">Tahapan Alur (6-Step)</th>
                        <th style="padding:12px 10px;">Pembayaran</th>
                        <th style="padding:12px 10px;">Total</th>
                        <th style="padding:12px 10px;">Link Website</th>
                        <th style="padding:12px 10px; text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders_list)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding:48px 20px; color:#9CA3AF;">
                            <div style="font-size:36px; margin-bottom:8px;">📦</div>
                            <strong style="font-size:15px; color:#374151; display:block;">Belum ada data pesanan</strong>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($orders_list as $row):
                        $customB = ($row['type'] === 'custom') ? build_custom_order_bundle($row) : null;
                        $badge = $customB ? $customB['stepBadge'] : get_step_badge((string)$row['status'], (int)($row['step_index'] ?? 0));
                        $safeOrderLink = safe_http_url($row['result_link'] ?? '');
                    ?>
                    <tr style="border-bottom:1px solid #F3F4F6;">
                        <td style="padding:14px 10px;">
                            <strong style="color:#701C2F; font-size:13px; font-weight:800;"><?= e($row['order_number']) ?></strong>
                            <?php if ($row['type'] === 'custom'): ?>
                                <span style="display:block; font-size:9.5px; font-weight:800; color:#501320; background:#F3DC96; padding:2px 6px; border-radius:4px; width:fit-content; margin-top:3px;">CUSTOM BESPOKE</span>
                            <?php endif; ?>
                            <?php if (($row['refund_status'] ?? 'none') !== 'none'): ?>
                                <span style="display:block; font-size:9.5px; font-weight:800; color:#BE123C; background:#FFE4E6; padding:2px 6px; border-radius:4px; width:fit-content; margin-top:3px;">REFUND: <?= e(strtoupper((string)$row['refund_status'])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:14px 10px;">
                            <strong><?= e($row['customer_name']) ?></strong><br>
                            <a href="<?= e(whatsapp_link($row['customer_phone'])) ?>" target="_blank" rel="noopener noreferrer" style="color:#059669; font-size:11px; text-decoration:none; font-weight:bold;">
                                💬 <?= e($row['customer_phone']) ?>
                            </a>
                        </td>
                        <td style="padding:14px 10px;">
                            <span style="font-weight:600; color:#1F2937;"><?= e($row['template_name'] ?: 'Custom Bespoke') ?></span><br>
                            <small style="color:#6B7280; font-size:11px;"><?= e($row['nama_acara'] ?: 'Acara Pernikahan') ?></small>
                        </td>
                        <td style="padding:14px 10px;">
                            <span class="step-colored-badge" style="<?= e($badge['style']) ?>">
                                <span class="step-dot" style="background:<?= e($badge['dot']) ?>;"></span>
                                <?= e($badge['label']) ?>
                            </span>
                        </td>
                        <td style="padding:14px 10px;">
                            <?php if ($row['payment_status'] === 'lunas'): ?>
                                <span style="background:#D1FAE5; color:#065F46; font-weight:800; font-size:11px; padding:3px 8px; border-radius:6px;">✓ LUNAS</span>
                            <?php else: ?>
                                <span style="background:#FEF3C7; color:#92400E; font-weight:800; font-size:11px; padding:3px 8px; border-radius:6px;">⏳ PENDING</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:14px 10px;">
                            <?php if ($row['type'] === 'custom' && (int)($row['total_price'] ?? 0) === 0): ?>
                                <span style="color:#9CA3AF; font-size:11.5px;">Menunggu Penawaran</span>
                            <?php else: ?>
                                <strong><?= e(format_rupiah($row['total_price'])) ?></strong>
                            <?php endif; ?>
                        </td>
                        <td style="padding:14px 10px;">
                            <?php if ($safeOrderLink !== ''): ?>
                                <a href="<?= e($safeOrderLink) ?>" target="_blank" rel="noopener noreferrer" style="color:#059669; font-weight:bold; font-size:11px; text-decoration:underline;">
                                    Buka Web ↗
                                </a>
                            <?php else: ?>
                                <span style="color:#9CA3AF; font-size:11px;">Belum Diisi</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:14px 10px; text-align:right;">
                            <?php if ($row['type'] === 'custom'): ?>
                                <a href="Layanan%20Custom.php?detail=<?= (int)$row['id'] ?>" style="background:linear-gradient(135deg,#701C2F,#501320); color:#F3DC96; border:1px solid #D4AF37; padding:6px 12px; border-radius:8px; font-weight:800; font-size:11.5px; text-decoration:none; display:inline-flex; align-items:center; gap:5px;">
                                    Detail Custom →
                                </a>
                            <?php elseif ($row['status'] === 'dibatalkan'): ?>
                                <span style="background:#FFF1F2; color:#9F1239; border:1px solid #FECDD3; padding:5px 10px; border-radius:8px; font-weight:700; font-size:11px; display:inline-flex; align-items:center; gap:4px; cursor:not-allowed;" title="Pesanan dibatalkan tidak dapat diubah lagi">
                                    🔒 Dibatalkan
                                </span>
                            <?php else: ?>
                                <button type="button" data-order="<?= e(json_encode($row)) ?>" onclick="openEditModal(JSON.parse(this.dataset.order))" style="background:#701C2F; color:#FFF; border:none; padding:6px 14px; border-radius:8px; font-weight:700; font-size:11.5px; cursor:pointer;">
                                    Edit / Link ✏️
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php else: ?>
        <div class="kpi-cards-grid">
            <div class="kpi-card" style="border-left:4px solid #BE123C;">
                <div>
                    <span class="kpi-title">Menunggu Verifikasi Refund</span>
                    <div class="kpi-value" style="color:#BE123C;"><?= (int)$pending_refund_count ?> Pengajuan</div>
                </div>
                <div style="font-size:11px; color:#BE123C; font-weight:700; margin-top:6px;">Perlu tindakan persetujuan admin</div>
            </div>

            <div class="kpi-card" style="border-left:4px solid #2563EB;">
                <div>
                    <span class="kpi-title">Sedang Diproses Transfer</span>
                    <div class="kpi-value" style="color:#2563EB;"><?= (int)$refund_transfer_count ?> Antrean</div>
                </div>
                <div style="font-size:11px; color:#2563EB; font-weight:600; margin-top:6px;">Dalam proses pengiriman dana</div>
            </div>

            <div class="kpi-card" style="border-left:4px solid #059669;">
                <div>
                    <span class="kpi-title">Refund Selesai Ditransfer</span>
                    <div class="kpi-value" style="color:#059669;"><?= (int)$refund_selesai_count ?> Selesai</div>
                </div>
                <div style="font-size:11px; color:#059669; font-weight:600; margin-top:6px;">Total: <?= e(format_rupiah($refund_total_nominal)) ?></div>
            </div>

            <div class="kpi-card" style="border-left:4px solid #4B5563;">
                <div>
                    <span class="kpi-title">Total Keseluruhan Pengajuan</span>
                    <div class="kpi-value" style="color:#111827;"><?= count($refunds_list) ?> Berkas</div>
                </div>
                <div style="font-size:11px; color:#6B7280; margin-top:6px;">Arsip pembatalan lunas</div>
            </div>
        </div>

        <div style="background:#FFFFFF; border-radius:18px; border:1px solid #E5E7EB; padding:20px; box-shadow:0 4px 16px rgba(0,0,0,0.02); overflow-x:auto;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                <h3 style="font-family:'Playfair Display',serif; font-size:18px; color:#111827; margin:0;">Daftar Pengajuan Refund Pelanggan LilinNawa</h3>
                <span style="font-size:12px; color:#6B7280;">Daftar lengkap rekening tujuan &amp; rincian transfer</span>
            </div>

            <table class="admin-table" style="width:100%; border-collapse:collapse; font-size:13px;">
                <thead>
                    <tr style="border-bottom:2px solid #F3F4F6; text-align:left; color:#6B7280; font-size:11px; text-transform:uppercase;">
                        <th style="padding:12px 10px;">No. Order &amp; Waktu</th>
                        <th style="padding:12px 10px;">Pelanggan &amp; WhatsApp</th>
                        <th style="padding:12px 10px;">Nominal Refund</th>
                        <th style="padding:12px 10px;">Rekening Tujuan Pelanggan</th>
                        <th style="padding:12px 10px;">Alasan Pembatalan</th>
                        <th style="padding:12px 10px;">Status Refund</th>
                        <th style="padding:12px 10px; text-align:right;">Aksi Kelola</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($refunds_list)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center; padding:48px 20px; color:#9CA3AF;">
                            <div style="font-size:36px; margin-bottom:8px;">💸</div>
                            <strong style="font-size:15px; color:#374151; display:block;">Tidak ada pengajuan refund</strong>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($refunds_list as $rf):
                        $rf_status = (string)($rf['status'] ?? 'diajukan');
                    ?>
                    <tr style="border-bottom:1px solid #F3F4F6;">
                        <td style="padding:14px 10px;">
                            <strong style="color:#701C2F; font-size:13px; font-weight:800;"><?= e($rf['order_number'] ?: $rf['ord_no']) ?></strong>
                            <div style="font-size:11px; color:#6B7280; margin-top:2px;"><?= e($rf['created_at']) ?></div>
                        </td>
                        <td style="padding:14px 10px;">
                            <strong><?= e($rf['customer_name']) ?></strong><br>
                            <a href="<?= e(whatsapp_link($rf['customer_phone'])) ?>" target="_blank" rel="noopener noreferrer" style="color:#059669; font-size:11px; text-decoration:none; font-weight:bold;">
                                💬 <?= e($rf['customer_phone']) ?>
                            </a>
                        </td>
                        <td style="padding:14px 10px;">
                            <strong style="font-size:14px; color:#065F46; font-family:'Playfair Display',serif;"><?= e(format_rupiah($rf['refund_amount'])) ?></strong>
                        </td>
                        <td style="padding:14px 10px;">
                            <span style="background:#FAF3DE; color:#701C2F; font-weight:800; font-size:10.5px; padding:2px 6px; border-radius:4px;"><?= e($rf['bank_name']) ?></span><br>
                            <strong style="font-family:monospace; font-size:12.5px; color:#1F2937;"><?= e($rf['account_number']) ?></strong><br>
                            <small style="color:#6B7280;">a/n <?= e($rf['account_name']) ?></small>
                        </td>
                        <td style="padding:14px 10px; max-width:200px;">
                            <span style="font-weight:600; color:#374151;"><?= e($rf['reason']) ?></span>
                            <?php if (!empty($rf['notes'])): ?>
                                <p style="font-size:11px; color:#6B7280; margin:2px 0 0; font-style:italic;">&ldquo;<?= e($rf['notes']) ?>&rdquo;</p>
                            <?php endif; ?>
                        </td>
                        <td style="padding:14px 10px;">
                            <?php if ($rf_status === 'diajukan'): ?>
                                <span style="background:#FEF3C7; color:#92400E; font-weight:800; font-size:11px; padding:4px 10px; border-radius:99px; border:1px solid #FDE68A;">⏳ DIAJUKAN</span>
                            <?php elseif ($rf_status === 'disetujui'): ?>
                                <span style="background:#D1FAE5; color:#065F46; font-weight:800; font-size:11px; padding:4px 10px; border-radius:99px; border:1px solid #A7F3D0;">✓ DISETUJUI</span>
                            <?php elseif ($rf_status === 'diproses_transfer'): ?>
                                <span style="background:#DBEAFE; color:#1E40AF; font-weight:800; font-size:11px; padding:4px 10px; border-radius:99px; border:1px solid #BFDBFE;">⏳ PROSES TRANSFER</span>
                            <?php elseif ($rf_status === 'selesai'): ?>
                                <span style="background:#ECFDF5; color:#047857; font-weight:800; font-size:11px; padding:4px 10px; border-radius:99px; border:1px solid #6EE7B7;">✓ SELESAI DITRANSFER</span>
                            <?php elseif ($rf_status === 'ditolak'): ?>
                                <span style="background:#FFE4E6; color:#9F1239; font-weight:800; font-size:11px; padding:4px 10px; border-radius:99px; border:1px solid #FECDD3;">✕ DITOLAK</span>
                            <?php endif; ?>

                            <?php if (!empty($rf['transfer_proof'])): ?>
                                <div style="font-size:10px; color:#059669; font-weight:bold; margin-top:4px;">Ref: <?= e($rf['transfer_proof']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="padding:14px 10px; text-align:right;">
                            <?php if ($rf_status === 'selesai'): ?>
                                <span style="background:#F3F4F6; color:#9CA3AF; border:1px solid #E5E7EB; padding:6px 12px; border-radius:8px; font-weight:700; font-size:11px; display:inline-flex; align-items:center; gap:4px; cursor:not-allowed;">🔒 Selesai (Terkunci)</span>
                            <?php elseif ($rf_status === 'ditolak'): ?>
                                <span style="background:#FEE2E2; color:#991B1B; border:1px solid #FECDD3; padding:6px 12px; border-radius:8px; font-weight:700; font-size:11px; display:inline-flex; align-items:center; gap:4px; cursor:not-allowed;">🔒 Ditolak (Tutup)</span>
                            <?php else: ?>
                                <button type="button" data-refund="<?= e(json_encode($rf)) ?>" onclick="openRefundActionModal(JSON.parse(this.dataset.refund))" style="background:#059669; color:#FFF; border:none; padding:7px 14px; border-radius:8px; font-weight:700; font-size:11.5px; cursor:pointer; box-shadow:0 2px 6px rgba(5,150,105,0.2);">
                                    Kelola &amp; Proses ⚙️
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- MODAL EDIT PESANAN & BAGIKAN LINK WEBSITE -->
        <div id="modalEditOrder" class="modal-overlay" onclick="if(event.target===this) closeEditModal()">
            <div class="modal-content">
                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #E5E7EB; padding-bottom:12px; margin-bottom:16px;">
                    <div>
                        <h3 style="font-family:'Playfair Display',serif; font-size:18px; color:#701C2F; margin:0;">Edit Pesanan &amp; Bagikan Link Website</h3>
                        <small style="color:#6B7280; font-size:11px;">Update tahapan pengerjaan atau bagikan URL undangan ke klien.</small>
                    </div>
                    <button type="button" onclick="closeEditModal()" style="background:#F3F4F6; border:none; width:30px; height:30px; border-radius:50%; cursor:pointer;">✕</button>
                </div>

                <form method="POST">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update_order">
                    <input type="hidden" name="order_id" id="edit_order_id">
                    <input type="hidden" name="order_number" id="edit_order_number">

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px;">
                        <div>
                            <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Nama Pelanggan *</label>
                            <input type="text" name="customer_name" id="edit_customer_name" required style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:13px; box-sizing:border-box;">
                        </div>
                        <div>
                            <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">WhatsApp Pelanggan *</label>
                            <input type="text" name="customer_phone" id="edit_customer_phone" required style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:13px; box-sizing:border-box;">
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px;">
                        <div>
                            <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Tahap Status Alur *</label>
                            <select name="status" id="edit_status" onchange="handleStatusChange(this.value)" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:13px; box-sizing:border-box;">
                                <option value="pilih_template">Step 1: Pilih Template</option>
                                <option value="konsultasi">Step 2: Pembayaran / QRIS</option>
                                <option value="data_terkirim">Step 3: Kelengkapan Data Acara</option>
                                <option value="diproses">Step 4: Proses Pengerjaan Desain</option>
                                <option value="undangan_jadi">Step 5: Review Undangan pada Customer</option>
                                <option value="dikirim">Step 6: Selesai &amp; Aktif (Siap Sebar)</option>
                                <option value="dibatalkan">🚫 Dibatalkan</option>
                            </select>
                        </div>
                        <div>
                            <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Status Pembayaran *</label>
                            <select name="payment_status" id="edit_payment_status" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:13px; box-sizing:border-box;">
                                <option value="pending">⏳ Pending (Menunggu Bayar)</option>
                                <option value="lunas">✓ Lunas</option>
                            </select>
                        </div>
                    </div>

                    <div style="background:#ECFDF5; border:1.5px solid #34D399; border-radius:12px; padding:14px; margin-bottom:14px;">
                        <label style="font-size:12px; font-weight:800; color:#064E3B; display:block; margin-bottom:4px;">🌐 Link Website Hasil Undangan (Dibagikan ke Customer)</label>
                        <p style="font-size:11px; color:#047857; margin:0 0 8px;">Link ini akan langsung muncul di kotak penerimaan dashboard customer agar customer bisa membuka, menyalin, dan membagikan undangan via WA.</p>
                        <input type="url" name="result_link" id="edit_result_link" placeholder="https://lilinawa.my.id/u/nama-pengantin" style="width:100%; padding:9px 12px; border:1px solid #10B981; border-radius:8px; font-size:13px; box-sizing:border-box; font-family:monospace; font-weight:bold;">
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px;">
                        <div>
                            <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Total Biaya (Rp) *</label>
                            <input type="number" name="total_price" id="edit_total_price" required style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:13px; box-sizing:border-box;">
                        </div>
                        <div>
                            <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Step Index (0 - 5)</label>
                            <input type="number" name="step_index" id="edit_step_index" min="0" max="5" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:13px; box-sizing:border-box;">
                        </div>
                    </div>

                    <div id="cancel_reason_box" style="display:none; background:#FFF1F2; border:1px solid #FECDD3; padding:12px; border-radius:10px; margin-bottom:14px;">
                        <label style="font-size:12px; font-weight:700; color:#BE123C; display:block; margin-bottom:4px;">Alasan Pembatalan</label>
                        <input type="text" name="cancel_reason" id="edit_cancel_reason" style="width:100%; padding:8px 12px; border:1px solid #FDA4AF; border-radius:8px; font-size:12px; box-sizing:border-box;">
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                        <button type="button" onclick="closeEditModal()" style="background:#F3F4F6; border:1px solid #D1D5DB; padding:10px 18px; border-radius:10px; font-weight:700; cursor:pointer;">Batal</button>
                        <button type="submit" style="background:#701C2F; color:#FFF; border:none; padding:10px 22px; border-radius:10px; font-weight:700; cursor:pointer;">Simpan &amp; Perbarui Pesanan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL KELOLA REFUND -->
        <div id="modalRefundAction" class="modal-overlay" onclick="if(event.target===this) closeRefundModal()">
            <div class="modal-content">
                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #E5E7EB; padding-bottom:12px; margin-bottom:16px;">
                    <div>
                        <h3 style="font-family:'Playfair Display',serif; font-size:18px; color:#065F46; margin:0;">💸 Kelola &amp; Proses Refund Pelanggan</h3>
                        <small style="color:#6B7280; font-size:11px;">Periksa rekening tujuan, setujui, tolak, atau selesaikan transfer dana.</small>
                    </div>
                    <button type="button" onclick="closeRefundModal()" style="background:#F3F4F6; border:none; width:30px; height:30px; border-radius:50%; cursor:pointer;">✕</button>
                </div>

                <form method="POST">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="manage_refund">
                    <input type="hidden" name="refund_id" id="ref_action_id">
                    <input type="hidden" name="order_id" id="ref_action_order_id">

                    <div style="background:#ECFDF5; border:1.5px solid #34D399; border-radius:14px; padding:16px; margin-bottom:16px;">
                        <div style="font-size:11px; text-transform:uppercase; font-weight:800; color:#064E3B; margin-bottom:8px;">Rincian Transfer Rekening Tujuan Pelanggan:</div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:12.5px;">
                            <div>No. Order: <strong id="ref_detail_order_no" style="color:#701C2F;">-</strong></div>
                            <div>Nominal: <strong id="ref_detail_amount" style="color:#047857;">-</strong></div>
                            <div>Bank / E-Wallet: <strong id="ref_detail_bank">-</strong></div>
                            <div>No. Rekening / HP: <strong id="ref_detail_acc_no" style="font-family:monospace;">-</strong></div>
                            <div style="grid-column:span 2;">Atas Nama: <strong id="ref_detail_acc_name">-</strong></div>
                        </div>
                        <div style="border-top:1px dashed #A7F3D0; padding-top:8px; margin-top:8px; font-size:11.5px; color:#064E3B;">
                            Alasan Pembatalan: <span id="ref_detail_reason" style="font-style:italic;">-</span>
                        </div>
                    </div>

                    <div style="margin-bottom:14px;">
                        <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Tindakan / Status Refund *</label>
                        <select name="refund_status" id="ref_action_status" required style="width:100%; padding:10px 12px; border:1.5px solid #059669; border-radius:8px; font-size:13px; font-weight:700; box-sizing:border-box;">
                            <option value="diajukan">⏳ Diajukan (Menunggu Review)</option>
                            <option value="disetujui">✓ Setujui Pengajuan Refund (Antrean Transfer)</option>
                            <option value="diproses_transfer">⏳ Proses Transfer Sedang Berjalan</option>
                            <option value="selesai">✓ Tandai Selesai (Dana Berhasil Ditransfer)</option>
                            <option value="ditolak">✕ Tolak Pengajuan Refund</option>
                        </select>
                    </div>

                    <div style="margin-bottom:14px;">
                        <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Nomor Referensi / Bukti Transfer (Opsional)</label>
                        <input type="text" name="transfer_proof" id="ref_action_proof" placeholder="Contoh: REF/BCA/20261009/88921" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12.5px; box-sizing:border-box;">
                    </div>

                    <div style="margin-bottom:18px;">
                        <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Catatan Admin LilinNawa / Alasan Penolakan</label>
                        <textarea name="admin_notes" id="ref_action_notes" rows="2" placeholder="Tuliskan catatan untuk pelanggan..." style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12.5px; box-sizing:border-box;"></textarea>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:10px;">
                        <button type="button" onclick="closeRefundModal()" style="background:#F3F4F6; border:1px solid #D1D5DB; padding:10px 18px; border-radius:10px; font-weight:700; cursor:pointer;">Batal</button>
                        <button type="submit" style="background:#059669; color:#FFF; border:none; padding:10px 22px; border-radius:10px; font-weight:800; cursor:pointer;">Simpan &amp; Update Database</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
    function openEditModal(order) {
        document.getElementById('edit_order_id').value = order.id;
        document.getElementById('edit_order_number').value = order.order_number;
        document.getElementById('edit_customer_name').value = order.customer_name || '';
        document.getElementById('edit_customer_phone').value = order.customer_phone || '';
        document.getElementById('edit_status').value = order.status || 'pilih_template';
        document.getElementById('edit_step_index').value = order.step_index || 0;
        document.getElementById('edit_payment_status').value = order.payment_status || 'pending';
        document.getElementById('edit_total_price').value = order.total_price || 99000;
        document.getElementById('edit_result_link').value = order.result_link || '';
        handleStatusChange(order.status);
        document.getElementById('edit_cancel_reason').value = order.cancel_reason || '';
        document.getElementById('modalEditOrder').style.display = 'flex';
    }
    function closeEditModal() { document.getElementById('modalEditOrder').style.display = 'none'; }
    function openRefundActionModal(rf) {
        document.getElementById('ref_action_id').value = rf.id;
        document.getElementById('ref_action_order_id').value = rf.order_id || 0;
        document.getElementById('ref_detail_order_no').innerText = rf.order_number || rf.ord_no || '-';
        document.getElementById('ref_detail_amount').innerText = 'Rp ' + Number(rf.refund_amount || 0).toLocaleString('id-ID');
        document.getElementById('ref_detail_bank').innerText = rf.bank_name || 'BCA';
        document.getElementById('ref_detail_acc_no').innerText = rf.account_number || '-';
        document.getElementById('ref_detail_acc_name').innerText = rf.account_name || rf.customer_name || '-';
        document.getElementById('ref_detail_reason').innerText = rf.reason || 'Dibatalkan oleh pemesan';
        document.getElementById('ref_action_status').value = rf.status || 'diajukan';
        document.getElementById('ref_action_proof').value = rf.transfer_proof || '';
        document.getElementById('ref_action_notes').value = rf.admin_notes || '';
        document.getElementById('modalRefundAction').style.display = 'flex';
    }
    function closeRefundModal() { document.getElementById('modalRefundAction').style.display = 'none'; }
    function handleStatusChange(status) {
        var box = document.getElementById('cancel_reason_box');
        if (box) box.style.display = (status === 'dibatalkan') ? 'block' : 'none';
        var stepInput = document.getElementById('edit_step_index');
        var stepMap = { 'pilih_template':0, 'konsultasi':1, 'data_terkirim':2, 'diproses':3, 'undangan_jadi':4, 'dikirim':5, 'selesai':5, 'dibatalkan':0 };
        if (Object.prototype.hasOwnProperty.call(stepMap, status) && status !== 'dibatalkan' && stepInput) {
            stepInput.value = stepMap[status];
        }
    }
    function filterOrdersLive() {
        var val = (document.getElementById('orderLiveSearch').value || '').toLowerCase().trim();
        document.querySelectorAll('.admin-table tbody tr').forEach(function(row) {
            if (row.cells && row.cells.length > 1) {
                var text = (row.innerText || row.textContent).toLowerCase();
                row.style.display = (text.indexOf(val) > -1) ? '' : 'none';
            }
        });
    }
    </script>
</body>
</html>
