<?= view('publik/_header') ?>

<style>
    .cb-section {
        padding: 2rem 0 3.75rem;
    }
    .cb-card-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 1.65rem;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.05);
    }
    @media (max-width: 640px) {
        .cb-card-box {
            padding: 1.15rem;
            border-radius: 16px;
        }
    }
    .cb-search-label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        font-size: 0.9rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 0.6rem;
    }
    .cb-digit-counter {
        display: none;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
        transition: all 0.2s ease;
    }
    .cb-digit-counter.is-visible {
        display: inline-flex;
    }
    .cb-digit-counter.is-ready {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .cb-input-group {
        display: flex;
        align-items: stretch;
        gap: 0.65rem;
    }
    @media (max-width: 640px) {
        .cb-input-group {
            flex-direction: column;
        }
    }
    .cb-input-wrap {
        position: relative;
        flex: 1;
        display: flex;
        align-items: center;
    }
    .cb-input-icon {
        position: absolute;
        left: 15px;
        color: #64748b;
        pointer-events: none;
        display: flex;
    }
    .cb-input {
        width: 100%;
        height: 52px;
        padding: 0 44px 0 46px;
        border: 1.5px solid #cbd5e1;
        border-radius: 13px;
        font-size: 1.02rem;
        font-weight: 700;
        color: #0f172a;
        background: #f8fafc;
        transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
    }
    .cb-input.is-numeric {
        letter-spacing: 0.05em;
    }
    .cb-input:focus {
        outline: none;
        background: #ffffff;
        border-color: var(--pb-utama);
        box-shadow: 0 0 0 4px rgba(var(--pb-utama-rgb), 0.14);
    }
    .cb-clear-btn {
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
    .cb-clear-btn.is-visible {
        display: inline-flex;
    }
    .cb-submit-btn {
        height: 52px;
        padding: 0 1.5rem;
        border-radius: 13px;
        font-size: 0.92rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        white-space: nowrap;
        cursor: pointer;
    }
    .cb-hint {
        margin-top: 0.8rem;
        font-size: 0.8rem;
        color: #64748b;
        display: flex;
        align-items: flex-start;
        gap: 0.45rem;
        line-height: 1.5;
    }

    /* Loading */
    .cb-loading {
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
    .cb-loading.is-active {
        display: flex;
    }
    .cb-spinner {
        width: 24px;
        height: 24px;
        border: 3px solid #e2e8f0;
        border-top-color: var(--pb-utama);
        border-radius: 50%;
        animation: cbSpin 0.75s linear infinite;
    }
    @keyframes cbSpin {
        to { transform: rotate(360deg); }
    }

    /* Daftar Kartu Penerima Bansos */
    .cb-result-wrap {
        margin-top: 1.5rem;
        scroll-margin-top: 84px;
    }
    .cb-result-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }
    .cb-result-count {
        font-size: 0.92rem;
        font-weight: 800;
        color: #0f172a;
    }
    .cb-recipient-list {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    .cb-recipient-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 18px;
        padding: 1.35rem;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
    }
    @media (max-width: 640px) {
        .cb-recipient-card {
            padding: 1.1rem;
        }
    }
    .cb-rec-top {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        padding-bottom: 0.95rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .cb-rec-name-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }
    .cb-rec-name {
        margin: 0;
        font-size: 1.12rem;
        font-weight: 800;
        color: #0f172a;
    }
    .cb-kpm-tag {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 9px;
        border-radius: 999px;
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        color: #92400e;
        border: 1px solid #f59e0b;
        font-size: 0.71rem;
        font-weight: 900;
        letter-spacing: 0.04em;
    }
    .cb-hub-tag {
        font-size: 0.73rem;
        font-weight: 700;
        padding: 2px 9px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
    }
    .cb-rec-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem 0.85rem;
        margin-top: 0.45rem;
        font-size: 0.82rem;
        color: #475569;
    }
    .cb-rec-code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-weight: 700;
        background: #f1f5f9;
        color: #1e293b;
        padding: 2px 8px;
        border-radius: 6px;
    }
    .cb-prog-count-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 12px;
        border-radius: 999px;
        background: rgba(var(--pb-utama-rgb), 0.1);
        color: var(--pb-utama);
        font-size: 0.78rem;
        font-weight: 800;
    }
    .cb-program-items {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 0.75rem;
        margin-top: 0.95rem;
    }
    .cb-prog-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 4px solid var(--pb-utama);
        border-radius: 12px;
        padding: 0.85rem 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }
    .cb-prog-box-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .cb-prog-box-title {
        font-size: 0.92rem;
        font-weight: 800;
        color: #0f172a;
    }
    .cb-prog-status {
        font-size: 0.72rem;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 999px;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        white-space: nowrap;
    }
    .cb-prog-status.is-off {
        background: #fef2f2;
        color: #b91c1c;
        border-color: #fecaca;
    }
    .cb-empty-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 5px solid #d97706;
        border-radius: 16px;
        padding: 1.35rem 1.5rem;
        display: flex;
        align-items: flex-start;
        gap: 0.9rem;
    }
</style>

<!-- Header Sub-Halaman -->
<section class="pb-subhero">
    <div class="pb-container">
        <div class="pb-subhero-inner">
            <nav class="pb-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>">Beranda</a>
                <span>/</span>
                <span>Cek Bantuan Sosial</span>
            </nav>
            <h1>Cek Penerima Bantuan Sosial (Bansos)</h1>
            <p>Masukkan 16 digit NIK, 16 digit Nomor KK, atau Nama Lengkap untuk mendeteksi secara otomatis seluruh program bantuan sosial di <?= esc($desaLengkap) ?>.</p>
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
        <a href="<?= site_url('cek-bansos') ?>" class="pb-service-tab is-active">
            <span>🤝</span>
            <span>Cek Bansos</span>
        </a>
        <a href="<?= site_url('verifikasi-surat') ?>" class="pb-service-tab">
            <span>🛡️</span>
            <span>Cek Keaslian Surat</span>
        </a>
    </div>
</div>

<section class="cb-section">
    <div class="pb-container">
        <div class="cb-card-box">
            <form id="formCekBansos" method="post" action="<?= site_url('cek-bansos') ?>" autocomplete="off">
                <?= csrf_field() ?>
                <div class="cb-search-label">
                    <label for="inputKataKunciBansos">NIK, Nomor Kartu Keluarga (KK), atau Nama Lengkap</label>
                    <span class="cb-digit-counter" id="cbDigitCounter">0 / 16 Digit</span>
                </div>

                <div class="cb-input-group">
                    <div class="cb-input-wrap">
                        <span class="cb-input-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </span>
                        <input
                            type="text"
                            id="inputKataKunciBansos"
                            name="kata_kunci"
                            class="cb-input"
                            placeholder="Ketik 16 digit NIK / Nomor KK atau nama warga..."
                            value="<?= esc((string) ($kataKunci ?? '')) ?>"
                            autofocus
                        >
                        <button type="button" id="btnClearBansos" class="cb-clear-btn <?= ($kataKunci ?? '') !== '' ? 'is-visible' : '' ?>" aria-label="Hapus Pencarian">&times;</button>
                    </div>

                    <button type="submit" class="pb-btn pb-btn-utama cb-submit-btn">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <span>Cek Bansos</span>
                    </button>
                </div>

                <div class="cb-hint">
                    <span>🔒</span>
                    <span>Pencarian mendeteksi seluruh program bansos secara otomatis saat 16 digit NIK atau Nomor KK terisi (termasuk jika salah satu anggota keluarga dalam KK terdaftar sebagai penerima). NIK dan KK disensor demi keamanan privasi.</span>
                </div>
            </form>
        </div>

        <div class="cb-loading" id="cbLoadingBox" role="status" aria-live="polite">
            <div class="cb-spinner"></div>
            <span>Mendeteksi seluruh program bantuan sosial...</span>
        </div>

        <div class="cb-result-wrap" id="cbResultContainer" tabindex="-1">
            <?php if (is_array($hasilBansos ?? null)): ?>
                <?php if (! empty($hasilBansos['ditemukan']) && ! empty($hasilBansos['penerima'])): ?>
                    <div class="cb-result-header">
                        <div class="cb-result-count">✅ <?= esc((string) $hasilBansos['pesan']) ?></div>
                    </div>

                    <div class="cb-recipient-list">
                        <?php foreach ($hasilBansos['penerima'] as $rec): ?>
                            <div class="cb-recipient-card">
                                <div class="cb-rec-top">
                                    <div>
                                        <div class="cb-rec-name-row">
                                            <h2 class="cb-rec-name"><?= esc($rec['nama_lengkap']) ?></h2>
                                            <span class="cb-kpm-tag">★ KPM</span>
                                            <?php if (! empty($rec['hubungan_keluarga'])): ?>
                                                <span class="cb-hub-tag"><?= esc($rec['hubungan_keluarga']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="cb-rec-meta">
                                            <span>NIK: <span class="cb-rec-code"><?= esc($rec['nik_sensor']) ?></span></span>
                                            <?php if (($rec['kk_sensor'] ?? '-') !== '-'): ?>
                                                <span>KK: <span class="cb-rec-code"><?= esc($rec['kk_sensor']) ?></span></span>
                                            <?php endif; ?>
                                            <span>📍 <?= esc($rec['alamat_lengkap']) ?></span>
                                        </div>
                                    </div>
                                    <span class="cb-prog-count-pill">
                                        <?= count($rec['program_list']) ?> Program Bansos
                                    </span>
                                </div>

                                <div class="cb-program-items">
                                    <?php foreach ($rec['program_list'] as $pr): ?>
                                        <div class="cb-prog-box">
                                            <div class="cb-prog-box-head">
                                                <div class="cb-prog-box-title">
                                                    <?= esc($pr['nama_program']) ?>
                                                    <?= $pr['kode_program'] !== '' ? ' (' . esc($pr['kode_program']) . ')' : '' ?>
                                                </div>
                                                <span class="cb-prog-status <?= ! $pr['status_aktif'] ? 'is-off' : '' ?>">
                                                    <?= esc($pr['status_label']) ?>
                                                </span>
                                            </div>
                                            <?php if ($pr['tahun'] !== '' || $pr['keterangan'] !== ''): ?>
                                                <div style="font-size:0.79rem;color:#64748b;">
                                                    <?= $pr['tahun'] !== '' ? 'Periode/Tahun: <strong>' . esc($pr['tahun']) . '</strong>' : '' ?>
                                                    <?= ($pr['tahun'] !== '' && $pr['keterangan'] !== '') ? ' &bull; ' : '' ?>
                                                    <?= $pr['keterangan'] !== '' ? esc($pr['keterangan']) : '' ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="cb-empty-card">
                        <div style="font-size:1.45rem;line-height:1;">ℹ️</div>
                        <div>
                            <div style="font-weight:800;font-size:0.98rem;color:#92400e;margin-bottom:3px;">Data Tidak Terdaftar</div>
                            <div style="font-size:0.86rem;color:#78350f;line-height:1.55;">
                                <?= esc((string) ($hasilBansos['pesan'] ?? 'Data tidak ditemukan.')) ?>
                                Apabila merasa memenuhi syarat namun belum terdata, silakan menghubungi Kantor <?= esc($desaLengkap) ?> untuk pendataan/pemutakhiran DTKS / SIKS-NG.
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
(function () {
    const form      = document.getElementById('formCekBansos');
    const inputEl   = document.getElementById('inputKataKunciBansos');
    const counterEl = document.getElementById('cbDigitCounter');
    const clearBtn  = document.getElementById('btnClearBansos');
    const loadingEl = document.getElementById('cbLoadingBox');
    const resultEl  = document.getElementById('cbResultContainer');
    const desaNama  = <?= json_encode($desaLengkap) ?>;
    const endpoint  = <?= json_encode(site_url('cek-bansos')) ?>;

    if (!form || !inputEl) return;

    let abortCtrl    = null;
    let lastAutoKey  = '';
    let debounceName = null;

    function escHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function arahkanLayarKeHasil() {
        if (!resultEl || resultEl.innerHTML.trim() === '') return;
        if (document.activeElement === inputEl && /^\d{16}$/.test(inputEl.value.trim())) {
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

    function perbaruiStatusInput() {
        const raw = inputEl.value;
        const trimmed = raw.trim();
        const hanyaAngka = /^\d+$/.test(trimmed);

        if (clearBtn) {
            clearBtn.classList.toggle('is-visible', trimmed.length > 0);
        }

        inputEl.classList.toggle('is-numeric', hanyaAngka);

        if (counterEl) {
            if (hanyaAngka) {
                const len = trimmed.length;
                counterEl.classList.add('is-visible');
                counterEl.textContent = len + ' / 16 Digit';
                counterEl.classList.toggle('is-ready', len === 16);
            } else {
                counterEl.classList.remove('is-visible', 'is-ready');
            }
        }
    }

    function renderBansos(res) {
        if (!res || !res.status || !res.data || !res.data.ditemukan || !(res.data.penerima || []).length) {
            const pesan = (res && res.pesan) ? res.pesan : 'Data tidak terdaftar sebagai penerima bantuan sosial.';
            resultEl.innerHTML = `
                <div class="cb-empty-card">
                    <div style="font-size:1.45rem;line-height:1;">ℹ️</div>
                    <div>
                        <div style="font-weight:800;font-size:0.98rem;color:#92400e;margin-bottom:3px;">Data Tidak Terdaftar</div>
                        <div style="font-size:0.86rem;color:#78350f;line-height:1.55;">
                            ${escHtml(pesan)} Apabila merasa memenuhi syarat namun belum terdata, silakan menghubungi Kantor ${escHtml(desaNama)} untuk pemutakhiran data.
                        </div>
                    </div>
                </div>
            `;
            arahkanLayarKeHasil();
            return;
        }

        const cardsHtml = res.data.penerima.map(function (rec) {
            const progsHtml = (rec.program_list || []).map(function (pr) {
                const kodeTxt = pr.kode_program ? ' (' + escHtml(pr.kode_program) + ')' : '';
                const infoSub = [
                    pr.tahun ? 'Periode/Tahun: <strong>' + escHtml(pr.tahun) + '</strong>' : '',
                    pr.keterangan ? escHtml(pr.keterangan) : ''
                ].filter(Boolean).join(' &bull; ');

                return `
                    <div class="cb-prog-box">
                        <div class="cb-prog-box-head">
                            <div class="cb-prog-box-title">${escHtml(pr.nama_program)}${kodeTxt}</div>
                            <span class="cb-prog-status ${!pr.status_aktif ? 'is-off' : ''}">${escHtml(pr.status_label)}</span>
                        </div>
                        ${infoSub ? `<div style="font-size:0.79rem;color:#64748b;">${infoSub}</div>` : ''}
                    </div>
                `;
            }).join('');

            const kkHtml = (rec.kk_sensor && rec.kk_sensor !== '-')
                ? `<span>KK: <span class="cb-rec-code">${escHtml(rec.kk_sensor)}</span></span>`
                : '';
            const hubHtml = rec.hubungan_keluarga
                ? `<span class="cb-hub-tag">${escHtml(rec.hubungan_keluarga)}</span>`
                : '';

            return `
                <div class="cb-recipient-card">
                    <div class="cb-rec-top">
                        <div>
                            <div class="cb-rec-name-row">
                                <h2 class="cb-rec-name">${escHtml(rec.nama_lengkap)}</h2>
                                <span class="cb-kpm-tag">★ KPM</span>
                                ${hubHtml}
                            </div>
                            <div class="cb-rec-meta">
                                <span>NIK: <span class="cb-rec-code">${escHtml(rec.nik_sensor)}</span></span>
                                ${kkHtml}
                                <span>📍 ${escHtml(rec.alamat_lengkap)}</span>
                            </div>
                        </div>
                        <span class="cb-prog-count-pill">${(rec.program_list || []).length} Program Bansos</span>
                    </div>
                    <div class="cb-program-items">${progsHtml}</div>
                </div>
            `;
        }).join('');

        resultEl.innerHTML = `
            <div class="cb-result-header">
                <div class="cb-result-count">✅ ${escHtml(res.pesan)}</div>
            </div>
            <div class="cb-recipient-list">${cardsHtml}</div>
        `;
        arahkanLayarKeHasil();
    }

    async function cariBansos(paksa) {
        const q = inputEl.value.trim();
        if (!q) {
            renderBansos({ status: false, pesan: 'Masukkan 16 digit NIK, Nomor KK, atau Nama Lengkap terlebih dahulu.' });
            inputEl.focus();
            return;
        }

        if (!paksa && q === lastAutoKey) {
            return;
        }
        lastAutoKey = q;

        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();
        loadingEl.classList.add('is-active');

        try {
            const url = endpoint + '?kata_kunci=' + encodeURIComponent(q);
            const resp = await fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: abortCtrl.signal
            });
            const json = await resp.json();
            loadingEl.classList.remove('is-active');
            renderBansos(json);
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            loadingEl.classList.remove('is-active');
            renderBansos({ status: false, pesan: 'Gagal terhubung ke server. Silakan coba kembali.' });
        }
    }

    perbaruiStatusInput();

    inputEl.addEventListener('input', function () {
        if (debounceName) {
            clearTimeout(debounceName);
            debounceName = null;
        }

        // Jika input berupa angka murni, batasi maksimal 16 digit
        if (/^\d+$/.test(inputEl.value.trim()) && inputEl.value.trim().length > 16) {
            inputEl.value = inputEl.value.trim().slice(0, 16);
        }

        perbaruiStatusInput();
        const val = inputEl.value.trim();

        if (val === '') {
            lastAutoKey = '';
            resultEl.innerHTML = '';
            return;
        }

        if (/^\d{16}$/.test(val)) {
            cariBansos(false);
        } else if (!/^\d+$/.test(val) && val.length >= 3) {
            debounceName = setTimeout(function () {
                cariBansos(false);
            }, 450);
        }
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            if (debounceName) clearTimeout(debounceName);
            inputEl.value = '';
            lastAutoKey = '';
            perbaruiStatusInput();
            resultEl.innerHTML = '';
            inputEl.focus();
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (debounceName) clearTimeout(debounceName);
        cariBansos(true);
    });

    // Jika halaman terbuka dengan hasil pencarian awal dari server, langsung arahkan ke hasil
    if (resultEl && resultEl.innerHTML.trim() !== '') {
        arahkanLayarKeHasil();
    }
})();
</script>

<?= view('publik/_footer') ?>
