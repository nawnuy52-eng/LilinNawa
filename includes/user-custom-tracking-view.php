<?php
/**
 * Partial: Customer Custom Full Bespoke 9-Step Tracking View
 * Expects: $custom_bundle, $active_order, $customSettings, $store
 */
$b = $custom_bundle;
$d = $b['detail'];
$ord = $active_order;
$stMap = $b['stepStates'];
$isCancelled = (($ord['status'] ?? '') === 'dibatalkan');
$officialWaDisplay = ($customSettings['official_whatsapp'] ?? '') ?: ($store['phone_whatsapp'] ?? '-');
$waConsultText = "Halo Admin LilinNawa, saya " . $ord['customer_name'] . " ingin berkonsultasi mengenai pesanan Custom Full Bespoke " . $ord['order_number'] . " (" . $d['event_type'] . " - " . $d['event_name'] . ").";
$waConsultLink = whatsapp_link($officialWaDisplay, $waConsultText);

$nineSteps = [
    ['num' => 1, 'title' => 'Pesanan Dibuat'],
    ['num' => 2, 'title' => 'Konsultasi'],
    ['num' => 3, 'title' => 'Penawaran Harga'],
    ['num' => 4, 'title' => 'Pembayaran'],
    ['num' => 5, 'title' => 'Pengerjaan'],
    ['num' => 6, 'title' => 'Preview'],
    ['num' => 7, 'title' => 'Revisi'],
    ['num' => 8, 'title' => 'Selesai'],
    ['num' => 9, 'title' => 'Penyerahan'],
];

$safeFinalLink = safe_http_url($d['final_link'] ?? '');
$shareFinalMsg = $safeFinalLink !== ''
    ? rawurlencode("Halo! Dengan penuh kebahagiaan kami mengundang Anda pada acara " . ($d['event_name'] ?? '') . ". Buka undangan digital resmi di sini: " . $safeFinalLink)
    : '';
$qrFinalUrl = $safeFinalLink !== ''
    ? ('https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=' . rawurlencode($safeFinalLink))
    : '';

// Partition immutable form snapshot into the 5 clean Brief groups (A-E)
$snapAll = is_array($d['form_snapshot'] ?? null) ? $d['form_snapshot'] : [];
$snapPemesan = array_values(array_filter($snapAll, function ($x) { return ($x['section'] ?? '') === 'informasi_pemesan' && trim((string)($x['answer_value'] ?? '')) !== ''; }));
$snapAcara = array_values(array_filter($snapAll, function ($x) { return ($x['section'] ?? '') === 'informasi_acara' && trim((string)($x['answer_value'] ?? '')) !== ''; }));
$snapKonsep = array_values(array_filter($snapAll, function ($x) { return in_array(($x['section'] ?? ''), ['konsep_desain', 'referensi_moodboard'], true) && trim((string)($x['answer_value'] ?? '')) !== ''; }));
$snapCatatan = array_values(array_filter($snapAll, function ($x) { return ($x['section'] ?? '') === 'catatan_khusus' && trim((string)($x['answer_value'] ?? '')) !== ''; }));

$offerNeedsAction = (!$isCancelled && !empty($b['latestOffer']) && ($b['latestOffer']['status'] ?? '') === 'dikirim');
$openOfferAcc = !$isCancelled && ($offerNeedsAction || (int)$b['activeStepNum'] === 3);
$openPaymentAcc = !$isCancelled && (!empty($b['canPay']) || in_array((string)($d['custom_payment_status'] ?? ''), ['menunggu_verifikasi', 'ditolak'], true));
$openPreviewAcc = !$isCancelled && (in_array((int)$b['activeStepNum'], [6, 7], true) || !empty($b['hasOpenRevision']));
$openRefundAcc = !empty($b['customRefund']);

$offerStatusText = 'Menunggu Penawaran';
$offerStatusCls = 'ct-pill-neutral';
if (!empty($b['latestOffer'])) {
    $loSt = (string)($b['latestOffer']['status'] ?? '');
    if ($loSt === 'disetujui') {
        $offerStatusText = 'Disetujui ✓';
        $offerStatusCls = 'ct-pill-green';
    } elseif ($loSt === 'dikirim') {
        $offerStatusText = 'Menunggu Persetujuan Anda';
        $offerStatusCls = 'ct-pill-orange';
    } elseif (in_array($loSt, ['revisi_diminta', 'ditolak'], true)) {
        $offerStatusText = 'Revisi Diminta';
        $offerStatusCls = 'ct-pill-red';
    }
}

$payStatusCls = 'ct-pill-neutral';
if (empty($b['approvedOffer'])) {
    $payStatusCls = 'ct-pill-neutral';
} elseif (($d['custom_payment_status'] ?? '') === 'lunas') {
    $payStatusCls = 'ct-pill-green';
} elseif (($d['custom_payment_status'] ?? '') === 'ditolak') {
    $payStatusCls = 'ct-pill-red';
} else {
    $payStatusCls = 'ct-pill-orange';
}

$previewStatusText = 'Menunggu Pengerjaan';
$previewStatusCls = 'ct-pill-neutral';
if ((int)($d['custom_step'] ?? 1) >= 8) {
    $previewStatusText = 'Final ✓';
    $previewStatusCls = 'ct-pill-green';
} elseif (!empty($d['design_approved_at'])) {
    $previewStatusText = 'Desain Disetujui ✓';
    $previewStatusCls = 'ct-pill-green';
} elseif (!empty($b['hasOpenRevision'])) {
    $previewStatusText = 'Revisi Sedang Diproses';
    $previewStatusCls = 'ct-pill-orange';
} elseif (!empty($b['previews'])) {
    $previewStatusText = 'Preview v' . (int)$b['latestPreview']['version'] . ' Siap Ditinjau';
    $previewStatusCls = 'ct-pill-maroon';
} elseif (!empty($b['isWorkStarted'])) {
    $previewStatusText = 'Sedang Dikerjakan';
    $previewStatusCls = 'ct-pill-orange';
}

$stepTimestamps = is_array($d['step_timestamps'] ?? null) ? $d['step_timestamps'] : [];
$featuresSnap = is_array($d['features_snapshot'] ?? null) ? $d['features_snapshot'] : [];
$uploadedRefFiles = is_array($d['uploaded_reference_files'] ?? null) ? $d['uploaded_reference_files'] : [];
$orderQueryAction = 'Status%20&%20TrackingOrder.php?order=' . urlencode((string)$ord['order_number']);
?>

<style>
  .ct-wrap { display: flex; flex-direction: column; gap: 18px; }
  .ct-hero {
    background: linear-gradient(135deg, #501320 0%, #701C2F 65%, #8D2940 100%);
    color: #FFFFFF; border-radius: 18px; padding: 22px 24px;
    display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;
    box-shadow: 0 10px 26px rgba(80, 19, 32, 0.16);
  }
  .ct-badge { display: inline-flex; align-items: center; gap: 7px; padding: 6px 13px; border-radius: 999px; font-size: 12px; font-weight: 800; }
  .ct-consult-bar {
    background: linear-gradient(135deg, #FFFDF9 0%, #FBF5E8 100%);
    border: 1.5px solid #E5D1A8; border-radius: 16px; padding: 16px 20px;
    display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;
    box-shadow: 0 4px 14px rgba(112, 28, 47, 0.05);
  }
  .ct-consult-meta { flex: 1; min-width: 240px; }
  .ct-consult-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
  .ct-card {
    background: #FFFFFF; border: 1px solid #EAE0D5; border-radius: 16px; padding: 20px 22px;
    box-shadow: 0 6px 18px rgba(80, 19, 32, 0.04);
  }
  .ct-card-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
  .ct-card h3 { margin: 0; font-family: 'Playfair Display', serif; font-size: 19px; color: #501320; }
  .ct-sub { margin: 4px 0 0; font-size: 12.5px; color: #7A6666; }
  .ct-acc-section {
    background: #FFFFFF; border: 1.5px solid #EAE0D5; border-radius: 16px;
    box-shadow: 0 6px 18px rgba(80, 19, 32, 0.04); overflow: hidden;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
  }
  .ct-acc-section.ct-acc-highlight { border-color: #D4AF37; box-shadow: 0 8px 22px rgba(212, 175, 55, 0.14); }
  .ct-acc-section > summary {
    list-style: none; cursor: pointer; padding: 18px 22px;
    display: flex; justify-content: space-between; align-items: center; gap: 14px;
    user-select: none; background: #FFFFFF; transition: background 0.18s ease;
  }
  .ct-acc-section > summary:hover { background: #FDFBF7; }
  .ct-acc-section > summary::-webkit-details-marker { display: none; }
  .ct-acc-head-left { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
  .ct-acc-title { font-family: 'Playfair Display', serif; font-size: 18px; font-weight: 700; color: #501320; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
  .ct-acc-summary-line { font-size: 12.5px; color: #7A6666; }
  .ct-acc-head-right { display: flex; align-items: center; gap: 10px; flex-shrink: 0; flex-wrap: wrap; justify-content: flex-end; }
  .ct-acc-price { font-weight: 800; font-size: 15px; color: #701C2F; white-space: nowrap; }
  .ct-chevron {
    width: 28px; height: 28px; border-radius: 50%; background: #FBF8F1; border: 1px solid #EAE0D5; color: #701C2F;
    display: inline-flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0;
    transition: transform 0.22s ease, background 0.2s ease;
  }
  details[open] > summary .ct-chevron { transform: rotate(180deg); background: #FCE7EC; border-color: #F3C2CE; }
  .ct-acc-body { padding: 16px 22px 20px; border-top: 1px dashed #EFE5D8; animation: ctFadeSlide 0.2s ease-out; }
  @keyframes ctFadeSlide { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: translateY(0); } }
  .ct-progress-card { background: #FFFFFF; border: 1px solid #EDE3D5; border-radius: 16px; padding: 18px 20px; box-shadow: 0 6px 18px rgba(80, 19, 32, 0.04); }
  .ct-progress-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
  .ct-progress-title { font-size: 13px; font-weight: 800; color: #501320; }
  .ct-progress-sub { font-size: 11.5px; color: #7A6666; }
  .ct-9step-grid { display: grid; grid-template-columns: repeat(9, minmax(84px, 1fr)); gap: 8px; overflow-x: auto; padding-bottom: 2px; }
  .ct-9step-node { text-align: center; padding: 10px 6px; border-radius: 10px; border: 1px solid #E5E7EB; background: #F3F4F6; user-select: none; }
  .ct-9step-node.done { background: #ECFDF5; border-color: #A7F3D0; }
  .ct-9step-node.active { background: #FCE7EC; border: 2px solid #701C2F; }
  .ct-9step-num { width: 24px; height: 24px; margin: 0 auto 5px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 800; background: #D1D5DB; color: #4B5563; }
  .ct-9step-node.done .ct-9step-num { background: #10B981; color: #FFFFFF; }
  .ct-9step-node.active .ct-9step-num { background: #701C2F; color: #FFFFFF; }
  .ct-9step-title { font-size: 11px; font-weight: 700; color: #2C1E1E; line-height: 1.25; }
  .ct-9step-node.locked .ct-9step-title { color: #4B5563; }
  .ct-9step-ts { font-size: 10px; color: #6B7280; margin-top: 3px; line-height: 1.25; }
  .ct-9step-node.done .ct-9step-ts { color: #065F46; }
  .ct-9step-node.active .ct-9step-ts { color: #701C2F; font-weight: 700; }
  .ct-brief-stack { display: flex; flex-direction: column; gap: 10px; }
  .ct-brief-acc { border: 1px solid #EAE0D5; border-radius: 12px; background: #FFFDF9; overflow: hidden; }
  .ct-brief-acc > summary { list-style: none; cursor: pointer; padding: 13px 16px; display: flex; justify-content: space-between; align-items: center; gap: 10px; user-select: none; font-weight: 700; color: #501320; font-size: 13.5px; }
  .ct-brief-acc > summary:hover { background: #FBF6EC; }
  .ct-brief-acc > summary::-webkit-details-marker { display: none; }
  .ct-brief-body { padding: 4px 16px 14px; border-top: 1px dashed #EFE5D8; background: #FFFFFF; }
  .ct-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; white-space: nowrap; }
  .ct-pill-green { background: #D1FAE5; color: #065F46; border: 1px solid #A7F3D0; }
  .ct-pill-orange { background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
  .ct-pill-red { background: #FFE4E6; color: #9F1239; border: 1px solid #FECDD3; }
  .ct-pill-maroon { background: #FCE7EC; color: #701C2F; border: 1px solid #F5B7C5; }
  .ct-pill-neutral { background: #F3F4F6; color: #6B7280; border: 1px solid #E5E7EB; }
  .ct-btn-maroon { background: #701C2F; color: #FFFFFF; border: none; padding: 10px 17px; border-radius: 10px; font-weight: 700; font-size: 13px; cursor: pointer; font-family: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
  .ct-btn-maroon:hover { background: #501320; }
  .ct-btn-green { background: #059669; color: #FFFFFF; border: none; padding: 10px 17px; border-radius: 10px; font-weight: 700; font-size: 13px; cursor: pointer; font-family: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
  .ct-btn-green:hover { background: #047857; }
  .ct-btn-outline { background: #FFFFFF; color: #701C2F; border: 1.5px solid #701C2F; padding: 9px 15px; border-radius: 10px; font-weight: 700; font-size: 12.5px; cursor: pointer; font-family: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
  .ct-btn-soft { background: #FBF8F1; color: #501320; border: 1px solid #DFD3C3; padding: 7px 12px; border-radius: 8px; font-weight: 700; font-size: 12px; cursor: pointer; font-family: inherit; }
  .ct-btn-danger-outline { background: #FFF1F2; color: #9F1239; border: 1.5px solid #FECDD3; padding: 9px 15px; border-radius: 10px; font-weight: 700; font-size: 12.5px; cursor: pointer; font-family: inherit; }
  .ct-kv { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px dashed #EFE5D8; font-size: 13px; }
  .ct-kv:last-child { border-bottom: none; }
  .ct-kv span:first-child { color: #7A6666; font-weight: 600; }
  .ct-kv span:last-child { color: #2C1E1E; font-weight: 700; text-align: right; word-break: break-word; }
  .ct-input { width: 100%; box-sizing: border-box; padding: 10px 13px; border: 1.5px solid #E2D6C8; border-radius: 10px; font-family: inherit; font-size: 13px; margin-bottom: 10px; }
  .ct-offer-box { background: linear-gradient(145deg, #FFFDF9, #FBF4E4); border: 1.5px solid #D4AF37; border-radius: 14px; padding: 18px; }
  .ct-final-box { background: linear-gradient(135deg, #ECFDF5, #F0FDF4); border: 2px solid #10B981; border-radius: 16px; padding: 20px 22px; display: flex; justify-content: space-between; align-items: center; gap: 18px; flex-wrap: wrap; }
  .ct-copy-toast { display: none; margin-top: 8px; padding: 7px 12px; background: #065F46; color: #FFF; border-radius: 8px; font-size: 12px; font-weight: 700; }
  .ct-feat-row { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 9px 10px; border-bottom: 1px dashed #EFE5D8; font-size: 13px; }
  .ct-feat-row:last-child { border-bottom: none; }
  @media (max-width: 720px) {
    .ct-hero, .ct-consult-bar, .ct-card, .ct-progress-card { padding: 14px 16px; }
    .ct-acc-section > summary { padding: 14px 16px; flex-wrap: wrap; }
    .ct-acc-body { padding: 14px 16px 16px; }
    .ct-kv { flex-direction: column; gap: 3px; }
    .ct-kv span:last-child { text-align: left; }
  }
</style>

<div class="ct-wrap">
  <!-- HERO SUMMARY -->
  <div class="ct-hero">
    <div>
      <div style="font-size:11px; font-weight:800; letter-spacing:0.8px; color:#F5D98B;">
        CUSTOM FULL BESPOKE • <?= e($d['event_type'] ?? 'Acara') ?><?= !empty($d['event_type_other']) ? ' (' . e($d['event_type_other']) . ')' : '' ?>
      </div>
      <h2 style="margin:5px 0 4px; font-family:'Playfair Display',serif; font-size:23px; color:#FFFFFF;">
        <?= e($ord['order_number']) ?> — <?= e($d['event_name'] ?? $ord['customer_name']) ?>
      </h2>
      <div style="font-size:12.5px; color:rgba(255,255,255,0.88);">
        Tanggal Acara: <strong><?= e($d['event_date'] ?: '-') ?></strong> • Lokasi: <?= e($d['event_location'] ?: '-') ?>
      </div>
    </div>
    <div style="text-align:right;">
      <span class="ct-badge" style="<?= e($b['stepBadge']['style']) ?>">
        <span style="width:8px; height:8px; border-radius:50%; background:<?= e($b['stepBadge']['dot']) ?>; display:inline-block;"></span>
        <?= e($b['stepBadge']['label']) ?>
      </span>
      <?php if (!empty($b['approvedOffer']) || !empty($b['latestOffer'])):
        $dispOffer = $b['approvedOffer'] ?: $b['latestOffer'];
      ?>
        <div style="margin-top:8px; font-size:12.5px; color:#F5D98B;">
          Total Full Payment: <strong style="color:#FFFFFF; font-size:16px;"><?= e(format_rupiah($dispOffer['total_price'])) ?></strong>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- KONSULTASI PELANGGAN -->
  <div class="ct-consult-bar">
    <div class="ct-consult-meta">
      <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
        <strong style="font-family:'Playfair Display',serif; font-size:16px; color:#501320;">💬 Konsultasi Pelanggan</strong>
        <span class="ct-pill <?= ($d['consultation_status'] ?? '') === 'konsultasi_selesai' ? 'ct-pill-green' : 'ct-pill-orange' ?>">
          <?= e($b['consultationLabel']) ?>
        </span>
      </div>
      <div style="font-size:12.5px; color:#5D4A4A;">
        Kontak Admin Resmi LilinNawa: <strong><?= e($officialWaDisplay) ?></strong>
        <?php if (!empty($stepTimestamps['2'])): ?>
          • Update terakhir: <?= e(format_date_short((string)$stepTimestamps['2'])) ?>
        <?php endif; ?>
      </div>
      <?php if (!empty($d['consultation_notes'])): ?>
        <div style="margin-top:8px; padding:8px 12px; background:#FFFFFF; border:1px solid #EAE0D5; border-left:3px solid #D4AF37; border-radius:8px; font-size:12.5px; color:#3D2E2E;">
          <strong>Catatan Konsultasi Admin:</strong> <?= e($d['consultation_notes']) ?>
        </div>
      <?php endif; ?>
    </div>
    <div class="ct-consult-actions">
      <a href="<?= e($waConsultLink) ?>" target="_blank" rel="noopener noreferrer" class="ct-btn-green">💬 Konsultasi via WhatsApp</a>
      <a href="../Communication_U/Inbox%20CS.php?order=<?= urlencode((string)$ord['order_number']) ?>" class="ct-btn-outline">📩 Chat Website</a>
    </div>
  </div>

  <!-- STEP 8 & 9 CELEBRATION BOX -->
  <?php if (!$isCancelled && (int)($d['custom_step'] ?? 1) >= 8 && $safeFinalLink !== ''): ?>
    <div class="ct-final-box">
      <div style="flex:1; min-width:250px;">
        <div style="font-size:12px; font-weight:800; color:#065F46; margin-bottom:5px;">
          <?= (int)$d['custom_step'] === 9 ? '🎁 STEP 9: UNDANGAN RESMI DISERAHKAN' : '✅ STEP 8: DESAIN SELESAI & LINK FINAL AKTIF' ?>
        </div>
        <h3 style="margin:0 0 6px; font-family:'Playfair Display',serif; color:#064E3B; font-size:21px;">
          Undangan Digital Custom Anda Siap Disebar!
        </h3>
        <div style="font-size:13px; color:#065F46; word-break:break-all; margin-bottom:12px;">
          Link Final: <a href="<?= e($safeFinalLink) ?>" target="_blank" rel="noopener noreferrer" style="font-weight:800; color:#047857;"><?= e($safeFinalLink) ?></a>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <a href="<?= e($safeFinalLink) ?>" target="_blank" rel="noopener noreferrer" class="ct-btn-green">🌐 Buka Undangan Final</a>
          <button type="button" class="ct-btn-outline" data-url="<?= e($safeFinalLink) ?>" onclick="copyCustomFinalLink(this.dataset.url)">📋 Salin Link</button>
          <a href="https://wa.me/?text=<?= e($shareFinalMsg) ?>" target="_blank" rel="noopener noreferrer" class="ct-btn-maroon">📤 Bagikan via WhatsApp</a>
        </div>
        <div id="customCopyToast" class="ct-copy-toast">✓ Link undangan final berhasil disalin ke clipboard!</div>
      </div>
      <div style="text-align:center; background:#FFFFFF; padding:12px; border-radius:14px; border:1px solid #A7F3D0;">
        <img src="<?= e($qrFinalUrl) ?>" alt="QR Code Undangan Final" style="width:136px; height:136px; display:block; margin:0 auto 6px;">
        <a href="<?= e($qrFinalUrl) ?>" target="_blank" rel="noopener noreferrer" style="font-size:11.5px; font-weight:700; color:#065F46; text-decoration:none;">⬇️ Unduh QR Code</a>
      </div>
    </div>
  <?php endif; ?>

  <!-- 1. PROGRESS 9 TAHAPAN -->
  <div class="ct-progress-card">
    <div class="ct-progress-head">
      <div class="ct-progress-title">📍 Progres 9 Tahap Custom Full Bespoke</div>
      <div class="ct-progress-sub">Tahap yang selesai otomatis terkunci &bull; progres diperbarui secara langsung dari sistem.</div>
    </div>
    <div class="ct-9step-grid">
      <?php foreach ($nineSteps as $st):
        $sNum = $st['num'];
        $sState = $stMap[$sNum] ?? null;
        $isDone = !$isCancelled && $sState && $sState['status'] === 'completed';
        $isAct = !$isCancelled && $sState && in_array($sState['status'], ['active', 'waiting_customer'], true);
        $ts = $stepTimestamps[(string)$sNum] ?? ($stepTimestamps[$sNum] ?? '');
      ?>
        <div class="ct-9step-node <?= $isDone ? 'done' : ($isAct ? 'active' : 'locked') ?>">
          <div class="ct-9step-num"><?= $isDone ? '✓' : (int)$sNum ?></div>
          <div class="ct-9step-title"><?= e($st['title']) ?></div>
          <div class="ct-9step-ts">
            <?php if ($isCancelled): ?>
              Dibatalkan
            <?php elseif ($isDone): ?>
              🔒 Selesai <?= $ts !== '' ? '• ' . e(format_date_short((string)$ts)) : '' ?>
            <?php elseif ($sState && $sState['status'] === 'waiting_customer'): ?>
              ⏳ Menunggu Anda
            <?php elseif ($isAct): ?>
              ● Aktif
            <?php else: ?>
              🔒 Menunggu
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (!$isCancelled): ?>

  <!-- 2. PENAWARAN HARGA RESMI -->
  <details class="ct-acc-section <?= $offerNeedsAction ? 'ct-acc-highlight' : '' ?>" <?= $openOfferAcc ? 'open' : '' ?>>
    <summary>
      <div class="ct-acc-head-left">
        <div class="ct-acc-title">
          💰 Penawaran Harga Resmi
          <?php if (!empty($b['latestOffer'])): ?>
            <span style="font-family:'Plus Jakarta Sans',sans-serif; font-size:11px; background:#FBF8F1; border:1px solid #DFD3C3; padding:2px 8px; border-radius:99px; color:#701C2F;">v<?= (int)$b['latestOffer']['version'] ?></span>
          <?php endif; ?>
        </div>
        <div class="ct-acc-summary-line">
          <?php if (!empty($b['approvedOffer'])): ?>
            Disetujui pada <?= e($d['offer_approved_at'] ?: '-') ?> • Estimasi <?= e($b['approvedOffer']['estimated_duration'] ?: '-') ?> • Kuota revisi <?= (int)$b['approvedOffer']['max_revisions'] ?>x
          <?php elseif (!empty($b['latestOffer'])): ?>
            Rincian biaya desain, fitur tambahan, estimasi kerja &amp; ketentuan revisi
          <?php else: ?>
            Admin akan mengirimkan penawaran resmi setelah tahap konsultasi selesai
          <?php endif; ?>
        </div>
      </div>
      <div class="ct-acc-head-right">
        <?php if (!empty($b['approvedOffer']) || !empty($b['latestOffer'])):
          $hdrOff = $b['approvedOffer'] ?: $b['latestOffer'];
        ?>
          <span class="ct-acc-price"><?= e(format_rupiah($hdrOff['total_price'])) ?></span>
        <?php endif; ?>
        <span class="ct-pill <?= e($offerStatusCls) ?>"><?= e($offerStatusText) ?></span>
        <span class="ct-chevron">▾</span>
      </div>
    </summary>
    <div class="ct-acc-body">
      <?php if (empty($b['latestOffer'])): ?>
        <div style="padding:14px; background:#FBF8F1; border:1px solid #EAE0D5; border-radius:12px; font-size:13px; color:#554444;">
          Status Konsultasi saat ini: <strong><?= e($b['consultationLabel']) ?></strong>. Penawaran harga resmi akan muncul di sini segera setelah Admin menyelesaikan konsultasi.
        </div>
      <?php else:
        $offer = $b['approvedOffer'] ?: $b['latestOffer'];
      ?>
        <div class="ct-offer-box">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px;">
            <strong style="font-size:15.5px; color:#501320;">Rincian Penawaran Harga Resmi v<?= (int)$offer['version'] ?></strong>
            <span class="ct-pill <?= e($offerStatusCls) ?>"><?= e(strtoupper(str_replace('_', ' ', (string)$offer['status']))) ?></span>
          </div>

          <div class="ct-kv"><span>Biaya Desain Custom Dasar</span><span><?= e(format_rupiah($offer['base_design_price'])) ?></span></div>
          <div class="ct-kv"><span>Biaya Fitur Tambahan</span><span><?= e(format_rupiah($offer['additional_features_price'])) ?></span></div>
          <?php if (!empty($featuresSnap)): ?>
            <div style="padding:8px 12px; margin:6px 0; background:#FFFFFF; border:1px dashed #DFD3C3; border-radius:10px; font-size:12px;">
              <div style="font-weight:700; color:#701C2F; margin-bottom:4px;">Rincian Fitur Tambahan Pilihan Awal:</div>
              <?php foreach ($featuresSnap as $fs):
                $fPrice = (float)($fs['estimated_price'] ?? 0);
              ?>
                <div style="display:flex; justify-content:space-between; gap:8px; padding:2px 0; color:#4A3636;">
                  <span>• <?= e($fs['feature_name'] ?? '') ?></span>
                  <span><?= ((int)($fs['is_free'] ?? 0) === 1 || $fPrice <= 0) ? 'Gratis' : e(format_rupiah($fPrice)) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if ((float)($offer['other_fee'] ?? 0) > 0): ?>
            <div class="ct-kv"><span>Biaya Lainnya / Prioritas</span><span><?= e(format_rupiah($offer['other_fee'])) ?></span></div>
          <?php endif; ?>
          <?php if ((float)($offer['discount_amount'] ?? 0) > 0): ?>
            <div class="ct-kv"><span>Diskon Khusus</span><span style="color:#059669;">- <?= e(format_rupiah($offer['discount_amount'])) ?></span></div>
          <?php endif; ?>
          <div class="ct-kv" style="border-bottom:2px solid #D4AF37; padding:12px 0;">
            <span style="font-size:14.5px; color:#501320;">TOTAL HARGA (FULL PAYMENT 100%)</span>
            <span style="font-size:19px; color:#701C2F;"><?= e(format_rupiah($offer['total_price'])) ?></span>
          </div>
          <div class="ct-kv"><span>Estimasi Waktu Pengerjaan</span><span><?= e($offer['estimated_duration'] ?: '-') ?></span></div>
          <div class="ct-kv"><span>Kuota Revisi yang Disepakati</span><span>Maksimal <?= (int)$offer['max_revisions'] ?>x revisi</span></div>
          <div class="ct-kv"><span>Daftar Fasilitas &amp; Fitur Disetujui</span><span><?= e($offer['agreed_facilities'] ?: '-') ?></span></div>
          <div class="ct-kv"><span>Ketentuan Revisi</span><span><?= e($offer['revision_terms'] ?: '-') ?></span></div>
          <div class="ct-kv"><span>Tanggal Persetujuan</span><span><?= e($d['offer_approved_at'] ?: '-') ?></span></div>
          <?php if (!empty($offer['admin_notes'])): ?>
            <div class="ct-kv"><span>Catatan Admin</span><span><?= e($offer['admin_notes']) ?></span></div>
          <?php endif; ?>

          <?php if (($offer['status'] ?? '') === 'dikirim'): ?>
            <div style="margin-top:16px; display:flex; gap:12px; flex-wrap:wrap; align-items:flex-start;">
              <form method="POST" action="<?= e($orderQueryAction) ?>">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="custom_approve_offer">
                <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                <input type="hidden" name="offer_id" value="<?= (int)$offer['id'] ?>">
                <button type="submit" class="ct-btn-green">✓ SETUJUI PENAWARAN</button>
              </form>

              <button type="button" class="ct-btn-danger-outline" onclick="var f=document.getElementById('revOfferForm'); f.style.display=f.style.display==='none'?'block':'none';">
                ✏️ MINTA REVISI PENAWARAN
              </button>
            </div>

            <form method="POST" action="<?= e($orderQueryAction) ?>" id="revOfferForm" style="display:none; margin-top:14px; padding-top:14px; border-top:1px dashed #DFD3C3;">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="custom_request_offer_revision">
              <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
              <input type="hidden" name="offer_id" value="<?= (int)$offer['id'] ?>">
              <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px; color:#701C2F;">Tuliskan penyesuaian harga / fitur yang Anda inginkan:</label>
              <textarea name="rejection_reason" rows="2" required class="ct-input" placeholder="Contoh: Mohon sesuaikan fitur tanpa Live Streaming agar lebih hemat..."></textarea>
              <button type="submit" class="ct-btn-maroon">Kirim Permintaan Revisi Penawaran</button>
            </form>
          <?php elseif (in_array((string)$offer['status'], ['revisi_diminta', 'ditolak'], true)): ?>
            <div style="margin-top:12px; padding:12px; background:#FFF1F2; border:1px solid #FECDD3; border-radius:10px; font-size:13px; color:#9F1239;">
              Anda telah meminta revisi penawaran: "<?= e($offer['rejection_reason'] ?? '') ?>". Pembayaran tetap terkunci sampai Admin mengirim penawaran baru yang Anda setujui.
            </div>
          <?php elseif (($offer['status'] ?? '') === 'disetujui'): ?>
            <div style="margin-top:12px; padding:12px; background:#ECFDF5; border:1px solid #A7F3D0; border-radius:10px; font-size:13px; color:#065F46;">
              ✓ Penawaran v<?= (int)$offer['version'] ?> telah Anda setujui secara manual pada <strong><?= e($d['offer_approved_at'] ?: '-') ?></strong> dan terkunci sebagai harga resmi pesanan.
            </div>
          <?php endif; ?>
        </div>

        <?php if (count($b['offers']) > 1): ?>
          <div style="margin-top:12px; font-size:12px; color:#6B5A5A;">
            <strong>Riwayat Versi Penawaran Sebelumnya:</strong>
            <?php foreach ($b['offers'] as $oldOff): if ((int)$oldOff['id'] === (int)$offer['id']) continue; ?>
              <div style="margin-top:6px; padding:8px 11px; background:#FBF8F1; border:1px solid #EAE0D5; border-radius:8px;">
                v<?= (int)$oldOff['version'] ?> — <?= e(format_rupiah($oldOff['total_price'])) ?> (<?= e(strtoupper(str_replace('_', ' ', (string)$oldOff['status']))) ?>) • <?= e($oldOff['sent_at'] ?: ($oldOff['created_at'] ?? '')) ?>
                <?php if (!empty($oldOff['rejection_reason'])): ?> • Catatan: "<?= e($oldOff['rejection_reason']) ?>"<?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </details>

  <!-- 3. PEMBAYARAN FULL PAYMENT 100% -->
  <details class="ct-acc-section <?= !empty($b['canPay']) ? 'ct-acc-highlight' : '' ?>" <?= $openPaymentAcc ? 'open' : '' ?>>
    <summary>
      <div class="ct-acc-head-left">
        <div class="ct-acc-title">💳 Pembayaran Full Payment (100%)</div>
        <div class="ct-acc-summary-line">
          <?php if (($d['custom_payment_status'] ?? '') === 'lunas'): ?>
            Diverifikasi Lunas oleh Admin pada <?= e($d['payment_verified_at'] ?: '-') ?>
          <?php elseif (($d['custom_payment_status'] ?? '') === 'menunggu_verifikasi'): ?>
            Konfirmasi dikirim pada <?= e($d['payment_submitted_at'] ?: '-') ?> • Menunggu verifikasi Admin
          <?php elseif (!empty($b['approvedOffer'])): ?>
            Silakan lakukan transfer Full Payment 100% dan kirim konfirmasi
          <?php else: ?>
            Terkunci sampai penawaran harga resmi pada Step 3 disetujui
          <?php endif; ?>
        </div>
      </div>
      <div class="ct-acc-head-right">
        <?php if (!empty($b['approvedOffer'])): ?>
          <span class="ct-acc-price"><?= e(format_rupiah($b['approvedOffer']['total_price'])) ?></span>
        <?php endif; ?>
        <span class="ct-pill <?= e($payStatusCls) ?>"><?= empty($b['approvedOffer']) ? '🔒 Terkunci' : e($b['paymentLabel']) ?></span>
        <span class="ct-chevron">▾</span>
      </div>
    </summary>
    <div class="ct-acc-body">
      <?php if (empty($b['approvedOffer'])): ?>
        <div style="padding:14px; background:#F3F4F6; border-radius:12px; font-size:13px; color:#4B5563;">
          🔒 Pembayaran terkunci sampai Anda menyetujui penawaran harga terbaru dari Admin pada Step 3.
        </div>
      <?php else: ?>
        <div style="margin-bottom:14px; padding:12px 14px; background:#FFFDF9; border:1px solid #EAE0D5; border-radius:12px;">
          <div class="ct-kv"><span>Total Pembayaran (Full Payment 100%)</span><span style="color:#701C2F;"><?= e(format_rupiah($b['approvedOffer']['total_price'])) ?></span></div>
          <div class="ct-kv"><span>Status Pembayaran</span><span><?= e($b['paymentLabel']) ?></span></div>
          <div class="ct-kv"><span>Metode Pembayaran</span><span><?= e($d['payment_method'] ?: '-') ?></span></div>
          <div class="ct-kv"><span>Bukti / Referensi Pembayaran</span><span><?= e($d['payment_reference'] ?: 'Belum dikirim') ?></span></div>
          <div class="ct-kv"><span>Tanggal Pembayaran Dikirim</span><span><?= e($d['payment_submitted_at'] ?: '-') ?></span></div>
          <div class="ct-kv"><span>Tanggal Verifikasi Admin</span><span><?= e($d['payment_verified_at'] ?: '-') ?></span></div>
        </div>

        <?php if (($d['custom_payment_status'] ?? '') === 'lunas'): ?>
          <div style="padding:14px; background:#ECFDF5; border:1px solid #A7F3D0; border-radius:12px; font-size:13px; color:#065F46;">
            ✓ Pembayaran Full Payment sebesar <strong><?= e(format_rupiah($b['approvedOffer']['total_price'])) ?></strong> telah diverifikasi <strong>LUNAS</strong> pada <?= e($d['payment_verified_at'] ?: '-') ?>.
            <?php if (empty($b['isWorkStarted'])): ?>
              <div style="margin-top:4px;">Tim desainer LilinNawa akan segera memulai pengerjaan desain Anda (Step 5).</div>
            <?php endif; ?>
          </div>
        <?php elseif (($d['custom_payment_status'] ?? '') === 'menunggu_verifikasi'): ?>
          <div style="padding:14px; background:#EEF2FF; border:1px solid #C7D2FE; border-radius:12px; font-size:13px; color:#3730A3;">
            ⏳ Konfirmasi pembayaran Full Payment <?= e(format_rupiah($b['approvedOffer']['total_price'])) ?> (<?= e($d['payment_method'] ?: '-') ?> — <?= e($d['payment_reference'] ?: '-') ?>) sedang menunggu verifikasi manual oleh Admin.
          </div>
        <?php else: ?>
          <?php if (($d['custom_payment_status'] ?? '') === 'ditolak' && !empty($d['payment_rejected_reason'])): ?>
            <div style="padding:12px 14px; background:#FEF2F2; border:1px solid #FECACA; border-radius:10px; color:#991B1B; font-size:13px; margin-bottom:14px;">
              ⚠️ Pembayaran sebelumnya ditolak Admin: <strong><?= e($d['payment_rejected_reason']) ?></strong>. Silakan kirim ulang konfirmasi pembayaran.
            </div>
          <?php endif; ?>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:14px; margin-bottom:14px;">
            <div style="padding:15px; background:#FBF8F1; border:1px solid #EAE0D5; border-radius:12px;">
              <div style="font-size:11.5px; font-weight:800; color:#701C2F; margin-bottom:8px;">REKENING RESMI LILINNAWA (FULL PAYMENT)</div>
              <div style="font-size:13px; line-height:1.7;">
                <strong><?= e($store['bank_name'] ?? 'BCA') ?>:</strong> <?= e($store['bank_account_no'] ?? '') ?> (a.n. <?= e($store['bank_account_holder'] ?? '') ?>)<br>
                <?php if (!empty($store['bank_mandiri_no'])): ?><strong>Mandiri:</strong> <?= e($store['bank_mandiri_no']) ?><br><?php endif; ?>
                <?php if (!empty($store['bank_bri_no'])): ?><strong>BRI:</strong> <?= e($store['bank_bri_no']) ?><br><?php endif; ?>
                <strong>Total Tagihan (100%):</strong> <span style="color:#701C2F; font-size:15.5px; font-weight:800;"><?= e(format_rupiah($b['approvedOffer']['total_price'])) ?></span>
              </div>
            </div>
            <?php $safeQris = safe_http_url($store['qris_image_url'] ?? ''); ?>
            <?php if ((int)($store['qris_active'] ?? 0) === 1 && $safeQris !== ''): ?>
              <div style="padding:15px; background:#FFFFFF; border:1px solid #EAE0D5; border-radius:12px; text-align:center;">
                <div style="font-size:11.5px; font-weight:800; color:#701C2F; margin-bottom:6px;">SCAN QRIS LILINNAWA</div>
                <img src="<?= e($safeQris) ?>" alt="QRIS LilinNawa" style="width:136px; height:136px; object-fit:contain;">
              </div>
            <?php endif; ?>
          </div>

          <form method="POST" action="<?= e($orderQueryAction) ?>">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="custom_submit_payment">
            <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
              <div>
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Metode Pembayaran</label>
                <select name="payment_method" class="ct-input">
                  <option value="QRIS LilinNawa (Full Payment)">QRIS LilinNawa (Full Payment)</option>
                  <option value="Transfer Bank BCA (Full Payment)">Transfer Bank BCA (Full Payment)</option>
                  <option value="Transfer Bank Mandiri (Full Payment)">Transfer Bank Mandiri (Full Payment)</option>
                  <option value="Transfer Bank BRI (Full Payment)">Transfer Bank BRI (Full Payment)</option>
                </select>
              </div>
              <div>
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Nama Pengirim / Nomor Referensi Transfer</label>
                <input type="text" name="payment_reference" required class="ct-input" placeholder="Contoh: Transfer BCA a.n. Dimas Aditya - 29 Nov">
              </div>
            </div>
            <button type="submit" class="ct-btn-maroon">💳 Kirim Konfirmasi Full Payment (<?= e(format_rupiah($b['approvedOffer']['total_price'])) ?>)</button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </details>

  <!-- 4. PREVIEW UNDANGAN & REVISI -->
  <details class="ct-acc-section <?= $openPreviewAcc ? 'ct-acc-highlight' : '' ?>" <?= $openPreviewAcc ? 'open' : '' ?>>
    <summary>
      <div class="ct-acc-head-left">
        <div class="ct-acc-title">🖼️ Preview Undangan &amp; Revisi</div>
        <div class="ct-acc-summary-line">
          Preview terunggah: <strong><?= count($b['previews']) ?></strong> • Kuota revisi: <strong><?= (int)$b['usedRevisions'] ?> / <?= (int)$b['maxRevisions'] ?>x</strong> terpakai (Sisa <?= (int)$b['remainingRevisions'] ?>x)
        </div>
      </div>
      <div class="ct-acc-head-right">
        <span class="ct-pill <?= e($previewStatusCls) ?>"><?= e($previewStatusText) ?></span>
        <span class="ct-chevron">▾</span>
      </div>
    </summary>
    <div class="ct-acc-body">
      <?php if (empty($b['isWorkStarted'])): ?>
        <div style="padding:14px; background:#F3F4F6; border-radius:12px; font-size:13px; color:#4B5563;">
          🔒 Preview desain akan muncul di sini setelah pembayaran lunas dan tim desainer memulai pengerjaan (Step 5).
        </div>
      <?php elseif (empty($b['previews'])): ?>
        <div style="padding:14px; background:#FBF8F1; border:1px solid #EAE0D5; border-radius:12px; font-size:13px; color:#554444;">
          🎨 Tim desainer LilinNawa sedang mengerjakan undangan Custom Anda (Step 5). Preview desain akan muncul di sini segera setelah siap ditinjau.
        </div>
      <?php else: ?>
        <div style="margin-bottom:12px; padding:11px 14px; background:#FFFDF9; border:1px solid #EAE0D5; border-radius:10px;">
          <div class="ct-kv"><span>Status Review</span><span><?= e($previewStatusText) ?></span></div>
          <div class="ct-kv"><span>Kuota Revisi</span><span><?= (int)$b['usedRevisions'] ?> / <?= (int)$b['maxRevisions'] ?>x terpakai (Sisa <?= (int)$b['remainingRevisions'] ?>x)</span></div>
          <div class="ct-kv"><span>Persetujuan Preview</span><span><?= !empty($d['design_approved_at']) ? 'Disetujui pada ' . e($d['design_approved_at']) : 'Belum disetujui' ?></span></div>
          <?php if (!empty($d['finalized_at'])): ?>
            <div class="ct-kv"><span>Informasi Finalisasi</span><span>Final pada <?= e($d['finalized_at']) ?><?= !empty($d['handed_over_at']) ? ' • Diserahkan ' . e($d['handed_over_at']) : '' ?></span></div>
          <?php endif; ?>
        </div>

        <?php foreach ($b['previews'] as $pv):
          $pvImg = safe_http_url($pv['image_url'] ?? '');
          $pvUrl = safe_http_url($pv['preview_url'] ?? '');
        ?>
          <div style="padding:14px; background:#FBF8F1; border:1px solid #EAE0D5; border-radius:12px; margin-bottom:10px;">
            <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
              <strong style="color:#501320;">v<?= (int)$pv['version'] ?> — <?= e($pv['title'] ?? 'Preview Desain') ?></strong>
              <span style="font-size:11.5px; color:#7A6666;"><?= e($pv['created_at'] ?? '') ?></span>
            </div>
            <?php if ($pvImg !== ''): ?>
              <div style="margin-top:10px;">
                <img src="<?= e($pvImg) ?>" alt="<?= e($pv['title'] ?? 'Preview') ?>" style="max-width:100%; max-height:300px; border-radius:10px; border:1px solid #DFD3C3;">
              </div>
            <?php endif; ?>
            <?php if ($pvUrl !== ''): ?>
              <div style="margin-top:10px;">
                <a href="<?= e($pvUrl) ?>" target="_blank" rel="noopener noreferrer" class="ct-btn-outline">🔗 Buka Live Preview Desain</a>
              </div>
            <?php endif; ?>
            <?php if (!empty($pv['admin_notes'])): ?>
              <div style="margin-top:8px; font-size:12.5px; color:#4A3636;"><strong>Catatan Desainer:</strong> <?= e($pv['admin_notes']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>

        <?php if ((int)($d['custom_step'] ?? 1) < 8 && empty($d['design_approved_at'])): ?>
          <?php if (!empty($b['hasOpenRevision'])): ?>
            <div style="padding:12px 14px; background:#FFFBEB; border:1px solid #FDE68A; border-radius:10px; font-size:13px; color:#92400E; margin-top:10px;">
              ⏳ Permintaan revisi Anda sedang dikerjakan oleh desainer. Tombol persetujuan atau revisi berikutnya akan terbuka kembali setelah preview terbaru diunggah.
            </div>
          <?php else: ?>
            <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:14px; align-items:flex-start;">
              <form method="POST" action="<?= e($orderQueryAction) ?>">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="custom_approve_design">
                <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                <button type="submit" class="ct-btn-green">✓ Setujui Desain untuk Finalisasi</button>
              </form>
              <?php if ((int)$b['remainingRevisions'] > 0): ?>
                <button type="button" class="ct-btn-outline" onclick="var r=document.getElementById('userRevisionForm'); r.style.display=r.style.display==='none'?'block':'none';">
                  ✏️ Ajukan Revisi (Sisa <?= (int)$b['remainingRevisions'] ?>x)
                </button>
              <?php else: ?>
                <span style="font-size:12.5px; color:#9A3412; font-weight:700; padding:10px 0;">Kuota revisi (<?= (int)$b['maxRevisions'] ?>x) telah habis.</span>
              <?php endif; ?>
            </div>

            <?php if ((int)$b['remainingRevisions'] > 0): ?>
              <form method="POST" action="<?= e($orderQueryAction) ?>" id="userRevisionForm" style="display:none; margin-top:14px; padding-top:14px; border-top:1px dashed #DFD3C3;">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="custom_request_revision">
                <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px; color:#501320;">Detail Catatan Revisi ke-<?= (int)$b['usedRevisions'] + 1 ?>:</label>
                <textarea name="revision_notes" rows="3" required class="ct-input" placeholder="Tuliskan bagian teks, warna, foto, atau tata letak yang ingin diperbaiki..."></textarea>
                <button type="submit" class="ct-btn-maroon">Kirim Permintaan Revisi</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>

        <?php if (!empty($b['revisions'])): ?>
          <div style="margin-top:16px; padding-top:14px; border-top:1px dashed #DFD3C3;">
            <strong style="font-size:13px; color:#501320;">Riwayat Revisi Desain:</strong>
            <?php foreach ($b['revisions'] as $rv): ?>
              <div style="margin-top:8px; padding:10px 12px; background:#FFFDF9; border:1px solid #EAE0D5; border-radius:10px; font-size:12.5px;">
                <div style="display:flex; justify-content:space-between; gap:8px;">
                  <strong>Revisi #<?= (int)$rv['revision_number'] ?></strong>
                  <span style="font-size:11px; font-weight:800; color:#701C2F;"><?= e(strtoupper(str_replace('_', ' ', (string)$rv['status']))) ?></span>
                </div>
                <div style="margin-top:4px; color:#374151;"><?= e($rv['notes'] ?? '') ?></div>
                <?php if (!empty($rv['admin_response'])): ?>
                  <div style="margin-top:4px; color:#065F46;"><strong>Respon Desainer:</strong> <?= e($rv['admin_response']) ?></div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </details>
  <?php endif; ?>

  <!-- 5. RINGKASAN BRIEF & DATA PESANAN CUSTOM (A-E ACCORDIONS) -->
  <div class="ct-card">
    <div class="ct-card-head">
      <div>
        <h3>📋 Ringkasan Brief &amp; Data Pesanan Custom</h3>
        <p class="ct-sub">Data pesanan Anda tersimpan aman sebagai arsip permanen (immutable snapshot).</p>
      </div>
    </div>

    <div class="ct-brief-stack">
      <details class="ct-brief-acc">
        <summary>
          <span>A. Informasi Pemesan — <small style="font-weight:500; color:#7A6666;"><?= e($ord['customer_name']) ?> • <?= e($ord['customer_phone']) ?></small></span>
          <span class="ct-chevron">▾</span>
        </summary>
        <div class="ct-brief-body">
          <?php if (!empty($snapPemesan)): ?>
            <?php foreach ($snapPemesan as $row): ?>
              <div class="ct-kv"><span><?= e($row['question_label']) ?></span><span><?= e($row['answer_value']) ?></span></div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="ct-kv"><span>Nama Lengkap</span><span><?= e($ord['customer_name'] ?: '-') ?></span></div>
            <div class="ct-kv"><span>Nomor WhatsApp</span><span><?= e($ord['customer_phone'] ?: '-') ?></span></div>
            <div class="ct-kv"><span>Email</span><span><?= e($ord['customer_email'] ?: '-') ?></span></div>
          <?php endif; ?>
        </div>
      </details>

      <details class="ct-brief-acc">
        <summary>
          <span>B. Informasi Acara — <small style="font-weight:500; color:#7A6666;"><?= e($d['event_type'] ?? '-') ?> • <?= e($d['event_name'] ?? '-') ?> (<?= e($d['event_date'] ?: '-') ?>)</small></span>
          <span class="ct-chevron">▾</span>
        </summary>
        <div class="ct-brief-body">
          <div class="ct-kv"><span>Jenis Acara</span><span><?= e($d['event_type'] ?? '-') ?><?= !empty($d['event_type_other']) ? ' (' . e($d['event_type_other']) . ')' : '' ?></span></div>
          <?php if (!empty($snapAcara)): ?>
            <?php foreach ($snapAcara as $row): ?>
              <div class="ct-kv"><span><?= e($row['question_label']) ?></span><span><?= e($row['answer_value']) ?></span></div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="ct-kv"><span>Nama Acara</span><span><?= e($d['event_name'] ?: '-') ?></span></div>
            <div class="ct-kv"><span>Tanggal Acara</span><span><?= e($d['event_date'] ?: '-') ?></span></div>
            <div class="ct-kv"><span>Lokasi Acara</span><span><?= e($d['event_location'] ?: '-') ?></span></div>
          <?php endif; ?>
        </div>
      </details>

      <details class="ct-brief-acc">
        <summary>
          <span>C. Konsep Desain — <small style="font-weight:500; color:#7A6666;"><?= e($d['visual_style'] ?: 'Custom Bebas Konsep') ?><?= !empty($d['color_palette']) ? ' • ' . e($d['color_palette']) : '' ?></small></span>
          <span class="ct-chevron">▾</span>
        </summary>
        <div class="ct-brief-body">
          <?php if (!empty($snapKonsep)): ?>
            <?php foreach ($snapKonsep as $row): ?>
              <div class="ct-kv">
                <span><?= e($row['question_label']) ?></span>
                <span>
                  <?php if (($row['input_type'] ?? '') === 'url' && safe_http_url($row['answer_value']) !== ''): ?>
                    <a href="<?= e(safe_http_url($row['answer_value'])) ?>" target="_blank" rel="noopener noreferrer" style="color:#701C2F; font-weight:700;"><?= e($row['answer_value']) ?></a>
                  <?php elseif (($row['input_type'] ?? '') === 'file' && !empty($row['answer_file_path'])): ?>
                    <a href="<?= e(safe_http_url($row['answer_file_path'])) ?>" target="_blank" rel="noopener noreferrer" style="color:#701C2F; font-weight:700;">📎 Lihat Lampiran</a>
                  <?php else: ?>
                    <?= e($row['answer_value']) ?>
                  <?php endif; ?>
                </span>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="ct-kv"><span>Tema Konsep</span><span><?= e($d['concept_theme'] ?: '-') ?></span></div>
            <div class="ct-kv"><span>Gaya Visual</span><span><?= e($d['visual_style'] ?: '-') ?></span></div>
            <div class="ct-kv"><span>Palet Warna</span><span><?= e($d['color_palette'] ?: '-') ?></span></div>
            <div class="ct-kv"><span>Link Referensi</span><span><?= e($d['reference_links'] ?: '-') ?></span></div>
          <?php endif; ?>

          <?php if (!empty($uploadedRefFiles)): ?>
            <div style="margin-top:10px; padding-top:8px; border-top:1px dashed #EFE5D8;">
              <div style="font-size:12px; font-weight:700; color:#701C2F; margin-bottom:6px;">File Moodboard / Referensi Terunggah:</div>
              <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <?php foreach ($uploadedRefFiles as $rf):
                  $rfUrl = safe_http_url($rf['file_path'] ?? ($rf['url'] ?? ''));
                  if ($rfUrl === '') continue;
                ?>
                  <a href="<?= e($rfUrl) ?>" target="_blank" rel="noopener noreferrer" class="ct-btn-soft" style="text-decoration:none;">
                    📎 <?= e($rf['file_name'] ?? ($rf['original_name'] ?? basename($rfUrl))) ?>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </details>

      <details class="ct-brief-acc">
        <summary>
          <span>D. Fitur Tambahan — <small style="font-weight:500; color:#7A6666;"><?= count($featuresSnap) ?> fitur dipilih • Est. <?= e(format_rupiah($d['estimated_features_total'] ?? 0)) ?></small></span>
          <span class="ct-chevron">▾</span>
        </summary>
        <div class="ct-brief-body">
          <?php if (!empty($featuresSnap)): ?>
            <?php foreach ($featuresSnap as $fs):
              $fPrice = (float)($fs['estimated_price'] ?? 0);
              $fName = (string)($fs['feature_name'] ?? '');
              $isAgreed = !empty($b['approvedOffer']['agreed_facilities']) && stripos((string)$b['approvedOffer']['agreed_facilities'], $fName) !== false;
            ?>
              <div class="ct-feat-row">
                <div>
                  <strong style="color:#2C1E1E;"><?= e($fName) ?></strong>
                  <div style="font-size:11.5px; color:#7A6666;"><?= e($fs['feature_category'] ?? 'Umum') ?></div>
                </div>
                <div style="text-align:right;">
                  <div style="font-weight:700; color:<?= ((int)($fs['is_free'] ?? 0) === 1 || $fPrice <= 0) ? '#047857' : '#701C2F' ?>;">
                    <?= ((int)($fs['is_free'] ?? 0) === 1 || $fPrice <= 0) ? 'Gratis' : '+ ' . e(format_rupiah($fPrice)) ?>
                  </div>
                  <span style="font-size:10.5px; font-weight:700; color:<?= $isAgreed ? '#065F46' : '#8A6B2F' ?>;">
                    <?= !empty($b['approvedOffer']) ? ($isAgreed ? '✓ Disetujui di Penawaran' : 'Sesuai Kesepakatan Penawaran') : 'Menunggu Penawaran Resmi' ?>
                  </span>
                </div>
              </div>
            <?php endforeach; ?>
            <div class="ct-kv" style="margin-top:6px; padding-top:10px; border-top:1px solid #EAE0D5;">
              <span>Total Estimasi Awal Fitur Tambahan</span>
              <span style="color:#701C2F;"><?= e(format_rupiah($d['estimated_features_total'] ?? 0)) ?></span>
            </div>
          <?php else: ?>
            <div style="padding:10px 0; font-size:13px; color:#7A6666;">Tidak ada fitur tambahan spesifik yang dipilih saat pemesanan.</div>
          <?php endif; ?>

          <?php if (!empty($d['other_features'])): ?>
            <div class="ct-kv"><span>Permintaan Fitur Lainnya</span><span><?= e($d['other_features']) ?></span></div>
          <?php endif; ?>
          <?php if (!empty($b['approvedOffer']['agreed_facilities'])): ?>
            <div class="ct-kv"><span>Daftar Fitur Disetujui (Penawaran Final)</span><span style="color:#065F46;"><?= e($b['approvedOffer']['agreed_facilities']) ?></span></div>
          <?php endif; ?>
        </div>
      </details>

      <details class="ct-brief-acc">
        <summary>
          <span>E. Catatan Khusus — <small style="font-weight:500; color:#7A6666;">Permintaan desain &amp; instruksi untuk desainer</small></span>
          <span class="ct-chevron">▾</span>
        </summary>
        <div class="ct-brief-body">
          <?php if (!empty($snapCatatan)): ?>
            <?php foreach ($snapCatatan as $row): ?>
              <div class="ct-kv"><span><?= e($row['question_label']) ?></span><span><?= e($row['answer_value']) ?></span></div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="ct-kv"><span>Catatan Khusus untuk Desainer</span><span><?= e($d['special_notes'] ?: 'Tidak ada catatan khusus tambahan.') ?></span></div>
          <?php endif; ?>
        </div>
      </details>
    </div>
  </div>

  <!-- 6. PEMBATALAN & REFUND KHUSUS LAYANAN CUSTOM -->
  <details class="ct-acc-section" style="border-color:#F5D0D8;" <?= $openRefundAcc ? 'open' : '' ?>>
    <summary>
      <div class="ct-acc-head-left">
        <div class="ct-acc-title">🛡️ Pembatalan &amp; Refund Khusus Layanan Custom</div>
        <div class="ct-acc-summary-line">Kebijakan dan pengajuan pembatalan/refund khusus Custom Full Bespoke</div>
      </div>
      <div class="ct-acc-head-right">
        <?php if (!empty($b['customRefund'])): ?>
          <span class="ct-pill ct-pill-red"><?= e(strtoupper(str_replace('_', ' ', (string)$b['customRefund']['status']))) ?></span>
        <?php elseif (($b['refundMode'] ?? 'none') !== 'none'): ?>
          <span class="ct-pill ct-pill-neutral">Tersedia</span>
        <?php else: ?>
          <span class="ct-pill ct-pill-neutral">Tidak Tersedia</span>
        <?php endif; ?>
        <span class="ct-chevron">▾</span>
      </div>
    </summary>
    <div class="ct-acc-body">
      <p style="margin:0 0 12px; font-size:13px; color:#6B5A5A;"><?= e($customSettings['refund_policy'] ?? '') ?></p>

      <?php if (!empty($b['customRefund'])): $cr = $b['customRefund']; ?>
        <div style="padding:14px 16px; background:#FFF8F8; border:1.5px solid #FECACA; border-radius:12px; font-size:13px;">
          <div style="font-weight:800; color:#991B1B; margin-bottom:6px;">
            Status Pengajuan Refund Custom: <?= e(strtoupper(str_replace('_', ' ', (string)$cr['status']))) ?>
          </div>
          <div>Tahap: <strong><?= ($cr['refund_stage'] ?? '') === 'saat_pengerjaan' ? 'Saat Pengerjaan (Evaluasi Admin)' : 'Sebelum Pengerjaan (100%)' ?></strong></div>
          <div>Nominal Diajukan: <strong><?= e(format_rupiah($cr['requested_amount'])) ?></strong> • Disetujui: <strong><?= e(format_rupiah($cr['approved_amount'])) ?></strong></div>
          <div>Rekening Tujuan: <?= e($cr['bank_name']) ?> — <?= e($cr['account_number']) ?> (a.n. <?= e($cr['account_name']) ?>)</div>
          <?php if (!empty($cr['admin_notes'])): ?>
            <div style="margin-top:6px; color:#501320;"><strong>Catatan Evaluasi Admin:</strong> <?= e($cr['admin_notes']) ?></div>
          <?php endif; ?>
          <?php if (!empty($cr['transfer_proof'])): ?>
            <div style="margin-top:4px; color:#065F46;"><strong>Ref Transfer:</strong> <?= e($cr['transfer_proof']) ?></div>
          <?php endif; ?>
        </div>
      <?php elseif (($b['refundMode'] ?? 'none') !== 'none'): ?>
        <button type="button" class="ct-btn-danger-outline" onclick="var rf=document.getElementById('customRefundFormBox'); rf.style.display=rf.style.display==='none'?'block':'none';">
          <?php if ($b['refundMode'] === 'cancel_unpaid'): ?>
            🚫 Batalkan Pesanan Custom
          <?php elseif ($b['refundMode'] === 'full_before_work'): ?>
            💸 Batalkan &amp; Ajukan Refund Custom 100%
          <?php else: ?>
            📋 Ajukan Evaluasi Refund Custom (Tahap Pengerjaan)
          <?php endif; ?>
        </button>

        <form method="POST" action="<?= e($orderQueryAction) ?>" id="customRefundFormBox" style="display:none; margin-top:14px; padding:16px; background:#FFFDFB; border:1px solid #EAE0D5; border-radius:12px;">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="custom_request_refund">
          <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">

          <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Alasan Pembatalan / Pengajuan Refund *</label>
          <input type="text" name="refund_reason" required class="ct-input" placeholder="Contoh: Perubahan jadwal acara / perubahan kebutuhan konsep">

          <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Catatan Tambahan (Opsional)</label>
          <textarea name="refund_notes" rows="2" class="ct-input" placeholder="Informasi tambahan untuk Admin..."></textarea>

          <?php if ($b['refundMode'] !== 'cancel_unpaid'): ?>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:10px;">
              <div>
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Bank / E-Wallet *</label>
                <select name="bank_name" class="ct-input">
                  <option value="BCA">BCA</option>
                  <option value="Mandiri">Mandiri</option>
                  <option value="BRI">BRI</option>
                  <option value="BNI">BNI</option>
                  <option value="BSI">BSI</option>
                  <option value="GoPay / OVO / DANA">GoPay / OVO / DANA</option>
                </select>
              </div>
              <div>
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Nomor Rekening *</label>
                <input type="text" name="account_number" required class="ct-input" placeholder="Nomor rekening tujuan refund">
              </div>
              <div>
                <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:5px;">Nama Pemilik Rekening *</label>
                <input type="text" name="account_name" required class="ct-input" placeholder="Sesuai buku tabungan">
              </div>
            </div>
            <label style="display:flex; gap:8px; align-items:flex-start; font-size:12.5px; color:#501320; margin:6px 0 12px; cursor:pointer;">
              <input type="checkbox" name="policy_agreed" value="1" required style="margin-top:2px;">
              <span>Saya telah membaca dan menyetujui kebijakan refund khusus Layanan Custom Full Bespoke LilinNawa.</span>
            </label>
          <?php endif; ?>

          <button type="submit" class="ct-btn-maroon">Kirim Pengajuan Sekarang</button>
        </form>
      <?php else: ?>
        <div style="font-size:12.5px; color:#7A6666;">
          Pengajuan pembatalan/refund tidak tersedia untuk status pesanan saat ini (sudah selesai, diserahkan, atau dibatalkan).
        </div>
      <?php endif; ?>
    </div>
  </details>
</div>

<script>
  function copyCustomFinalLink(url) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(function() {
        var toast = document.getElementById('customCopyToast');
        if (toast) {
          toast.style.display = 'inline-block';
          setTimeout(function() { toast.style.display = 'none'; }, 3000);
        }
      });
    }
  }
</script>
