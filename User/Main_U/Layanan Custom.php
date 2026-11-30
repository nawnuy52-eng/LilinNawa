<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$currentUser = require_customer();
$user_id = (int)$currentUser['id'];
$user_name = (string)$currentUser['name'];
$user_email = (string)$currentUser['email'];
$user_phone = (string)$currentUser['phone'];

$active_menu = 'custom';
$sidebarCounts = get_user_sidebar_counts($user_id, $user_phone);
$unread_chat = $sidebarCounts['unread_chat'];
$unread_notif = $sidebarCounts['unread_notif'];

$store = get_store_settings();
$customSettings = get_custom_service_settings();

$formSections = [
    ['key' => 'informasi_pemesan', 'title' => 'Bagian 1 — Informasi Pemesan', 'subtitle' => 'Data kontak utama untuk konsultasi dan pengiriman penawaran resmi.'],
    ['key' => 'informasi_acara', 'title' => 'Bagian 2 — Informasi Acara', 'subtitle' => 'Detail jenis acara, nama acara, tanggal, dan lokasi penyelenggaraan.'],
    ['key' => 'konsep_desain', 'title' => 'Bagian 3 — Konsep & Gaya Desain', 'subtitle' => 'Ceritakan karakter visual, palet warna, dan nuansa undangan impian Anda.'],
    ['key' => 'referensi_moodboard', 'title' => 'Bagian 5 — Referensi & Moodboard', 'subtitle' => 'Lampirkan tautan inspirasi atau gambar referensi agar tim desainer memahami selera Anda.'],
    ['key' => 'catatan_khusus', 'title' => 'Bagian 6 — Catatan Khusus', 'subtitle' => 'Informasi tambahan atau permintaan spesial lainnya.'],
];

$eventTypes = ['Pernikahan', 'Lamaran / Tunangan', 'Ulang Tahun', 'Aqiqah', 'Khitanan', 'Wisuda', 'Syukuran', 'Acara Formal / Corporate', 'Acara Lainnya'];

$rawQuestions = $pdo->query('SELECT * FROM custom_form_questions WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$formQuestions = [];
foreach ($rawQuestions as $q) {
    $opts = [];
    if (!empty($q['options_json'])) {
        $decoded = json_decode((string)$q['options_json'], true);
        if (is_array($decoded)) {
            $opts = $decoded;
        }
    }
    $q['options'] = $opts;
    $q['event_type_scope'] = $q['event_type_scope'] ?: 'all';
    $formQuestions[] = $q;
}

$catalogFeatures = $pdo->query('SELECT * FROM custom_catalog_features WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

$error_msg = '';
$form_data = $_POST ?? [];
$confirmedOrder = null;
$confirmedBundle = null;

// Check if viewing confirmation screen
if (!empty($_GET['confirmed'])) {
    $confNum = trim((string)$_GET['confirmed']);
    $cStmt = $pdo->prepare('SELECT * FROM orders WHERE order_number = ? AND user_id = ? AND type = ? LIMIT 1');
    $cStmt->execute([$confNum, $user_id, 'custom']);
    $confirmedOrder = $cStmt->fetch() ?: null;
    if ($confirmedOrder) {
        $confirmedBundle = build_custom_order_bundle((int)$confirmedOrder['id']);
    }
}

// Handle POST submit custom order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'order_custom') {
    require_csrf_or_die();

    if ((int)($customSettings['is_open'] ?? 1) !== 1) {
        $error_msg = 'Mohon maaf, layanan Custom Full Bespoke sedang ditutup sementara.';
    } else {
        $eventType = trim((string)($_POST['event_type'] ?? 'Pernikahan'));
        $eventTypeOther = trim((string)($_POST['event_type_other'] ?? ''));
        $otherFeatures = trim((string)($_POST['other_features'] ?? ''));

        if ($eventType === 'Acara Lainnya' && $eventTypeOther === '') {
            $error_msg = 'Mohon sebutkan jenis acara lainnya.';
        }

        // Collect answers & file uploads for visible active questions
        $answers = [];
        $uploadedFiles = [];

        if ($error_msg === '') {
            foreach ($formQuestions as $q) {
                $scope = (string)($q['event_type_scope'] ?? 'all');
                if ($scope !== 'all' && $scope !== $eventType) {
                    continue;
                }
                $key = (string)$q['field_key'];
                $postKey = 'q_' . $key;
                $type = (string)$q['input_type'];

                if ($type === 'file') {
                    $fileVal = '';
                    if (!empty($_FILES[$postKey]['name']) && ($_FILES[$postKey]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                        $allowedRefMimes = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp',
                            'image/gif' => 'gif',
                            'application/pdf' => 'pdf',
                        ];
                        $up = handle_secure_upload($_FILES[$postKey], 'custom_refs', 'custom_ref', $allowedRefMimes, 5 * 1024 * 1024);
                        if (!$up['ok']) {
                            $error_msg = 'Upload "' . $q['label'] . '" gagal: ' . $up['error'];
                            break;
                        }
                        $fileVal = $up['rel_url'];
                        $uploadedFiles[] = [
                            'field_key' => $key,
                            'label' => (string)$q['label'],
                            'file_path' => $up['rel_url'],
                            'file_name' => (string)($_FILES[$postKey]['name'] ?? basename($up['rel_url'])),
                        ];
                    }
                    if ((int)$q['is_required'] === 1 && $fileVal === '') {
                        $error_msg = 'Kolom wajib "' . $q['label'] . '" belum diunggah.';
                        break;
                    }
                    $answers[$key] = ['q' => $q, 'value' => $fileVal, 'file_path' => $fileVal];
                } else {
                    $raw = $_POST[$postKey] ?? '';
                    if (is_array($raw)) {
                        $valStr = implode(', ', array_filter(array_map('trim', $raw)));
                    } else {
                        $valStr = trim((string)$raw);
                    }
                    if ((int)$q['is_required'] === 1 && $valStr === '') {
                        $error_msg = 'Kolom wajib "' . $q['label'] . '" belum diisi.';
                        break;
                    }
                    $answers[$key] = ['q' => $q, 'value' => $valStr, 'file_path' => ''];
                }
            }
        }

        if ($error_msg === '') {
            // Collect selected features + force required features
            $postedFeatIds = $_POST['feature_ids'] ?? [];
            if (!is_array($postedFeatIds)) {
                $postedFeatIds = [$postedFeatIds];
            }
            $postedFeatIds = array_map('intval', $postedFeatIds);

            $selectedFeatures = [];
            $estimatedFeaturesTotal = 0.0;
            $requestedFeatureNames = [];
            foreach ($catalogFeatures as $cf) {
                $fid = (int)$cf['id'];
                if ((int)$cf['is_required'] === 1 || in_array($fid, $postedFeatIds, true)) {
                    $effPrice = ((int)$cf['is_free'] === 1) ? 0.0 : (float)$cf['additional_price'];
                    $estimatedFeaturesTotal += $effPrice;
                    $requestedFeatureNames[] = (string)$cf['name'];
                    $selectedFeatures[] = [
                        'feature_id' => $fid,
                        'name' => (string)$cf['name'],
                        'category' => (string)$cf['category'],
                        'is_free' => (int)$cf['is_free'],
                        'estimated_price' => $effPrice,
                        'is_required' => (int)$cf['is_required'],
                        'implementation_note' => (string)($cf['implementation_note'] ?? ''),
                    ];
                }
            }

            $custName = $answers['customer_name']['value'] ?? $user_name;
            $custPhone = $answers['customer_phone']['value'] ?? $user_phone;
            $custEmail = $answers['customer_email']['value'] ?? $user_email;
            $eventName = $answers['event_name']['value'] ?? ($custName . ' — ' . $eventType);
            $eventDate = $answers['event_date']['value'] ?? '';
            $eventTime = $answers['event_time']['value'] ?? 'Sesuai kesepakatan';
            $eventLocation = $answers['event_location']['value'] ?? 'Menyusul';
            $eventAddress = $answers['event_address']['value'] ?? $eventLocation;
            $conceptTheme = $answers['design_theme']['value'] ?? ($answers['concept_theme']['value'] ?? '');
            $colorPalette = $answers['color_palette']['value'] ?? '';
            $visualStyle = $answers['design_style']['value'] ?? ($answers['visual_style']['value'] ?? 'Custom Bebas Konsep');
            $moodboardNotes = $answers['moodboard_notes']['value'] ?? '';
            $referenceLinks = $answers['reference_url']['value'] ?? ($answers['reference_links']['value'] ?? '');
            $specialNotes = $answers['designer_notes']['value'] ?? ($answers['special_notes']['value'] ?? '');

            $orderNumber = generate_order_number('custom');
            $safeEventDate = ($eventDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) ? $eventDate : date('Y-m-d');

            try {
                $pdo->beginTransaction();

                $ordStmt = $pdo->prepare(
                    'INSERT INTO orders (order_number, user_id, customer_name, customer_email, customer_phone, template_id, template_name, type, total_price, status, step_index, payment_status, created_at)
                     VALUES (?, ?, ?, ?, ?, NULL, ?, ?, 0, ?, 0, ?, NOW())'
                );
                $ordStmt->execute([
                    $orderNumber,
                    $user_id,
                    $custName ?: $user_name,
                    $custEmail ?: $user_email,
                    $custPhone ?: $user_phone,
                    'Custom Full Bespoke — ' . $eventType,
                    'custom',
                    'pilih_template',
                    'pending',
                ]);
                $orderId = (int)$pdo->lastInsertId();

                $evStmt = $pdo->prepare(
                    'INSERT INTO order_event_details (order_id, kategori_acara, nama_acara, tanggal_acara, waktu_acara, lokasi_acara, alamat_lengkap, catatan_khusus)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $evStmt->execute([
                    $orderId,
                    $eventType,
                    $eventName,
                    $safeEventDate,
                    $eventTime,
                    $eventLocation,
                    $eventAddress,
                    $specialNotes,
                ]);

                $stepTimestamps = ['1' => date('Y-m-d H:i:s')];
                $detStmt = $pdo->prepare(
                    'INSERT INTO custom_order_details (
                        order_id, event_type, event_type_other, event_name, event_date, event_time, event_location, event_address,
                        event_extra_json, design_theme, color_palette, design_style, moodboard_notes, reference_url, designer_notes,
                        requested_features_json, other_features, consultation_status, custom_step, custom_substatus,
                        step_timestamps_json, estimated_features_total, uploaded_reference_files_json, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, NOW())'
                );
                $detStmt->execute([
                    $orderId,
                    $eventType,
                    $eventTypeOther,
                    $eventName,
                    $safeEventDate,
                    $eventTime,
                    $eventLocation,
                    $eventAddress,
                    json_encode(['event_type' => $eventType], JSON_UNESCAPED_UNICODE),
                    $conceptTheme,
                    $colorPalette,
                    $visualStyle,
                    $moodboardNotes,
                    $referenceLinks,
                    $specialNotes,
                    json_encode($requestedFeatureNames, JSON_UNESCAPED_UNICODE),
                    $otherFeatures,
                    'pesanan_baru',
                    'menunggu_konsultasi',
                    json_encode($stepTimestamps, JSON_UNESCAPED_UNICODE),
                    (int)round($estimatedFeaturesTotal),
                    json_encode($uploadedFiles, JSON_UNESCAPED_UNICODE),
                ]);

                // Immutable form snapshot
                $snapStmt = $pdo->prepare(
                    'INSERT INTO custom_order_form_snapshots (order_id, question_id, field_key, section, event_type_scope, question_label, input_type, answer_value)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($answers as $ans) {
                    $qRow = $ans['q'];
                    $snapStmt->execute([
                        $orderId,
                        (int)$qRow['id'],
                        (string)$qRow['field_key'],
                        (string)$qRow['section'],
                        (string)($qRow['event_type_scope'] ?? 'all'),
                        (string)$qRow['label'],
                        (string)$qRow['input_type'],
                        (string)$ans['value'],
                    ]);
                }

                // Immutable feature snapshot
                $fSnapStmt = $pdo->prepare(
                    'INSERT INTO custom_order_feature_snapshots (order_id, feature_id, feature_name, category, additional_price, is_free, is_required, implementation_note)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($selectedFeatures as $sf) {
                    $fSnapStmt->execute([
                        $orderId,
                        $sf['feature_id'],
                        $sf['name'],
                        $sf['category'],
                        (int)round($sf['estimated_price']),
                        $sf['is_free'],
                        $sf['is_required'],
                        $sf['implementation_note'],
                    ]);
                }

                add_custom_status_log($orderId, 1, 'Pesanan Custom Diajukan', 'customer', 'Pesanan Custom Full Bespoke berhasil diajukan oleh ' . ($custName ?: $user_name) . '.');

                create_notification(
                    'admin',
                    null,
                    'custom',
                    'Pesanan Custom Bespoke Baru: ' . $orderNumber,
                    ($custName ?: $user_name) . ' mengajukan undangan custom (' . $eventType . ' — ' . $eventName . ').',
                    '/Admin/MAIN_A/Layanan%20Custom.php?view=detail&order=' . urlencode($orderNumber),
                    $orderId
                );
                create_notification(
                    'customer',
                    $user_id,
                    'custom',
                    'Pesanan Custom ' . $orderNumber . ' Diterima',
                    'Silakan mulai konsultasi konsep dengan tim desainer melalui WhatsApp atau Inbox CS.',
                    '/User/Main_U/Status%20&%20TrackingOrder.php?order=' . urlencode($orderNumber),
                    $orderId
                );

                $pdo->commit();
                redirect_to('/User/Main_U/Layanan%20Custom.php?confirmed=' . urlencode($orderNumber));
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error_msg = 'Gagal menyimpan pesanan custom. Silakan coba kembali.';
            }
        }
    }
}

function get_custom_default_val(array $q, array $form_data, string $user_name, string $user_phone, string $user_email) {
    $postKey = 'q_' . $q['field_key'];
    if (array_key_exists($postKey, $form_data)) {
        return $form_data[$postKey];
    }
    if (array_key_exists($q['field_key'], $form_data)) {
        return $form_data[$q['field_key']];
    }
    if ($q['field_key'] === 'customer_name') return $user_name;
    if ($q['field_key'] === 'customer_phone') return $user_phone;
    if ($q['field_key'] === 'customer_email') return $user_email;
    return '';
}

$selectedEventType = !empty($form_data['event_type']) ? (string)$form_data['event_type'] : 'Pernikahan';
$rawSelectedFeatIds = [];
if (!empty($form_data['feature_ids'])) {
    $rawSelectedFeatIds = is_array($form_data['feature_ids'])
        ? array_map('strval', $form_data['feature_ids'])
        : [(string)$form_data['feature_ids']];
}

$cacheBuster = '20260401';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Layanan Undangan Custom Full Bespoke — LilinNawa</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../sidebar.css?v=<?= e($cacheBuster) ?>">
  <style>
    body.user-layout {
      margin: 0;
      min-height: 100vh;
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: #FBF8F1;
      color: #2C1E1E;
    }
    .user-main-content {
      background: #FBF8F1;
      padding: 24px 28px 60px;
      min-width: 0;
    }
    .uc-wrap { max-width: 1080px; margin: 0 auto; }
    .uc-hero {
      background: linear-gradient(135deg, #501320 0%, #701C2F 60%, #8C273F 100%);
      color: #FFFFFF;
      border-radius: 22px;
      padding: 30px 32px;
      margin-bottom: 24px;
      box-shadow: 0 16px 36px rgba(80, 19, 32, 0.16);
      position: relative;
      overflow: hidden;
    }
    .uc-hero-badge {
      display: inline-block;
      background: #D4AF37;
      color: #3D0E18;
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.9px;
      padding: 5px 12px;
      border-radius: 999px;
      margin-bottom: 12px;
    }
    .uc-hero h1 {
      margin: 0 0 10px;
      font-family: 'Playfair Display', serif;
      font-size: 30px;
      line-height: 1.2;
      color: #FFFFFF;
    }
    .uc-hero p {
      margin: 0;
      font-size: 14px;
      color: rgba(255, 255, 255, 0.9);
      max-width: 760px;
      line-height: 1.6;
    }
    .uc-policy-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 12px;
      margin-top: 20px;
    }
    .uc-policy-chip {
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(245, 217, 139, 0.3);
      border-radius: 12px;
      padding: 12px 14px;
      font-size: 12.5px;
      line-height: 1.45;
    }
    .uc-policy-chip strong {
      display: block;
      color: #F5D98B;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.6px;
      margin-bottom: 4px;
    }
    .uc-alert-error {
      background: #FEF2F2;
      border: 1.5px solid #FECACA;
      color: #991B1B;
      padding: 14px 18px;
      border-radius: 14px;
      margin-bottom: 20px;
      font-size: 13.5px;
      font-weight: 600;
    }
    .uc-closed-banner {
      background: #FFF7ED;
      border: 1.5px solid #FDBA74;
      color: #9A3412;
      padding: 18px 22px;
      border-radius: 16px;
      margin-bottom: 22px;
    }
    .uc-card {
      background: #FFFFFF;
      border: 1px solid #EDE3D5;
      border-radius: 18px;
      padding: 24px 26px;
      margin-bottom: 20px;
      box-shadow: 0 8px 22px rgba(80, 19, 32, 0.04);
    }
    .uc-sec-head {
      border-bottom: 1.5px solid #F3EAE0;
      padding-bottom: 12px;
      margin-bottom: 18px;
    }
    .uc-sec-head h2 {
      margin: 0 0 4px;
      font-family: 'Playfair Display', serif;
      font-size: 20px;
      color: #501320;
    }
    .uc-sec-head p { margin: 0; font-size: 13px; color: #7A6666; }
    .uc-grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
    .uc-field { display: flex; flex-direction: column; gap: 6px; }
    .uc-field.full { grid-column: 1 / -1; }
    .uc-field label { font-size: 13px; font-weight: 700; color: #3D2E2E; }
    .uc-field input[type="text"],
    .uc-field input[type="tel"],
    .uc-field input[type="email"],
    .uc-field input[type="url"],
    .uc-field input[type="date"],
    .uc-field input[type="file"],
    .uc-field select,
    .uc-field textarea {
      width: 100%;
      box-sizing: border-box;
      padding: 11px 14px;
      border: 1.5px solid #E2D6C8;
      border-radius: 11px;
      font-family: inherit;
      font-size: 13.5px;
      color: #2C1E1E;
      background: #FFFDFB;
      transition: border-color 0.15s ease;
    }
    .uc-field input:focus, .uc-field select:focus, .uc-field textarea:focus {
      outline: none;
      border-color: #701C2F;
      background: #FFFFFF;
    }
    .uc-choice-group { display: flex; gap: 10px; flex-wrap: wrap; }
    .uc-choice-pill {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 8px 13px;
      border: 1.5px solid #E2D6C8;
      border-radius: 10px;
      background: #FFFDFB;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
    }
    .uc-feature-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
      gap: 14px;
    }
    .uc-feat-card {
      border: 1.5px solid #EAE0D5;
      border-radius: 14px;
      padding: 14px 16px;
      background: #FFFDFB;
      display: flex;
      gap: 12px;
      align-items: flex-start;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .uc-feat-card:hover { border-color: #D4AF37; background: #FFFBF0; }
    .uc-feat-card.selected {
      border-color: #701C2F;
      background: #FFF7F9;
      box-shadow: 0 4px 14px rgba(112, 28, 47, 0.08);
    }
    .uc-feat-title { font-weight: 800; font-size: 13.5px; color: #2C1E1E; }
    .uc-feat-desc { font-size: 12px; color: #6B5A5A; margin-top: 4px; line-height: 1.45; }
    .uc-feat-meta { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px; align-items: center; }
    .uc-price-tag { font-size: 11.5px; font-weight: 800; padding: 3px 8px; border-radius: 6px; }
    .uc-price-tag.free { background: #D1FAE5; color: #065F46; }
    .uc-price-tag.paid { background: #FCE7EC; color: #701C2F; }
    .uc-cat-tag { font-size: 10.5px; font-weight: 700; padding: 2px 7px; border-radius: 6px; background: #F3EDE3; color: #6B5A5A; }
    .uc-est-box {
      margin-top: 18px;
      padding: 16px 20px;
      border-radius: 14px;
      background: linear-gradient(135deg, #FFFDF8, #FBF2E0);
      border: 1.5px solid #E5D0A1;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
    }
    .uc-est-amount { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 800; color: #701C2F; }
    .uc-est-disclaimer { font-size: 12px; color: #7A5C22; margin-top: 4px; max-width: 600px; }
    .uc-submit-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
      padding: 20px 24px;
      background: #501320;
      color: #FFFFFF;
      border-radius: 18px;
    }
    .uc-btn-submit {
      background: #D4AF37;
      color: #3D0E18;
      border: none;
      padding: 14px 26px;
      border-radius: 12px;
      font-weight: 800;
      font-size: 14.5px;
      cursor: pointer;
      font-family: inherit;
    }
    .uc-btn-submit:hover { background: #E3C152; }
    .uc-btn-submit:disabled { opacity: 0.5; cursor: not-allowed; }
    .uc-confirm-card {
      background: #FFFFFF;
      border: 2px solid #D4AF37;
      border-radius: 22px;
      padding: 32px;
      box-shadow: 0 14px 36px rgba(80, 19, 32, 0.08);
    }
    .uc-confirm-badge {
      display: inline-block;
      background: #D1FAE5;
      color: #065F46;
      padding: 6px 14px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 800;
      margin-bottom: 12px;
    }
    .uc-confirm-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 22px; }
    .uc-btn-wa-big {
      background: #16A34A; color: #FFFFFF; text-decoration: none; padding: 14px 22px; border-radius: 12px;
      font-weight: 800; font-size: 14px; display: inline-flex; align-items: center; gap: 8px;
    }
    .uc-btn-track-big {
      background: #701C2F; color: #FFFFFF; text-decoration: none; padding: 14px 22px; border-radius: 12px;
      font-weight: 800; font-size: 14px; display: inline-flex; align-items: center; gap: 8px;
    }
    .uc-btn-chat-outline {
      background: #FBF8F1; border: 1.5px solid #701C2F; color: #701C2F; text-decoration: none;
      padding: 13px 18px; border-radius: 12px; font-weight: 700; font-size: 13.5px;
    }
    .uc-sum-grid {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;
      margin-top: 18px; padding: 16px; background: #FBF8F1; border-radius: 14px; border: 1px solid #EAE0D5;
    }
    .uc-sum-item strong { display: block; font-size: 11px; text-transform: uppercase; color: #7A6666; margin-bottom: 3px; }
    .uc-sum-item span { font-size: 13.5px; font-weight: 700; color: #2C1E1E; }
    @media (max-width: 900px) { .user-main-content { padding: 18px 16px 48px; } }
    @media (max-width: 768px) {
      .uc-grid-2 { grid-template-columns: 1fr; }
      .uc-hero { padding: 22px 18px; }
      .uc-card { padding: 18px 16px; }
      .uc-submit-bar { padding: 16px 18px; }
    }
  </style>
</head>
<body class="user-layout">
  <?php include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

  <main class="user-main-content">
    <div class="uc-wrap">
      <section class="uc-hero">
        <span class="uc-hero-badge">LAYANAN EKSKLUSIF • CUSTOM FULL BESPOKE</span>
        <h1>Undangan Digital Custom Full Bespoke</h1>
        <p>
          Wujudkan undangan digital eksklusif yang dirancang khusus dari nol sesuai impian, karakter acara, dan kebutuhan Anda. Tanpa paket kaku — seluruh detail konsep, fitur, dan harga ditetapkan secara transparan melalui konsultasi &amp; penawaran resmi.
        </p>
        <div class="uc-policy-strip">
          <div class="uc-policy-chip">
            <strong>💬 Konsultasi Gratis</strong>
            <?= e($customSettings['consultation_info'] ?? '') ?>
          </div>
          <div class="uc-policy-chip">
            <strong>⏱️ Estimasi Pengerjaan</strong>
            <?= e($customSettings['estimated_work_time'] ?? '') ?>
          </div>
          <div class="uc-policy-chip">
            <strong>💳 Kebijakan Pembayaran</strong>
            <?= e($customSettings['payment_policy'] ?? '') ?>
          </div>
          <div class="uc-policy-chip">
            <strong>🔄 Revisi &amp; Refund Custom</strong>
            <?= e($customSettings['revision_policy'] ?? '') ?>
          </div>
        </div>
      </section>

      <?php if ($confirmedOrder && $confirmedBundle):
        $d = $confirmedBundle['detail'];
        $featSnapNames = array_map(function ($f) { return $f['feature_name'] ?? ($f['name'] ?? ''); }, $confirmedBundle['featureSnapshots'] ?? []);
        $waText = "Halo Admin LilinNawa, saya " . $confirmedOrder['customer_name'] . " baru saja membuat pesanan Undangan Custom Full Bespoke.\n\n"
            . "No. Pesanan: " . $confirmedOrder['order_number'] . "\n"
            . "Jenis Acara: " . $d['event_type'] . (!empty($d['event_type_other']) ? ' (' . $d['event_type_other'] . ')' : '') . "\n"
            . "Nama Acara: " . $d['event_name'] . "\n"
            . "Tanggal Acara: " . ($d['event_date'] ?: '-') . "\n"
            . "Fitur Pilihan: " . (!empty($featSnapNames) ? implode(', ', $featSnapNames) : '-') . "\n\n"
            . "Mohon arahan konsultasi konsep & penawaran harganya. Terima kasih!";
        $waConsultUrl = whatsapp_link($customSettings['official_whatsapp'] ?: ($store['phone_whatsapp'] ?? ''), $waText);
      ?>
        <section class="uc-confirm-card">
          <span class="uc-confirm-badge">✓ STEP 1: PESANAN CUSTOM BERHASIL DIBUAT</span>
          <h2 style="margin:0 0 8px; font-family:'Playfair Display',serif; font-size:26px; color:#501320;">
            Terima Kasih! Pesanan <?= e($confirmedOrder['order_number']) ?> Telah Kami Terima
          </h2>
          <p style="margin:0; font-size:14px; color:#554444; line-height:1.6;">
            Pesanan Custom Anda berstatus <strong>PESANAN BARU</strong> dan <strong>belum memerlukan pembayaran</strong>. Silakan lanjutkan konsultasi bersama tim desainer kami melalui WhatsApp atau Inbox Chat untuk menentukan konsep final serta menerima penawaran harga resmi.
          </p>

          <div class="uc-sum-grid">
            <div class="uc-sum-item">
              <strong>Nomor Pesanan</strong>
              <span style="color:#701C2F;"><?= e($confirmedOrder['order_number']) ?></span>
            </div>
            <div class="uc-sum-item">
              <strong>Layanan</strong>
              <span>Custom Full Bespoke</span>
            </div>
            <div class="uc-sum-item">
              <strong>Jenis &amp; Nama Acara</strong>
              <span><?= e($d['event_type']) ?> — <?= e($d['event_name']) ?></span>
            </div>
            <div class="uc-sum-item">
              <strong>Tanggal Acara</strong>
              <span><?= e($d['event_date'] ?: '-') ?></span>
            </div>
            <div class="uc-sum-item">
              <strong>Fitur Pilihan (<?= count($featSnapNames) ?>)</strong>
              <span><?= e(!empty($featSnapNames) ? implode(', ', $featSnapNames) : '-') ?></span>
            </div>
            <div class="uc-sum-item">
              <strong>Estimasi Awal Fitur (Bukan Harga Final)</strong>
              <span style="color:#8A6B2F;"><?= e(format_rupiah($d['estimated_features_total'] ?? 0)) ?></span>
            </div>
          </div>

          <div class="uc-confirm-actions">
            <a href="<?= e($waConsultUrl) ?>" target="_blank" rel="noopener noreferrer" class="uc-btn-wa-big">
              💬 KONSULTASI MELALUI WHATSAPP
            </a>
            <a href="Status%20&%20TrackingOrder.php?order=<?= urlencode((string)$confirmedOrder['order_number']) ?>" class="uc-btn-track-big">
              📍 LIHAT STATUS PESANAN
            </a>
            <a href="../Communication_U/Inbox%20CS.php" class="uc-btn-chat-outline">
              📩 Buka Inbox Chat Website
            </a>
          </div>
        </section>

      <?php else: ?>
        <?php if ((int)($customSettings['is_open'] ?? 1) !== 1): ?>
          <div class="uc-closed-banner">
            <h3 style="margin:0 0 6px; font-family:'Playfair Display',serif;">⏳ Layanan Custom Full Bespoke Sedang Ditutup Sementara</h3>
            <p style="margin:0; font-size:13.5px; line-height:1.55;">
              Mohon maaf, pemesanan baru untuk Layanan Custom Full Bespoke sedang ditutup sementara karena antrean produksi. Pesanan Anda yang sudah berjalan tetap dapat dipantau di halaman <strong>Status &amp; Tracking Order</strong>. Hubungi WhatsApp resmi kami di <strong><?= e($customSettings['official_whatsapp'] ?? '') ?></strong> untuk jadwal pembukaan slot berikutnya.
            </p>
          </div>
        <?php endif; ?>

        <?php if ($error_msg !== ''): ?>
          <div class="uc-alert-error" id="customFormErrorAlert" role="alert">⚠️ <?= e($error_msg) ?></div>
        <?php endif; ?>

        <?php if (!empty($customSettings['additional_customer_info'])): ?>
          <div style="background:#FFFDF7; border:1px solid #E5D3B3; border-radius:14px; padding:13px 18px; margin-bottom:20px; font-size:13px; color:#5A4322;">
            💡 <strong>Info Layanan Custom:</strong> <?= e($customSettings['additional_customer_info']) ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="Layanan%20Custom.php" enctype="multipart/form-data" id="customBespokeForm">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="order_custom">

          <?php
          foreach (['informasi_pemesan', 'informasi_acara', 'konsep_desain'] as $secKey):
            $secMeta = null;
            foreach ($formSections as $fs) { if ($fs['key'] === $secKey) { $secMeta = $fs; break; } }
            $secQuestions = array_values(array_filter($formQuestions, function ($q) use ($secKey) { return $q['section'] === $secKey; }));
          ?>
            <div class="uc-card">
              <div class="uc-sec-head">
                <h2><?= e($secMeta ? $secMeta['title'] : $secKey) ?></h2>
                <p><?= e($secMeta ? $secMeta['subtitle'] : '') ?></p>
              </div>

              <div class="uc-grid-2">
                <?php if ($secKey === 'informasi_acara'): ?>
                  <div class="uc-field">
                    <label for="eventTypeSelect">Jenis Acara <span style="color:#DC2626;">*</span></label>
                    <select name="event_type" id="eventTypeSelect" required onchange="syncDynamicEventQuestions()">
                      <?php foreach ($eventTypes as $ev): ?>
                        <option value="<?= e($ev) ?>" <?= $selectedEventType === $ev ? 'selected' : '' ?>><?= e($ev) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="uc-field" id="eventTypeOtherWrap" style="display:<?= $selectedEventType === 'Acara Lainnya' ? 'flex' : 'none' ?>;">
                    <label for="eventTypeOtherInput">Sebutkan Jenis Acara Lainnya <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="event_type_other" id="eventTypeOtherInput" value="<?= e((string)($form_data['event_type_other'] ?? '')) ?>" placeholder="Contoh: Reuni Akbar / Launching Produk">
                  </div>
                <?php endif; ?>

                <?php foreach ($secQuestions as $q):
                  $val = get_custom_default_val($q, $form_data, $user_name, $user_phone, $user_email);
                  $isWide = in_array($q['input_type'], ['textarea', 'file', 'checkbox'], true);
                  $isScopeVisible = ($q['event_type_scope'] === 'all' || $q['event_type_scope'] === $selectedEventType);
                  $reqAttr = ($isScopeVisible && (int)$q['is_required'] === 1) ? 'required' : '';
                  $disAttr = $isScopeVisible ? '' : 'disabled';
                  $valStr = is_array($val) ? implode(', ', $val) : (string)$val;
                ?>
                  <div class="uc-field <?= $isWide ? 'full' : '' ?> uc-dyn-q" data-scope="<?= e($q['event_type_scope']) ?>" style="display:<?= $isScopeVisible ? 'flex' : 'none' ?>;">
                    <label for="field_<?= e($q['field_key']) ?>">
                      <?= e($q['label']) ?>
                      <?php if ((int)$q['is_required'] === 1): ?><span style="color:#DC2626;">*</span><?php endif; ?>
                    </label>
                    <?php if ($q['input_type'] === 'textarea'): ?>
                      <textarea id="field_<?= e($q['field_key']) ?>" name="q_<?= e($q['field_key']) ?>" rows="3" placeholder="<?= e($q['placeholder'] ?? '') ?>" data-req="<?= (int)$q['is_required'] ?>" <?= $reqAttr ?> <?= $disAttr ?>><?= e($valStr) ?></textarea>
                    <?php elseif ($q['input_type'] === 'dropdown'): ?>
                      <select id="field_<?= e($q['field_key']) ?>" name="q_<?= e($q['field_key']) ?>" data-req="<?= (int)$q['is_required'] ?>" <?= $reqAttr ?> <?= $disAttr ?>>
                        <option value="">-- Pilih <?= e($q['label']) ?> --</option>
                        <?php foreach ($q['options'] as $opt): ?>
                          <option value="<?= e($opt) ?>" <?= $valStr === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php elseif ($q['input_type'] === 'radio'): ?>
                      <div class="uc-choice-group">
                        <?php foreach ($q['options'] as $rIdx => $opt): ?>
                          <label class="uc-choice-pill">
                            <input type="radio" name="q_<?= e($q['field_key']) ?>" value="<?= e($opt) ?>" <?= $valStr === $opt ? 'checked' : '' ?> data-req="<?= (int)$q['is_required'] ?>" <?= ($rIdx === 0 && $reqAttr !== '') ? 'required' : '' ?> <?= $disAttr ?>>
                            <span><?= e($opt) ?></span>
                          </label>
                        <?php endforeach; ?>
                      </div>
                    <?php elseif ($q['input_type'] === 'checkbox'):
                      $checkedArr = is_array($val) ? array_map('strval', $val) : array_map('trim', explode(',', $valStr));
                    ?>
                      <div class="uc-choice-group">
                        <?php foreach ($q['options'] as $opt): ?>
                          <label class="uc-choice-pill">
                            <input type="checkbox" name="q_<?= e($q['field_key']) ?>[]" value="<?= e($opt) ?>" <?= in_array($opt, $checkedArr, true) ? 'checked' : '' ?> <?= $disAttr ?>>
                            <span><?= e($opt) ?></span>
                          </label>
                        <?php endforeach; ?>
                      </div>
                    <?php elseif ($q['input_type'] === 'file'): ?>
                      <input type="file" id="field_<?= e($q['field_key']) ?>" name="q_<?= e($q['field_key']) ?>" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf" data-req="<?= (int)$q['is_required'] ?>" <?= $reqAttr ?> <?= $disAttr ?>>
                      <small style="color:#7A6666; font-size:11.5px;">Format: JPG, PNG, WEBP, GIF, atau PDF (maks. 5 MB).</small>
                    <?php elseif ($q['input_type'] === 'url'): ?>
                      <input type="text" inputmode="url" id="field_<?= e($q['field_key']) ?>" name="q_<?= e($q['field_key']) ?>" value="<?= e($valStr) ?>" placeholder="<?= e($q['placeholder'] ?: 'https://...') ?>" data-req="<?= (int)$q['is_required'] ?>" <?= $reqAttr ?> <?= $disAttr ?>>
                    <?php else: ?>
                      <input type="<?= e($q['input_type']) ?>" id="field_<?= e($q['field_key']) ?>" name="q_<?= e($q['field_key']) ?>" value="<?= e($valStr) ?>" placeholder="<?= e($q['placeholder'] ?? '') ?>" data-req="<?= (int)$q['is_required'] ?>" <?= $reqAttr ?> <?= $disAttr ?>>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>

          <!-- BAGIAN 4: PILIHAN FITUR CUSTOM DINAMIS -->
          <div class="uc-card">
            <div class="uc-sec-head">
              <h2>Bagian 4 — Pilihan Fitur Undangan Custom</h2>
              <p>Pilih fitur yang Anda inginkan. Seluruh fitur di bawah ini dikelola langsung oleh Admin LilinNawa dan sudah didukung secara teknis.</p>
            </div>

            <div class="uc-feature-grid">
              <?php foreach ($catalogFeatures as $feat):
                $effPrice = ((int)$feat['is_free'] === 1) ? 0 : (float)($feat['additional_price'] ?? 0);
                $isChecked = ((int)$feat['is_required'] === 1) || in_array((string)$feat['id'], $rawSelectedFeatIds, true);
              ?>
                <label class="uc-feat-card <?= $isChecked ? 'selected' : '' ?>" data-feat-card>
                  <input
                    type="checkbox"
                    name="feature_ids[]"
                    value="<?= (int)$feat['id'] ?>"
                    data-price="<?= e((string)$effPrice) ?>"
                    data-name="<?= e($feat['name']) ?>"
                    data-required="<?= (int)$feat['is_required'] === 1 ? '1' : '0' ?>"
                    <?= $isChecked ? 'checked' : '' ?>
                    <?= (int)$feat['is_required'] === 1 ? 'onclick="return false;"' : '' ?>
                    onchange="recalcFeatureEstimate()"
                    style="margin-top:3px; accent-color:#701C2F; width:17px; height:17px;"
                  >
                  <div style="flex:1;">
                    <div class="uc-feat-title"><?= e($feat['icon'] ?? '✨') ?> <?= e($feat['name']) ?></div>
                    <div class="uc-feat-desc"><?= e($feat['description'] ?? '') ?></div>
                    <div class="uc-feat-meta">
                      <span class="uc-price-tag <?= $effPrice <= 0 ? 'free' : 'paid' ?>">
                        <?= $effPrice <= 0 ? 'Gratis' : '+ ' . e(format_rupiah($effPrice)) ?>
                      </span>
                      <span class="uc-cat-tag"><?= e($feat['category'] ?? 'Umum') ?></span>
                      <?php if ((int)$feat['is_required'] === 1): ?>
                        <span class="uc-cat-tag" style="background:#701C2F; color:#FFF;">Wajib / Bawaan</span>
                      <?php endif; ?>
                    </div>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>

            <div class="uc-field" style="margin-top:16px;">
              <label for="otherFeaturesInput">Permintaan Fitur Khusus Lainnya (Opsional — akan didiskusikan saat konsultasi)</label>
              <input type="text" id="otherFeaturesInput" name="other_features" value="<?= e((string)($form_data['other_features'] ?? '')) ?>" placeholder="Contoh: Embed video prewedding Vimeo, jadwal shuttle bus tamu, dsb.">
            </div>

            <div class="uc-est-box">
              <div>
                <div style="font-size:12.5px; font-weight:800; color:#501320;">
                  Ringkasan Fitur Terpilih: <span id="selectedFeatCount">0</span> fitur
                </div>
                <div id="selectedFeatList" style="font-size:12px; color:#6B5A5A; margin-top:3px;">Belum ada fitur dipilih</div>
                <div class="uc-est-disclaimer">
                  ⚠️ <strong>Penting:</strong> Angka di samping hanya <strong>estimasi awal tambahan fitur</strong>, <strong>BUKAN harga final</strong>. Harga final keseluruhan desain Custom Full Bespoke akan ditetapkan melalui penawaran resmi Admin setelah konsultasi.
                </div>
              </div>
              <div style="text-align:right;">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#7A5C22;">Estimasi Awal Fitur</div>
                <div class="uc-est-amount" id="estimatedFeaturesTotal">Rp 0</div>
              </div>
            </div>
          </div>

          <!-- Sections 5 & 6 -->
          <?php
          foreach (['referensi_moodboard', 'catatan_khusus'] as $secKey):
            $secMeta = null;
            foreach ($formSections as $fs) { if ($fs['key'] === $secKey) { $secMeta = $fs; break; } }
            $secQuestions = array_values(array_filter($formQuestions, function ($q) use ($secKey) { return $q['section'] === $secKey; }));
            if (empty($secQuestions)) continue;
          ?>
            <div class="uc-card">
              <div class="uc-sec-head">
                <h2><?= e($secMeta ? $secMeta['title'] : $secKey) ?></h2>
                <p><?= e($secMeta ? $secMeta['subtitle'] : '') ?></p>
              </div>
              <div class="uc-grid-2">
                <?php foreach ($secQuestions as $q):
                  $val = get_custom_default_val($q, $form_data, $user_name, $user_phone, $user_email);
                  $isWide = in_array($q['input_type'], ['textarea', 'file', 'checkbox'], true) || $secKey === 'catatan_khusus';
                  $isScopeVisible = ($q['event_type_scope'] === 'all' || $q['event_type_scope'] === $selectedEventType);
                  $reqAttr = ($isScopeVisible && (int)$q['is_required'] === 1) ? 'required' : '';
                  $disAttr = $isScopeVisible ? '' : 'disabled';
                  $valStr = is_array($val) ? implode(', ', $val) : (string)$val;
                ?>
                  <div class="uc-field <?= $isWide ? 'full' : '' ?> uc-dyn-q" data-scope="<?= e($q['event_type_scope']) ?>" style="display:<?= $isScopeVisible ? 'flex' : 'none' ?>;">
                    <label for="field_<?= e($q['field_key']) ?>">
                      <?= e($q['label']) ?>
                      <?php if ((int)$q['is_required'] === 1): ?><span style="color:#DC2626;">*</span><?php endif; ?>
                    </label>
                    <?php if ($q['input_type'] === 'textarea'): ?>
                      <textarea id="field_<?= e($q['field_key']) ?>" name="q_<?= e($q['field_key']) ?>" rows="3" placeholder="<?= e($q['placeholder'] ?? '') ?>" data-req="<?= (int)$q['is_required'] ?>" <?= $reqAttr ?> <?= $disAttr ?>><?= e($valStr) ?></textarea>
                    <?php elseif ($q['input_type'] === 'dropdown'): ?>
                      <select id="field_<?= e($q['field_key']) ?>" name="q_<?= e($q['field_key']) ?>" data-req="<?= (int)$q['is_required'] ?>" <?= $reqAttr ?> <?= $disAttr ?>>
                        <option value="">-- Pilih <?= e($q['label']) ?> --</option>
                        <?php foreach ($q['options'] as $opt): ?>
                          <option value="<?= e($opt) ?>" <?= $valStr === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php elseif ($q['input_type'] === 'radio'): ?>
                      <div class="uc-choice-group">
                        <?php foreach ($q['options'] as $rIdx => $opt): ?>
                          <label class="uc-choice-pill">
                            <input type="radio" name="q_<?= e($q['field_key']) ?>" value="<?= e($opt) ?>" <?= $valStr === $opt ? 'checked' : '' ?> data-req="<?= (int)$q['is_required'] ?>" <?= ($rIdx === 0 && $reqAttr !== '') ? 'required' : '' ?> <?= $disAttr ?>>
                            <span><?= e($opt) ?></span>
                          </label>
                        <?php endforeach; ?>
                      </div>
                    <?php elseif ($q['input_type'] === 'checkbox'):
                      $checkedArr = is_array($val) ? array_map('strval', $val) : array_map('trim', explode(',', $valStr));
                    ?>
                      <div class="uc-choice-group">
                        <?php foreach ($q['options'] as $opt): ?>
                          <label class="uc-choice-pill">
                            <input type="checkbox" name="q_<?= e($q['field_key']) ?>[]" value="<?= e($opt) ?>" <?= in_array($opt, $checkedArr, true) ? 'checked' : '' ?> <?= $disAttr ?>>
                            <span><?= e($opt) ?></span>
                          </label>
                        <?php endforeach; ?>
                      </div>
                    <?php elseif ($q['input_type'] === 'file'): ?>
                      <input type="file" id="field_<?= e($q['field_key']) ?>" name="q_<?= e($q['field_key']) ?>" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf" data-req="<?= (int)$q['is_required'] ?>" <?= $reqAttr ?> <?= $disAttr ?>>
                      <small style="color:#7A6666; font-size:11.5px;">Format: JPG, PNG, WEBP, GIF, atau PDF (maks. 5 MB).</small>
                    <?php elseif ($q['input_type'] === 'url'): ?>
                      <input type="text" inputmode="url" id="field_<?= e($q['field_key']) ?>" name="q_<?= e($q['field_key']) ?>" value="<?= e($valStr) ?>" placeholder="<?= e($q['placeholder'] ?: 'https://...') ?>" data-req="<?= (int)$q['is_required'] ?>" <?= $reqAttr ?> <?= $disAttr ?>>
                    <?php else: ?>
                      <input type="<?= e($q['input_type']) ?>" id="field_<?= e($q['field_key']) ?>" name="q_<?= e($q['field_key']) ?>" value="<?= e($valStr) ?>" placeholder="<?= e($q['placeholder'] ?? '') ?>" data-req="<?= (int)$q['is_required'] ?>" <?= $reqAttr ?> <?= $disAttr ?>>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>

          <div class="uc-submit-bar">
            <div>
              <div style="font-weight:800; font-size:15px; color:#F5D98B;">Belum Perlu Membayar Sekarang</div>
              <div style="font-size:12.5px; color:rgba(255,255,255,0.88); margin-top:3px;">
                Setelah klik tombol kirim, Anda akan diarahkan ke halaman konfirmasi untuk mulai konsultasi bersama desainer LilinNawa.
              </div>
            </div>
            <button type="submit" class="uc-btn-submit" <?= (int)($customSettings['is_open'] ?? 1) !== 1 ? 'disabled' : '' ?>>
              ✨ Ajukan Pesanan Custom &amp; Mulai Konsultasi &rarr;
            </button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </main>

  <script>
    function syncDynamicEventQuestions() {
      var sel = document.getElementById('eventTypeSelect');
      if (!sel) return;
      var chosen = sel.value;
      var otherWrap = document.getElementById('eventTypeOtherWrap');
      var otherInp = document.getElementById('eventTypeOtherInput');
      if (otherWrap && otherInp) {
        var isOther = chosen === 'Acara Lainnya';
        otherWrap.style.display = isOther ? 'flex' : 'none';
        otherInp.required = isOther;
      }

      document.querySelectorAll('.uc-dyn-q').forEach(function(wrap) {
        var scope = wrap.getAttribute('data-scope') || 'all';
        var visible = (scope === 'all' || scope === chosen);
        wrap.style.display = visible ? 'flex' : 'none';
        var radios = wrap.querySelectorAll('input[type="radio"]');
        wrap.querySelectorAll('input, select, textarea').forEach(function(inp) {
          inp.disabled = !visible;
          var shouldReq = inp.getAttribute('data-req') === '1';
          if (inp.type === 'radio') {
            inp.required = visible && shouldReq && radios[0] === inp;
          } else if (inp.type !== 'checkbox') {
            inp.required = visible && shouldReq;
          }
        });
      });
    }

    function recalcFeatureEstimate() {
      var total = 0;
      var names = [];
      document.querySelectorAll('input[name="feature_ids[]"]').forEach(function(cb) {
        if (cb.getAttribute('data-required') === '1') {
          cb.checked = true;
        }
        var card = cb.closest('[data-feat-card]');
        if (cb.checked) {
          total += Number(cb.getAttribute('data-price') || 0);
          names.push(cb.getAttribute('data-name') || '');
          if (card) card.classList.add('selected');
        } else {
          if (card) card.classList.remove('selected');
        }
      });
      var countEl = document.getElementById('selectedFeatCount');
      var listEl = document.getElementById('selectedFeatList');
      var totalEl = document.getElementById('estimatedFeaturesTotal');
      if (countEl) countEl.textContent = String(names.length);
      if (listEl) listEl.textContent = names.length > 0 ? names.join(' • ') : 'Belum ada fitur dipilih';
      if (totalEl) totalEl.textContent = 'Rp ' + Math.round(total).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    document.addEventListener('DOMContentLoaded', function() {
      syncDynamicEventQuestions();
      recalcFeatureEstimate();

      var errEl = document.getElementById('customFormErrorAlert');
      if (errEl && typeof errEl.scrollIntoView === 'function') {
        errEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }

      var form = document.getElementById('customBespokeForm');
      if (form) {
        form.addEventListener('submit', function() {
          syncDynamicEventQuestions();
          var btn = form.querySelector('.uc-btn-submit');
          if (btn && !btn.disabled) {
            btn.disabled = true;
            btn.textContent = '⏳ Menyimpan Pesanan Custom...';
          }
        });
      }
    });
  </script>
</body>
</html>
