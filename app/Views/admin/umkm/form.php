<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
if (function_exists('helper')) {
    helper(['form', 'url']);
}

$isUbah = ((($mode ?? 'tambah') === 'ubah' || ! empty($umkm['id'])) && is_array($umkm ?? null) && ! empty($umkm['id']));
$actionUrl = trim((string) ($actionUrl ?? ($isUbah
    ? site_url('admin/umkm/perbarui/' . (int) $umkm['id'])
    : site_url('admin/umkm/simpan'))));
$backUrl = trim((string) ($backUrl ?? site_url('admin/umkm')));

$val = static function (string $key, mixed $default = '') use ($umkm): string {
    $oldVal = old($key);
    if ($oldVal !== null) {
        return is_scalar($oldVal) ? (string) $oldVal : '';
    }
    if (is_array($umkm) && array_key_exists($key, $umkm) && $umkm[$key] !== null) {
        return (string) $umkm[$key];
    }
    return (string) $default;
};

$errors = session('errors');
if (! is_array($errors)) {
    $errors = [];
}

$kategoriOpsi = is_array($daftarKategori ?? null) && ! empty($daftarKategori)
    ? $daftarKategori
    : [
        'Kuliner & Makanan',
        'Minuman & Kopi',
        'Kerajinan Tangan',
        'Fashion & Tekstil',
        'Pertanian & Perkebunan',
        'Perikanan & Peternakan',
        'Jasa & Perdagangan',
        'Lainnya',
    ];

$daftarDusun = is_array($daftarDusun ?? null) ? $daftarDusun : [];

$rawFoto = trim((string) ($umkm['foto_usaha'] ?? ''));
$urlFoto = '';
if ($rawFoto !== '') {
    if (preg_match('#^(https?://|data:image/)#i', $rawFoto)) {
        $urlFoto = $rawFoto;
    } else {
        $rel = ltrim(str_replace('\\', '/', $rawFoto), '/');
        if (str_starts_with($rel, 'public/')) {
            $rel = substr($rel, 7);
        }
        if (defined('FCPATH') && is_file(FCPATH . $rel)) {
            $urlFoto = base_url($rel) . '?v=' . @filemtime(FCPATH . $rel);
        } elseif (defined('FCPATH') && is_file(FCPATH . 'uploads/umkm/' . basename($rel))) {
            $urlFoto = base_url('uploads/umkm/' . basename($rel)) . '?v=' . @filemtime(FCPATH . 'uploads/umkm/' . basename($rel));
        }
    }
}

$kategoriVal     = $val('kategori_usaha', 'Kuliner & Makanan');
$statusVal       = $val('status', 'aktif');
$tampilPublikVal = $val('tampil_publik', '1');
$dusunVal        = $val('id_dusun', ($terkunciDusun ?? '') ?: '');
?>

<style>
    .umkm-form-wrap {
        max-width: 1180px;
        margin: 0 auto;
    }
    .umkm-form-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }
    .umkm-form-judul {
        margin: 0;
        font-size: 1.2rem;
        font-weight: 700;
        color: #0f172a;
    }
    .umkm-form-subjudul {
        margin: 4px 0 0;
        font-size: 0.85rem;
        color: #64748b;
    }
    .btn-umkm-utama {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 16px;
        font-size: 0.86rem;
        font-weight: 600;
        color: #ffffff;
        background: var(--warna-utama, #0f766e);
        border: 1px solid var(--warna-utama, #0f766e);
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none;
        transition: opacity 0.15s ease;
    }
    .btn-umkm-utama:hover {
        opacity: 0.92;
    }
    .btn-umkm-sekunder {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 14px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #334155;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .btn-umkm-sekunder:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .btn-umkm-hapus {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 7px 12px;
        font-size: 0.8rem;
        font-weight: 600;
        color: #dc2626;
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 8px;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .btn-umkm-hapus:hover {
        background: #fee2e2;
    }

    /* Alert Validasi */
    .umkm-alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-left: 4px solid #dc2626;
        color: #991b1b;
        border-radius: 10px;
        padding: 12px 16px;
        margin-bottom: 16px;
        font-size: 0.85rem;
    }
    .umkm-alert-error ul {
        margin: 6px 0 0;
        padding-left: 18px;
    }

    /* Layout Utama 2 Kolom */
    .umkm-layout-grid {
        display: grid;
        grid-template-columns: minmax(320px, 5fr) minmax(0, 7fr);
        gap: 18px;
        align-items: start;
    }
    @media (max-width: 960px) {
        .umkm-layout-grid {
            grid-template-columns: 1fr;
        }
    }
    .umkm-kolom-stack {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    /* Kartu Panel */
    .umkm-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        overflow: visible;
    }
    .umkm-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 13px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        border-radius: 12px 12px 0 0;
        font-size: 0.9rem;
        font-weight: 700;
        color: #0f172a;
    }
    .umkm-card-header-left {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .umkm-card-header svg {
        color: var(--warna-utama, #0f766e);
        flex-shrink: 0;
    }
    .umkm-badge-rasio {
        padding: 2px 8px;
        font-size: 0.72rem;
        font-weight: 600;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .umkm-card-body {
        padding: 18px;
    }

    /* Grid Form */
    .uf-baris {
        display: grid;
        gap: 12px;
        margin-bottom: 13px;
    }
    .uf-baris:last-child {
        margin-bottom: 0;
    }
    .uf-col-2 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .uf-col-alamat {
        grid-template-columns: minmax(0, 4fr) minmax(0, 8fr);
    }
    @media (max-width: 640px) {
        .uf-col-2,
        .uf-col-alamat {
            grid-template-columns: 1fr;
        }
    }

    .uf-field {
        margin-bottom: 13px;
    }
    .uf-field:last-child {
        margin-bottom: 0;
    }
    .uf-label {
        display: block;
        font-size: 0.82rem;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 5px;
    }
    .uf-wajib {
        color: #dc2626;
    }
    .uf-input {
        width: 100%;
        padding: 8px 11px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.88rem;
        color: #0f172a;
        background: #ffffff;
        box-sizing: border-box;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .uf-input:focus {
        outline: none;
        border-color: var(--warna-utama, #0f766e);
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
    }
    .uf-input:disabled {
        background: #f1f5f9;
        color: #64748b;
        cursor: not-allowed;
    }
    .uf-input.is-invalid {
        border-color: #dc2626;
    }
    .uf-textarea {
        min-height: 125px;
        resize: vertical;
        line-height: 1.55;
        font-family: inherit;
    }
    .uf-mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }
    .uf-bantuan {
        margin-top: 5px;
        font-size: 0.78rem;
        color: #64748b;
        line-height: 1.4;
    }
    .uf-error-teks {
        margin-top: 4px;
        font-size: 0.77rem;
        font-weight: 600;
        color: #dc2626;
    }

    /* Area Upload & Pratinjau Foto Usaha 16:10 */
    .umkm-cover-dropzone {
        border: 2px dashed #cbd5e1;
        border-radius: 10px;
        background: #f8fafc;
        overflow: hidden;
        transition: border-color 0.16s ease, background-color 0.16s ease;
    }
    .umkm-cover-dropzone.is-dragover {
        border-color: var(--warna-utama, #0f766e);
        background: #f0fdfa;
    }
    .umkm-cover-preview {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 10;
        background: #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        cursor: pointer;
    }
    .umkm-cover-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .umkm-cover-placeholder {
        padding: 18px;
        text-align: center;
        color: #475569;
    }
    .umkm-cover-placeholder strong {
        display: block;
        margin-top: 6px;
        font-size: 0.85rem;
        color: #0f172a;
    }
    .umkm-cover-placeholder span {
        display: block;
        margin-top: 3px;
        font-size: 0.75rem;
        color: #64748b;
    }
    .umkm-cover-aksi {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 9px 11px;
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
    }

    /* Autocomplete Pencarian Pemilik Warga */
    .cari-warga-wrap {
        position: relative;
    }
    .cari-warga-dropdown {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 12px 24px -6px rgba(15, 23, 42, 0.16);
        z-index: 1100;
        max-height: 250px;
        overflow-y: auto;
        display: none;
    }
    .cari-warga-item {
        display: block;
        width: 100%;
        padding: 9px 12px;
        border: none;
        border-bottom: 1px solid #f1f5f9;
        background: #ffffff;
        text-align: left;
        cursor: pointer;
        transition: background-color 0.12s ease;
    }
    .cari-warga-item:last-child {
        border-bottom: none;
    }
    .cari-warga-item:hover {
        background: #f0fdfa;
    }
    .cari-warga-atas {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }
    .cari-warga-nama {
        font-size: 0.84rem;
        font-weight: 700;
        color: #0f172a;
    }
    .cari-warga-badge {
        padding: 1px 7px;
        font-size: 0.7rem;
        font-weight: 600;
        border-radius: 999px;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
    }
    .cari-warga-sub {
        margin-top: 2px;
        font-size: 0.75rem;
        color: #64748b;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }
    .cari-warga-kosong {
        padding: 10px 12px;
        font-size: 0.82rem;
        color: #64748b;
    }

    .umkm-form-footer-aksi {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 10px;
        padding-top: 15px;
        margin-top: 15px;
        border-top: 1px solid #e2e8f0;
    }
</style>

<div class="umkm-form-wrap">
    <div class="umkm-form-header">
        <div>
            <h2 class="umkm-form-judul"><?= esc($judul_halaman ?? ($isUbah ? 'Ubah Data UMKM' : 'Tambah Data UMKM')) ?></h2>
            <p class="umkm-form-subjudul">Kelola profil usaha mikro, kontak pelaku usaha, dan foto produk untuk ditampilkan di portal publik</p>
        </div>
        <a href="<?= esc($backUrl) ?>" class="btn-umkm-sekunder">
            <span>&larr; Kembali ke Daftar UMKM</span>
        </a>
    </div>

    <?php if (session('error') || session('pesan_error')): ?>
        <div class="umkm-alert-error" role="alert">
            <strong>Gagal menyimpan data:</strong> <?= esc((string) (session('error') ?? session('pesan_error'))) ?>
        </div>
    <?php endif; ?>

    <?php if (! empty($errors)): ?>
        <div class="umkm-alert-error" role="alert">
            <strong>Periksa kembali isian berikut:</strong>
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= esc((string) $err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= esc($actionUrl) ?>" enctype="multipart/form-data" autocomplete="off" id="formModulUmkm">
        <?= csrf_field() ?>
        <input type="hidden" name="id_penduduk" id="inputIdPenduduk" value="<?= esc($val('id_penduduk')) ?>">
        <input type="hidden" name="hapus_foto" id="inputHapusFoto" value="0">

        <div class="umkm-layout-grid">
            <!-- Kolom Kiri: Foto Usaha, Pengaturan Publikasi, & Cari Pemilik Warga -->
            <div class="umkm-kolom-stack">
                <div class="umkm-card">
                    <div class="umkm-card-header">
                        <div class="umkm-card-header-left">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            <span>1. Foto Usaha &amp; Publikasi</span>
                        </div>
                        <span class="umkm-badge-rasio">Rasio 16:10</span>
                    </div>
                    <div class="umkm-card-body">
                        <div class="uf-field">
                            <label class="uf-label" for="inputFotoUsaha">Foto Sampul Usaha / Produk</label>
                            <div class="umkm-cover-dropzone" id="umkmCoverDropzone">
                                <div class="umkm-cover-preview" id="umkmCoverPreviewArea" title="Klik untuk memilih foto usaha">
                                    <img
                                        src="<?= esc($urlFoto) ?>"
                                        alt="Pratinjau Foto UMKM"
                                        id="umkmCoverImg"
                                        style="<?= $urlFoto !== '' ? '' : 'display:none;' ?>"
                                    >
                                    <div class="umkm-cover-placeholder" id="umkmCoverPlaceholder" style="<?= $urlFoto !== '' ? 'display:none;' : '' ?>">
                                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="color:var(--warna-utama, #0f766e);">
                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                            <circle cx="8.5" cy="8.5" r="1.5"/>
                                            <polyline points="21 15 16 10 5 21"/>
                                        </svg>
                                        <strong>Pilih atau seret foto ke sini</strong>
                                        <span>Format JPG, PNG, atau WEBP (Maks. 10 MB)</span>
                                    </div>
                                </div>
                                <div class="umkm-cover-aksi">
                                    <button type="button" class="btn-umkm-sekunder" id="btnPilihFoto" style="padding:6px 12px;font-size:0.8rem;">
                                        Pilih Foto
                                    </button>
                                    <button
                                        type="button"
                                        class="btn-umkm-hapus"
                                        id="btnHapusFoto"
                                        style="<?= $urlFoto !== '' ? '' : 'display:none;' ?>"
                                    >
                                        Hapus Foto
                                    </button>
                                </div>
                            </div>
                            <input
                                type="file"
                                name="foto_usaha"
                                id="inputFotoUsaha"
                                accept="image/jpeg,image/jpg,image/png,image/webp"
                                hidden
                            >
                            <div class="uf-error-teks" id="errorFileFoto" style="display:none;"></div>
                            <div class="uf-bantuan">Foto otomatis dikompres agar ringan dan tampil di kartu UMKM halaman beranda.</div>
                        </div>

                        <div class="uf-baris uf-col-2">
                            <div>
                                <label class="uf-label" for="selectStatusUmkm">Status Usaha <span class="uf-wajib">*</span></label>
                                <select name="status" id="selectStatusUmkm" class="form-kontrol uf-input" required>
                                    <option value="aktif" <?= $statusVal === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="nonaktif" <?= $statusVal === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                </select>
                            </div>
                            <div>
                                <label class="uf-label" for="selectTampilPublik">Tampil di Portal Publik</label>
                                <select name="tampil_publik" id="selectTampilPublik" class="form-kontrol uf-input">
                                    <option value="1" <?= $tampilPublikVal === '1' ? 'selected' : '' ?>>Ya, Tampilkan</option>
                                    <option value="0" <?= $tampilPublikVal === '0' ? 'selected' : '' ?>>Tidak (Arsip Internal)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kotak Pencarian Cepat Pemilik Usaha Terdaftar -->
                <div class="umkm-card">
                    <div class="umkm-card-header">
                        <div class="umkm-card-header-left">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <span>2. Cari Pemilik dari Data Penduduk</span>
                        </div>
                    </div>
                    <div class="umkm-card-body">
                        <label class="uf-label" for="inputCariPemilikWarga">Ketik NIK (16 Digit) atau Nama Warga (Opsional)</label>
                        <div class="cari-warga-wrap">
                            <input
                                type="text"
                                id="inputCariPemilikWarga"
                                class="form-kontrol uf-input"
                                data-no-format
                                placeholder="Minimal 2 huruf atau angka..."
                                autocomplete="off"
                            >
                            <div id="hasilCariPemilikWarga" class="cari-warga-dropdown"></div>
                        </div>
                        <div class="uf-bantuan">
                            Opsional: memilih warga dari daftar akan mengisi nama pemilik, NIK, nomor HP, dan dusun secara otomatis.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Profil Usaha, Kontak, & Deskripsi Produk -->
            <div class="umkm-kolom-stack">
                <div class="umkm-card">
                    <div class="umkm-card-header">
                        <div class="umkm-card-header-left">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l2-5h14l2 5"/><path d="M3 9h18v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9z"/><path d="M9 21V13h6v8"/></svg>
                            <span>3. Profil Usaha &amp; Kontak Pelaku UMKM</span>
                        </div>
                    </div>
                    <div class="umkm-card-body">
                        <div class="uf-baris uf-col-2">
                            <div>
                                <label class="uf-label" for="inputNamaUsaha">Nama Usaha / UMKM <span class="uf-wajib">*</span></label>
                                <input
                                    type="text"
                                    name="nama_usaha"
                                    id="inputNamaUsaha"
                                    value="<?= esc($val('nama_usaha')) ?>"
                                    class="form-kontrol uf-input <?= isset($errors['nama_usaha']) ? 'is-invalid' : '' ?>"
                                    placeholder="Contoh: Keripik Pisang Renyah Bu Aminah"
                                    required
                                    autocomplete="off"
                                >
                            </div>
                            <div>
                                <label class="uf-label" for="selectKategoriUmkm">Kategori Usaha <span class="uf-wajib">*</span></label>
                                <select
                                    name="kategori_usaha"
                                    id="selectKategoriUmkm"
                                    class="form-kontrol uf-input <?= isset($errors['kategori_usaha']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                    <?php foreach ($kategoriOpsi as $kat): ?>
                                        <option value="<?= esc($kat) ?>" <?= $kategoriVal === $kat ? 'selected' : '' ?>>
                                            <?= esc($kat) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if ($kategoriVal !== '' && ! in_array($kategoriVal, $kategoriOpsi, true)): ?>
                                        <option value="<?= esc($kategoriVal) ?>" selected><?= esc($kategoriVal) ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <div class="uf-baris uf-col-2">
                            <div>
                                <label class="uf-label" for="inputNamaPemilik">Nama Pemilik / Pelaku Usaha <span class="uf-wajib">*</span></label>
                                <input
                                    type="text"
                                    name="nama_pemilik"
                                    id="inputNamaPemilik"
                                    value="<?= esc($val('nama_pemilik')) ?>"
                                    class="form-kontrol uf-input input-nama-gelar <?= isset($errors['nama_pemilik']) ? 'is-invalid' : '' ?>"
                                    data-nama-gelar
                                    placeholder="Nama lengkap pemilik usaha"
                                    required
                                    autocomplete="off"
                                >
                            </div>
                            <div>
                                <label class="uf-label" for="inputNikPemilik">NIK Pemilik (16 Digit - Opsional)</label>
                                <input
                                    type="text"
                                    name="nik_pemilik"
                                    id="inputNikPemilik"
                                    value="<?= esc($val('nik_pemilik')) ?>"
                                    class="form-kontrol uf-input uf-mono"
                                    data-nik
                                    maxlength="16"
                                    inputmode="numeric"
                                    placeholder="16 digit NIK"
                                    autocomplete="off"
                                >
                            </div>
                        </div>

                        <div class="uf-baris uf-col-2">
                            <div>
                                <label class="uf-label" for="inputNoHp">Nomor HP / WhatsApp</label>
                                <input
                                    type="tel"
                                    name="no_hp"
                                    id="inputNoHp"
                                    value="<?= esc($val('no_hp')) ?>"
                                    class="form-kontrol uf-input uf-mono"
                                    data-no-format
                                    inputmode="numeric"
                                    placeholder="Contoh: 081234567890"
                                    autocomplete="off"
                                >
                            </div>
                            <div>
                                <label class="uf-label" for="inputIzinUsaha">Legalitas / Izin Usaha (NIB / PIRT / Halal)</label>
                                <input
                                    type="text"
                                    name="izin_usaha"
                                    id="inputIzinUsaha"
                                    value="<?= esc($val('izin_usaha')) ?>"
                                    class="form-kontrol uf-input"
                                    data-no-format
                                    placeholder="Contoh: NIB 1234567890123 / PIRT / Belum Ada"
                                    autocomplete="off"
                                >
                            </div>
                        </div>

                        <div class="uf-baris uf-col-2">
                            <div>
                                <label class="uf-label" for="inputProdukUtama">Produk Utama</label>
                                <input
                                    type="text"
                                    name="produk_utama"
                                    id="inputProdukUtama"
                                    value="<?= esc($val('produk_utama')) ?>"
                                    class="form-kontrol uf-input"
                                    data-no-format
                                    placeholder="Contoh: Keripik Pisang Cokelat & Original"
                                    autocomplete="off"
                                >
                            </div>
                            <div>
                                <label class="uf-label" for="inputKisaranHarga">Kisaran Harga Produk</label>
                                <input
                                    type="text"
                                    name="kisaran_harga"
                                    id="inputKisaranHarga"
                                    value="<?= esc($val('kisaran_harga')) ?>"
                                    class="form-kontrol uf-input"
                                    data-no-format
                                    placeholder="Contoh: Rp 10.000 - Rp 35.000"
                                    autocomplete="off"
                                >
                            </div>
                        </div>

                        <div class="uf-baris uf-col-alamat">
                            <div>
                                <label class="uf-label" for="selectIdDusun">Wilayah Dusun</label>
                                <select name="id_dusun" id="selectIdDusun" class="form-kontrol uf-input" <?= ! empty($terkunciDusun) ? 'disabled' : '' ?>>
                                    <option value="">-- Pilih Dusun --</option>
                                    <?php foreach ($daftarDusun as $d): ?>
                                        <option value="<?= esc($d['id']) ?>" <?= $dusunVal === (string) $d['id'] ? 'selected' : '' ?>>
                                            <?= esc($d['nama_dusun']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="uf-label" for="inputAlamatUsaha">Alamat Lengkap Lokasi Usaha</label>
                                <input
                                    type="text"
                                    name="alamat_usaha"
                                    id="inputAlamatUsaha"
                                    value="<?= esc($val('alamat_usaha')) ?>"
                                    class="form-kontrol uf-input"
                                    placeholder="Contoh: Dusun Timur, Jl. Utama No. 12"
                                    autocomplete="off"
                                >
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kartu 4: Deskripsi Usaha & Tombol Aksi -->
                <div class="umkm-card">
                    <div class="umkm-card-header">
                        <div class="umkm-card-header-left">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="17" y1="10" x2="3" y2="10"/><line x1="21" y1="6" x2="3" y2="6"/><line x1="21" y1="14" x2="3" y2="14"/><line x1="17" y1="18" x2="3" y2="18"/></svg>
                            <span>4. Deskripsi Produk &amp; Keunggulan Usaha</span>
                        </div>
                    </div>
                    <div class="umkm-card-body">
                        <div class="uf-field">
                            <label class="uf-label" for="inputDeskripsiUmkm">Deskripsi Usaha &amp; Keterangan Produk</label>
                            <textarea
                                name="deskripsi"
                                id="inputDeskripsiUmkm"
                                class="form-kontrol uf-input uf-textarea"
                                data-no-format
                                placeholder="Jelaskan jenis produk unggulan, bahan baku, varian rasa/ukuran, jam buka, serta cara pemesanan..."
                            ><?= esc($val('deskripsi')) ?></textarea>
                        </div>

                        <div class="umkm-form-footer-aksi">
                            <a href="<?= esc($backUrl) ?>" class="btn-umkm-sekunder">
                                <span>Batal</span>
                            </a>
                            <button type="submit" class="btn-umkm-utama">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                <span><?= $isUbah ? 'Simpan Perubahan UMKM' : 'Simpan Data UMKM' ?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Batasi NIK pemilik 16 digit angka & rapikan nomor HP
    const nikInput = document.getElementById('inputNikPemilik');
    if (nikInput) {
        nikInput.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 16);
        });
    }

    const hpInput = document.getElementById('inputNoHp');
    if (hpInput) {
        hpInput.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9+]/g, '');
        });
    }

    // Pratinjau & Validasi Foto Usaha (Maks. 10 MB sesuai controller)
    const dropzone      = document.getElementById('umkmCoverDropzone');
    const previewArea   = document.getElementById('umkmCoverPreviewArea');
    const fileInput     = document.getElementById('inputFotoUsaha');
    const imgEl         = document.getElementById('umkmCoverImg');
    const placeholderEl = document.getElementById('umkmCoverPlaceholder');
    const btnPilih      = document.getElementById('btnPilihFoto');
    const btnHapus      = document.getElementById('btnHapusFoto');
    const hapusFotoInp  = document.getElementById('inputHapusFoto');
    const fileErrEl     = document.getElementById('errorFileFoto');

    const MAX_BYTES  = 10 * 1024 * 1024;
    const TIPE_VALID = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];

    function tampilkanErrorFile(pesan) {
        if (!fileErrEl) return;
        fileErrEl.textContent = pesan;
        fileErrEl.style.display = pesan ? 'block' : 'none';
    }

    function prosesFileGambar(file) {
        tampilkanErrorFile('');
        if (!file) return;

        if (!TIPE_VALID.includes(file.type)) {
            tampilkanErrorFile('Format gambar harus berupa JPG, PNG, atau WEBP.');
            fileInput.value = '';
            return;
        }
        if (file.size > MAX_BYTES) {
            tampilkanErrorFile('Ukuran file gambar melebihi batas maksimal 10 MB.');
            fileInput.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (ev) {
            if (imgEl) {
                imgEl.src = ev.target.result;
                imgEl.style.display = 'block';
            }
            if (placeholderEl) {
                placeholderEl.style.display = 'none';
            }
            if (btnHapus) {
                btnHapus.style.display = 'inline-flex';
            }
            if (hapusFotoInp) {
                hapusFotoInp.value = '0';
            }
        };
        reader.readAsDataURL(file);
    }

    if (btnPilih && fileInput) {
        btnPilih.addEventListener('click', function () {
            fileInput.click();
        });
    }
    if (previewArea && fileInput) {
        previewArea.addEventListener('click', function () {
            fileInput.click();
        });
    }
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            if (fileInput.files && fileInput.files[0]) {
                prosesFileGambar(fileInput.files[0]);
            }
        });
    }
    if (btnHapus) {
        btnHapus.addEventListener('click', function () {
            if (fileInput) fileInput.value = '';
            if (imgEl) {
                imgEl.src = '';
                imgEl.style.display = 'none';
            }
            if (placeholderEl) {
                placeholderEl.style.display = 'block';
            }
            btnHapus.style.display = 'none';
            if (hapusFotoInp) {
                hapusFotoInp.value = '1';
            }
            tampilkanErrorFile('');
        });
    }

    if (dropzone && fileInput) {
        ['dragenter', 'dragover'].forEach(function (evtName) {
            dropzone.addEventListener(evtName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (evtName) {
            dropzone.addEventListener(evtName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', function (e) {
            const dt = e.dataTransfer;
            if (dt && dt.files && dt.files[0]) {
                fileInput.files = dt.files;
                prosesFileGambar(dt.files[0]);
            }
        });
    }

    // Pencarian AJAX penduduk terdaftar untuk mengisi biodata pemilik usaha
    const inputCari = document.getElementById('inputCariPemilikWarga');
    const boxHasil  = document.getElementById('hasilCariPemilikWarga');
    let timerCari   = null;

    if (inputCari && boxHasil) {
        inputCari.addEventListener('input', function () {
            clearTimeout(timerCari);
            const q = this.value.trim();
            if (q.length < 2) {
                boxHasil.style.display = 'none';
                boxHasil.innerHTML = '';
                return;
            }

            timerCari = setTimeout(function () {
                fetch('<?= site_url('admin/umkm/cari-penduduk') ?>?q=' + encodeURIComponent(q), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    const list = Array.isArray(data) ? data : (Array.isArray(data.hasil) ? data.hasil : []);
                    boxHasil.innerHTML = '';

                    if (list.length === 0) {
                        const kosong = document.createElement('div');
                        kosong.className = 'cari-warga-kosong';
                        kosong.textContent = 'Data penduduk tidak ditemukan.';
                        boxHasil.appendChild(kosong);
                        boxHasil.style.display = 'block';
                        return;
                    }

                    list.forEach(function (w) {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = 'cari-warga-item';
                        item.innerHTML =
                            '<div class="cari-warga-atas">' +
                                '<span class="cari-warga-nama">' + escapeHtml(w.nama_lengkap) + '</span>' +
                                '<span class="cari-warga-badge">AKTIF</span>' +
                            '</div>' +
                            '<div class="cari-warga-sub">NIK: ' + escapeHtml(w.nik) + ' &bull; Dusun: ' + escapeHtml(w.nama_dusun || '-') + '</div>';

                        item.addEventListener('click', function () {
                            const setVal = function (id, val) {
                                const el = document.getElementById(id);
                                if (el) el.value = val;
                            };

                            setVal('inputIdPenduduk', w.id || '');
                            setVal('inputNamaPemilik', w.nama_lengkap || '');
                            setVal('inputNikPemilik', w.nik || '');
                            if (w.no_hp) {
                                setVal('inputNoHp', w.no_hp);
                            }

                            const selDusun = document.getElementById('selectIdDusun');
                            if (selDusun && !selDusun.disabled && w.id_dusun) {
                                selDusun.value = String(w.id_dusun);
                            }

                            const alamatEl = document.getElementById('inputAlamatUsaha');
                            if (alamatEl && alamatEl.value.trim() === '') {
                                alamatEl.value = w.alamat || w.nama_dusun || '';
                            }

                            boxHasil.style.display = 'none';
                            inputCari.value = w.nik + ' - ' + w.nama_lengkap;
                        });

                        boxHasil.appendChild(item);
                    });

                    boxHasil.style.display = 'block';
                })
                .catch(function () {
                    boxHasil.style.display = 'none';
                });
            }, 280);
        });

        document.addEventListener('click', function (e) {
            if (!boxHasil.contains(e.target) && e.target !== inputCari) {
                boxHasil.style.display = 'none';
            }
        });
    }

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }
});
</script>
<?= $this->endSection() ?>
