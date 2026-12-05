<?= view('publik/_header') ?>

<style>
    .vs-section {
        padding: 2rem 0 3.75rem;
    }
    .vs-card-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 1.65rem;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.05);
    }
    @media (max-width: 640px) {
        .vs-section {
            padding: 1.35rem 0 3rem;
        }
        .vs-card-box {
            padding: 1.15rem;
            border-radius: 16px;
        }
    }

    /* Baris Tombol Scan & Upload QR di Atas Form Input */
    .vs-qr-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem;
    }
    .vs-qr-action-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.65rem;
        min-height: 54px;
        padding: 0.75rem 1rem;
        border-radius: 14px;
        font-size: 0.92rem;
        font-weight: 800;
        text-align: center;
        cursor: pointer;
        user-select: none;
        touch-action: manipulation;
        transition: transform 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease, border-color 0.18s ease;
    }
    .vs-qr-action-btn.is-scan {
        background: var(--pb-utama);
        color: var(--pb-utama-teks, #ffffff);
        border: 1.5px solid var(--pb-utama);
        box-shadow: 0 8px 20px rgba(var(--pb-utama-rgb), 0.22);
    }
    .vs-qr-action-btn.is-scan:hover {
        filter: brightness(0.94);
        transform: translateY(-1px);
    }
    .vs-qr-action-btn.is-upload {
        background: #f8fafc;
        color: #0f172a;
        border: 1.5px solid #cbd5e1;
        margin: 0;
    }
    .vs-qr-action-btn.is-upload:hover {
        background: #f1f5f9;
        border-color: var(--pb-utama);
        color: var(--pb-utama);
        transform: translateY(-1px);
    }
    .vs-qr-action-ico {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .vs-qr-action-btn.is-scan .vs-qr-action-ico {
        background: rgba(255, 255, 255, 0.18);
    }
    .vs-qr-action-btn.is-upload .vs-qr-action-ico {
        background: rgba(var(--pb-utama-rgb), 0.1);
        color: var(--pb-utama);
    }
    .vs-qr-action-text {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        line-height: 1.25;
        text-align: left;
    }
    .vs-qr-action-sub {
        font-size: 0.72rem;
        font-weight: 600;
        opacity: 0.85;
        margin-top: 2px;
    }

    @media (max-width: 575.98px) {
        .vs-qr-actions {
            gap: 0.55rem;
        }
        .vs-qr-action-btn {
            flex-direction: column;
            gap: 0.4rem;
            padding: 0.8rem 0.5rem;
            min-height: 76px;
            font-size: 0.84rem;
            border-radius: 13px;
        }
        .vs-qr-action-text {
            align-items: center;
            text-align: center;
        }
        .vs-qr-action-sub {
            font-size: 0.69rem;
        }
    }

    /* Pemisah Pilihan Input Manual */
    .vs-divider {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin: 1.15rem 0 1rem;
        color: #64748b;
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .vs-divider::before,
    .vs-divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: #e2e8f0;
    }

    /* Form Input Kode / Nomor Surat */
    .vs-form-label {
        display: block;
        font-size: 0.86rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 0.5rem;
    }
    .vs-input-row {
        display: flex;
        align-items: stretch;
        gap: 0.65rem;
    }
    .vs-input-wrap {
        position: relative;
        flex: 1;
        display: flex;
        align-items: center;
    }
    .vs-input {
        width: 100%;
        height: 50px;
        padding: 0 42px 0 16px;
        border: 1.5px solid #cbd5e1;
        border-radius: 13px;
        font-size: 0.96rem;
        font-weight: 700;
        color: #0f172a;
        background: #f8fafc;
        transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
    }
    .vs-input:focus {
        outline: none;
        background: #ffffff;
        border-color: var(--pb-utama);
        box-shadow: 0 0 0 4px rgba(var(--pb-utama-rgb), 0.14);
    }
    .vs-clear-btn {
        position: absolute;
        right: 11px;
        width: 28px;
        height: 28px;
        border: none;
        border-radius: 999px;
        background: #e2e8f0;
        color: #475569;
        font-size: 1rem;
        font-weight: 700;
        cursor: pointer;
        display: none;
        align-items: center;
        justify-content: center;
    }
    .vs-clear-btn.is-visible {
        display: inline-flex;
    }
    .vs-submit-btn {
        height: 50px;
        padding: 0 1.45rem;
        border-radius: 13px;
        font-size: 0.92rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        white-space: nowrap;
        cursor: pointer;
    }
    @media (max-width: 640px) {
        .vs-input-row {
            flex-direction: column;
            gap: 0.6rem;
        }
        .vs-submit-btn {
            width: 100%;
            height: 48px;
        }
    }
    .vs-hint {
        margin-top: 0.85rem;
        font-size: 0.8rem;
        color: #64748b;
        display: flex;
        align-items: flex-start;
        gap: 0.45rem;
        line-height: 1.5;
    }

    /* Area Kamera Pemindai QR */
    .vs-scanner-panel {
        display: none;
        background: #0f172a;
        color: #ffffff;
        border-radius: 16px;
        padding: 1.15rem;
        text-align: center;
        scroll-margin-top: 84px;
    }
    .vs-scanner-panel.is-open {
        display: block;
    }
    .vs-scanner-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
        text-align: left;
    }
    .vs-scanner-title {
        font-size: 0.96rem;
        font-weight: 800;
        color: #ffffff;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .vs-live-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #10b981;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.25);
        flex-shrink: 0;
    }
    .vs-video-wrap {
        position: relative;
        width: 100%;
        max-width: 440px;
        margin: 0 auto;
        border-radius: 14px;
        overflow: hidden;
        background: #020617;
        aspect-ratio: 1 / 1;
        border: 1px solid rgba(255, 255, 255, 0.16);
    }
    @media (min-width: 641px) {
        .vs-video-wrap {
            aspect-ratio: 4 / 3;
        }
    }
    .vs-video-wrap video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .vs-scan-frame {
        position: absolute;
        inset: 18%;
        border: 2.5px solid #10b981;
        border-radius: 16px;
        box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.52);
        pointer-events: none;
    }
    .vs-scan-line {
        position: absolute;
        left: 6%;
        right: 6%;
        top: 10%;
        height: 2px;
        background: linear-gradient(90deg, transparent, #34d399, transparent);
        box-shadow: 0 0 8px #10b981;
        animation: vsScanMove 2.2s ease-in-out infinite;
    }
    @keyframes vsScanMove {
        0%, 100% { top: 10%; }
        50% { top: 88%; }
    }
    .vs-scan-status {
        margin-top: 0.85rem;
        font-size: 0.84rem;
        font-weight: 600;
        color: #e2e8f0;
        line-height: 1.45;
    }
    .vs-close-cam-btn {
        margin-top: 0.9rem;
        width: 100%;
        max-width: 440px;
        height: 46px;
        border-radius: 12px;
        border: 1px solid rgba(255, 255, 255, 0.25);
        background: #ffffff;
        color: #0f172a;
        font-size: 0.9rem;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        transition: background-color 0.18s ease;
    }
    .vs-close-cam-btn:hover {
        background: #f1f5f9;
    }

    /* Mode Fokus Kamera: Sembunyikan Seluruh Fitur Pengecekan Lainnya */
    .vs-is-camera-open .vs-other-features,
    .vs-is-camera-open ~ #vsLoadingBox,
    .vs-is-camera-open ~ #vsResultContainer {
        display: none !important;
    }

    /* Loading */
    .vs-loading {
        display: none;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        padding: 2rem 1rem;
        margin-top: 1.35rem;
        background: #ffffff;
        border: 1px dashed #cbd5e1;
        border-radius: 18px;
        font-weight: 700;
        color: #334155;
    }
    .vs-loading.is-active {
        display: flex;
    }
    .vs-spinner {
        width: 24px;
        height: 24px;
        border: 3px solid #e2e8f0;
        border-top-color: var(--pb-utama);
        border-radius: 50%;
        animation: vsSpin 0.75s linear infinite;
    }
    @keyframes vsSpin {
        to { transform: rotate(360deg); }
    }

    /* Kartu Sertifikat Keaslian Dokumen */
    .vs-result-wrap {
        margin-top: 1.5rem;
        scroll-margin-top: 84px;
    }
    .vs-cert-card {
        background: #ffffff;
        border: 1.5px solid #a7f3d0;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 16px 38px rgba(4, 120, 87, 0.08);
    }
    .vs-cert-card.is-invalid {
        border-color: #fecaca;
        box-shadow: 0 16px 38px rgba(185, 28, 28, 0.07);
    }
    .vs-cert-head {
        background: linear-gradient(135deg, #065f46 0%, #0f172a 100%);
        color: #ffffff;
        padding: 1.4rem 1.65rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }
    .vs-cert-card.is-invalid .vs-cert-head {
        background: linear-gradient(135deg, #991b1b 0%, #0f172a 100%);
    }
    .vs-seal-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 14px;
        border-radius: 999px;
        background: #ecfdf5;
        color: #047857;
        font-size: 0.82rem;
        font-weight: 800;
    }
    .vs-cert-card.is-invalid .vs-seal-badge {
        background: #fef2f2;
        color: #b91c1c;
    }
    .vs-cert-body {
        padding: 1.65rem;
    }
    @media (max-width: 640px) {
        .vs-cert-head,
        .vs-cert-body {
            padding: 1.15rem;
        }
    }
    .vs-cert-msg {
        margin: 0 0 1.25rem;
        padding: 0.85rem 1.05rem;
        border-radius: 12px;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
        font-size: 0.88rem;
        font-weight: 600;
        line-height: 1.55;
    }
    .vs-cert-card.is-invalid .vs-cert-msg {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }
    .vs-meta-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.9rem;
    }
    @media (max-width: 640px) {
        .vs-meta-grid {
            grid-template-columns: 1fr;
            gap: 0.7rem;
        }
    }
    .vs-meta-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.85rem 1rem;
    }
    .vs-meta-item.is-full {
        grid-column: 1 / -1;
    }
    .vs-meta-lbl {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #64748b;
        margin-bottom: 0.25rem;
    }
    .vs-meta-val {
        font-size: 0.94rem;
        font-weight: 800;
        color: #0f172a;
        word-break: break-word;
    }
</style>

<!-- Header Sub-Halaman -->
<section class="pb-subhero">
    <div class="pb-container">
        <div class="pb-subhero-inner">
            <nav class="pb-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>">Beranda</a>
                <span>/</span>
                <span>Cek Keaslian Surat</span>
            </nav>
            <h1>Verifikasi Keaslian Surat &amp; Dokumen</h1>
            <p>Validasi keabsahan surat resmi yang diterbitkan oleh Pemerintah <?= esc($desaLengkap) ?> melalui pemindaian QR atau kode surat.</p>
        </div>
    </div>
</section>

<!-- Tab Navigasi Cepat Layanan Publik -->
<div class="pb-container pb-service-tabs-wrap">
    <div class="pb-service-tabs" role="navigation" aria-label="Navigasi Layanan Publik">
        <a href="<?= site_url('cek-penduduk') ?>" class="pb-service-tab">
            <span>🪪</span>
            <span>Cek Identitas</span>
        </a>
        <a href="<?= site_url('cek-bansos') ?>" class="pb-service-tab">
            <span>🤝</span>
            <span>Cek Bansos</span>
        </a>
        <a href="<?= site_url('verifikasi-surat') ?>" class="pb-service-tab is-active">
            <span>🛡️</span>
            <span>Cek Keaslian Surat</span>
        </a>
    </div>
</div>

<section class="vs-section">
    <div class="pb-container">
        <div class="vs-card-box" id="vsCardBox">
            <!-- Panel Kamera Pemindai QR -->
            <div class="vs-scanner-panel" id="vsScannerPanel" tabindex="-1" aria-live="polite">
                <div class="vs-scanner-head">
                    <div class="vs-scanner-title">
                        <span class="vs-live-dot"></span>
                        <span>Pemindai QR Barcode Surat</span>
                    </div>
                    <span style="font-size:0.75rem;color:#94a3b8;font-weight:700;">Kamera Aktif</span>
                </div>

                <div class="vs-video-wrap">
                    <video id="vsQrVideo" playsinline muted></video>
                    <div class="vs-scan-frame">
                        <div class="vs-scan-line"></div>
                    </div>
                </div>

                <div class="vs-scan-status" id="vsScanStatus">
                    Arahkan kotak hijau tepat ke QR Barcode pada surat...
                </div>

                <button type="button" id="btnTutupKameraQr" class="vs-close-cam-btn">
                    <span>✖</span>
                    <span>Tutup Kamera</span>
                </button>
            </div>

            <!-- Seluruh Fitur Pengecekan Lainnya -->
            <div class="vs-other-features" id="vsOtherFeatures">
                <div class="vs-qr-actions">
                    <button type="button" id="btnToggleKameraQr" class="vs-qr-action-btn is-scan">
                        <span class="vs-qr-action-ico" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 7V5a2 2 0 0 1 2-2h2"></path>
                                <path d="M17 3h2a2 2 0 0 1 2 2v2"></path>
                                <path d="M21 17v2a2 2 0 0 1-2 2h-2"></path>
                                <path d="M7 21H5a2 2 0 0 1-2-2v-2"></path>
                                <rect x="7" y="7" width="10" height="10" rx="1"></rect>
                            </svg>
                        </span>
                        <span class="vs-qr-action-text">
                            <span>Scan QR</span>
                            <span class="vs-qr-action-sub">Pindai langsung via kamera</span>
                        </span>
                    </button>

                    <label for="inputFileQr" class="vs-qr-action-btn is-upload">
                        <span class="vs-qr-action-ico" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="17 8 12 3 7 8"></polyline>
                                <line x1="12" y1="3" x2="12" y2="15"></line>
                            </svg>
                        </span>
                        <span class="vs-qr-action-text">
                            <span>Upload QR</span>
                            <span class="vs-qr-action-sub">Pilih gambar/foto barcode</span>
                        </span>
                    </label>
                    <input type="file" id="inputFileQr" accept="image/*" style="display:none;">
                </div>

                <div class="vs-divider">atau masukkan kode secara manual</div>

                <form id="formVerifikasiSurat" method="post" action="<?= site_url('verifikasi-surat') ?>" autocomplete="off">
                    <?= csrf_field() ?>
                    <label for="inputKodeSurat" class="vs-form-label">
                        Kode Verifikasi QR atau Nomor Surat
                    </label>

                    <div class="vs-input-row">
                        <div class="vs-input-wrap">
                            <input
                                type="text"
                                id="inputKodeSurat"
                                name="kode"
                                class="vs-input"
                                placeholder="Ketik kode verifikasi atau nomor surat..."
                                value="<?= esc((string) ($kodeInput ?? '')) ?>"
                            >
                            <button type="button" id="btnClearKodeSurat" class="vs-clear-btn <?= ($kodeInput ?? '') !== '' ? 'is-visible' : '' ?>" aria-label="Hapus Kode">&times;</button>
                        </div>

                        <button type="submit" class="pb-btn pb-btn-utama vs-submit-btn">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <polyline points="9 12 11 14 15 10"></polyline>
                            </svg>
                            <span>Verifikasi Surat</span>
                        </button>
                    </div>

                    <div class="vs-hint">
                        <span>ℹ️</span>
                        <span>Gunakan tombol <strong>Scan QR</strong> untuk memindai barcode lewat kamera, <strong>Upload QR</strong> untuk membaca foto barcode, atau ketik kode surat di atas.</span>
                    </div>
                </form>
            </div>
        </div>

        <div class="vs-loading" id="vsLoadingBox" role="status" aria-live="polite">
            <div class="vs-spinner"></div>
            <span>Memvalidasi keaslian dokumen pada arsip sistem...</span>
        </div>

        <div class="vs-result-wrap" id="vsResultContainer">
            <?php if (is_array($hasilVerifikasi ?? null)): ?>
                <?php $v = $hasilVerifikasi; ?>
                <div class="vs-cert-card <?= empty($v['valid']) ? 'is-invalid' : '' ?>">
                    <div class="vs-cert-head">
                        <div>
                            <div style="font-size:0.76rem;font-weight:700;letter-spacing:0.05em;text-transform:uppercase;opacity:0.88;">
                                Hasil Pemeriksaan Keabsahan Dokumen
                            </div>
                            <h2 style="margin:4px 0 0;font-size:1.25rem;font-weight:800;">
                                <?= esc($v['jenis_surat']) ?>
                            </h2>
                        </div>
                        <span class="vs-seal-badge">
                            <?= ! empty($v['valid']) ? '✔ ' : '✖ ' ?><?= esc($v['status_label']) ?>
                        </span>
                    </div>

                    <div class="vs-cert-body">
                        <p class="vs-cert-msg"><?= esc($v['pesan']) ?></p>

                        <?php if (! empty($v['valid']) || ($v['nomor_surat'] ?? '-') !== '-'): ?>
                            <div class="vs-meta-grid">
                                <div class="vs-meta-item">
                                    <div class="vs-meta-lbl">Nomor Surat</div>
                                    <div class="vs-meta-val"><?= esc($v['nomor_surat']) ?></div>
                                </div>
                                <div class="vs-meta-item">
                                    <div class="vs-meta-lbl">Tanggal Diterbitkan</div>
                                    <div class="vs-meta-val"><?= esc($v['tanggal_surat']) ?></div>
                                </div>
                                <div class="vs-meta-item">
                                    <div class="vs-meta-lbl">Nama Pemohon</div>
                                    <div class="vs-meta-val"><?= esc($v['nama_pemohon']) ?></div>
                                </div>
                                <div class="vs-meta-item">
                                    <div class="vs-meta-lbl">NIK Pemohon</div>
                                    <div class="vs-meta-val" style="font-family:monospace;"><?= esc($v['nik_sensor']) ?></div>
                                </div>
                                <?php if (trim((string) ($v['keperluan'] ?? '')) !== ''): ?>
                                    <div class="vs-meta-item is-full">
                                        <div class="vs-meta-lbl">Keperluan</div>
                                        <div class="vs-meta-val"><?= esc($v['keperluan']) ?></div>
                                    </div>
                                <?php endif; ?>
                                <div class="vs-meta-item">
                                    <div class="vs-meta-lbl">Pejabat Penanda Tangan</div>
                                    <div class="vs-meta-val"><?= esc($v['penandatangan']) ?> (<?= esc($v['jabatan_ttd']) ?>)</div>
                                </div>
                                <div class="vs-meta-item">
                                    <div class="vs-meta-lbl">Instansi Penerbit</div>
                                    <div class="vs-meta-val"><?= esc($v['penerbit']) ?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
(function () {
    const cardBox    = document.getElementById('vsCardBox');
    const form       = document.getElementById('formVerifikasiSurat');
    const inputEl    = document.getElementById('inputKodeSurat');
    const clearBtn   = document.getElementById('btnClearKodeSurat');
    const loadingEl  = document.getElementById('vsLoadingBox');
    const resultEl   = document.getElementById('vsResultContainer');
    const btnCam     = document.getElementById('btnToggleKameraQr');
    const btnClose   = document.getElementById('btnTutupKameraQr');
    const panelScan  = document.getElementById('vsScannerPanel');
    const videoEl    = document.getElementById('vsQrVideo');
    const scanStatus = document.getElementById('vsScanStatus');
    const fileQrEl   = document.getElementById('inputFileQr');
    const endpoint   = <?= json_encode(site_url('verifikasi-surat')) ?>;

    if (!form || !inputEl || !cardBox) return;

    let mediaStream = null;
    let scanTimer   = null;
    let jsQrLoading = null;

    function escHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function arahkanLayarKeHasil() {
        if (!resultEl || resultEl.innerHTML.trim() === '') return;
        requestAnimationFrame(function () {
            const rect = resultEl.getBoundingClientRect();
            window.scrollTo({
                top: Math.max(0, window.pageYOffset + rect.top - 84),
                behavior: 'smooth'
            });
        });
    }

    function perbaruiTombolClear() {
        if (!clearBtn) return;
        clearBtn.classList.toggle('is-visible', inputEl.value.trim().length > 0);
    }

    function pastikanPemindaiQrTersedia() {
        if ('BarcodeDetector' in window) {
            return Promise.resolve('native');
        }
        if (window.jsQR) {
            return Promise.resolve('jsqr');
        }
        if (jsQrLoading) {
            return jsQrLoading;
        }
        jsQrLoading = new Promise(function (resolve, reject) {
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js';
            script.async = true;
            script.onload = function () {
                resolve(window.jsQR ? 'jsqr' : null);
            };
            script.onerror = function () {
                reject(new Error('Gagal memuat pembaca QR.'));
            };
            document.head.appendChild(script);
        });
        return jsQrLoading;
    }

    function bacaQrDariCanvas(canvas) {
        if (!window.jsQR) return '';
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        if (!ctx) return '';
        const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const code = window.jsQR(imgData.data, imgData.width, imgData.height, {
            inversionAttempts: 'dontInvert'
        });
        return code && code.data ? String(code.data).trim() : '';
    }

    function arahkanLayarKeKamera() {
        if (!panelScan) return;
        panelScan.focus({ preventScroll: true });
        requestAnimationFrame(function () {
            const rect = panelScan.getBoundingClientRect();
            const targetTop = Math.max(0, window.pageYOffset + rect.top - 78);
            window.scrollTo({
                top: targetTop,
                behavior: 'smooth'
            });
        });
    }

    function bukaTampilanKamera() {
        cardBox.classList.add('vs-is-camera-open');
        panelScan.classList.add('is-open');
        arahkanLayarKeKamera();
    }

    function tutupTampilanKamera() {
        if (scanTimer) {
            clearInterval(scanTimer);
            scanTimer = null;
        }
        if (mediaStream) {
            mediaStream.getTracks().forEach(function (t) {
                t.stop();
            });
            mediaStream = null;
        }
        if (videoEl) {
            videoEl.srcObject = null;
        }
        panelScan.classList.remove('is-open');
        cardBox.classList.remove('vs-is-camera-open');
    }

    function renderVerifikasi(res) {
        const v = (res && res.data) ? res.data : {
            valid: false,
            pesan: (res && res.pesan) ? res.pesan : 'Kode verifikasi surat tidak ditemukan.',
            jenis_surat: 'Dokumen Tidak Terdaftar',
            status_label: 'Dokumen Tidak Terdaftar',
            nomor_surat: '-'
        };

        const isValid = Boolean(v.valid);
        const keperluanHtml = (v.keperluan && String(v.keperluan).trim() !== '') ? `
            <div class="vs-meta-item is-full">
                <div class="vs-meta-lbl">Keperluan</div>
                <div class="vs-meta-val">${escHtml(v.keperluan)}</div>
            </div>
        ` : '';

        const gridHtml = (isValid || (v.nomor_surat && v.nomor_surat !== '-')) ? `
            <div class="vs-meta-grid">
                <div class="vs-meta-item">
                    <div class="vs-meta-lbl">Nomor Surat</div>
                    <div class="vs-meta-val">${escHtml(v.nomor_surat)}</div>
                </div>
                <div class="vs-meta-item">
                    <div class="vs-meta-lbl">Tanggal Diterbitkan</div>
                    <div class="vs-meta-val">${escHtml(v.tanggal_surat)}</div>
                </div>
                <div class="vs-meta-item">
                    <div class="vs-meta-lbl">Nama Pemohon</div>
                    <div class="vs-meta-val">${escHtml(v.nama_pemohon)}</div>
                </div>
                <div class="vs-meta-item">
                    <div class="vs-meta-lbl">NIK Pemohon</div>
                    <div class="vs-meta-val" style="font-family:monospace;">${escHtml(v.nik_sensor)}</div>
                </div>
                ${keperluanHtml}
                <div class="vs-meta-item">
                    <div class="vs-meta-lbl">Pejabat Penanda Tangan</div>
                    <div class="vs-meta-val">${escHtml(v.penandatangan)} (${escHtml(v.jabatan_ttd)})</div>
                </div>
                <div class="vs-meta-item">
                    <div class="vs-meta-lbl">Instansi Penerbit</div>
                    <div class="vs-meta-val">${escHtml(v.penerbit)}</div>
                </div>
            </div>
        ` : '';

        resultEl.innerHTML = `
            <div class="vs-cert-card ${isValid ? '' : 'is-invalid'}">
                <div class="vs-cert-head">
                    <div>
                        <div style="font-size:0.76rem;font-weight:700;letter-spacing:0.05em;text-transform:uppercase;opacity:0.88;">
                            Hasil Pemeriksaan Keabsahan Dokumen
                        </div>
                        <h2 style="margin:4px 0 0;font-size:1.25rem;font-weight:800;">${escHtml(v.jenis_surat)}</h2>
                    </div>
                    <span class="vs-seal-badge">${isValid ? '✔ ' : '✖ '}${escHtml(v.status_label)}</span>
                </div>
                <div class="vs-cert-body">
                    <p class="vs-cert-msg">${escHtml(v.pesan)}</p>
                    ${gridHtml}
                </div>
            </div>
        `;
        arahkanLayarKeHasil();
    }

    async function jalankanVerifikasi(kodeRaw) {
        const kode = (kodeRaw || inputEl.value).trim();
        if (!kode) {
            renderVerifikasi({ status: false, pesan: 'Masukkan kode verifikasi QR atau nomor surat terlebih dahulu.' });
            inputEl.focus();
            return;
        }

        loadingEl.classList.add('is-active');
        try {
            const resp = await fetch(endpoint + '?kode=' + encodeURIComponent(kode), {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const json = await resp.json();
            loadingEl.classList.remove('is-active');
            if (json && json.data && json.data.kode_verif) {
                inputEl.value = json.data.kode_verif;
                perbaruiTombolClear();
            }
            renderVerifikasi(json);
        } catch (err) {
            loadingEl.classList.remove('is-active');
            renderVerifikasi({ status: false, pesan: 'Gagal memeriksa dokumen. Periksa koneksi internet Anda.' });
        }
    }

    async function mulaiKameraQr() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('Peramban ini tidak mendukung akses kamera langsung. Silakan gunakan tombol "Upload QR" atau masukkan kode surat secara manual.');
            return;
        }

        bukaTampilanKamera();
        scanStatus.textContent = 'Mengaktifkan kamera perangkat...';

        try {
            const modeDetektor = await pastikanPemindaiQrTersedia();
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: { ideal: 'environment' }
                },
                audio: false
            });

            videoEl.srcObject = mediaStream;
            await videoEl.play();
            arahkanLayarKeKamera();
            scanStatus.textContent = 'Arahkan kotak hijau tepat ke QR Barcode pada surat...';

            const nativeDetector = (modeDetektor === 'native')
                ? new window.BarcodeDetector({ formats: ['qr_code'] })
                : null;
            const canvasScan = document.createElement('canvas');

            scanTimer = setInterval(async function () {
                if (videoEl.readyState !== videoEl.HAVE_ENOUGH_DATA) return;
                try {
                    let hasilQr = '';
                    if (nativeDetector) {
                        const barcodes = await nativeDetector.detect(videoEl);
                        if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
                            hasilQr = barcodes[0].rawValue.trim();
                        }
                    } else if (window.jsQR && videoEl.videoWidth > 0 && videoEl.videoHeight > 0) {
                        canvasScan.width = videoEl.videoWidth;
                        canvasScan.height = videoEl.videoHeight;
                        const ctx = canvasScan.getContext('2d', { willReadFrequently: true });
                        ctx.drawImage(videoEl, 0, 0, canvasScan.width, canvasScan.height);
                        hasilQr = bacaQrDariCanvas(canvasScan);
                    }

                    if (hasilQr !== '') {
                        tutupTampilanKamera();
                        inputEl.value = hasilQr;
                        perbaruiTombolClear();
                        jalankanVerifikasi(hasilQr);
                    }
                } catch (e) {
                    // Lanjutkan pemindaian pada frame berikutnya
                }
            }, 320);
        } catch (err) {
            tutupTampilanKamera();
            alert('Izin kamera ditolak atau kamera tidak tersedia pada perangkat ini.');
        }
    }

    if (btnCam) {
        btnCam.addEventListener('click', function () {
            mulaiKameraQr();
        });
    }

    if (btnClose) {
        btnClose.addEventListener('click', function () {
            tutupTampilanKamera();
        });
    }

    if (fileQrEl) {
        fileQrEl.addEventListener('change', async function () {
            const file = fileQrEl.files && fileQrEl.files[0];
            if (!file) return;

            loadingEl.classList.add('is-active');
            try {
                const modeDetektor = await pastikanPemindaiQrTersedia();
                const bitmap = await createImageBitmap(file);
                let hasilQr = '';

                if (modeDetektor === 'native') {
                    const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                    const barcodes = await detector.detect(bitmap);
                    if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
                        hasilQr = barcodes[0].rawValue.trim();
                    }
                } else if (window.jsQR) {
                    const canvasImg = document.createElement('canvas');
                    canvasImg.width = bitmap.width;
                    canvasImg.height = bitmap.height;
                    const ctx = canvasImg.getContext('2d', { willReadFrequently: true });
                    ctx.drawImage(bitmap, 0, 0);
                    hasilQr = bacaQrDariCanvas(canvasImg);
                }

                fileQrEl.value = '';
                loadingEl.classList.remove('is-active');

                if (hasilQr !== '') {
                    inputEl.value = hasilQr;
                    perbaruiTombolClear();
                    jalankanVerifikasi(hasilQr);
                } else {
                    renderVerifikasi({
                        status: false,
                        pesan: 'QR Barcode tidak terbaca pada gambar tersebut. Pastikan gambar jelas dan tidak terpotong.'
                    });
                }
            } catch (e) {
                fileQrEl.value = '';
                loadingEl.classList.remove('is-active');
                renderVerifikasi({
                    status: false,
                    pesan: 'Gagal memproses gambar QR. Silakan masukkan kode verifikasi secara manual.'
                });
            }
        });
    }

    inputEl.addEventListener('input', perbaruiTombolClear);

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            inputEl.value = '';
            perbaruiTombolClear();
            resultEl.innerHTML = '';
            inputEl.focus();
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        jalankanVerifikasi(inputEl.value);
    });

    if (resultEl && resultEl.innerHTML.trim() !== '') {
        arahkanLayarKeHasil();
    }
})();
</script>

<?= view('publik/_footer') ?>
