<?php
/**
 * Katalog & Desain Template — Admin LilinNawa (PHP Native + MySQL)
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

$current_admin = require_admin();
$current_page = 'Template.php';
$alert = '';
$alertType = 'success';
$featurePanelOpen = false;

$allowedImageMimes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_die();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add_feature') {
        $featurePanelOpen = true;
        $fname = trim((string)($_POST['feature_name'] ?? ''));
        if ($fname === '' || mb_strlen($fname) > 80) {
            $alert = 'Nama fitur wajib diisi (maks 80 karakter).';
            $alertType = 'error';
        } else {
            $chk = $pdo->prepare('SELECT id FROM features WHERE LOWER(name) = LOWER(?) LIMIT 1');
            $chk->execute([$fname]);
            if ($chk->fetch()) {
                $alert = 'Fitur "' . $fname . '" sudah ada di daftar.';
                $alertType = 'error';
            } else {
                $pdo->prepare('INSERT INTO features (name, is_active, created_at) VALUES (?, 1, NOW())')->execute([$fname]);
                $alert = 'Fitur "' . $fname . '" berhasil ditambahkan ke daftar master.';
            }
        }
    } elseif ($action === 'edit_feature') {
        $featurePanelOpen = true;
        $fid = (int)($_POST['feature_id'] ?? 0);
        $fname = trim((string)($_POST['feature_name'] ?? ''));
        if ($fid > 0 && $fname !== '') {
            $pdo->prepare('UPDATE features SET name = ? WHERE id = ?')->execute([$fname, $fid]);
            $tids = $pdo->prepare('SELECT template_id FROM template_features WHERE feature_id = ?');
            $tids->execute([$fid]);
            foreach ($tids->fetchAll(PDO::FETCH_COLUMN) as $tid) {
                sync_template_feature_summary((int)$tid);
            }
            $alert = 'Nama fitur berhasil diperbarui dan disinkronkan ke semua template terkait.';
        }
    } elseif ($action === 'toggle_feature') {
        $featurePanelOpen = true;
        $fid = (int)($_POST['feature_id'] ?? 0);
        if ($fid > 0) {
            $pdo->prepare('UPDATE features SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$fid]);
            $tids = $pdo->prepare('SELECT template_id FROM template_features WHERE feature_id = ?');
            $tids->execute([$fid]);
            foreach ($tids->fetchAll(PDO::FETCH_COLUMN) as $tid) {
                sync_template_feature_summary((int)$tid);
            }
            $alert = 'Status fitur berhasil diubah.';
        }
    } elseif ($action === 'delete_feature') {
        $featurePanelOpen = true;
        $fid = (int)($_POST['feature_id'] ?? 0);
        if ($fid > 0) {
            $tids = $pdo->prepare('SELECT template_id FROM template_features WHERE feature_id = ?');
            $tids->execute([$fid]);
            $affected = $tids->fetchAll(PDO::FETCH_COLUMN);
            $pdo->prepare('DELETE FROM template_features WHERE feature_id = ?')->execute([$fid]);
            $pdo->prepare('DELETE FROM features WHERE id = ?')->execute([$fid]);
            foreach ($affected as $tid) {
                sync_template_feature_summary((int)$tid);
            }
            $alert = 'Fitur berhasil dihapus dari daftar master.';
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $curr = (int)($_POST['curr'] ?? 1);
        $next = $curr === 1 ? 0 : 1;
        if ($id > 0) {
            $pdo->prepare('UPDATE templates SET is_active = ? WHERE id = ?')->execute([$next, $id]);
            $alert = 'Status template berhasil diubah menjadi ' . ($next ? 'Aktif' : 'Nonaktif') . '.';
        }
    } elseif ($action === 'delete_template') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM template_features WHERE template_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM templates WHERE id = ?')->execute([$id]);
            $alert = 'Template berhasil dihapus dari katalog.';
        }
    } elseif ($action === 'save_template') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $category = trim((string)($_POST['category'] ?? 'Pernikahan'));
        $description = trim((string)($_POST['description'] ?? ''));
        $invitationType = trim((string)($_POST['invitation_type'] ?? default_invitation_type_for_category($category)));
        $displayType = trim((string)($_POST['display_type'] ?? 'Digital Responsif'));
        $designStyle = trim((string)($_POST['design_style'] ?? 'Floral Elegan'));
        $price = max(1, (int)($_POST['price'] ?? 149000));
        $discountPrice = max(0, (int)($_POST['discount_price'] ?? 0));
        $previewUrl = trim((string)($_POST['preview_url'] ?? ''));
        if ($previewUrl !== '' && !is_valid_http_url($previewUrl)) {
            $previewUrl = '';
        }
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $rawFeatureIds = $_POST['feature_ids'] ?? [];
        if (!is_array($rawFeatureIds)) {
            $rawFeatureIds = [$rawFeatureIds];
        }
        $featureIds = array_values(array_unique(array_filter(array_map('intval', $rawFeatureIds), static function ($v) { return $v > 0; })));

        $imageUrl = '';
        if ($id > 0) {
            $curSt = $pdo->prepare('SELECT image_url FROM templates WHERE id = ? LIMIT 1');
            $curSt->execute([$id]);
            $imageUrl = (string)($curSt->fetchColumn() ?: '');
        }

        $uploadErr = '';
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = handle_secure_upload($_FILES['thumbnail'], 'templates', 'tpl', $allowedImageMimes, 5242880);
            if ($up['ok']) {
                $imageUrl = $up['rel_url'];
            } else {
                $uploadErr = $up['error'];
            }
        }

        if ($title === '') {
            $alert = 'Judul template wajib diisi.';
            $alertType = 'error';
        } elseif ($uploadErr !== '') {
            $alert = $uploadErr;
            $alertType = 'error';
        } elseif ($id === 0 && $imageUrl === '') {
            $alert = 'Gambar thumbnail wajib diunggah untuk template baru.';
            $alertType = 'error';
        } else {
            $pdo->beginTransaction();
            try {
                if ($id > 0) {
                    $upd = $pdo->prepare(
                        'UPDATE templates
                         SET title = ?, category = ?, invitation_type = ?, display_type = ?, design_style = ?,
                             price = ?, discount_price = ?, description = ?, image_url = ?, preview_url = ?, is_active = ?
                         WHERE id = ?'
                    );
                    $upd->execute([
                        $title, $category, $invitationType, $displayType, $designStyle,
                        $price, $discountPrice, $description, $imageUrl, $previewUrl, $isActive, $id
                    ]);
                    $templateId = $id;
                } else {
                    $ins = $pdo->prepare(
                        'INSERT INTO templates
                         (title, category, invitation_type, display_type, design_style, price, discount_price, description, features, image_url, preview_url, rating, is_active, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, "", ?, ?, 4.90, ?, NOW())'
                    );
                    $ins->execute([
                        $title, $category, $invitationType, $displayType, $designStyle,
                        $price, $discountPrice, $description, $imageUrl, $previewUrl, $isActive
                    ]);
                    $templateId = (int)$pdo->lastInsertId();
                }

                $pdo->prepare('DELETE FROM template_features WHERE template_id = ?')->execute([$templateId]);
                if (!empty($featureIds)) {
                    $insTf = $pdo->prepare('INSERT IGNORE INTO template_features (template_id, feature_id) VALUES (?, ?)');
                    foreach ($featureIds as $fid) {
                        $insTf->execute([$templateId, $fid]);
                    }
                }
                sync_template_feature_summary($templateId);

                $pdo->commit();
                $alert = ($id > 0) ? ('Template "' . $title . '" berhasil diperbarui.') : ('Template baru "' . $title . '" berhasil ditambahkan ke katalog.');
            } catch (Throwable $ex) {
                $pdo->rollBack();
                $alert = 'Gagal menyimpan template: ' . $ex->getMessage();
                $alertType = 'error';
            }
        }
    }
}

$features = $pdo->query('SELECT * FROM features ORDER BY id ASC')->fetchAll();
$activeFeatureCount = 0;
foreach ($features as $f) {
    if ((int)$f['is_active'] === 1) $activeFeatureCount++;
}

$templates = $pdo->query('SELECT * FROM templates ORDER BY id DESC')->fetchAll();
$tfRows = $pdo->query(
    'SELECT tf.template_id, f.id, f.name, f.is_active
     FROM template_features tf
     JOIN features f ON f.id = tf.feature_id
     WHERE f.is_active = 1
     ORDER BY f.id ASC'
)->fetchAll();
$tfByTpl = [];
foreach ($tfRows as $r) {
    $tfByTpl[(int)$r['template_id']][] = ['id' => (int)$r['id'], 'name' => $r['name']];
}
foreach ($templates as &$tpl) {
    $tid = (int)$tpl['id'];
    $tpl['image_url_resolved'] = resolve_template_image_url($tpl['image_url'] ?? '');
    $tpl['feature_list'] = $tfByTpl[$tid] ?? [];
    $tpl['feature_ids'] = array_map(static function ($x) { return (int)$x['id']; }, $tpl['feature_list']);
}
unset($tpl);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Template - Admin LilinNawa</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .tpl-filter-pills { display:flex; flex-wrap:wrap; gap:8px; }
        .tpl-filter-pill { padding:7px 14px; border-radius:999px; border:1px solid #E5D7B7; background:#FFFFFF; color:#4B5563; font-size:12px; font-weight:700; cursor:pointer; transition:all 0.15s ease; }
        .tpl-filter-pill:hover { border-color:#701C2F; color:#701C2F; background:#FAF3DE; }
        .tpl-filter-pill.active { background:#701C2F; color:#FFFFFF; border-color:#701C2F; }
        .tpl-feature-tags { display:flex; flex-wrap:wrap; gap:5px; margin:8px 0 12px; }
        .tpl-feature-tag { display:inline-flex; align-items:center; gap:4px; font-size:10.5px; font-weight:600; color:#701C2F; background:#FAF3DE; border:1px solid #E5D7B7; padding:3px 8px; border-radius:6px; }
        .tpl-meta-line { font-size:11px; color:#6B7280; margin:4px 0 6px; line-height:1.4; }
        .feature-dropdown-card { background:#FFFFFF; border:1px solid #E5D7B7; border-radius:16px; overflow:hidden; box-shadow:0 4px 16px rgba(112,28,47,0.06); margin-bottom:20px; }
        .feature-dropdown-trigger { width:100%; background:linear-gradient(135deg,#701C2F 0%,#501320 100%); color:#FFFFFF; border:none; padding:14px 20px; display:flex; align-items:center; justify-content:space-between; gap:14px; cursor:pointer; text-align:left; }
        .feature-trigger-left { display:flex; align-items:center; gap:12px; flex-wrap:wrap; min-width:0; }
        .feature-trigger-title { font-family:'Playfair Display',Georgia,serif; font-size:17px; font-weight:700; color:#FAF3DE; display:inline-flex; align-items:center; gap:8px; }
        .feature-trigger-count { font-size:11px; font-weight:700; background:rgba(250,243,222,0.18); color:#FAF3DE; padding:3px 10px; border-radius:999px; border:1px solid rgba(250,243,222,0.25); }
        .feature-trigger-sub { font-size:12px; color:rgba(250,243,222,0.85); }
        .feature-trigger-right { display:inline-flex; align-items:center; gap:8px; font-size:12px; font-weight:700; color:#FDE68A; white-space:nowrap; flex-shrink:0; }
        .feature-trigger-chevron { display:inline-flex; align-items:center; justify-content:center; width:26px; height:26px; border-radius:50%; background:rgba(255,255,255,0.14); color:#FAF3DE; font-size:13px; transition:transform 0.2s ease; }
        .feature-dropdown-card.is-open .feature-trigger-chevron { transform:rotate(180deg); }
        .feature-dropdown-body { display:none; padding:18px 20px 20px; border-top:1px solid #E5D7B7; }
        .feature-dropdown-card.is-open .feature-dropdown-body { display:block; }
        .feature-toolbar { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
        .feature-panel-desc { font-size:12.5px; color:#6B7280; margin:0; line-height:1.45; }
        .feature-add-toggle { display:inline-flex; align-items:center; gap:6px; padding:9px 16px; border-radius:10px; background:#701C2F; color:#FFFFFF; border:none; font-size:12.5px; font-weight:700; cursor:pointer; }
        .feature-inline-add { display:none; background:#FBF8F1; border:1px solid #E5D7B7; border-radius:12px; padding:14px; margin-bottom:14px; }
        .feature-inline-add.open { display:block; }
        .feature-table-wrap { overflow-x:auto; border:1px solid #F3E8D2; border-radius:12px; }
        .feature-table { width:100%; border-collapse:collapse; font-size:12.5px; }
        .feature-table th { text-align:left; font-size:11px; font-weight:700; color:#701C2F; background:#FAF3DE; padding:10px 14px; border-bottom:1.5px solid #E5D7B7; }
        .feature-table td { padding:10px 14px; border-bottom:1px solid #F3F4F6; vertical-align:middle; }
        .feature-status-btn { border:none; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:700; cursor:pointer; }
        .feature-status-btn.is-active { background:#D1FAE5; color:#065F46; }
        .feature-status-btn.is-inactive { background:#F3F4F6; color:#6B7280; }
        .feature-icon-btn { border:1px solid #E5E7EB; background:#FFFFFF; color:#4B5563; width:28px; height:28px; border-radius:7px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; font-size:12px; }
        .feature-icon-btn.is-delete:hover { border-color:#DC2626; color:#DC2626; background:#FEE2E2; }
        .feature-panel-note { margin-top:14px; padding:10px 12px; border-radius:10px; background:#FAF3DE; border:1px solid #E5D7B7; font-size:11.5px; color:#701C2F; }
        .modal-content.tpl-modal-wide { max-width:760px; }
        .tpl-modal-header { background:linear-gradient(135deg,#701C2F 0%,#501320 100%); border-bottom:1px solid #501320; color:#FFFFFF; }
        .tpl-modal-header h3 { color:#FFFFFF; margin:0; }
        .tpl-modal-header p { margin:3px 0 0; font-size:12px; color:#FAF3DE; opacity:0.9; }
        .tpl-modal-header .btn-close-modal { background:#FFFFFF; color:#701C2F; width:32px; height:32px; border-radius:50%; font-weight:800; cursor:pointer; border:none; }
        .tpl-section-title { display:flex; align-items:center; gap:6px; font-size:13px; font-weight:800; color:#701C2F; padding-top:10px; margin-top:4px; border-top:1px solid #F3E8D2; }
        .tpl-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
        .tpl-grid-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; }
        .tpl-features-picker-layout { display:grid; grid-template-columns:minmax(0,1.35fr) minmax(0,1fr); gap:14px; align-items:start; }
        .tpl-checkbox-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px 12px; background:#FBF8F1; border:1px solid #E5D7B7; border-radius:12px; padding:12px; max-height:190px; overflow-y:auto; }
        .tpl-checkbox-item { display:flex; align-items:center; gap:8px; font-size:12.5px; font-weight:600; color:#1F2937; cursor:pointer; }
        .tpl-checkbox-item input[type="checkbox"] { accent-color:#701C2F; width:16px; height:16px; cursor:pointer; flex-shrink:0; }
        .tpl-quick-add-box { background:#FAF3DE; border:1px solid #E5D7B7; border-radius:12px; padding:12px; }
        .tpl-quick-add-box h4 { margin:0 0 8px; font-size:12px; font-weight:800; color:#701C2F; }
        .tpl-quick-add-row { display:flex; gap:6px; }
        .tpl-quick-add-row input { flex:1; min-width:0; padding:8px 10px; border:1px solid #D6C49E; border-radius:8px; font-size:12px; background:#FFFFFF; box-sizing:border-box; }
        .tpl-quick-add-btn { width:36px; height:36px; border-radius:8px; border:none; background:#701C2F; color:#FFFFFF; font-size:18px; font-weight:800; cursor:pointer; flex-shrink:0; }
        .tpl-quick-add-status { margin-top:6px; font-size:11px; color:#6B7280; line-height:1.4; }
        .tpl-switch-wrap { display:inline-flex; align-items:center; gap:10px; margin-top:6px; cursor:pointer; font-size:13px; font-weight:600; color:#374151; }
        .tpl-switch { position:relative; width:44px; height:24px; display:inline-block; flex-shrink:0; }
        .tpl-switch input { opacity:0; width:0; height:0; }
        .tpl-switch-slider { position:absolute; inset:0; background:#D1D5DB; border-radius:999px; transition:background 0.2s ease; }
        .tpl-switch-slider::before { content:''; position:absolute; width:18px; height:18px; left:3px; top:3px; background:#FFFFFF; border-radius:50%; transition:transform 0.2s ease; }
        .tpl-switch input:checked + .tpl-switch-slider { background:#701C2F; }
        .tpl-switch input:checked + .tpl-switch-slider::before { transform:translateX(20px); }
        @media (max-width: 680px) { .tpl-grid-2, .tpl-grid-3, .tpl-features-picker-layout { grid-template-columns:1fr !important; } }
    </style>
</head>
<body class="admin-wrapper">
<?php include dirname(__DIR__, 2) . '/includes/admin-sidebar.php'; ?>

<main class="admin-main">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:20px;flex-wrap:wrap;">
        <div>
            <h2 style="font-size:24px;font-weight:800;color:#701C2F;margin:0 0 6px;">Katalog &amp; Desain Template</h2>
            <p style="color:#6B7280;font-size:13px;margin:0;">Atur daftar tema undangan digital, detail desain, serta daftar fitur yang tampil pada katalog pengguna.</p>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-left:auto;">
            <a href="Layanan%20Custom.php" class="btn-admin btn-secondary" style="padding:11px 16px;font-weight:700;border-radius:12px;border:1.5px solid #E5D7B7;background:#FAF3DE;color:#701C2F;text-decoration:none;display:flex;align-items:center;gap:8px;">
                ✨ Layanan Custom
            </a>
            <button type="button" class="btn-admin btn-primary" onclick="openAddTemplateModal()" style="padding:11px 20px;font-weight:700;border-radius:12px;background:#701C2F;color:#FFF;border:none;cursor:pointer;">
                ➕ Tambah Template Baru
            </button>
        </div>
    </div>

    <?php if ($alert !== ''): ?>
        <div class="alert-box" role="status" style="background:<?= $alertType === 'success' ? '#D1FAE5' : '#FEE2E2' ?>; color:<?= $alertType === 'success' ? '#065F46' : '#991B1B' ?>; padding:12px 16px; border-radius:12px; margin-bottom:20px; font-weight:600; border:1px solid <?= $alertType === 'success' ? '#A7F3D0' : '#FECACA' ?>;">
            <?= e($alert) ?>
        </div>
    <?php endif; ?>

    <!-- DROPDOWN KELOLA DAFTAR FITUR -->
    <section class="feature-dropdown-card <?= $featurePanelOpen ? 'is-open' : '' ?>" id="featureDropdownCard" aria-label="Kelola Daftar Fitur">
        <button type="button" class="feature-dropdown-trigger" id="featureDropdownTrigger" aria-expanded="<?= $featurePanelOpen ? 'true' : 'false' ?>" aria-controls="featureDropdownBody" onclick="toggleFeatureDropdown()">
            <div class="feature-trigger-left">
                <span class="feature-trigger-title">⚙️ Kelola Daftar Fitur</span>
                <span class="feature-trigger-count" id="featureCountBadge"><?= (int)$activeFeatureCount ?> Aktif / <?= count($features) ?> Total</span>
                <span class="feature-trigger-sub">Tambah, ubah nama, atau aktifkan/nonaktifkan fitur yang tersedia untuk template</span>
            </div>
            <div class="feature-trigger-right">
                <span id="featureTriggerLabel"><?= $featurePanelOpen ? 'Tutup' : 'Kelola Fitur' ?></span>
                <span class="feature-trigger-chevron" aria-hidden="true">▾</span>
            </div>
        </button>

        <div class="feature-dropdown-body" id="featureDropdownBody">
            <div class="feature-toolbar">
                <p class="feature-panel-desc">Atur daftar fitur yang dapat dipilih pada form Tambah/Edit Template. Klik badge status untuk mengaktifkan atau menonaktifkan fitur.</p>
                <button type="button" class="feature-add-toggle" id="toggleAddFeatureBtn" onclick="toggleAddFeatureForm()">➕ Tambah Fitur Baru</button>
            </div>

            <form method="POST" action="Template.php" class="feature-inline-add" id="inlineAddFeatureForm">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="add_feature">
                <label for="newFeatureNameInput" style="display:block;font-size:12px;font-weight:700;color:#701C2F;margin-bottom:6px;">Nama Fitur Baru</label>
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                    <input type="text" id="newFeatureNameInput" name="feature_name" maxlength="80" required placeholder="Contoh: Live Streaming, Filter IG, Buku Tamu" style="flex:1;min-width:220px;padding:9px 12px;border:1px solid #D6C49E;border-radius:8px;font-size:12.5px;box-sizing:border-box;background:#FFF;">
                    <button type="button" onclick="toggleAddFeatureForm(false)" class="btn-admin btn-secondary" style="padding:8px 14px;font-size:12px;">Batal</button>
                    <button type="submit" class="btn-admin btn-primary" style="padding:8px 16px;font-size:12px;">Simpan Fitur</button>
                </div>
            </form>

            <div class="feature-table-wrap">
                <table class="feature-table">
                    <thead>
                        <tr>
                            <th>Nama Fitur</th>
                            <th style="width:120px;text-align:center;">Status</th>
                            <th style="width:110px;text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="featurePanelTbody">
                        <?php foreach ($features as $feat): ?>
                            <tr data-feature-id="<?= (int)$feat['id'] ?>">
                                <td>
                                    <div class="feature-name-display" id="feat-display-<?= (int)$feat['id'] ?>" style="font-weight:600;color:#1F2937;"><?= e($feat['name']) ?></div>
                                    <form method="POST" action="Template.php" class="feature-edit-inline" id="feat-edit-<?= (int)$feat['id'] ?>" style="display:none;gap:6px;align-items:center;max-width:420px;">
                                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="edit_feature">
                                        <input type="hidden" name="feature_id" value="<?= (int)$feat['id'] ?>">
                                        <input type="text" name="feature_name" value="<?= e($feat['name']) ?>" maxlength="80" required style="flex:1;padding:6px 10px;border:1px solid #701C2F;border-radius:6px;font-size:12px;box-sizing:border-box;">
                                        <button type="submit" class="feature-icon-btn" title="Simpan perubahan" style="background:#701C2F;color:#FFF;border-color:#701C2F;">✓</button>
                                        <button type="button" class="feature-icon-btn" title="Batal edit" onclick="cancelEditFeature(<?= (int)$feat['id'] ?>)">✕</button>
                                    </form>
                                </td>
                                <td style="text-align:center;">
                                    <form method="POST" action="Template.php" style="margin:0;">
                                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="toggle_feature">
                                        <input type="hidden" name="feature_id" value="<?= (int)$feat['id'] ?>">
                                        <button type="submit" class="feature-status-btn <?= (int)$feat['is_active'] ? 'is-active' : 'is-inactive' ?>">
                                            <?= (int)$feat['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                        </button>
                                    </form>
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <button type="button" class="feature-icon-btn" title="Edit nama fitur" onclick="startEditFeature(<?= (int)$feat['id'] ?>)">✏️</button>
                                    <form method="POST" action="Template.php" style="display:inline-block;margin:0 0 0 4px;">
                                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_feature">
                                        <input type="hidden" name="feature_id" value="<?= (int)$feat['id'] ?>">
                                        <button type="submit" class="feature-icon-btn is-delete" title="Hapus fitur">🗑️</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="feature-panel-note">
                <strong>✓ Otomatis Sinkron:</strong> Fitur aktif yang ditambahkan akan langsung muncul sebagai checkbox di form Tambah/Edit Template dan tampil di Detail Template pengguna.
            </div>
        </div>
    </section>

    <!-- KATALOG TEMPLATE -->
    <section class="tpl-catalog-col">
        <div style="background:#FFFFFF;border:1px solid #E5D7B7;border-radius:14px;padding:14px 16px;margin-bottom:20px;display:flex;flex-direction:column;gap:12px;">
            <div style="position:relative;width:100%;">
                <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#9CA3AF;">🔍</span>
                <input type="text" id="tplLiveSearch" placeholder="Cari template berdasarkan judul, gaya desain, fitur, atau kategori..." oninput="filterTemplatesLive()" style="width:100%;padding:10px 14px 10px 38px;border:1px solid #D1D5DB;border-radius:10px;box-sizing:border-box;">
            </div>
            <div class="tpl-filter-pills" id="tplCategoryPills">
                <button type="button" class="tpl-filter-pill active" data-cat="" onclick="selectCategoryFilter(this)">Semua</button>
                <button type="button" class="tpl-filter-pill" data-cat="Pernikahan" onclick="selectCategoryFilter(this)">Pernikahan</button>
                <button type="button" class="tpl-filter-pill" data-cat="Khitanan" onclick="selectCategoryFilter(this)">Khitanan</button>
                <button type="button" class="tpl-filter-pill" data-cat="Ulang Tahun" onclick="selectCategoryFilter(this)">Ulang Tahun</button>
                <button type="button" class="tpl-filter-pill" data-cat="Wisuda" onclick="selectCategoryFilter(this)">Wisuda</button>
                <button type="button" class="tpl-filter-pill" data-cat="Aqiqah" onclick="selectCategoryFilter(this)">Aqiqah</button>
                <button type="button" class="tpl-filter-pill" data-cat="Syukuran & Acara" onclick="selectCategoryFilter(this)">Syukuran &amp; Acara</button>
            </div>
        </div>

        <div id="templatesGridContainer" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(275px,1fr));gap:20px;">
            <?php foreach ($templates as $tpl):
                $thumbnailSrc = $tpl['image_url_resolved'];
                $displayPrice = ((int)$tpl['discount_price'] > 0) ? (int)$tpl['discount_price'] : (int)$tpl['price'];
                $activeFeatures = $tpl['feature_list'];
            ?>
                <div class="template-card-item"
                     data-title="<?= e($tpl['title']) ?>"
                     data-category="<?= e($tpl['category']) ?>"
                     data-desc="<?= e(($tpl['description'] ?? '') . ' ' . ($tpl['design_style'] ?? '') . ' ' . ($tpl['features'] ?? '')) ?>"
                     style="background:#FFFFFF;border:1px solid #E5D7B7;border-radius:18px;overflow:hidden;box-shadow:0 4px 14px rgba(0,0,0,0.03);display:flex;flex-direction:column;">
                    <div style="position:relative;height:180px;background:#FAF3DE;">
                        <img src="<?= e($thumbnailSrc) ?>" alt="<?= e($tpl['title']) ?>" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1519225421980-715cb0215aed?w=600&auto=format&fit=crop&q=80';">
                        <span class="admin-badge <?= (int)$tpl['is_active'] ? 'admin-badge-green' : '' ?>" style="position:absolute;top:10px;right:10px;<?= (int)$tpl['is_active'] ? '' : 'background:#FEE2E2;color:#991B1B;' ?>">
                            <?= (int)$tpl['is_active'] ? '● Aktif' : '● Nonaktif' ?>
                        </span>
                        <span style="position:absolute;bottom:10px;left:10px;background:rgba(112,28,47,0.88);color:#FAF3DE;font-size:10px;font-weight:700;padding:4px 8px;border-radius:6px;text-transform:uppercase;">
                            <?= e($tpl['category']) ?>
                        </span>
                    </div>

                    <div style="padding:15px;flex:1;display:flex;flex-direction:column;justify-content:space-between;">
                        <div>
                            <h3 style="font-family:'Playfair Display',serif;font-size:17px;color:#701C2F;margin:0 0 4px;"><?= e($tpl['title']) ?></h3>
                            <div class="tpl-meta-line"><?= e($tpl['design_style'] ?: 'Floral Elegan') ?> &bull; <?= e($tpl['display_type'] ?: 'Digital Responsif') ?></div>
                            <div style="margin:6px 0 8px;">
                                <span style="font-size:16px;font-weight:800;color:#701C2F;"><?= e(format_rupiah($displayPrice)) ?></span>
                                <?php if ((int)$tpl['discount_price'] > 0 && (int)$tpl['discount_price'] < (int)$tpl['price']): ?>
                                    <span style="font-size:12px;color:#9CA3AF;text-decoration:line-through;margin-left:6px;"><?= e(format_rupiah($tpl['price'])) ?></span>
                                <?php endif; ?>
                            </div>
                            <p style="font-size:12px;color:#6B7280;line-height:1.45;margin:0 0 8px;"><?= e($tpl['description'] ?: 'Template undangan digital premium LilinNawa.') ?></p>
                            <div class="tpl-feature-tags">
                                <?php if (empty($activeFeatures)): ?>
                                    <span style="font-size:11px;color:#9CA3AF;font-style:italic;">Belum ada fitur dipilih</span>
                                <?php else: ?>
                                    <?php foreach (array_slice($activeFeatures, 0, 4) as $feat): ?>
                                        <span class="tpl-feature-tag">✓ <?= e($feat['name']) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($activeFeatures) > 4): ?>
                                        <span class="tpl-feature-tag">+<?= count($activeFeatures) - 4 ?> fitur</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div style="display:flex;gap:6px;border-top:1px solid #F3F4F6;padding-top:12px;">
                            <button type="button" class="btn-admin btn-secondary" style="flex:1;justify-content:center;font-size:11px;padding:7px 8px;" data-template="<?= e(json_encode($tpl)) ?>" onclick="handleEditTemplate(this)">✏️ Edit</button>
                            <form method="POST" action="Template.php" style="flex:1;">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="id" value="<?= (int)$tpl['id'] ?>">
                                <input type="hidden" name="curr" value="<?= (int)$tpl['is_active'] ?>">
                                <button type="submit" class="btn-admin <?= (int)$tpl['is_active'] ? 'btn-secondary' : 'btn-primary' ?>" style="width:100%;justify-content:center;font-size:11px;padding:7px 8px;"><?= (int)$tpl['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                            </form>
                            <form method="POST" action="Template.php" style="flex:0.85;">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_template">
                                <input type="hidden" name="id" value="<?= (int)$tpl['id'] ?>">
                                <button type="submit" class="btn-admin" style="width:100%;justify-content:center;font-size:11px;padding:7px 8px;background:#DC2626;color:#FFF;border:none;border-radius:8px;cursor:pointer;" title="Hapus Template">🗑️ Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="tplEmptyNotice" style="display:none;text-align:center;padding:40px;background:#FFF;border-radius:14px;border:1px solid #E5D7B7;color:#9CA3AF;margin-top:16px;">
            Tidak ada template yang cocok dengan pencarian atau filter.
        </div>
    </section>

    <!-- MODAL TAMBAH / EDIT TEMPLATE -->
    <div id="modalTemplate" class="modal-overlay">
        <div class="modal-content tpl-modal-wide">
            <div class="modal-header tpl-modal-header">
                <div>
                    <h3 id="tplModalTitle">Tambah Template Baru</h3>
                    <p>Lengkapi informasi template, gaya desain, dan pilih fitur yang tersedia.</p>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeTemplateModal()" aria-label="Tutup modal">✕</button>
            </div>

            <form id="templateForm" method="POST" action="Template.php" enctype="multipart/form-data">
                <div class="modal-body" style="padding:20px 24px;">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="save_template">
                    <input type="hidden" name="id" id="tpl_id" value="0">

                    <div style="display:flex;flex-direction:column;gap:14px;">
                        <div class="tpl-grid-2">
                            <div>
                                <label for="tpl_title" style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:4px;">Nama / Judul Template *</label>
                                <input type="text" name="title" id="tpl_title" required placeholder="Contoh: Royal Floral Maroon" style="width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:10px;box-sizing:border-box;">
                            </div>
                            <div>
                                <label for="tpl_category" style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:4px;">Kategori *</label>
                                <select name="category" id="tpl_category" required onchange="syncInvitationTypeDefault()" style="width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:10px;box-sizing:border-box;background:#FFF;">
                                    <option value="Pernikahan">Pernikahan</option>
                                    <option value="Khitanan">Khitanan</option>
                                    <option value="Ulang Tahun">Ulang Tahun</option>
                                    <option value="Wisuda">Wisuda</option>
                                    <option value="Aqiqah">Aqiqah</option>
                                    <option value="Syukuran & Acara">Syukuran &amp; Acara</option>
                                </select>
                            </div>
                        </div>

                        <div class="tpl-grid-2" style="align-items:start;">
                            <div>
                                <label for="tpl_description" style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:4px;">Deskripsi Singkat *</label>
                                <textarea name="description" id="tpl_description" rows="2" placeholder="Undangan pernikahan dengan nuansa romantis, elegan, dan hangat..." style="width:100%;padding:9px 12px;border:1px solid #D1D5DB;border-radius:10px;box-sizing:border-box;"></textarea>
                            </div>
                            <div>
                                <label style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:4px;">Status Aktif</label>
                                <label class="tpl-switch-wrap">
                                    <span class="tpl-switch">
                                        <input type="checkbox" name="is_active" id="tpl_is_active" value="1" checked>
                                        <span class="tpl-switch-slider"></span>
                                    </span>
                                    <span>Tampilkan di Website</span>
                                </label>
                            </div>
                        </div>

                        <div class="tpl-section-title">★ Informasi Detail Template</div>

                        <div class="tpl-grid-3">
                            <div>
                                <label for="tpl_invitation_type" style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:4px;">Jenis Undangan</label>
                                <select name="invitation_type" id="tpl_invitation_type" style="width:100%;padding:9px 10px;border:1px solid #D1D5DB;border-radius:10px;box-sizing:border-box;background:#FFF;">
                                    <option value="Undangan Pernikahan">Undangan Pernikahan</option>
                                    <option value="Undangan Khitanan">Undangan Khitanan</option>
                                    <option value="Undangan Ulang Tahun">Undangan Ulang Tahun</option>
                                    <option value="Undangan Wisuda">Undangan Wisuda</option>
                                    <option value="Undangan Aqiqah">Undangan Aqiqah</option>
                                    <option value="Undangan Syukuran & Acara">Undangan Syukuran &amp; Acara</option>
                                </select>
                            </div>
                            <div>
                                <label for="tpl_display_type" style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:4px;">Tampilan</label>
                                <select name="display_type" id="tpl_display_type" style="width:100%;padding:9px 10px;border:1px solid #D1D5DB;border-radius:10px;box-sizing:border-box;background:#FFF;">
                                    <option value="Digital Responsif">Digital Responsif</option>
                                    <option value="Interaktif Fullscreen">Interaktif Fullscreen</option>
                                    <option value="Minimalis Mobile-First">Minimalis Mobile-First</option>
                                    <option value="Parallax Elegan">Parallax Elegan</option>
                                </select>
                            </div>
                            <div>
                                <label for="tpl_design_style" style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:4px;">Desain / Gaya</label>
                                <input type="text" name="design_style" id="tpl_design_style" list="designStyleOptions" maxlength="80" value="Floral Elegan" style="width:100%;padding:9px 10px;border:1px solid #D1D5DB;border-radius:10px;box-sizing:border-box;">
                                <datalist id="designStyleOptions">
                                    <option value="Floral Elegan"></option>
                                    <option value="Minimalis Botanical"></option>
                                    <option value="Classic Monogram"></option>
                                    <option value="Modern Glam"></option>
                                    <option value="Islami Nusantara"></option>
                                    <option value="Pastel Lembut"></option>
                                    <option value="Adat Tradisional"></option>
                                    <option value="Korporat Profesional"></option>
                                </datalist>
                            </div>
                        </div>

                        <div>
                            <label style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:6px;">Fitur yang Tersedia pada Template Ini</label>
                            <div class="tpl-features-picker-layout">
                                <div class="tpl-checkbox-grid" id="tplFeatureCheckboxes">
                                    <?php foreach ($features as $feat): if ((int)$feat['is_active'] !== 1) continue; ?>
                                        <label class="tpl-checkbox-item" data-feature-checkbox-id="<?= (int)$feat['id'] ?>">
                                            <input type="checkbox" name="feature_ids[]" value="<?= (int)$feat['id'] ?>">
                                            <span><?= e($feat['name']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>

                                <div class="tpl-quick-add-box">
                                    <h4>➕ Tambah Fitur Lain</h4>
                                    <div class="tpl-quick-add-row">
                                        <input type="text" id="quickAddFeatureName" maxlength="80" placeholder="Contoh: Live Streaming">
                                        <button type="button" class="tpl-quick-add-btn" id="quickAddFeatureBtn" title="Tambahkan fitur ke daftar" onclick="quickAddFeature()">+</button>
                                    </div>
                                    <div class="tpl-quick-add-status" id="quickAddFeatureStatus">
                                        Fitur baru akan langsung muncul di daftar pilihan dan otomatis tercentang.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tpl-section-title">💰 Harga, Demo &amp; Thumbnail</div>

                        <div class="tpl-grid-3">
                            <div>
                                <label for="tpl_price" style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:4px;">Harga Asli (Rp) *</label>
                                <input type="number" name="price" id="tpl_price" min="1" step="1" required style="width:100%;padding:9px 10px;border:1px solid #D1D5DB;border-radius:10px;box-sizing:border-box;">
                            </div>
                            <div>
                                <label for="tpl_discount_price" style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:4px;">Harga Promo / Diskon (Rp)</label>
                                <input type="number" name="discount_price" id="tpl_discount_price" min="0" step="1" value="0" style="width:100%;padding:9px 10px;border:1px solid #D1D5DB;border-radius:10px;box-sizing:border-box;">
                            </div>
                            <div>
                                <label for="tpl_preview_url" style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:4px;">Link Live Demo</label>
                                <input type="url" name="preview_url" id="tpl_preview_url" maxlength="2048" placeholder="https://contoh-demo.com" style="width:100%;padding:9px 10px;border:1px solid #D1D5DB;border-radius:10px;box-sizing:border-box;">
                            </div>
                        </div>

                        <div>
                            <label for="tpl_thumbnail" style="font-size:12px;font-weight:700;color:#374151;display:block;margin-bottom:4px;">Upload Gambar Thumbnail</label>
                            <input type="file" name="thumbnail" id="tpl_thumbnail" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif" required style="width:100%;padding:9px 10px;border:1px solid #D1D5DB;border-radius:10px;background:#fff;box-sizing:border-box;">
                            <small id="tpl_thumbnail_help" style="display:block;color:#6B7280;margin-top:5px;">Pilih gambar dari perangkat. Format JPG, PNG, WEBP, atau GIF. Maksimal 5 MB.</small>
                            <img id="tpl_thumbnail_preview" src="" alt="Preview thumbnail" style="display:none;max-width:180px;max-height:130px;object-fit:cover;margin-top:10px;border-radius:8px;border:1px solid #E5D7B7;">
                            <button type="button" id="tpl_remove_preview" onclick="clearNewThumbnail()" style="display:none;margin-top:6px;padding:6px 10px;border:1px solid #D1D5DB;border-radius:6px;background:#fff;cursor:pointer;">Batalkan gambar baru</button>
                        </div>
                    </div>
                </div>

                <div class="modal-footer" style="padding:14px 24px;border-top:1px solid #E5D7B7;display:flex;justify-content:flex-end;gap:10px;">
                    <button type="button" class="btn-admin btn-secondary" onclick="closeTemplateModal()">✕ Batal</button>
                    <button type="submit" class="btn-admin btn-primary">💾 Simpan Template</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
<script>
(function () {
    'use strict';
    var CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
    var FEATURES_API_URL = <?= json_encode(app_url('/api/admin/features.php')) ?>;
    var currentObjectUrl = null;
    var selectedCategoryFilter = '';

    function getElement(id) { return document.getElementById(id); }

    function showTemplateModal() {
        var modal = getElement('modalTemplate');
        if (!modal) return;
        modal.style.display = 'flex';
        modal.classList.add('show');
        document.body.classList.add('modal-open');
    }
    function hideTemplateModal() {
        var modal = getElement('modalTemplate');
        if (!modal) return;
        modal.classList.remove('show');
        modal.style.display = 'none';
        document.body.classList.remove('modal-open');
    }
    function setCheckedFeatureIds(ids) {
        var idSet = new Set((ids || []).map(function (v) { return Number(v); }));
        document.querySelectorAll('#tplFeatureCheckboxes input[name="feature_ids[]"]').forEach(function (cb) {
            cb.checked = idSet.has(Number(cb.value));
        });
    }

    window.syncInvitationTypeDefault = function () {
        var cat = getElement('tpl_category').value;
        var invSelect = getElement('tpl_invitation_type');
        var map = {
            'Pernikahan': 'Undangan Pernikahan',
            'Khitanan': 'Undangan Khitanan',
            'Ulang Tahun': 'Undangan Ulang Tahun',
            'Wisuda': 'Undangan Wisuda',
            'Aqiqah': 'Undangan Aqiqah',
            'Syukuran & Acara': 'Undangan Syukuran & Acara'
        };
        if (map[cat] && invSelect) invSelect.value = map[cat];
    };

    window.openAddTemplateModal = function () {
        var form = getElement('templateForm');
        if (form) form.reset();
        getElement('tplModalTitle').textContent = 'Tambah Template Baru';
        getElement('tpl_id').value = '0';
        getElement('tpl_title').value = '';
        getElement('tpl_category').value = 'Pernikahan';
        getElement('tpl_invitation_type').value = 'Undangan Pernikahan';
        getElement('tpl_display_type').value = 'Digital Responsif';
        getElement('tpl_design_style').value = 'Floral Elegan';
        getElement('tpl_price').value = '149000';
        getElement('tpl_discount_price').value = '99000';
        getElement('tpl_preview_url').value = '';
        getElement('tpl_description').value = '';
        getElement('tpl_is_active').checked = true;
        setCheckedFeatureIds([1, 2, 3, 4, 5]);
        getElement('tpl_thumbnail').value = '';
        getElement('tpl_thumbnail').required = true;
        getElement('tpl_thumbnail_help').style.color = '#6B7280';
        getElement('tpl_thumbnail_help').textContent = 'Pilih gambar dari perangkat. Format JPG, PNG, WEBP, atau GIF. Maksimal 5 MB.';
        getElement('tpl_thumbnail_preview').removeAttribute('src');
        getElement('tpl_thumbnail_preview').style.display = 'none';
        getElement('tpl_remove_preview').style.display = 'none';
        revokePreviewUrl();
        showTemplateModal();
    };

    window.handleEditTemplate = function (button) {
        try {
            var json = button.getAttribute('data-template');
            if (!json) return;
            window.openEditTemplateModal(JSON.parse(json));
        } catch (err) { console.error(err); }
    };

    window.openEditTemplateModal = function (tpl) {
        if (!tpl || !tpl.id) return;
        getElement('tplModalTitle').textContent = 'Edit Template: ' + (tpl.title || '');
        getElement('tpl_id').value = tpl.id;
        getElement('tpl_title').value = tpl.title || '';
        getElement('tpl_category').value = tpl.category || 'Pernikahan';
        getElement('tpl_invitation_type').value = tpl.invitation_type || ('Undangan ' + (tpl.category || 'Pernikahan'));
        getElement('tpl_display_type').value = tpl.display_type || 'Digital Responsif';
        getElement('tpl_design_style').value = tpl.design_style || 'Floral Elegan';
        getElement('tpl_price').value = tpl.price || 0;
        getElement('tpl_discount_price').value = tpl.discount_price || 0;
        getElement('tpl_preview_url').value = tpl.preview_url || '';
        getElement('tpl_description').value = tpl.description || '';
        getElement('tpl_is_active').checked = Number(tpl.is_active) === 1;
        setCheckedFeatureIds(tpl.feature_ids || []);
        getElement('tpl_thumbnail').value = '';
        getElement('tpl_thumbnail').required = false;
        getElement('tpl_thumbnail_help').style.color = '#6B7280';
        getElement('tpl_thumbnail_help').textContent = 'Thumbnail saat ini ditampilkan di bawah. Pilih file baru hanya jika ingin menggantinya.';
        revokePreviewUrl();
        var preview = getElement('tpl_thumbnail_preview');
        var img = tpl.image_url_resolved || tpl.image_url || '';
        if (img) {
            preview.src = img;
            preview.style.display = 'block';
        } else {
            preview.removeAttribute('src');
            preview.style.display = 'none';
        }
        getElement('tpl_remove_preview').style.display = 'none';
        showTemplateModal();
    };

    function appendFeatureCheckbox(feature, checked) {
        var container = getElement('tplFeatureCheckboxes');
        if (!container || !feature) return;
        var existing = container.querySelector('[data-feature-checkbox-id="' + feature.id + '"] input');
        if (existing) { existing.checked = Boolean(checked); return; }
        var label = document.createElement('label');
        label.className = 'tpl-checkbox-item';
        label.setAttribute('data-feature-checkbox-id', String(feature.id));
        var cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.name = 'feature_ids[]';
        cb.value = String(feature.id);
        cb.checked = Boolean(checked);
        var span = document.createElement('span');
        span.textContent = feature.name;
        label.appendChild(cb);
        label.appendChild(span);
        container.appendChild(label);
    }

    window.quickAddFeature = function () {
        var input = getElement('quickAddFeatureName');
        var status = getElement('quickAddFeatureStatus');
        var btn = getElement('quickAddFeatureBtn');
        if (!input || !status) return;
        var name = (input.value || '').trim();
        if (!name) {
            status.style.color = '#DC2626';
            status.textContent = 'Masukkan nama fitur terlebih dahulu.';
            input.focus();
            return;
        }
        if (btn) btn.disabled = true;
        status.style.color = '#701C2F';
        status.textContent = 'Menyimpan fitur baru...';

        fetch(FEATURES_API_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': CSRF_TOKEN
            },
            body: JSON.stringify({ action: 'create', name: name })
        })
        .then(function (res) { return res.json().then(function (d) { return { ok: res.ok, data: d }; }); })
        .then(function (result) {
            if (btn) btn.disabled = false;
            if (!result.ok || !result.data || !result.data.ok) {
                status.style.color = '#DC2626';
                status.textContent = (result.data && result.data.error) || 'Gagal menambah fitur.';
                return;
            }
            var feature = result.data.feature;
            appendFeatureCheckbox(feature, true);
            input.value = '';
            status.style.color = '#065F46';
            status.textContent = '✓ Fitur "' + feature.name + '" ditambahkan dan otomatis dicentang.';
        })
        .catch(function () {
            if (btn) btn.disabled = false;
            status.style.color = '#DC2626';
            status.textContent = 'Terjadi kesalahan jaringan saat menambah fitur.';
        });
    };

    window.toggleFeatureDropdown = function (forceState) {
        var card = getElement('featureDropdownCard');
        var trigger = getElement('featureDropdownTrigger');
        var label = getElement('featureTriggerLabel');
        if (!card) return;
        var willOpen = typeof forceState === 'boolean' ? forceState : !card.classList.contains('is-open');
        card.classList.toggle('is-open', willOpen);
        if (trigger) trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        if (label) label.textContent = willOpen ? 'Tutup' : 'Kelola Fitur';
    };

    window.toggleAddFeatureForm = function (forceState) {
        var form = getElement('inlineAddFeatureForm');
        if (!form) return;
        var shouldOpen = typeof forceState === 'boolean' ? forceState : !form.classList.contains('open');
        form.classList.toggle('open', shouldOpen);
        if (shouldOpen) {
            var inp = getElement('newFeatureNameInput');
            if (inp) inp.focus();
        }
    };

    window.startEditFeature = function (fid) {
        var d = getElement('feat-display-' + fid);
        var f = getElement('feat-edit-' + fid);
        if (d && f) { d.style.display = 'none'; f.style.display = 'flex'; }
    };
    window.cancelEditFeature = function (fid) {
        var d = getElement('feat-display-' + fid);
        var f = getElement('feat-edit-' + fid);
        if (d && f) { f.style.display = 'none'; d.style.display = 'block'; }
    };

    function revokePreviewUrl() {
        if (currentObjectUrl) { URL.revokeObjectURL(currentObjectUrl); currentObjectUrl = null; }
    }
    window.clearNewThumbnail = function () {
        getElement('tpl_thumbnail').value = '';
        revokePreviewUrl();
        getElement('tpl_thumbnail_preview').style.display = 'none';
        getElement('tpl_remove_preview').style.display = 'none';
    };
    window.selectCategoryFilter = function (btn) {
        document.querySelectorAll('#tplCategoryPills .tpl-filter-pill').forEach(function (p) { p.classList.remove('active'); });
        btn.classList.add('active');
        selectedCategoryFilter = (btn.getAttribute('data-cat') || '').toLowerCase().trim();
        window.filterTemplatesLive();
    };
    window.filterTemplatesLive = function () {
        var query = (getElement('tplLiveSearch').value || '').toLowerCase().trim();
        var visible = 0;
        document.querySelectorAll('.template-card-item').forEach(function (card) {
            var t = (card.getAttribute('data-title') || '').toLowerCase();
            var c = (card.getAttribute('data-category') || '').toLowerCase();
            var d = (card.getAttribute('data-desc') || '').toLowerCase();
            var ok = (!query || t.includes(query) || c.includes(query) || d.includes(query)) && (!selectedCategoryFilter || c === selectedCategoryFilter);
            card.style.display = ok ? 'flex' : 'none';
            if (ok) visible++;
        });
        getElement('tplEmptyNotice').style.display = visible === 0 ? 'block' : 'none';
    };

    document.addEventListener('DOMContentLoaded', function () {
        var quickInput = getElement('quickAddFeatureName');
        if (quickInput) {
            quickInput.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter') { ev.preventDefault(); window.quickAddFeature(); }
            });
        }
        var input = getElement('tpl_thumbnail');
        if (input) {
            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                if (!file) return;
                revokePreviewUrl();
                currentObjectUrl = URL.createObjectURL(file);
                var prev = getElement('tpl_thumbnail_preview');
                prev.src = currentObjectUrl;
                prev.style.display = 'block';
                getElement('tpl_remove_preview').style.display = 'inline-block';
            });
        }
        var modal = getElement('modalTemplate');
        if (modal) {
            modal.addEventListener('click', function (ev) { if (ev.target === modal) hideTemplateModal(); });
        }
    });
    window.closeTemplateModal = hideTemplateModal;
})();
</script>
</body>
</html>
