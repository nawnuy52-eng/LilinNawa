<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$currentUser = require_customer();
$user_id = (int)$currentUser['id'];
$user_name = (string)$currentUser['name'];
$user_phone = (string)$currentUser['phone'];

$active_menu = 'home';
$sidebarCounts = get_user_sidebar_counts($user_id, $user_phone);
$unread_chat = $sidebarCounts['unread_chat'];
$unread_notif = $sidebarCounts['unread_notif'];

$stmt = $pdo->prepare(
    'SELECT o.*, e.nama_acara, e.tanggal_acara, e.lokasi_acara
     FROM orders o
     LEFT JOIN order_event_details e ON e.order_id = o.id
     WHERE o.user_id = ?
     ORDER BY o.id DESC'
);
$stmt->execute([$user_id]);
$all_user_orders = $stmt->fetchAll();

$total_orders = count($all_user_orders);
$completed_orders = 0;
$process_orders = 0;
$active_order = null;
$active_custom_bundle = null;

foreach ($all_user_orders as $ord) {
    $isCustom = ($ord['type'] ?? '') === 'custom';
    $cBundle = $isCustom ? build_custom_order_bundle((int)$ord['id']) : null;
    $isDone = $isCustom
        ? ($cBundle && (int)$cBundle['detail']['custom_step'] >= 8)
        : (in_array((string)$ord['status'], ['dikirim', 'selesai'], true) || (int)($ord['step_index'] ?? 0) >= 5);

    if ($isDone) {
        $completed_orders++;
    } elseif (($ord['status'] ?? '') !== 'dibatalkan') {
        $process_orders++;
    }

    if ($active_order === null && ($ord['status'] ?? '') !== 'dibatalkan') {
        $active_order = $ord;
        $active_custom_bundle = $cBundle;
    }
}
if ($active_order === null && !empty($all_user_orders)) {
    $active_order = $all_user_orders[0];
    if (($active_order['type'] ?? '') === 'custom') {
        $active_custom_bundle = build_custom_order_bundle((int)$active_order['id']);
    }
}

$cacheBuster = '20260401';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Klien - LilinNawa</title>
    <link rel="stylesheet" href="../sidebar.css?v=<?= e($cacheBuster) ?>">
    <link rel="stylesheet" href="home.css?v=<?= e($cacheBuster) ?>">
    <style>
        body.user-layout {
            margin: 0;
            padding: 0;
            background-color: #FAF4E4 !important;
            display: flex;
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            color: #1F2937;
        }
        .user-main-content {
            margin-left: 290px !important;
            flex: 1 !important;
            padding: 28px 36px !important;
            max-width: 1400px !important;
            min-height: 100vh !important;
            background-color: #FAF4E4 !important;
            box-sizing: border-box !important;
        }
        @media (max-width: 900px) {
            .user-main-content {
                margin-left: 70px !important;
                padding: 16px !important;
            }
        }
        .welcome-header {
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 20px;
            padding: 24px 28px;
            margin-bottom: 20px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.02);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .welcome-header h2 {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 26px;
            color: #721B2F;
            font-weight: 800;
            margin: 0;
        }
        .welcome-header p {
            font-size: 13px;
            color: #6B7280;
            margin-top: 4px;
        }
        .welcome-banner {
            position: relative !important;
            width: 100% !important;
            height: 220px !important;
            border-radius: 20px !important;
            overflow: hidden !important;
            margin-bottom: 24px !important;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1) !important;
        }
        .welcome-banner img {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            object-position: center !important;
            display: block !important;
        }
        .banner-overlay {
            position: absolute !important;
            inset: 0 !important;
            background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.25) 60%, transparent 100%) !important;
            display: flex !important;
            align-items: flex-end !important;
            padding: 24px !important;
        }
        .banner-badge {
            background: #D4AF37 !important;
            color: #111827 !important;
            font-size: 11px !important;
            font-weight: 800 !important;
            padding: 3px 10px !important;
            border-radius: 9999px !important;
            text-transform: uppercase !important;
            letter-spacing: 0.5px !important;
            display: inline-block !important;
            margin-bottom: 6px !important;
        }
        .banner-title {
            font-family: 'Playfair Display', Georgia, serif !important;
            font-size: 22px !important;
            color: #FFFFFF !important;
            font-weight: 700 !important;
            margin: 0 !important;
        }
        .banner-sub {
            font-size: 12px !important;
            color: #FDE68A !important;
            margin-top: 4px !important;
        }
        .stats-grid {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)) !important;
            gap: 16px !important;
            margin-bottom: 24px !important;
        }
        .card-stat {
            background: #FFFFFF !important;
            border: 1px solid #E5E7EB !important;
            border-radius: 16px !important;
            padding: 18px 20px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.02) !important;
        }
        .card-stat.stat-emerald {
            background: #ECFDF5 !important;
            border: 1.5px solid #A7F3D0 !important;
        }
        .card-stat.stat-amber {
            background: #FFFBEB !important;
            border: 1.5px solid #FDE68A !important;
        }
        .stat-icon-wrap {
            width: 44px !important;
            height: 44px !important;
            border-radius: 12px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 20px !important;
            flex-shrink: 0 !important;
        }
        .stat-label {
            font-size: 11px !important;
            font-weight: 700 !important;
            color: #6B7280 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.5px !important;
            display: block !important;
        }
        .stat-value {
            font-size: 24px !important;
            font-weight: 800 !important;
            color: #111827 !important;
            margin: 2px 0 !important;
            display: block !important;
        }
        .stat-sub {
            font-size: 11px !important;
            color: #9CA3AF !important;
        }
        .table-card {
            background: #FFFFFF !important;
            border-radius: 18px !important;
            border: 1px solid #E5E7EB !important;
            padding: 22px !important;
            margin-bottom: 24px !important;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.02) !important;
        }
        .table-header-box {
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            margin-bottom: 16px !important;
            flex-wrap: wrap !important;
            gap: 10px !important;
        }
        .table-header-box h3 {
            font-size: 16px !important;
            font-weight: 700 !important;
            color: #111827 !important;
            margin: 0 !important;
        }
        .table-responsive {
            overflow-x: auto !important;
        }
        .user-table {
            width: 100% !important;
            border-collapse: collapse !important;
            font-size: 12px !important;
            text-align: left !important;
        }
        .user-table th {
            background: #FAF3DE !important;
            color: #721B2F !important;
            font-weight: 800 !important;
            padding: 12px 14px !important;
            text-transform: uppercase !important;
            font-size: 10px !important;
            letter-spacing: 0.5px !important;
            border-bottom: 1.5px solid #E2D4B0 !important;
        }
        .user-table td {
            padding: 14px !important;
            border-bottom: 1px solid #F3F4F6 !important;
            vertical-align: middle !important;
        }
        .badge-tag {
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            padding: 3px 10px !important;
            border-radius: 9999px !important;
            font-size: 10px !important;
            font-weight: 800 !important;
        }
        .badge-emerald { background: #D1FAE5 !important; color: #065F46 !important; border: 1px solid #A7F3D0 !important; }
        .badge-amber { background: #FEF3C7 !important; color: #92400E !important; border: 1px solid #FDE68A !important; }
    </style>
</head>
<body class="user-layout">
    <?php include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

    <main class="user-main-content">
        <div class="welcome-header">
            <div>
                <h2>Selamat datang, <?= e($user_name) ?>! 👋</h2>
                <p>Kelola pesanan undangan pernikahan digital, pantau proses pengerjaan desainer, dan hubungi CS LilinNawa dari sini.</p>
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="Katalog%20Template.php" style="background:#FAF3DE; color:#721B2F; border:1px solid #E3D5B4; padding:8px 16px; border-radius:12px; font-weight:700; font-size:12px; text-decoration:none;">🎨 Katalog Template</a>
                <a href="Layanan%20Custom.php" style="background:#FAF3DE; color:#721B2F; border:1.5px solid #D4AF37; padding:8px 16px; border-radius:12px; font-weight:700; font-size:12px; text-decoration:none;">✨ Layanan Custom</a>
                <a href="../Communication_U/Inbox%20CS.php" style="background:#721B2F; color:#FFFFFF; padding:8px 16px; border-radius:12px; font-weight:700; font-size:12px; text-decoration:none;">💬 Chat CS</a>
            </div>
        </div>

        <div class="welcome-banner">
            <img src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1200&q=80" alt="LilinNawa">
            <div class="banner-overlay">
                <div>
                    <span class="banner-badge">Portal Pelanggan Aktif</span>
                    <h3 class="banner-title">Platform Undangan Digital &amp; Custom Eksklusif</h3>
                    <p class="banner-sub">Wujudkan momen sakral pernikahan impian dengan undangan website modern dan elegan.</p>
                </div>
            </div>
        </div>

        <div class="stats-grid">
            <div class="card-stat">
                <div>
                    <span class="stat-label">Total Pesanan</span>
                    <h3 class="stat-value"><?= (int)$total_orders ?></h3>
                    <small class="stat-sub">Akun <?= e($user_name) ?></small>
                </div>
                <div class="stat-icon-wrap" style="background:#FAF3DE; color:#721B2F;">📦</div>
            </div>

            <div class="card-stat stat-emerald">
                <div>
                    <span class="stat-label" style="color:#065F46;">✓ Selesai (Jadi)</span>
                    <h3 class="stat-value" style="color:#065F46;"><?= (int)$completed_orders ?></h3>
                    <small class="stat-sub" style="color:#047857;">Link web siap sebar</small>
                </div>
                <div class="stat-icon-wrap" style="background:#D1FAE5; color:#065F46;">✓</div>
            </div>

            <div class="card-stat stat-amber">
                <div>
                    <span class="stat-label" style="color:#92400E;">⏳ Belum Selesai</span>
                    <h3 class="stat-value" style="color:#92400E;"><?= (int)$process_orders ?></h3>
                    <small class="stat-sub" style="color:#B45309;">Perlu proses / review</small>
                </div>
                <div class="stat-icon-wrap" style="background:#FEF3C7; color:#92400E;">⏳</div>
            </div>

            <div class="card-stat">
                <div>
                    <span class="stat-label">Layanan CS</span>
                    <h3 class="stat-value" style="color:#10B981; font-size:20px;">Online</h3>
                    <small class="stat-sub"><?= (int)$unread_chat ?> pesan baru belum dibaca</small>
                </div>
                <div class="stat-icon-wrap" style="background:#F3E8FF; color:#7E22CE;">💬</div>
            </div>
        </div>

        <div class="table-card">
            <div class="table-header-box">
                <div>
                    <h3>Daftar Pesanan &amp; Status Pengerjaan Saya</h3>
                    <p style="font-size:12px; color:#6B7280;">Pantau rincian undangan yang sudah selesai maupun yang masih dalam proses pengerjaan.</p>
                </div>
                <a href="Status%20&%20TrackingOrder.php" style="color:#721B2F; font-size:12px; font-weight:700; text-decoration:none;">Buka Pelacakan Order →</a>
            </div>

            <div class="table-responsive">
                <table class="user-table">
                    <thead>
                        <tr>
                            <th>No. Order</th>
                            <th>Mempelai / Acara</th>
                            <th>Template / Layanan</th>
                            <th>Tanda Status Undangan</th>
                            <th>Pembayaran</th>
                            <th style="text-align:right;">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($all_user_orders)): ?>
                        <tr>
                            <td colspan="6" style="text-align:center; padding:24px; color:#9CA3AF;">Belum ada pesanan aktif. Silakan pilih desain di Katalog Template!</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($all_user_orders as $ord):
                            $isCustom = ($ord['type'] ?? '') === 'custom';
                            $cBundle = $isCustom ? build_custom_order_bundle((int)$ord['id']) : null;
                            $is_done = $isCustom
                                ? ($cBundle && (int)$cBundle['detail']['custom_step'] >= 8)
                                : (in_array((string)$ord['status'], ['dikirim', 'selesai'], true) || (int)($ord['step_index'] ?? 0) >= 5);
                            $st = (string)($ord['status'] ?? '');
                            $safeResultUrl = safe_http_url($ord['result_link'] ?? '');
                        ?>
                        <tr>
                            <td><strong style="color:#721B2F;"><?= e($ord['order_number']) ?></strong></td>
                            <td>
                                <strong><?= e($ord['nama_acara'] ?: $ord['customer_name']) ?></strong><br>
                                <small style="color:#6B7280; font-family:monospace;"><?= e($ord['tanggal_acara'] ?: ($ord['created_at'] ?? '')) ?></small>
                            </td>
                            <td>
                                <?= e($ord['template_name'] ?: 'Undangan Digital') ?>
                                <?php if ($isCustom): ?>
                                    <span style="display:inline-block; margin-left:4px; background:#FAF3DE; color:#721B2F; border:1px solid #D4AF37; padding:1px 6px; border-radius:999px; font-size:9px; font-weight:800;">BESPOKE</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isCustom && $cBundle): ?>
                                    <span style="display:inline-block; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; <?= e($cBundle['stepBadge']['style']) ?>"><?= e($cBundle['stepBadge']['label']) ?></span>
                                <?php elseif ($st === 'dibatalkan'): ?>
                                    <span style="display:inline-block; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; background:#FFE4E6; color:#9F1239; border:1px solid #FECDD3;">🚫 Dibatalkan</span>
                                <?php elseif ($st === 'dikirim' || $st === 'selesai' || $is_done): ?>
                                    <span style="display:inline-block; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; background:#D1FAE5; color:#065F46; border:1px solid #A7F3D0;">✓ Step 6: Selesai</span>
                                <?php elseif ($st === 'pilih_template'): ?>
                                    <span style="display:inline-block; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; background:#FEF3C7; color:#92400E; border:1px solid #FCD34D;">⏳ Step 1: Pilih Template</span>
                                <?php elseif ($st === 'konsultasi'): ?>
                                    <span style="display:inline-block; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; background:#E0F2FE; color:#0369A1; border:1px solid #BAE6FD;">💬 Step 2: Konsultasi</span>
                                <?php elseif ($st === 'data_terkirim'): ?>
                                    <span style="display:inline-block; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; background:#F3E8FF; color:#6B21A8; border:1px solid #E9D5FF;">📝 Step 3: Data Acara</span>
                                <?php elseif ($st === 'diproses'): ?>
                                    <span style="display:inline-block; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; background:#DBEAFE; color:#1E40AF; border:1px solid #BFDBFE;">⚙️ Step 4: Pengerjaan</span>
                                <?php elseif ($st === 'undangan_jadi'): ?>
                                    <span style="display:inline-block; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; background:#CCFBF1; color:#0F766E; border:1px solid #99F6E4;">✨ Step 5: Review Web</span>
                                <?php else: ?>
                                    <span class="badge-tag badge-amber">Tahap <?= (int)($ord['step_index'] ?? 0) + 1 ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (($ord['payment_status'] ?? '') === 'lunas'): ?>
                                    <span class="badge-tag badge-emerald">✓ Lunas</span>
                                <?php elseif ($isCustom && (float)($ord['total_price'] ?? 0) <= 0): ?>
                                    <span class="badge-tag" style="background:#EEF2FF; color:#4338CA; border:1px solid #C7D2FE;">💬 Menunggu Penawaran</span>
                                <?php else: ?>
                                    <span class="badge-tag badge-amber">⏳ Pending</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:right;">
                                <div style="display:flex; justify-content:flex-end; gap:6px; align-items:center;">
                                    <a href="Invoice.php?order=<?= urlencode((string)$ord['order_number']) ?>" style="background:#FAF3DE; color:#701C2F; border:1px solid #E5D7B7; padding:5px 8px; border-radius:8px; font-weight:700; font-size:11px; text-decoration:none;" title="Lihat Invoice">🧾</a>
                                    <?php if ($safeResultUrl !== ''): ?>
                                        <a href="<?= e($safeResultUrl) ?>" target="_blank" rel="noopener noreferrer" style="background:#059669; color:#FFFFFF; padding:5px 12px; border-radius:8px; font-weight:700; font-size:11px; text-decoration:none;" title="Buka Website Undangan">Buka Web ↗</a>
                                    <?php endif; ?>
                                    <a href="Status%20&%20TrackingOrder.php?order=<?= urlencode((string)$ord['order_number']) ?>" style="background:#701C2F; color:#FFFFFF; padding:5px 12px; border-radius:8px; font-weight:700; font-size:11px; text-decoration:none;">Tracking →</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($active_order):
            $step = (int)($active_order['step_index'] ?? 0) + 1;
            $activeSafeLink = safe_http_url($active_order['result_link'] ?? '');
        ?>
        <div class="order-spotlight">
            <div class="spotlight-header">
                <h2>
                    <span>Pesanan Aktif:</span>
                    <span class="badge-order-no"><?= e($active_order['order_number']) ?></span>
                </h2>
                <a href="Status%20&%20TrackingOrder.php?order=<?= urlencode((string)$active_order['order_number']) ?>" style="color: #721B2F; font-size: 13px; font-weight: 700; text-decoration: none;">
                    Buka Detail &amp; Tracking →
                </a>
            </div>

            <div style="font-size: 13px; color: #4B5563; margin-bottom: 12px;">
                Template / Layanan: <strong><?= e($active_order['template_name'] ?: 'Custom Full Bespoke') ?></strong> |
                Total: <strong><?= (($active_order['type'] ?? '') === 'custom' && (float)($active_order['total_price'] ?? 0) <= 0) ? 'Menunggu Penawaran Resmi' : e(format_rupiah($active_order['total_price'] ?? 0)) ?></strong>
                (Status: <strong style="color: <?= ($active_order['payment_status'] ?? '') === 'lunas' ? '#10B981' : '#F59E0B' ?>"><?= e(strtoupper((string)($active_order['payment_status'] ?? 'pending'))) ?></strong>)
            </div>

            <?php if ($activeSafeLink !== ''): ?>
            <div style="background:#ECFDF5; border:1.5px solid #A7F3D0; padding:10px 14px; border-radius:12px; margin-bottom:14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="font-size:18px;">🌐</span>
                    <div>
                        <span style="font-size:10px; font-weight:800; color:#065F46; text-transform:uppercase;">Link Website Undangan Jadi:</span>
                        <a href="<?= e($activeSafeLink) ?>" target="_blank" rel="noopener noreferrer" style="display:block; font-size:13px; font-weight:700; color:#059669; text-decoration:underline;">
                            <?= e($activeSafeLink) ?>
                        </a>
                    </div>
                </div>
                <div style="display:flex; gap:6px;">
                    <a href="<?= e($activeSafeLink) ?>" target="_blank" rel="noopener noreferrer" style="background:#059669; color:#FFFFFF; padding:6px 14px; border-radius:8px; font-weight:700; font-size:11px; text-decoration:none;">Buka Web ↗</a>
                    <a href="Status%20&%20TrackingOrder.php?order=<?= urlencode((string)$active_order['order_number']) ?>" style="background:#FAF3DE; color:#701C2F; border:1px solid #E5D7B7; padding:6px 12px; border-radius:8px; font-weight:700; font-size:11px; text-decoration:none;">Tracking &amp; Share</a>
                </div>
            </div>
            <?php endif; ?>

            <?php if (($active_order['type'] ?? '') === 'custom' && $active_custom_bundle): ?>
                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; background:#FAF3DE; border:1px solid #E2D3AF; padding:12px 16px; border-radius:12px;">
                    <div>
                        <span style="font-size:11px; font-weight:800; color:#701C2F;">ALUR 9 TAHAPAN CUSTOM FULL BESPOKE</span>
                        <div style="font-size:13px; font-weight:700; color:#1F2937; margin-top:2px;">
                            Tahap Saat Ini: <strong>Step <?= (int)$active_custom_bundle['activeStepNum'] ?> dari 9</strong> — <?= e($active_custom_bundle['stepBadge']['label']) ?>
                        </div>
                    </div>
                    <a href="Status%20&%20TrackingOrder.php?order=<?= urlencode((string)$active_order['order_number']) ?>" style="background:#701C2F; color:#FFFFFF; padding:8px 14px; border-radius:10px; font-size:12px; font-weight:700; text-decoration:none;">Pantau 9 Tahap Custom →</a>
                </div>
            <?php else: ?>
            <div class="progress-steps-row">
                <div class="step-node <?= $step >= 1 ? ($step > 1 ? 'completed' : 'active') : '' ?>">
                    <div class="step-circle">1</div>
                    <div class="step-label">Pilih Desain</div>
                </div>
                <div class="step-node <?= $step >= 2 ? ($step > 2 ? 'completed' : 'active') : '' ?>">
                    <div class="step-circle">2</div>
                    <div class="step-label">Pembayaran</div>
                </div>
                <div class="step-node <?= $step >= 3 ? ($step > 3 ? 'completed' : 'active') : '' ?>">
                    <div class="step-circle">3</div>
                    <div class="step-label">Data Acara</div>
                </div>
                <div class="step-node <?= $step >= 4 ? ($step > 4 ? 'completed' : 'active') : '' ?>">
                    <div class="step-circle">4</div>
                    <div class="step-label">Pengerjaan</div>
                </div>
                <div class="step-node <?= $step >= 5 ? ($step > 5 ? 'completed' : 'active') : '' ?>">
                    <div class="step-circle">5</div>
                    <div class="step-label">Review Web</div>
                </div>
                <div class="step-node <?= $step >= 6 ? 'completed' : '' ?>">
                    <div class="step-circle">6</div>
                    <div class="step-label">Selesai</div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="action-grid">
            <a href="Katalog%20Template.php" class="action-card">
                <div>
                    <span style="font-size: 26px;">🎨</span>
                    <h3>Katalog Template</h3>
                    <p>Lihat koleksi desain premium, coba live preview demo web, dan lakukan pemesanan.</p>
                </div>
                <span style="font-weight: 700; font-size: 12px; color: #721B2F; margin-top: 14px;">Buka Katalog →</span>
            </a>

            <a href="Status%20&%20TrackingOrder.php" class="action-card">
                <div>
                    <span style="font-size: 26px;">📦</span>
                    <h3>Status &amp; Tracking Order</h3>
                    <p>Pantau status tahap pengerjaan undangan dan perbarui informasi rincian acara.</p>
                </div>
                <span style="font-weight: 700; font-size: 12px; color: #721B2F; margin-top: 14px;">Buka Tracking →</span>
            </a>

            <a href="../Communication_U/Inbox%20CS.php" class="action-card">
                <div>
                    <span style="font-size: 26px;">💬</span>
                    <h3>Inbox CS (Diskusi)</h3>
                    <p>Hubungi admin desainer langsung melalui room chat mandiri akun Anda.</p>
                </div>
                <span style="font-weight: 700; font-size: 12px; color: #721B2F; margin-top: 14px;">Mulai Diskusi →</span>
            </a>
        </div>
    </main>
</body>
</html>
