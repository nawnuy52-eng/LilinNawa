<?php
/**
 * Admin Layanan Custom Full Bespoke — LilinNawa Digital Invitation (PHP Native + MySQL)
 * Complete 9-step locked workflow, dynamic form questions CRUD, custom catalog features CRUD,
 * custom service settings, and custom refund evaluation workbench.
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

$current_admin = require_admin();
$current_page = 'Layanan Custom.php';
$store = get_store_settings();
$alert = '';
$alert_type = 'success';

$event_types = [
    'Pernikahan',
    'Lamaran / Tunangan',
    'Khitanan',
    'Ulang Tahun',
    'Aqiqah',
    'Wisuda',
    'Syukuran / Pengajian',
    'Corporate / Gathering',
    'Lainnya',
];

$form_sections = [
    ['key' => 'informasi_pemesan', 'title' => 'Bagian 1: Informasi Pemesan'],
    ['key' => 'informasi_acara', 'title' => 'Bagian 2: Informasi Acara'],
    ['key' => 'konsep_desain', 'title' => 'Bagian 3: Konsep Desain'],
    ['key' => 'referensi_moodboard', 'title' => 'Bagian 5: Referensi & Moodboard'],
    ['key' => 'catatan_khusus', 'title' => 'Bagian 6: Catatan Khusus'],
];

$allowedPreviewMimes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
];

function parse_options_input(string $raw): string {
    $parts = preg_split('/[\r\n,]+/', $raw);
    $clean = [];
    foreach ($parts as $p) {
        $t = trim($p);
        if ($t !== '') $clean[] = $t;
    }
    return json_encode(array_values(array_unique($clean)), JSON_UNESCAPED_UNICODE);
}

function record_custom_step_ts(array $existingTs, int $step): string {
    $existingTs[(string)$step] = date('Y-m-d H:i:s');
    return json_encode($existingTs, JSON_UNESCAPED_UNICODE);
}

$active_view = (string)($_GET['view'] ?? ($_POST['view'] ?? 'orders'));
$settings_tab = (string)($_GET['tab'] ?? ($_POST['settings_tab'] ?? 'form'));
$detail_order_id = (int)($_GET['detail'] ?? ($_POST['order_id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_die();
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'toggle_operational') {
            $cur = get_custom_service_settings();
            $next = ((int)$cur['is_open'] === 1) ? 0 : 1;
            $pdo->prepare('UPDATE custom_service_settings SET is_open = ?, updated_at = NOW() WHERE id = ?')->execute([$next, (int)$cur['id']]);
            $alert = 'Status Layanan Custom diubah menjadi ' . ($next === 1 ? 'AKTIF (BUKA)' : 'TUTUP SEMENTARA') . '.';
        } elseif ($action === 'custom_update_service_settings') {
            $active_view = 'settings';
            $settings_tab = 'service';
            $cur = get_custom_service_settings();
            $isOpen = (int)($_POST['is_open'] ?? 1) === 1 ? 1 : 0;
            $wa = trim((string)($_POST['official_whatsapp'] ?? '081252200386'));
            $est = trim((string)($_POST['estimated_work_time'] ?? ''));
            $cInfo = trim((string)($_POST['consultation_info'] ?? ''));
            $payPol = trim((string)($_POST['payment_policy'] ?? ''));
            $revPol = trim((string)($_POST['revision_policy'] ?? ''));
            $refPol = trim((string)($_POST['refund_policy'] ?? ''));
            $addInfo = trim((string)($_POST['additional_customer_info'] ?? ''));

            $pdo->prepare(
                'UPDATE custom_service_settings
                 SET is_open = ?, official_whatsapp = ?, estimated_work_time = ?, consultation_info = ?,
                     payment_policy = ?, revision_policy = ?, refund_policy = ?, additional_customer_info = ?, updated_at = NOW()
                 WHERE id = ?'
            )->execute([$isOpen, $wa, $est, $cInfo, $payPol, $revPol, $refPol, $addInfo, (int)$cur['id']]);
            $alert = 'Pengaturan umum Layanan Custom berhasil disimpan.';
        } elseif ($action === 'custom_add_question') {
            $active_view = 'settings';
            $settings_tab = 'form';
            $label = trim((string)($_POST['label'] ?? ''));
            $section = (string)($_POST['section'] ?? 'informasi_acara');
            $scope = trim((string)($_POST['event_type_scope'] ?? 'all'));
            $inputType = (string)($_POST['input_type'] ?? 'text');
            $placeholder = trim((string)($_POST['placeholder'] ?? ''));
            $optionsJson = parse_options_input((string)($_POST['options_text'] ?? ''));
            $isReq = isset($_POST['is_required']) ? 1 : 0;
            $isAct = isset($_POST['is_active']) ? 1 : 0;

            if ($label === '') {
                throw new RuntimeException('Label pertanyaan wajib diisi.');
            }
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $label));
            $fieldKey = 'q_' . trim($slug, '_') . '_' . substr(bin2hex(random_bytes(3)), 0, 6);
            $maxOrder = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM custom_form_questions')->fetchColumn();

            $pdo->prepare(
                'INSERT INTO custom_form_questions
                 (section, event_type_scope, field_key, label, input_type, placeholder, options_json, is_required, is_active, is_system, sort_order, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, NOW())'
            )->execute([$section, $scope, $fieldKey, $label, $inputType, $placeholder, $optionsJson, $isReq, $isAct, $maxOrder + 10]);
            $alert = 'Pertanyaan formulir "' . $label . '" berhasil ditambahkan.';
        } elseif ($action === 'custom_edit_question') {
            $active_view = 'settings';
            $settings_tab = 'form';
            $qid = (int)($_POST['question_id'] ?? 0);
            $label = trim((string)($_POST['label'] ?? ''));
            $section = (string)($_POST['section'] ?? 'informasi_acara');
            $scope = trim((string)($_POST['event_type_scope'] ?? 'all'));
            $inputType = (string)($_POST['input_type'] ?? 'text');
            $placeholder = trim((string)($_POST['placeholder'] ?? ''));
            $sortOrder = (int)($_POST['sort_order'] ?? 10);
            $optionsJson = parse_options_input((string)($_POST['options_text'] ?? ''));
            $isReq = isset($_POST['is_required']) ? 1 : 0;
            $isAct = isset($_POST['is_active']) ? 1 : 0;

            if ($qid > 0 && $label !== '') {
                $pdo->prepare(
                    'UPDATE custom_form_questions
                     SET label = ?, section = ?, event_type_scope = ?, input_type = ?, placeholder = ?,
                         options_json = ?, sort_order = ?, is_required = ?, is_active = ?, updated_at = NOW()
                     WHERE id = ?'
                )->execute([$label, $section, $scope, $inputType, $placeholder, $optionsJson, $sortOrder, $isReq, $isAct, $qid]);
                $alert = 'Pertanyaan formulir berhasil diperbarui.';
            }
        } elseif ($action === 'custom_toggle_question') {
            $active_view = 'settings';
            $settings_tab = 'form';
            $qid = (int)($_POST['question_id'] ?? 0);
            if ($qid > 0) {
                $pdo->prepare('UPDATE custom_form_questions SET is_active = IF(is_active = 1, 0, 1), updated_at = NOW() WHERE id = ?')->execute([$qid]);
                $alert = 'Status aktif pertanyaan berhasil diubah.';
            }
        } elseif ($action === 'custom_move_question') {
            $active_view = 'settings';
            $settings_tab = 'form';
            $qid = (int)($_POST['question_id'] ?? 0);
            $dir = (string)($_POST['direction'] ?? 'up');
            $delta = ($dir === 'up') ? -15 : 15;
            if ($qid > 0) {
                $pdo->prepare('UPDATE custom_form_questions SET sort_order = GREATEST(0, sort_order + ?), updated_at = NOW() WHERE id = ?')->execute([$delta, $qid]);
                $alert = 'Urutan pertanyaan diperbarui.';
            }
        } elseif ($action === 'custom_delete_question') {
            $active_view = 'settings';
            $settings_tab = 'form';
            $qid = (int)($_POST['question_id'] ?? 0);
            if ($qid > 0) {
                $pdo->prepare('DELETE FROM custom_form_questions WHERE id = ? AND is_system = 0')->execute([$qid]);
                $alert = 'Pertanyaan non-sistem berhasil dihapus.';
            }
        } elseif ($action === 'custom_add_feature') {
            $active_view = 'settings';
            $settings_tab = 'features';
            $name = trim((string)($_POST['name'] ?? ''));
            $category = trim((string)($_POST['category'] ?? 'Interaksi & Tamu'));
            $icon = trim((string)($_POST['icon'] ?? '✨')) ?: '✨';
            $isFree = isset($_POST['is_free']) ? 1 : 0;
            $price = $isFree ? 0 : max(0, (int)($_POST['additional_price'] ?? 0));
            $isSupported = (int)($_POST['is_supported'] ?? 1) === 1 ? 1 : 0;
            $desc = trim((string)($_POST['description'] ?? ''));
            $impl = trim((string)($_POST['implementation_note'] ?? ''));
            $isReq = isset($_POST['is_required']) ? 1 : 0;
            $isSel = isset($_POST['is_selectable']) ? 1 : 0;
            $isAct = isset($_POST['is_active']) ? 1 : 0;

            if ($name === '') {
                throw new RuntimeException('Nama fitur wajib diisi.');
            }
            $code = 'cf_' . trim(strtolower(preg_replace('/[^a-z0-9]+/i', '_', $name)), '_') . '_' . substr(bin2hex(random_bytes(2)), 0, 4);
            $maxOrder = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM custom_catalog_features')->fetchColumn();

            $pdo->prepare(
                'INSERT INTO custom_catalog_features
                 (code, name, description, icon, category, additional_price, is_free, is_required, is_selectable, is_supported, implementation_note, is_active, sort_order, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            )->execute([$code, $name, $desc, $icon, $category, $price, $isFree, $isReq, $isSel, $isSupported, $impl, $isAct, $maxOrder + 10]);
            $alert = 'Fitur Custom "' . $name . '" berhasil ditambahkan.';
        } elseif ($action === 'custom_edit_feature') {
            $active_view = 'settings';
            $settings_tab = 'features';
            $fid = (int)($_POST['feature_id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $category = trim((string)($_POST['category'] ?? 'Interaksi & Tamu'));
            $icon = trim((string)($_POST['icon'] ?? '✨')) ?: '✨';
            $isFree = isset($_POST['is_free']) ? 1 : 0;
            $price = $isFree ? 0 : max(0, (int)($_POST['additional_price'] ?? 0));
            $isSupported = (int)($_POST['is_supported'] ?? 1) === 1 ? 1 : 0;
            $sortOrder = (int)($_POST['sort_order'] ?? 10);
            $desc = trim((string)($_POST['description'] ?? ''));
            $impl = trim((string)($_POST['implementation_note'] ?? ''));
            $isReq = isset($_POST['is_required']) ? 1 : 0;
            $isSel = isset($_POST['is_selectable']) ? 1 : 0;
            $isAct = isset($_POST['is_active']) ? 1 : 0;

            if ($fid > 0 && $name !== '') {
                $pdo->prepare(
                    'UPDATE custom_catalog_features
                     SET name = ?, category = ?, icon = ?, additional_price = ?, is_free = ?,
                         is_supported = ?, sort_order = ?, description = ?, implementation_note = ?,
                         is_required = ?, is_selectable = ?, is_active = ?, updated_at = NOW()
                     WHERE id = ?'
                )->execute([$name, $category, $icon, $price, $isFree, $isSupported, $sortOrder, $desc, $impl, $isReq, $isSel, $isAct, $fid]);
                $alert = 'Fitur Custom berhasil diperbarui.';
            }
        } elseif ($action === 'custom_toggle_feature') {
            $active_view = 'settings';
            $settings_tab = 'features';
            $fid = (int)($_POST['feature_id'] ?? 0);
            if ($fid > 0) {
                $pdo->prepare('UPDATE custom_catalog_features SET is_active = IF(is_active = 1, 0, 1), updated_at = NOW() WHERE id = ?')->execute([$fid]);
                $alert = 'Status fitur Custom berhasil diubah.';
            }
        } elseif ($action === 'custom_delete_feature') {
            $active_view = 'settings';
            $settings_tab = 'features';
            $fid = (int)($_POST['feature_id'] ?? 0);
            if ($fid > 0) {
                $pdo->prepare('DELETE FROM custom_catalog_features WHERE id = ?')->execute([$fid]);
                $alert = 'Fitur Custom berhasil dihapus dari katalog.';
            }
        } elseif ($action === 'custom_update_consultation') {
            $oid = (int)($_POST['order_id'] ?? 0);
            $detail_order_id = $oid;
            $ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND type = 'custom' LIMIT 1");
            $ord->execute([$oid]);
            $order = $ord->fetch();
            if (!$order) throw new RuntimeException('Pesanan Custom tidak ditemukan.');
            $bundle = build_custom_order_bundle($order);
            if (!$bundle || !$bundle['stepStates'][2]['canAdminAct']) {
                throw new RuntimeException('Step 2 (Konsultasi) sudah terkunci dan tidak dapat diubah lagi.');
            }
            $cStatus = (string)($_POST['consultation_status'] ?? 'konsultasi_berlangsung');
            if (!in_array($cStatus, ['pesanan_baru','belum_konsultasi','konsultasi_berlangsung','konsultasi_selesai'], true)) {
                $cStatus = 'konsultasi_berlangsung';
            }
            $cNotes = trim((string)($_POST['consultation_notes'] ?? ''));
            $tsJson = $bundle['detail']['step_timestamps_json'] ?? '{}';
            $tsArr = json_decode((string)$tsJson, true) ?: [];
            $nextStep = ($cStatus === 'konsultasi_selesai') ? 3 : 2;
            if ($cStatus === 'konsultasi_selesai') {
                $tsJson = record_custom_step_ts($tsArr, 2);
            }

            $pdo->beginTransaction();
            $pdo->prepare(
                'UPDATE custom_order_details
                 SET consultation_status = ?, consultation_notes = ?, custom_step = GREATEST(custom_step, ?),
                     custom_substatus = ?, step_timestamps_json = ?, updated_at = NOW()
                 WHERE order_id = ?'
            )->execute([$cStatus, $cNotes, $nextStep, $cStatus === 'konsultasi_selesai' ? 'siap_penawaran' : $cStatus, $tsJson, $oid]);

            $pdo->prepare("UPDATE orders SET status = 'konsultasi', step_index = 1, updated_at = NOW() WHERE id = ?")->execute([$oid]);
            add_custom_status_log($oid, 2, 'Konsultasi: ' . str_replace('_', ' ', $cStatus), 'admin', $cNotes ?: 'Status konsultasi diperbarui oleh Admin.');

            if (!empty($_POST['send_to_chat']) && $cNotes !== '') {
                $roomId = normalize_phone_room_id($order['customer_phone']);
                $pdo->prepare(
                    "INSERT INTO inbox_messages (room_id, sender_role, sender_name, sender_phone, order_number, message, is_admin, is_read, created_at)
                     VALUES (?, 'admin', ?, ?, ?, ?, 1, 0, NOW())"
                )->execute([$roomId, $current_admin['name'], $order['customer_phone'], $order['order_number'], '[Catatan Konsultasi ' . $order['order_number'] . '] ' . $cNotes]);
            }

            if (!empty($order['user_id'])) {
                create_notification(
                    'customer',
                    (int)$order['user_id'],
                    'custom',
                    'Update Konsultasi ' . $order['order_number'],
                    $cStatus === 'konsultasi_selesai'
                        ? 'Konsultasi selesai! Admin segera mengirimkan Penawaran Harga resmi untuk pesanan Anda.'
                        : ('Status konsultasi diperbarui: ' . str_replace('_', ' ', $cStatus)),
                    '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode((string)$order['order_number']),
                    $oid
                );
            }
            $pdo->commit();
            $alert = $cStatus === 'konsultasi_selesai'
                ? 'Step 2 Konsultasi selesai & terkunci. Step 3 (Penawaran Harga) kini aktif!'
                : 'Status konsultasi berhasil diperbarui.';
        } elseif ($action === 'custom_send_offer') {
            $oid = (int)($_POST['order_id'] ?? 0);
            $detail_order_id = $oid;
            $ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND type = 'custom' LIMIT 1");
            $ord->execute([$oid]);
            $order = $ord->fetch();
            if (!$order) throw new RuntimeException('Pesanan Custom tidak ditemukan.');
            $bundle = build_custom_order_bundle($order);
            if (!$bundle || !$bundle['stepStates'][3]['canAdminAct']) {
                throw new RuntimeException('Step 3 (Penawaran Harga) terkunci: tunggu keputusan pelanggan atau selesaikan Step 2.');
            }

            $base = max(0, (int)($_POST['base_design_price'] ?? 0));
            $extra = max(0, (int)($_POST['additional_features_price'] ?? 0));
            $other = max(0, (int)($_POST['other_fee'] ?? 0));
            $disc = max(0, (int)($_POST['discount_amount'] ?? 0));
            $total = max(0, $base + $extra + $other - $disc);
            if ($total <= 0) throw new RuntimeException('Total penawaran harus lebih besar dari Rp 0.');

            $estDur = trim((string)($_POST['estimated_duration'] ?? '3 - 5 Hari Kerja'));
            $maxRev = max(0, min(20, (int)($_POST['max_revisions'] ?? 2)));
            $fac = trim((string)($_POST['agreed_facilities'] ?? ''));
            $revTerms = trim((string)($_POST['revision_terms'] ?? ''));
            $notes = trim((string)($_POST['admin_notes'] ?? ''));
            $nextVer = count($bundle['offers']) + 1;

            $pdo->beginTransaction();
            $pdo->prepare("UPDATE custom_offers SET status = 'digantikan' WHERE order_id = ? AND status IN ('dikirim','revisi_diminta')")->execute([$oid]);
            $pdo->prepare(
                "INSERT INTO custom_offers
                 (order_id, version, base_design_price, additional_features_price, other_fee, discount_amount, total_price,
                  estimated_duration, max_revisions, revision_terms, agreed_facilities, admin_notes, status, sent_at, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'dikirim', NOW(), NOW())"
            )->execute([$oid, $nextVer, $base, $extra, $other, $disc, $total, $estDur, $maxRev, $revTerms, $fac, $notes]);

            $pdo->prepare(
                "UPDATE custom_order_details SET custom_step = GREATEST(custom_step, 3), custom_substatus = 'menunggu_persetujuan_penawaran', updated_at = NOW() WHERE order_id = ?"
            )->execute([$oid]);
            add_custom_status_log($oid, 3, 'Penawaran Harga v' . $nextVer . ' Dikirim', 'admin', 'Total penawaran ' . format_rupiah($total) . ' (Full Payment 100%, ' . $maxRev . 'x revisi).');

            if (!empty($order['user_id'])) {
                create_notification(
                    'customer',
                    (int)$order['user_id'],
                    'custom',
                    'Penawaran Harga v' . $nextVer . ' — ' . $order['order_number'],
                    'Admin telah mengirim penawaran resmi sebesar ' . format_rupiah($total) . '. Silakan tinjau & setujui di halaman Tracking Order.',
                    '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode((string)$order['order_number']),
                    $oid
                );
            }
            $pdo->commit();
            $alert = 'Penawaran Harga v' . $nextVer . ' (' . format_rupiah($total) . ') berhasil dikirim ke pelanggan.';
        } elseif ($action === 'custom_verify_payment') {
            $oid = (int)($_POST['order_id'] ?? 0);
            $detail_order_id = $oid;
            $ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND type = 'custom' LIMIT 1");
            $ord->execute([$oid]);
            $order = $ord->fetch();
            if (!$order) throw new RuntimeException('Pesanan Custom tidak ditemukan.');
            $bundle = build_custom_order_bundle($order);
            if (!$bundle || !$bundle['stepStates'][4]['canAdminAct']) {
                throw new RuntimeException('Step 4 (Verifikasi Pembayaran) terkunci.');
            }

            $decision = ((string)($_POST['payment_decision'] ?? '') === 'lunas') ? 'lunas' : 'ditolak';
            $rejReason = trim((string)($_POST['payment_rejected_reason'] ?? ''));
            $tsArr = $bundle['detail']['step_timestamps'] ?: [];

            $pdo->beginTransaction();
            if ($decision === 'lunas') {
                $tsJson = record_custom_step_ts($tsArr, 4);
                $agreedTotal = (int)($bundle['approvedOffer']['total_price'] ?? $order['total_price']);
                $pdo->prepare(
                    "UPDATE custom_order_details
                     SET custom_payment_status = 'lunas', payment_verified_at = NOW(), payment_verified_by = ?,
                         payment_rejected_reason = NULL, custom_step = GREATEST(custom_step, 5),
                         custom_substatus = 'siap_pengerjaan', step_timestamps_json = ?, updated_at = NOW()
                     WHERE order_id = ?"
                )->execute([(int)$current_admin['id'], $tsJson, $oid]);

                $pdo->prepare(
                    "UPDATE orders SET payment_status = 'lunas', total_price = ?, status = 'data_terkirim', step_index = 2, updated_at = NOW() WHERE id = ?"
                )->execute([$agreedTotal, $oid]);

                $pdo->prepare(
                    "UPDATE invoices SET subtotal = ?, total_amount = ?, payment_status = 'lunas', paid_at = NOW() WHERE order_id = ?"
                )->execute([$agreedTotal, $agreedTotal, $oid]);

                add_custom_status_log($oid, 4, 'Full Payment Lunas Terverifikasi', 'admin', 'Pembayaran lunas sebesar ' . format_rupiah($agreedTotal) . ' diverifikasi Admin.');
                if (!empty($order['user_id'])) {
                    create_notification(
                        'customer',
                        (int)$order['user_id'],
                        'payment',
                        'Pembayaran Custom Lunas — ' . $order['order_number'],
                        'Full Payment sebesar ' . format_rupiah($agreedTotal) . ' telah terverifikasi! Tim desainer segera memulai pengerjaan.',
                        '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode((string)$order['order_number']),
                        $oid
                    );
                }
                $alert = 'Pembayaran Full Payment diverifikasi LUNAS & Step 4 terkunci. Step 5 (Mulai Pengerjaan) aktif!';
            } else {
                $pdo->prepare(
                    "UPDATE custom_order_details
                     SET custom_payment_status = 'ditolak', payment_rejected_reason = ?, updated_at = NOW()
                     WHERE order_id = ?"
                )->execute([$rejReason ?: 'Bukti pembayaran belum sesuai. Silakan kirim ulang.', $oid]);
                add_custom_status_log($oid, 4, 'Konfirmasi Pembayaran Ditolak', 'admin', $rejReason ?: 'Bukti pembayaran ditolak Admin.');
                if (!empty($order['user_id'])) {
                    create_notification(
                        'customer',
                        (int)$order['user_id'],
                        'payment',
                        'Konfirmasi Pembayaran Perlu Perbaikan — ' . $order['order_number'],
                        'Admin menolak konfirmasi pembayaran: ' . ($rejReason ?: 'Nominal/referensi belum sesuai.') . ' Silakan kirim ulang.',
                        '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode((string)$order['order_number']),
                        $oid
                    );
                }
                $alert = 'Konfirmasi pembayaran ditolak. Pelanggan dapat mengirim ulang bukti pembayaran.';
            }
            $pdo->commit();
        } elseif ($action === 'custom_start_work') {
            $oid = (int)($_POST['order_id'] ?? 0);
            $detail_order_id = $oid;
            $ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND type = 'custom' LIMIT 1");
            $ord->execute([$oid]);
            $order = $ord->fetch();
            if (!$order) throw new RuntimeException('Pesanan Custom tidak ditemukan.');
            $bundle = build_custom_order_bundle($order);
            if (!$bundle || !$bundle['stepStates'][5]['canAdminAct']) {
                throw new RuntimeException('Step 5 (Mulai Pengerjaan) terkunci.');
            }
            $tsJson = record_custom_step_ts($bundle['detail']['step_timestamps'] ?: [], 5);

            $pdo->beginTransaction();
            $pdo->prepare(
                "UPDATE custom_order_details
                 SET work_started_at = NOW(), work_started_by = ?, custom_step = GREATEST(custom_step, 6),
                     custom_substatus = 'sedang_dikerjakan', step_timestamps_json = ?, updated_at = NOW()
                 WHERE order_id = ?"
            )->execute([(int)$current_admin['id'], $tsJson, $oid]);
            $pdo->prepare("UPDATE orders SET status = 'diproses', step_index = 3, updated_at = NOW() WHERE id = ?")->execute([$oid]);
            add_custom_status_log($oid, 5, 'Pengerjaan Desain Dimulai', 'admin', 'Tim desainer mulai mengerjakan undangan Custom Full Bespoke.');
            if (!empty($order['user_id'])) {
                create_notification(
                    'customer',
                    (int)$order['user_id'],
                    'custom',
                    'Pengerjaan Dimulai — ' . $order['order_number'],
                    'Desainer LilinNawa telah memulai pengerjaan undangan Custom Anda. Preview desain akan segera dikirim.',
                    '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode((string)$order['order_number']),
                    $oid
                );
            }
            $pdo->commit();
            $alert = 'Pengerjaan dimulai & Step 5 terkunci. Step 6 (Upload Preview) kini aktif!';
        } elseif ($action === 'custom_upload_preview') {
            $oid = (int)($_POST['order_id'] ?? 0);
            $detail_order_id = $oid;
            $ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND type = 'custom' LIMIT 1");
            $ord->execute([$oid]);
            $order = $ord->fetch();
            if (!$order) throw new RuntimeException('Pesanan Custom tidak ditemukan.');
            $bundle = build_custom_order_bundle($order);
            if (!$bundle || !$bundle['stepStates'][6]['canAdminAct']) {
                throw new RuntimeException('Step 6 (Upload Preview) sedang terkunci.');
            }
            $nextVer = count($bundle['previews']) + 1;
            $pvTitle = trim((string)($_POST['preview_title'] ?? '')) ?: ('Preview Desain v' . $nextVer);
            $pvUrl = trim((string)($_POST['preview_url'] ?? ''));
            if ($pvUrl !== '' && !is_valid_http_url($pvUrl)) {
                throw new RuntimeException('URL Live Preview harus diawali http:// atau https://.');
            }
            $pvNotes = trim((string)($_POST['preview_notes'] ?? ''));
            $imgUrl = '';
            if (isset($_FILES['preview_image']) && $_FILES['preview_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $up = handle_secure_upload($_FILES['preview_image'], 'custom-previews', 'pv_' . $oid, $allowedPreviewMimes, 5242880);
                if (!$up['ok']) throw new RuntimeException($up['error']);
                $imgUrl = $up['rel_url'];
            }
            if ($pvUrl === '' && $imgUrl === '') {
                throw new RuntimeException('Unggah gambar preview atau masukkan tautan live preview minimal salah satu.');
            }
            $tsJson = record_custom_step_ts($bundle['detail']['step_timestamps'] ?: [], 6);

            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO custom_previews (order_id, version, title, image_url, preview_url, admin_notes, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())'
            )->execute([$oid, $nextVer, $pvTitle, $imgUrl, $pvUrl, $pvNotes]);
            $pdo->prepare(
                "UPDATE custom_revisions SET status = 'selesai', completed_at = IF(completed_at IS NULL, NOW(), completed_at) WHERE order_id = ? AND status != 'selesai'"
            )->execute([$oid]);
            $pdo->prepare(
                "UPDATE custom_order_details SET custom_step = GREATEST(custom_step, 6), custom_substatus = 'menunggu_review_preview', step_timestamps_json = ?, updated_at = NOW() WHERE order_id = ?"
            )->execute([$tsJson, $oid]);
            $pdo->prepare("UPDATE orders SET status = 'undangan_jadi', step_index = 4, updated_at = NOW() WHERE id = ?")->execute([$oid]);
            add_custom_status_log($oid, 6, 'Preview Desain v' . $nextVer . ' Dikirim', 'admin', $pvTitle . ($pvNotes ? ' — ' . $pvNotes : ''));
            if (!empty($order['user_id'])) {
                create_notification(
                    'customer',
                    (int)$order['user_id'],
                    'custom',
                    'Preview Desain v' . $nextVer . ' Tersedia — ' . $order['order_number'],
                    'Preview desain terbaru telah diunggah. Silakan tinjau, ajukan revisi jika perlu, atau setujui untuk finalisasi.',
                    '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode((string)$order['order_number']),
                    $oid
                );
            }
            $pdo->commit();
            $alert = 'Preview Desain v' . $nextVer . ' berhasil dikirim ke pelanggan.';
        } elseif ($action === 'custom_update_revision') {
            $oid = (int)($_POST['order_id'] ?? 0);
            $revId = (int)($_POST['revision_id'] ?? 0);
            $detail_order_id = $oid;
            $ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND type = 'custom' LIMIT 1");
            $ord->execute([$oid]);
            $order = $ord->fetch();
            if (!$order) throw new RuntimeException('Pesanan Custom tidak ditemukan.');
            $bundle = build_custom_order_bundle($order);
            if (!$bundle || !$bundle['stepStates'][7]['canAdminAct']) {
                throw new RuntimeException('Step 7 (Revisi) sedang terkunci.');
            }
            $rStatus = (string)($_POST['revision_status'] ?? 'dikerjakan');
            if (!in_array($rStatus, ['diminta','dikerjakan','selesai'], true)) $rStatus = 'dikerjakan';
            $rResp = trim((string)($_POST['admin_response'] ?? ''));

            $pdo->beginTransaction();
            $pdo->prepare(
                "UPDATE custom_revisions SET status = ?, admin_response = ?, completed_at = IF(? = 'selesai', NOW(), completed_at) WHERE id = ? AND order_id = ?"
            )->execute([$rStatus, $rResp, $rStatus, $revId, $oid]);
            add_custom_status_log($oid, 7, 'Revisi Diperbarui (' . $rStatus . ')', 'admin', $rResp ?: 'Progress revisi diperbarui oleh desainer.');
            if (!empty($order['user_id'])) {
                create_notification(
                    'customer',
                    (int)$order['user_id'],
                    'custom',
                    'Update Revisi — ' . $order['order_number'],
                    'Status revisi Anda diperbarui menjadi ' . strtoupper($rStatus) . ($rResp ? ' — ' . $rResp : ''),
                    '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode((string)$order['order_number']),
                    $oid
                );
            }
            $pdo->commit();
            $alert = 'Status revisi berhasil diperbarui.';
        } elseif ($action === 'custom_finalize_order') {
            $oid = (int)($_POST['order_id'] ?? 0);
            $detail_order_id = $oid;
            $ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND type = 'custom' LIMIT 1");
            $ord->execute([$oid]);
            $order = $ord->fetch();
            if (!$order) throw new RuntimeException('Pesanan Custom tidak ditemukan.');
            $bundle = build_custom_order_bundle($order);
            if (!$bundle || !$bundle['stepStates'][8]['canAdminAct']) {
                throw new RuntimeException('Step 8 (Finalisasi Link) terkunci.');
            }
            $finalLink = trim((string)($_POST['final_link'] ?? ''));
            if (!is_valid_http_url($finalLink)) {
                throw new RuntimeException('Link undangan final harus berupa URL valid (https://...).');
            }
            $autoHandover = !empty($_POST['auto_handover']);
            $tsArr = $bundle['detail']['step_timestamps'] ?: [];
            $tsArr['8'] = date('Y-m-d H:i:s');
            if ($autoHandover) $tsArr['9'] = date('Y-m-d H:i:s');
            $tsJson = json_encode($tsArr, JSON_UNESCAPED_UNICODE);

            $pdo->beginTransaction();
            if ($autoHandover) {
                $pdo->prepare(
                    "UPDATE custom_order_details
                     SET final_link = ?, finalized_at = NOW(), handed_over_at = NOW(),
                         custom_step = 9, custom_substatus = 'selesai_diserahkan', step_timestamps_json = ?, updated_at = NOW()
                     WHERE order_id = ?"
                )->execute([$finalLink, $tsJson, $oid]);
                $pdo->prepare("UPDATE orders SET result_link = ?, status = 'selesai', step_index = 5, updated_at = NOW() WHERE id = ?")->execute([$finalLink, $oid]);
                add_custom_status_log($oid, 9, 'Finalisasi & Penyerahan Undangan Selesai', 'admin', 'Link final ' . $finalLink . ' diterbitkan & diserahkan.');
            } else {
                $pdo->prepare(
                    "UPDATE custom_order_details
                     SET final_link = ?, finalized_at = NOW(), custom_step = GREATEST(custom_step, 8),
                         custom_substatus = 'siap_penyerahan', step_timestamps_json = ?, updated_at = NOW()
                     WHERE order_id = ?"
                )->execute([$finalLink, $tsJson, $oid]);
                $pdo->prepare("UPDATE orders SET result_link = ?, status = 'undangan_jadi', step_index = 4, updated_at = NOW() WHERE id = ?")->execute([$finalLink, $oid]);
                add_custom_status_log($oid, 8, 'Link Undangan Final Diterbitkan', 'admin', 'Link final disimpan: ' . $finalLink);
            }
            if (!empty($order['user_id'])) {
                create_notification(
                    'customer',
                    (int)$order['user_id'],
                    'custom',
                    'Undangan Custom Final Siap — ' . $order['order_number'],
                    'Link undangan digital final Anda sudah terbit: ' . $finalLink,
                    '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode((string)$order['order_number']),
                    $oid
                );
            }
            $pdo->commit();
            $alert = $autoHandover
                ? 'Link final diterbitkan & undangan resmi diserahkan (Step 9 Selesai)!'
                : 'Link final diterbitkan & Step 8 terkunci. Lanjutkan ke Step 9 Penyerahan.';
        } elseif ($action === 'custom_handover_order') {
            $oid = (int)($_POST['order_id'] ?? 0);
            $detail_order_id = $oid;
            $ord = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND type = 'custom' LIMIT 1");
            $ord->execute([$oid]);
            $order = $ord->fetch();
            if (!$order) throw new RuntimeException('Pesanan Custom tidak ditemukan.');
            $bundle = build_custom_order_bundle($order);
            if (!$bundle || !$bundle['stepStates'][9]['canAdminAct']) {
                throw new RuntimeException('Step 9 (Penyerahan) terkunci.');
            }
            $tsJson = record_custom_step_ts($bundle['detail']['step_timestamps'] ?: [], 9);

            $pdo->beginTransaction();
            $pdo->prepare(
                "UPDATE custom_order_details
                 SET handed_over_at = NOW(), custom_step = 9, custom_substatus = 'selesai_diserahkan', step_timestamps_json = ?, updated_at = NOW()
                 WHERE order_id = ?"
            )->execute([$tsJson, $oid]);
            $pdo->prepare("UPDATE orders SET status = 'selesai', step_index = 5, updated_at = NOW() WHERE id = ?")->execute([$oid]);
            add_custom_status_log($oid, 9, 'Undangan Digital Resmi Diserahkan', 'admin', 'Serah terima undangan Custom selesai sepenuhnya.');
            if (!empty($order['user_id'])) {
                create_notification(
                    'customer',
                    (int)$order['user_id'],
                    'custom',
                    'Undangan Custom Resmi Diserahkan — ' . $order['order_number'],
                    'Selamat! Undangan Custom Anda telah resmi diserahkan dan siap disebarkan ke seluruh tamu.',
                    '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode((string)$order['order_number']),
                    $oid
                );
            }
            $pdo->commit();
            $alert = 'Step 9 selesai & terkunci! Seluruh siklus pesanan Custom telah rampung.';
        } elseif ($action === 'custom_manage_refund') {
            $crId = (int)($_POST['custom_refund_id'] ?? 0);
            if (($_POST['return_view'] ?? '') === 'refunds') {
                $active_view = 'refunds';
                $detail_order_id = 0;
            }
            $stCr = $pdo->prepare('SELECT * FROM custom_refund_requests WHERE id = ? LIMIT 1');
            $stCr->execute([$crId]);
            $cr = $stCr->fetch();
            if (!$cr) throw new RuntimeException('Data refund Custom tidak ditemukan.');

            $rStatus = (string)($_POST['refund_status'] ?? $cr['status']);
            if (!in_array($rStatus, ['diajukan','evaluasi_admin','disetujui','diproses_transfer','selesai','ditolak'], true)) {
                $rStatus = (string)$cr['status'];
            }
            $approvedAmt = max(0, min((int)$cr['requested_amount'], (int)($_POST['approved_amount'] ?? $cr['requested_amount'])));
            $proof = trim((string)($_POST['transfer_proof'] ?? ''));
            $adminNotes = trim((string)($_POST['admin_notes'] ?? ''));
            $ordId = (int)$cr['order_id'];

            $pdo->beginTransaction();
            $pdo->prepare(
                "UPDATE custom_refund_requests
                 SET status = ?, approved_amount = ?, transfer_proof = ?, admin_notes = ?,
                     processed_at = NOW(), completed_at = IF(? = 'selesai', NOW(), completed_at)
                 WHERE id = ?"
            )->execute([$rStatus, $approvedAmt, $proof, $adminNotes, $rStatus, $crId]);

            $pdo->prepare(
                "UPDATE orders SET refund_status = ?, refund_amount = ?, status = IF(? = 'selesai', 'dibatalkan', status), updated_at = NOW() WHERE id = ?"
            )->execute([$rStatus, $approvedAmt, $rStatus, $ordId]);

            add_custom_status_log($ordId, 0, 'Refund Custom: ' . strtoupper(str_replace('_', ' ', $rStatus)), 'admin', 'Nominal disetujui: ' . format_rupiah($approvedAmt) . ($adminNotes ? ' — ' . $adminNotes : ''));
            if (!empty($cr['user_id'])) {
                create_notification(
                    'customer',
                    (int)$cr['user_id'],
                    'refund',
                    'Update Refund Custom ' . $cr['order_number'],
                    'Status refund Custom Anda: ' . strtoupper(str_replace('_', ' ', $rStatus)) . ' (' . format_rupiah($approvedAmt) . ').',
                    '/User/Main_U/Status%20%26%20TrackingOrder.php?order=' . urlencode((string)$cr['order_number']),
                    $ordId
                );
            }
            $pdo->commit();
            $alert = 'Keputusan Refund Custom berhasil disimpan (' . strtoupper(str_replace('_', ' ', $rStatus)) . ').';
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $alert = $ex->getMessage();
        $alert_type = 'danger';
    }
}

$custom_settings = get_custom_service_settings();
$op_status = ((int)$custom_settings['is_open'] === 1) ? 'buka' : 'tutup';
$hotline_wa = (string)($custom_settings['official_whatsapp'] ?: ($store['phone_whatsapp'] ?? '081252200386'));

$all_form_questions = $pdo->query('SELECT * FROM custom_form_questions ORDER BY sort_order ASC, id ASC')->fetchAll();
foreach ($all_form_questions as &$q) {
    $q['options'] = json_decode((string)($q['options_json'] ?? '[]'), true) ?: [];
}
unset($q);
$active_form_questions = array_values(array_filter($all_form_questions, static function ($q) { return (int)$q['is_active'] === 1; }));

$all_custom_features = $pdo->query('SELECT * FROM custom_catalog_features ORDER BY sort_order ASC, id ASC')->fetchAll();
$orderable_custom_features = array_values(array_filter($all_custom_features, static function ($f) {
    return (int)$f['is_active'] === 1 && (int)$f['is_supported'] === 1;
}));

$custom_refunds = $pdo->query('SELECT * FROM custom_refund_requests ORDER BY id DESC')->fetchAll();

$rawOrders = $pdo->query("SELECT * FROM orders WHERE type = 'custom' ORDER BY id DESC")->fetchAll();
$custom_orders = [];
$summary = [
    'baru' => 0,
    'menunggu_konsultasi' => 0,
    'menunggu_persetujuan' => 0,
    'menunggu_pembayaran' => 0,
    'dalam_pengerjaan' => 0,
    'selesai' => 0,
    'pending_refunds' => 0,
];
foreach ($custom_refunds as $rf) {
    if (!in_array($rf['status'], ['selesai', 'ditolak'], true)) $summary['pending_refunds']++;
}
foreach ($rawOrders as $ordRow) {
    $bundle = build_custom_order_bundle($ordRow);
    if (!$bundle) continue;
    $custom_orders[] = ['order' => $ordRow, 'bundle' => $bundle];
    if ($ordRow['status'] !== 'dibatalkan') {
        $cs = (int)$bundle['detail']['custom_step'];
        if ($cs <= 1) $summary['baru']++;
        elseif ($cs === 2) $summary['menunggu_konsultasi']++;
        elseif ($cs === 3) $summary['menunggu_persetujuan']++;
        elseif ($cs === 4) $summary['menunggu_pembayaran']++;
        elseif ($cs >= 5 && $cs <= 8) $summary['dalam_pengerjaan']++;
        else $summary['selesai']++;
    }
}

$detail_item = null;
$detail_refund = null;
$detail_chat_room = '';
if ($detail_order_id > 0) {
    foreach ($custom_orders as $ci) {
        if ((int)$ci['order']['id'] === $detail_order_id) {
            $detail_item = $ci;
            $detail_refund = $ci['bundle']['customRefund'];
            $detail_chat_room = normalize_phone_room_id($ci['order']['customer_phone']);
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Layanan Custom Full Bespoke — Admin LilinNawa</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/admin.css">
  <style>
    .cm-hero { background:linear-gradient(135deg,#501320 0%,#701C2F 60%,#8A243B 100%); border-radius:18px; padding:24px 28px; color:#FFF; display:flex; justify-content:space-between; align-items:center; gap:20px; flex-wrap:wrap; margin-bottom:22px; box-shadow:0 12px 30px rgba(80,19,32,0.16); }
    .cm-hero-badge { display:inline-block; background:#D4AF37; color:#3D0E18; font-size:11px; font-weight:800; letter-spacing:0.8px; padding:4px 10px; border-radius:6px; margin-bottom:8px; }
    .cm-hero h1 { margin:0 0 6px; font-family:'Playfair Display',serif; font-size:26px; color:#FFF; }
    .cm-hero p { margin:0; font-size:13.5px; color:rgba(255,255,255,0.88); max-width:620px; line-height:1.5; }
    .cm-hero-actions { display:flex; flex-direction:column; align-items:flex-end; gap:10px; }
    .cm-btn-row { display:flex; gap:10px; flex-wrap:wrap; justify-content:flex-end; }
    .cm-btn-settings { background:#D4AF37; color:#3D0E18; text-decoration:none; font-weight:800; font-size:13px; padding:10px 16px; border-radius:10px; display:inline-flex; align-items:center; gap:6px; }
    .cm-btn-refunds { background:rgba(255,255,255,0.14); border:1px solid rgba(255,255,255,0.35); color:#FFF; text-decoration:none; font-weight:700; font-size:13px; padding:10px 14px; border-radius:10px; display:inline-flex; align-items:center; gap:6px; }
    .cm-btn-op { border:none; border-radius:10px; padding:9px 15px; font-weight:700; font-size:12.5px; cursor:pointer; font-family:inherit; }
    .cm-btn-op.open { background:#10B981; color:#FFF; }
    .cm-btn-op.closed { background:#EF4444; color:#FFF; }
    .cm-alert { padding:13px 18px; border-radius:12px; margin-bottom:18px; font-size:13.5px; font-weight:600; }
    .cm-alert.success { background:#ECFDF5; color:#065F46; border:1px solid #A7F3D0; }
    .cm-alert.danger { background:#FEF2F2; color:#991B1B; border:1px solid #FECACA; }
    .cm-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:14px; margin-bottom:22px; }
    .cm-kpi { background:#FFF; border:1px solid #EFE5D8; border-left:4px solid #701C2F; border-radius:14px; padding:15px 16px; box-shadow:0 4px 12px rgba(80,19,32,0.04); }
    .cm-kpi-label { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.5px; color:#7A6666; }
    .cm-kpi-val { font-size:26px; font-weight:800; color:#2C1E1E; margin-top:6px; font-family:'Playfair Display',serif; }
    .cs-card { background:#FFF; border:1px solid #EDE3D5; border-radius:16px; padding:20px 22px; box-shadow:0 6px 18px rgba(80,19,32,0.04); }
    .cs-card-head { margin-bottom:14px; }
    .cs-card-head h3 { margin:0 0 4px; font-family:'Playfair Display',serif; font-size:18px; color:#501320; }
    .cs-card-head p { margin:0; font-size:12.5px; color:#7A6666; }
    .cs-table-wrap { overflow-x:auto; }
    .cs-table { width:100%; border-collapse:collapse; font-size:13px; }
    .cs-table th { text-align:left; font-size:11px; font-weight:800; text-transform:uppercase; color:#701C2F; background:#FBF8F1; padding:12px; border-bottom:2px solid #EAE0D5; white-space:nowrap; }
    .cs-table td { padding:13px 12px; border-bottom:1px solid #F2EAE0; vertical-align:top; color:#2C1E1E; }
    .cs-search-input { padding:9px 14px; border:1px solid #DFD3C3; border-radius:10px; font-size:13px; min-width:240px; font-family:inherit; }
    .cs-topbar-nav { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:18px; }
    .cs-btn-back { text-decoration:none; color:#701C2F; font-weight:700; font-size:13.5px; background:#FFF; border:1px solid #DFD3C3; padding:9px 14px; border-radius:10px; }
    .cs-tab-pills { display:flex; gap:8px; flex-wrap:wrap; }
    .cs-tab-pill { text-decoration:none; padding:9px 15px; border-radius:10px; font-size:13px; font-weight:700; background:#FFF; border:1px solid #E5D9C8; color:#554444; }
    .cs-tab-pill.active { background:#701C2F; border-color:#701C2F; color:#FFF; }
    .cs-settings-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(360px,1fr)); gap:20px; align-items:start; }
    .cs-form .cs-field { margin-bottom:12px; }
    .cs-form label { display:block; font-size:12px; font-weight:700; color:#4A3636; margin-bottom:5px; }
    .cs-form input[type="text"], .cs-form input[type="number"], .cs-form input[type="url"], .cs-form input[type="file"], .cs-form select, .cs-form textarea { width:100%; box-sizing:border-box; padding:9px 12px; border:1px solid #DFD3C3; border-radius:9px; font-family:inherit; font-size:13px; background:#FFF; }
    .cs-row-2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
    .cs-row-3 { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; }
    .cs-check-row { display:flex; gap:16px; flex-wrap:wrap; align-items:center; margin:10px 0 14px; }
    .cs-check-label { display:inline-flex; align-items:center; gap:7px; font-size:12.5px; font-weight:600; color:#3D2E2E; cursor:pointer; }
    .cs-btn-primary { background:#701C2F; color:#FFF; border:none; padding:10px 18px; border-radius:10px; font-weight:700; font-size:13px; cursor:pointer; font-family:inherit; text-decoration:none; display:inline-flex; align-items:center; gap:6px; }
    .cs-btn-green { background:#059669; color:#FFF; border:none; padding:10px 16px; border-radius:10px; font-weight:700; font-size:13px; cursor:pointer; font-family:inherit; }
    .cs-btn-danger-full { background:#DC2626; color:#FFF; border:none; padding:10px 16px; border-radius:10px; font-weight:700; font-size:13px; cursor:pointer; font-family:inherit; }
    .cs-btn-wa { background:#16A34A; color:#FFF; text-decoration:none; padding:9px 14px; border-radius:10px; font-weight:700; font-size:12.5px; }
    .cs-btn-outline-maroon { background:#FFF; border:1.5px solid #701C2F; color:#701C2F; text-decoration:none; padding:8px 14px; border-radius:10px; font-weight:700; font-size:12.5px; }
    .cs-btn-sm { padding:5px 10px; border-radius:7px; font-size:11.5px; font-weight:700; cursor:pointer; border:1px solid #DFD3C3; background:#FFF; color:#3D2E2E; font-family:inherit; }
    .cs-btn-primary-sm { background:#701C2F; color:#FFF; border-color:#701C2F; }
    .cs-btn-outline { background:#FBF8F1; color:#701C2F; border-color:#DFD3C3; }
    .cs-btn-danger { background:#FEF2F2; color:#B91C1C; border-color:#FECACA; }
    .cs-btn-icon { padding:3px 7px; border-radius:6px; border:1px solid #DFD3C3; background:#FFF; cursor:pointer; font-size:11px; font-weight:700; }
    .cs-order-num { font-weight:800; color:#701C2F; min-width:24px; display:inline-block; }
    .cs-badge { display:inline-block; padding:3px 9px; border-radius:6px; font-size:11px; font-weight:700; }
    .cs-b-green { background:#D1FAE5; color:#065F46; }
    .cs-b-red { background:#FEE2E2; color:#991B1B; }
    .cs-b-gold { background:#FEF3C7; color:#92400E; }
    .cs-b-maroon { background:#FCE7EC; color:#701C2F; }
    .cs-b-neutral { background:#F3F4F6; color:#4B5563; }
    .cs-code-tag { background:#FBF8F1; border:1px solid #E5D9C8; padding:3px 8px; border-radius:6px; font-size:11.5px; font-weight:600; }
    .cs-select-mini { padding:7px 10px; border:1px solid #DFD3C3; border-radius:8px; font-size:12.5px; font-family:inherit; background:#FFF; }
    .cs-live-preview-box { max-height:540px; overflow-y:auto; padding:14px; background:#FBF8F1; border:1px solid #EAE0D5; border-radius:12px; }
    .cs-prev-section { margin-bottom:14px; }
    .cs-prev-sec-title { font-weight:800; font-size:12.5px; color:#701C2F; border-bottom:1px dashed #DFD3C3; padding-bottom:4px; margin-bottom:8px; }
    .cs-prev-field { margin-bottom:9px; }
    .cs-prev-field label { display:block; font-size:11.5px; font-weight:700; color:#3D2E2E; margin-bottom:3px; }
    .cs-prev-field input, .cs-prev-field select, .cs-prev-field textarea { width:100%; box-sizing:border-box; padding:6px 9px; border:1px solid #E2D6C8; border-radius:7px; font-size:12px; background:#FFF; }
    .cs-prev-choices { display:flex; gap:10px; flex-wrap:wrap; font-size:12px; color:#4A3636; }
    .cs-prev-file { padding:8px 10px; border:1px dashed #C7B299; border-radius:8px; font-size:11.5px; color:#7A6666; background:#FFF; }
    .cs-tag-scope { background:#FEF3C7; color:#92400E; padding:1px 6px; border-radius:4px; font-size:10px; margin-left:4px; }
    .cs-inline-edit-form { padding:10px 6px; }
    .cd-order-hero { background:linear-gradient(135deg,#501320,#701C2F); color:#FFF; border-radius:16px; padding:20px 24px; display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:18px; }
    .cd-eyebrow { font-size:11px; font-weight:800; letter-spacing:0.8px; color:#F5D98B; }
    .cd-step-pill { display:inline-flex; align-items:center; gap:7px; padding:6px 12px; border-radius:999px; font-size:12px; font-weight:800; }
    .cd-9step-grid { display:grid; grid-template-columns:repeat(9,minmax(84px,1fr)); gap:8px; overflow-x:auto; }
    .cd-9step-node { text-align:center; padding:10px 6px; border-radius:10px; border:1px solid #EAE0D5; background:#FAF7F2; }
    .cd-9step-node.done { background:#ECFDF5; border-color:#A7F3D0; }
    .cd-9step-node.active { background:#FCE7EC; border:2px solid #701C2F; }
    .cd-9step-num { width:24px; height:24px; margin:0 auto 5px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:800; background:#E5D9C8; color:#554444; }
    .cd-9step-node.done .cd-9step-num { background:#10B981; color:#FFF; }
    .cd-9step-node.active .cd-9step-num { background:#701C2F; color:#FFF; }
    .cd-9step-title { font-size:11px; font-weight:700; color:#2C1E1E; line-height:1.25; }
    .cd-9step-ts { font-size:10px; color:#7A6666; margin-top:3px; }
    .cd-workspace-grid { display:grid; grid-template-columns:1.05fr 1fr; gap:20px; align-items:start; }
    .cd-snap-group { margin-bottom:12px; }
    .cd-snap-heading { font-size:11.5px; font-weight:800; text-transform:uppercase; color:#701C2F; background:#FBF8F1; padding:6px 10px; border-radius:8px; margin-bottom:6px; }
    .cd-kv-row { display:flex; justify-content:space-between; gap:12px; padding:7px 4px; border-bottom:1px dashed #EFE5D8; font-size:12.5px; }
    .cd-k { color:#7A6666; font-weight:600; min-width:140px; }
    .cd-v { color:#2C1E1E; text-align:right; word-break:break-word; }
    .cd-feat-snap-item { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:9px 10px; border-bottom:1px solid #F3EAE0; font-size:12.5px; }
    .cd-est-total-bar { display:flex; justify-content:space-between; align-items:center; margin-top:10px; padding:11px 14px; background:#FBF8F1; border:1px solid #E5D3B3; border-radius:10px; color:#501320; font-size:13.5px; }
    .cd-live-total-box { display:flex; justify-content:space-between; align-items:center; padding:12px 14px; background:#501320; color:#FFF; border-radius:10px; margin:10px 0 14px; font-size:13.5px; }
    .cd-live-total-box strong { font-size:18px; color:#F5D98B; }
    .cd-offer-pill { padding:10px 12px; background:#FBF8F1; border:1px solid #EAE0D5; border-radius:10px; margin-bottom:10px; }
    .cd-info-lock { padding:11px 14px; background:#F3F4F6; border:1px solid #E5E7EB; border-radius:10px; font-size:12.5px; color:#4B5563; margin-top:8px; }
    .cd-info-ok { padding:11px 14px; background:#ECFDF5; border:1px solid #A7F3D0; border-radius:10px; font-size:12.5px; color:#065F46; margin-top:8px; }
    .cd-log-item { padding:9px 10px; border-left:3px solid #D4AF37; background:#FBF8F1; border-radius:0 8px 8px 0; margin-bottom:8px; font-size:12.5px; }
    .cs-file-chip { display:inline-block; background:#FCE7EC; color:#701C2F; text-decoration:none; padding:3px 9px; border-radius:6px; font-size:11.5px; font-weight:700; }
    .cd-ref-file-card { display:flex; flex-direction:column; align-items:center; gap:5px; width:110px; padding:8px; background:#FBF8F1; border:1px solid #EAE0D5; border-radius:10px; text-decoration:none; color:#501320; font-size:11px; text-align:center; }
    .cd-ref-file-card img { width:92px; height:70px; object-fit:cover; border-radius:6px; }
    .cd-pdf-thumb { width:92px; height:70px; background:#701C2F; color:#FFF; font-weight:800; display:flex; align-items:center; justify-content:center; border-radius:6px; }
    .cd-step-acc { background:#FFF; border:1.5px solid #EAE0D5; border-radius:16px; margin-bottom:14px; box-shadow:0 4px 14px rgba(80,19,32,0.04); overflow:hidden; }
    .cd-step-acc.st-active { border:2px solid #701C2F; box-shadow:0 8px 22px rgba(112,28,47,0.12); }
    .cd-step-acc.st-completed { border-color:#A7F3D0; background:#FCFFFE; }
    .cd-step-acc.st-waiting-customer { border-color:#FCD34D; background:#FFFDF7; }
    .cd-step-acc.st-waiting { border-color:#E5E7EB; background:#FAFAFA; }
    .cd-step-acc > summary { list-style:none; cursor:pointer; padding:15px 18px; display:flex; align-items:center; justify-content:space-between; gap:12px; user-select:none; }
    .cd-step-acc > summary::-webkit-details-marker { display:none; }
    .cd-step-acc-left { display:flex; align-items:center; gap:12px; min-width:0; }
    .cd-step-acc-num { width:30px; height:30px; border-radius:50%; flex-shrink:0; display:flex; align-items:center; justify-content:center; font-size:12.5px; font-weight:800; background:#E5D9C8; color:#554444; }
    .cd-step-acc.st-completed .cd-step-acc-num { background:#10B981; color:#FFF; }
    .cd-step-acc.st-active .cd-step-acc-num { background:#701C2F; color:#FFF; }
    .cd-step-acc.st-waiting-customer .cd-step-acc-num { background:#D97706; color:#FFF; }
    .cd-step-acc-title { font-family:'Playfair Display',serif; font-size:16px; font-weight:700; color:#501320; }
    .cd-step-acc-sub { font-size:11.5px; color:#7A6666; margin-top:2px; }
    .cd-step-acc-right { display:flex; align-items:center; gap:10px; flex-shrink:0; }
    .cd-lock-badge { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:800; white-space:nowrap; }
    .cd-lb-done { background:#D1FAE5; color:#065F46; border:1px solid #A7F3D0; }
    .cd-lb-active { background:#FCE7EC; color:#701C2F; border:1px solid #F5B7C5; }
    .cd-lb-wait-cust { background:#FEF3C7; color:#92400E; border:1px solid #FDE68A; }
    .cd-lb-wait { background:#F3F4F6; color:#6B7280; border:1px solid #E5E7EB; }
    .cd-acc-chevron { font-size:13px; color:#701C2F; transition:transform 0.22s ease; display:inline-block; }
    .cd-step-acc[open] > summary .cd-acc-chevron { transform:rotate(180deg); }
    .cd-step-acc-body { padding:14px 18px 18px; border-top:1px dashed #EFE5D8; }
    .cd-info-wait-cust { padding:11px 14px; background:#FFFBEB; border:1px solid #FDE68A; border-radius:10px; font-size:12.5px; color:#92400E; margin-top:8px; }
    .cd-offer-feat-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(195px,1fr)); gap:8px; padding:10px; background:#FBF8F1; border:1px solid #EAE0D5; border-radius:10px; margin-bottom:12px; }
    .cd-offer-feat-chip { display:flex; align-items:center; gap:7px; font-size:12px; color:#3D2E2E; cursor:pointer; padding:5px 8px; background:#FFF; border:1px solid #EAE0D5; border-radius:8px; }
    .cd-snap-details { border:1px solid #EFE5D8; border-radius:10px; margin-bottom:10px; background:#FFF; overflow:hidden; }
    .cd-snap-details > summary { list-style:none; cursor:pointer; padding:10px 12px; background:#FBF8F1; font-size:12px; font-weight:800; color:#701C2F; display:flex; justify-content:space-between; align-items:center; }
    .cd-snap-details > summary::-webkit-details-marker { display:none; }
    .cd-snap-details[open] > summary .cd-acc-chevron { transform:rotate(180deg); }
    .cd-snap-details-body { padding:8px 12px 10px; }
    @media (max-width: 1080px) { .cd-workspace-grid { grid-template-columns:1fr; } .cs-row-2, .cs-row-3 { grid-template-columns:1fr; } }
  </style>
</head>
<body class="admin-wrapper">
  <?php include dirname(__DIR__, 2) . '/includes/admin-sidebar.php'; ?>

  <main class="admin-main">
    <section class="cm-hero">
      <div>
        <span class="cm-hero-badge">SATU LAYANAN EKSKLUSIF — CUSTOM FULL BESPOKE</span>
        <h1>Manajemen Layanan Undangan Custom</h1>
        <p>Kelola pesanan Custom Full Bespoke 9 tahap secara terstruktur, atur pertanyaan formulir dinamis, katalog fitur Custom, kebijakan layanan, dan evaluasi refund khusus Custom.</p>
      </div>
      <div class="cm-hero-actions">
        <div class="cm-btn-row">
          <a href="Layanan%20Custom.php?view=settings&tab=form" class="cm-btn-settings">⚙️ Pengaturan Custom</a>
          <a href="Layanan%20Custom.php?view=refunds" class="cm-btn-refunds">
            💸 Refund Custom
            <?php if ($summary['pending_refunds'] > 0): ?>
              <span style="background:#EF4444; color:#FFF; padding:1px 7px; border-radius:999px; font-size:11px;"><?= (int)$summary['pending_refunds'] ?></span>
            <?php endif; ?>
          </a>
          <form method="POST" action="Layanan%20Custom.php" style="display:inline;">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="toggle_operational">
            <button type="submit" class="cm-btn-op <?= $op_status === 'buka' ? 'open' : 'closed' ?>">
              Status Custom: <?= $op_status === 'buka' ? '✓ AKTIF (BUKA)' : '✕ TUTUP SEMENTARA' ?> — Ubah
            </button>
          </form>
        </div>
        <div style="font-size:12px; color:rgba(255,255,255,0.82);">
          WA Resmi Konsultasi Custom: <strong><?= e($hotline_wa) ?></strong>
        </div>
      </div>
    </section>

    <?php if ($alert !== ''): ?>
      <div class="cm-alert <?= e($alert_type) ?>"><?= e($alert) ?></div>
    <?php endif; ?>

    <?php if ($detail_item !== null): ?>
      <?php include dirname(__DIR__, 2) . '/includes/admin-custom-detail-view.php'; ?>
    <?php elseif ($active_view === 'settings'): ?>
      <?php include dirname(__DIR__, 2) . '/includes/admin-custom-settings-view.php'; ?>
    <?php elseif ($active_view === 'refunds'): ?>
      <div class="cs-topbar-nav">
        <a href="Layanan%20Custom.php" class="cs-btn-back">&larr; Kembali ke Daftar Pesanan Custom</a>
        <span style="font-size:13px; color:#7A6666; font-weight:600;">Terpisah dari refund Template Reguler</span>
      </div>
      <div class="cs-card">
        <div class="cs-card-head">
          <h3>💸 Manajemen Refund Khusus Layanan Custom</h3>
          <p>Menangani pengajuan refund sebelum pengerjaan (100%) maupun evaluasi refund saat pengerjaan sesuai kebijakan Custom.</p>
        </div>
        <?php if (empty($custom_refunds)): ?>
          <div style="text-align:center; padding:36px 16px; color:#7A6666;">
            <div style="font-size:15px; font-weight:700; color:#501320;">Belum Ada Pengajuan Refund Custom</div>
            <p style="font-size:13px; margin:6px 0 0;">Pengajuan pembatalan/refund dari pesanan Custom Full Bespoke akan tampil di sini.</p>
          </div>
        <?php else: ?>
          <div class="cs-table-wrap">
            <table class="cs-table">
              <thead>
                <tr>
                  <th>Order &amp; Pelanggan</th>
                  <th>Tahap</th>
                  <th>Nominal &amp; Rekening</th>
                  <th>Alasan</th>
                  <th>Status &amp; Keputusan Admin</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($custom_refunds as $rf): ?>
                  <tr>
                    <td>
                      <a href="Layanan%20Custom.php?detail=<?= (int)$rf['order_id'] ?>" style="font-weight:800; color:#701C2F; text-decoration:none;"><?= e($rf['order_number']) ?></a>
                      <div style="font-weight:700;"><?= e($rf['customer_name']) ?></div>
                      <div style="font-size:11.5px; color:#7A6666;"><?= e($rf['customer_phone']) ?></div>
                    </td>
                    <td>
                      <span class="cs-badge <?= $rf['refund_stage'] === 'saat_pengerjaan' ? 'cs-b-gold' : 'cs-b-maroon' ?>">
                        <?= $rf['refund_stage'] === 'saat_pengerjaan' ? 'Saat Pengerjaan (Evaluasi)' : 'Sebelum Pengerjaan (100%)' ?>
                      </span>
                    </td>
                    <td>
                      <div>Diajukan: <strong><?= e(format_rupiah($rf['requested_amount'])) ?></strong></div>
                      <div>Disetujui: <strong style="color:#065F46;"><?= e(format_rupiah($rf['approved_amount'])) ?></strong></div>
                      <div style="font-size:11.5px; color:#554444; margin-top:3px;"><?= e($rf['bank_name']) ?> • <?= e($rf['account_number']) ?> (a.n. <?= e($rf['account_name']) ?>)</div>
                    </td>
                    <td style="max-width:220px;">
                      <div style="font-weight:600;"><?= e($rf['reason']) ?></div>
                      <?php if (!empty($rf['notes'])): ?><div style="font-size:11.5px; color:#666;"><?= e($rf['notes']) ?></div><?php endif; ?>
                    </td>
                    <td>
                      <form method="POST" action="Layanan%20Custom.php" style="display:flex; flex-direction:column; gap:6px; min-width:220px;">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="custom_manage_refund">
                        <input type="hidden" name="return_view" value="refunds">
                        <input type="hidden" name="custom_refund_id" value="<?= (int)$rf['id'] ?>">
                        <select name="refund_status" class="cs-select-mini">
                          <?php foreach (['diajukan'=>'Diajukan','evaluasi_admin'=>'Evaluasi Admin','disetujui'=>'Disetujui','diproses_transfer'=>'Diproses Transfer','selesai'=>'Selesai','ditolak'=>'Ditolak'] as $sk=>$sl): ?>
                            <option value="<?= e($sk) ?>" <?= $rf['status'] === $sk ? 'selected' : '' ?>><?= e($sl) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <input type="number" name="approved_amount" min="0" max="<?= (int)$rf['requested_amount'] ?>" value="<?= (int)($rf['approved_amount'] ?: $rf['requested_amount']) ?>" placeholder="Nominal disetujui" style="padding:6px 8px; border:1px solid #DFD3C3; border-radius:7px; font-size:12px;">
                        <input type="text" name="transfer_proof" value="<?= e($rf['transfer_proof'] ?? '') ?>" placeholder="Ref transfer (opsional)" style="padding:6px 8px; border:1px solid #DFD3C3; border-radius:7px; font-size:12px;">
                        <input type="text" name="admin_notes" value="<?= e($rf['admin_notes'] ?? '') ?>" placeholder="Catatan evaluasi admin" style="padding:6px 8px; border:1px solid #DFD3C3; border-radius:7px; font-size:12px;">
                        <button type="submit" class="cs-btn-sm cs-btn-primary-sm">Simpan Keputusan</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <section class="cm-kpi-grid">
        <div class="cm-kpi" style="border-left-color:#F59E0B;"><div class="cm-kpi-label">Pesanan Baru</div><div class="cm-kpi-val"><?= (int)$summary['baru'] ?></div></div>
        <div class="cm-kpi" style="border-left-color:#EA580C;"><div class="cm-kpi-label">Konsultasi</div><div class="cm-kpi-val"><?= (int)$summary['menunggu_konsultasi'] ?></div></div>
        <div class="cm-kpi" style="border-left-color:#0284C7;"><div class="cm-kpi-label">Penawaran Harga</div><div class="cm-kpi-val"><?= (int)$summary['menunggu_persetujuan'] ?></div></div>
        <div class="cm-kpi" style="border-left-color:#6366F1;"><div class="cm-kpi-label">Menunggu Pembayaran</div><div class="cm-kpi-val"><?= (int)$summary['menunggu_pembayaran'] ?></div></div>
        <div class="cm-kpi" style="border-left-color:#14B8A6;"><div class="cm-kpi-label">Pengerjaan &amp; Revisi</div><div class="cm-kpi-val"><?= (int)$summary['dalam_pengerjaan'] ?></div></div>
        <div class="cm-kpi" style="border-left-color:#059669;"><div class="cm-kpi-label">Selesai / Diserahkan</div><div class="cm-kpi-val"><?= (int)$summary['selesai'] ?></div></div>
        <div class="cm-kpi" style="border-left-color:#DC2626;"><div class="cm-kpi-label">Refund Custom Aktif</div><div class="cm-kpi-val"><?= (int)$summary['pending_refunds'] ?></div></div>
      </section>

      <section class="cs-card">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:16px;">
          <div>
            <h3 style="margin:0 0 4px; font-family:'Playfair Display',serif; font-size:20px; color:#501320;">Daftar Pesanan Custom Full Bespoke (<?= count($custom_orders) ?>)</h3>
            <p style="margin:0; font-size:12.5px; color:#7A6666;">Klik "Kelola Pesanan" untuk melihat snapshot formulir/fitur, kirim penawaran, verifikasi Full Payment, mulai pengerjaan, upload preview, hingga penyerahan final.</p>
          </div>
          <input type="text" id="customOrderSearch" class="cs-search-input" placeholder="Cari no. order, nama, jenis acara..." oninput="filterCustomOrders()">
        </div>

        <?php if (empty($custom_orders)): ?>
          <div style="text-align:center; padding:44px 16px; color:#7A6666;">
            <div style="font-size:17px; font-weight:800; color:#501320; font-family:'Playfair Display',serif;">Belum Ada Pesanan Custom Full Bespoke</div>
            <p style="font-size:13px; margin:8px 0 0;">Pesanan baru yang diajukan pelanggan dari halaman Layanan Custom akan otomatis tampil di sini.</p>
          </div>
        <?php else: ?>
          <div class="cs-table-wrap">
            <table class="cs-table" id="customOrdersTable">
              <thead>
                <tr>
                  <th>No. Order</th>
                  <th>Pelanggan &amp; WA</th>
                  <th>Jenis &amp; Nama Acara</th>
                  <th>Tanggal Acara</th>
                  <th>Tahap (9 Step)</th>
                  <th>Penawaran &amp; Total</th>
                  <th>Pembayaran</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($custom_orders as $item):
                  $o = $item['order'];
                  $b = $item['bundle'];
                  $d = $b['detail'];
                  $searchBlob = strtolower($o['order_number'] . ' ' . $o['customer_name'] . ' ' . $o['customer_phone'] . ' ' . $d['event_type'] . ' ' . $d['event_name']);
                ?>
                  <tr data-search="<?= e($searchBlob) ?>">
                    <td>
                      <strong style="color:#701C2F;"><?= e($o['order_number']) ?></strong>
                      <div style="font-size:11px; color:#887777;"><?= e(format_date_short($o['created_at'])) ?></div>
                    </td>
                    <td>
                      <div style="font-weight:700;"><?= e($o['customer_name']) ?></div>
                      <div style="font-size:11.5px; color:#665555;"><?= e($o['customer_phone']) ?></div>
                    </td>
                    <td>
                      <span class="cs-badge cs-b-gold"><?= e($d['event_type']) ?></span>
                      <div style="font-weight:700; margin-top:4px;"><?= e($d['event_name']) ?></div>
                      <div style="font-size:11px; color:#7A6666;"><?= count($d['features_snapshot']) ?> fitur dipilih</div>
                    </td>
                    <td style="white-space:nowrap;"><?= e($d['event_date'] ?: '-') ?></td>
                    <td>
                      <span class="cs-badge" style="<?= e($b['stepBadge']['style']) ?>"><?= e($b['stepBadge']['label']) ?></span>
                      <?php if ($b['customRefund']): ?>
                        <div style="margin-top:4px;"><span class="cs-badge cs-b-red">Refund: <?= e(str_replace('_', ' ', (string)$b['customRefund']['status'])) ?></span></div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div style="font-size:12px; font-weight:700;"><?= e($b['offerLabel']) ?></div>
                      <?php if ((int)$o['total_price'] > 0): ?>
                        <div style="font-weight:800; color:#701C2F;"><?= e(format_rupiah($o['total_price'])) ?></div>
                      <?php else: ?>
                        <div style="font-size:11.5px; color:#7A6666;">Est. Fitur: <?= e(format_rupiah($d['estimated_features_total'] ?? 0)) ?></div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span class="cs-badge <?= $d['custom_payment_status'] === 'lunas' ? 'cs-b-green' : ($d['custom_payment_status'] === 'menunggu_verifikasi' ? 'cs-b-gold' : 'cs-b-neutral') ?>">
                        <?= e($b['paymentLabel']) ?>
                      </span>
                    </td>
                    <td style="white-space:nowrap;">
                      <a href="Layanan%20Custom.php?detail=<?= (int)$o['id'] ?>" class="cs-btn-primary" style="padding:7px 12px; font-size:12px;">Kelola Pesanan &rarr;</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>

  <script>
    function filterCustomOrders() {
      var el = document.getElementById('customOrderSearch');
      var q = (el ? el.value : '').trim().toLowerCase();
      document.querySelectorAll('#customOrdersTable tbody tr').forEach(function(tr) {
        var txt = tr.getAttribute('data-search') || '';
        tr.style.display = (!q || txt.indexOf(q) !== -1) ? '' : 'none';
      });
    }
  </script>
</body>
</html>
