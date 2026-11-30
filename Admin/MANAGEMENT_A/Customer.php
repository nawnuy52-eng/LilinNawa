<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$adminUser = require_admin();

$search = trim((string)($_GET['search'] ?? ''));

$sql = "
    SELECT u.id, u.name, u.email, u.phone, u.address, u.created_at,
           COUNT(o.id) AS order_count,
           COALESCE(SUM(CASE WHEN o.payment_status = 'lunas' AND o.status <> 'dibatalkan' THEN o.total_price ELSE 0 END), 0) AS total_spend
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.id
    WHERE u.role = 'customer'
";
$params = [];
if ($search !== '') {
    $sql .= " AND (u.name LIKE ? OR u.phone LIKE ? OR u.email LIKE ? OR u.address LIKE ?)";
    $like = '%' . $search . '%';
    $params = [$like, $like, $like, $like];
}
$sql .= " GROUP BY u.id ORDER BY u.created_at DESC, u.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$activeAdminMenu = 'customer';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Customer - Admin LilinNawa</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-wrapper">
    <?php include __DIR__ . '/../../includes/admin-sidebar.php'; ?>

    <main class="admin-main">
        <div class="page-title-box">
            <h2>Data &amp; Direktori Pelanggan</h2>
            <p>Daftar seluruh calon pengantin yang terdaftar, riwayat transaksi pesanan, dan kontak WhatsApp.</p>
        </div>

        <!-- Filter Pencarian Customer (Live Search) -->
        <div class="table-card" style="padding:14px 20px; margin-bottom:20px;">
            <form method="GET" onsubmit="return false;" style="display:flex; gap:10px;">
                <input type="text" id="customerLiveSearch" name="search" value="<?= e($search) ?>" placeholder="Cari nama, WhatsApp, email, atau alamat..." style="flex:1; padding:10px 14px; border:1px solid #ccc; border-radius:10px; font-size:13px;" oninput="filterCustomersLive()">
                <?php if ($search !== ''): ?>
                    <a href="Customer.php" class="btn-admin btn-secondary">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-card">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Nama Customer</th>
                            <th>Kontak WhatsApp</th>
                            <th>Email</th>
                            <th>Alamat Domisili</th>
                            <th>Total Order</th>
                            <th>Total Transaksi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="7" style="text-align:center; padding:32px; color:#9CA3AF;">Belum ada customer yang terdaftar.</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($customers as $c): ?>
                        <tr>
                            <td>
                                <strong><?= e($c['name']) ?></strong><br>
                                <small style="color:#6B7280; font-size:11px;">ID: #USR-<?= (int)$c['id'] ?></small>
                            </td>
                            <td>
                                <strong style="color:#701C2F;"><?= e($c['phone']) ?></strong>
                            </td>
                            <td><?= e($c['email']) ?></td>
                            <td>
                                <span style="font-size:11.5px; color:#4B5563;"><?= e($c['address'] ?: 'Kota Bandung, Jawa Barat') ?></span>
                            </td>
                            <td>
                                <span class="admin-badge admin-badge-maroon"><?= (int)$c['order_count'] ?> Pesanan</span>
                            </td>
                            <td>
                                <strong><?= e(format_rupiah($c['total_spend'] ?? 0)) ?></strong>
                            </td>
                            <td>
                                <div style="display:flex; gap:6px;">
                                    <a href="https://wa.me/<?= e(format_wa_international((string)$c['phone'])) ?>" target="_blank" rel="noopener" class="btn-admin btn-gold" style="font-size:11px; padding:4px 10px;">
                                        💬 WhatsApp
                                    </a>
                                    <a href="../MAIN_A/Order.php?search=<?= urlencode((string)$c['phone']) ?>" class="btn-admin btn-secondary" style="font-size:11px; padding:4px 10px;">
                                        📦 Lihat Order
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="../assets/js/admin.js"></script>
    <script>
    function filterCustomersLive() {
        var val = (document.getElementById('customerLiveSearch').value || '').toLowerCase().trim();
        var rows = document.querySelectorAll('.admin-table tbody tr');
        rows.forEach(function(row) {
            var text = (row.innerText || row.textContent).toLowerCase();
            row.style.display = text.indexOf(val) > -1 ? '' : 'none';
        });
    }
    </script>
</body>
</html>
