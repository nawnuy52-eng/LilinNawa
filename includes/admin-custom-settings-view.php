<?php
/**
 * Admin Custom Settings View Partial (Form Questions CRUD, Features CRUD, Service Policies)
 */
$sectionLabels = [
    'informasi_pemesan' => 'Bagian 1: Informasi Pemesan',
    'informasi_acara' => 'Bagian 2: Informasi Acara',
    'konsep_desain' => 'Bagian 3: Konsep Desain',
    'referensi_moodboard' => 'Bagian 5: Referensi & Moodboard',
    'catatan_khusus' => 'Bagian 6: Catatan Khusus',
];
$inputTypeLabels = [
    'text' => 'Text Pendek',
    'textarea' => 'Textarea Panjang',
    'date' => 'Tanggal (Date)',
    'dropdown' => 'Dropdown (Select)',
    'checkbox' => 'Checkbox (Multi Pilihan)',
    'radio' => 'Radio Button',
    'file' => 'Upload File (Gambar/PDF)',
    'tel' => 'Nomor Telepon / WA',
    'email' => 'Email',
    'url' => 'Tautan URL',
];
?>
<div class="cs-settings-shell">
  <div class="cs-topbar-nav">
    <a href="Layanan%20Custom.php" class="cs-btn-back">&larr; Kembali ke Dashboard Pesanan Custom</a>
    <div class="cs-tab-pills">
      <a href="Layanan%20Custom.php?view=settings&tab=form" class="cs-tab-pill <?= $settings_tab === 'form' ? 'active' : '' ?>">📝 A. Pengaturan Formulir (<?= count($all_form_questions) ?>)</a>
      <a href="Layanan%20Custom.php?view=settings&tab=features" class="cs-tab-pill <?= $settings_tab === 'features' ? 'active' : '' ?>">✨ B. Pengaturan Fitur Custom (<?= count($all_custom_features) ?>)</a>
      <a href="Layanan%20Custom.php?view=settings&tab=service" class="cs-tab-pill <?= $settings_tab === 'service' ? 'active' : '' ?>">⚙️ C. Pengaturan Layanan Custom</a>
    </div>
  </div>

  <?php if ($settings_tab === 'form'): ?>
    <div class="cs-settings-grid">
      <div class="cs-card">
        <div class="cs-card-head">
          <h3>➕ Tambah Pertanyaan Formulir Custom</h3>
          <p>Pertanyaan aktif akan langsung tampil pada halaman pemesanan Custom User. Perubahan tidak mengubah snapshot pesanan lama.</p>
        </div>
        <form method="POST" action="Layanan%20Custom.php" class="cs-form">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="custom_add_question">
          <input type="hidden" name="view" value="settings">
          <input type="hidden" name="settings_tab" value="form">
          <div class="cs-field">
            <label>Label Pertanyaan *</label>
            <input type="text" name="label" required placeholder="Contoh: Dresscode Tamu / Link Lagu Favorit">
          </div>
          <div class="cs-row-2">
            <div class="cs-field">
              <label>Bagian Formulir *</label>
              <select name="section" required>
                <?php foreach ($sectionLabels as $secKey => $secTitle): ?>
                  <option value="<?= e($secKey) ?>"><?= e($secTitle) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="cs-field">
              <label>Tampil Untuk Jenis Acara</label>
              <select name="event_type_scope">
                <option value="all">Semua Jenis Acara</option>
                <?php foreach ($event_types as $ev): ?>
                  <option value="<?= e($ev) ?>">Khusus: <?= e($ev) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="cs-row-2">
            <div class="cs-field">
              <label>Tipe Input *</label>
              <select name="input_type" id="addQInputType" onchange="toggleOptionsBox('addQInputType', 'addQOptionsWrap')">
                <?php foreach ($inputTypeLabels as $tk => $tl): ?>
                  <option value="<?= e($tk) ?>"><?= e($tl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="cs-field">
              <label>Placeholder (Opsional)</label>
              <input type="text" name="placeholder" placeholder="Petunjuk pengisian untuk pelanggan...">
            </div>
          </div>
          <div class="cs-field" id="addQOptionsWrap" style="display:none;">
            <label>Daftar Pilihan Opsi (pisahkan dengan koma atau baris baru) *</label>
            <textarea name="options_text" rows="3" placeholder="Opsi 1&#10;Opsi 2&#10;Opsi 3"></textarea>
          </div>
          <div class="cs-check-row">
            <label class="cs-check-label"><input type="checkbox" name="is_required" value="1"><span>Wajib diisi pelanggan (Required)</span></label>
            <label class="cs-check-label"><input type="checkbox" name="is_active" value="1" checked><span>Langsung Aktif di Form User</span></label>
          </div>
          <button type="submit" class="cs-btn-primary">Simpan Pertanyaan Baru</button>
        </form>
      </div>

      <div class="cs-card cs-preview-card">
        <div class="cs-card-head">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
            <div>
              <h3>👁️ Pratinjau Formulir Custom (Live Preview)</h3>
              <p>Simulasi tampilan formulir sesuai jenis acara yang dipilih pelanggan.</p>
            </div>
            <select id="previewEventTypeSelect" onchange="updateFormPreview()" class="cs-select-mini">
              <?php foreach ($event_types as $ev): ?>
                <option value="<?= e($ev) ?>"><?= e($ev) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="cs-live-preview-box" id="liveFormPreviewContainer">
          <?php foreach ($form_sections as $sec):
            $secQs = array_values(array_filter($active_form_questions, static function ($q) use ($sec) { return $q['section'] === $sec['key']; }));
          ?>
            <div class="cs-prev-section">
              <div class="cs-prev-sec-title"><?= e($sec['title']) ?></div>
              <?php if (empty($secQs)): ?>
                <div style="font-size:12px; color:#887777;">Tidak ada pertanyaan aktif di bagian ini.</div>
              <?php else: ?>
                <?php foreach ($secQs as $q): ?>
                  <div class="cs-prev-field" data-scope="<?= e($q['event_type_scope']) ?>">
                    <label>
                      <?= e($q['label']) ?>
                      <?php if ((int)$q['is_required'] === 1): ?><span style="color:#DC2626;">*</span><?php endif; ?>
                      <?php if ($q['event_type_scope'] !== 'all'): ?><span class="cs-tag-scope"><?= e($q['event_type_scope']) ?></span><?php endif; ?>
                    </label>
                    <?php if ($q['input_type'] === 'textarea'): ?>
                      <textarea disabled rows="2" placeholder="<?= e($q['placeholder'] ?: 'Area teks panjang...') ?>"></textarea>
                    <?php elseif ($q['input_type'] === 'dropdown'): ?>
                      <select disabled><option>-- Pilih <?= e($q['label']) ?> --</option><?php foreach ($q['options'] as $opt): ?><option><?= e($opt) ?></option><?php endforeach; ?></select>
                    <?php elseif ($q['input_type'] === 'radio' || $q['input_type'] === 'checkbox'): ?>
                      <div class="cs-prev-choices"><?php foreach ($q['options'] as $opt): ?><span><?= $q['input_type'] === 'radio' ? '○' : '☐' ?> <?= e($opt) ?></span><?php endforeach; ?></div>
                    <?php elseif ($q['input_type'] === 'file'): ?>
                      <div class="cs-prev-file">📎 Upload File (JPG, PNG, WEBP, GIF, PDF — maks. 5 MB)</div>
                    <?php else: ?>
                      <input type="<?= e($q['input_type']) ?>" disabled placeholder="<?= e($q['placeholder'] ?: $q['label']) ?>">
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="cs-card" style="margin-top:20px;">
      <div class="cs-card-head">
        <h3>📋 Daftar Pertanyaan Formulir Custom</h3>
        <p>Atur urutan tampil, ubah status aktif/wajib, edit isi pertanyaan, atau hapus pertanyaan non-sistem.</p>
      </div>
      <div class="cs-table-wrap">
        <table class="cs-table">
          <thead>
            <tr>
              <th>Urutan</th>
              <th>Pertanyaan &amp; Bagian</th>
              <th>Scope Acara</th>
              <th>Tipe Input</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($all_form_questions as $q): ?>
              <tr>
                <td style="white-space:nowrap;">
                  <div style="display:flex; align-items:center; gap:4px;">
                    <span class="cs-order-num"><?= (int)$q['sort_order'] ?></span>
                    <form method="POST" action="Layanan%20Custom.php" style="display:inline;">
                      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="custom_move_question">
                      <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                      <input type="hidden" name="direction" value="up">
                      <button type="submit" class="cs-btn-icon" title="Naikkan urutan">↑</button>
                    </form>
                    <form method="POST" action="Layanan%20Custom.php" style="display:inline;">
                      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="custom_move_question">
                      <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                      <input type="hidden" name="direction" value="down">
                      <button type="submit" class="cs-btn-icon" title="Turunkan urutan">↓</button>
                    </form>
                  </div>
                </td>
                <td>
                  <div style="font-weight:700; color:#2C1E1E;"><?= e($q['label']) ?></div>
                  <div style="font-size:11.5px; color:#7A6666;">
                    <?= e($sectionLabels[$q['section']] ?? $q['section']) ?>
                    <?php if ((int)$q['is_system'] === 1): ?> • <span style="color:#701C2F; font-weight:700;">Field Inti</span><?php endif; ?>
                  </div>
                  <?php if (!empty($q['options'])): ?>
                    <div style="font-size:11px; color:#555; margin-top:3px;">Opsi: <?= e(implode(', ', $q['options'])) ?></div>
                  <?php endif; ?>
                </td>
                <td><span class="cs-badge <?= $q['event_type_scope'] === 'all' ? 'cs-b-neutral' : 'cs-b-gold' ?>"><?= $q['event_type_scope'] === 'all' ? 'Semua Acara' : e($q['event_type_scope']) ?></span></td>
                <td><span class="cs-code-tag"><?= e($inputTypeLabels[$q['input_type']] ?? $q['input_type']) ?></span></td>
                <td>
                  <div style="display:flex; flex-direction:column; gap:4px; align-items:flex-start;">
                    <span class="cs-badge <?= (int)$q['is_active'] === 1 ? 'cs-b-green' : 'cs-b-red' ?>"><?= (int)$q['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span>
                    <span class="cs-badge <?= (int)$q['is_required'] === 1 ? 'cs-b-maroon' : 'cs-b-neutral' ?>"><?= (int)$q['is_required'] === 1 ? 'Wajib' : 'Opsional' ?></span>
                  </div>
                </td>
                <td style="white-space:nowrap;">
                  <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <button type="button" class="cs-btn-sm" onclick="toggleInlineEdit('editQRow-<?= (int)$q['id'] ?>')">Edit</button>
                    <form method="POST" action="Layanan%20Custom.php" style="display:inline;">
                      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="custom_toggle_question">
                      <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                      <button type="submit" class="cs-btn-sm cs-btn-outline"><?= (int)$q['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                    <?php if ((int)$q['is_system'] !== 1): ?>
                      <form method="POST" action="Layanan%20Custom.php" style="display:inline;">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="custom_delete_question">
                        <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                        <button type="submit" class="cs-btn-sm cs-btn-danger">Hapus</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <tr id="editQRow-<?= (int)$q['id'] ?>" style="display:none; background:#FBF8F1;">
                <td colspan="6">
                  <form method="POST" action="Layanan%20Custom.php" class="cs-inline-edit-form cs-form">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="custom_edit_question">
                    <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                    <div class="cs-row-3">
                      <div class="cs-field"><label>Label Pertanyaan *</label><input type="text" name="label" value="<?= e($q['label']) ?>" required></div>
                      <div class="cs-field"><label>Bagian Formulir</label><select name="section"><?php foreach ($sectionLabels as $sk=>$st): ?><option value="<?= e($sk) ?>" <?= $q['section'] === $sk ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select></div>
                      <div class="cs-field"><label>Scope Jenis Acara</label><select name="event_type_scope"><option value="all" <?= $q['event_type_scope'] === 'all' ? 'selected' : '' ?>>Semua Jenis Acara</option><?php foreach ($event_types as $ev): ?><option value="<?= e($ev) ?>" <?= $q['event_type_scope'] === $ev ? 'selected' : '' ?>><?= e($ev) ?></option><?php endforeach; ?></select></div>
                    </div>
                    <div class="cs-row-3">
                      <div class="cs-field"><label>Tipe Input</label><select name="input_type"><?php foreach ($inputTypeLabels as $tk=>$tl): ?><option value="<?= e($tk) ?>" <?= $q['input_type'] === $tk ? 'selected' : '' ?>><?= e($tl) ?></option><?php endforeach; ?></select></div>
                      <div class="cs-field"><label>Placeholder</label><input type="text" name="placeholder" value="<?= e($q['placeholder'] ?? '') ?>"></div>
                      <div class="cs-field"><label>Urutan</label><input type="number" name="sort_order" value="<?= (int)$q['sort_order'] ?>" min="0"></div>
                    </div>
                    <div class="cs-field"><label>Pilihan Opsi (pisahkan koma)</label><input type="text" name="options_text" value="<?= e(implode(', ', $q['options'])) ?>"></div>
                    <div class="cs-check-row">
                      <label class="cs-check-label"><input type="checkbox" name="is_required" value="1" <?= (int)$q['is_required'] === 1 ? 'checked' : '' ?>><span>Wajib Diisi</span></label>
                      <label class="cs-check-label"><input type="checkbox" name="is_active" value="1" <?= (int)$q['is_active'] === 1 ? 'checked' : '' ?>><span>Aktif</span></label>
                      <div style="margin-left:auto; display:flex; gap:8px;">
                        <button type="button" class="cs-btn-sm cs-btn-outline" onclick="toggleInlineEdit('editQRow-<?= (int)$q['id'] ?>')">Batal</button>
                        <button type="submit" class="cs-btn-sm cs-btn-primary-sm">Simpan Perubahan</button>
                      </div>
                    </div>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php elseif ($settings_tab === 'features'): ?>
    <div class="cs-settings-grid">
      <div class="cs-card">
        <div class="cs-card-head">
          <h3>✨ Tambah Fitur Custom Baru</h3>
          <p>Hanya fitur yang <strong>Aktif</strong> dan <strong>Didukung Teknis</strong> yang muncul sebagai opsi pesanan pelanggan.</p>
        </div>
        <form method="POST" action="Layanan%20Custom.php" class="cs-form">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="custom_add_feature">
          <input type="hidden" name="view" value="settings">
          <input type="hidden" name="settings_tab" value="features">
          <div class="cs-row-2">
            <div class="cs-field"><label>Nama Fitur *</label><input type="text" name="name" required placeholder="Contoh: Filter Instagram AR / Buku Tamu QR"></div>
            <div class="cs-field"><label>Kategori Fitur</label><select name="category"><option value="Interaksi & Tamu">Interaksi &amp; Tamu</option><option value="Lokasi & Jadwal">Lokasi &amp; Jadwal</option><option value="Media & Visual">Media &amp; Visual</option><option value="Hadiah & Amplop">Hadiah &amp; Amplop</option><option value="Konten & Cerita">Konten &amp; Cerita</option><option value="Fitur Eksklusif">Fitur Eksklusif</option></select></div>
          </div>
          <div class="cs-row-3">
            <div class="cs-field"><label>Ikon (Emoji)</label><input type="text" name="icon" value="✨" maxlength="6"></div>
            <div class="cs-field"><label>Harga Estimasi (Rp)</label><input type="number" name="additional_price" min="0" value="0"></div>
            <div class="cs-field"><label>Dukungan Teknis</label><select name="is_supported"><option value="1">✓ Didukung &amp; Siap Dipesan</option><option value="0">✕ Belum Didukung (Hidden)</option></select></div>
          </div>
          <div class="cs-field"><label>Deskripsi Fitur untuk Pelanggan</label><textarea name="description" rows="2"></textarea></div>
          <div class="cs-field"><label>Catatan Implementasi Teknis</label><input type="text" name="implementation_note"></div>
          <div class="cs-check-row">
            <label class="cs-check-label"><input type="checkbox" name="is_free" value="1"><span>Gratis (Rp 0)</span></label>
            <label class="cs-check-label"><input type="checkbox" name="is_required" value="1"><span>Wajib</span></label>
            <label class="cs-check-label"><input type="checkbox" name="is_selectable" value="1" checked><span>Dapat Dipilih User</span></label>
            <label class="cs-check-label"><input type="checkbox" name="is_active" value="1" checked><span>Aktif</span></label>
          </div>
          <button type="submit" class="cs-btn-primary">Simpan Fitur Custom</button>
        </form>
      </div>

      <div class="cs-card" style="background:linear-gradient(145deg,#FFFDF9,#FBF4E6); border-color:#E5D3B3;">
        <div class="cs-card-head">
          <h3>🛡️ Prinsip Fitur Didukung vs Belum Didukung</h3>
          <p>Menjamin seluruh fitur yang dipesan pelanggan benar-benar dapat diwujudkan secara profesional.</p>
        </div>
        <div style="font-size:13px; color:#4A3B3B; line-height:1.65;">
          <p style="margin-bottom:10px;"><strong>1. Sinkronisasi Otomatis:</strong> Fitur berstatus <span class="cs-badge cs-b-green">Aktif</span> &amp; <span class="cs-badge cs-b-green">Didukung</span> langsung tampil pada halaman Layanan Custom User.</p>
          <p style="margin-bottom:10px;"><strong>2. Perlindungan Teknis:</strong> Fitur <span class="cs-badge cs-b-red">Belum Didukung</span> otomatis disembunyikan dan ditolak oleh server.</p>
          <p style="margin:0;"><strong>3. Snapshot Aman:</strong> Perubahan katalog fitur tidak mengubah snapshot pesanan yang sudah masuk.</p>
        </div>
      </div>
    </div>

    <div class="cs-card" style="margin-top:20px;">
      <div class="cs-card-head">
        <h3>🧩 Katalog Fitur Layanan Custom Full Bespoke</h3>
        <p>Total <?= count($all_custom_features) ?> fitur terdaftar (<?= count($orderable_custom_features) ?> aktif &amp; tampil di form pelanggan).</p>
      </div>
      <div class="cs-table-wrap">
        <table class="cs-table">
          <thead>
            <tr><th>Fitur</th><th>Kategori</th><th>Harga Estimasi</th><th>Ketersediaan &amp; Dukungan</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($all_custom_features as $f): ?>
              <tr>
                <td>
                  <div style="font-weight:700; color:#2C1E1E;"><?= e($f['icon']) ?> <?= e($f['name']) ?></div>
                  <div style="font-size:12px; color:#665555; margin-top:2px;"><?= e($f['description']) ?></div>
                  <?php if (!empty($f['implementation_note'])): ?><div style="font-size:11px; color:#8A6B2F; margin-top:3px;">🛠️ <?= e($f['implementation_note']) ?></div><?php endif; ?>
                </td>
                <td><span class="cs-badge cs-b-neutral"><?= e($f['category']) ?></span></td>
                <td style="white-space:nowrap;">
                  <?php if ((int)$f['is_free'] === 1 || (int)$f['additional_price'] === 0): ?>
                    <span class="cs-badge cs-b-green">Gratis (Rp 0)</span>
                  <?php else: ?>
                    <strong style="color:#701C2F;">+ <?= e(format_rupiah($f['additional_price'])) ?></strong>
                  <?php endif; ?>
                </td>
                <td>
                  <div style="display:flex; flex-direction:column; gap:4px; align-items:flex-start;">
                    <span class="cs-badge <?= (int)$f['is_active'] === 1 ? 'cs-b-green' : 'cs-b-red' ?>"><?= (int)$f['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span>
                    <span class="cs-badge <?= (int)$f['is_supported'] === 1 ? 'cs-b-gold' : 'cs-b-red' ?>"><?= (int)$f['is_supported'] === 1 ? '✓ Didukung Teknis' : '✕ Belum Didukung' ?></span>
                  </div>
                </td>
                <td style="white-space:nowrap;">
                  <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <button type="button" class="cs-btn-sm" onclick="toggleInlineEdit('editFRow-<?= (int)$f['id'] ?>')">Edit</button>
                    <form method="POST" action="Layanan%20Custom.php" style="display:inline;">
                      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="custom_toggle_feature">
                      <input type="hidden" name="feature_id" value="<?= (int)$f['id'] ?>">
                      <button type="submit" class="cs-btn-sm cs-btn-outline"><?= (int)$f['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                    <form method="POST" action="Layanan%20Custom.php" style="display:inline;">
                      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="custom_delete_feature">
                      <input type="hidden" name="feature_id" value="<?= (int)$f['id'] ?>">
                      <button type="submit" class="cs-btn-sm cs-btn-danger">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
              <tr id="editFRow-<?= (int)$f['id'] ?>" style="display:none; background:#FBF8F1;">
                <td colspan="5">
                  <form method="POST" action="Layanan%20Custom.php" class="cs-inline-edit-form cs-form">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="custom_edit_feature">
                    <input type="hidden" name="feature_id" value="<?= (int)$f['id'] ?>">
                    <div class="cs-row-3">
                      <div class="cs-field"><label>Nama Fitur *</label><input type="text" name="name" value="<?= e($f['name']) ?>" required></div>
                      <div class="cs-field"><label>Kategori</label><input type="text" name="category" value="<?= e($f['category']) ?>"></div>
                      <div class="cs-field"><label>Ikon</label><input type="text" name="icon" value="<?= e($f['icon']) ?>"></div>
                    </div>
                    <div class="cs-row-3">
                      <div class="cs-field"><label>Harga Tambahan (Rp)</label><input type="number" name="additional_price" value="<?= (int)$f['additional_price'] ?>" min="0"></div>
                      <div class="cs-field"><label>Dukungan Teknis</label><select name="is_supported"><option value="1" <?= (int)$f['is_supported'] === 1 ? 'selected' : '' ?>>Didukung &amp; Tampil di User</option><option value="0" <?= (int)$f['is_supported'] === 0 ? 'selected' : '' ?>>Belum Didukung (Hidden)</option></select></div>
                      <div class="cs-field"><label>Urutan</label><input type="number" name="sort_order" value="<?= (int)$f['sort_order'] ?>" min="0"></div>
                    </div>
                    <div class="cs-row-2">
                      <div class="cs-field"><label>Deskripsi</label><input type="text" name="description" value="<?= e($f['description'] ?? '') ?>"></div>
                      <div class="cs-field"><label>Catatan Implementasi</label><input type="text" name="implementation_note" value="<?= e($f['implementation_note'] ?? '') ?>"></div>
                    </div>
                    <div class="cs-check-row">
                      <label class="cs-check-label"><input type="checkbox" name="is_free" value="1" <?= (int)$f['is_free'] === 1 ? 'checked' : '' ?>><span>Gratis</span></label>
                      <label class="cs-check-label"><input type="checkbox" name="is_required" value="1" <?= (int)$f['is_required'] === 1 ? 'checked' : '' ?>><span>Wajib</span></label>
                      <label class="cs-check-label"><input type="checkbox" name="is_selectable" value="1" <?= (int)$f['is_selectable'] === 1 ? 'checked' : '' ?>><span>Dapat Dipilih</span></label>
                      <label class="cs-check-label"><input type="checkbox" name="is_active" value="1" <?= (int)$f['is_active'] === 1 ? 'checked' : '' ?>><span>Aktif</span></label>
                      <div style="margin-left:auto; display:flex; gap:8px;">
                        <button type="button" class="cs-btn-sm cs-btn-outline" onclick="toggleInlineEdit('editFRow-<?= (int)$f['id'] ?>')">Batal</button>
                        <button type="submit" class="cs-btn-sm cs-btn-primary-sm">Simpan Fitur</button>
                      </div>
                    </div>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php else: ?>
    <div class="cs-card">
      <div class="cs-card-head">
        <h3>⚙️ Pengaturan Umum Layanan Custom Full Bespoke</h3>
        <p>Pengaturan ini hanya berlaku untuk Layanan Undangan Custom Full Bespoke dan tidak memengaruhi layanan Template Reguler.</p>
      </div>
      <form method="POST" action="Layanan%20Custom.php" class="cs-form">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="custom_update_service_settings">
        <input type="hidden" name="view" value="settings">
        <input type="hidden" name="settings_tab" value="service">
        <div class="cs-row-2">
          <div class="cs-field">
            <label>Status Ketersediaan Layanan Custom *</label>
            <select name="is_open">
              <option value="1" <?= (int)$custom_settings['is_open'] === 1 ? 'selected' : '' ?>>✓ BUKA — Menerima Pesanan Custom Baru</option>
              <option value="0" <?= (int)$custom_settings['is_open'] === 0 ? 'selected' : '' ?>>✕ TUTUP SEMENTARA — Blokir Pesanan Custom Baru</option>
            </select>
          </div>
          <div class="cs-field">
            <label>Nomor WhatsApp Resmi Konsultasi Custom *</label>
            <input type="text" name="official_whatsapp" required value="<?= e($custom_settings['official_whatsapp']) ?>">
          </div>
        </div>
        <div class="cs-row-2">
          <div class="cs-field"><label>Estimasi Waktu Pengerjaan Custom</label><input type="text" name="estimated_work_time" value="<?= e($custom_settings['estimated_work_time']) ?>"></div>
          <div class="cs-field"><label>Informasi Konsultasi</label><input type="text" name="consultation_info" value="<?= e($custom_settings['consultation_info']) ?>"></div>
        </div>
        <div class="cs-field"><label>Kebijakan Pembayaran (Full Payment 100%)</label><textarea name="payment_policy" rows="2"><?= e($custom_settings['payment_policy']) ?></textarea></div>
        <div class="cs-field"><label>Kebijakan Revisi Custom</label><textarea name="revision_policy" rows="2"><?= e($custom_settings['revision_policy']) ?></textarea></div>
        <div class="cs-field"><label>Kebijakan Refund Khusus Layanan Custom</label><textarea name="refund_policy" rows="3"><?= e($custom_settings['refund_policy']) ?></textarea></div>
        <div class="cs-field"><label>Informasi Tambahan untuk Pelanggan</label><textarea name="additional_customer_info" rows="2"><?= e($custom_settings['additional_customer_info']) ?></textarea></div>
        <button type="submit" class="cs-btn-primary">💾 Simpan Pengaturan Layanan Custom</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<script>
  function toggleOptionsBox(selectId, wrapId) {
    var sel = document.getElementById(selectId), wrap = document.getElementById(wrapId);
    if (!sel || !wrap) return;
    wrap.style.display = (['dropdown', 'checkbox', 'radio'].indexOf(sel.value) !== -1) ? 'block' : 'none';
  }
  function toggleInlineEdit(rowId) {
    var row = document.getElementById(rowId);
    if (row) row.style.display = (row.style.display === 'none') ? 'table-row' : 'none';
  }
  function updateFormPreview() {
    var sel = document.getElementById('previewEventTypeSelect');
    if (!sel) return;
    var chosen = sel.value;
    document.querySelectorAll('#liveFormPreviewContainer .cs-prev-field').forEach(function(el) {
      var scope = el.getAttribute('data-scope') || 'all';
      el.style.display = (scope === 'all' || scope === chosen) ? 'block' : 'none';
    });
  }
  document.addEventListener('DOMContentLoaded', updateFormPreview);
</script>
