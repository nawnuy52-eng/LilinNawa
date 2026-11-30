<?php
/**
 * Admin Custom Full Bespoke 9-Step Locked Detail Workbench Partial (PHP Native)
 */
$ord = $detail_item['order'];
$b = $detail_item['bundle'];
$d = $b['detail'];
$stMap = $b['stepStates'];
$waAdminMsg = 'Halo Kak ' . $ord['customer_name'] . ', kami dari tim LilinNawa Digital Invitation menindaklanjuti pesanan Custom Full Bespoke ' . $ord['order_number'] . ' (' . $d['event_type'] . ' - ' . $d['event_name'] . '). Mari kita lanjutkan konsultasi konsep & penawarannya.';
$waLink = whatsapp_link($ord['customer_phone'], $waAdminMsg);
$isCancelled = ($ord['status'] === 'dibatalkan');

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

$sectionLabels = [
    'informasi_pemesan' => 'A. Informasi Pemesan',
    'informasi_acara' => 'B. Informasi & Detail Acara',
    'konsep_desain' => 'C. Konsep & Gaya Desain',
    'referensi_moodboard' => 'D. Referensi & Moodboard',
    'catatan_khusus' => 'E. Catatan Khusus Desainer',
];

$prefillExtraPrice = $b['latestOffer'] ? (int)$b['latestOffer']['additional_features_price'] : (int)($d['estimated_features_total'] ?? 0);
if ($b['latestOffer']) {
    $prefillFacilities = (string)($b['latestOffer']['agreed_facilities'] ?? '');
} elseif (!empty($d['features_snapshot'])) {
    $prefillFacilities = implode(', ', array_map(static function ($f) { return $f['name']; }, $d['features_snapshot']));
} else {
    $prefillFacilities = implode(', ', $d['requested_features'] ?: []);
}

$offerFeatMap = [];
foreach ($d['features_snapshot'] as $fs) {
    $k = strtolower((string)$fs['name']);
    $offerFeatMap[$k] = [
        'name' => $fs['name'],
        'price' => ((int)$fs['is_free'] === 1) ? 0 : (int)$fs['additional_price'],
        'selectedByDefault' => true,
    ];
}
foreach ($orderable_custom_features as $cf) {
    $k = strtolower((string)$cf['name']);
    if (!isset($offerFeatMap[$k])) {
        $offerFeatMap[$k] = [
            'name' => $cf['name'],
            'price' => ((int)$cf['is_free'] === 1) ? 0 : (int)$cf['additional_price'],
            'selectedByDefault' => false,
        ];
    }
}
$offerSelectableFeatures = array_values($offerFeatMap);

$accClass = static function (int $stepNum) use ($stMap): string {
    $s = $stMap[$stepNum] ?? null;
    if (!$s) return 'st-waiting';
    if ($s['status'] === 'completed') return 'st-completed';
    if ($s['status'] === 'active') return 'st-active';
    if ($s['status'] === 'waiting_customer') return 'st-waiting-customer';
    return 'st-waiting';
};
$badgeClass = static function (int $stepNum) use ($stMap): string {
    $s = $stMap[$stepNum] ?? null;
    if (!$s) return 'cd-lb-wait';
    if ($s['status'] === 'completed') return 'cd-lb-done';
    if ($s['status'] === 'active') return 'cd-lb-active';
    if ($s['status'] === 'waiting_customer') return 'cd-lb-wait-cust';
    return 'cd-lb-wait';
};
$badgeIcon = static function (int $stepNum) use ($stMap): string {
    $s = $stMap[$stepNum] ?? null;
    if (!$s) return '🔒';
    if ($s['status'] === 'completed') return '🔒 ✓';
    if ($s['status'] === 'active') return '●';
    if ($s['status'] === 'waiting_customer') return '⏳';
    return '🔒';
};
$shouldOpen = static function (int $stepNum) use ($stMap): bool {
    $s = $stMap[$stepNum] ?? null;
    return $s && in_array($s['status'], ['active', 'waiting_customer'], true);
};
?>
<div class="cd-detail-wrap">
  <div class="cs-topbar-nav">
    <a href="Layanan%20Custom.php" class="cs-btn-back">&larr; Kembali ke Daftar Pesanan Custom</a>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a href="<?= e($waLink) ?>" target="_blank" rel="noopener noreferrer" class="cs-btn-wa">💬 Chat WhatsApp Pelanggan</a>
      <a href="../COMMUNICATION_A/Inbox.php?room=<?= urlencode($detail_chat_room) ?>" class="cs-btn-outline-maroon">📩 Buka Inbox Chat Website</a>
    </div>
  </div>

  <div class="cd-order-hero">
    <div>
      <div class="cd-eyebrow">CUSTOM FULL BESPOKE • <?= e($d['event_type']) ?><?= !empty($d['event_type_other']) ? ' (' . e($d['event_type_other']) . ')' : '' ?></div>
      <h2 style="margin:6px 0 4px; font-family:'Playfair Display',serif; font-size:26px; color:#FFFFFF;"><?= e($ord['order_number']) ?> — <?= e($d['event_name']) ?></h2>
      <div style="font-size:13px; color:rgba(255,255,255,0.88);">
        Pemesan: <strong><?= e($ord['customer_name']) ?></strong> • WA: <?= e($ord['customer_phone']) ?> • Email: <?= e($ord['customer_email'] ?: '-') ?> • Dibuat: <?= e(format_date_short($ord['created_at'])) ?>
      </div>
    </div>
    <div style="text-align:right;">
      <span class="cd-step-pill" style="<?= e($b['stepBadge']['style']) ?>">
        <span style="width:8px; height:8px; border-radius:50%; background:<?= e($b['stepBadge']['dot']) ?>; display:inline-block;"></span>
        <?= e($b['stepBadge']['label']) ?>
      </span>
      <div style="margin-top:8px; font-size:13px; color:#F5D98B;">
        <?php if ($b['approvedOffer']): ?>
          Total Disepakati: <strong style="font-size:18px; color:#FFFFFF;"><?= e(format_rupiah($b['approvedOffer']['total_price'])) ?></strong>
        <?php elseif ($b['latestOffer']): ?>
          Penawaran v<?= (int)$b['latestOffer']['version'] ?>: <strong style="font-size:18px; color:#FFFFFF;"><?= e(format_rupiah($b['latestOffer']['total_price'])) ?></strong>
        <?php else: ?>
          Estimasi Awal Fitur: <strong style="color:#FFFFFF;"><?= e(format_rupiah($d['estimated_features_total'] ?? 0)) ?></strong> (Belum Penawaran)
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="cs-card" style="margin-bottom:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
      <div style="font-size:13px; font-weight:800; color:#501320;">📍 Status Penguncian &amp; Progres 9 Tahap Custom Full Bespoke</div>
      <div style="font-size:11.5px; color:#7A6666;">Tahap yang selesai otomatis terkunci agar alur pesanan selalu konsisten.</div>
    </div>
    <div class="cd-9step-grid">
      <?php foreach ($nineSteps as $st):
        $sState = $stMap[$st['num']];
        $isDone = ($sState['status'] === 'completed');
        $isAct = in_array($sState['status'], ['active', 'waiting_customer'], true);
        $ts = $d['step_timestamps'][(string)$st['num']] ?? ($d['step_timestamps'][$st['num']] ?? '');
      ?>
        <div class="cd-9step-node <?= $isDone ? 'done' : ($isAct ? 'active' : 'locked') ?>">
          <div class="cd-9step-num"><?= $isDone ? '✓' : (int)$st['num'] ?></div>
          <div class="cd-9step-title"><?= e($st['title']) ?></div>
          <div class="cd-9step-ts">
            <?php if ($isCancelled): ?>
              Dibatalkan
            <?php elseif ($isDone): ?>
              🔒 Selesai <?= $ts ? '• ' . e(format_date_short($ts)) : '' ?>
            <?php elseif ($sState['status'] === 'waiting_customer'): ?>
              ⏳ Pelanggan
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

  <div class="cd-workspace-grid">
    <!-- LEFT COLUMN: Immutable Snapshot & Refund & Log -->
    <div class="cd-col">
      <div class="cs-card">
        <div class="cs-card-head">
          <h3>📄 Snapshot Jawaban Formulir Pelanggan (Permanen)</h3>
          <p>Data asli saat pesanan dibuat. Tidak berubah meskipun Admin mengedit pertanyaan formulir di masa depan.</p>
        </div>
        <?php if (!empty($d['form_snapshot'])):
          $grouped = [];
          foreach ($d['form_snapshot'] as $item) {
              $grouped[$item['section']][] = $item;
          }
          $sIdx = 0;
          foreach ($sectionLabels as $secKey => $secTitle):
            $rows = $grouped[$secKey] ?? [];
            if (empty($rows)) continue;
        ?>
            <details class="cd-snap-details" <?= $sIdx < 2 ? 'open' : '' ?>>
              <summary>
                <span><?= e($secTitle) ?> (<?= count($rows) ?>)</span>
                <span class="cd-acc-chevron">▾</span>
              </summary>
              <div class="cd-snap-details-body">
                <?php foreach ($rows as $row): ?>
                  <div class="cd-kv-row">
                    <span class="cd-k"><?= e($row['label']) ?></span>
                    <span class="cd-v">
                      <?php if ($row['input_type'] === 'url' && !empty($row['answer']) && is_valid_http_url($row['answer'])): ?>
                        <a href="<?= e($row['answer']) ?>" target="_blank" rel="noopener noreferrer" style="color:#701C2F; font-weight:700; word-break:break-all;"><?= e($row['answer']) ?></a>
                      <?php elseif ($row['input_type'] === 'file' && !empty($row['answer'])): ?>
                        <?php foreach (explode(',', (string)$row['answer']) as $fp): $cleanFp = trim($fp); if ($cleanFp === '') continue; ?>
                          <a href="<?= e(app_url('/' . ltrim($cleanFp, '/'))) ?>" target="_blank" rel="noopener noreferrer" class="cs-file-chip">📎 Buka Lampiran</a>
                        <?php endforeach; ?>
                      <?php else: ?>
                        <?= e($row['answer'] ?: '-') ?>
                      <?php endif; ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              </div>
            </details>
        <?php $sIdx++; endforeach; else: ?>
          <div class="cd-kv-row"><span class="cd-k">Jenis Acara</span><span class="cd-v"><?= e($d['event_type']) ?></span></div>
          <div class="cd-kv-row"><span class="cd-k">Nama Acara</span><span class="cd-v"><?= e($d['event_name']) ?></span></div>
          <div class="cd-kv-row"><span class="cd-k">Tanggal &amp; Waktu</span><span class="cd-v"><?= e($d['event_date']) ?> • <?= e($d['event_time']) ?></span></div>
          <div class="cd-kv-row"><span class="cd-k">Lokasi</span><span class="cd-v"><?= e($d['event_location']) ?> — <?= e($d['event_address']) ?></span></div>
          <div class="cd-kv-row"><span class="cd-k">Gaya &amp; Tema</span><span class="cd-v"><?= e($d['design_style']) ?> / <?= e($d['design_theme'] ?: '-') ?></span></div>
          <div class="cd-kv-row"><span class="cd-k">Palet Warna</span><span class="cd-v"><?= e($d['color_palette'] ?: '-') ?></span></div>
          <div class="cd-kv-row"><span class="cd-k">Catatan Desainer</span><span class="cd-v"><?= e($d['designer_notes'] ?: '-') ?></span></div>
        <?php endif; ?>

        <?php if (!empty($d['uploaded_reference_files'])): ?>
          <div class="cd-snap-group" style="margin-top:12px;">
            <div class="cd-snap-heading">📎 File Referensi Moodboard Terunggah</div>
            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:8px;">
              <?php foreach ($d['uploaded_reference_files'] as $rf):
                $rfUrl = (string)($rf['url'] ?? '');
                $isPdf = (strtolower(substr($rfUrl, -4)) === '.pdf');
              ?>
                <a href="<?= e(app_url('/' . ltrim($rfUrl, '/'))) ?>" target="_blank" rel="noopener noreferrer" class="cd-ref-file-card">
                  <?php if (!$isPdf): ?>
                    <img src="<?= e(app_url('/' . ltrim($rfUrl, '/'))) ?>" alt="<?= e($rf['original_name'] ?? 'Referensi') ?>">
                  <?php else: ?>
                    <div class="cd-pdf-thumb">PDF</div>
                  <?php endif; ?>
                  <span><?= e($rf['original_name'] ?? basename($rfUrl)) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="cs-card" style="margin-top:18px;">
        <div class="cs-card-head">
          <h3>✨ Snapshot Fitur Pilihan Pelanggan</h3>
          <p>Estimasi fitur awal dari katalog Custom (menjadi bahan pertimbangan harga, bukan harga final).</p>
        </div>
        <?php if (!empty($d['features_snapshot'])): ?>
          <div class="cd-feat-snap-list">
            <?php foreach ($d['features_snapshot'] as $fs): ?>
              <div class="cd-feat-snap-item">
                <div>
                  <div style="font-weight:700; color:#2C1E1E;"><?= e($fs['name']) ?></div>
                  <div style="font-size:11.5px; color:#7A6666;"><?= e($fs['category']) ?><?= !empty($fs['implementation_note']) ? ' • ' . e($fs['implementation_note']) : '' ?></div>
                </div>
                <div style="font-weight:700; color:<?= ((int)$fs['is_free'] === 1 || (int)$fs['additional_price'] === 0) ? '#047857' : '#701C2F' ?>; white-space:nowrap;">
                  <?= ((int)$fs['is_free'] === 1 || (int)$fs['additional_price'] === 0) ? 'Gratis' : ('+ ' . e(format_rupiah($fs['additional_price']))) ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="cd-est-total-bar">
            <span>Total Estimasi Fitur Tambahan</span>
            <strong><?= e(format_rupiah($d['estimated_features_total'] ?? 0)) ?></strong>
          </div>
        <?php else: ?>
          <div style="font-size:13px; color:#777;">Pelanggan belum memilih fitur spesifik dari daftar.</div>
        <?php endif; ?>
        <?php if (!empty($d['other_features'])): ?>
          <div style="margin-top:10px; padding:10px 12px; background:#FBF8F1; border-radius:10px; border:1px solid #EAE0D5; font-size:12.5px;">
            <strong>Permintaan Fitur Tambahan Lainnya:</strong> <?= e($d['other_features']) ?>
          </div>
        <?php endif; ?>
      </div>

      <?php if ($detail_refund): ?>
        <div class="cs-card" style="margin-top:18px; border:2px solid #DC2626; background:#FFF8F8;">
          <div class="cs-card-head">
            <h3 style="color:#991B1B;">💸 Pengajuan Refund Khusus Custom</h3>
            <p>Tahap pengajuan: <strong><?= $detail_refund['refund_stage'] === 'saat_pengerjaan' ? 'Saat Pengerjaan (Evaluasi Admin)' : 'Sebelum Pengerjaan (Full 100%)' ?></strong></p>
          </div>
          <div class="cd-kv-row"><span class="cd-k">Status Saat Ini</span><span class="cd-v"><span class="cs-badge cs-b-maroon"><?= e(strtoupper(str_replace('_', ' ', (string)$detail_refund['status']))) ?></span></span></div>
          <div class="cd-kv-row"><span class="cd-k">Nominal Diajukan</span><span class="cd-v"><strong><?= e(format_rupiah($detail_refund['requested_amount'])) ?></strong></span></div>
          <div class="cd-kv-row"><span class="cd-k">Nominal Disetujui</span><span class="cd-v"><strong><?= e(format_rupiah($detail_refund['approved_amount'])) ?></strong></span></div>
          <div class="cd-kv-row"><span class="cd-k">Rekening Tujuan</span><span class="cd-v"><?= e($detail_refund['bank_name']) ?> — <?= e($detail_refund['account_number']) ?> (a.n. <?= e($detail_refund['account_name']) ?>)</span></div>
          <div class="cd-kv-row"><span class="cd-k">Alasan Pelanggan</span><span class="cd-v"><?= e($detail_refund['reason']) ?><?= !empty($detail_refund['notes']) ? ' — ' . e($detail_refund['notes']) : '' ?></span></div>

          <form method="POST" action="Layanan%20Custom.php" class="cs-form" style="margin-top:14px;">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="custom_manage_refund">
            <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
            <input type="hidden" name="custom_refund_id" value="<?= (int)$detail_refund['id'] ?>">
            <div class="cs-row-2">
              <div class="cs-field">
                <label>Update Status Refund Custom</label>
                <select name="refund_status">
                  <?php foreach (['diajukan'=>'Diajukan','evaluasi_admin'=>'Evaluasi Admin','disetujui'=>'Disetujui','diproses_transfer'=>'Diproses Transfer','selesai'=>'Selesai (Dana Dikembalikan)','ditolak'=>'Ditolak'] as $sk=>$sl): ?>
                    <option value="<?= e($sk) ?>" <?= $detail_refund['status'] === $sk ? 'selected' : '' ?>><?= e($sl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="cs-field">
                <label>Nominal Disetujui (Rp)</label>
                <input type="number" name="approved_amount" min="0" max="<?= (int)$detail_refund['requested_amount'] ?>" value="<?= (int)($detail_refund['approved_amount'] ?: $detail_refund['requested_amount']) ?>">
              </div>
            </div>
            <div class="cs-field">
              <label>Bukti / Nomor Referensi Transfer (Opsional)</label>
              <input type="text" name="transfer_proof" value="<?= e($detail_refund['transfer_proof'] ?? '') ?>" placeholder="Contoh: TRF-BCA-20261129-001">
            </div>
            <div class="cs-field">
              <label>Catatan Evaluasi Admin</label>
              <textarea name="admin_notes" rows="2" placeholder="Hasil evaluasi progres desain & penjelasan nominal refund..."><?= e($detail_refund['admin_notes'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="cs-btn-primary">Simpan Keputusan Refund Custom</button>
          </form>
        </div>
      <?php endif; ?>

      <div class="cs-card" style="margin-top:18px;">
        <details class="cd-snap-details" style="border:none; margin:0;">
          <summary style="background:transparent; padding:0 0 8px;">
            <span style="font-family:'Playfair Display',serif; font-size:17px; color:#501320;">📜 Log Riwayat Status Custom (<?= count($b['logs']) ?>)</span>
            <span class="cd-acc-chevron">▾</span>
          </summary>
          <div class="cd-log-list" style="margin-top:8px;">
            <?php foreach ($b['logs'] as $lg): ?>
              <div class="cd-log-item">
                <div style="display:flex; justify-content:space-between; gap:8px;">
                  <strong>Step <?= (int)$lg['step'] ?> — <?= e($lg['status_label']) ?></strong>
                  <span style="font-size:11px; color:#887777;"><?= e($lg['created_at']) ?></span>
                </div>
                <div style="font-size:12.5px; color:#554444; margin-top:3px;"><?= e($lg['note']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </details>
      </div>
    </div>

    <!-- RIGHT COLUMN: Strictly Locked 9-Step Controls -->
    <div class="cd-col">
      <?php if ($isCancelled): ?>
        <div class="cs-card" style="background:#FFF1F2; border-color:#FECDD3;">
          <h3 style="color:#9F1239; margin:0 0 6px;">🚫 Pesanan Custom Dibatalkan</h3>
          <p style="margin:0; font-size:13px; color:#881337;">Alasan: <?= e($ord['cancel_reason'] ?: '-') ?>. Seluruh tahapan pengerjaan terkunci permanen.</p>
        </div>
      <?php else: ?>

      <!-- STEP 1 -->
      <details class="cd-step-acc <?= $accClass(1) ?>">
        <summary>
          <div class="cd-step-acc-left">
            <div class="cd-step-acc-num">✓</div>
            <div>
              <div class="cd-step-acc-title">Step 1 — Pesanan Dibuat</div>
              <div class="cd-step-acc-sub">Dicatat pada <?= e($ord['created_at']) ?></div>
            </div>
          </div>
          <div class="cd-step-acc-right">
            <span class="cd-lock-badge <?= $badgeClass(1) ?>"><?= $badgeIcon(1) ?> <?= e($stMap[1]['badgeLabel']) ?></span>
            <span class="cd-acc-chevron">▾</span>
          </div>
        </summary>
        <div class="cd-step-acc-body">
          <div class="cd-info-ok" style="margin-top:0;">✓ Pesanan <strong><?= e($ord['order_number']) ?></strong> beserta snapshot formulir &amp; pilihan fitur telah tersimpan permanen.</div>
          <div class="cd-kv-row"><span class="cd-k">Pemesan</span><span class="cd-v"><?= e($ord['customer_name']) ?> (<?= e($ord['customer_phone']) ?>)</span></div>
          <div class="cd-kv-row"><span class="cd-k">Acara</span><span class="cd-v"><?= e($d['event_type']) ?> — <?= e($d['event_name']) ?></span></div>
        </div>
      </details>

      <!-- STEP 2 -->
      <details class="cd-step-acc <?= $accClass(2) ?>" <?= $shouldOpen(2) ? 'open' : '' ?>>
        <summary>
          <div class="cd-step-acc-left">
            <div class="cd-step-acc-num"><?= $stMap[2]['status'] === 'completed' ? '✓' : '2' ?></div>
            <div>
              <div class="cd-step-acc-title">Step 2 — Manajemen Konsultasi</div>
              <div class="cd-step-acc-sub">Status: <?= e($b['consultationLabel']) ?></div>
            </div>
          </div>
          <div class="cd-step-acc-right">
            <span class="cd-lock-badge <?= $badgeClass(2) ?>"><?= $badgeIcon(2) ?> <?= e($stMap[2]['badgeLabel']) ?></span>
            <span class="cd-acc-chevron">▾</span>
          </div>
        </summary>
        <div class="cd-step-acc-body">
          <?php if ($stMap[2]['canAdminAct']): ?>
            <p style="margin:0 0 12px; font-size:12.5px; color:#6B5A5A;">Perbarui status konsultasi &amp; catat poin kesepakatan konsep. Pilih <strong>Konsultasi Selesai</strong> untuk mengunci Step 2 dan mengaktifkan Step 3 (Penawaran Harga).</p>
            <form method="POST" action="Layanan%20Custom.php" class="cs-form">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="custom_update_consultation">
              <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
              <div class="cs-field">
                <label>Status Konsultasi</label>
                <select name="consultation_status">
                  <option value="pesanan_baru" <?= $d['consultation_status'] === 'pesanan_baru' ? 'selected' : '' ?>>Pesanan Baru (Belum Ditinjau)</option>
                  <option value="belum_konsultasi" <?= $d['consultation_status'] === 'belum_konsultasi' ? 'selected' : '' ?>>Menunggu Konsultasi</option>
                  <option value="konsultasi_berlangsung" <?= $d['consultation_status'] === 'konsultasi_berlangsung' ? 'selected' : '' ?>>Konsultasi Berlangsung</option>
                  <option value="konsultasi_selesai" <?= $d['consultation_status'] === 'konsultasi_selesai' ? 'selected' : '' ?>>Konsultasi Selesai (Kunci Step 2 &amp; Lanjut ke Penawaran)</option>
                </select>
              </div>
              <div class="cs-field">
                <label>Catatan Hasil Konsultasi</label>
                <textarea name="consultation_notes" rows="2" placeholder="Ringkasan kesepakatan warna, ilustrasi, fitur, dan jadwal..."><?= e($d['consultation_notes'] ?? '') ?></textarea>
              </div>
              <label class="cs-check-label" style="margin-bottom:10px;">
                <input type="checkbox" name="send_to_chat" value="1">
                <span>Kirim catatan ini juga ke Inbox Chat Website pelanggan</span>
              </label>
              <button type="submit" class="cs-btn-primary">Simpan Status Konsultasi</button>
            </form>
          <?php else: ?>
            <div class="cd-info-ok" style="margin-top:0;">🔒 <strong>Step 2 Selesai &amp; Terkunci</strong> — <?= e($stMap[2]['lockReason']) ?></div>
            <div class="cd-kv-row"><span class="cd-k">Status Konsultasi</span><span class="cd-v"><strong><?= e($b['consultationLabel']) ?></strong></span></div>
            <div class="cd-kv-row"><span class="cd-k">Catatan Konsultasi</span><span class="cd-v"><?= e($d['consultation_notes'] ?: '-') ?></span></div>
          <?php endif; ?>
        </div>
      </details>

      <!-- STEP 3 -->
      <details class="cd-step-acc <?= $accClass(3) ?>" <?= $shouldOpen(3) ? 'open' : '' ?>>
        <summary>
          <div class="cd-step-acc-left">
            <div class="cd-step-acc-num"><?= $stMap[3]['status'] === 'completed' ? '✓' : '3' ?></div>
            <div>
              <div class="cd-step-acc-title">Step 3 — Penawaran Harga Resmi</div>
              <div class="cd-step-acc-sub"><?= e($b['offerLabel']) ?></div>
            </div>
          </div>
          <div class="cd-step-acc-right">
            <span class="cd-lock-badge <?= $badgeClass(3) ?>"><?= $badgeIcon(3) ?> <?= e($stMap[3]['badgeLabel']) ?></span>
            <span class="cd-acc-chevron">▾</span>
          </div>
        </summary>
        <div class="cd-step-acc-body">
          <?php if (!empty($b['offers'])): ?>
            <div style="margin-bottom:12px;">
              <div style="font-size:11.5px; font-weight:800; color:#701C2F; margin-bottom:6px;">Riwayat Versi Penawaran (Tersimpan Permanen):</div>
              <?php foreach ($b['offers'] as $off): ?>
                <div class="cd-offer-pill">
                  <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                    <strong>Penawaran v<?= (int)$off['version'] ?> — <?= e(format_rupiah($off['total_price'])) ?></strong>
                    <span class="cs-badge <?= $off['status'] === 'disetujui' ? 'cs-b-green' : ($off['status'] === 'dikirim' ? 'cs-b-gold' : ($off['status'] === 'revisi_diminta' || $off['status'] === 'ditolak' ? 'cs-b-red' : 'cs-b-neutral')) ?>">
                      <?= e(strtoupper(str_replace('_', ' ', (string)$off['status']))) ?>
                    </span>
                  </div>
                  <div style="font-size:12px; color:#665555; margin-top:4px;">
                    Desain: <?= e(format_rupiah($off['base_design_price'])) ?> • Fitur: <?= e(format_rupiah($off['additional_features_price'])) ?> • Lainnya: <?= e(format_rupiah($off['other_fee'])) ?> • Diskon: -<?= e(format_rupiah($off['discount_amount'])) ?>
                  </div>
                  <div style="font-size:12px; color:#554444; margin-top:2px;">Estimasi: <?= e($off['estimated_duration']) ?> • Kuota Revisi: <?= (int)$off['max_revisions'] ?>x</div>
                  <?php if (!empty($off['rejection_reason'])): ?>
                    <div style="font-size:12px; color:#B91C1C; margin-top:4px; background:#FFF1F2; padding:6px 8px; border-radius:6px;">Catatan Revisi Pelanggan: "<?= e($off['rejection_reason']) ?>"</div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if ($stMap[3]['status'] === 'waiting'): ?>
            <div class="cd-info-lock">🔒 <?= e($stMap[3]['lockReason']) ?></div>
          <?php elseif ($stMap[3]['status'] === 'completed'): ?>
            <div class="cd-info-ok">🔒 <strong>Penawaran Disetujui &amp; Terkunci</strong> — <?= e($stMap[3]['lockReason']) ?></div>
          <?php elseif ($stMap[3]['status'] === 'waiting_customer'): ?>
            <div class="cd-info-wait-cust">⏳ <strong>Menunggu Respons Pelanggan</strong> — <?= e($stMap[3]['lockReason']) ?></div>
          <?php else: ?>
            <form method="POST" action="Layanan%20Custom.php" class="cs-form" id="offerBuilderForm">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="custom_send_offer">
              <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">

              <?php if (!empty($offerSelectableFeatures)): ?>
                <div class="cs-field">
                  <label>Sesuaikan Fitur Tambahan dalam Penawaran (centang untuk hitung otomatis)</label>
                  <div class="cd-offer-feat-grid">
                    <?php foreach ($offerSelectableFeatures as $ofItem): ?>
                      <label class="cd-offer-feat-chip">
                        <input type="checkbox" class="ob-feat-chk" data-name="<?= e($ofItem['name']) ?>" data-price="<?= (int)$ofItem['price'] ?>" <?= $ofItem['selectedByDefault'] ? 'checked' : '' ?> onchange="syncOfferFeatures()">
                        <span><strong><?= e($ofItem['name']) ?></strong><small style="display:block; color:#7A6666;"><?= (int)$ofItem['price'] === 0 ? 'Gratis' : ('+ ' . e(format_rupiah($ofItem['price']))) ?></small></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>

              <div class="cs-row-2">
                <div class="cs-field">
                  <label>Biaya Desain Dasar (Rp) *</label>
                  <input type="number" name="base_design_price" id="obBase" min="0" value="<?= $b['latestOffer'] ? (int)$b['latestOffer']['base_design_price'] : 250000 ?>" oninput="calcOfferLive()">
                </div>
                <div class="cs-field">
                  <label>Biaya Fitur Tambahan (Rp) <small style="color:#8A6B2F;">(Est: <?= e(format_rupiah($d['estimated_features_total'] ?? 0)) ?>)</small></label>
                  <input type="number" name="additional_features_price" id="obExtra" min="0" value="<?= (int)$prefillExtraPrice ?>" oninput="calcOfferLive()">
                </div>
              </div>
              <div class="cs-row-2">
                <div class="cs-field">
                  <label>Biaya Lainnya / Prioritas (Rp)</label>
                  <input type="number" name="other_fee" id="obOther" min="0" value="<?= $b['latestOffer'] ? (int)$b['latestOffer']['other_fee'] : 0 ?>" oninput="calcOfferLive()">
                </div>
                <div class="cs-field">
                  <label>Diskon / Potongan (Rp)</label>
                  <input type="number" name="discount_amount" id="obDisc" min="0" value="<?= $b['latestOffer'] ? (int)$b['latestOffer']['discount_amount'] : 0 ?>" oninput="calcOfferLive()">
                </div>
              </div>

              <div class="cd-live-total-box">
                <span>Total Penawaran (Full Payment 100%)</span>
                <strong id="obTotalPreview">Rp 0</strong>
              </div>

              <div class="cs-row-2">
                <div class="cs-field">
                  <label>Estimasi Waktu Pengerjaan *</label>
                  <input type="text" name="estimated_duration" required value="<?= e($b['latestOffer'] ? $b['latestOffer']['estimated_duration'] : $custom_settings['estimated_work_time']) ?>">
                </div>
                <div class="cs-field">
                  <label>Maksimal Kuota Revisi *</label>
                  <input type="number" name="max_revisions" min="0" max="20" value="<?= $b['latestOffer'] ? (int)$b['latestOffer']['max_revisions'] : 3 ?>">
                </div>
              </div>
              <div class="cs-field">
                <label>Fasilitas &amp; Fitur yang Disepakati</label>
                <textarea name="agreed_facilities" id="obFacilities" rows="2"><?= e($prefillFacilities) ?></textarea>
              </div>
              <div class="cs-field">
                <label>Ketentuan Revisi</label>
                <input type="text" name="revision_terms" value="<?= e($b['latestOffer'] ? $b['latestOffer']['revision_terms'] : $custom_settings['revision_policy']) ?>">
              </div>
              <div class="cs-field">
                <label>Catatan Penawaran Admin</label>
                <textarea name="admin_notes" rows="2" placeholder="Penjelasan detail ruang lingkup desain & jadwal kerja..."><?= e($b['latestOffer']['admin_notes'] ?? '') ?></textarea>
              </div>
              <button type="submit" class="cs-btn-primary">📨 Kirim Penawaran Harga v<?= count($b['offers']) + 1 ?> ke Pelanggan</button>
            </form>
          <?php endif; ?>
        </div>
      </details>

      <!-- STEP 4 -->
      <details class="cd-step-acc <?= $accClass(4) ?>" <?= $shouldOpen(4) ? 'open' : '' ?>>
        <summary>
          <div class="cd-step-acc-left">
            <div class="cd-step-acc-num"><?= $stMap[4]['status'] === 'completed' ? '✓' : '4' ?></div>
            <div>
              <div class="cd-step-acc-title">Step 4 — Verifikasi Full Payment (100%)</div>
              <div class="cd-step-acc-sub">Status: <?= e($b['paymentLabel']) ?></div>
            </div>
          </div>
          <div class="cd-step-acc-right">
            <span class="cd-lock-badge <?= $badgeClass(4) ?>"><?= $badgeIcon(4) ?> <?= e($stMap[4]['badgeLabel']) ?></span>
            <span class="cd-acc-chevron">▾</span>
          </div>
        </summary>
        <div class="cd-step-acc-body">
          <div class="cd-kv-row"><span class="cd-k">Status Pembayaran</span><span class="cd-v"><strong><?= e($b['paymentLabel']) ?></strong></span></div>
          <?php if ($b['approvedOffer']): ?>
            <div class="cd-kv-row"><span class="cd-k">Total Tagihan (100%)</span><span class="cd-v"><strong><?= e(format_rupiah($b['approvedOffer']['total_price'])) ?></strong></span></div>
          <?php endif; ?>
          <?php if (!empty($d['payment_method'])): ?>
            <div class="cd-kv-row"><span class="cd-k">Metode &amp; Referensi</span><span class="cd-v"><?= e($d['payment_method']) ?> — <?= e($d['payment_reference']) ?></span></div>
          <?php endif; ?>

          <?php if ($stMap[4]['status'] === 'waiting'): ?>
            <div class="cd-info-lock">🔒 <?= e($stMap[4]['lockReason']) ?></div>
          <?php elseif ($stMap[4]['status'] === 'completed'): ?>
            <div class="cd-info-ok">🔒 <strong>Full Payment Lunas &amp; Terkunci</strong> — Diverifikasi pada <?= e($d['payment_verified_at'] ?: '-') ?>.</div>
          <?php elseif ($stMap[4]['status'] === 'waiting_customer'): ?>
            <div class="cd-info-wait-cust">⏳ <strong>Menunggu Pembayaran Pelanggan</strong> — <?= e($stMap[4]['lockReason']) ?></div>
          <?php else: ?>
            <form method="POST" action="Layanan%20Custom.php" class="cs-form" style="margin-top:12px;">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="custom_verify_payment">
              <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
              <div class="cs-field">
                <label>Alasan Penolakan (isi hanya jika menolak pembayaran)</label>
                <input type="text" name="payment_rejected_reason" placeholder="Contoh: Nominal transfer belum sesuai total penawaran">
              </div>
              <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit" name="payment_decision" value="lunas" class="cs-btn-green">✓ Verifikasi LUNAS (Kunci Step 4)</button>
                <button type="submit" name="payment_decision" value="ditolak" class="cs-btn-danger-full">✕ Tolak Pembayaran</button>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </details>

      <!-- STEP 5 -->
      <details class="cd-step-acc <?= $accClass(5) ?>" <?= $shouldOpen(5) ? 'open' : '' ?>>
        <summary>
          <div class="cd-step-acc-left">
            <div class="cd-step-acc-num"><?= $stMap[5]['status'] === 'completed' ? '✓' : '5' ?></div>
            <div>
              <div class="cd-step-acc-title">Step 5 — Pengerjaan Desain</div>
              <div class="cd-step-acc-sub"><?= !empty($d['work_started_at']) ? ('Dimulai pada ' . e(format_date_short($d['work_started_at']))) : 'Aktif setelah Full Payment Lunas' ?></div>
            </div>
          </div>
          <div class="cd-step-acc-right">
            <span class="cd-lock-badge <?= $badgeClass(5) ?>"><?= $badgeIcon(5) ?> <?= e($stMap[5]['badgeLabel']) ?></span>
            <span class="cd-acc-chevron">▾</span>
          </div>
        </summary>
        <div class="cd-step-acc-body">
          <?php if ($stMap[5]['canAdminAct']): ?>
            <p style="margin:0 0 12px; font-size:12.5px; color:#6B5A5A;">Pembayaran Full Payment telah diverifikasi Lunas. Klik tombol di bawah untuk memulai pengerjaan desain dan mengaktifkan Step 6 (Upload Preview).</p>
            <form method="POST" action="Layanan%20Custom.php">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="custom_start_work">
              <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
              <button type="submit" class="cs-btn-primary">🚀 Mulai Pengerjaan Desain (Kunci Step 5 &amp; Aktifkan Step 6)</button>
            </form>
          <?php elseif ($stMap[5]['status'] === 'completed'): ?>
            <div class="cd-info-ok" style="margin-top:0;">🔒 <strong>Pengerjaan Dimulai &amp; Terkunci</strong> — Dimulai pada <strong><?= e($d['work_started_at']) ?></strong>.</div>
          <?php else: ?>
            <div class="cd-info-lock" style="margin-top:0;">🔒 <?= e($stMap[5]['lockReason']) ?></div>
          <?php endif; ?>
        </div>
      </details>

      <!-- STEP 6 -->
      <details class="cd-step-acc <?= $accClass(6) ?>" <?= $shouldOpen(6) ? 'open' : '' ?>>
        <summary>
          <div class="cd-step-acc-left">
            <div class="cd-step-acc-num"><?= $stMap[6]['status'] === 'completed' ? '✓' : '6' ?></div>
            <div>
              <div class="cd-step-acc-title">Step 6 — Preview Undangan</div>
              <div class="cd-step-acc-sub">Total preview terunggah: <?= count($b['previews']) ?> versi</div>
            </div>
          </div>
          <div class="cd-step-acc-right">
            <span class="cd-lock-badge <?= $badgeClass(6) ?>"><?= $badgeIcon(6) ?> <?= e($stMap[6]['badgeLabel']) ?></span>
            <span class="cd-acc-chevron">▾</span>
          </div>
        </summary>
        <div class="cd-step-acc-body">
          <?php if ($stMap[6]['canAdminAct']): ?>
            <form method="POST" action="Layanan%20Custom.php" enctype="multipart/form-data" class="cs-form">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="custom_upload_preview">
              <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
              <div class="cs-row-2">
                <div class="cs-field">
                  <label>Judul Preview</label>
                  <input type="text" name="preview_title" placeholder="Contoh: Preview Desain v<?= count($b['previews']) + 1 ?>">
                </div>
                <div class="cs-field">
                  <label>Tautan Live Preview (Opsional)</label>
                  <input type="url" name="preview_url" placeholder="https://preview.lilinawa.my.id/...">
                </div>
              </div>
              <div class="cs-field">
                <label>Upload Gambar Preview (JPG/PNG/WEBP, maks. 5 MB)</label>
                <input type="file" name="preview_image" accept="image/*">
              </div>
              <div class="cs-field">
                <label>Catatan Preview untuk Pelanggan</label>
                <textarea name="preview_notes" rows="2" placeholder="Sampaikan detail perubahan atau poin yang perlu ditinjau pelanggan..."></textarea>
              </div>
              <button type="submit" class="cs-btn-primary">📤 Kirim Preview Desain v<?= count($b['previews']) + 1 ?></button>
            </form>
          <?php elseif ($stMap[6]['status'] === 'waiting_customer'): ?>
            <div class="cd-info-wait-cust" style="margin-top:0;">⏳ <?= e($stMap[6]['lockReason']) ?></div>
          <?php elseif ($stMap[6]['status'] === 'completed'): ?>
            <div class="cd-info-ok" style="margin-top:0;">🔒 <strong>Step 6 Selesai &amp; Terkunci</strong> — <?= e($stMap[6]['lockReason']) ?></div>
          <?php else: ?>
            <div class="cd-info-lock" style="margin-top:0;">🔒 <?= e($stMap[6]['lockReason']) ?></div>
          <?php endif; ?>

          <?php if (!empty($b['previews'])): ?>
            <div style="margin-top:14px;">
              <div style="font-size:12px; font-weight:700; color:#701C2F; margin-bottom:8px;">Riwayat Preview Terunggah:</div>
              <?php foreach ($b['previews'] as $pv): ?>
                <div class="cd-offer-pill">
                  <strong>v<?= (int)$pv['version'] ?> — <?= e($pv['title']) ?></strong> <span style="font-size:11px; color:#888;">(<?= e($pv['created_at']) ?>)</span>
                  <?php if (!empty($pv['image_url'])): ?>
                    <div style="margin-top:6px;"><img src="<?= e(app_url('/' . ltrim($pv['image_url'], '/'))) ?>" alt="<?= e($pv['title']) ?>" style="max-height:140px; border-radius:8px; border:1px solid #EAE0D5;"></div>
                  <?php endif; ?>
                  <?php if (!empty($pv['preview_url']) && is_valid_http_url($pv['preview_url'])): ?>
                    <div style="margin-top:4px;"><a href="<?= e($pv['preview_url']) ?>" target="_blank" rel="noopener noreferrer" style="color:#701C2F; font-weight:700; font-size:12.5px;">🔗 <?= e($pv['preview_url']) ?></a></div>
                  <?php endif; ?>
                  <?php if (!empty($pv['admin_notes'])): ?><div style="font-size:12px; color:#555; margin-top:4px;"><?= e($pv['admin_notes']) ?></div><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </details>

      <!-- STEP 7 -->
      <details class="cd-step-acc <?= $accClass(7) ?>" <?= $shouldOpen(7) ? 'open' : '' ?>>
        <summary>
          <div class="cd-step-acc-left">
            <div class="cd-step-acc-num"><?= $stMap[7]['status'] === 'completed' ? '✓' : '7' ?></div>
            <div>
              <div class="cd-step-acc-title">Step 7 — Revisi &amp; Persetujuan Desain</div>
              <div class="cd-step-acc-sub">Kuota revisi: <?= (int)$b['usedRevisions'] ?> / <?= (int)$b['maxRevisions'] ?>x terpakai</div>
            </div>
          </div>
          <div class="cd-step-acc-right">
            <span class="cd-lock-badge <?= $badgeClass(7) ?>"><?= $badgeIcon(7) ?> <?= e($stMap[7]['badgeLabel']) ?></span>
            <span class="cd-acc-chevron">▾</span>
          </div>
        </summary>
        <div class="cd-step-acc-body">
          <?php if (!empty($d['design_approved_at'])): ?>
            <div class="cd-info-ok" style="margin-top:0; margin-bottom:10px;">🔒 <strong>Desain Disetujui &amp; Terkunci</strong> — Pelanggan menyetujui preview pada <?= e($d['design_approved_at']) ?>. Step 8 kini aktif!</div>
          <?php elseif ($stMap[7]['status'] === 'waiting'): ?>
            <div class="cd-info-lock" style="margin-top:0;">🔒 <?= e($stMap[7]['lockReason']) ?></div>
          <?php elseif ($stMap[7]['status'] === 'waiting_customer'): ?>
            <div class="cd-info-wait-cust" style="margin-top:0;">⏳ <?= e($stMap[7]['lockReason']) ?></div>
          <?php endif; ?>

          <?php if (!empty($b['revisions'])): ?>
            <div style="margin-top:8px;">
              <div style="font-size:12px; font-weight:700; color:#701C2F; margin-bottom:8px;">Riwayat Permintaan Revisi Pelanggan:</div>
              <?php foreach ($b['revisions'] as $rv): ?>
                <div class="cd-offer-pill">
                  <div style="display:flex; justify-content:space-between; gap:8px;">
                    <strong>Revisi ke-<?= (int)$rv['revision_number'] ?></strong>
                    <span class="cs-badge <?= $rv['status'] === 'selesai' ? 'cs-b-green' : ($rv['status'] === 'dikerjakan' ? 'cs-b-gold' : 'cs-b-maroon') ?>"><?= e(strtoupper((string)$rv['status'])) ?></span>
                  </div>
                  <div style="font-size:12.5px; color:#333; margin:6px 0;">"<?= e($rv['notes']) ?>"</div>
                  <?php if ($stMap[7]['canAdminAct'] && $rv['status'] !== 'selesai'): ?>
                    <form method="POST" action="Layanan%20Custom.php" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="custom_update_revision">
                      <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                      <input type="hidden" name="revision_id" value="<?= (int)$rv['id'] ?>">
                      <select name="revision_status" class="cs-select-mini">
                        <option value="diminta" <?= $rv['status'] === 'diminta' ? 'selected' : '' ?>>Diminta</option>
                        <option value="dikerjakan" <?= $rv['status'] === 'dikerjakan' ? 'selected' : '' ?>>Sedang Dikerjakan</option>
                        <option value="selesai">Selesai</option>
                      </select>
                      <input type="text" name="admin_response" value="<?= e($rv['admin_response'] ?? '') ?>" placeholder="Tanggapan Admin..." style="flex:1; min-width:140px; padding:6px 10px; border:1px solid #DFD3C3; border-radius:8px; font-size:12px;">
                      <button type="submit" class="cs-btn-sm cs-btn-primary-sm">Update</button>
                    </form>
                  <?php elseif (!empty($rv['admin_response'])): ?>
                    <div style="font-size:12px; color:#065F46;">Tanggapan Desainer: <?= e($rv['admin_response']) ?></div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php elseif ($stMap[7]['status'] === 'completed'): ?>
            <div style="font-size:12.5px; color:#6B5A5A;">Tidak ada catatan revisi; pelanggan langsung menyetujui preview desain.</div>
          <?php endif; ?>
        </div>
      </details>

      <!-- STEP 8 -->
      <details class="cd-step-acc <?= $accClass(8) ?>" <?= $shouldOpen(8) ? 'open' : '' ?>>
        <summary>
          <div class="cd-step-acc-left">
            <div class="cd-step-acc-num"><?= $stMap[8]['status'] === 'completed' ? '✓' : '8' ?></div>
            <div>
              <div class="cd-step-acc-title">Step 8 — Selesai (Link Undangan Final)</div>
              <div class="cd-step-acc-sub"><?= !empty($d['finalized_at']) ? ('Finalisasi pada ' . e(format_date_short($d['finalized_at']))) : 'Terbitkan link final setelah desain disetujui' ?></div>
            </div>
          </div>
          <div class="cd-step-acc-right">
            <span class="cd-lock-badge <?= $badgeClass(8) ?>"><?= $badgeIcon(8) ?> <?= e($stMap[8]['badgeLabel']) ?></span>
            <span class="cd-acc-chevron">▾</span>
          </div>
        </summary>
        <div class="cd-step-acc-body">
          <?php if ($stMap[8]['canAdminAct']): ?>
            <form method="POST" action="Layanan%20Custom.php" class="cs-form">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="custom_finalize_order">
              <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
              <div class="cs-field">
                <label>Link Undangan Digital Final (https://...) *</label>
                <input type="url" name="final_link" required value="<?= e($d['final_link'] ?? '') ?>" placeholder="https://lilinawa.my.id/u/nama-acara-custom">
              </div>
              <label class="cs-check-label" style="margin-bottom:10px;">
                <input type="checkbox" name="auto_handover" value="1">
                <span>Sekaligus tandai selesai &amp; langsung serahkan ke pelanggan (Step 9)</span>
              </label>
              <button type="submit" class="cs-btn-green">✅ Terbitkan Link Final &amp; Kunci Step 8</button>
            </form>
          <?php elseif ($stMap[8]['status'] === 'completed'): ?>
            <div class="cd-info-ok" style="margin-top:0;">
              🔒 <strong>Step 8 Selesai &amp; Terkunci</strong> — Link final: <a href="<?= e(safe_http_url($d['final_link'])) ?>" target="_blank" rel="noopener noreferrer" style="color:#065F46; font-weight:700;"><?= e($d['final_link']) ?></a>
            </div>
          <?php else: ?>
            <div class="cd-info-lock" style="margin-top:0;">🔒 <?= e($stMap[8]['lockReason']) ?></div>
          <?php endif; ?>
        </div>
      </details>

      <!-- STEP 9 -->
      <details class="cd-step-acc <?= $accClass(9) ?>" <?= $shouldOpen(9) ? 'open' : '' ?>>
        <summary>
          <div class="cd-step-acc-left">
            <div class="cd-step-acc-num"><?= $stMap[9]['status'] === 'completed' ? '✓' : '9' ?></div>
            <div>
              <div class="cd-step-acc-title">Step 9 — Penyerahan Undangan Digital</div>
              <div class="cd-step-acc-sub"><?= !empty($d['handed_over_at']) ? ('Diserahkan pada ' . e(format_date_short($d['handed_over_at']))) : 'Konfirmasi serah terima resmi ke pelanggan' ?></div>
            </div>
          </div>
          <div class="cd-step-acc-right">
            <span class="cd-lock-badge <?= $badgeClass(9) ?>"><?= $badgeIcon(9) ?> <?= e($stMap[9]['badgeLabel']) ?></span>
            <span class="cd-acc-chevron">▾</span>
          </div>
        </summary>
        <div class="cd-step-acc-body">
          <?php if ($stMap[9]['canAdminAct']): ?>
            <p style="margin:0 0 12px; font-size:12.5px; color:#6B5A5A;">
              Link undangan final (<a href="<?= e(safe_http_url($d['final_link'])) ?>" target="_blank" rel="noopener noreferrer" style="color:#701C2F; font-weight:700;"><?= e($d['final_link']) ?></a>) telah siap. Konfirmasi serah terima resmi untuk menyelesaikan seluruh pesanan.
            </p>
            <form method="POST" action="Layanan%20Custom.php">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="custom_handover_order">
              <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
              <button type="submit" class="cs-btn-primary">🎁 Konfirmasi Penyerahan Undangan (Selesaikan &amp; Kunci Step 9)</button>
            </form>
          <?php elseif ($stMap[9]['status'] === 'completed'): ?>
            <div class="cd-info-ok" style="margin-top:0;">
              🎁 <strong>Seluruh Tahapan Selesai &amp; Terkunci</strong> — Undangan resmi diserahkan pada <strong><?= e($d['handed_over_at']) ?></strong>.
            </div>
          <?php else: ?>
            <div class="cd-info-lock" style="margin-top:0;">🔒 <?= e($stMap[9]['lockReason']) ?></div>
          <?php endif; ?>
        </div>
      </details>

      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  function syncOfferFeatures() {
    var checks = document.querySelectorAll('.ob-feat-chk');
    if (!checks.length) return;
    var sum = 0, names = [];
    checks.forEach(function(chk) {
      if (chk.checked) {
        sum += Math.max(0, Number(chk.getAttribute('data-price') || 0));
        names.push(chk.getAttribute('data-name') || '');
      }
    });
    var extraEl = document.getElementById('obExtra');
    var facEl = document.getElementById('obFacilities');
    if (extraEl) extraEl.value = String(sum);
    if (facEl) facEl.value = names.filter(Boolean).join(', ');
    calcOfferLive();
  }
  function calcOfferLive() {
    var bEl = document.getElementById('obBase');
    if (!bEl) return;
    var b = Math.max(0, Number(bEl.value || 0));
    var e = Math.max(0, Number((document.getElementById('obExtra') || {}).value || 0));
    var o = Math.max(0, Number((document.getElementById('obOther') || {}).value || 0));
    var d = Math.max(0, Number((document.getElementById('obDisc') || {}).value || 0));
    var total = Math.max(0, Math.round(b + e + o - d));
    var el = document.getElementById('obTotalPreview');
    if (el) el.textContent = 'Rp ' + total.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }
  document.addEventListener('DOMContentLoaded', calcOfferLive);
</script>
