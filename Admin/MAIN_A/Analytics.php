<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$adminUser = require_admin();

$todayYmd = date('Y-m-d');
$defaultStart = date('Y-m-01');
$startDate = trim((string)($_GET['start_date'] ?? $defaultStart));
$endDate   = trim((string)($_GET['end_date'] ?? $todayYmd));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = $defaultStart;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = $todayYmd;
}
if ($startDate > $endDate) {
    $tmp = $startDate;
    $startDate = $endDate;
    $endDate = $tmp;
}

$rangeStart = $startDate . ' 00:00:00';
$rangeEnd   = $endDate . ' 23:59:59';

// 1. Fetch all orders created within the selected period
$stmtOrders = $pdo->prepare(
    "SELECT id, order_number, template_name, type, total_price, status, payment_status, created_at
     FROM orders
     WHERE created_at >= ? AND created_at <= ?
     ORDER BY created_at DESC"
);
$stmtOrders->execute([$rangeStart, $rangeEnd]);
$ordersInPeriod = $stmtOrders->fetchAll();

// 2. Fetch regular refund requests in period (by processed_at if completed, else created_at)
$stmtRegRefunds = $pdo->prepare(
    "SELECT id, order_id, refund_amount, status, created_at, processed_at
     FROM refund_requests
     WHERE COALESCE(processed_at, created_at) >= ? AND COALESCE(processed_at, created_at) <= ?"
);
$stmtRegRefunds->execute([$rangeStart, $rangeEnd]);
$regRefundsInPeriod = $stmtRegRefunds->fetchAll();

// 3. Fetch custom refund requests in period
$stmtCustomRefunds = $pdo->prepare(
    "SELECT id, order_id, requested_amount, approved_amount, status, created_at, processed_at, completed_at
     FROM custom_refund_requests
     WHERE COALESCE(completed_at, processed_at, created_at) >= ? AND COALESCE(completed_at, processed_at, created_at) <= ?"
);
$stmtCustomRefunds->execute([$rangeStart, $rangeEnd]);
$customRefundsInPeriod = $stmtCustomRefunds->fetchAll();

$grossRevenue = 0;
$paidOrderCount = 0;
$totalOrdersInPeriod = count($ordersInPeriod);

$serviceBreakdown = [
    'regularOrders'    => 0,
    'regularPaidCount' => 0,
    'regularGross'     => 0,
    'regularRefund'    => 0,
    'regularNet'       => 0,
    'customOrders'     => 0,
    'customPaidCount'  => 0,
    'customGross'      => 0,
    'customRefund'     => 0,
    'customNet'        => 0,
];

$statusCounts = [
    'pilih_template' => 0,
    'konsultasi'     => 0,
    'data_terkirim'  => 0,
    'diproses'       => 0,
    'undangan_jadi'  => 0,
    'dikirim'        => 0,
    'selesai'        => 0,
    'dibatalkan'     => 0,
];

$dailyMap = [];
$templateMap = [];

foreach ($ordersInPeriod as $o) {
    $st = (string)($o['status'] ?? 'pilih_template');
    if (isset($statusCounts[$st])) {
        $statusCounts[$st]++;
    }

    $isCustom = (($o['type'] ?? 'template') === 'custom');
    if ($isCustom) {
        $serviceBreakdown['customOrders']++;
    } else {
        $serviceBreakdown['regularOrders']++;
    }

    if (($o['payment_status'] ?? 'pending') === 'lunas') {
        $price = (int)($o['total_price'] ?? 0);
        $grossRevenue += $price;
        $paidOrderCount++;

        if ($isCustom) {
            $serviceBreakdown['customPaidCount']++;
            $serviceBreakdown['customGross'] += $price;
        } else {
            $serviceBreakdown['regularPaidCount']++;
            $serviceBreakdown['regularGross'] += $price;
        }

        $dateKey = substr((string)$o['created_at'], 0, 10);
        if (!isset($dailyMap[$dateKey])) {
            $dailyMap[$dateKey] = ['paid_orders' => 0, 'gross' => 0, 'refund' => 0];
        }
        $dailyMap[$dateKey]['paid_orders']++;
        $dailyMap[$dateKey]['gross'] += $price;

        $tplName = trim((string)($o['template_name'] ?? ''));
        if ($tplName === '') {
            $tplName = $isCustom ? 'Custom Full Bespoke' : 'Template Undangan';
        }
        if (!isset($templateMap[$tplName])) {
            $templateMap[$tplName] = [
                'template_name' => $tplName,
                'total_sold'    => 0,
                'gross_total'   => 0,
            ];
        }
        $templateMap[$tplName]['total_sold']++;
        $templateMap[$tplName]['gross_total'] += $price;
    }
}

$refundStatusCounts = [
    'diajukan'          => 0,
    'disetujui'         => 0,
    'diproses_transfer' => 0,
    'selesai'           => 0,
    'ditolak'           => 0,
];
$completedRefundTotal = 0;
$completedRefundCount = 0;
$pendingRefundCount = 0;

foreach ($regRefundsInPeriod as $rr) {
    $st = (string)($rr['status'] ?? 'diajukan');
    if (isset($refundStatusCounts[$st])) {
        $refundStatusCounts[$st]++;
    }
    if ($st === 'selesai') {
        $amt = (int)($rr['refund_amount'] ?? 0);
        $completedRefundTotal += $amt;
        $completedRefundCount++;
        $serviceBreakdown['regularRefund'] += $amt;

        $dateKey = substr((string)($rr['processed_at'] ?: $rr['created_at']), 0, 10);
        if (!isset($dailyMap[$dateKey])) {
            $dailyMap[$dateKey] = ['paid_orders' => 0, 'gross' => 0, 'refund' => 0];
        }
        $dailyMap[$dateKey]['refund'] += $amt;
    } elseif ($st !== 'ditolak') {
        $pendingRefundCount++;
    }
}

foreach ($customRefundsInPeriod as $cr) {
    $st = (string)($cr['status'] ?? 'diajukan');
    $bucket = ($st === 'evaluasi_admin') ? 'diajukan' : $st;
    if (isset($refundStatusCounts[$bucket])) {
        $refundStatusCounts[$bucket]++;
    }
    if ($st === 'selesai') {
        $amt = (int)($cr['approved_amount'] ?: $cr['requested_amount'] ?: 0);
        $completedRefundTotal += $amt;
        $completedRefundCount++;
        $serviceBreakdown['customRefund'] += $amt;

        $dateKey = substr((string)($cr['completed_at'] ?: ($cr['processed_at'] ?: $cr['created_at'])), 0, 10);
        if (!isset($dailyMap[$dateKey])) {
            $dailyMap[$dateKey] = ['paid_orders' => 0, 'gross' => 0, 'refund' => 0];
        }
        $dailyMap[$dateKey]['refund'] += $amt;
    } elseif ($st !== 'ditolak') {
        $pendingRefundCount++;
    }
}

$serviceBreakdown['regularNet'] = $serviceBreakdown['regularGross'] - $serviceBreakdown['regularRefund'];
$serviceBreakdown['customNet']  = $serviceBreakdown['customGross'] - $serviceBreakdown['customRefund'];

$netRevenue = $grossRevenue - $completedRefundTotal;
$averageOrderValue = $paidOrderCount > 0 ? (int)round($grossRevenue / $paidOrderCount) : 0;

krsort($dailyMap);

$topTemplates = array_values($templateMap);
usort($topTemplates, static function (array $a, array $b): int {
    if ($b['gross_total'] !== $a['gross_total']) {
        return $b['gross_total'] <=> $a['gross_total'];
    }
    return $b['total_sold'] <=> $a['total_sold'];
});
$topTemplates = array_slice($topTemplates, 0, 10);

$statusLabels = [
    'pilih_template' => 'Pilih template',
    'konsultasi'     => 'Konsultasi / menunggu pembayaran',
    'data_terkirim'  => 'Data acara terkirim',
    'diproses'       => 'Sedang diproses',
    'undangan_jadi'  => 'Undangan jadi / review',
    'dikirim'        => 'Dikirim',
    'selesai'        => 'Selesai',
    'dibatalkan'     => 'Dibatalkan',
];

$refundLabels = [
    'diajukan'          => 'Diajukan / menunggu review',
    'disetujui'         => 'Disetujui',
    'diproses_transfer' => 'Sedang diproses transfer',
    'selesai'           => 'Selesai / dana ditransfer',
    'ditolak'           => 'Ditolak',
];

$activeAdminMenu = 'analytics';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Analytics &amp; Omset - Admin LilinNawa</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="home.css">
    <style>
        .analytics-page{padding:24px 30px;max-width:1500px;margin:0 auto;box-sizing:border-box}
        .analytics-filters{display:flex;gap:12px;align-items:end;flex-wrap:wrap;background:#fff;padding:16px;border:1px solid #e5e7eb;border-radius:14px;margin:20px 0}
        .analytics-filters label{display:flex;flex-direction:column;gap:6px;font-size:12px;font-weight:700;color:#4b5563}
        .analytics-filters input{padding:9px 10px;border:1px solid #d1d5db;border-radius:8px;font:inherit}
        .analytics-filters button,.analytics-filters a{padding:10px 15px;border:0;border-radius:8px;background:#701c2f;color:#fff;text-decoration:none;font-weight:700;cursor:pointer}
        .analytics-filters a{background:#f3f4f6;color:#374151}
        .analytics-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:22px}
        .analytics-card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:20px;box-shadow:0 4px 14px rgba(0,0,0,.025)}
        .analytics-card .label{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.4px;color:#6b7280}
        .analytics-card .value{font-size:clamp(21px,2.2vw,28px);font-weight:800;color:#701c2f;margin:8px 0}
        .analytics-card small{color:#6b7280;font-size:12px}
        .analytics-grid{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:20px;align-items:start}
        .analytics-panel{background:#fff;border:1px solid #e5e7eb;border-radius:16px;overflow:hidden;margin-bottom:20px}
        .analytics-panel h3{font-size:16px;margin:0;padding:17px 20px;border-bottom:1px solid #e5e7eb;color:#111827}
        .analytics-panel .panel-body{padding:18px 20px}
        .analytics-table-wrap{overflow-x:auto}
        .analytics-table{border-collapse:collapse;width:100%;font-size:13px}
        .analytics-table th,.analytics-table td{text-align:left;padding:12px 14px;border-bottom:1px solid #f0f1f3;white-space:nowrap}
        .analytics-table th{background:#f9fafb;color:#6b7280;font-size:11px;text-transform:uppercase}
        .money-positive{color:#047857;font-weight:800}.money-negative{color:#b91c1c;font-weight:800}
        .status-row{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid #f3f4f6;font-size:13px}
        .status-row:last-child{border-bottom:0}.status-count{font-weight:800;color:#701c2f}
        .formula-note{font-size:12px;color:#6b7280;line-height:1.65;background:#f9fafb;border-radius:10px;padding:12px 14px;margin-top:14px}
        .empty-row{text-align:center;color:#9ca3af;padding:22px!important}
        @media(max-width:900px){.analytics-page{padding:18px 14px}.analytics-grid{grid-template-columns:1fr}}
    </style>
</head>
<body class="admin-wrapper">
<?php include __DIR__ . '/../../includes/admin-sidebar.php'; ?>
<main class="admin-main analytics-page">
    <div class="page-title-box">
        <h2>Laporan Omset &amp; Analitik Penjualan</h2>
        <p>Ringkasan pendapatan kotor, refund yang telah selesai, pendapatan bersih, dan performa pesanan LilinNawa.</p>
    </div>

    <form class="analytics-filters" method="get">
        <label>Dari tanggal
            <input type="date" name="start_date" value="<?= e($startDate) ?>" required>
        </label>
        <label>Sampai tanggal
            <input type="date" name="end_date" value="<?= e($endDate) ?>" required>
        </label>
        <button type="submit">Tampilkan Laporan</button>
        <a href="Analytics.php">Bulan Ini</a>
    </form>

    <section class="analytics-stats">
        <div class="analytics-card">
            <div class="label">Pendapatan Kotor</div>
            <div class="value"><?= e(format_rupiah($grossRevenue)) ?></div>
            <small><?= (int)$paidOrderCount ?> pesanan dengan pembayaran lunas pada periode terpilih</small>
        </div>
        <div class="analytics-card">
            <div class="label">Refund Selesai</div>
            <div class="value" style="color:#b91c1c"><?= e(format_rupiah($completedRefundTotal)) ?></div>
            <small><?= (int)$completedRefundCount ?> pengajuan refund berstatus selesai pada periode terpilih</small>
        </div>
        <div class="analytics-card">
            <div class="label">Pendapatan Bersih</div>
            <div class="value" style="color:<?= $netRevenue < 0 ? '#b91c1c' : '#047857' ?>"><?= e(format_rupiah($netRevenue)) ?></div>
            <small>Pendapatan kotor dikurangi refund selesai</small>
        </div>
        <div class="analytics-card">
            <div class="label">Rata-rata Nilai Order (AOV)</div>
            <div class="value"><?= e(format_rupiah($averageOrderValue)) ?></div>
            <small>Pendapatan kotor dibagi jumlah order lunas</small>
        </div>
    </section>

    <section class="analytics-panel" style="margin-bottom:22px;">
        <h3>⚖️ Perbandingan Layanan: Template Reguler vs Custom Full Bespoke</h3>
        <div class="analytics-table-wrap">
            <table class="analytics-table">
                <thead>
                    <tr>
                        <th>Jenis Layanan</th>
                        <th>Total Order Dibuat</th>
                        <th>Order Lunas</th>
                        <th>Pendapatan Kotor</th>
                        <th>Refund Selesai</th>
                        <th>Pendapatan Bersih</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>🎨 Template Reguler</strong></td>
                        <td><?= (int)$serviceBreakdown['regularOrders'] ?> pesanan</td>
                        <td><?= (int)$serviceBreakdown['regularPaidCount'] ?> lunas</td>
                        <td><?= e(format_rupiah($serviceBreakdown['regularGross'])) ?></td>
                        <td class="money-negative"><?= e(format_rupiah($serviceBreakdown['regularRefund'])) ?></td>
                        <td class="<?= $serviceBreakdown['regularNet'] < 0 ? 'money-negative' : 'money-positive' ?>"><?= e(format_rupiah($serviceBreakdown['regularNet'])) ?></td>
                    </tr>
                    <tr>
                        <td><strong>✨ Custom Full Bespoke</strong></td>
                        <td><?= (int)$serviceBreakdown['customOrders'] ?> pesanan</td>
                        <td><?= (int)$serviceBreakdown['customPaidCount'] ?> lunas</td>
                        <td><?= e(format_rupiah($serviceBreakdown['customGross'])) ?></td>
                        <td class="money-negative"><?= e(format_rupiah($serviceBreakdown['customRefund'])) ?></td>
                        <td class="<?= $serviceBreakdown['customNet'] < 0 ? 'money-negative' : 'money-positive' ?>"><?= e(format_rupiah($serviceBreakdown['customNet'])) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="analytics-grid">
        <div>
            <div class="analytics-panel">
                <h3>📅 Ringkasan Harian</h3>
                <div class="analytics-table-wrap">
                    <table class="analytics-table">
                        <thead><tr><th>Tanggal</th><th>Order Lunas</th><th>Kotor</th><th>Refund Selesai</th><th>Bersih Harian</th></tr></thead>
                        <tbody>
                        <?php if (empty($dailyMap)): ?>
                            <tr><td colspan="5" class="empty-row">Belum ada transaksi/refund pada periode ini.</td></tr>
                        <?php else: foreach ($dailyMap as $dateKey => $d):
                            $dailyNet = $d['gross'] - $d['refund'];
                        ?>
                            <tr>
                                <td><?= e(format_dmy($dateKey)) ?></td>
                                <td><?= (int)$d['paid_orders'] ?></td>
                                <td><?= e(format_rupiah($d['gross'])) ?></td>
                                <td class="money-negative"><?= e(format_rupiah($d['refund'])) ?></td>
                                <td class="<?= $dailyNet < 0 ? 'money-negative' : 'money-positive' ?>"><?= e(format_rupiah($dailyNet)) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="formula-note">
                    <strong>Rumus:</strong> Pendapatan kotor = jumlah <code>total_price</code> dari order Reguler &amp; Custom berstatus lunas.
                    Refund selesai = jumlah <code>refund_requests</code> (Reguler) + <code>custom_refund_requests</code> (Custom) berstatus <code>selesai</code>.
                    Pendapatan bersih = pendapatan kotor &minus; total refund selesai. Pesanan belum dibayar dan refund belum selesai tidak mengurangi pendapatan bersih.
                </div>
            </div>

            <div class="analytics-panel">
                <h3>🏆 Template Terlaris pada Periode Terpilih</h3>
                <div class="analytics-table-wrap">
                    <table class="analytics-table">
                        <thead><tr><th>Template</th><th>Order Lunas</th><th>Pendapatan Kotor</th></tr></thead>
                        <tbody>
                        <?php if (empty($topTemplates)): ?>
                            <tr><td colspan="3" class="empty-row">Belum ada order lunas untuk periode ini.</td></tr>
                        <?php else: foreach ($topTemplates as $tpl): ?>
                            <tr>
                                <td><strong><?= e($tpl['template_name']) ?></strong></td>
                                <td><?= (int)$tpl['total_sold'] ?> pesanan</td>
                                <td class="money-positive"><?= e(format_rupiah($tpl['gross_total'])) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>
            <div class="analytics-panel">
                <h3>📦 Status Pesanan</h3>
                <div class="panel-body">
                    <div class="status-row"><span>Total semua pesanan dibuat</span><span class="status-count"><?= (int)$totalOrdersInPeriod ?></span></div>
                    <?php foreach ($statusLabels as $key => $label): ?>
                        <div class="status-row"><span><?= e($label) ?></span><span class="status-count"><?= (int)($statusCounts[$key] ?? 0) ?></span></div>
                    <?php endforeach; ?>
                    <div class="formula-note">Status operasional menunjukkan tahap pesanan, bukan bukti bahwa pembayaran atau refund sudah terjadi.</div>
                </div>
            </div>

            <div class="analytics-panel">
                <h3>💸 Status Pengajuan Refund</h3>
                <div class="panel-body">
                    <?php foreach ($refundLabels as $key => $label): ?>
                        <div class="status-row"><span><?= e($label) ?></span><span class="status-count"><?= (int)($refundStatusCounts[$key] ?? 0) ?></span></div>
                    <?php endforeach; ?>
                    <div class="status-row"><strong>Refund belum selesai</strong><strong class="status-count"><?= (int)$pendingRefundCount ?></strong></div>
                    <div class="formula-note">Refund belum selesai tidak masuk ke total refund yang mengurangi pendapatan. Pesanan dibatalkan tanpa refund selesai juga tidak dihitung sebagai refund.</div>
                </div>
            </div>
        </div>
    </section>
</main>
<script src="../assets/js/admin.js"></script>
</body>
</html>
