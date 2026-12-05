<?= view('publik/_header') ?>

<!-- Header Sub-Halaman -->
<section class="pb-subhero">
    <div class="pb-container">
        <div class="pb-subhero-inner">
            <nav class="pb-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>">Beranda</a>
                <span>/</span>
                <span>Cek Identitas Penduduk</span>
            </nav>
            <h1>Cek Identitas Kependudukan</h1>
            <p>Masukkan 16 digit NIK atau Nomor Kartu Keluarga (KK) untuk memeriksa status keterdaftaran kependudukan secara otomatis di <?= esc($desaLengkap) ?>.</p>
        </div>
    </div>
</section>

<!-- Tab Navigasi Cepat Layanan Publik -->
<div class="pb-container pb-service-tabs-wrap">
    <div class="pb-service-tabs" role="navigation" aria-label="Navigasi Layanan Publik">
        <a href="<?= site_url('cek-penduduk') ?>" class="pb-service-tab is-active">
            <span>🪪</span>
            <span>Cek Identitas</span>
        </a>
        <a href="<?= site_url('cek-bansos') ?>" class="pb-service-tab">
            <span>🤝</span>
            <span>Cek Bansos</span>
        </a>
        <a href="<?= site_url('verifikasi-surat') ?>" class="pb-service-tab">
            <span>🛡️</span>
            <span>Cek Keaslian Surat</span>
        </a>
    </div>
</div>

<section class="ci-section">
    <div class="pb-container">
        <div class="ci-card-box">
            <form
                id="formCekIdentitas"
                method="post"
                action="<?= site_url('cek-penduduk') ?>"
                data-desa="<?= esc($desaLengkap) ?>"
                data-endpoint="<?= esc(site_url('cek-penduduk')) ?>"
                autocomplete="off"
            >
                <?= csrf_field() ?>
                <div class="ci-search-label">
                    <label for="inputNomorIdentitas">Nomor Induk Kependudukan (NIK) atau Nomor KK</label>
                    <span class="ci-digit-counter <?= strlen((string) ($inputNomor ?? '')) === 16 ? 'is-ready' : '' ?>" id="ciDigitCounter">
                        <?= strlen((string) ($inputNomor ?? '')) ?> / 16 Digit
                    </span>
                </div>

                <div class="ci-input-group">
                    <div class="ci-input-wrap">
                        <span class="ci-input-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                <circle cx="8" cy="12" r="2.2"></circle>
                                <path d="M14 10h4"></path>
                                <path d="M14 14h4"></path>
                            </svg>
                        </span>
                        <input
                            type="text"
                            id="inputNomorIdentitas"
                            name="nomor"
                            class="ci-input"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="16"
                            placeholder="Ketik 16 digit NIK atau Nomor KK..."
                            value="<?= esc((string) ($inputNomor ?? '')) ?>"
                            autofocus
                        >
                        <button type="button" id="btnClearIdentitas" class="ci-clear-btn <?= ($inputNomor ?? '') !== '' ? 'is-visible' : '' ?>" aria-label="Hapus Input">&times;</button>
                    </div>

                    <button type="submit" class="pb-btn pb-btn-utama ci-submit-btn">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <span>Periksa Data</span>
                    </button>
                </div>

                <div class="ci-privacy-note">
                    <span>🔒</span>
                    <span>Pencarian berjalan otomatis saat 16 digit terisi. NIK dan Nomor KK ditampilkan dalam format tersensor demi perlindungan privasi warga.</span>
                </div>
            </form>
        </div>

        <!-- Indikator Loading Otomatis -->
        <div class="ci-loading" id="ciLoadingBox" role="status" aria-live="polite">
            <div class="ci-spinner"></div>
            <span>Memeriksa data kependudukan secara otomatis...</span>
        </div>

        <!-- Kontainer Hasil Pencarian -->
        <div class="ci-result-wrap" id="ciResultContainer" tabindex="-1"><?php if (is_array($hasilCari ?? null)): ?>
                <?php if (! empty($hasilCari['ditemukan']) && ($hasilCari['tipe'] ?? '') === 'NIK' && is_array($hasilCari['profil'] ?? null)): ?>
                    <?php $p = $hasilCari['profil']; ?>
                    <div class="ci-id-card">
                        <div class="ci-id-card-banner">
                            <div>
                                <div class="ci-id-chip">🪪 HASIL VERIFIKASI IDENTITAS (NIK)</div>
                                <div class="ci-banner-sub">Pemerintah <?= esc($desaLengkap) ?></div>
                            </div>
                            <span class="ci-status-pill <?= ($p['status_dasar'] ?? 'HIDUP') !== 'HIDUP' ? 'is-warn' : '' ?>">
                                <?= ($p['status_dasar'] ?? 'HIDUP') === 'HIDUP' ? '✔ ' : 'ℹ ' ?><?= esc($p['status_label']) ?>
                            </span>
                        </div>

                        <div class="ci-id-main">
                            <div class="ci-person-hero">
                                <div class="ci-avatar"><?= esc(mb_substr($p['nama_lengkap'], 0, 1)) ?></div>
                                <div class="ci-person-main">
                                    <div class="ci-name-row">
                                        <h2 class="ci-person-name"><?= esc($p['nama_lengkap']) ?></h2>
                                        <?php if (! empty($p['is_kpm'])): ?>
                                            <span class="ci-kpm-badge" title="Terdaftar sebagai Keluarga Penerima Manfaat (Bansos)">★ KPM</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ci-masked-row">
                                        <span class="ci-masked-badge"><span class="ci-masked-key">NIK:</span> <?= esc($p['nik_sensor']) ?></span>
                                        <span class="ci-masked-badge"><span class="ci-masked-key">KK:</span> <?= esc($p['kk_sensor']) ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="ci-detail-grid">
                                <div class="ci-detail-item">
                                    <div class="ci-detail-lbl">Jenis Kelamin</div>
                                    <div class="ci-detail-val"><?= esc($p['jenis_kelamin']) ?></div>
                                </div>
                                <div class="ci-detail-item">
                                    <div class="ci-detail-lbl">Tempat, Tanggal Lahir</div>
                                    <div class="ci-detail-val"><?= esc($p['ttl']) ?></div>
                                </div>
                                <div class="ci-detail-item">
                                    <div class="ci-detail-lbl">Status Hubungan Keluarga</div>
                                    <div class="ci-detail-val"><?= esc($p['hubungan_keluarga']) ?></div>
                                </div>
                                <div class="ci-detail-item">
                                    <div class="ci-detail-lbl">Status Perkawinan</div>
                                    <div class="ci-detail-val"><?= esc($p['status_perkawinan']) ?></div>
                                </div>
                                <div class="ci-detail-item">
                                    <div class="ci-detail-lbl">Pekerjaan</div>
                                    <div class="ci-detail-val"><?= esc($p['pekerjaan']) ?></div>
                                </div>
                                <div class="ci-detail-item">
                                    <div class="ci-detail-lbl">Wilayah / Alamat</div>
                                    <div class="ci-detail-val"><?= esc($p['alamat_lengkap']) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php elseif (! empty($hasilCari['ditemukan']) && ($hasilCari['tipe'] ?? '') === 'KK' && is_array($hasilCari['keluarga'] ?? null)): ?>
                    <?php $kk = $hasilCari['keluarga']; ?>
                    <div class="ci-id-card">
                        <div class="ci-id-card-banner">
                            <div>
                                <div class="ci-id-chip">👨‍👩‍👧‍👦 HASIL VERIFIKASI KARTU KELUARGA (KK)</div>
                                <div class="ci-banner-sub">KK: <strong><?= esc($kk['kk_sensor']) ?></strong></div>
                            </div>
                            <span class="ci-status-pill">✔ <?= (int) $kk['jumlah_anggota'] ?> Anggota Aktif</span>
                        </div>

                        <div class="ci-id-main">
                            <div class="ci-detail-grid">
                                <div class="ci-detail-item">
                                    <div class="ci-detail-lbl">Kepala Keluarga</div>
                                    <div class="ci-detail-val"><?= esc($kk['kepala_keluarga']) ?></div>
                                </div>
                                <div class="ci-detail-item">
                                    <div class="ci-detail-lbl">Nomor Kartu Keluarga</div>
                                    <div class="ci-detail-val is-mono"><?= esc($kk['kk_sensor']) ?></div>
                                </div>
                                <div class="ci-detail-item">
                                    <div class="ci-detail-lbl">Alamat / Dusun</div>
                                    <div class="ci-detail-val"><?= esc($kk['alamat_lengkap']) ?></div>
                                </div>
                            </div>

                            <div class="ci-family-grid">
                                <?php foreach ($kk['anggota'] as $idx => $ag): ?>
                                    <div class="ci-member-card">
                                        <div class="ci-member-top">
                                            <div class="ci-member-name">
                                                <span><?= ($idx + 1) ?>. <?= esc($ag['nama_lengkap']) ?></span>
                                                <?php if (! empty($ag['is_kpm'])): ?>
                                                    <span class="ci-kpm-badge is-sm" title="Terdaftar sebagai Keluarga Penerima Manfaat (Bansos)">★ KPM</span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="ci-member-role"><?= esc($ag['hubungan_keluarga']) ?></span>
                                        </div>
                                        <div class="ci-masked-badge is-fit"><span class="ci-masked-key">NIK:</span> <?= esc($ag['nik_sensor']) ?></div>
                                        <div class="ci-member-meta">
                                            <span>👤 <?= esc($ag['jenis_kelamin']) ?></span>
                                            <span>📅 <?= esc($ag['tanggal_lahir']) ?></span>
                                            <span>💼 <?= esc($ag['pekerjaan']) ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="ci-empty-box">
                        <div class="ci-empty-icon">⚠️</div>
                        <div>
                            <div class="ci-empty-title">Data Tidak Ditemukan</div>
                            <div class="ci-empty-desc"><?= esc((string) ($hasilCari['pesan'] ?? 'Data tidak ditemukan.')) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?></div>
    </div>
</section>

<?= view('publik/_footer') ?>
