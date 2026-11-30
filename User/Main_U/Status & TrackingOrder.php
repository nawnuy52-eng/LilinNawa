<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$currentUser = require_customer();
$user_id = (int)$currentUser['id'];
$user_name = (string)$currentUser['name'];
$user_email = (string)$currentUser['email'];
$user_phone = (string)$currentUser['phone'];

$active_menu = 'tracking';
$store = get_store_settings();
$customSettings = get_custom_service_settings();

$success_toast = '';
$error_toast = '';

if (!empty($_SESSION['tracking_toast_success'])) {
    $success_toast = (string)$_SESSION['tracking_toast_success'];
    unset($_SESSION['tracking_toast_success']);
}
if (!empty($_SESSION['tracking_toast_error'])) {
    $error_toast = (string)$_SESSION['tracking_toast_error'];
    unset($_SESSION['tracking_toast_error']);
}

function redirect_tracking_with_toast(string $orderNo, string $msg, bool $isError = false): void {
    $_SESSION[$isError ? 'tracking_toast_error' : 'tracking_toast_success'] = $msg;
    redirect_to('/User/Main_U/Status%20&%20TrackingOrder.php?order=' . urlencode($orderNo));
}

// Handle POST Actions (Regular + Custom)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_die();

    $action = (string)($_POST['action'] ?? '');
    $orderId = (int)($_POST['order_id'] ?? 0);

    $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
    $oStmt->execute([$orderId, $user_id]);
    $ord = $oStmt->fetch();

    if (!$ord) {
        $_SESSION['tracking_toast_error'] = 'Pesanan tidak ditemukan atau bukan milik akun Anda.';
        redirect_to('/User/Main_U/Status%20&%20TrackingOrder.php');
    }

    $orderNo = (string)$ord['order_number'];

    // 1. Regular: Konfirmasi Pembayaran
    if ($action === 'konfirmasi_pembayaran' && ($ord['type'] ?? '') !== 'custom') {
        if (($ord['status'] ?? '') === 'dibatalkan') {
            redirect_tracking_with_toast($orderNo, 'Pesanan yang dibatalkan tidak dapat dibayar.', true);
        }
        $nextStep = max(2, (int)$ord['step_index']);
        $nextStatus = $nextStep >= 3 ? (string)$ord['status'] : 'data_terkirim';
        $pdo->prepare('UPDATE orders SET payment_status = ?, step_index = ?, status = ? WHERE id = ?')
            ->execute(['lunas', $nextStep, $nextStatus, $orderId]);
        $pdo->prepare('UPDATE invoices SET payment_status = ?, paid_at = NOW() WHERE order_id = ?')
            ->execute(['lunas', $orderId]);
        create_notification(
            'admin',
            null,
            'payment',
            'Pembayaran Masuk: ' . $orderNo,
            $user_name . ' mengonfirmasi pembayaran ' . format_rupiah($ord['total_price']) . '.',
            '/Admin/MAIN_A/Order.php?order=' . urlencode($orderNo),
            $orderId
        );
        redirect_tracking_with_toast($orderNo, 'Konfirmasi pembayaran berhasil! Silakan lengkapi Data Acara pada Step 3.');
    }

    // 2. Regular: Simpan / Edit Data Acara
    if ($action === 'simpan_acara' && ($ord['type'] ?? '') !== 'custom') {
        if (($ord['status'] ?? '') === 'dibatalkan' || !empty($ord['refund_status'])) {
            redirect_tracking_with_toast($orderNo, 'Data acara tidak dapat diubah karena pesanan dibatalkan atau sedang refund.', true);
        }
        $kat = trim((string)($_POST['kategori_acara'] ?? 'Pernikahan'));
        $namaAcara = trim((string)($_POST['nama_acara'] ?? ''));
        $pria = trim((string)($_POST['nama_mempelai_pria'] ?? ''));
        $wanita = trim((string)($_POST['nama_mempelai_wanita'] ?? ''));
        $ortu = trim((string)($_POST['nama_orang_tua'] ?? ''));
        $info1 = trim((string)($_POST['info_khusus_1'] ?? ''));
        $info2 = trim((string)($_POST['info_khusus_2'] ?? ''));
        $tgl = trim((string)($_POST['tanggal_acara'] ?? ''));
        $wkt = trim((string)($_POST['waktu_acara'] ?? ''));
        $lok = trim((string)($_POST['lokasi_acara'] ?? ''));
        $alamat = trim((string)($_POST['alamat_lengkap'] ?? ''));
        $maps = trim((string)($_POST['link_google_maps'] ?? ''));
        $catatan = trim((string)($_POST['catatan_khusus'] ?? ''));

        $chkEv = $pdo->prepare('SELECT id FROM order_event_details WHERE order_id = ? LIMIT 1');
        $chkEv->execute([$orderId]);
        if ($chkEv->fetch()) {
            $pdo->prepare(
                'UPDATE order_event_details
                 SET kategori_acara=?, nama_acara=?, nama_mempelai_pria=?, nama_mempelai_wanita=?, nama_orang_tua=?,
                     info_khusus_1=?, info_khusus_2=?, tanggal_acara=?, waktu_acara=?, lokasi_acara=?, alamat_lengkap=?,
                     link_google_maps=?, catatan_khusus=?
                 WHERE order_id=?'
            )->execute([$kat, $namaAcara, $pria, $wanita, $ortu, $info1, $info2, $tgl !== '' ? $tgl : null, $wkt, $lok, $alamat, $maps, $catatan, $orderId]);
        } else {
            $pdo->prepare(
                'INSERT INTO order_event_details
                 (order_id, kategori_acara, nama_acara, nama_mempelai_pria, nama_mempelai_wanita, nama_orang_tua,
                  info_khusus_1, info_khusus_2, tanggal_acara, waktu_acara, lokasi_acara, alamat_lengkap, link_google_maps, catatan_khusus)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$orderId, $kat, $namaAcara, $pria, $wanita, $ortu, $info1, $info2, $tgl !== '' ? $tgl : null, $wkt, $lok, $alamat, $maps, $catatan]);
        }

        if (($ord['payment_status'] ?? '') === 'lunas' && (int)$ord['step_index'] < 3) {
            $pdo->prepare('UPDATE orders SET step_index = 3, status = ? WHERE id = ?')->execute(['diproses', $orderId]);
        }
        redirect_tracking_with_toast($orderNo, 'Data rincian acara berhasil disimpan dan diteruskan ke tim desainer!');
    }

    // 3. Regular: Pembatalan & Refund
    if ($action === 'batal_pesanan' && ($ord['type'] ?? '') !== 'custom') {
        $hasRef = !empty($ord['refund_status']);
        if (($ord['status'] ?? '') === 'dibatalkan' || $hasRef || (int)$ord['step_index'] >= 3) {
            redirect_tracking_with_toast($orderNo, 'Pesanan tidak dapat dibatalkan karena sudah masuk pengerjaan atau sedang diproses refund.', true);
        }
        $alasan = trim((string)($_POST['alasan_batal'] ?? 'Dibatalkan oleh pemesan'));
        $catatan = trim((string)($_POST['catatan_batal'] ?? ''));

        if (($ord['payment_status'] ?? '') === 'lunas') {
            $bank = trim((string)($_POST['bank_name'] ?? ''));
            $rek = trim((string)($_POST['account_number'] ?? ''));
            $an = trim((string)($_POST['account_name'] ?? ''));
            if ($bank === '' || $rek === '' || $an === '') {
                redirect_tracking_with_toast($orderNo, 'Mohon lengkapi data rekening bank tujuan refund.', true);
            }
            $pdo->prepare(
                'INSERT INTO refund_requests (order_id, user_id, order_number, customer_name, customer_phone, bank_name, account_number, account_name, refund_amount, reason, notes, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            )->execute([$orderId, $user_id, $orderNo, $user_name, $user_phone, $bank, $rek, $an, (int)round((float)$ord['total_price']), $alasan, $catatan, 'diajukan']);

            $pdo->prepare(
                'UPDATE orders SET status = ?, cancel_reason = ?, cancel_details = ?, cancelled_at = NOW(), refund_status = ?, refund_amount = ? WHERE id = ?'
            )->execute(['dibatalkan', $alasan, $catatan, 'diajukan', (int)round((float)$ord['total_price']), $orderId]);
        } else {
            $pdo->prepare(
                'UPDATE orders SET status = ?, cancel_reason = ?, cancel_details = ?, cancelled_at = NOW() WHERE id = ?'
            )->execute(['dibatalkan', $alasan, $catatan, $orderId]);
        }
        $pdo->prepare('UPDATE invoices SET payment_status = ? WHERE order_id = ?')->execute(['dibatalkan', $orderId]);

        create_notification(
            'admin',
            null,
            'refund',
            'Pembatalan Pesanan: ' . $orderNo,
            $user_name . ' membatalkan pesanan ' . $orderNo . (($ord['payment_status'] ?? '') === 'lunas' ? ' dan mengajukan refund.' : '.'),
            '/Admin/MAIN_A/Order.php?order=' . urlencode($orderNo),
            $orderId
        );
        redirect_tracking_with_toast($orderNo, ($ord['payment_status'] ?? '') === 'lunas' ? 'Pesanan dibatalkan & pengajuan refund berhasil dikirim ke Admin.' : 'Pesanan berhasil dibatalkan.');
    }

    // 4. Custom: Approve Offer (Step 3 -> Step 4)
    if ($action === 'custom_approve_offer' && ($ord['type'] ?? '') === 'custom') {
        $offerId = (int)($_POST['offer_id'] ?? 0);
        $b = build_custom_order_bundle($orderId);
        if (!$b || !$b['latestOffer'] || (int)$b['latestOffer']['id'] !== $offerId || ($b['latestOffer']['status'] ?? '') !== 'dikirim') {
            redirect_tracking_with_toast($orderNo, 'Penawaran tidak valid atau sudah diproses.', true);
        }
        $off = $b['latestOffer'];
        $ts = $b['detail']['step_timestamps'];
        $ts['3'] = date('Y-m-d H:i:s');

        $pdo->prepare('UPDATE custom_offers SET status = ?, decided_at = NOW(), decided_by_user_id = ? WHERE id = ?')->execute(['disetujui', $user_id, $offerId]);
        $pdo->prepare(
            'UPDATE custom_order_details
             SET custom_step = 4, custom_substatus = ?, approved_offer_id = ?, offer_approved_at = NOW(), offer_approved_by = ?, approved_offer_snapshot_json = ?, step_timestamps_json = ?
             WHERE order_id = ?'
        )->execute([
            'menunggu_pembayaran',
            $offerId,
            $user_id,
            json_encode($off, JSON_UNESCAPED_UNICODE),
            json_encode($ts, JSON_UNESCAPED_UNICODE),
            $orderId,
        ]);
        $pdo->prepare('UPDATE orders SET total_price = ?, status = ?, step_index = 2 WHERE id = ?')
            ->execute([(int)round((float)$off['total_price']), 'konsultasi', $orderId]);

        // Ensure invoice exists with updated total
        $chkInv = $pdo->prepare('SELECT id FROM invoices WHERE order_id = ? LIMIT 1');
        $chkInv->execute([$orderId]);
        if ($chkInv->fetch()) {
            $pdo->prepare('UPDATE invoices SET subtotal = ?, discount_amount = ?, total_amount = ?, payment_status = ? WHERE order_id = ?')
                ->execute([
                    (int)round((float)$off['base_design_price'] + (float)$off['additional_features_price'] + (float)$off['other_fee']),
                    (int)round((float)$off['discount_amount']),
                    (int)round((float)$off['total_price']),
                    'pending',
                    $orderId,
                ]);
        } else {
            $pdo->prepare(
                'INSERT INTO invoices (invoice_number, order_id, subtotal, discount_amount, total_amount, payment_status, issued_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())'
            )->execute([
                generate_invoice_number($orderNo),
                $orderId,
                (int)round((float)$off['base_design_price'] + (float)$off['additional_features_price'] + (float)$off['other_fee']),
                (int)round((float)$off['discount_amount']),
                (int)round((float)$off['total_price']),
                'pending',
            ]);
        }

        add_custom_status_log($orderId, 4, 'Penawaran Disetujui — Menunggu Pembayaran', 'customer', $user_name . ' menyetujui Penawaran v' . $off['version'] . ' (' . format_rupiah($off['total_price']) . ').');
        create_notification(
            'admin',
            null,
            'custom',
            'Penawaran Custom Disetujui: ' . $orderNo,
            $user_name . ' menyetujui penawaran v' . $off['version'] . ' senilai ' . format_rupiah($off['total_price']) . '.',
            '/Admin/MAIN_A/Layanan%20Custom.php?view=detail&order=' . urlencode($orderNo),
            $orderId
        );
        redirect_tracking_with_toast($orderNo, 'Penawaran resmi berhasil disetujui! Tahap Pembayaran Full Payment 100% kini terbuka.');
    }

    // 5. Custom: Request Offer Revision
    if ($action === 'custom_request_offer_revision' && ($ord['type'] ?? '') === 'custom') {
        $offerId = (int)($_POST['offer_id'] ?? 0);
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));
        $b = build_custom_order_bundle($orderId);
        if (!$b || !$b['latestOffer'] || (int)$b['latestOffer']['id'] !== $offerId || ($b['latestOffer']['status'] ?? '') !== 'dikirim' || $reason === '') {
            redirect_tracking_with_toast($orderNo, 'Gagal mengirim permintaan revisi penawaran.', true);
        }
        $pdo->prepare('UPDATE custom_offers SET status = ?, rejection_reason = ?, decided_at = NOW(), decided_by_user_id = ? WHERE id = ?')
            ->execute(['revisi_diminta', $reason, $user_id, $offerId]);
        $pdo->prepare('UPDATE custom_order_details SET custom_substatus = ? WHERE order_id = ?')
            ->execute(['penawaran_revisi', $orderId]);
        add_custom_status_log($orderId, 3, 'Revisi Penawaran Diminta', 'customer', $user_name . ' meminta revisi penawaran: ' . $reason);
        create_notification(
            'admin',
            null,
            'custom',
            'Revisi Penawaran Diminta: ' . $orderNo,
            $user_name . ' meminta penyesuaian penawaran: ' . mb_substr($reason, 0, 120),
            '/Admin/MAIN_A/Layanan%20Custom.php?view=detail&order=' . urlencode($orderNo),
            $orderId
        );
        redirect_tracking_with_toast($orderNo, 'Permintaan revisi penawaran telah dikirim ke Admin.');
    }

    // 6. Custom: Submit Full Payment Confirmation
    if ($action === 'custom_submit_payment' && ($ord['type'] ?? '') === 'custom') {
        $b = build_custom_order_bundle($orderId);
        $method = trim((string)($_POST['payment_method'] ?? 'QRIS LilinNawa (Full Payment)'));
        $ref = trim((string)($_POST['payment_reference'] ?? ''));
        if (!$b || empty($b['canPay']) || $ref === '') {
            redirect_tracking_with_toast($orderNo, 'Pembayaran belum dapat dikirim atau referensi kosong.', true);
        }
        $pdo->prepare(
            'UPDATE custom_order_details
             SET custom_payment_status = ?, payment_method = ?, payment_reference = ?, payment_submitted_at = NOW(), payment_rejected_reason = ?
             WHERE order_id = ?'
        )->execute(['menunggu_verifikasi', $method, $ref, '', $orderId]);
        add_custom_status_log($orderId, 4, 'Konfirmasi Full Payment Dikirim', 'customer', $user_name . ' mengirim bukti Full Payment (' . $method . ' — ' . $ref . ').');
        create_notification(
            'admin',
            null,
            'payment',
            'Konfirmasi Pembayaran Custom: ' . $orderNo,
            $user_name . ' mengirim bukti Full Payment (' . $method . ' — ' . $ref . ').',
            '/Admin/MAIN_A/Layanan%20Custom.php?view=detail&order=' . urlencode($orderNo),
            $orderId
        );
        redirect_tracking_with_toast($orderNo, 'Konfirmasi Full Payment 100% berhasil dikirim! Menunggu verifikasi Admin.');
    }

    // 7. Custom: Approve Design for Finalization (Step 6/7 -> Step 8)
    if ($action === 'custom_approve_design' && ($ord['type'] ?? '') === 'custom') {
        $b = build_custom_order_bundle($orderId);
        if (!$b || empty($b['previews']) || !empty($b['hasOpenRevision']) || !empty($b['detail']['design_approved_at'])) {
            redirect_tracking_with_toast($orderNo, 'Preview belum dapat disetujui saat ini.', true);
        }
        $ts = $b['detail']['step_timestamps'];
        $ts['6'] = $ts['6'] ?? date('Y-m-d H:i:s');
        $ts['7'] = date('Y-m-d H:i:s');

        $pdo->prepare(
            'UPDATE custom_order_details
             SET design_approved_at = NOW(), custom_step = 8, custom_substatus = ?, step_timestamps_json = ?
             WHERE order_id = ?'
        )->execute(['desain_disetujui', json_encode($ts, JSON_UNESCAPED_UNICODE), $orderId]);
        $pdo->prepare('UPDATE orders SET status = ?, step_index = 4 WHERE id = ?')->execute(['undangan_jadi', $orderId]);

        add_custom_status_log($orderId, 8, 'Desain Disetujui untuk Finalisasi', 'customer', $user_name . ' menyetujui preview desain untuk finalisasi.');
        create_notification(
            'admin',
            null,
            'custom',
            'Desain Custom Disetujui: ' . $orderNo,
            $user_name . ' menyetujui preview desain. Silakan terbitkan Link Undangan Final pada Step 8.',
            '/Admin/MAIN_A/Layanan%20Custom.php?view=detail&order=' . urlencode($orderNo),
            $orderId
        );
        redirect_tracking_with_toast($orderNo, 'Desain berhasil disetujui! Tim Admin akan segera menerbitkan Link Undangan Final Anda.');
    }

    // 8. Custom: Request Design Revision (Step 7)
    if ($action === 'custom_request_revision' && ($ord['type'] ?? '') === 'custom') {
        $b = build_custom_order_bundle($orderId);
        $notes = trim((string)($_POST['revision_notes'] ?? ''));
        if (!$b || empty($b['previews']) || !empty($b['hasOpenRevision']) || (int)$b['remainingRevisions'] <= 0 || $notes === '') {
            redirect_tracking_with_toast($orderNo, 'Revisi tidak dapat diajukan (kuota habis, revisi aktif masih terbuka, atau catatan kosong).', true);
        }
        $revNum = (int)$b['usedRevisions'] + 1;
        $pdo->prepare(
            'INSERT INTO custom_revisions (order_id, revision_number, user_id, notes, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())'
        )->execute([$orderId, $revNum, $user_id, $notes, 'diminta']);
        $pdo->prepare('UPDATE custom_order_details SET custom_step = 7, custom_substatus = ? WHERE order_id = ?')
            ->execute(['revisi', $orderId]);
        $pdo->prepare('UPDATE orders SET status = ?, step_index = 3 WHERE id = ?')->execute(['diproses', $orderId]);

        add_custom_status_log($orderId, 7, 'Revisi Desain #' . $revNum . ' Diminta', 'customer', $user_name . ' mengajukan Revisi #' . $revNum . ': ' . $notes);
        create_notification(
            'admin',
            null,
            'custom',
            'Revisi Desain Custom #' . $revNum . ': ' . $orderNo,
            $user_name . ' mengirim catatan revisi: ' . mb_substr($notes, 0, 120),
            '/Admin/MAIN_A/Layanan%20Custom.php?view=detail&order=' . urlencode($orderNo),
            $orderId
        );
        redirect_tracking_with_toast($orderNo, 'Permintaan Revisi #' . $revNum . ' telah dikirim ke desainer.');
    }

    // 9. Custom: Request Cancellation / Refund
    if ($action === 'custom_request_refund' && ($ord['type'] ?? '') === 'custom') {
        $b = build_custom_order_bundle($orderId);
        $reason = trim((string)($_POST['refund_reason'] ?? ''));
        $notes = trim((string)($_POST['refund_notes'] ?? ''));
        if (!$b || ($b['refundMode'] ?? 'none') === 'none' || $reason === '') {
            redirect_tracking_with_toast($orderNo, 'Pengajuan pembatalan/refund tidak tersedia untuk pesanan ini.', true);
        }

        if ($b['refundMode'] === 'cancel_unpaid') {
            $pdo->prepare('UPDATE orders SET status = ?, cancel_reason = ?, cancel_details = ?, cancelled_at = NOW() WHERE id = ?')
                ->execute(['dibatalkan', $reason, $notes, $orderId]);
            $pdo->prepare('UPDATE custom_order_details SET custom_substatus = ? WHERE order_id = ?')->execute(['dibatalkan', $orderId]);
            $pdo->prepare('UPDATE invoices SET payment_status = ? WHERE order_id = ?')->execute(['dibatalkan', $orderId]);
            add_custom_status_log($orderId, (int)$b['detail']['custom_step'], 'Pesanan Custom Dibatalkan', 'customer', $user_name . ' membatalkan pesanan Custom sebelum pembayaran: ' . $reason);
            redirect_tracking_with_toast($orderNo, 'Pesanan Custom berhasil dibatalkan.');
        }

        $bank = trim((string)($_POST['bank_name'] ?? ''));
        $rek = trim((string)($_POST['account_number'] ?? ''));
        $an = trim((string)($_POST['account_name'] ?? ''));
        if ($bank === '' || $rek === '' || $an === '') {
            redirect_tracking_with_toast($orderNo, 'Mohon lengkapi data rekening bank tujuan refund.', true);
        }
        $stage = ($b['refundMode'] === 'during_work') ? 'saat_pengerjaan' : 'sebelum_pengerjaan';
        $reqAmount = (int)round((float)($ord['total_price'] ?? 0));

        $pdo->prepare(
            'INSERT INTO custom_refund_requests (order_id, user_id, order_number, customer_name, customer_phone, refund_stage, requested_amount, approved_amount, bank_name, account_number, account_name, reason, notes, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, NOW())'
        )->execute([$orderId, $user_id, $orderNo, $user_name, $user_phone, $stage, $reqAmount, $bank, $rek, $an, $reason, $notes, 'diajukan']);

        add_custom_status_log($orderId, (int)$b['detail']['custom_step'], 'Pengajuan Refund Custom', 'customer', $user_name . ' mengajukan refund Custom (' . $stage . '): ' . $reason);
        create_notification(
            'admin',
            null,
            'refund',
            'Pengajuan Refund Custom: ' . $orderNo,
            $user_name . ' mengajukan refund Custom (' . format_rupiah($reqAmount) . ').',
            '/Admin/MAIN_A/Layanan%20Custom.php?view=detail&order=' . urlencode($orderNo),
            $orderId
        );
        redirect_tracking_with_toast($orderNo, 'Pengajuan refund Custom berhasil dikirim untuk ditinjau Admin.');
    }
}

$sidebarCounts = get_user_sidebar_counts($user_id, $user_phone);
$unread_chat = $sidebarCounts['unread_chat'];
$unread_notif = $sidebarCounts['unread_notif'];

$ordStmt = $pdo->prepare(
    'SELECT o.*, e.kategori_acara, e.nama_acara, e.nama_mempelai_pria, e.nama_mempelai_wanita, e.nama_orang_tua,
            e.info_khusus_1, e.info_khusus_2, e.tanggal_acara, e.waktu_acara, e.lokasi_acara, e.alamat_lengkap,
            e.link_google_maps, e.catatan_khusus
     FROM orders o
     LEFT JOIN order_event_details e ON e.order_id = o.id
     WHERE o.user_id = ?
     ORDER BY o.id DESC'
);
$ordStmt->execute([$user_id]);
$orders = $ordStmt->fetchAll();

$requestedOrderNum = trim((string)($_GET['order'] ?? ''));
$active_order = null;
foreach ($orders as $o) {
    if ($requestedOrderNum !== '' && $o['order_number'] === $requestedOrderNum) {
        $active_order = $o;
        break;
    }
}
if ($active_order === null && !empty($orders)) {
    $active_order = $orders[0];
}

$custom_bundle = null;
$active_refund = null;
$is_cancelled = false;
$has_refund = false;
$is_locked_at_work = false;
$can_cancel = false;
$can_edit_acara = false;

if ($active_order) {
    $is_cancelled = (($active_order['status'] ?? '') === 'dibatalkan');
    $has_refund = !empty($active_order['refund_status']);
    $is_locked_at_work = ((int)($active_order['step_index'] ?? 0) >= 3);
    $can_cancel = !$is_cancelled && !$has_refund && !$is_locked_at_work;
    $can_edit_acara = !$is_cancelled && !$has_refund;

    if (($active_order['type'] ?? '') === 'custom') {
        $custom_bundle = build_custom_order_bundle((int)$active_order['id']);
    } elseif ($has_refund) {
        $rfStmt = $pdo->prepare('SELECT * FROM refund_requests WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $rfStmt->execute([(int)$active_order['id']]);
        $active_refund = $rfStmt->fetch() ?: null;
    }
}

$cacheBuster = '20260401';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status &amp; Pelacakan Order - LilinNawa</title>
    <link rel="stylesheet" href="../sidebar.css?v=<?= e($cacheBuster) ?>">
    <link rel="stylesheet" href="status_trackingorder.css?v=<?= e($cacheBuster) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .modal-overlay {
            display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.65); backdrop-filter: blur(4px);
            z-index: 9999; align-items: center; justify-content: center; padding: 16px;
        }
        .modal-content {
            background: #FFFFFF; width: 100%; max-width: 620px; max-height: 90vh; overflow-y: auto;
            border-radius: 20px; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); box-sizing: border-box;
        }
        .btn-action-pill {
            padding: 8px 14px; border-radius: 10px; font-size: 12px; font-weight: 700; border: none;
            cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s ease;
        }
        .toast-banner {
            padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-size: 13px; font-weight: 600;
            display: flex; align-items: center; gap: 10px;
        }
        .toast-success { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
        .toast-warning { background: #FFFBEB; color: #92400E; border: 1px solid #FDE68A; }
        .tracking-main-responsive {
            padding: 24px; width: calc(100% - 290px); max-width: none; margin-left: 290px; margin-right: 0;
            box-sizing: border-box; min-width: 0;
        }
        @media (max-width: 960px) {
            .tracking-main-responsive { width: 100%; margin-left: 0; padding: 16px; }
        }
    </style>
</head>
<body style="margin:0; font-family:'Plus Jakarta Sans',sans-serif; background-color:#F5F2EA; color:#1F2937;">
    <?php include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

    <main class="user-main-content tracking-main-responsive">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
            <div>
                <h1 style="font-family:'Playfair Display',serif; font-size:26px; color:#111827; margin:0;">
                    Status &amp; Pelacakan Undangan Digital
                </h1>
                <p style="font-size:13px; color:#6B7280; margin:4px 0 0;">
                    Pantau tahapan pengerjaan undangan, kelengkapan data acara, pembayaran, dan penerimaan link website resmi Anda.
                </p>
            </div>
        </div>

        <?php if ($success_toast !== ''): ?>
        <div class="toast-banner toast-success">
            <span style="font-size:18px;">✓</span>
            <div><?= e($success_toast) ?></div>
        </div>
        <?php endif; ?>

        <?php if ($error_toast !== ''): ?>
        <div class="toast-banner toast-warning">
            <span style="font-size:18px;">⚠️</span>
            <div><?= e($error_toast) ?></div>
        </div>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
        <div style="background:#FFF; padding:48px 24px; text-align:center; border-radius:20px; border:1px solid #E5E7EB;">
            <div style="font-size:48px; margin-bottom:12px;">📦</div>
            <h3 style="font-family:'Playfair Display',serif; font-size:22px; color:#111827;">Belum Ada Pesanan Aktif</h3>
            <p style="color:#6B7280; font-size:13px; margin:8px 0 20px;">Silakan pilih desain di Katalog Template untuk memulai pemesanan undangan digital Anda.</p>
            <a href="Katalog%20Template.php" class="btn-action-pill" style="background:#701C2F; color:#FFF; padding:12px 24px; font-size:13px;">Pilih Template Desain 🚀</a>
        </div>
        <?php else:
            $curr_step = (int)($active_order['step_index'] ?? 0);
        ?>

        <div class="order-selector-tabs" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
            <?php foreach ($orders as $ord):
                $isActiveTab = ($ord['order_number'] === $active_order['order_number']);
            ?>
            <a href="Status%20&%20TrackingOrder.php?order=<?= urlencode((string)$ord['order_number']) ?>"
               class="order-tab-pill <?= $isActiveTab ? 'active' : '' ?>"
               style="padding:10px 18px; border-radius:14px; font-size:12.5px; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:6px; border:1px solid <?= $isActiveTab ? '#701C2F' : '#E5E7EB' ?>; background:<?= $isActiveTab ? '#701C2F' : '#FFF' ?>; color:<?= $isActiveTab ? '#FFF' : '#374151' ?>;">
                <span><?= e($ord['order_number']) ?></span>
                <span style="font-size:11px; opacity:0.85;">(<?= e($ord['template_name']) ?>)</span>
                <?php if (($ord['type'] ?? '') === 'custom'): ?>
                    <span style="background:#D4AF37; color:#501320; font-size:9px; font-weight:800; padding:1px 6px; border-radius:99px;">Custom</span>
                <?php endif; ?>
                <?php if (!empty($ord['result_link'])): ?>
                    <span style="background:#059669; color:#FFF; font-size:9px; padding:1px 6px; border-radius:99px;">Web Jadi ↗</span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>

        <?php if (($active_order['type'] ?? '') === 'custom' && $custom_bundle): ?>
            <?php include dirname(__DIR__, 2) . '/includes/user-custom-tracking-view.php'; ?>
        <?php else: ?>
        <div class="tracking-card" style="background:#FFFFFF; border-radius:20px; border:1px solid #E5E7EB; padding:24px; box-shadow:0 4px 16px rgba(0,0,0,0.03);">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px; border-bottom:1px solid #E5E7EB; padding-bottom:18px;">
                <div>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="font-size:24px; font-weight:800; color:#701C2F; font-family:'Playfair Display',serif;">
                            <?= e($active_order['order_number']) ?>
                        </span>
                        <span style="background:#FAF3DE; color:#701C2F; font-size:11px; font-weight:800; padding:3px 8px; border-radius:6px; border:1px solid #E5D7B7;">
                            <?= e($active_order['kategori_acara'] ?: 'Pernikahan') ?>
                        </span>
                    </div>
                    <div style="font-size:13px; color:#4B5563; margin-top:4px;">
                        Paket: <strong><?= e($active_order['template_name']) ?></strong> &bull; Total: <strong><?= e(format_rupiah($active_order['total_price'])) ?></strong>
                        &bull; Status Pembayaran:
                        <?php if (($active_order['payment_status'] ?? '') === 'lunas'): ?>
                            <strong style="color:#059669;">LUNAS ✓</strong>
                        <?php else: ?>
                            <strong style="color:#D97706;">MENUNGGU PEMBAYARAN ⏳</strong>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                    <?php if (($active_order['payment_status'] ?? '') !== 'lunas' && !$is_cancelled && !$has_refund): ?>
                    <button type="button" onclick="openModal('modalPembayaran')" class="btn-action-pill" style="background:#059669; color:#FFFFFF; box-shadow:0 4px 12px rgba(5, 150, 105, 0.25);">
                        💳 Bayar Sekarang / QRIS
                    </button>
                    <?php endif; ?>

                    <button type="button" onclick="openModal('modalInvoice')" class="btn-action-pill" style="background:#FAF3DE; color:#701C2F; border:1px solid #E2D4B0; font-weight:700;">
                        🧾 Invoice Pembelian
                    </button>

                    <?php if ($can_edit_acara): ?>
                    <button type="button" onclick="openModal('modalEditAcara')" class="btn-action-pill" style="background:#FFFFFF; color:#374151; border:1px solid #D1D5DB;">
                        ✏️ Edit Data Acara
                    </button>
                    <?php elseif ($has_refund): ?>
                    <div style="background:#F3F4F6; color:#9CA3AF; border:1px solid #E5E7EB; padding:8px 12px; border-radius:10px; font-size:11px; font-weight:700; display:inline-flex; align-items:center; gap:5px;">
                        🔒 Edit Data Acara Terkunci (Dalam Proses Refund)
                    </div>
                    <?php endif; ?>

                    <?php if ($can_cancel): ?>
                    <button type="button" onclick="openModal('modalBatalPesanan')" class="btn-action-pill" style="background:#FFF1F2; color:#BE123C; border:1px solid #FECDD3;">
                        🚫 <?= ($active_order['payment_status'] ?? '') === 'lunas' ? 'Batalkan & Ajukan Refund 💸' : 'Batalkan Pesanan' ?>
                    </button>
                    <?php elseif ($has_refund): ?>
                    <div style="background:#ECFDF5; color:#065F46; border:1px solid #A7F3D0; padding:8px 12px; border-radius:10px; font-size:11px; font-weight:700; display:inline-flex; align-items:center; gap:5px;">
                        ✓ Refund Sedang Berjalan (Tidak Dapat Mengajukan Ulang)
                    </div>
                    <?php elseif ($is_locked_at_work && !$is_cancelled): ?>
                    <div style="background:#F3F4F6; color:#6B7280; border:1px solid #D1D5DB; padding:8px 12px; border-radius:10px; font-size:11px; font-weight:700; display:inline-flex; align-items:center; gap:5px;">
                        🔒 Pengerjaan Dimulai (Mulai Step 4 Tidak Bisa Dibatalkan)
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($is_cancelled): ?>
            <div style="background:#FFF1F2; border:1.5px solid #FECDD3; border-radius:16px; padding:18px; margin:20px 0; color:#9F1239;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="font-size:20px;">⚠️</span>
                    <strong style="font-size:15px;">Pesanan Ini Telah Dibatalkan</strong>
                </div>
                <p style="font-size:12px; margin:6px 0 0 0; line-height:1.5;">
                    Alasan: <strong><?= e($active_order['cancel_reason'] ?: 'Dibatalkan oleh pemesan') ?></strong>
                    <?php if (!empty($active_order['cancel_details'])): ?>
                        (<?= e($active_order['cancel_details']) ?>)
                    <?php endif; ?>
                </p>
                <div style="font-size:11px; color:#BE123C; margin-top:6px;">
                    Waktu Pembatalan: <?= e($active_order['cancelled_at'] ?: 'Baru saja') ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($has_refund):
                $r_stat = (string)($active_order['refund_status'] ?: 'diajukan');
                $r_bank = (string)($active_refund['bank_name'] ?? 'BCA');
                $r_rek  = (string)($active_refund['account_number'] ?? '-');
                $r_an   = (string)($active_refund['account_name'] ?? $active_order['customer_name']);
                $r_nom  = (float)($active_order['refund_amount'] ?: $active_order['total_price']);
                $rBoxStyle = 'background:#F8FAFC; border:2px solid #CBD5E1; color:#334155;';
                if ($r_stat === 'diajukan') $rBoxStyle = 'background:#FFFBEB; border:2px solid #F59E0B; color:#92400E;';
                elseif ($r_stat === 'disetujui') $rBoxStyle = 'background:#EFF6FF; border:2px solid #3B82F6; color:#1E40AF;';
                elseif ($r_stat === 'diproses_transfer') $rBoxStyle = 'background:#F5F3FF; border:2px solid #8B5CF6; color:#5B21B6;';
                elseif ($r_stat === 'selesai') $rBoxStyle = 'background:#ECFDF5; border:2px solid #10B981; color:#064E3B;';
                elseif ($r_stat === 'ditolak') $rBoxStyle = 'background:#FFF1F2; border:2px solid #F43F5E; color:#9F1239;';
                $s1Done = in_array($r_stat, ['disetujui', 'diproses_transfer', 'selesai'], true);
                $s2Done = in_array($r_stat, ['diproses_transfer', 'selesai'], true);
                $s3Done = ($r_stat === 'selesai');
            ?>
            <div style="<?= e($rBoxStyle) ?> border-radius:16px; padding:20px; margin:20px 0;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; border-bottom:1.5px solid rgba(0,0,0,0.08); padding-bottom:14px; margin-bottom:16px;">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <span style="font-size:26px;">💸</span>
                        <div>
                            <strong style="font-size:16px; display:block; font-weight:800;">Pelacakan Status Pengajuan Refund Pelanggan</strong>
                            <div style="margin-top:4px; font-size:11px; font-weight:800;">
                                Status Saat Ini: <?= e(strtoupper(str_replace('_', ' ', $r_stat))) ?>
                            </div>
                        </div>
                    </div>
                    <div style="font-size:18px; font-weight:800; font-family:'Playfair Display',serif; color:#701C2F; background:#FFF; padding:6px 14px; border-radius:10px; border:1px solid #E5E7EB;">
                        <?= e(format_rupiah($r_nom)) ?>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(130px, 1fr)); gap:10px; margin-bottom:14px; text-align:center;">
                    <div style="padding:12px 10px; border-radius:12px; font-size:11px; <?= $r_stat === 'diajukan' ? 'background:#FEF3C7; border:2px solid #F59E0B;' : ($s1Done ? 'background:#FDF6E2; border:1.5px solid #FCD34D;' : 'background:#FFF; border:1px solid #E5E7EB;') ?>">
                        <div style="width:22px; height:22px; border-radius:50%; margin:0 auto 6px; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:800; <?= $r_stat === 'diajukan' ? 'background:#F59E0B; color:#FFF;' : ($s1Done ? 'background:#D97706; color:#FFF;' : 'background:#E5E7EB; color:#9CA3AF;') ?>"><?= $s1Done ? '✓' : '1' ?></div>
                        <span style="font-weight:800; color:#B45309; display:block; font-size:12px;">1. Diajukan</span>
                        <small style="color:#92400E; font-size:10.5px; font-weight:600;">Form Terkirim</small>
                    </div>
                    <div style="padding:12px 10px; border-radius:12px; font-size:11px; <?= $r_stat === 'disetujui' ? 'background:#DBEAFE; border:2px solid #2563EB;' : ($s2Done ? 'background:#EFF6FF; border:1.5px solid #93C5FD;' : 'background:#FFF; border:1px solid #E5E7EB;') ?>">
                        <div style="width:22px; height:22px; border-radius:50%; margin:0 auto 6px; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:800; <?= $r_stat === 'disetujui' ? 'background:#2563EB; color:#FFF;' : ($s2Done ? 'background:#1D4ED8; color:#FFF;' : 'background:#E5E7EB; color:#9CA3AF;') ?>"><?= $s2Done ? '✓' : '2' ?></div>
                        <span style="font-weight:800; color:#1E40AF; display:block; font-size:12px;">2. Disetujui</span>
                        <small style="color:#1D4ED8; font-size:10.5px; font-weight:600;">Verifikasi Admin</small>
                    </div>
                    <div style="padding:12px 10px; border-radius:12px; font-size:11px; <?= $r_stat === 'diproses_transfer' ? 'background:#EDE9FE; border:2px solid #7C3AED;' : ($s3Done ? 'background:#F5F3FF; border:1.5px solid #C4B5FD;' : 'background:#FFF; border:1px solid #E5E7EB;') ?>">
                        <div style="width:22px; height:22px; border-radius:50%; margin:0 auto 6px; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:800; <?= $r_stat === 'diproses_transfer' ? 'background:#7C3AED; color:#FFF;' : ($s3Done ? 'background:#6D28D9; color:#FFF;' : 'background:#E5E7EB; color:#9CA3AF;') ?>"><?= $s3Done ? '✓' : '3' ?></div>
                        <span style="font-weight:800; color:#6D28D9; display:block; font-size:12px;">3. Proses Transfer</span>
                        <small style="color:#5B21B6; font-size:10.5px; font-weight:600;">Bagian Keuangan</small>
                    </div>
                    <div style="padding:12px 10px; border-radius:12px; font-size:11px; <?= $r_stat === 'selesai' ? 'background:#D1FAE5; border:2px solid #059669;' : 'background:#FFF; border:1px solid #E5E7EB;' ?>">
                        <div style="width:22px; height:22px; border-radius:50%; margin:0 auto 6px; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:800; <?= $r_stat === 'selesai' ? 'background:#059669; color:#FFF;' : 'background:#E5E7EB; color:#9CA3AF;' ?>"><?= $r_stat === 'selesai' ? '✓' : '4' ?></div>
                        <span style="font-weight:800; color:#065F46; display:block; font-size:12px;">4. Selesai</span>
                        <small style="color:#047857; font-size:10.5px; font-weight:600;">Dana Masuk Rekening</small>
                    </div>
                </div>

                <div style="background:#FFF; padding:12px 16px; border-radius:12px; border:1px solid #A7F3D0; font-size:12px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                    <div>Bank: <strong><?= e($r_bank) ?></strong></div>
                    <div>No Rekening: <strong style="font-family:monospace;"><?= e($r_rek) ?></strong></div>
                    <div>Atas Nama: <strong><?= e($r_an) ?></strong></div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!$is_cancelled): ?>
            <div class="steps-container" style="display:flex; justify-content:space-between; margin:24px 0; position:relative; gap:10px; overflow-x:auto;">
                <div class="step-item step-1 <?= $curr_step > 0 ? 'completed' : ($curr_step === 0 ? 'active' : '') ?>">
                    <div class="step-number"><?= $curr_step > 0 ? '✓' : '1' ?></div>
                    <span class="step-title">Pilih Template</span>
                    <span class="step-desc">Template dipilih</span>
                </div>
                <div class="step-item step-2 <?= $curr_step > 1 ? 'completed' : ($curr_step === 1 ? 'active' : '') ?>">
                    <div class="step-number"><?= $curr_step > 1 ? '✓' : '2' ?></div>
                    <span class="step-title">Pembayaran / QRIS</span>
                    <span class="step-desc">Menunggu bayar QRIS</span>
                </div>
                <div class="step-item step-3 <?= $curr_step > 2 ? 'completed' : ($curr_step === 2 ? 'active' : '') ?>">
                    <div class="step-number"><?= $curr_step > 2 ? '✓' : '3' ?></div>
                    <span class="step-title">Data Acara</span>
                    <span class="step-desc">Wajib diisi lengkap</span>
                </div>
                <div class="step-item step-4 <?= $curr_step > 3 ? 'completed' : ($curr_step === 3 ? 'active' : '') ?>">
                    <div class="step-number"><?= $curr_step > 3 ? '✓' : '4' ?></div>
                    <span class="step-title">Pengerjaan</span>
                    <span class="step-desc">Desain &amp; Koding</span>
                </div>
                <div class="step-item step-5 <?= $curr_step > 4 ? 'completed' : ($curr_step === 4 ? 'active' : '') ?>">
                    <div class="step-number"><?= $curr_step > 4 ? '✓' : '5' ?></div>
                    <span class="step-title">Review Undangan</span>
                    <span class="step-desc">Cek preview web</span>
                </div>
                <div class="step-item step-6 <?= $curr_step >= 5 ? 'completed active' : '' ?>">
                    <div class="step-number"><?= $curr_step >= 5 ? '✓' : '6' ?></div>
                    <span class="step-title">Selesai &amp; Jadi</span>
                    <span class="step-desc">Siap disebarkan</span>
                </div>
            </div>

                <?php $safeResultLink = safe_http_url($active_order['result_link'] ?? ''); ?>
                <?php if ($safeResultLink !== ''): ?>
                <div style="background:#ECFDF5; border:2px solid #059669; border-radius:18px; padding:22px; margin:20px 0; box-shadow:0 6px 20px rgba(5,150,105,0.12);">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div style="width:44px; height:44px; background:#059669; color:#FFF; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:22px;">🌐</div>
                            <div>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <h4 style="font-family:'Playfair Display',serif; font-size:17px; font-weight:800; color:#064E3B; margin:0;">
                                        Tempat Penerimaan Link Website Undangan Anda
                                    </h4>
                                    <span style="background:#059669; color:#FFF; font-size:10px; font-weight:800; padding:3px 8px; border-radius:99px;">✓ Website Aktif &amp; Siap Disebar</span>
                                </div>
                                <p style="font-size:12px; color:#047857; margin:4px 0 0; line-height:1.4;">
                                    Tautan website undangan digital yang Anda beli telah disiapkan oleh admin LilinNawa dan siap dibagikan kepada seluruh tamu undangan!
                                </p>
                            </div>
                        </div>
                    </div>

                    <div style="background:#FFFFFF; border:1px solid #A7F3D0; border-radius:14px; padding:14px 18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                        <div style="display:flex; align-items:center; gap:10px; min-width:240px; flex:1;">
                            <span style="font-size:18px;">🔗</span>
                            <div>
                                <small style="font-size:10px; text-transform:uppercase; font-weight:700; color:#6B7280; display:block;">Link Website Undangan Digital Anda:</small>
                                <a href="<?= e($safeResultLink) ?>" target="_blank" rel="noopener noreferrer" id="resultLinkText" style="font-family:monospace; font-size:13px; font-weight:800; color:#047857; text-decoration:underline;">
                                    <?= e($safeResultLink) ?>
                                </a>
                            </div>
                        </div>

                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <a href="<?= e($safeResultLink) ?>" target="_blank" rel="noopener noreferrer" class="btn-action-pill" style="background:#047857; color:#FFF;">Buka Undangan ↗</a>
                            <button type="button" data-url="<?= e($safeResultLink) ?>" onclick="copyResultLink(this.dataset.url)" class="btn-action-pill" style="background:#E6FFFA; color:#047857; border:1px solid #38B2AC;">📋 Salin Link</button>
                            <a href="https://api.whatsapp.com/send?text=<?= rawurlencode("Halo! Kami mengundang Anda untuk hadir di acara kami. Silakan buka undangan digital resmi di tautan berikut:\n" . $safeResultLink . "\n\nTerima kasih!") ?>" target="_blank" rel="noopener noreferrer" class="btn-action-pill" style="background:#25D366; color:#FFF;">💬 Bagikan ke WA</a>
                            <button type="button" data-url="<?= e($safeResultLink) ?>" onclick="showQrModal(this.dataset.url)" class="btn-action-pill" style="background:#FAF3DE; color:#701C2F; border:1px solid #E2D4B0;">📱 QR Code</button>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div style="background:#FFFDF7; border:2px dashed #F59E0B; border-radius:18px; padding:20px; margin:20px 0;">
                    <div style="display:flex; align-items:flex-start; gap:12px;">
                        <div style="width:40px; height:40px; background:#FEF3C7; color:#D97706; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:20px;">⏳</div>
                        <div style="flex:1;">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <h4 style="font-family:'Playfair Display',serif; font-size:16px; font-weight:800; color:#701C2F; margin:0;">
                                    Tempat Penerimaan Link Website Undangan yang Dibelinya
                                </h4>
                                <span style="background:#FEF3C7; color:#92400E; font-size:10px; font-weight:800; padding:2px 8px; border-radius:99px; border:1px solid #FDE68A;">
                                    Sedang Dalam Pengerjaan Desainer
                                </span>
                            </div>
                            <p style="font-size:12px; color:#4B5563; margin:4px 0 10px; line-height:1.5;">
                                Link website resmi pesanan Anda sedang dikerjakan oleh tim desainer LilinNawa. Tautan web Anda akan otomatis muncul di kotak ini setelah admin mengunggah link website (pada Step 5: Review Undangan).
                            </p>
                            <div style="background:#FFF; padding:10px 14px; border-radius:10px; border:1px solid #E5E7EB; font-size:12px; display:inline-flex; align-items:center; gap:8px;">
                                <span style="color:#6B7280;">Estimasi Format Link Anda:</span>
                                <code style="color:#701C2F; font-weight:bold;">https://lilinawa.my.id/u/<?= e(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)($active_order['customer_name'] ?: 'undangan')))) ?></code>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>

            <div style="background:#FAF8F2; border-radius:14px; padding:20px; border:1px solid #E5E7EB; margin-top:20px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                    <div>
                        <h3 style="font-family:'Playfair Display',serif; font-size:16px; color:#111827; margin:0;">
                            📋 Rincian Data Acara (Kategori: <?= e($active_order['kategori_acara'] ?: 'Pernikahan') ?>)
                        </h3>
                        <small style="color:#6B7280; font-size:11px;">Rincian disesuaikan berdasarkan kebutuhan jenis undangan yang dipilih.</small>
                    </div>
                    <?php if ($can_edit_acara): ?>
                    <button type="button" onclick="openModal('modalEditAcara')" style="background:#701C2F; color:#FFF; border:none; padding:6px 12px; border-radius:8px; font-size:11px; font-weight:700; cursor:pointer;">
                        Ubah / Lengkapi Data ✏️
                    </button>
                    <?php endif; ?>
                </div>

                <?php $katLower = strtolower((string)($active_order['kategori_acara'] ?: 'Pernikahan')); ?>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px; font-size:13px;">
                    <div>
                        <span style="color:#6B7280; font-size:11px; display:block;">Nama Acara:</span>
                        <strong><?= e($active_order['nama_acara'] ?: $active_order['customer_name']) ?></strong>
                    </div>
                    <?php if (strpos($katLower, 'nikah') !== false): ?>
                    <div>
                        <span style="color:#6B7280; font-size:11px; display:block;">Mempelai Pria &amp; Wanita:</span>
                        <strong><?= e($active_order['nama_mempelai_pria'] ?: '-') ?></strong> &amp;
                        <strong><?= e($active_order['nama_mempelai_wanita'] ?: '-') ?></strong>
                    </div>
                    <div>
                        <span style="color:#6B7280; font-size:11px; display:block;">Nama Orang Tua:</span>
                        <span><?= e($active_order['nama_orang_tua'] ?: '-') ?></span>
                    </div>
                    <?php elseif (strpos($katLower, 'ulang') !== false): ?>
                    <div>
                        <span style="color:#6B7280; font-size:11px; display:block;">Yang Berulang Tahun:</span>
                        <strong><?= e($active_order['info_khusus_1'] ?: $active_order['customer_name']) ?></strong>
                    </div>
                    <div>
                        <span style="color:#6B7280; font-size:11px; display:block;">Ulang Tahun Ke-:</span>
                        <span><?= e($active_order['info_khusus_2'] ?: '-') ?></span>
                    </div>
                    <?php elseif (strpos($katLower, 'khitan') !== false): ?>
                    <div>
                        <span style="color:#6B7280; font-size:11px; display:block;">Nama Anak Khitan:</span>
                        <strong><?= e($active_order['info_khusus_1'] ?: $active_order['customer_name']) ?></strong>
                    </div>
                    <?php endif; ?>
                    <div>
                        <span style="color:#6B7280; font-size:11px; display:block;">Tanggal &amp; Waktu Acara:</span>
                        <strong><?= e($active_order['tanggal_acara'] ?: 'Belum diisi') ?></strong>
                        <span><?= e($active_order['waktu_acara'] ?: '') ?></span>
                    </div>
                    <div>
                        <span style="color:#6B7280; font-size:11px; display:block;">Lokasi &amp; Alamat:</span>
                        <strong><?= e($active_order['lokasi_acara'] ?: 'Belum diisi') ?></strong>
                        <div style="font-size:11px; color:#4B5563;"><?= e($active_order['alamat_lengkap'] ?: '') ?></div>
                        <?php $safeMapsLink = safe_http_url($active_order['link_google_maps'] ?? ''); ?>
                        <?php if ($safeMapsLink !== ''): ?>
                            <a href="<?= e($safeMapsLink) ?>" target="_blank" rel="noopener noreferrer" style="font-size:11px; color:#701C2F; font-weight:700; text-decoration:underline;">📍 Buka Google Maps ↗</a>
                        <?php endif; ?>
                    </div>
                    <div>
                        <span style="color:#6B7280; font-size:11px; display:block;">Catatan Desainer:</span>
                        <span><?= e($active_order['catatan_khusus'] ?: 'Tidak ada catatan') ?></span>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($active_order): ?>
        <!-- MODAL 1: PEMBAYARAN QRIS -->
        <div id="modalPembayaran" class="modal-overlay" onclick="if(event.target===this) closeModal('modalPembayaran')">
            <div class="modal-content" style="max-width:560px;">
                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1.5px solid #E5E7EB; padding-bottom:12px; margin-bottom:18px;">
                    <div>
                        <span style="font-size:11px; font-weight:800; color:#059669; text-transform:uppercase;">Tempat Melakukan Pembayaran</span>
                        <h3 style="font-family:'Playfair Display',serif; font-size:20px; font-weight:800; color:#111827; margin:2px 0 0;">💳 Pembayaran QRIS &amp; Transfer Bank</h3>
                    </div>
                    <button type="button" onclick="closeModal('modalPembayaran')" style="background:#F3F4F6; border:none; width:32px; height:32px; border-radius:50%; cursor:pointer;">✕</button>
                </div>

                <div style="background:#ECFDF5; border:1.5px solid #A7F3D0; border-radius:14px; padding:16px; margin-bottom:18px; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <span style="font-size:11px; color:#065F46; font-weight:700;">TOTAL TAGIHAN:</span>
                        <div style="font-size:24px; font-weight:900; color:#065F46; font-family:'Playfair Display',serif;"><?= e(format_rupiah($active_order['total_price'])) ?></div>
                        <small style="color:#047857; font-size:11px;">Pesanan: <?= e($active_order['order_number']) ?> (<?= e($active_order['template_name']) ?>)</small>
                    </div>
                    <span style="background:#059669; color:#FFF; font-size:11px; font-weight:800; padding:4px 10px; border-radius:99px;">Bebas Admin</span>
                </div>

                <?php $safeQrisUrl = safe_http_url($store['qris_image_url'] ?? ''); ?>
                <?php if ((int)($store['qris_active'] ?? 1) !== 0 && $safeQrisUrl !== ''): ?>
                <div style="text-align:center; background:#FFFDF7; border:1px solid #E4D7B8; border-radius:14px; padding:18px; margin-bottom:14px;">
                    <img src="<?= e($safeQrisUrl) ?>" alt="QRIS <?= e($store['store_name'] ?? 'LilinNawa') ?>" style="width:160px; height:160px; margin:0 auto 10px; display:block; border:1px solid #E5E7EB; border-radius:10px; padding:4px; background:#FFF;">
                    <p style="font-size:11px; color:#4B5563; margin:0;">Scan QRIS resmi <?= e($store['store_name'] ?? 'LilinNawa') ?> dengan BCA Mobile, Livin, GoPay, OVO, Dana, atau ShopeePay.</p>
                </div>
                <?php endif; ?>

                <div style="background:#FAF3DE; border:1px solid #E5D7B7; border-radius:12px; padding:12px 14px; margin-bottom:18px; font-size:12px; color:#374151;">
                    <strong style="color:#701C2F; display:block; margin-bottom:4px;">Alternatif Transfer Bank Resmi:</strong>
                    <div>Bank <strong><?= e($store['bank_name'] ?? 'BCA') ?></strong> &bull; No. Rek: <strong style="font-family:monospace;"><?= e($store['bank_account_no'] ?? '') ?></strong></div>
                    <div style="font-size:11px; color:#4B5563;">a.n. <?= e($store['bank_account_holder'] ?? '') ?></div>
                </div>

                <form method="POST" action="Status%20&%20TrackingOrder.php?order=<?= urlencode((string)$active_order['order_number']) ?>">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="konfirmasi_pembayaran">
                    <input type="hidden" name="order_id" value="<?= (int)$active_order['id'] ?>">
                    <div style="display:flex; justify-content:flex-end; gap:10px;">
                        <button type="button" onclick="closeModal('modalPembayaran')" style="background:#F3F4F6; border:1px solid #D1D5DB; padding:10px 18px; border-radius:10px; font-weight:700; cursor:pointer;">Tutup</button>
                        <button type="submit" style="background:#059669; color:#FFF; border:none; padding:10px 22px; border-radius:10px; font-weight:800; cursor:pointer;">Saya Sudah Bayar via QRIS / Transfer ✓</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 2: INVOICE -->
        <div id="modalInvoice" class="modal-overlay" onclick="if(event.target===this) closeModal('modalInvoice')">
            <div class="modal-content" style="max-width:760px; padding:28px 32px; border-radius:20px;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px; border-bottom:2px solid #FAF3DE; padding-bottom:18px; margin-bottom:20px;">
                    <div>
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div style="width:44px; height:44px; border-radius:12px; background:#701C2F; color:#FAF3DE; display:flex; align-items:center; justify-content:center; font-weight:900; font-size:18px; font-family:'Playfair Display',serif;">LN</div>
                            <div>
                                <h2 style="font-family:'Playfair Display',serif; font-size:20px; color:#701C2F; margin:0; font-weight:800;"><?= e($store['store_name'] ?? 'LilinNawa') ?></h2>
                                <p style="font-size:11.5px; color:#6B7280; margin:2px 0 0;">Spesialis Undangan Digital Web Eksklusif &amp; Modern</p>
                            </div>
                        </div>
                        <div style="font-size:11px; color:#4B5563; margin-top:10px; line-height:1.6;">
                            📍 <?= e($store['address_studio'] ?? '') ?><br>
                            💬 WhatsApp: <strong><?= e($store['phone_whatsapp'] ?? '') ?></strong> | ✉️ <?= e($store['email_official'] ?? '') ?>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:22px; font-weight:900; color:#701C2F; font-family:'Playfair Display',serif;">INVOICE</div>
                        <div style="font-size:12.5px; font-weight:800; color:#1F2937; margin-top:3px;">No: <?= e(generate_invoice_number((string)$active_order['order_number'])) ?></div>
                        <div style="font-size:11px; color:#6B7280; margin-top:2px;">Tanggal: <?= e(format_date_long($active_order['created_at'] ?? '')) ?></div>
                    </div>
                </div>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-top:14px;">
                    <div style="font-size:12px; font-weight:800; color:#701C2F;">TOTAL: <?= e(format_rupiah($active_order['total_price'])) ?></div>
                    <div style="display:flex; gap:10px;">
                        <a href="Invoice.php?order=<?= urlencode((string)$active_order['order_number']) ?>" style="background:#FAF3DE; color:#701C2F; border:1px solid #E2D4B0; padding:9px 18px; border-radius:10px; font-weight:700; font-size:12px; text-decoration:none;">Buka &amp; Cetak Invoice 🖨️</a>
                        <button type="button" onclick="closeModal('modalInvoice')" style="background:#701C2F; color:#FFF; border:none; padding:9px 20px; border-radius:10px; font-weight:700; font-size:12px; cursor:pointer;">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL 3: EDIT DATA ACARA -->
        <div id="modalEditAcara" class="modal-overlay" onclick="if(event.target===this) closeModal('modalEditAcara')">
            <div class="modal-content" style="max-width:580px;">
                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #E5E7EB; padding-bottom:12px; margin-bottom:16px;">
                    <div>
                        <h3 style="font-family:'Playfair Display',serif; font-size:18px; color:#701C2F; margin:0;">✏️ Form Data Acara Sesuai Kebutuhan</h3>
                        <small style="font-size:11px; color:#6B7280;">Lengkapi data di Step 3 untuk langsung maju ke Step 4 (Pengerjaan).</small>
                    </div>
                    <button type="button" onclick="closeModal('modalEditAcara')" style="background:#F3F4F6; border:none; width:30px; height:30px; border-radius:50%; cursor:pointer;">✕</button>
                </div>

                <form method="POST" action="Status%20&%20TrackingOrder.php?order=<?= urlencode((string)$active_order['order_number']) ?>">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="simpan_acara">
                    <input type="hidden" name="order_id" value="<?= (int)$active_order['id'] ?>">

                    <div style="margin-bottom:12px;">
                        <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Jenis / Kategori Acara</label>
                        <select name="kategori_acara" id="kategoriAcaraSelect" onchange="toggleFormFields(this.value)" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px;">
                            <?php $curKat = (string)($active_order['kategori_acara'] ?: 'Pernikahan'); ?>
                            <option value="Pernikahan" <?= $curKat === 'Pernikahan' ? 'selected' : '' ?>>Pernikahan</option>
                            <option value="Ulang Tahun" <?= $curKat === 'Ulang Tahun' ? 'selected' : '' ?>>Ulang Tahun</option>
                            <option value="Khitanan" <?= $curKat === 'Khitanan' ? 'selected' : '' ?>>Khitanan</option>
                            <option value="Aqiqah" <?= $curKat === 'Aqiqah' ? 'selected' : '' ?>>Aqiqah</option>
                            <option value="Wisuda" <?= $curKat === 'Wisuda' ? 'selected' : '' ?>>Wisuda / Graduation</option>
                            <option value="Acara Lainnya" <?= $curKat === 'Acara Lainnya' ? 'selected' : '' ?>>Acara Lainnya</option>
                        </select>
                    </div>

                    <div style="margin-bottom:12px;">
                        <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Nama Acara / Judul Undangan *</label>
                        <input type="text" name="nama_acara" required value="<?= e($active_order['nama_acara'] ?? '') ?>" placeholder="Contoh: The Wedding of Dimas & Anissa" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                    </div>

                    <div id="fieldsPernikahan" style="margin-bottom:12px;">
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:10px;">
                            <div>
                                <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Nama Mempelai Pria</label>
                                <input type="text" name="nama_mempelai_pria" value="<?= e($active_order['nama_mempelai_pria'] ?? '') ?>" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                            </div>
                            <div>
                                <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Nama Mempelai Wanita</label>
                                <input type="text" name="nama_mempelai_wanita" value="<?= e($active_order['nama_mempelai_wanita'] ?? '') ?>" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                            </div>
                        </div>
                        <div>
                            <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Nama Orang Tua Kedua Mempelai</label>
                            <input type="text" name="nama_orang_tua" value="<?= e($active_order['nama_orang_tua'] ?? '') ?>" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                        </div>
                    </div>

                    <div id="fieldsNonPernikahan" style="display:none; margin-bottom:12px;">
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                            <div>
                                <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Tokoh Acara</label>
                                <input type="text" name="info_khusus_1" value="<?= e($active_order['info_khusus_1'] ?? '') ?>" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                            </div>
                            <div>
                                <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Keterangan Usia / Gelar</label>
                                <input type="text" name="info_khusus_2" value="<?= e($active_order['info_khusus_2'] ?? '') ?>" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                            </div>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:12px;">
                        <div>
                            <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Tanggal Acara *</label>
                            <input type="date" name="tanggal_acara" required value="<?= e($active_order['tanggal_acara'] ?? '') ?>" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                        </div>
                        <div>
                            <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Waktu Acara</label>
                            <input type="text" name="waktu_acara" value="<?= e($active_order['waktu_acara'] ?? '') ?>" placeholder="09:00 WIB" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                        </div>
                    </div>

                    <div style="margin-bottom:12px;">
                        <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Nama Tempat / Gedung *</label>
                        <input type="text" name="lokasi_acara" required value="<?= e($active_order['lokasi_acara'] ?? '') ?>" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                    </div>

                    <div style="margin-bottom:12px;">
                        <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Alamat Lengkap</label>
                        <input type="text" name="alamat_lengkap" value="<?= e($active_order['alamat_lengkap'] ?? '') ?>" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                    </div>

                    <div style="margin-bottom:12px;">
                        <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Link Google Maps (Opsional)</label>
                        <input type="url" name="link_google_maps" value="<?= e($active_order['link_google_maps'] ?? '') ?>" placeholder="https://maps.google.com/..." style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                    </div>

                    <div style="margin-bottom:16px;">
                        <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Catatan Khusus Desainer</label>
                        <textarea name="catatan_khusus" rows="2" style="width:100%; padding:9px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;"><?= e($active_order['catatan_khusus'] ?? '') ?></textarea>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:10px;">
                        <button type="button" onclick="closeModal('modalEditAcara')" style="background:#F3F4F6; border:none; padding:10px 16px; border-radius:8px; font-weight:700; font-size:12px; cursor:pointer;">Batal</button>
                        <button type="submit" style="background:#701C2F; color:#FFF; border:none; padding:10px 22px; border-radius:8px; font-weight:700; font-size:12px; cursor:pointer;">Simpan &amp; Lengkapi Data</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 4: PEMBATALAN PESANAN & REFUND -->
        <div id="modalBatalPesanan" class="modal-overlay" onclick="if(event.target===this) closeModal('modalBatalPesanan')">
            <div class="modal-content" style="max-width:520px;">
                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #E5E7EB; padding-bottom:12px; margin-bottom:16px;">
                    <h3 style="font-family:'Playfair Display',serif; font-size:18px; color:#BE123C; margin:0;">
                        <?= ($active_order['payment_status'] ?? '') === 'lunas' ? '💸 Pembatalan Pesanan & Pengajuan Refund' : '🚫 Batalkan Pesanan ' . e($active_order['order_number']) ?>
                    </h3>
                    <button type="button" onclick="closeModal('modalBatalPesanan')" style="background:#F3F4F6; border:none; width:30px; height:30px; border-radius:50%; cursor:pointer;">✕</button>
                </div>

                <form method="POST" action="Status%20&%20TrackingOrder.php?order=<?= urlencode((string)$active_order['order_number']) ?>">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="batal_pesanan">
                    <input type="hidden" name="order_id" value="<?= (int)$active_order['id'] ?>">

                    <p style="font-size:12.5px; color:#4B5563; line-height:1.5; margin-bottom:14px;">
                        Apakah Anda yakin ingin membatalkan pesanan ini? Sesuai ketentuan LilinNawa, pembatalan mandiri hanya berlaku pada <strong>Step 1 s/d Step 3</strong> sebelum masuk Step 4 (Proses Pengerjaan oleh Desainer).
                    </p>

                    <?php if (($active_order['payment_status'] ?? '') === 'lunas'): ?>
                    <div style="background:#ECFDF5; border:1.5px solid #34D399; border-radius:14px; padding:16px; margin-bottom:16px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                            <strong style="color:#065F46; font-size:13px;">Formulir Rekening Tujuan Pengembalian Dana (Refund)</strong>
                            <span style="background:#059669; color:#FFF; font-size:10px; font-weight:800; padding:2px 8px; border-radius:99px;">Lunas Dibayar</span>
                        </div>
                        <div style="font-size:12px; color:#047857; margin-bottom:12px;">
                            Total Nominal Refund: <strong style="font-size:14px;"><?= e(format_rupiah($active_order['total_price'])) ?></strong>
                        </div>
                        <div style="margin-bottom:10px;">
                            <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Bank / E-Wallet Tujuan *</label>
                            <select name="bank_name" required style="width:100%; padding:8px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px;">
                                <option value="BCA">BCA</option>
                                <option value="Mandiri">Bank Mandiri</option>
                                <option value="BRI">BRI</option>
                                <option value="BNI">BNI</option>
                                <option value="BSI">BSI (Bank Syariah Indonesia)</option>
                                <option value="CIMB Niaga">CIMB Niaga</option>
                                <option value="Permata">Bank Permata</option>
                                <option value="GoPay">GoPay</option>
                                <option value="OVO">OVO</option>
                                <option value="DANA">DANA</option>
                                <option value="ShopeePay">ShopeePay</option>
                            </select>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                            <div>
                                <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Nomor Rekening / HP *</label>
                                <input type="text" name="account_number" required placeholder="Contoh: 8691522003" style="width:100%; padding:8px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                            </div>
                            <div>
                                <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Atas Nama Rekening *</label>
                                <input type="text" name="account_name" required placeholder="Nama Pemilik Rekening" style="width:100%; padding:8px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;">
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div style="margin-bottom:12px;">
                        <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Alasan Pembatalan *</label>
                        <select name="alasan_batal" required style="width:100%; padding:8px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px;">
                            <option value="Ingin memilih template lain di katalog">Ingin memilih template lain di katalog</option>
                            <option value="Perubahan tanggal / waktu acara">Perubahan tanggal / waktu acara</option>
                            <option value="Ingin beralih ke Layanan Custom">Ingin beralih ke Layanan Custom</option>
                            <option value="Salah memasukkan data pemesanan">Salah memasukkan data pemesanan</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div style="margin-bottom:16px;">
                        <label style="font-size:11px; font-weight:700; color:#374151; display:block; margin-bottom:4px;">Catatan Tambahan (Opsional)</label>
                        <textarea name="catatan_batal" rows="2" placeholder="Catatan singkat..." style="width:100%; padding:8px 12px; border:1px solid #D1D5DB; border-radius:8px; font-size:12px; box-sizing:border-box;"></textarea>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:10px;">
                        <button type="button" onclick="closeModal('modalBatalPesanan')" style="background:#F3F4F6; border:1px solid #ccc; padding:9px 16px; border-radius:10px; cursor:pointer; font-weight:700; font-size:12px;">Kembali</button>
                        <button type="submit" style="background:#BE123C; color:#fff; border:none; padding:9px 20px; border-radius:10px; font-weight:800; cursor:pointer; font-size:12px;">
                            <?= ($active_order['payment_status'] ?? '') === 'lunas' ? 'Ya, Batalkan & Ajukan Refund 💸' : 'Ya, Batalkan Pesanan' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL QR CODE -->
        <div id="modalQrCode" class="modal-overlay" onclick="if(event.target===this) closeModal('modalQrCode')">
            <div class="modal-content" style="max-width:380px; text-align:center;">
                <h3 style="font-family:'Playfair Display',serif; font-size:18px; color:#701C2F; margin:0 0 12px;">📱 QR Code Undangan</h3>
                <img id="qrImageElement" src="" alt="QR Code" style="width:200px; height:200px; margin:0 auto 12px; display:block; border:1px solid #E5E7EB; border-radius:12px; padding:6px; background:#FFF;">
                <p style="font-size:11px; color:#4B5563; margin-bottom:16px;">Scan dengan kamera HP untuk langsung membuka website undangan digital Anda.</p>
                <button type="button" onclick="closeModal('modalQrCode')" style="background:#701C2F; color:#FFF; border:none; padding:9px 20px; border-radius:10px; font-weight:700; cursor:pointer;">Tutup</button>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <script>
    function openModal(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'flex';
    }
    function closeModal(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    }
    function copyResultLink(url) {
        if (!url) return;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(url).then(function() {
                showToastNotification('✓ Tautan website undangan berhasil disalin ke clipboard!');
            });
        }
    }
    function showQrModal(url) {
        var img = document.getElementById('qrImageElement');
        if (img) img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' + encodeURIComponent(url);
        openModal('modalQrCode');
    }
    function showToastNotification(msg) {
        var t = document.createElement('div');
        t.innerText = msg;
        t.style.position = 'fixed'; t.style.bottom = '24px'; t.style.right = '24px';
        t.style.background = '#059669'; t.style.color = '#FFF'; t.style.padding = '12px 20px';
        t.style.borderRadius = '12px'; t.style.fontWeight = 'bold'; t.style.fontSize = '12px';
        t.style.boxShadow = '0 10px 25px rgba(0,0,0,0.2)'; t.style.zIndex = '99999';
        document.body.appendChild(t);
        setTimeout(function() { t.style.transition = 'opacity 0.4s'; t.style.opacity = '0'; setTimeout(function() { t.remove(); }, 400); }, 3000);
    }
    function toggleFormFields(cat) {
        var fp = document.getElementById('fieldsPernikahan');
        var fnp = document.getElementById('fieldsNonPernikahan');
        if (cat === 'Pernikahan') {
            if (fp) fp.style.display = 'block';
            if (fnp) fnp.style.display = 'none';
        } else {
            if (fp) fp.style.display = 'none';
            if (fnp) fnp.style.display = 'block';
        }
    }
    document.addEventListener('DOMContentLoaded', function() {
        var sel = document.getElementById('kategoriAcaraSelect');
        if (sel) toggleFormFields(sel.value);
    });
    </script>
</body>
</html>
