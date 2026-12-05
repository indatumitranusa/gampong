<?= view('publik/_header') ?>

<style>
    .ci-section {
        padding: 2rem 0 3.75rem;
    }
    .ci-card-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 1.65rem;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.05);
    }
    @media (max-width: 640px) {
        .ci-card-box {
            padding: 1.15rem;
            border-radius: 16px;
        }
    }
    .ci-search-label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        font-size: 0.9rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 0.6rem;
    }
    .ci-digit-counter {
        font-size: 0.78rem;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
        transition: all 0.2s ease;
    }
    .ci-digit-counter.is-ready {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .ci-input-group {
        display: flex;
        align-items: stretch;
        gap: 0.65rem;
    }
    @media (max-width: 640px) {
        .ci-input-group {
            flex-direction: column;
        }
    }
    .ci-input-wrap {
        position: relative;
        flex: 1;
        display: flex;
        align-items: center;
    }
    .ci-input-icon {
        position: absolute;
        left: 15px;
        color: #64748b;
        pointer-events: none;
        display: flex;
    }
    .ci-input {
        width: 100%;
        height: 52px;
        padding: 0 44px 0 46px;
        border: 1.5px solid #cbd5e1;
        border-radius: 13px;
        font-size: 1.08rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        color: #0f172a;
        background: #f8fafc;
        transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
    }
    .ci-input:focus {
        outline: none;
        background: #ffffff;
        border-color: var(--pb-utama);
        box-shadow: 0 0 0 4px rgba(var(--pb-utama-rgb), 0.14);
    }
    .ci-clear-btn {
        position: absolute;
        right: 12px;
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
    .ci-clear-btn.is-visible {
        display: inline-flex;
    }
    .ci-submit-btn {
        height: 52px;
        padding: 0 1.5rem;
        border-radius: 13px;
        font-size: 0.92rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        white-space: nowrap;
    }
    .ci-privacy-note {
        margin-top: 0.8rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.8rem;
        color: #64748b;
    }

    /* Indikator Memuat Otomatis */
    .ci-loading {
        display: none;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        padding: 2rem 1rem;
        margin-top: 1.35rem;
        background: #ffffff;
        border: 1px dashed #cbd5e1;
        border-radius: 18px;
        color: #334155;
        font-weight: 700;
        font-size: 0.92rem;
    }
    .ci-loading.is-active {
        display: flex;
    }
    .ci-spinner {
        width: 24px;
        height: 24px;
        border: 3px solid #e2e8f0;
        border-top-color: var(--pb-utama);
        border-radius: 50%;
        animation: ciSpin 0.75s linear infinite;
    }
    @keyframes ciSpin {
        to { transform: rotate(360deg); }
    }

    /* Kartu Digital Hasil Verifikasi Identitas */
    .ci-result-wrap {
        margin-top: 1.5rem;
        scroll-margin-top: 84px;
    }
    .ci-id-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 16px 38px rgba(15, 23, 42, 0.08);
    }
    .ci-id-card-banner {
        background: linear-gradient(135deg, var(--pb-utama) 0%, #0f172a 100%);
        color: #ffffff;
        padding: 1.35rem 1.65rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }
    .ci-id-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.28);
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .ci-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 800;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .ci-status-pill.is-warn {
        background: #fef2f2;
        color: #b91c1c;
        border-color: #fecaca;
    }
    .ci-id-main {
        padding: 1.65rem;
    }
    @media (max-width: 640px) {
        .ci-id-card-banner,
        .ci-id-main {
            padding: 1.15rem;
        }
    }
    .ci-person-hero {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 1.1rem;
        padding-bottom: 1.25rem;
        margin-bottom: 1.25rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .ci-avatar {
        width: 62px;
        height: 62px;
        border-radius: 16px;
        background: rgba(var(--pb-utama-rgb), 0.12);
        color: var(--pb-utama);
        border: 1px solid rgba(var(--pb-utama-rgb), 0.25);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        font-weight: 800;
        flex-shrink: 0;
    }
    .ci-name-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.55rem;
    }
    .ci-person-name {
        margin: 0;
        font-size: clamp(1.18rem, 2.3vw, 1.48rem);
        font-weight: 800;
        color: #0f172a;
    }
    /* Badge KPM di Samping Nama */
    .ci-kpm-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 999px;
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        color: #92400e;
        border: 1px solid #f59e0b;
        font-size: 0.74rem;
        font-weight: 900;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        box-shadow: 0 2px 6px rgba(245, 158, 11, 0.18);
        vertical-align: middle;
    }
    .ci-kpm-badge.is-sm {
        padding: 2px 8px;
        font-size: 0.68rem;
    }
    .ci-masked-row {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 0.45rem;
    }
    .ci-masked-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 11px;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.84rem;
        font-weight: 700;
        color: #1e293b;
    }
    .ci-detail-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.95rem;
    }
    @media (max-width: 900px) {
        .ci-detail-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 540px) {
        .ci-detail-grid {
            grid-template-columns: 1fr;
            gap: 0.7rem;
        }
    }
    .ci-detail-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.82rem 1rem;
    }
    .ci-detail-lbl {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #64748b;
        margin-bottom: 0.25rem;
    }
    .ci-detail-val {
        font-size: 0.93rem;
        font-weight: 700;
        color: #0f172a;
        word-break: break-word;
    }

    /* Daftar Anggota Keluarga (Mode Pencarian Nomor KK) */
    .ci-family-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.95rem;
        margin-top: 1.15rem;
    }
    @media (max-width: 767.98px) {
        .ci-family-grid {
            grid-template-columns: 1fr;
        }
    }
    .ci-member-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1rem 1.1rem;
        display: flex;
        flex-direction: column;
        gap: 0.55rem;
    }
    .ci-member-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .ci-member-name {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.98rem;
        font-weight: 800;
        color: #0f172a;
    }
    .ci-member-role {
        font-size: 0.72rem;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 999px;
        background: rgba(var(--pb-utama-rgb), 0.12);
        color: var(--pb-utama);
        white-space: nowrap;
    }
    .ci-member-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem 0.9rem;
        font-size: 0.81rem;
        color: #475569;
    }

    /* Alert Tidak Ditemukan */
    .ci-empty-box {
        background: #ffffff;
        border: 1px solid #fecaca;
        border-left: 5px solid #dc2626;
        border-radius: 16px;
        padding: 1.35rem 1.5rem;
        display: flex;
        align-items: flex-start;
        gap: 0.9rem;
        box-shadow: 0 8px 24px rgba(220, 38, 38, 0.06);
    }
</style>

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
            <form id="formCekIdentitas" method="post" action="<?= site_url('cek-penduduk') ?>" autocomplete="off">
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
        <div class="ci-result-wrap" id="ciResultContainer" tabindex="-1">
            <?php if (is_array($hasilCari ?? null)): ?>
                <?php if (! empty($hasilCari['ditemukan']) && ($hasilCari['tipe'] ?? '') === 'NIK' && is_array($hasilCari['profil'] ?? null)): ?>
                    <?php $p = $hasilCari['profil']; ?>
                    <div class="ci-id-card">
                        <div class="ci-id-card-banner">
                            <div>
                                <div class="ci-id-chip">🪪 HASIL VERIFIKASI IDENTITAS (NIK)</div>
                                <div style="font-size:0.82rem;opacity:0.9;margin-top:4px;">Pemerintah <?= esc($desaLengkap) ?></div>
                            </div>
                            <span class="ci-status-pill <?= ($p['status_dasar'] ?? 'HIDUP') !== 'HIDUP' ? 'is-warn' : '' ?>">
                                <?= ($p['status_dasar'] ?? 'HIDUP') === 'HIDUP' ? '✔ ' : 'ℹ ' ?><?= esc($p['status_label']) ?>
                            </span>
                        </div>

                        <div class="ci-id-main">
                            <div class="ci-person-hero">
                                <div class="ci-avatar"><?= esc(mb_substr($p['nama_lengkap'], 0, 1)) ?></div>
                                <div style="min-width:0;flex:1;">
                                    <div class="ci-name-row">
                                        <h2 class="ci-person-name"><?= esc($p['nama_lengkap']) ?></h2>
                                        <?php if (! empty($p['is_kpm'])): ?>
                                            <span class="ci-kpm-badge" title="Terdaftar sebagai Keluarga Penerima Manfaat (Bansos)">★ KPM</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ci-masked-row">
                                        <span class="ci-masked-badge">NIK: <?= esc($p['nik_sensor']) ?></span>
                                        <span class="ci-masked-badge">No. KK: <?= esc($p['kk_sensor']) ?></span>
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
                                <div style="font-size:0.82rem;opacity:0.9;margin-top:4px;">Nomor KK: <strong><?= esc($kk['kk_sensor']) ?></strong></div>
                            </div>
                            <span class="ci-status-pill">✔ <?= (int) $kk['jumlah_anggota'] ?> Anggota Aktif</span>
                        </div>

                        <div class="ci-id-main">
                            <div class="ci-detail-grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
                                <div class="ci-detail-item">
                                    <div class="ci-detail-lbl">Kepala Keluarga</div>
                                    <div class="ci-detail-val"><?= esc($kk['kepala_keluarga']) ?></div>
                                </div>
                                <div class="ci-detail-item">
                                    <div class="ci-detail-lbl">Nomor Kartu Keluarga</div>
                                    <div class="ci-detail-val" style="font-family:monospace;"><?= esc($kk['kk_sensor']) ?></div>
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
                                        <div class="ci-masked-badge" style="width:fit-content;">NIK: <?= esc($ag['nik_sensor']) ?></div>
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
                        <div style="font-size:1.45rem;line-height:1;">⚠️</div>
                        <div>
                            <div style="font-weight:800;font-size:0.98rem;color:#991b1b;margin-bottom:3px;">Data Tidak Ditemukan</div>
                            <div style="font-size:0.86rem;color:#7f1d1d;line-height:1.55;"><?= esc((string) ($hasilCari['pesan'] ?? 'Data tidak ditemukan.')) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
(function () {
    const form       = document.getElementById('formCekIdentitas');
    const inputEl    = document.getElementById('inputNomorIdentitas');
    const counterEl  = document.getElementById('ciDigitCounter');
    const clearBtn   = document.getElementById('btnClearIdentitas');
    const loadingEl  = document.getElementById('ciLoadingBox');
    const resultEl   = document.getElementById('ciResultContainer');
    const desaNama   = <?= json_encode($desaLengkap) ?>;
    const endpoint   = <?= json_encode(site_url('cek-penduduk')) ?>;

    if (!form || !inputEl) return;

    let nomorTerakhirDicek = inputEl.value.replace(/\D/g, '').length === 16 ? inputEl.value.replace(/\D/g, '') : '';
    let controllerAbort    = null;

    function escHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function arahkanLayarKeHasil() {
        if (!resultEl || resultEl.innerHTML.trim() === '') return;
        if (document.activeElement === inputEl) {
            inputEl.blur();
        }
        requestAnimationFrame(function () {
            const rect = resultEl.getBoundingClientRect();
            const targetTop = Math.max(0, window.pageYOffset + rect.top - 84);
            window.scrollTo({
                top: targetTop,
                behavior: 'smooth'
            });
        });
    }

    function perbaruiCounter() {
        const bersih = inputEl.value.replace(/\D/g, '').slice(0, 16);
        if (inputEl.value !== bersih) {
            inputEl.value = bersih;
        }
        counterEl.textContent = bersih.length + ' / 16 Digit';
        counterEl.classList.toggle('is-ready', bersih.length === 16);
        clearBtn.classList.toggle('is-visible', bersih.length > 0);
        return bersih;
    }

    function renderHasil(res) {
        if (!res || !res.status || !res.data || !res.data.ditemukan) {
            const pesan = (res && res.pesan) ? res.pesan : 'Data tidak ditemukan dalam database kependudukan.';
            resultEl.innerHTML = `
                <div class="ci-empty-box">
                    <div style="font-size:1.45rem;line-height:1;">⚠️</div>
                    <div>
                        <div style="font-weight:800;font-size:0.98rem;color:#991b1b;margin-bottom:3px;">Data Tidak Ditemukan</div>
                        <div style="font-size:0.86rem;color:#7f1d1d;line-height:1.55;">${escHtml(pesan)}</div>
                    </div>
                </div>
            `;
            arahkanLayarKeHasil();
            return;
        }

        const data = res.data;
        if (data.tipe === 'NIK' && data.profil) {
            const p = data.profil;
            const inisial  = (p.nama_lengkap || 'W').charAt(0).toUpperCase();
            const isWarn   = (p.status_dasar || 'HIDUP') !== 'HIDUP';
            const kpmBadge = p.is_kpm
                ? `<span class="ci-kpm-badge" title="Terdaftar sebagai Keluarga Penerima Manfaat (Bansos)">★ KPM</span>`
                : '';

            resultEl.innerHTML = `
                <div class="ci-id-card">
                    <div class="ci-id-card-banner">
                        <div>
                            <div class="ci-id-chip">🪪 HASIL VERIFIKASI IDENTITAS (NIK)</div>
                            <div style="font-size:0.82rem;opacity:0.9;margin-top:4px;">Pemerintah ${escHtml(desaNama)}</div>
                        </div>
                        <span class="ci-status-pill ${isWarn ? 'is-warn' : ''}">
                            ${isWarn ? 'ℹ ' : '✔ '}${escHtml(p.status_label)}
                        </span>
                    </div>
                    <div class="ci-id-main">
                        <div class="ci-person-hero">
                            <div class="ci-avatar">${escHtml(inisial)}</div>
                            <div style="min-width:0;flex:1;">
                                <div class="ci-name-row">
                                    <h2 class="ci-person-name">${escHtml(p.nama_lengkap)}</h2>
                                    ${kpmBadge}
                                </div>
                                <div class="ci-masked-row">
                                    <span class="ci-masked-badge">NIK: ${escHtml(p.nik_sensor)}</span>
                                    <span class="ci-masked-badge">No. KK: ${escHtml(p.kk_sensor)}</span>
                                </div>
                            </div>
                        </div>
                        <div class="ci-detail-grid">
                            <div class="ci-detail-item">
                                <div class="ci-detail-lbl">Jenis Kelamin</div>
                                <div class="ci-detail-val">${escHtml(p.jenis_kelamin)}</div>
                            </div>
                            <div class="ci-detail-item">
                                <div class="ci-detail-lbl">Tempat, Tanggal Lahir</div>
                                <div class="ci-detail-val">${escHtml(p.ttl)}</div>
                            </div>
                            <div class="ci-detail-item">
                                <div class="ci-detail-lbl">Status Hubungan Keluarga</div>
                                <div class="ci-detail-val">${escHtml(p.hubungan_keluarga)}</div>
                            </div>
                            <div class="ci-detail-item">
                                <div class="ci-detail-lbl">Status Perkawinan</div>
                                <div class="ci-detail-val">${escHtml(p.status_perkawinan)}</div>
                            </div>
                            <div class="ci-detail-item">
                                <div class="ci-detail-lbl">Pekerjaan</div>
                                <div class="ci-detail-val">${escHtml(p.pekerjaan)}</div>
                            </div>
                            <div class="ci-detail-item">
                                <div class="ci-detail-lbl">Wilayah / Alamat</div>
                                <div class="ci-detail-val">${escHtml(p.alamat_lengkap)}</div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            arahkanLayarKeHasil();
            return;
        }

        if (data.tipe === 'KK' && data.keluarga) {
            const kk = data.keluarga;
            const anggotaHtml = (kk.anggota || []).map(function (ag, idx) {
                const kpmBadge = ag.is_kpm
                    ? `<span class="ci-kpm-badge is-sm" title="Terdaftar sebagai Keluarga Penerima Manfaat (Bansos)">★ KPM</span>`
                    : '';

                return `
                    <div class="ci-member-card">
                        <div class="ci-member-top">
                            <div class="ci-member-name">
                                <span>${idx + 1}. ${escHtml(ag.nama_lengkap)}</span>
                                ${kpmBadge}
                            </div>
                            <span class="ci-member-role">${escHtml(ag.hubungan_keluarga)}</span>
                        </div>
                        <div class="ci-masked-badge" style="width:fit-content;">NIK: ${escHtml(ag.nik_sensor)}</div>
                        <div class="ci-member-meta">
                            <span>👤 ${escHtml(ag.jenis_kelamin)}</span>
                            <span>📅 ${escHtml(ag.tanggal_lahir)}</span>
                            <span>💼 ${escHtml(ag.pekerjaan)}</span>
                        </div>
                    </div>
                `;
            }).join('');

            resultEl.innerHTML = `
                <div class="ci-id-card">
                    <div class="ci-id-card-banner">
                        <div>
                            <div class="ci-id-chip">👨‍👩‍👧‍👦 HASIL VERIFIKASI KARTU KELUARGA (KK)</div>
                            <div style="font-size:0.82rem;opacity:0.9;margin-top:4px;">Nomor KK: <strong>${escHtml(kk.kk_sensor)}</strong></div>
                        </div>
                        <span class="ci-status-pill">✔ ${Number(kk.jumlah_anggota || 0)} Anggota Aktif</span>
                    </div>
                    <div class="ci-id-main">
                        <div class="ci-detail-grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
                            <div class="ci-detail-item">
                                <div class="ci-detail-lbl">Kepala Keluarga</div>
                                <div class="ci-detail-val">${escHtml(kk.kepala_keluarga)}</div>
                            </div>
                            <div class="ci-detail-item">
                                <div class="ci-detail-lbl">Nomor Kartu Keluarga</div>
                                <div class="ci-detail-val" style="font-family:monospace;">${escHtml(kk.kk_sensor)}</div>
                            </div>
                            <div class="ci-detail-item">
                                <div class="ci-detail-lbl">Alamat / Dusun</div>
                                <div class="ci-detail-val">${escHtml(kk.alamat_lengkap)}</div>
                            </div>
                        </div>
                        <div class="ci-family-grid">${anggotaHtml}</div>
                    </div>
                </div>
            `;
            arahkanLayarKeHasil();
        }
    }

    async function jalankanPencarianOtomatis(nomor16, paksa) {
        if (nomor16.length !== 16) return;
        if (!paksa && nomor16 === nomorTerakhirDicek) return;

        nomorTerakhirDicek = nomor16;
        if (controllerAbort) {
            controllerAbort.abort();
        }
        controllerAbort = new AbortController();

        loadingEl.classList.add('is-active');

        try {
            const urlCari = endpoint + '?nomor=' + encodeURIComponent(nomor16);
            const resp = await fetch(urlCari, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: controllerAbort.signal
            });
            const json = await resp.json();
            loadingEl.classList.remove('is-active');
            renderHasil(json);
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            loadingEl.classList.remove('is-active');
            renderHasil({
                status: false,
                pesan: 'Terjadi gangguan koneksi saat memeriksa data. Silakan coba kembali.'
            });
        }
    }

    inputEl.addEventListener('input', function () {
        const bersih = perbaruiCounter();
        if (bersih.length === 16) {
            jalankanPencarianOtomatis(bersih, false);
        } else if (bersih.length === 0) {
            nomorTerakhirDicek = '';
            resultEl.innerHTML = '';
        }
    });

    clearBtn.addEventListener('click', function () {
        inputEl.value = '';
        nomorTerakhirDicek = '';
        perbaruiCounter();
        resultEl.innerHTML = '';
        inputEl.focus();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const bersih = perbaruiCounter();
        if (bersih.length !== 16) {
            renderHasil({
                status: false,
                pesan: 'Masukkan tepat 16 digit NIK atau Nomor KK terlebih dahulu.'
            });
            inputEl.focus();
            return;
        }
        jalankanPencarianOtomatis(bersih, true);
    });

    // Jika halaman terbuka dengan hasil pencarian awal dari server, langsung arahkan ke hasil
    if (resultEl && resultEl.innerHTML.trim() !== '') {
        arahkanLayarKeHasil();
    }
})();
</script>

<?= view('publik/_footer') ?>
