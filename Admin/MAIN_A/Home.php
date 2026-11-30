<?php
/**
 * Admin Home Dashboard — LilinNawa Digital Invitation (PHP Native + MySQL)
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

$current_admin = require_admin();
$current_page = 'Home.php';
$store = get_store_settings();
$metrics = compute_revenue_metrics();
$total_omset = (int)$metrics['netRevenue'];

$count_template = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE type != 'custom'")->fetchColumn();
$count_custom = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE type = 'custom'")->fetchColumn();
$total_all_orders = $count_template + $count_custom;
$pct_template = $total_all_orders > 0 ? (int)round(($count_template / $total_all_orders) * 100) : 0;
$pct_custom = $total_all_orders > 0 ? (100 - $pct_template) : 0;
$est_time = (string)($store['est_process_time'] ?? '1.4 Hari (24 - 48 Jam)');

$recent_orders = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 5')->fetchAll();
$recent_reviews = $pdo->query(
    'SELECT r.*, o.order_number
     FROM reviews r
     LEFT JOIN orders o ON o.id = r.order_id
     ORDER BY r.id DESC
     LIMIT 6'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home Dashboard - Admin LilinNawa</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="home.css">
</head>
<body class="admin-wrapper">
    <?php include dirname(__DIR__, 2) . '/includes/admin-sidebar.php'; ?>

    <main class="admin-main">
        <div class="welcome-header">
            <div>
                <h2>Selamat datang, <?= e($current_admin['name'] ?: 'Admin') ?> 👋</h2>
                <p>Pantau seluruh siklus pengerjaan pesanan undangan digital, omset usaha, dan layanan pelanggan LilinNawa.</p>
            </div>
            <div class="quick-header-actions">
                <a href="Order.php" class="btn-admin btn-primary">📦 Kelola Order</a>
                <a href="Layanan%20Custom.php" class="btn-admin btn-gold">✨ Layanan Custom</a>
                <a href="../INVOICE_A/Invoice.php" class="btn-admin btn-secondary">🧾 Faktur Invoice</a>
                <a href="../COMMUNICATION_A/Inbox.php" class="btn-admin btn-secondary">💬 Chat CS</a>
            </div>
        </div>

        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
            <div class="card-stat" style="border-left: 4px solid #701C2F;">
                <div class="stat-icon-wrap" style="background:#FAF3DE; color:#701C2F;">💰</div>
                <div>
                    <span class="stat-label">Pendapatan Bersih Usaha</span>
                    <h3 class="stat-value" style="color:#701C2F;"><?= e(format_rupiah($total_omset)) ?></h3>
                    <small class="stat-sub" style="color:#059669; font-weight:600;">Kotor <?= e(format_rupiah($metrics['grossPaidRevenue'])) ?> − Refund <?= e(format_rupiah($metrics['completedRefundAmount'])) ?></small>
                </div>
            </div>

            <div class="card-stat" style="border-left: 4px solid #F59E0B;">
                <div class="stat-icon-wrap" style="background:#FEF3C7; color:#B45309;">📊</div>
                <div>
                    <span class="stat-label">Rasio Template / Custom</span>
                    <h3 class="stat-value"><?= (int)$pct_template ?>% / <?= (int)$pct_custom ?>%</h3>
                    <small class="stat-sub"><?= (int)$count_template ?> Template &bull; <?= (int)$count_custom ?> Custom</small>
                </div>
            </div>

            <div class="card-stat" style="border-left: 4px solid #10B981;">
                <div class="stat-icon-wrap" style="background:#D1FAE5; color:#065F46;">⚡</div>
                <div>
                    <span class="stat-label">Rata-rata Waktu Proses</span>
                    <h3 class="stat-value" style="color:#701C2F; font-size:14px;"><?= e($est_time) ?></h3>
                    <small class="stat-sub" style="color:#059669; font-weight:600;">Target selesai &lt; 48 jam</small>
                </div>
            </div>
        </div>

        <div class="table-card">
            <div class="table-header-box">
                <div>
                    <h3>Pesanan Terbaru Masuk</h3>
                    <p style="font-size:12px; color:#6B7280;">Daftar 5 pesanan terakhir yang masuk ke sistem LilinNawa.</p>
                </div>
                <a href="Order.php" class="btn-admin btn-secondary" style="font-size:11px;">Lihat Semua Order →</a>
            </div>

            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>No. Order</th>
                            <th>Pelanggan</th>
                            <th>Template / Layanan</th>
                            <th>Tahapan Status (Beda Warna)</th>
                            <th>Pembayaran</th>
                            <th>Total Biaya</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_orders)): ?>
                        <tr>
                            <td colspan="7" style="text-align:center; padding:28px; color:#9CA3AF;">Belum ada pesanan masuk. Silakan buat pesanan percobaan dari portal klien.</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($recent_orders as $o):
                            $isCustom = ($o['type'] === 'custom');
                            $cBundle = $isCustom ? build_custom_order_bundle($o) : null;
                            $badge = ($isCustom && $cBundle) ? $cBundle['stepBadge'] : get_step_badge((string)$o['status'], (int)($o['step_index'] ?? 0));
                        ?>
                        <tr>
                            <td><strong style="color:#701C2F; font-size:12px;"><?= e($o['order_number']) ?></strong></td>
                            <td>
                                <strong><?= e($o['customer_name']) ?></strong><br>
                                <small style="color:#6B7280;"><?= e($o['customer_phone']) ?></small>
                            </td>
                            <td>
                                <span><?= e($o['template_name'] ?: 'Custom Bespoke') ?></span>
                                <span style="display:block; font-size:10px; color:#9CA3AF; text-transform:uppercase;"><?= e($o['type']) ?></span>
                            </td>
                            <td>
                                <span style="display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:8px; font-size:11px; font-weight:700; <?= e($badge['style']) ?>">
                                    <span style="width:6px; height:6px; border-radius:50%; background:<?= e($badge['dot']) ?>;"></span>
                                    <span><?= e($badge['label']) ?></span>
                                </span>
                            </td>
                            <td>
                                <?php if ($o['payment_status'] === 'lunas'): ?>
                                    <span class="admin-badge admin-badge-success">✓ Lunas</span>
                                <?php elseif ($o['payment_status'] === 'pending'): ?>
                                    <span class="admin-badge admin-badge-warning">⏳ Pending</span>
                                <?php else: ?>
                                    <span class="admin-badge admin-badge-danger"><?= e($o['payment_status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= ($isCustom && (int)($o['total_price'] ?? 0) === 0) ? 'Menunggu Penawaran' : e(format_rupiah($o['total_price'])) ?></strong></td>
                            <td>
                                <div style="display:flex; gap:6px;">
                                    <?php if ($isCustom): ?>
                                        <a href="Layanan%20Custom.php?detail=<?= (int)$o['id'] ?>" class="btn-admin btn-gold" style="padding:4px 10px; font-size:11px;">Kelola Custom</a>
                                    <?php else: ?>
                                        <a href="Order.php?search=<?= urlencode((string)$o['order_number']) ?>" class="btn-admin btn-primary" style="padding:4px 10px; font-size:11px;">Kelola</a>
                                    <?php endif; ?>
                                    <a href="../INVOICE_A/Invoice.php?order=<?= urlencode((string)$o['order_number']) ?>" class="btn-admin btn-secondary" style="padding:4px 8px; font-size:11px;" title="Lihat Invoice">🧾</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="table-card">
            <div class="table-header-box">
                <div>
                    <h3>Ulasan &amp; Rating Terbaru</h3>
                    <p style="font-size:12px; color:#6B7280;">Testimoni yang baru diberikan oleh pasangan pengantin.</p>
                </div>
                <a href="Ulasan.php" class="btn-admin btn-secondary" style="font-size:11px;">Buka Semua Ulasan →</a>
            </div>

            <div class="reviews-grid-mini">
                <?php if (empty($recent_reviews)): ?>
                    <p style="color:#9CA3AF; font-size:12px; padding:12px;">Belum ada ulasan masuk.</p>
                <?php else: ?>
                    <?php foreach ($recent_reviews as $r): ?>
                    <div class="mini-review-card">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:6px;">
                            <strong><?= e($r['customer_name']) ?></strong>
                            <span style="color:#F59E0B; font-weight:bold; font-size:13px;"><?= str_repeat('★', max(1, min(5, (int)($r['rating'] ?? 5)))) ?></span>
                        </div>
                        <div style="font-size:11px; color:#6B7280; margin-bottom:8px;"><?= e($r['order_number'] ?: '#LN') ?> • <?= e($r['template_name'] ?: 'Undangan') ?></div>
                        <p style="font-size:12px; color:#374151; font-style:italic;">"<?= e($r['comment']) ?>"</p>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script src="../assets/js/admin.js"></script>
</body>
</html>
