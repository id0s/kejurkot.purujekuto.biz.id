<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<style>
    .ocr-dropzone {
        border: 2px dashed rgba(56, 189, 248, 0.45);
        border-radius: 12px;
        padding: 1.25rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        background: rgba(56, 189, 248, 0.04);
    }
    .ocr-dropzone:hover, .ocr-dropzone.dragover {
        border-color: #0ea5e9;
        background: rgba(14, 165, 233, 0.1);
    }
    .ocr-field-updated {
        box-shadow: 0 0 0 0.2rem rgba(16, 185, 129, 0.35) !important;
        border-color: #10b981 !important;
        transition: all 0.3s ease;
    }
    .ocr-member-btn {
        text-align: left;
        border-radius: 8px;
        transition: all 0.15s ease;
    }
    .ocr-member-btn.active {
        border-color: #0ea5e9 !important;
        background: rgba(14, 165, 233, 0.14) !important;
    }
    .ocr-preview-img {
        max-height: 300px;
        width: 100%;
        object-fit: contain;
        border-radius: 8px;
        background: #0f172a;
        border: 1px solid var(--border-color);
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--text-main);"><?= $atlet ? 'Edit & Koreksi Data Atlet' : 'Pendaftaran Atlet Baru' ?></h4>
                <p class="text-muted small mb-0">Input nomor dada, identitas atlet, kontingen, atau scan KK / Akta Kelahiran dengan OCR otomatis</p>
            </div>
            <a href="<?= base_url('atlet') ?>" class="btn btn-secondary-custom">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
            </a>
        </div>

        <!-- Card 0: Scan OCR KK / Akta Kelahiran (Client-Side Tesseract.js) -->
        <div class="card-custom mb-4 border-primary border-opacity-25">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <i class="bi bi-upc-scan me-2 text-info"></i>
                    <span class="fw-semibold">Scan OCR Otomatis (KK / Akta Kelahiran)</span>
                    <span class="badge bg-info-subtle text-info-emphasis ms-1">Gratis &bull; Lokal di Browser</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php if (!empty($atlet['akta_file'])): ?>
                        <button type="button" class="btn btn-sm btn-outline-info" id="btnScanExistingAkta"
                                data-url="<?= base_url('atlet/view-akta/' . $atlet['id']) ?>"
                                data-filename="<?= esc($atlet['akta_file']) ?>">
                            <i class="bi bi-file-earmark-text me-1"></i> Scan Berkas Tersimpan
                        </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#ocrPanelBody" aria-expanded="true">
                        <i class="bi bi-chevron-down"></i>
                    </button>
                </div>
            </div>

            <div class="collapse show" id="ocrPanelBody">
                <div class="card-body p-4">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-7">
                            <div class="ocr-dropzone" id="ocrDropzone">
                                <input type="file" id="ocrFileInput" class="d-none" accept=".jpg,.jpeg,.png,.webp,.pdf">
                                <i class="bi bi-cloud-arrow-up fs-2 text-info d-block mb-1"></i>
                                <div class="fw-semibold small" id="ocrFileLabel">
                                    Klik pilih foto/scan <strong>KK atau Akta Lahir</strong>, tarik file ke sini, atau tekan <kbd>Ctrl+V</kbd>
                                </div>
                                <div class="text-muted" style="font-size: 11.5px;">
                                    Mendukung JPG, PNG, WebP, dan PDF &bull; Mengisi otomatis Nama, NIK, TTL, Gender, &amp; Nama Orang Tua
                                </div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Jenis Dokumen</label>
                                <select id="ocrDocType" class="form-select form-select-sm">
                                    <option value="auto" selected>Deteksi Otomatis (KK / Akta Lahir)</option>
                                    <option value="akta">Akta Kelahiran</option>
                                    <option value="kk">Kartu Keluarga (KK)</option>
                                </select>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mb-2 align-items-center">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnOcrRotateLeft" title="Putar 90° ke kiri" disabled>
                                    <i class="bi bi-arrow-counterclockwise"></i> -90°
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnOcrRotateRight" title="Putar 90° ke kanan" disabled>
                                    <i class="bi bi-arrow-clockwise"></i> +90°
                                </button>
                                <div class="form-check form-switch ms-auto mb-0">
                                    <input class="form-check-input" type="checkbox" id="ocrEnhanceToggle" checked>
                                    <label class="form-check-label small" for="ocrEnhanceToggle">Kontras Tinggi</label>
                                </div>
                            </div>
                            <div class="d-grid">
                                <button type="button" class="btn btn-info text-white fw-semibold" id="btnStartOcr" disabled>
                                    <i class="bi bi-magic me-1"></i> Mulai Scan OCR
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div id="ocrProgressWrap" class="mt-3 d-none">
                        <div class="d-flex justify-content-between small mb-1">
                            <span id="ocrProgressText" class="text-info fw-semibold">Memproses...</span>
                            <span id="ocrProgressPercent" class="fw-bold">0%</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div id="ocrProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-info" role="progressbar" style="width: 0%"></div>
                        </div>
                    </div>

                    <!-- Error Alert -->
                    <div id="ocrErrorAlert" class="alert alert-danger mt-3 mb-0 py-2 small d-none"></div>

                    <!-- Hasil OCR & Panel Review / Koreksi -->
                    <div id="ocrResultPanel" class="mt-4 pt-3 border-top d-none">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary" id="ocrDetectedTypeBadge">Akta Kelahiran</span>
                                <span class="badge bg-secondary" id="ocrConfidenceBadge">Akurasi OCR: 0%</span>
                                <span class="small text-muted">Periksa &amp; centang data yang ingin diterapkan ke form</span>
                            </div>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="ocrSyncFileToAkta" checked>
                                <label class="form-check-label small" for="ocrSyncFileToAkta">
                                    Sekalian lampirkan file ini ke kolom Dokumen Akta
                                </label>
                            </div>
                        </div>

                        <!-- Jika KK mendeteksi banyak anggota keluarga -->
                        <div id="ocrKkMembersWrap" class="mb-3 d-none">
                            <label class="form-label small fw-bold text-info mb-1">
                                <i class="bi bi-people-fill me-1"></i> Anggota Keluarga Terdeteksi di KK (Klik nama atlet untuk memilih):
                            </label>
                            <div id="ocrKkMembersList" class="row g-2"></div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <img id="ocrPreviewImg" src="" alt="Preview Dokumen OCR" class="ocr-preview-img mb-2">
                                <div class="text-muted text-center" style="font-size: 11px;">
                                    Jika hasil kurang tepat karena foto miring, gunakan tombol putar <strong>-90° / +90°</strong> lalu scan ulang.
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-2" style="font-size: 12.5px;">
                                        <thead>
                                            <tr>
                                                <th width="34" class="text-center">
                                                    <input type="checkbox" class="form-check-input" id="ocrCheckAll" checked title="Pilih semua">
                                                </th>
                                                <th width="130">Field</th>
                                                <th>Hasil Bacaan OCR (Bisa Diedit Sebelum Terapkan)</th>
                                            </tr>
                                        </thead>
                                        <tbody id="ocrReviewRows">
                                            <!-- Diisi dinamis via JS -->
                                        </tbody>
                                    </table>
                                </div>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#ocrRawTextWrap">
                                        <i class="bi bi-code-square me-1"></i> Teks Mentah OCR
                                    </button>
                                    <button type="button" class="btn btn-success btn-sm fw-semibold px-3" id="btnApplyOcr">
                                        <i class="bi bi-check2-all me-1"></i> Terapkan Data Tercentang ke Form
                                    </button>
                                </div>

                                <!-- Teks Mentah OCR (bisa diedit & re-parse) -->
                                <div class="collapse mt-2" id="ocrRawTextWrap">
                                    <textarea id="ocrRawText" class="form-control form-control-sm font-monospace" rows="5" style="font-size: 11px;"></textarea>
                                    <div class="d-flex justify-content-end mt-1">
                                        <button type="button" class="btn btn-xs btn-outline-info py-0 px-2 small" id="btnReparseRawText">
                                            <i class="bi bi-arrow-repeat me-1"></i> Parse Ulang Teks Mentah
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <form action="<?= base_url('atlet/save' . ($atlet ? '/' . $atlet['id'] : '')) ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <!-- Card 1: Identitas Atlet & Kontingen -->
            <div class="card-custom mb-4">
                <div class="card-header">
                    <i class="bi bi-person-badge-fill me-2 text-primary"></i> Identitas Atlet &amp; Kontingen
                </div>
                <div class="card-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label">
                                Nomor Dada <span class="badge badge-amber ms-1">Manual</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent" style="border-color: var(--border-color); color: var(--accent-amber);">
                                    <i class="bi bi-hash"></i>
                                </span>
                                <input type="text" name="no_dada" id="no_dada" class="form-control" value="<?= old('no_dada', $atlet['no_dada'] ?? '') ?>" placeholder="Misal: 001">
                            </div>
                            <small class="text-muted">Nomor dada fisik atlet.</small>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Nama Lengkap Atlet <span class="text-danger">*</span></label>
                            <input type="text" name="nama" id="nama" class="form-control" value="<?= old('nama', $atlet['nama'] ?? '') ?>" placeholder="Nama lengkap atlet sesuai akta / KK" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">NIK (Opsional)</label>
                            <input type="text" name="nik" id="nik" class="form-control font-monospace" maxlength="20" value="<?= old('nik', $atlet['nik'] ?? '') ?>" placeholder="16 digit NIK sesuai KK/Akta">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label">
                                Asal Sekolah / Kontingen <span class="text-danger">*</span>
                                <span class="badge badge-blue ms-1">Cari / Ketik Nama</span>
                            </label>
                            <select name="sekolah_id" id="sekolah_id" class="form-select" required>
                                <option value="">-- Cari atau Ketik Asal Sekolah / Kontingen --</option>
                                <?php foreach ($sekolahs as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= old('sekolah_id', $atlet['sekolah_id'] ?? '') == $s['id'] ? 'selected' : '' ?>>
                                        <?= esc($s['nama']) ?><?= !empty($s['jenjang']) ? ' (' . esc($s['jenjang']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted"><i class="bi bi-search me-1"></i>Ketik nama sekolah untuk mencari cepat, atau ketik nama baru jika belum terdaftar.</small>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Jenis Kelamin (Gender) <span class="text-danger">*</span></label>
                            <select name="gender" id="gender" class="form-select" required>
                                <option value="L" <?= old('gender', $atlet['gender'] ?? '') === 'L' ? 'selected' : '' ?>>Putra / Male (L)</option>
                                <option value="P" <?= old('gender', $atlet['gender'] ?? '') === 'P' ? 'selected' : '' ?>>Putri / Female (P)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Tempat Lahir</label>
                            <input type="text" name="tempat_lahir" id="tempat_lahir" class="form-control" value="<?= old('tempat_lahir', $atlet['tempat_lahir'] ?? '') ?>" placeholder="Misal: PEKALONGAN">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Lahir Atlet</label>
                            <input type="date" name="tanggal_lahir" id="tanggal_lahir" class="form-control" value="<?= old('tanggal_lahir', $atlet['tanggal_lahir'] ?? '') ?>">
                            <small class="text-muted">KU terhitung otomatis dari tanggal lahir.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">
                                Kelompok Umur (KU) <span class="badge badge-emerald ms-1" id="kuBadge">Dinamis Otomatis</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent" style="border-color: var(--border-color); color: var(--accent-cyan);">
                                    <i class="bi bi-lightning-charge-fill"></i>
                                </span>
                                <input type="text" id="ku_preview" class="form-control" readonly value="Otomatis terisi..." style="background-color: rgba(255,255,255,0.04); color: #38bdf8; font-weight: 600;">
                                <input type="hidden" name="kelompok_umur_id" id="kelompok_umur_id" value="<?= old('kelompok_umur_id', $atlet['kelompok_umur_id'] ?? '') ?>">
                            </div>
                            <small class="text-muted" id="age_detail_hint">Sistem menentukan KU otomatis.</small>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Ayah (Sesuai KK / Akta)</label>
                            <input type="text" name="nama_ayah" id="nama_ayah" class="form-control" value="<?= old('nama_ayah', $atlet['nama_ayah'] ?? '') ?>" placeholder="Nama lengkap ayah kandung">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Ibu (Sesuai KK / Akta)</label>
                            <input type="text" name="nama_ibu" id="nama_ibu" class="form-control" value="<?= old('nama_ibu', $atlet['nama_ibu'] ?? '') ?>" placeholder="Nama lengkap ibu kandung">
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Catatan Tambahan</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Catatan medis, kontak darurat, atau keterangan lain..."><?= old('catatan', $atlet['catatan'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Card: Dokumen Akta Kelahiran / KK -->
            <div class="card-custom mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <i class="bi bi-file-earmark-person-fill me-2 text-primary"></i> Dokumen Akta Kelahiran / KK (Verifikasi Usia &amp; Keabsahan)
                    </div>
                    <?php if (!empty($atlet['akta_file'])): ?>
                        <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Berkas Server Tersedia</span>
                    <?php elseif (!empty($atlet['akta_url'])): ?>
                        <span class="badge bg-primary"><i class="bi bi-google me-1"></i> Google Drive</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Belum Diunggah</span>
                    <?php endif; ?>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Unggah File Scan / Foto Akta atau KK (JPG / PNG / PDF)</label>
                            <input type="file" name="file_akta" id="file_akta" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf">
                            <small class="text-muted">Maksimal 15 MB. Disimpan di direktori privat yang aman (tidak dapat diakses publik langsung).</small>
                            <?php if (!empty($atlet['akta_file'])): ?>
                                <div class="mt-2 text-success small d-flex align-items-center gap-2">
                                    <span><i class="bi bi-check-circle me-1"></i> File saat ini: <code><?= esc($atlet['akta_file']) ?></code></span>
                                    <a href="<?= base_url('atlet/view-akta/' . $atlet['id']) ?>" target="_blank" class="text-info text-decoration-none">
                                        <i class="bi bi-eye"></i> Lihat
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Atau Tautan Dokumen Google Drive</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent" style="border-color: var(--border-color); color: #0052CC;">
                                    <i class="bi bi-link-45deg"></i>
                                </span>
                                <input type="url" name="akta_url" class="form-control" value="<?= old('akta_url', $atlet['akta_url'] ?? '') ?>" placeholder="https://drive.google.com/file/d/...">
                            </div>
                            <small class="text-muted">Tautan hasil pendaftaran online peserta Google Form.</small>
                            <?php if (!empty($atlet['akta_url'])): ?>
                                <div class="mt-2 small">
                                    <a href="<?= esc($atlet['akta_url']) ?>" target="_blank" class="text-primary text-decoration-none">
                                        <i class="bi bi-box-arrow-up-right me-1"></i> Buka Tautan Drive Tersimpan
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Pendaftaran Multi-Event Lomba (Dropdown Multi-Select) -->
            <div class="card-custom mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <i class="bi bi-trophy-fill me-2 text-warning"></i>
                        <span>Pilihan Nomor Perlombaan (Multi-Event)</span>
                    </div>
                    <span class="badge badge-blue" id="selectedEventCount">0 Acara Dipilih</span>
                </div>
                <div class="card-body p-4">
                    <?php if (empty($events)): ?>
                        <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-warning-emphasis">
                            <i class="bi bi-exclamation-circle me-1"></i> Belum ada nomor acara lomba yang terdaftar pada kejuaraan ini.
                        </div>
                    <?php else: ?>
                        <label class="form-label fw-semibold">
                            Pilih Nomor Acara / Lomba yang Diikuti
                            <span class="badge badge-secondary ms-1">Bisa Pilih Lebih dari 1</span>
                        </label>
                        <select name="event_ids[]" id="event_ids" class="form-select" multiple="multiple" data-placeholder="-- Klik atau ketik untuk memilih satu atau beberapa acara lomba --">
                            <?php foreach ($events as $ev): ?>
                                <?php $isSelected = in_array($ev['id'], old('event_ids', $registeredEventIds)); ?>
                                <option value="<?= $ev['id'] ?>" <?= $isSelected ? 'selected' : '' ?>>
                                    Acara <?= esc($ev['nomor_acara']) ?>: <?= esc($ev['nama_acara']) ?> (<?= esc($ev['babak']) ?> &bull; <?= esc($ev['gender']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted d-block mt-2">
                            <i class="bi bi-info-circle me-1"></i> Klik untuk membuka dropdown atau ketik nama lomba untuk mencari cepat. Anda dapat memilih lebih dari 1 acara lomba, dan menghapus pilihan dengan menekan tanda silang (x).
                        </small>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Submit Button Footer -->
            <div class="d-flex justify-content-end gap-2 mb-5">
                <a href="<?= base_url('atlet') ?>" class="btn btn-secondary-custom">Batal</a>
                <button type="submit" class="btn btn-primary-gradient px-4">
                    <i class="bi bi-check-circle-fill me-1"></i> Simpan Data Atlet
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/ocr-dokumen.js?v=' . @filemtime(FCPATH . 'assets/js/ocr-dokumen.js')) ?>"></script>
<script>
$(document).ready(function () {
    // 1. Inisialisasi Select2 Kontingen / Sekolah
    $('#sekolah_id').select2({
        placeholder: '-- Cari atau Ketik Asal Sekolah / Kontingen --',
        allowClear: true,
        tags: true,
        width: '100%'
    });

    // 2. Inisialisasi Select2 Multi-Event
    $('#event_ids').select2({
        placeholder: '-- Klik atau ketik untuk memilih acara lomba --',
        allowClear: true,
        closeOnSelect: false,
        width: '100%'
    });

    function updateEventCount() {
        const selected = $('#event_ids').val();
        const count = selected ? selected.length : 0;
        $('#selectedEventCount').text(count + ' Acara Dipilih');
    }
    $('#event_ids').on('change', updateEventCount);
    updateEventCount();

    // 3. Kalkulasi Dinamis Kelompok Umur (KU) Otomatis dari Tanggal Lahir
    const kuData = <?= json_encode($kus) ?>;

    function updateDynamicKU() {
        const birthVal = $('#tanggal_lahir').val();
        if (!birthVal) {
            $('#kelompok_umur_id').val('');
            $('#ku_preview').val('Bebas / Terbuka (Tanggal lahir belum diisi)');
            $('#age_detail_hint').text('Pilih tanggal lahir untuk menentukan kelompok umur secara otomatis.');
            $('#kuBadge').text('Menunggu Tgl Lahir').removeClass('badge-emerald').addClass('badge-secondary');
            return;
        }

        const birthDate = new Date(birthVal);
        const refYear = 2026;
        let age = refYear - birthDate.getFullYear();
        if (age < 0) age = 0;

        let matchedKU = null;
        if (kuData && kuData.length > 0) {
            for (let i = 0; i < kuData.length; i++) {
                const min = parseInt(kuData[i].usia_min);
                const max = parseInt(kuData[i].usia_max);
                if (age >= min && age <= max) {
                    matchedKU = kuData[i];
                    break;
                }
            }
            if (!matchedKU && age < parseInt(kuData[0].usia_min)) {
                matchedKU = kuData[0];
            }
            if (!matchedKU && age > parseInt(kuData[kuData.length - 1].usia_max)) {
                matchedKU = kuData[kuData.length - 1];
            }
        }

        if (matchedKU) {
            $('#kelompok_umur_id').val(matchedKU.id);
            $('#ku_preview').val(matchedKU.nama + ' (Usia: ' + age + ' Tahun)');
            $('#age_detail_hint').html('<span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>Otomatis masuk <strong>' + matchedKU.nama + '</strong> (Rentang ' + matchedKU.usia_min + ' - ' + matchedKU.usia_max + ' tahun).</span>');
            $('#kuBadge').text('Otomatis: ' + matchedKU.nama).removeClass('badge-secondary').addClass('badge-emerald');
        } else {
            $('#kelompok_umur_id').val('');
            $('#ku_preview').val('Umum / Terbuka (Usia: ' + age + ' Tahun)');
            $('#age_detail_hint').text('Usia atlet terhitung: ' + age + ' tahun.');
            $('#kuBadge').text('Umum').removeClass('badge-emerald').addClass('badge-secondary');
        }
    }

    $('#tanggal_lahir').on('change input', updateDynamicKU);
    if ($('#tanggal_lahir').val()) {
        updateDynamicKU();
    }

    // =========================================================================
    // 4. INTEGRASI OCR KK / AKTA KELAHIRAN (Tesseract.js Client-Side)
    // =========================================================================
    let ocrSource = null;         // File / Blob / URL
    let ocrSourceFile = null;     // File asli (untuk disinkronkan ke input file_akta)
    let ocrRotation = 0;
    let lastOcrResult = null;

    const FIELD_META = [
        { key: 'nama',          label: 'Nama Lengkap',   inputId: '#nama',          type: 'text' },
        { key: 'nik',           label: 'NIK',            inputId: '#nik',           type: 'text' },
        { key: 'gender',        label: 'Jenis Kelamin',  inputId: '#gender',        type: 'gender' },
        { key: 'tempat_lahir',  label: 'Tempat Lahir',   inputId: '#tempat_lahir',  type: 'text' },
        { key: 'tanggal_lahir', label: 'Tanggal Lahir',  inputId: '#tanggal_lahir', type: 'date' },
        { key: 'nama_ayah',     label: 'Nama Ayah',      inputId: '#nama_ayah',     type: 'text' },
        { key: 'nama_ibu',      label: 'Nama Ibu',       inputId: '#nama_ibu',      type: 'text' }
    ];

    function setOcrSource(source, labelText, fileObj = null) {
        ocrSource = source;
        ocrSourceFile = fileObj;
        ocrRotation = 0;
        $('#ocrFileLabel').html('<i class="bi bi-file-earmark-check text-success me-1"></i> ' + $('<div>').text(labelText).html());
        $('#btnStartOcr, #btnOcrRotateLeft, #btnOcrRotateRight').prop('disabled', false);
        $('#ocrErrorAlert').addClass('d-none');
    }

    // Klik dropzone -> buka file picker
    $('#ocrDropzone').on('click', function () {
        $('#ocrFileInput').trigger('click');
    });

    $('#ocrFileInput').on('change', function (e) {
        const file = e.target.files && e.target.files[0];
        if (file) {
            setOcrSource(file, `${file.name} (${(file.size / 1024).toFixed(0)} KB)`, file);
            runOcrScan();
        }
    });

    // Drag & drop support
    $('#ocrDropzone').on('dragover dragenter', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('dragover');
    }).on('dragleave drop', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('dragover');
    }).on('drop', function (e) {
        const files = e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files;
        if (files && files[0]) {
            setOcrSource(files[0], `${files[0].name} (${(files[0].size / 1024).toFixed(0)} KB)`, files[0]);
            runOcrScan();
        }
    });

    // Paste gambar langsung dari clipboard (Ctrl+V)
    $(document).on('paste', function (e) {
        const items = (e.originalEvent.clipboardData || window.clipboardData)?.items;
        if (!items) return;
        for (let i = 0; i < items.length; i++) {
            if (items[i].type.indexOf('image') !== -1) {
                const blob = items[i].getAsFile();
                if (blob) {
                    const ext = blob.type.split('/')[1] || 'png';
                    const pastedFile = new File([blob], `scan_paste_${Date.now()}.${ext}`, { type: blob.type });
                    setOcrSource(pastedFile, `Gambar dari Clipboard (${pastedFile.name})`, pastedFile);
                    runOcrScan();
                    break;
                }
            }
        }
    });

    // Scan berkas akta yang sudah tersimpan di server (saat mode Edit / Koreksi)
    $('#btnScanExistingAkta').on('click', function () {
        const url = $(this).data('url');
        const filename = $(this).data('filename') || 'Berkas Tersimpan';
        setOcrSource(url, `Berkas Tersimpan: ${filename}`, null);
        $('#ocrSyncFileToAkta').prop('checked', false);
        runOcrScan();
    });

    // Rotasi -90 / +90 derajat
    $('#btnOcrRotateLeft').on('click', function () {
        if (!ocrSource) return;
        ocrRotation = (ocrRotation - 90 + 360) % 360;
        runOcrScan();
    });
    $('#btnOcrRotateRight').on('click', function () {
        if (!ocrSource) return;
        ocrRotation = (ocrRotation + 90) % 360;
        runOcrScan();
    });

    $('#btnStartOcr').on('click', function () {
        if (ocrSource) runOcrScan();
    });

    async function runOcrScan() {
        if (!ocrSource || !window.OcrDokumen) return;

        $('#ocrErrorAlert').addClass('d-none');
        $('#ocrProgressWrap').removeClass('d-none');
        $('#btnStartOcr, #btnOcrRotateLeft, #btnOcrRotateRight, #btnScanExistingAkta').prop('disabled', true);

        try {
            const parsed = await window.OcrDokumen.recognizeDocument(ocrSource, {
                docType: $('#ocrDocType').val(),
                rotation: ocrRotation,
                enhance: $('#ocrEnhanceToggle').is(':checked'),
                onProgress: ({ percent, text }) => {
                    $('#ocrProgressBar').css('width', percent + '%');
                    $('#ocrProgressPercent').text(percent + '%');
                    $('#ocrProgressText').text(text);
                }
            });

            lastOcrResult = parsed;
            renderOcrResult(parsed);
        } catch (err) {
            $('#ocrErrorAlert').removeClass('d-none').html(
                '<i class="bi bi-exclamation-triangle-fill me-1"></i> Gagal memproses OCR: ' +
                $('<div>').text(err.message || String(err)).html()
            );
        } finally {
            $('#btnStartOcr, #btnOcrRotateLeft, #btnOcrRotateRight, #btnScanExistingAkta').prop('disabled', false);
            setTimeout(() => $('#ocrProgressWrap').addClass('d-none'), 800);
        }
    }

    function renderOcrResult(parsed) {
        $('#ocrResultPanel').removeClass('d-none');
        $('#ocrDetectedTypeBadge').text(parsed.docTypeLabel || 'Dokumen');
        $('#ocrConfidenceBadge')
            .text('Akurasi OCR: ' + (parsed.confidence || 0) + '%')
            .removeClass('bg-secondary bg-success bg-warning bg-danger')
            .addClass(parsed.confidence >= 70 ? 'bg-success' : (parsed.confidence >= 45 ? 'bg-warning text-dark' : 'bg-danger'));

        if (parsed.previewDataUrl) {
            $('#ocrPreviewImg').attr('src', parsed.previewDataUrl);
        }
        $('#ocrRawText').val(parsed.rawText || '');

        // Tampilkan daftar anggota keluarga jika KK memiliki > 1 orang
        const members = parsed.members || [];
        if (members.length > 1) {
            $('#ocrKkMembersWrap').removeClass('d-none');
            const $list = $('#ocrKkMembersList').empty();
            members.forEach((m, idx) => {
                const labelNama = m.nama || ('Anggota #' + (idx + 1));
                const isSelected = (m.nama && m.nama === parsed.fields.nama) || (m.nik && m.nik === parsed.fields.nik);
                const $col = $('<div class="col-md-6"></div>');
                const $btn = $(`
                    <button type="button" class="btn btn-sm btn-outline-secondary w-100 ocr-member-btn ${isSelected ? 'active' : ''}">
                        <div class="fw-bold text-truncate">${$('<div>').text(labelNama).html()}</div>
                        <div class="text-muted" style="font-size: 11px;">
                            ${m.gender ? (m.gender === 'L' ? 'Putra' : 'Putri') : '-'} &bull;
                            ${m.tanggal_lahir || 'Tgl -'} &bull;
                            ${m.nik ? 'NIK ' + m.nik : ''}
                        </div>
                    </button>
                `);
                $btn.on('click', function () {
                    $('#ocrKkMembersList .ocr-member-btn').removeClass('active');
                    $(this).addClass('active');
                    renderReviewRows({
                        nama: m.nama || '',
                        nik: m.nik || '',
                        gender: m.gender || '',
                        tempat_lahir: m.tempat_lahir || '',
                        tanggal_lahir: m.tanggal_lahir || '',
                        nama_ayah: m.nama_ayah || parsed.fields.nama_ayah || '',
                        nama_ibu: m.nama_ibu || parsed.fields.nama_ibu || ''
                    });
                });
                $col.append($btn);
                $list.append($col);
            });
        } else {
            $('#ocrKkMembersWrap').addClass('d-none');
        }

        renderReviewRows(parsed.fields || {});
    }

    function renderReviewRows(fields) {
        const $tbody = $('#ocrReviewRows').empty();

        FIELD_META.forEach((meta) => {
            const val = fields[meta.key] || '';
            const currentVal = ($(meta.inputId).val() || '').trim();
            const isDiff = currentVal !== '' && val !== '' && currentVal.toUpperCase() !== val.toUpperCase();
            const checked = val !== '';

            let inputHtml = '';
            if (meta.type === 'gender') {
                inputHtml = `
                    <select class="form-select form-select-sm ocr-review-input" data-key="${meta.key}">
                        <option value="">-- Tidak terdeteksi --</option>
                        <option value="L" ${val === 'L' ? 'selected' : ''}>Putra / Laki-laki (L)</option>
                        <option value="P" ${val === 'P' ? 'selected' : ''}>Putri / Perempuan (P)</option>
                    </select>
                `;
            } else if (meta.type === 'date') {
                inputHtml = `<input type="date" class="form-control form-control-sm ocr-review-input" data-key="${meta.key}" value="${$('<div>').text(val).html()}">`;
            } else {
                inputHtml = `<input type="text" class="form-control form-control-sm ocr-review-input" data-key="${meta.key}" value="${$('<div>').text(val).html()}" placeholder="(Tidak terbaca - bisa isi manual)">`;
            }

            let diffBadge = '';
            if (isDiff) {
                diffBadge = `<div class="text-warning mt-1" style="font-size: 11px;"><i class="bi bi-exclamation-circle me-1"></i>Koreksi dari form saat ini: <strong>${$('<div>').text(currentVal).html()}</strong></div>`;
            }

            const $tr = $(`
                <tr>
                    <td class="text-center">
                        <input type="checkbox" class="form-check-input ocr-field-check" data-key="${meta.key}" ${checked ? 'checked' : ''}>
                    </td>
                    <td class="fw-semibold">${meta.label}</td>
                    <td>
                        ${inputHtml}
                        ${diffBadge}
                    </td>
                </tr>
            `);

            // Otomatis centang jika user mengetik manual di kotak review
            $tr.find('.ocr-review-input').on('input change', function () {
                const hasVal = ($(this).val() || '').trim() !== '';
                $tr.find('.ocr-field-check').prop('checked', hasVal);
            });

            $tbody.append($tr);
        });
    }

    // Check / uncheck semua field review
    $('#ocrCheckAll').on('change', function () {
        $('.ocr-field-check').prop('checked', $(this).is(':checked'));
    });

    // Parse ulang jika user mengedit teks mentah OCR
    $('#btnReparseRawText').on('click', function () {
        if (!window.OcrDokumen) return;
        const raw = $('#ocrRawText').val() || '';
        const reparsed = window.OcrDokumen.parseIndonesianDocument(raw, $('#ocrDocType').val());
        reparsed.confidence = lastOcrResult ? lastOcrResult.confidence : 0;
        reparsed.previewDataUrl = lastOcrResult ? lastOcrResult.previewDataUrl : '';
        lastOcrResult = reparsed;
        renderOcrResult(reparsed);
    });

    // Terapkan hasil OCR ke form utama
    $('#btnApplyOcr').on('click', function () {
        let appliedCount = 0;

        FIELD_META.forEach((meta) => {
            const $chk = $(`.ocr-field-check[data-key="${meta.key}"]`);
            if (!$chk.is(':checked')) return;

            const newVal = ($(`.ocr-review-input[data-key="${meta.key}"]`).val() || '').trim();
            if (!newVal) return;

            const $target = $(meta.inputId);
            if ($target.length) {
                $target.val(newVal).trigger('change');
                $target.addClass('ocr-field-updated');
                setTimeout(() => $target.removeClass('ocr-field-updated'), 2500);
                appliedCount++;
            }
        });

        // Sinkronkan file yang discan ke input file_akta jika dicentang
        if ($('#ocrSyncFileToAkta').is(':checked') && ocrSourceFile instanceof File) {
            try {
                const dt = new DataTransfer();
                dt.items.add(ocrSourceFile);
                const fileAktaEl = document.getElementById('file_akta');
                if (fileAktaEl) {
                    fileAktaEl.files = dt.files;
                }
            } catch (e) {
                // Abaikan jika browser tidak mendukung DataTransfer assignment
            }
        }

        if (appliedCount > 0) {
            updateDynamicKU();
            const $btn = $(this);
            const origHtml = $btn.html();
            $btn.html(`<i class="bi bi-check-circle-fill me-1"></i> ${appliedCount} Field Diterapkan!`).removeClass('btn-success').addClass('btn-primary');
            setTimeout(() => {
                $btn.html(origHtml).removeClass('btn-primary').addClass('btn-success');
            }, 2200);

            // Scroll lembut ke Card Identitas Atlet
            $('html, body').animate({ scrollTop: $('#nama').offset().top - 120 }, 350);
        }
    });
});
</script>
<?= $this->endSection() ?>
