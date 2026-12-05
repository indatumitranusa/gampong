<?= view('publik/_header') ?>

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
                    <span class="vs-scanner-badge">Kamera Aktif</span>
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
                    <input type="file" id="inputFileQr" class="vs-file-input" accept="image/*">
                </div>

                <div class="vs-divider">atau masukkan kode secara manual</div>

                <form
                    id="formVerifikasiSurat"
                    method="post"
                    action="<?= site_url('verifikasi-surat') ?>"
                    data-endpoint="<?= esc(site_url('verifikasi-surat')) ?>"
                    autocomplete="off"
                >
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

        <div class="vs-result-wrap" id="vsResultContainer" tabindex="-1"><?php if (is_array($hasilVerifikasi ?? null)): ?>
                <?php $v = $hasilVerifikasi; ?>
                <div class="vs-cert-card <?= empty($v['valid']) ? 'is-invalid' : '' ?>">
                    <div class="vs-cert-head">
                        <div>
                            <div class="vs-cert-kicker">Hasil Pemeriksaan Keabsahan Dokumen</div>
                            <h2 class="vs-cert-title"><?= esc($v['jenis_surat']) ?></h2>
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
                                    <div class="vs-meta-val is-mono"><?= esc($v['nik_sensor']) ?></div>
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
            <?php endif; ?></div>
    </div>
</section>

<?= view('publik/_footer') ?>
