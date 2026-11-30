<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$currentUser = require_customer();
$user_id = (int)$currentUser['id'];
$user_name = (string)$currentUser['name'];
$user_email = (string)$currentUser['email'];
$user_phone = (string)$currentUser['phone'];

$active_menu = 'katalog';
$sidebarCounts = get_user_sidebar_counts($user_id, $user_phone);
$unread_chat = $sidebarCounts['unread_chat'];
$unread_notif = $sidebarCounts['unread_notif'];

$error_code = trim((string)($_GET['err'] ?? ''));

// Handle Order Creation POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pilih_template_data_awal') {
    require_csrf_or_die();

    $templateId = (int)($_POST['template_id'] ?? 0);
    $namaAcara = trim((string)($_POST['nama_acara'] ?? ''));
    $tanggalAcara = trim((string)($_POST['tanggal_acara'] ?? ''));
    $lokasiAcara = trim((string)($_POST['lokasi_acara'] ?? ''));
    $customerPhone = trim((string)($_POST['customer_phone'] ?? $user_phone));
    $catatanKhusus = trim((string)($_POST['catatan_khusus'] ?? ''));

    $tplStmt = $pdo->prepare('SELECT * FROM templates WHERE id = ? AND is_active = 1 LIMIT 1');
    $tplStmt->execute([$templateId]);
    $tpl = $tplStmt->fetch();

    if (!$tpl) {
        redirect_to('/User/Main_U/Katalog%20Template.php?err=template_unavailable');
    }

    $basePrice = (float)$tpl['price'];
    $discPrice = (float)($tpl['discount_price'] ?? 0);
    $effectivePrice = ($discPrice > 0 && $discPrice < $basePrice) ? $discPrice : $basePrice;
    $discountAmount = ($discPrice > 0 && $discPrice < $basePrice) ? ($basePrice - $discPrice) : 0;

    $orderNumber = generate_order_number('regular');

    try {
        $pdo->beginTransaction();

        $ordStmt = $pdo->prepare(
            'INSERT INTO orders (order_number, user_id, customer_name, customer_email, customer_phone, template_id, template_name, type, total_price, status, step_index, payment_status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $ordStmt->execute([
            $orderNumber,
            $user_id,
            $user_name,
            $user_email,
            $customerPhone !== '' ? $customerPhone : $user_phone,
            (int)$tpl['id'],
            (string)$tpl['title'],
            'template',
            $effectivePrice,
            'pilih_template',
            1,
            'pending',
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $evStmt = $pdo->prepare(
            'INSERT INTO order_event_details (order_id, nama_acara, tanggal_acara, lokasi_acara, catatan_khusus)
             VALUES (?, ?, ?, ?, ?)'
        );
        $evStmt->execute([
            $orderId,
            $namaAcara !== '' ? $namaAcara : ($user_name . ' — ' . $tpl['title']),
            $tanggalAcara !== '' ? $tanggalAcara : null,
            $lokasiAcara,
            $catatanKhusus,
        ]);

        $invNumber = generate_invoice_number($orderNumber);
        $invStmt = $pdo->prepare(
            'INSERT INTO invoices (invoice_number, order_id, subtotal, discount_amount, total_amount, payment_status, issued_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $invStmt->execute([
            $invNumber,
            $orderId,
            $basePrice,
            $discountAmount,
            $effectivePrice,
            'pending',
        ]);

        create_notification(
            'admin',
            null,
            'order',
            'Pesanan Template Baru: ' . $orderNumber,
            $user_name . ' memesan template "' . $tpl['title'] . '" (' . format_rupiah($effectivePrice) . ').',
            '/Admin/MAIN_A/Order.php?order=' . urlencode($orderNumber),
            $orderId
        );
        create_notification(
            'customer',
            $user_id,
            'order',
            'Pesanan ' . $orderNumber . ' Berhasil Dibuat',
            'Template "' . $tpl['title'] . '" telah dipilih. Silakan lanjutkan pembayaran di Tracking Order.',
            '/User/Main_U/Status%20&%20TrackingOrder.php?order=' . urlencode($orderNumber),
            $orderId
        );

        $pdo->commit();
        redirect_to('/User/Main_U/Status%20&%20TrackingOrder.php?order=' . urlencode($orderNumber));
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        redirect_to('/User/Main_U/Katalog%20Template.php?err=order_failed');
    }
}

$selected_category = trim((string)($_GET['cat'] ?? 'all'));
if ($selected_category === '' || $selected_category === 'all') {
    $tplRows = $pdo->query('SELECT * FROM templates WHERE is_active = 1 ORDER BY id DESC')->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT * FROM templates WHERE is_active = 1 AND category = ? ORDER BY id DESC');
    $stmt->execute([$selected_category]);
    $tplRows = $stmt->fetchAll();
}

// Fetch active master features per template
$featRows = $pdo->query(
    'SELECT tf.template_id, f.id, f.name
     FROM template_features tf
     INNER JOIN features f ON f.id = tf.feature_id
     WHERE f.is_active = 1
     ORDER BY f.id ASC'
)->fetchAll();
$featByTemplate = [];
foreach ($featRows as $fr) {
    $tid = (int)$fr['template_id'];
    if (!isset($featByTemplate[$tid])) {
        $featByTemplate[$tid] = [];
    }
    $featByTemplate[$tid][] = [
        'id' => (int)$fr['id'],
        'name' => (string)$fr['name'],
        'slug' => '',
        'icon' => '✓',
    ];
}

$templates_list = [];
foreach ($tplRows as $row) {
    $tid = (int)$row['id'];
    $row['image_url_resolved'] = resolve_template_image_url($row['image_url'] ?? '');
    $row['feature_list'] = $featByTemplate[$tid] ?? [];
    if (empty($row['feature_list']) && !empty($row['features'])) {
        $parts = array_filter(array_map('trim', explode(',', (string)$row['features'])));
        foreach ($parts as $idx => $pName) {
            $row['feature_list'][] = ['id' => $idx + 1, 'name' => $pName, 'slug' => '', 'icon' => '✓'];
        }
    }
    $row['invitation_type'] = $row['invitation_type'] ?: default_invitation_type_for_category((string)($row['category'] ?? ''));
    $row['display_type'] = $row['display_type'] ?: 'Digital Responsif';
    $row['design_style'] = $row['design_style'] ?: 'Elegan Modern';
    $templates_list[] = $row;
}

$cacheBuster = '20260401';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Template - LilinNawa</title>

    <link rel="stylesheet" href="../sidebar.css?v=<?= e($cacheBuster) ?>">
    <link rel="stylesheet" href="katalog%20template.css?v=<?= e($cacheBuster) ?>">

    <style>
        .modal-data-awal-overlay {
            display: none;
            position: fixed;
            z-index: 99999;
            inset: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
            padding: 16px;
            box-sizing: border-box;
        }
        .modal-data-awal-card {
            background: #FFFFFF;
            width: 100%;
            max-width: 580px;
            max-height: 90vh;
            overflow-y: auto;
            border-radius: 20px;
            border: 1px solid #E5D7B7;
            box-shadow: 0 20px 40px rgba(112, 28, 47, 0.2);
            padding: 26px;
            position: relative;
        }
        .template-thumb img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .template-image-placeholder {
            width: 100%;
            height: 100%;
            min-height: 180px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #FAF3DE;
            color: #701C2F;
            text-align: center;
            padding: 16px;
            box-sizing: border-box;
        }
    </style>
</head>

<body class="user-layout">

<?php include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

<main class="user-main-content">

    <?php if ($error_code === 'template_unavailable'): ?>
        <div role="alert" style="background:#FEF2F2;color:#991B1B;border:1px solid #FECACA;padding:12px 16px;border-radius:12px;margin-bottom:16px;">
            Template tidak tersedia atau sudah dinonaktifkan. Silakan pilih template lain.
        </div>
    <?php elseif ($error_code === 'order_failed'): ?>
        <div role="alert" style="background:#FEF2F2;color:#991B1B;border:1px solid #FECACA;padding:12px 16px;border-radius:12px;margin-bottom:16px;">
            Pesanan belum berhasil dibuat. Silakan coba kembali.
        </div>
    <?php endif; ?>

    <div class="catalog-header">
        <h1>🎨 Katalog Template Undangan Digital</h1>
        <p>Pilih desain favorit Anda, isi formulir data awal acara lewat jendela pop-up, dan pantau proses pengerjaan langsung di Tracking Order LilinNawa.</p>
    </div>

    <div style="background:linear-gradient(135deg,#701C2F 0%,#4A0E1C 100%);color:#FFF;border-radius:18px;padding:18px 24px;margin-bottom:22px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;box-shadow:0 4px 16px rgba(112,28,47,0.2);">
        <div style="display:flex;align-items:center;gap:14px;">
            <div style="width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,0.15);display:flex;align-items:center;justify-content:center;font-size:22px;">✨</div>
            <div>
                <h3 style="margin:0;font-size:16px;font-weight:700;color:#FDE68A;">Punya Konsep Sendiri? Buat Undangan Custom Bebas Konsep</h3>
                <p style="margin:3px 0 0;color:#F3F4F6;font-size:12px;">Buka halaman pemesanan kustom dari awal (Bespoke Design) sesuai referensi moodboard &amp; palet warna impian Anda.</p>
            </div>
        </div>
        <a href="Layanan%20Custom.php" style="background:#FDE68A;color:#701C2F;font-weight:800;font-size:12px;padding:10px 20px;border-radius:10px;text-decoration:none;white-space:nowrap;box-shadow:0 2px 8px rgba(0,0,0,0.15);">
            Buka Layanan Custom →
        </a>
    </div>

    <div style="background:#FFFFFF;border:1px solid #E5E7EB;border-radius:14px;padding:12px 18px;margin-bottom:20px;display:flex;align-items:center;gap:12px;box-shadow:0 2px 6px rgba(0,0,0,0.03);">
        <input type="text" id="userTplLiveSearch" placeholder="Cari template berdasarkan judul, fitur, atau kategori..." oninput="filterUserTemplatesLive()" style="width:100%;border:none;outline:none;font-size:13px;color:#1F2937;">
    </div>

    <div class="filter-tabs">
        <a href="Katalog%20Template.php?cat=all" class="filter-btn <?= ($selected_category === 'all' || $selected_category === '') ? 'active' : '' ?>">
            <span>Semua Desain</span>
        </a>
        <a href="Katalog%20Template.php?cat=Pernikahan" class="filter-btn <?= $selected_category === 'Pernikahan' ? 'active' : '' ?>">
            <span>💍 Pernikahan</span>
        </a>
        <a href="Katalog%20Template.php?cat=Ulang%20Tahun" class="filter-btn <?= $selected_category === 'Ulang Tahun' ? 'active' : '' ?>">
            <span>🎂 Ulang Tahun</span>
        </a>
        <a href="Katalog%20Template.php?cat=Khitanan" class="filter-btn <?= $selected_category === 'Khitanan' ? 'active' : '' ?>">
            <span>🌙 Khitanan</span>
        </a>
        <a href="Katalog%20Template.php?cat=Aqiqah" class="filter-btn <?= $selected_category === 'Aqiqah' ? 'active' : '' ?>">
            <span>👶 Aqiqah</span>
        </a>
        <a href="Katalog%20Template.php?cat=Wisuda" class="filter-btn <?= $selected_category === 'Wisuda' ? 'active' : '' ?>">
            <span>🎓 Wisuda</span>
        </a>
        <a href="Katalog%20Template.php?cat=<?= urlencode('Syukuran & Acara') ?>" class="filter-btn <?= $selected_category === 'Syukuran & Acara' ? 'active' : '' ?>">
            <span>🏢 Syukuran &amp; Acara</span>
        </a>
    </div>

    <div class="templates-grid">
        <?php if (empty($templates_list)): ?>
            <p style="grid-column:1/-1;text-align:center;padding:30px;color:#6B7280;">
                Belum ada template aktif pada kategori ini.
            </p>
        <?php endif; ?>

        <?php foreach ($templates_list as $row):
            $imageUrl = (string)($row['image_url_resolved'] ?? '');
            $basePrice = (float)($row['price'] ?? 0);
            $discountPrice = (float)($row['discount_price'] ?? 0);
            $effectivePrice = ($discountPrice > 0 && $discountPrice < $basePrice) ? $discountPrice : $basePrice;
            $demoUrl = trim((string)($row['preview_url'] ?? ''));
            $activeFeatures = $row['feature_list'] ?? [];
            $featNames = array_map(function ($f) { return $f['name'] ?? ''; }, $activeFeatures);
            $searchBlob = strtolower(implode(' ', [
                (string)($row['title'] ?? ''),
                (string)($row['category'] ?? ''),
                (string)($row['description'] ?? ''),
                (string)($row['invitation_type'] ?? ''),
                (string)($row['display_type'] ?? ''),
                (string)($row['design_style'] ?? ''),
                implode(' ', $featNames),
            ]));
            $rowJson = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        ?>
            <div class="template-card" data-search-text="<?= e($searchBlob) ?>">
                <div class="template-thumb">
                    <?php if ($imageUrl !== ''): ?>
                        <img src="<?= e($imageUrl) ?>" alt="<?= e($row['title'] ?: 'Template') ?>" loading="lazy" onerror="this.onerror=null;this.style.display='none';this.nextElementSibling.style.display='flex';">
                        <div class="template-image-placeholder" style="display:none;">Gambar tidak dapat dimuat.</div>
                    <?php else: ?>
                        <div class="template-image-placeholder">Gambar belum tersedia.</div>
                    <?php endif; ?>

                    <span class="category-tag"><?= e($row['category'] ?? '') ?></span>
                </div>

                <div class="template-body">
                    <div>
                        <h3><?= e($row['title'] ?? '') ?></h3>
                        <p class="template-desc">
                            <?= e($row['description'] ?: 'Desain undangan digital elegan dan responsif dari LilinNawa.') ?>
                        </p>

                        <button type="button"
                                class="btn-lihat-detail js-open-detail"
                                data-template="<?= e($rowJson) ?>">
                            <span class="detail-btn-label">Lihat Detail</span>
                            <span class="detail-arrow" aria-hidden="true">→</span>
                        </button>
                    </div>

                    <div>
                        <div class="template-price-row">
                            <span class="price-main"><?= e(format_rupiah($effectivePrice)) ?></span>
                            <?php if ($discountPrice > 0 && $discountPrice < $basePrice): ?>
                                <span class="price-discount"><?= e(format_rupiah($basePrice)) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="template-actions">
                            <button type="button" class="btn-demo js-live-demo" data-preview-url="<?= e($demoUrl) ?>" data-preview-title="<?= e($row['title'] ?? '') ?>">
                                Live Demo
                            </button>

                            <button type="button" class="btn-order-tpl js-order-tpl" data-template="<?= e($rowJson) ?>">
                                Pesan Desain
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<!-- MODAL DETAIL TEMPLATE -->
<div id="modalDetailTemplate" class="detail-modal-overlay" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="detailModalHeaderTitle">
    <div class="detail-modal-card">
        <header class="detail-modal-header">
            <div class="detail-modal-heading">
                <span class="detail-modal-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="8" y1="13" x2="14" y2="13"/>
                        <line x1="8" y1="17" x2="12" y2="17"/>
                    </svg>
                </span>
                <h2 id="detailModalHeaderTitle">Detail Template</h2>
            </div>
            <button type="button" class="detail-modal-close" onclick="closeDetailTemplateModal()" aria-label="Tutup Detail Template">✕</button>
        </header>

        <div class="detail-modal-body">
            <div class="detail-hero-grid">
                <div class="detail-hero-media">
                    <img id="detailModalImg" src="" alt="Preview template">
                    <div id="detailModalPlaceholder" class="detail-hero-placeholder">Gambar belum tersedia.</div>
                    <span id="detailModalCategory" class="detail-hero-cat">Pernikahan</span>
                </div>

                <div class="detail-hero-info">
                    <h3 id="detailModalTitle">Nama Template</h3>
                    <p id="detailModalDesc" class="detail-hero-desc"></p>

                    <div class="detail-hero-price">
                        <span id="detailModalPrice" class="detail-price-current">Rp 0</span>
                        <span id="detailModalOrigPrice" class="detail-price-original" style="display:none;">Rp 0</span>
                    </div>

                    <div class="detail-hero-actions">
                        <button type="button" id="detailModalDemoBtn" class="detail-btn-demo">
                            <span>▶</span>
                            <span>Live Demo</span>
                        </button>
                        <button type="button" id="detailModalOrderBtn" class="detail-btn-order">
                            <span>📝</span>
                            <span>Pesan Desain</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="detail-spec-panel">
                <div class="detail-spec-col">
                    <h4 class="detail-spec-title">
                        <span class="accent-gold" aria-hidden="true">✦</span>
                        <span>Fitur yang Tersedia</span>
                    </h4>
                    <ul id="detailModalFeaturesList" class="detail-feature-list"></ul>
                    <p id="detailModalFeaturesEmpty" class="detail-feature-empty" style="display:none;">
                        Belum ada fitur aktif yang ditetapkan untuk template ini.
                    </p>
                </div>

                <div class="detail-spec-col">
                    <h4 class="detail-spec-title">
                        <span class="accent-maroon" aria-hidden="true">ⓘ</span>
                        <span>Informasi Tambahan</span>
                    </h4>
                    <div class="detail-info-grid">
                        <span class="detail-info-key">Jenis</span>
                        <span class="detail-info-val" id="detailModalJenis">: -</span>

                        <span class="detail-info-key">Tampilan</span>
                        <span class="detail-info-val" id="detailModalTampilan">: -</span>

                        <span class="detail-info-key">Desain</span>
                        <span class="detail-info-val" id="detailModalDesain">: -</span>

                        <span class="detail-info-key">Harga</span>
                        <span class="detail-info-val" id="detailModalHargaInfo">: Rp 0</span>
                    </div>
                </div>
            </div>

            <div class="detail-modal-divider" aria-hidden="true">
                <span>❖</span>
            </div>

            <div class="detail-modal-footer">
                <button type="button" class="detail-btn-close-footer" onclick="closeDetailTemplateModal()">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL LIVE DEMO -->
<div id="liveDemoModal" class="live-demo-overlay" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="liveDemoTitle">
    <section class="live-demo-dialog">
        <header class="live-demo-header">
            <div class="live-demo-heading">
                <h2 id="liveDemoTitle">Live Demo Template</h2>
                <p id="liveDemoSubtitle">Pratinjau website undangan</p>
            </div>
            <div class="live-demo-header-actions">
                <a id="liveDemoExternalLink" class="live-demo-external" href="#" target="_blank" rel="noopener noreferrer" hidden>Buka tab baru ↗</a>
                <button type="button" class="live-demo-close" onclick="closeLiveDemo()" aria-label="Tutup Live Demo">✕</button>
            </div>
        </header>

        <div class="live-demo-status" id="liveDemoStatus" role="status" aria-live="polite">Memuat pratinjau...</div>

        <div class="live-demo-frame-wrap">
            <iframe id="liveDemoFrame" title="Pratinjau website undangan" src="about:blank" loading="eager" referrerpolicy="strict-origin-when-cross-origin" allow="fullscreen; autoplay; clipboard-read; clipboard-write"></iframe>
        </div>

        <footer class="live-demo-footer">
            <span>Jika pratinjau tidak muncul, situs tujuan mungkin membatasi tampilan di iframe.</span>
            <a id="liveDemoFallbackLink" class="live-demo-fallback" href="#" target="_blank" rel="noopener noreferrer" hidden>Buka website di tab baru</a>
        </footer>
    </section>
</div>

<!-- MODAL DATA AWAL ACARA -->
<div id="modalDataAwalAcara" class="modal-data-awal-overlay">
    <div class="modal-data-awal-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;border-bottom:1.5px solid #FAF3DE;padding-bottom:12px;">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:36px;height:36px;border-radius:10px;background:#FAF3DE;color:#701C2F;display:flex;align-items:center;justify-content:center;font-size:18px;">📝</div>
                <div>
                    <h3 style="font-family:'Playfair Display',serif;font-size:17px;color:#701C2F;margin:0;">Formulir Data Awal Pemesanan</h3>
                    <p style="font-size:11px;color:#6B7280;margin:2px 0 0;">Lengkapi data dasar acara Anda untuk langsung diarahkan ke menu Tracking Order.</p>
                </div>
            </div>
            <button type="button" onclick="closeModalDataAwal()" style="background:#F3F4F6;border:none;width:30px;height:30px;border-radius:50%;font-size:14px;font-weight:bold;color:#4B5563;cursor:pointer;">✕</button>
        </div>

        <div style="display:flex;align-items:center;gap:14px;background:#FAF3DE;border:1px solid #E5D7B7;border-radius:14px;padding:12px;margin-bottom:18px;">
            <img id="modalTplThumb" src="" alt="Thumbnail" style="width:60px;height:60px;border-radius:10px;object-fit:cover;border:1px solid #E5D7B7;">
            <div style="flex:1;">
                <span id="modalTplCategory" style="font-size:10px;font-weight:bold;background:#701C2F;color:#FFF;padding:2px 6px;border-radius:4px;">Kategori</span>
                <h4 id="modalTplTitle" style="font-size:14px;color:#1F2937;margin:4px 0 2px;">Judul Template</h4>
                <div id="modalTplPrice" style="font-size:13px;font-weight:800;color:#701C2F;">Rp 0</div>
            </div>
        </div>

        <form method="POST" action="Katalog%20Template.php">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="pilih_template_data_awal">
            <input type="hidden" name="template_id" id="modalInputTplId">
            <input type="hidden" name="template_name" id="modalInputTplName">
            <input type="hidden" name="price" id="modalInputTplPrice">

            <div style="margin-bottom:12px;">
                <label style="font-size:11px;font-weight:bold;color:#374151;display:block;margin-bottom:4px;">Nama Acara / Pasangan Mempelai *</label>
                <input type="text" name="nama_acara" required placeholder="Contoh: Dimas Aditya & Adinda Putri (Wedding)" style="width:100%;padding:9px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:12px;box-sizing:border-box;">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label style="font-size:11px;font-weight:bold;color:#374151;display:block;margin-bottom:4px;">Tanggal Acara</label>
                    <input type="date" name="tanggal_acara" style="width:100%;padding:9px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:12px;box-sizing:border-box;">
                </div>
                <div>
                    <label style="font-size:11px;font-weight:bold;color:#374151;display:block;margin-bottom:4px;">Nomor WhatsApp Klien *</label>
                    <input type="text" name="customer_phone" value="<?= e($user_phone) ?>" required style="width:100%;padding:9px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:12px;box-sizing:border-box;">
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label style="font-size:11px;font-weight:bold;color:#374151;display:block;margin-bottom:4px;">Kota / Lokasi Acara</label>
                <input type="text" name="lokasi_acara" placeholder="Contoh: Grand Ballroom Hotel Hilton, Bandung" style="width:100%;padding:9px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:12px;box-sizing:border-box;">
            </div>

            <div style="margin-bottom:18px;">
                <label style="font-size:11px;font-weight:bold;color:#374151;display:block;margin-bottom:4px;">Catatan Tambahan untuk Desainer (Opsional)</label>
                <textarea name="catatan_khusus" rows="2" placeholder="Tuliskan jika ada request khusus warna, musik, atau penulisan..." style="width:100%;padding:9px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:12px;box-sizing:border-box;"></textarea>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;border-top:1.5px solid #FAF3DE;padding-top:14px;">
                <button type="button" onclick="closeModalDataAwal()" style="padding:9px 16px;border:1px solid #D1D5DB;background:#FFF;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;">Batal</button>
                <button type="submit" style="padding:9px 20px;background:#701C2F;color:#FFF;border:none;border-radius:8px;font-size:12px;font-weight:bold;cursor:pointer;box-shadow:0 4px 12px rgba(112,28,47,0.2);">Lanjut &amp; Masuk ke Tracking Order →</button>
            </div>
        </form>
    </div>
</div>

<script>
(function setupLiveDemo() {
    var modal = document.getElementById('liveDemoModal');
    var frame = document.getElementById('liveDemoFrame');
    var status = document.getElementById('liveDemoStatus');
    var title = document.getElementById('liveDemoTitle');
    var subtitle = document.getElementById('liveDemoSubtitle');
    var externalLink = document.getElementById('liveDemoExternalLink');
    var fallbackLink = document.getElementById('liveDemoFallbackLink');
    var loadingTimer = null;
    var currentDemoUrl = '';

    function validHttpUrl(value) {
        try {
            var parsed = new URL(value);
            return (parsed.protocol === 'http:' || parsed.protocol === 'https:') && !!parsed.hostname;
        } catch (error) {
            return false;
        }
    }

    window.openLiveDemo = function(button) {
        var rawUrl = (button && button.getAttribute('data-preview-url') || '').trim();
        var templateTitle = (button && button.getAttribute('data-preview-title') || 'Template').trim();

        modal.style.display = 'flex';
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('live-demo-open');

        title.textContent = 'Live Demo — ' + templateTitle;
        subtitle.textContent = 'Pratinjau website undangan';

        currentDemoUrl = '';
        externalLink.hidden = true;
        fallbackLink.hidden = true;

        status.className = 'live-demo-status is-error';
        status.textContent = 'URL demo belum tersedia atau tidak valid. Admin perlu mengisi URL website undangan pada kolom URL Live Demo.';

        frame.src = 'about:blank';
        if (loadingTimer) window.clearTimeout(loadingTimer);
        if (!validHttpUrl(rawUrl)) return;

        currentDemoUrl = rawUrl;
        externalLink.href = rawUrl;
        externalLink.hidden = false;
        fallbackLink.href = rawUrl;
        fallbackLink.hidden = false;

        status.className = 'live-demo-status is-loading';
        status.textContent = 'Memuat website undangan…';

        frame.onload = function() {
            if (!currentDemoUrl) return;
            if (loadingTimer) window.clearTimeout(loadingTimer);
            status.className = 'live-demo-status';
            status.textContent = 'Jika isi website tidak terlihat, situs tujuan mungkin memblokir iframe. Gunakan tombol buka tab baru.';
        };

        frame.src = rawUrl;

        loadingTimer = window.setTimeout(function() {
            status.className = 'live-demo-status is-error';
            status.textContent = 'Pratinjau belum dapat dipastikan tampil. Situs mungkin lambat atau melarang iframe; coba buka website di tab baru.';
        }, 10000);
    };

    window.closeLiveDemo = function() {
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('live-demo-open');
        currentDemoUrl = '';
        frame.onload = null;
        frame.src = 'about:blank';
        if (loadingTimer) window.clearTimeout(loadingTimer);
    };

    modal.addEventListener('click', function(event) {
        if (event.target === modal) window.closeLiveDemo();
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && modal.style.display === 'flex') window.closeLiveDemo();
    });

    document.querySelectorAll('.js-live-demo').forEach(function(button) {
        button.addEventListener('click', function() {
            window.openLiveDemo(button);
        });
    });

    document.querySelectorAll('.js-order-tpl').forEach(function(button) {
        button.addEventListener('click', function() {
            try {
                var tpl = JSON.parse(button.getAttribute('data-template') || '{}');
                openModalDataAwal(tpl);
            } catch (e) {}
        });
    });
})();

function openModalDataAwal(tpl) {
    var thumb = document.getElementById('modalTplThumb');
    var imagePath = tpl.image_url_resolved || '';
    if (!imagePath && tpl.image_url) imagePath = resolveTemplateImage(tpl.image_url);

    thumb.onerror = function() {
        this.onerror = null;
        this.style.visibility = 'hidden';
    };
    thumb.style.visibility = 'visible';
    thumb.src = imagePath;

    document.getElementById('modalTplTitle').textContent = tpl.title || 'Template';
    document.getElementById('modalTplCategory').textContent = tpl.category || 'Undangan';

    var basePrice = Number(tpl.price) || 0;
    var discountPrice = Number(tpl.discount_price) || 0;
    var effectivePrice = (discountPrice > 0 && discountPrice < basePrice) ? discountPrice : basePrice;

    document.getElementById('modalTplPrice').textContent = 'Rp ' + effectivePrice.toLocaleString('id-ID');
    document.getElementById('modalInputTplId').value = tpl.id || '';
    document.getElementById('modalInputTplName').value = tpl.title || '';
    document.getElementById('modalInputTplPrice').value = effectivePrice;

    var modal = document.getElementById('modalDataAwalAcara');
    if (modal) modal.style.display = 'flex';
}

function resolveTemplateImage(path) {
    path = String(path || '').trim();
    if (!path) return '';
    if (/^https?:\/\//i.test(path)) return path;
    path = path.replace(/\\/g, '/');
    if (path.charAt(0) === '/' || path.indexOf('../') === 0) return path;
    return '../../' + path.replace(/^\/+/, '');
}

function closeModalDataAwal() {
    var modal = document.getElementById('modalDataAwalAcara');
    if (modal) modal.style.display = 'none';
}

window.addEventListener('click', function(event) {
    var modal = document.getElementById('modalDataAwalAcara');
    if (event.target === modal) modal.style.display = 'none';
});

var currentDetailTemplate = null;

function openDetailTemplateModal(tpl) {
    if (!tpl) return;
    currentDetailTemplate = tpl;

    var modal = document.getElementById('modalDetailTemplate');
    var img = document.getElementById('detailModalImg');
    var placeholder = document.getElementById('detailModalPlaceholder');
    var catEl = document.getElementById('detailModalCategory');
    var titleEl = document.getElementById('detailModalTitle');
    var descEl = document.getElementById('detailModalDesc');
    var priceEl = document.getElementById('detailModalPrice');
    var origPriceEl = document.getElementById('detailModalOrigPrice');
    var featuresList = document.getElementById('detailModalFeaturesList');
    var featuresEmpty = document.getElementById('detailModalFeaturesEmpty');
    var demoBtn = document.getElementById('detailModalDemoBtn');

    var imagePath = tpl.image_url_resolved || '';
    if (!imagePath && tpl.image_url) imagePath = resolveTemplateImage(tpl.image_url);

    if (imagePath) {
        img.onerror = function() {
            this.onerror = null;
            this.style.display = 'none';
            if (placeholder) placeholder.style.display = 'flex';
        };
        img.style.display = 'block';
        if (placeholder) placeholder.style.display = 'none';
        img.src = imagePath;
        img.alt = tpl.title || 'Preview template';
    } else {
        img.style.display = 'none';
        if (placeholder) placeholder.style.display = 'flex';
    }

    if (catEl) catEl.textContent = tpl.category || 'Undangan';
    if (titleEl) titleEl.textContent = tpl.title || 'Template Undangan';
    if (descEl) descEl.textContent = tpl.description || 'Desain undangan digital elegan dan responsif dari LilinNawa.';

    var basePrice = Number(tpl.price) || 0;
    var discountPrice = Number(tpl.discount_price) || 0;
    var hasDiscount = discountPrice > 0 && discountPrice < basePrice;
    var effectivePrice = hasDiscount ? discountPrice : basePrice;
    var formattedEffective = 'Rp ' + effectivePrice.toLocaleString('id-ID');

    if (priceEl) priceEl.textContent = formattedEffective;
    if (origPriceEl) {
        if (hasDiscount) {
            origPriceEl.textContent = 'Rp ' + basePrice.toLocaleString('id-ID');
            origPriceEl.style.display = 'inline';
        } else {
            origPriceEl.style.display = 'none';
        }
    }

    if (demoBtn) {
        demoBtn.setAttribute('data-preview-url', String(tpl.preview_url || '').trim());
        demoBtn.setAttribute('data-preview-title', tpl.title || 'Template');
    }

    if (featuresList) {
        featuresList.textContent = '';
        var feats = Array.isArray(tpl.feature_list) ? tpl.feature_list : [];
        if (feats.length > 0) {
            featuresList.style.display = 'grid';
            if (featuresEmpty) featuresEmpty.style.display = 'none';
            feats.forEach(function(feat) {
                var li = document.createElement('li');
                li.className = 'detail-feature-item';

                var badge = document.createElement('span');
                badge.className = 'detail-feature-check';
                badge.setAttribute('aria-hidden', 'true');
                badge.textContent = '✓';

                var label = document.createElement('span');
                label.textContent = feat && feat.name ? feat.name : String(feat || '');

                li.appendChild(badge);
                li.appendChild(label);
                featuresList.appendChild(li);
            });
        } else {
            featuresList.style.display = 'none';
            if (featuresEmpty) featuresEmpty.style.display = 'block';
        }
    }

    document.getElementById('detailModalJenis').textContent = ': ' + (tpl.invitation_type || ('Undangan ' + (tpl.category || 'Digital')));
    document.getElementById('detailModalTampilan').textContent = ': ' + (tpl.display_type || 'Digital Responsif');
    document.getElementById('detailModalDesain').textContent = ': ' + (tpl.design_style || 'Floral Elegan');
    document.getElementById('detailModalHargaInfo').textContent = ': ' + formattedEffective;

    if (modal) {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('detail-modal-open');
    }
}

function closeDetailTemplateModal() {
    var modal = document.getElementById('modalDetailTemplate');
    if (modal) {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
    }
    document.body.classList.remove('detail-modal-open');
}

document.querySelectorAll('.js-open-detail').forEach(function(button) {
    button.addEventListener('click', function() {
        try {
            var tpl = JSON.parse(button.getAttribute('data-template') || '{}');
            openDetailTemplateModal(tpl);
        } catch (e) {}
    });
});

(function bindDetailModalControls() {
    var detailModal = document.getElementById('modalDetailTemplate');
    var detailDemoBtn = document.getElementById('detailModalDemoBtn');
    var detailOrderBtn = document.getElementById('detailModalOrderBtn');

    if (detailDemoBtn) {
        detailDemoBtn.addEventListener('click', function() {
            window.openLiveDemo(detailDemoBtn);
        });
    }

    if (detailOrderBtn) {
        detailOrderBtn.addEventListener('click', function() {
            if (!currentDetailTemplate) return;
            var selectedTpl = currentDetailTemplate;
            closeDetailTemplateModal();
            openModalDataAwal(selectedTpl);
        });
    }

    if (detailModal) {
        detailModal.addEventListener('click', function(event) {
            if (event.target === detailModal) closeDetailTemplateModal();
        });
    }

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && detailModal && detailModal.classList.contains('is-open')) {
            var liveDemo = document.getElementById('liveDemoModal');
            if (liveDemo && liveDemo.style.display === 'flex') return;
            closeDetailTemplateModal();
        }
    });
})();

function filterUserTemplatesLive() {
    var input = document.getElementById('userTplLiveSearch');
    var query = (input.value || '').toLowerCase().trim();
    document.querySelectorAll('.template-card').forEach(function(card) {
        var searchData = (card.getAttribute('data-search-text') || card.textContent || '').toLowerCase();
        card.style.display = (!query || searchData.indexOf(query) > -1) ? 'flex' : 'none';
    });
}
</script>

</body>
</html>
