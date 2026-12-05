<?php
// Deteksi otomatis layout admin dari modul admin yang sudah berjalan (Berita, PPID, Pengaturan, Dashboard)
$layoutExtend  = '';
$sectionName   = 'content';
$headerInclude = '';
$footerInclude = '';

$kandidatViewAdmin = [
    APPPATH . 'Views/admin/berita/index.php',
    APPPATH . 'Views/admin/ppid/index.php',
    APPPATH . 'Views/admin/pengaturan/index.php',
    APPPATH . 'Views/admin/pengaduan/index.php',
    APPPATH . 'Views/admin/dashboard.php',
    APPPATH . 'Views/admin/dashboard/index.php',
];

foreach ($kandidatViewAdmin as $fileContoh) {
    if (is_file($fileContoh)) {
        $cuplikan = (string) @file_get_contents($fileContoh, false, null, 0, 2048);
        if (preg_match('/\$this->extend\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $cuplikan, $mExtend)) {
            $layoutExtend = $mExtend[1];
            if (preg_match('/\$this->section\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $cuplikan, $mSection)) {
                $sectionName = $mSection[1];
            }
            break;
        }
        if (preg_match('/\$this->include\(\s*[\'"]([^\'"]*header[^\'"]*)[\'"]\s*\)/i', $cuplikan, $mHead)) {
            $headerInclude = $mHead[1];
            $footerInclude = preg_replace('/header/i', 'footer', $headerInclude);
            break;
        }
    }
}

// Fallback ke lokasi umum layout CodeIgniter 4 jika belum terdeteksi dari file modul
if ($layoutExtend === '' && $headerInclude === '') {
    $kandidatLayout = [
        'layouts/admin',
        'admin/layouts/main',
        'admin/layouts/template',
        'admin/layouts/index',
        'admin/layout/main',
        'admin/layout/template',
        'admin/layout/index',
        'layout/admin',
        'templates/admin',
    ];
    foreach ($kandidatLayout as $kLayout) {
        if (is_file(APPPATH . 'Views/' . $kLayout . '.php')) {
            $layoutExtend = $kLayout;
            break;
        }
    }
}

if ($layoutExtend === '' && $headerInclude === '') {
    $kandidatHeader = [
        'admin/layouts/header',
        'admin/layout/header',
        'admin/templates/header',
        'admin/template/header',
        'layouts/admin_header',
    ];
    foreach ($kandidatHeader as $kHead) {
        if (is_file(APPPATH . 'Views/' . $kHead . '.php')) {
            $headerInclude = $kHead;
            $footerInclude = preg_replace('/header$/i', 'footer', $kHead);
            break;
        }
    }
}

if (function_exists('helper') && is_file(APPPATH . 'Helpers/portal_publik_helper.php')) {
    helper('portal_publik');
}

$identitasDesa = function_exists('ambil_identitas_pengaturan_desa') ? ambil_identitas_pengaturan_desa() : [];
$sebutanDesa   = trim((string) ($sebutanDesa ?? ($identitasDesa['sebutan_desa'] ?? 'Gampong'))) ?: 'Gampong';
$namaDesa      = trim((string) ($namaDesa ?? ($identitasDesa['nama_desa'] ?? '')));
$pengaturan    = (array) ($pengaturan ?? []);
$bolehUbah     = (bool) ($bolehUbah ?? false);

$logoDesaUrl    = (string) ($pengaturan['logo_desa_url'] ?? $identitasDesa['resolved_logo_url'] ?? '');
$faviconDesaUrl = (string) ($pengaturan['favicon_desa_url'] ?? $identitasDesa['resolved_favicon_url'] ?? $logoDesaUrl);

$val = static function (string $kunci, string $default = '') use ($pengaturan): string {
    if (! array_key_exists($kunci, $pengaturan) || $pengaturan[$kunci] === null) {
        return $default;
    }
    return (string) $pengaturan[$kunci];
};

$heroGambar   = trim($val('hero_gambar'));
$sambutanFoto = trim($val('sambutan_foto'));
$ogImage      = trim($val('og_image'));

$urlHero = $heroGambar !== '' && is_file(FCPATH . 'uploads/portal_publik/' . basename($heroGambar))
    ? base_url('uploads/portal_publik/' . basename($heroGambar))
    : '';
$urlFotoPimpinan = $sambutanFoto !== '' && is_file(FCPATH . 'uploads/portal_publik/' . basename($sambutanFoto))
    ? base_url('uploads/portal_publik/' . basename($sambutanFoto))
    : '';
$urlOgImage = $ogImage !== '' && is_file(FCPATH . 'uploads/portal_publik/' . basename($ogImage))
    ? base_url('uploads/portal_publik/' . basename($ogImage))
    : '';

// Siapkan data awal Google Maps & koordinat
$petaAwal = function_exists('konversi_url_google_maps')
    ? konversi_url_google_maps($val('peta_embed_url'), $val('peta_koordinat'))
    : ['embed_url' => '', 'share_url' => '', 'koordinat' => '', 'status' => 'empty', 'pesan' => ''];

$nilaiInputMaps = trim($val('peta_share_url')) !== '' ? $val('peta_share_url') : $val('peta_embed_url');
$nilaiKoordinat = trim((string) ($petaAwal['koordinat'] ?? $val('peta_koordinat')));
$urlEmbedAwal   = trim((string) ($petaAwal['embed_url'] ?? ''));

// Helper pendeteksi menu Beranda (dikunci dari hapus/ubah/pindah dropdown)
$isMenuBeranda = static function (array $item): bool {
    $kode  = strtolower(trim((string) ($item['kode_modul'] ?? '')));
    $url   = trim((string) ($item['url_tujuan'] ?? ''));
    $label = strtolower(trim((string) ($item['label_menu'] ?? '')));
    $induk = trim((string) ($item['induk_kode'] ?? ''));
    if ($kode === 'beranda') {
        return true;
    }
    if ($induk === '' && ($url === '/' || $label === 'beranda')) {
        return true;
    }
    return false;
};
?>
<?php if ($layoutExtend !== ''): ?>
    <?= $this->extend($layoutExtend) ?>
    <?= $this->section($sectionName) ?>
<?php elseif ($headerInclude !== ''): ?>
    <?= $this->include($headerInclude) ?>
<?php endif; ?>

<style>
    .pp-wrap {
        padding: 1rem 0 2.5rem;
    }
    /* Utilitas pendukung lintas versi Bootstrap 4 / 5 */
    .pp-wrap .d-flex { display: flex !important; }
    .pp-wrap .flex-wrap { flex-wrap: wrap !important; }
    .pp-wrap .justify-content-between { justify-content: space-between !important; }
    .pp-wrap .justify-content-end { justify-content: flex-end !important; }
    .pp-wrap .justify-content-center { justify-content: center !important; }
    .pp-wrap .align-items-center { align-items: center !important; }
    .pp-wrap .gap-1 { gap: 0.35rem !important; }
    .pp-wrap .gap-2 { gap: 0.5rem !important; }
    .pp-wrap .gap-3 { gap: 0.85rem !important; }
    .pp-wrap .mb-2 { margin-bottom: 0.5rem !important; }
    .pp-wrap .mt-3 { margin-top: 1rem !important; }
    .pp-wrap .mt-4 { margin-top: 1.35rem !important; }
    .pp-wrap .fw-semibold { font-weight: 600 !important; }
    .pp-wrap .text-dark { color: #0f172a !important; }
    .pp-wrap .text-muted { color: #64748b !important; }
    .pp-wrap .table-responsive { width: 100%; overflow-x: auto; }

    /* Nonaktifkan seluruh aturan CSS auto besar/kecil pada form input halaman ini */
    .pp-wrap input,
    .pp-wrap input[type="text"],
    .pp-wrap input[type="email"],
    .pp-wrap input[type="url"],
    .pp-wrap input[type="search"],
    .pp-wrap input[type="tel"],
    .pp-wrap textarea,
    .pp-wrap select {
        text-transform: none !important;
        font-variant: normal !important;
        letter-spacing: normal !important;
    }

    .pp-header-bar {
        background: linear-gradient(135deg, #0f766e 0%, #115e59 100%);
        color: #fff;
        border-radius: 14px;
        padding: 1.35rem 1.5rem;
        margin-bottom: 1rem;
        box-shadow: 0 8px 24px rgba(15, 118, 110, 0.16);
    }
    .pp-header-bar h1 {
        font-size: 1.35rem;
        font-weight: 700;
        margin: 0 0 0.25rem;
        color: #fff;
    }
    .pp-header-bar p {
        margin: 0;
        font-size: 0.88rem;
        opacity: 0.92;
        color: #f0fdfa;
    }
    .pp-sync-strip {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 0.8rem 1.15rem;
        margin-bottom: 1.15rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
    }
    .pp-sync-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.28rem 0.72rem;
        border-radius: 999px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        font-size: 0.78rem;
        font-weight: 700;
    }
    .pp-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        background: #fff;
        padding: 0.5rem;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        margin-bottom: 1.25rem;
    }
    .pp-tab-btn {
        border: 0;
        background: transparent;
        color: #475569;
        font-weight: 600;
        font-size: 0.875rem;
        padding: 0.6rem 1rem;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.18s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }
    .pp-tab-btn:hover {
        background: #f1f5f9;
        color: #0f766e;
    }
    .pp-tab-btn.active {
        background: #0f766e;
        color: #fff;
        box-shadow: 0 2px 8px rgba(15, 118, 110, 0.25);
    }
    .pp-tab-panel {
        display: none;
    }
    .pp-tab-panel.active {
        display: block;
    }
    .pp-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        margin-bottom: 1.25rem;
        overflow: hidden;
    }
    .pp-card-header {
        padding: 1rem 1.35rem;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
    }
    .pp-card-header h2 {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .pp-card-body {
        padding: 1.35rem;
    }
    .pp-form-grid {
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        gap: 1rem 1.25rem;
    }
    .pp-col-12 { grid-column: span 12; }
    .pp-col-8  { grid-column: span 8; }
    .pp-col-7  { grid-column: span 7; }
    .pp-col-6  { grid-column: span 6; }
    .pp-col-5  { grid-column: span 5; }
    .pp-col-4  { grid-column: span 4; }
    @media (max-width: 991px) {
        .pp-col-8, .pp-col-7, .pp-col-6, .pp-col-5, .pp-col-4 {
            grid-column: span 12;
        }
    }
    .pp-label {
        display: block;
        font-size: 0.84rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 0.35rem;
    }
    .pp-input, .pp-textarea, .pp-select {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0.55rem 0.78rem;
        font-family: inherit;
        font-size: 0.9rem;
        font-weight: 400;
        color: #0f172a;
        background: #fff;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .pp-input:focus, .pp-textarea:focus, .pp-select:focus {
        outline: none;
        border-color: #0f766e;
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.14);
    }
    .pp-help {
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 0.3rem;
    }

    /* Kotak Pratinjau Google Maps */
    .pp-map-box {
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        background: #f8fafc;
        padding: 0.9rem;
    }
    .pp-map-frame {
        width: 100%;
        height: 290px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #e2e8f0;
        display: block;
    }
    .pp-map-placeholder {
        padding: 1.65rem 1rem;
        text-align: center;
        border: 1px dashed #94a3b8;
        border-radius: 10px;
        background: #ffffff;
        color: #475569;
        font-size: 0.84rem;
    }

    /* Komponen Upload & Crop Foto Seragam Modul Admin */
    .pp-media-box {
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        background: #f8fafc;
        padding: 1rem;
        transition: all 0.2s ease;
    }
    .pp-media-box.dragover {
        border-color: #0f766e;
        background: #f0fdfa;
    }
    .pp-media-preview-wrap {
        position: relative;
        width: 100%;
        border-radius: 10px;
        overflow: hidden;
        background: #e2e8f0;
        border: 1px solid #cbd5e1;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.85rem;
    }
    .pp-media-preview-wrap.ratio-banner {
        aspect-ratio: 16 / 9;
        max-height: 240px;
    }
    .pp-media-preview-wrap.ratio-portrait {
        aspect-ratio: 3 / 4;
        max-height: 270px;
        max-width: 210px;
        margin-left: auto;
        margin-right: auto;
    }
    .pp-media-preview-wrap.ratio-og {
        aspect-ratio: 1200 / 630;
        max-height: 220px;
    }
    .pp-media-preview-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .pp-media-empty {
        text-align: center;
        padding: 1.5rem 1rem;
        color: #64748b;
    }
    .pp-media-empty-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: #e2e8f0;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.5rem;
        font-size: 1.25rem;
    }
    .pp-media-status {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.4rem;
        margin-bottom: 0.65rem;
        font-size: 0.78rem;
    }
    .pp-badge-info {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.2rem 0.6rem;
        border-radius: 999px;
        font-weight: 600;
        font-size: 0.75rem;
        background: #e2e8f0;
        color: #334155;
    }
    .pp-badge-info.cropped {
        background: #dcfce7;
        color: #166534;
    }
    .pp-badge-info.saved {
        background: #ccfbf1;
        color: #115e59;
    }
    .pp-media-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .pp-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        border-radius: 8px;
        padding: 0.52rem 0.95rem;
        font-size: 0.85rem;
        font-weight: 600;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.16s ease;
    }
    .pp-btn:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }
    .pp-btn-primary {
        background: #0f766e;
        color: #fff;
    }
    .pp-btn-primary:hover:not(:disabled) {
        background: #115e59;
        color: #fff;
    }
    .pp-btn-danger {
        background: #dc2626;
        color: #fff;
    }
    .pp-btn-danger:hover:not(:disabled) {
        background: #b91c1c;
        color: #fff;
    }
    .pp-btn-warning {
        background: #d97706;
        color: #fff;
    }
    .pp-btn-warning:hover:not(:disabled) {
        background: #b45309;
        color: #fff;
    }
    .pp-btn-outline {
        background: #fff;
        border-color: #cbd5e1;
        color: #334155;
    }
    .pp-btn-outline:hover:not(:disabled) {
        border-color: #0f766e;
        color: #0f766e;
        background: #f0fdfa;
    }
    .pp-btn-danger-outline {
        background: #fff;
        border-color: #fecaca;
        color: #dc2626;
    }
    .pp-btn-danger-outline:hover:not(:disabled) {
        background: #fef2f2;
        border-color: #ef4444;
        color: #b91c1c;
    }
    .pp-btn-sm {
        padding: 0.38rem 0.72rem;
        font-size: 0.8rem;
    }

    /* Switch toggle */
    .pp-switch-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.75rem 0.95rem;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
    }
    .pp-switch-label {
        font-weight: 600;
        font-size: 0.88rem;
        color: #1e293b;
    }
    .pp-switch-desc {
        font-size: 0.78rem;
        color: #64748b;
    }

    /* Tabel Menu & Drag-and-Drop Dropdown */
    .pp-menu-guide {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        background: #f0fdfa;
        border: 1px solid #99f6e4;
        color: #115e59;
        border-radius: 10px;
        padding: 0.65rem 0.95rem;
        margin-bottom: 0.95rem;
        font-size: 0.81rem;
    }
    .pp-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.86rem;
    }
    .pp-table th {
        background: #f1f5f9;
        color: #334155;
        font-weight: 700;
        text-align: left;
        padding: 0.65rem 0.75rem;
        border-bottom: 1px solid #cbd5e1;
        white-space: nowrap;
    }
    .pp-table td {
        padding: 0.58rem 0.7rem;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
        transition: background-color 0.14s ease;
    }
    .pp-menu-row.is-beranda td {
        background: #f8fafc;
    }
    .pp-submenu-row td {
        background: #f8fafc;
    }
    .pp-submenu-row.is-collapsed {
        display: none;
    }
    .pp-menu-row.is-dragging td {
        opacity: 0.45;
        background: #ecfdf5 !important;
    }
    .pp-menu-row.drop-before td {
        border-top: 3px solid #0f766e !important;
    }
    .pp-menu-row.drop-after td {
        border-bottom: 3px solid #0f766e !important;
    }
    .pp-menu-row.drop-indent td {
        background: #ccfbf1 !important;
        border-bottom: 3px dashed #0f766e !important;
    }
    .pp-drag-cell {
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .pp-drag-handle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 32px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        font-weight: 800;
        font-size: 0.95rem;
        cursor: grab;
        user-select: none;
        flex-shrink: 0;
    }
    .pp-drag-handle:hover {
        border-color: #0f766e;
        color: #0f766e;
        background: #f0fdfa;
    }
    .pp-drag-handle:active {
        cursor: grabbing;
    }
    .pp-lock-handle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 32px;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        background: #f1f5f9;
        color: #64748b;
        font-size: 0.82rem;
        flex-shrink: 0;
    }
    .pp-label-cell {
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }
    .pp-tree-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f766e;
        font-size: 0.78rem;
        font-weight: 800;
        cursor: pointer;
        flex-shrink: 0;
        transition: transform 0.15s ease, background-color 0.15s ease;
    }
    .pp-tree-toggle:hover {
        background: #f0fdfa;
        border-color: #0f766e;
    }
    .pp-tree-toggle.is-collapsed {
        transform: rotate(-90deg);
    }
    .pp-tree-toggle.is-hidden {
        visibility: hidden;
        pointer-events: none;
    }
    .pp-submenu-indent {
        padding-left: 1.85rem;
        position: relative;
        display: flex;
        align-items: center;
        gap: 0.45rem;
        width: 100%;
    }
    .pp-submenu-indent::before {
        content: "↳";
        position: absolute;
        left: 0.65rem;
        color: #0f766e;
        font-weight: 800;
        font-size: 0.95rem;
    }
    .pp-sub-count {
        display: inline-flex;
        align-items: center;
        padding: 0.14rem 0.48rem;
        border-radius: 999px;
        background: #e0f2fe;
        color: #0369a1;
        font-size: 0.7rem;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .pp-nest-btn {
        padding: 0.3rem 0.5rem;
        font-size: 0.78rem;
        line-height: 1;
        min-width: 30px;
    }

    /* Modal Cropper Interaktif */
    .pp-crop-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.78);
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .pp-crop-backdrop.open {
        display: flex;
    }
    .pp-crop-dialog {
        background: #fff;
        border-radius: 16px;
        width: 100%;
        max-width: 820px;
        max-height: 94vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
    }
    .pp-crop-header {
        padding: 0.95rem 1.25rem;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #f8fafc;
    }
    .pp-crop-header h3 {
        margin: 0;
        font-size: 1.02rem;
        font-weight: 700;
        color: #0f172a;
    }
    .pp-crop-close {
        background: none;
        border: 0;
        font-size: 1.4rem;
        line-height: 1;
        color: #64748b;
        cursor: pointer;
    }
    .pp-crop-toolbar {
        padding: 0.65rem 1.25rem;
        background: #fff;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
    }
    .pp-ratio-group {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
    }
    .pp-ratio-btn {
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        border-radius: 6px;
        padding: 0.3rem 0.62rem;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
    }
    .pp-ratio-btn.active {
        background: #0f766e;
        border-color: #0f766e;
        color: #fff;
    }
    .pp-crop-stage {
        position: relative;
        background: #0f172a;
        flex: 1;
        min-height: 320px;
        max-height: 56vh;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        user-select: none;
        touch-action: none;
    }
    #ppCropCanvas {
        display: block;
        max-width: 100%;
        max-height: 56vh;
        cursor: crosshair;
    }
    .pp-crop-controls {
        padding: 0.75rem 1.25rem;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .pp-crop-footer {
        padding: 0.85rem 1.25rem;
        background: #fff;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.65rem;
    }
    .pp-alert {
        padding: 0.85rem 1.1rem;
        border-radius: 10px;
        margin-bottom: 1rem;
        font-size: 0.88rem;
        font-weight: 500;
    }
    .pp-alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #86efac;
    }
    .pp-alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fca5a5;
    }

    /* ========================================================= */
    /* MODAL DIALOG KONFIRMASI & NOTIFIKASI KUSTOM MODERN        */
    /* ========================================================= */
    .pp-dialog-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.64);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 10500;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .pp-dialog-backdrop.open {
        display: flex;
        animation: ppDialogFadeIn 0.18s ease-out;
    }
    @keyframes ppDialogFadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes ppDialogScaleIn {
        from { opacity: 0; transform: translateY(10px) scale(0.96); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .pp-dialog-card {
        background: #ffffff;
        border-radius: 18px;
        width: 100%;
        max-width: 440px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 24px 54px -12px rgba(15, 23, 42, 0.38);
        overflow: hidden;
        animation: ppDialogScaleIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .pp-dialog-top-accent {
        height: 4px;
        width: 100%;
        background: #0f766e;
    }
    .pp-dialog-card.variant-danger .pp-dialog-top-accent {
        background: #dc2626;
    }
    .pp-dialog-card.variant-warning .pp-dialog-top-accent {
        background: #d97706;
    }
    .pp-dialog-body {
        padding: 1.55rem 1.5rem 1.25rem;
        text-align: center;
    }
    .pp-dialog-icon-wrap {
        width: 58px;
        height: 58px;
        border-radius: 16px;
        margin: 0 auto 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f0fdfa;
        color: #0f766e;
        border: 1px solid #99f6e4;
    }
    .pp-dialog-card.variant-danger .pp-dialog-icon-wrap {
        background: #fef2f2;
        color: #dc2626;
        border-color: #fecaca;
    }
    .pp-dialog-card.variant-warning .pp-dialog-icon-wrap {
        background: #fffbeb;
        color: #d97706;
        border-color: #fde68a;
    }
    .pp-dialog-badge {
        display: inline-block;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.18rem 0.62rem;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
        margin-bottom: 0.55rem;
    }
    .pp-dialog-title {
        margin: 0 0 0.5rem;
        font-size: 1.12rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.35;
    }
    .pp-dialog-message {
        margin: 0;
        font-size: 0.88rem;
        color: #475569;
        line-height: 1.55;
    }
    .pp-dialog-target-box {
        margin-top: 0.85rem;
        padding: 0.6rem 0.85rem;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 0.84rem;
        font-weight: 600;
        color: #1e293b;
        word-break: break-word;
    }
    .pp-dialog-footer {
        padding: 0.95rem 1.5rem 1.35rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.65rem;
    }
    .pp-dialog-footer .pp-btn {
        flex: 1;
        padding: 0.62rem 1rem;
        font-size: 0.88rem;
        border-radius: 10px;
    }
    .pp-spinner {
        width: 15px;
        height: 15px;
        border: 2px solid rgba(255, 255, 255, 0.35);
        border-top-color: #ffffff;
        border-radius: 50%;
        display: inline-block;
        animation: ppSpin 0.7s linear infinite;
    }
    @keyframes ppSpin {
        to { transform: rotate(360deg); }
    }
</style>

<div class="container-fluid pp-wrap" id="ppPortalPublikRoot">
    <div class="pp-header-bar d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1><?= esc($judul_halaman ?? 'Pengaturan Portal Publik ' . $sebutanDesa) ?></h1>
            <p>Kelola tampilan beranda, sambutan pimpinan, menu navigasi, statistik publik, dan identitas SEO <?= esc(trim($sebutanDesa . ' ' . $namaDesa)) ?>.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('/') ?>" target="_blank" rel="noopener" class="pp-btn pp-btn-outline">
                Lihat Portal Publik ↗
            </a>
        </div>
    </div>

    <!-- Bilah Sinkronisasi Logo Desa & Favicon dari Pengaturan Desa -->
    <div class="pp-sync-strip">
        <div class="d-flex align-items-center gap-3">
            <?php if ($logoDesaUrl !== ''): ?>
                <img src="<?= esc($logoDesaUrl) ?>" alt="Logo <?= esc(trim($sebutanDesa . ' ' . $namaDesa)) ?>" style="width:44px;height:44px;object-fit:contain;border:1px solid #e2e8f0;border-radius:9px;padding:3px;background:#fff;">
            <?php else: ?>
                <div style="width:44px;height:44px;border-radius:9px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.75rem;color:#64748b;">LOGO</div>
            <?php endif; ?>
            <div>
                <div class="fw-semibold text-dark" style="font-size:0.92rem;">
                    Identitas Visual: <?= esc(trim($sebutanDesa . ' ' . $namaDesa)) ?>
                </div>
                <div class="text-muted" style="font-size:0.79rem;">
                    Logo <?= esc($sebutanDesa) ?> &amp; Favicon diambil otomatis dari modul <strong>Pengaturan Desa</strong>.
                    <?php if ($faviconDesaUrl !== ''): ?>
                        <span style="margin-left:0.5rem;">Favicon aktif: <img src="<?= esc($faviconDesaUrl) ?>" alt="Favicon" style="width:15px;height:15px;object-fit:contain;vertical-align:middle;"></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <span class="pp-sync-pill">✓ Tersinkron Otomatis dengan Pengaturan Desa</span>
    </div>

    <?php if (session()->getFlashdata('sukses')): ?>
        <div class="pp-alert pp-alert-success">
            <?= esc((string) session()->getFlashdata('sukses')) ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="pp-alert pp-alert-error">
            <?= esc((string) session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <!-- Navigasi Tab -->
    <div class="pp-tabs" role="tablist">
        <button type="button" class="pp-tab-btn active" data-tab="tab-tampilan">1. Tampilan &amp; Hero</button>
        <button type="button" class="pp-tab-btn" data-tab="tab-sambutan">2. Sambutan &amp; Profil</button>
        <button type="button" class="pp-tab-btn" data-tab="tab-menu">3. Menu &amp; Navigasi</button>
        <button type="button" class="pp-tab-btn" data-tab="tab-statistik">4. Statistik &amp; Widget</button>
        <button type="button" class="pp-tab-btn" data-tab="tab-kontak">5. Kontak, Peta &amp; SEO</button>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 1: TAMPILAN & HERO BANNER                             -->
    <!-- ========================================================= -->
    <div id="tab-tampilan" class="pp-tab-panel active">
        <form action="<?= site_url('admin/pengaturan-publik/simpan-umum') ?>"
              method="post"
              enctype="multipart/form-data"
              class="pp-confirm-form"
              data-confirm-type="save"
              data-confirm-badge="Tab 1 • Tampilan & Hero"
              data-confirm-title="Simpan Pengaturan Tampilan & Hero?"
              data-confirm-message="Perubahan warna tema, gambar banner hero, tombol utama, dan teks berjalan akan diterapkan ke portal publik."
              data-confirm-btn="Ya, Simpan Tampilan">
            <?= csrf_field() ?>
            <div class="pp-card">
                <div class="pp-card-header">
                    <h2>Tampilan Beranda, Warna Tema &amp; Hero Banner</h2>
                </div>
                <div class="pp-card-body">
                    <div class="pp-form-grid">
                        <!-- Upload + Crop Hero Gambar -->
                        <div class="pp-col-5">
                            <label class="pp-label">Gambar Latar / Banner Hero Beranda</label>
                            <div class="pp-media-box" data-media-key="hero_gambar" data-ratio="1.7778" data-max-width="1920" data-title="Crop Gambar Banner Hero (16:9)">
                                <div class="pp-media-status">
                                    <span class="pp-badge-info <?= $urlHero !== '' ? 'saved' : '' ?>" id="status-hero_gambar">
                                        <?= $urlHero !== '' ? 'Tersimpan di server' : 'Belum ada gambar' ?>
                                    </span>
                                    <span class="text-muted" id="dim-hero_gambar">Rasio ideal 16:9 (1920×1080)</span>
                                </div>

                                <div class="pp-media-preview-wrap ratio-banner" id="preview-wrap-hero_gambar">
                                    <?php if ($urlHero !== ''): ?>
                                        <img src="<?= esc($urlHero) ?>" alt="Banner Hero" id="img-preview-hero_gambar" data-original-src="<?= esc($urlHero) ?>">
                                    <?php else: ?>
                                        <div class="pp-media-empty" id="empty-hero_gambar">
                                            <div class="pp-media-empty-icon">🖼️</div>
                                            <div class="fw-semibold text-dark">Tarik foto ke sini atau pilih berkas</div>
                                            <div class="pp-help">JPG, PNG, WEBP • Otomatis masuk ke editor crop sebelum diunggah</div>
                                        </div>
                                        <img src="" alt="Preview Hero" id="img-preview-hero_gambar" style="display:none;" data-original-src="">
                                    <?php endif; ?>
                                </div>

                                <input type="file" name="hero_gambar" id="input-hero_gambar" accept="image/jpeg,image/png,image/webp" style="display:none;">
                                <input type="hidden" name="hero_gambar_cropped_data" id="cropped-hero_gambar" value="">

                                <div class="pp-media-actions">
                                    <button type="button" class="pp-btn pp-btn-primary pp-btn-sm btn-pilih-crop" data-target="hero_gambar" <?= $bolehUbah ? '' : 'disabled' ?>>
                                        Pilih &amp; Crop Foto
                                    </button>
                                    <button type="button" class="pp-btn pp-btn-outline pp-btn-sm btn-recrop" data-target="hero_gambar" <?= ($urlHero !== '' && $bolehUbah) ? '' : 'style="display:none;"' ?>>
                                        Crop Ulang
                                    </button>
                                    <?php if ($urlHero !== '' && $bolehUbah): ?>
                                        <a href="<?= site_url('admin/pengaturan-publik/hapus-media/hero_gambar') ?>"
                                           class="pp-btn pp-btn-danger-outline pp-btn-sm pp-btn-hapus-media"
                                           data-confirm-badge="Hapus Media"
                                           data-confirm-title="Hapus Gambar Banner Hero?"
                                           data-confirm-message="Gambar latar hero beranda saat ini akan dihapus secara permanen dari server.">
                                            Hapus
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Pengaturan Teks & Warna Hero -->
                        <div class="pp-col-7">
                            <div class="pp-form-grid">
                                <div class="pp-col-6">
                                    <label class="pp-label" for="warna_utama_publik">Warna Utama Portal</label>
                                    <div class="d-flex gap-2 align-items-center">
                                        <input type="color" id="warna_utama_publik" name="warna_utama_publik" value="<?= esc($val('warna_utama_publik', '#0f766e')) ?>" style="width:48px;height:38px;border:1px solid #cbd5e1;border-radius:8px;padding:2px;" oninput="document.getElementById('warna_utama_teks').value=this.value">
                                        <input type="text" id="warna_utama_teks" class="pp-input" value="<?= esc($val('warna_utama_publik', '#0f766e')) ?>" readonly>
                                    </div>
                                </div>
                                <div class="pp-col-6">
                                    <label class="pp-label" for="warna_aksen_publik">Warna Aksen / Sorotan</label>
                                    <div class="d-flex gap-2 align-items-center">
                                        <input type="color" id="warna_aksen_publik" name="warna_aksen_publik" value="<?= esc($val('warna_aksen_publik', '#d97706')) ?>" style="width:48px;height:38px;border:1px solid #cbd5e1;border-radius:8px;padding:2px;" oninput="document.getElementById('warna_aksen_teks').value=this.value">
                                        <input type="text" id="warna_aksen_teks" class="pp-input" value="<?= esc($val('warna_aksen_publik', '#d97706')) ?>" readonly>
                                    </div>
                                </div>

                                <div class="pp-col-12">
                                    <label class="pp-label" for="hero_badge">Teks Lencana (Badge) di Atas Judul Hero</label>
                                    <input type="text" id="hero_badge" name="hero_badge" class="pp-input" value="<?= esc($val('hero_badge')) ?>">
                                </div>

                                <div class="pp-col-12">
                                    <label class="pp-label" for="hero_judul">Judul Utama Hero Beranda</label>
                                    <input type="text" id="hero_judul" name="hero_judul" class="pp-input" value="<?= esc($val('hero_judul')) ?>">
                                </div>

                                <div class="pp-col-12">
                                    <label class="pp-label" for="hero_subjudul">Subjudul / Deskripsi Singkat Hero</label>
                                    <textarea id="hero_subjudul" name="hero_subjudul" rows="2" class="pp-input"><?= esc($val('hero_subjudul')) ?></textarea>
                                </div>

                                <div class="pp-col-6">
                                    <label class="pp-label" for="hero_tombol_utama_teks">Teks Tombol Utama</label>
                                    <input type="text" id="hero_tombol_utama_teks" name="hero_tombol_utama_teks" class="pp-input" value="<?= esc($val('hero_tombol_utama_teks')) ?>">
                                </div>
                                <div class="pp-col-6">
                                    <label class="pp-label" for="hero_tombol_utama_url">URL Tujuan Tombol Utama</label>
                                    <input type="text" id="hero_tombol_utama_url" name="hero_tombol_utama_url" class="pp-input" autocapitalize="off" autocorrect="off" spellcheck="false" value="<?= esc($val('hero_tombol_utama_url')) ?>">
                                </div>

                                <div class="pp-col-6">
                                    <label class="pp-label" for="hero_tombol_kedua_teks">Teks Tombol Kedua</label>
                                    <input type="text" id="hero_tombol_kedua_teks" name="hero_tombol_kedua_teks" class="pp-input" value="<?= esc($val('hero_tombol_kedua_teks')) ?>">
                                </div>
                                <div class="pp-col-6">
                                    <label class="pp-label" for="hero_tombol_kedua_url">URL Tujuan Tombol Kedua</label>
                                    <input type="text" id="hero_tombol_kedua_url" name="hero_tombol_kedua_url" class="pp-input" autocapitalize="off" autocorrect="off" spellcheck="false" value="<?= esc($val('hero_tombol_kedua_url')) ?>">
                                </div>
                            </div>
                        </div>

                        <div class="pp-col-12">
                            <div class="pp-switch-row mb-2">
                                <div>
                                    <div class="pp-switch-label">Tampilkan Teks Berjalan (Running Text / Pengumuman Singkat)</div>
                                    <div class="pp-switch-desc">Menampilkan bilah informasi berjalan di bagian atas beranda portal publik.</div>
                                </div>
                                <input type="checkbox" name="running_text_aktif" value="1" <?= $val('running_text_aktif', '1') === '1' ? 'checked' : '' ?> style="width:20px;height:20px;">
                            </div>
                            <label class="pp-label" for="running_text_isi">Isi Teks Berjalan</label>
                            <input type="text" id="running_text_isi" name="running_text_isi" class="pp-input" value="<?= esc($val('running_text_isi')) ?>">
                        </div>
                    </div>

                    <?php if ($bolehUbah): ?>
                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="pp-btn pp-btn-primary">Simpan Tampilan &amp; Hero</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 2: SAMBUTAN PIMPINAN & PROFIL PUBLIK                  -->
    <!-- ========================================================= -->
    <div id="tab-sambutan" class="pp-tab-panel">
        <form action="<?= site_url('admin/pengaturan-publik/simpan-sambutan') ?>"
              method="post"
              enctype="multipart/form-data"
              class="pp-confirm-form"
              data-confirm-type="save"
              data-confirm-badge="Tab 2 • Sambutan & Profil"
              data-confirm-title="Simpan Sambutan & Profil <?= esc($sebutanDesa) ?>?"
              data-confirm-message="Perubahan foto pimpinan, kata sambutan, jam pelayanan, serta visi dan misi akan disimpan ke portal publik."
              data-confirm-btn="Ya, Simpan Sambutan">
            <?= csrf_field() ?>
            <div class="pp-card">
                <div class="pp-card-header">
                    <h2>Kata Sambutan Pimpinan &amp; Profil <?= esc($sebutanDesa) ?></h2>
                </div>
                <div class="pp-card-body">
                    <div class="pp-form-grid">
                        <div class="pp-col-12">
                            <div class="pp-switch-row">
                                <div>
                                    <div class="pp-switch-label">Aktifkan Seksi Kata Sambutan Pimpinan di Beranda</div>
                                    <div class="pp-switch-desc">Menampilkan foto dan pesan sambutan pimpinan pemerintahan di halaman depan.</div>
                                </div>
                                <input type="checkbox" name="sambutan_aktif" value="1" <?= $val('sambutan_aktif', '1') === '1' ? 'checked' : '' ?> style="width:20px;height:20px;">
                            </div>
                        </div>

                        <!-- Upload + Crop Foto Pimpinan -->
                        <div class="pp-col-4">
                            <label class="pp-label">Foto Pimpinan (<?= $sebutanDesa === 'Gampong' ? 'Keuchik' : 'Kepala Desa' ?>)</label>
                            <div class="pp-media-box" data-media-key="sambutan_foto" data-ratio="0.75" data-max-width="800" data-title="Crop Foto Pimpinan (Potret 3:4)">
                                <div class="pp-media-status">
                                    <span class="pp-badge-info <?= $urlFotoPimpinan !== '' ? 'saved' : '' ?>" id="status-sambutan_foto">
                                        <?= $urlFotoPimpinan !== '' ? 'Tersimpan di server' : 'Belum ada foto' ?>
                                    </span>
                                    <span class="text-muted" id="dim-sambutan_foto">Potret 3:4 / 1:1</span>
                                </div>

                                <div class="pp-media-preview-wrap ratio-portrait" id="preview-wrap-sambutan_foto">
                                    <?php if ($urlFotoPimpinan !== ''): ?>
                                        <img src="<?= esc($urlFotoPimpinan) ?>" alt="Foto Pimpinan" id="img-preview-sambutan_foto" data-original-src="<?= esc($urlFotoPimpinan) ?>">
                                    <?php else: ?>
                                        <div class="pp-media-empty" id="empty-sambutan_foto">
                                            <div class="pp-media-empty-icon">👤</div>
                                            <div class="fw-semibold text-dark">Pilih atau tarik foto pimpinan</div>
                                            <div class="pp-help">Posisikan wajah pas di bingkai crop</div>
                                        </div>
                                        <img src="" alt="Preview Pimpinan" id="img-preview-sambutan_foto" style="display:none;" data-original-src="">
                                    <?php endif; ?>
                                </div>

                                <input type="file" name="sambutan_foto" id="input-sambutan_foto" accept="image/jpeg,image/png,image/webp" style="display:none;">
                                <input type="hidden" name="sambutan_foto_cropped_data" id="cropped-sambutan_foto" value="">

                                <div class="pp-media-actions justify-content-center">
                                    <button type="button" class="pp-btn pp-btn-primary pp-btn-sm btn-pilih-crop" data-target="sambutan_foto" <?= $bolehUbah ? '' : 'disabled' ?>>
                                        Pilih &amp; Crop Foto
                                    </button>
                                    <button type="button" class="pp-btn pp-btn-outline pp-btn-sm btn-recrop" data-target="sambutan_foto" <?= ($urlFotoPimpinan !== '' && $bolehUbah) ? '' : 'style="display:none;"' ?>>
                                        Crop Ulang
                                    </button>
                                    <?php if ($urlFotoPimpinan !== '' && $bolehUbah): ?>
                                        <a href="<?= site_url('admin/pengaturan-publik/hapus-media/sambutan_foto') ?>"
                                           class="pp-btn pp-btn-danger-outline pp-btn-sm pp-btn-hapus-media"
                                           data-confirm-badge="Hapus Media"
                                           data-confirm-title="Hapus Foto Pimpinan?"
                                           data-confirm-message="Foto pimpinan saat ini akan dihapus secara permanen dari server.">
                                            Hapus
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Form Sambutan & Visi Misi -->
                        <div class="pp-col-8">
                            <div class="pp-form-grid">
                                <div class="pp-col-12">
                                    <label class="pp-label" for="sambutan_judul">Judul Seksi Sambutan</label>
                                    <input type="text" id="sambutan_judul" name="sambutan_judul" class="pp-input" value="<?= esc($val('sambutan_judul')) ?>">
                                </div>

                                <div class="pp-col-6">
                                    <label class="pp-label" for="sambutan_nama_pimpinan">Nama Lengkap Pimpinan</label>
                                    <div class="d-flex gap-2">
                                        <input type="text" id="sambutan_nama_pimpinan" name="sambutan_nama_pimpinan" class="pp-input" value="<?= esc($val('sambutan_nama_pimpinan', (string) ($namaPimpinanAktif ?? ''))) ?>">
                                        <?php if (! empty($namaPimpinanAktif)): ?>
                                            <button type="button" class="pp-btn pp-btn-outline pp-btn-sm" id="btnIsiNamaPimpinan" data-nama="<?= esc($namaPimpinanAktif) ?>" title="Ambil dari data perangkat aktif">
                                                Isi Otomatis
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="pp-col-6">
                                    <label class="pp-label" for="sambutan_jabatan_pimpinan">Jabatan Pimpinan</label>
                                    <input type="text" id="sambutan_jabatan_pimpinan" name="sambutan_jabatan_pimpinan" class="pp-input" value="<?= esc($val('sambutan_jabatan_pimpinan')) ?>">
                                </div>

                                <div class="pp-col-12">
                                    <label class="pp-label" for="sambutan_isi">Teks Kata Sambutan</label>
                                    <textarea id="sambutan_isi" name="sambutan_isi" rows="5" class="pp-input"><?= esc($val('sambutan_isi')) ?></textarea>
                                </div>

                                <div class="pp-col-12">
                                    <label class="pp-label" for="jam_pelayanan_publik">Jam Pelayanan Kantor</label>
                                    <input type="text" id="jam_pelayanan_publik" name="jam_pelayanan_publik" class="pp-input" value="<?= esc($val('jam_pelayanan_publik')) ?>">
                                </div>
                            </div>
                        </div>

                        <div class="pp-col-12">
                            <label class="pp-label" for="profil_ringkas_publik">Ringkasan Profil &amp; Sejarah Singkat <?= esc($sebutanDesa) ?></label>
                            <textarea id="profil_ringkas_publik" name="profil_ringkas_publik" rows="3" class="pp-input"><?= esc($val('profil_ringkas_publik')) ?></textarea>
                        </div>

                        <div class="pp-col-6">
                            <label class="pp-label" for="visi_publik">Visi Pemerintahan</label>
                            <textarea id="visi_publik" name="visi_publik" rows="4" class="pp-input"><?= esc($val('visi_publik')) ?></textarea>
                        </div>

                        <div class="pp-col-6">
                            <label class="pp-label" for="misi_publik">Misi Pemerintahan</label>
                            <textarea id="misi_publik" name="misi_publik" rows="4" class="pp-input"><?= esc($val('misi_publik')) ?></textarea>
                        </div>
                    </div>

                    <?php if ($bolehUbah): ?>
                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="pp-btn pp-btn-primary">Simpan Sambutan &amp; Profil</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 3: MENU & NAVIGASI PORTAL PUBLIK                      -->
    <!-- ========================================================= -->
    <div id="tab-menu" class="pp-tab-panel">
        <div class="pp-card">
            <div class="pp-card-header">
                <h2>Struktur Menu Navigasi, Dropdown &amp; Seksi Beranda</h2>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="pp-btn pp-btn-outline pp-btn-sm" id="ppBtnToggleAllDropdown">
                        Tutup / Buka Semua Dropdown
                    </button>
                    <?php if ($bolehUbah): ?>
                        <form action="<?= site_url('admin/pengaturan-publik/reset-menu') ?>"
                              method="post"
                              class="pp-confirm-form"
                              data-confirm-type="warning"
                              data-confirm-badge="Reset Navigasi"
                              data-confirm-title="Reset Menu ke Susunan Bawaan?"
                              data-confirm-message="Seluruh perubahan urutan dan menu kustom akan dikembalikan ke susunan awal bawaan sistem."
                              data-confirm-btn="Ya, Reset Menu">
                            <?= csrf_field() ?>
                            <button type="submit" class="pp-btn pp-btn-outline pp-btn-sm">Reset Menu Bawaan</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <div class="pp-card-body">
                <div class="pp-menu-guide">
                    <div>
                        <strong>Panduan Pengaturan Menu:</strong> Tarik ikon <strong>⋮⋮</strong> ke atas/bawah untuk mengurutkan menu, atau geser ke kanan / pilih <strong>Penempatan Dropdown</strong> untuk menjadikan submenu. Semua menu dapat diubah dan dihapus kecuali <strong>Beranda</strong>.
                    </div>
                    <span style="font-weight:700;white-space:nowrap;">Jangan lupa klik Simpan Pengaturan Menu</span>
                </div>

                <form action="<?= site_url('admin/pengaturan-publik/simpan-menu') ?>"
                      method="post"
                      id="ppFormSimpanMenu"
                      class="pp-confirm-form"
                      data-confirm-type="save"
                      data-confirm-badge="Tab 3 • Menu & Navigasi"
                      data-confirm-title="Simpan Pengaturan Menu & Dropdown?"
                      data-confirm-message="Urutan menu, struktur dropdown submenu, URL tujuan, dan visibilitas beranda akan diperbarui."
                      data-confirm-btn="Ya, Simpan Menu">
                    <?= csrf_field() ?>
                    <div class="table-responsive">
                        <table class="pp-table" id="ppMenuTable">
                            <thead>
                                <tr>
                                    <th style="width:105px;">Urutan</th>
                                    <th style="min-width:240px;">Label Menu &amp; Dropdown</th>
                                    <th style="width:195px;">Penempatan / Induk</th>
                                    <th style="min-width:185px;">URL Tujuan</th>
                                    <th style="width:65px;text-align:center;">Aktif</th>
                                    <th style="width:85px;text-align:center;">Beranda</th>
                                    <th style="width:75px;text-align:center;">Tab Baru</th>
                                    <th style="width:125px;text-align:center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="ppMenuTbody">
                                <?php
                                $daftarOpsiInduk = [];
                                foreach (($menuIndukList ?? []) as $calonInduk) {
                                    if (! $isMenuBeranda($calonInduk)) {
                                        $daftarOpsiInduk[] = [
                                            'kode'  => (string) ($calonInduk['kode_modul'] ?? ''),
                                            'label' => str_replace('{sebutan_desa}', $sebutanDesa, (string) ($calonInduk['label_menu'] ?? '')),
                                        ];
                                    }
                                }
                                ?>
                                <?php foreach (($menuIndukList ?? []) as $induk): ?>
                                    <?php
                                    $idInduk    = (int) $induk['id'];
                                    $kodeInduk  = (string) ($induk['kode_modul'] ?? 'menu_' . $idInduk);
                                    $berandaRow = $isMenuBeranda($induk);
                                    $subsInduk  = is_array($submenuMap[$kodeInduk] ?? null) ? $submenuMap[$kodeInduk] : [];
                                    ?>
                                    <tr class="pp-menu-row <?= $berandaRow ? 'is-beranda' : '' ?>"
                                        data-id="<?= $idInduk ?>"
                                        data-kode="<?= esc($kodeInduk) ?>"
                                        data-is-beranda="<?= $berandaRow ? '1' : '0' ?>"
                                        data-level="0"
                                        data-parent-kode=""
                                        draggable="<?= ($bolehUbah && ! $berandaRow) ? 'true' : 'false' ?>">
                                        <td>
                                            <div class="pp-drag-cell">
                                                <?php if ($berandaRow || ! $bolehUbah): ?>
                                                    <span class="pp-lock-handle" title="Menu Beranda terkunci di posisi utama">🔒</span>
                                                <?php else: ?>
                                                    <span class="pp-drag-handle" title="Tarik untuk memindahkan urutan atau geser ke kanan untuk jadikan dropdown">⋮⋮</span>
                                                <?php endif; ?>
                                                <input type="number" name="menu[<?= $idInduk ?>][urutan]" value="<?= (int) $induk['urutan'] ?>" min="1" class="pp-input pp-menu-urutan" style="padding:0.35rem 0.45rem;" <?= ($berandaRow || ! $bolehUbah) ? 'readonly' : '' ?>>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="pp-label-cell">
                                                <button type="button"
                                                        class="pp-tree-toggle <?= empty($subsInduk) ? 'is-hidden' : '' ?>"
                                                        data-parent-kode="<?= esc($kodeInduk) ?>"
                                                        title="Buka / Tutup Submenu Dropdown">▾</button>
                                                <div style="flex:1;min-width:0;">
                                                    <div class="d-flex align-items-center gap-1">
                                                        <input type="text"
                                                               name="menu[<?= $idInduk ?>][label_menu]"
                                                               value="<?= esc((string) $induk['label_menu']) ?>"
                                                               class="pp-input pp-menu-label-input"
                                                               style="padding:0.35rem 0.6rem;font-weight:600;<?= $berandaRow ? 'background:#f1f5f9;color:#475569;' : '' ?>"
                                                               <?= ($berandaRow || ! $bolehUbah) ? 'readonly' : '' ?>>
                                                        <span class="pp-sub-count" style="<?= empty($subsInduk) ? 'display:none;' : '' ?>">
                                                            <?= count($subsInduk) ?> dropdown
                                                        </span>
                                                    </div>
                                                    <?php if (! empty($induk['keterangan'])): ?>
                                                        <div class="pp-help"><?= esc((string) $induk['keterangan']) ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($berandaRow): ?>
                                                <span class="pp-badge-info saved">Menu Utama (Tetap)</span>
                                                <input type="hidden" name="menu[<?= $idInduk ?>][induk_kode]" value="">
                                            <?php else: ?>
                                                <select name="menu[<?= $idInduk ?>][induk_kode]" class="pp-select pp-menu-parent-select" style="padding:0.35rem 0.55rem;font-size:0.82rem;" <?= $bolehUbah ? '' : 'disabled' ?>>
                                                    <option value="" selected>Menu Utama</option>
                                                    <?php foreach ($daftarOpsiInduk as $opsi): ?>
                                                        <?php if ($opsi['kode'] !== '' && $opsi['kode'] !== $kodeInduk): ?>
                                                            <option value="<?= esc($opsi['kode']) ?>">↳ Dropdown: <?= esc($opsi['label']) ?></option>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($berandaRow): ?>
                                                <input type="text" name="menu[<?= $idInduk ?>][url_tujuan]" value="<?= esc((string) $induk['url_tujuan']) ?>" class="pp-input" readonly style="padding:0.35rem 0.6rem;background:#f1f5f9;color:#64748b;">
                                            <?php else: ?>
                                                <input type="text" name="menu[<?= $idInduk ?>][url_tujuan]" value="<?= esc((string) $induk['url_tujuan']) ?>" class="pp-input" autocapitalize="off" autocorrect="off" spellcheck="false" style="padding:0.35rem 0.6rem;" <?= $bolehUbah ? '' : 'readonly' ?>>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:center;">
                                            <?php if ($berandaRow): ?>
                                                <input type="checkbox" checked disabled title="Menu Beranda selalu aktif">
                                                <input type="hidden" name="menu[<?= $idInduk ?>][aktif]" value="1">
                                            <?php else: ?>
                                                <input type="checkbox" name="menu[<?= $idInduk ?>][aktif]" value="1" <?= (int) $induk['aktif'] === 1 ? 'checked' : '' ?> <?= $bolehUbah ? '' : 'disabled' ?>>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:center;">
                                            <?php if ($berandaRow): ?>
                                                <input type="checkbox" checked disabled>
                                                <input type="hidden" name="menu[<?= $idInduk ?>][tampil_beranda]" value="1">
                                            <?php else: ?>
                                                <input type="checkbox" name="menu[<?= $idInduk ?>][tampil_beranda]" value="1" <?= (int) $induk['tampil_beranda'] === 1 ? 'checked' : '' ?> <?= $bolehUbah ? '' : 'disabled' ?>>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:center;">
                                            <input type="checkbox" name="menu[<?= $idInduk ?>][buka_tab_baru]" value="1" <?= (int) $induk['buka_tab_baru'] === 1 ? 'checked' : '' ?> <?= ($berandaRow || ! $bolehUbah) ? 'disabled' : '' ?>>
                                        </td>
                                        <td style="text-align:center;white-space:nowrap;">
                                            <?php if ($berandaRow): ?>
                                                <span class="pp-badge-info" style="font-size:0.72rem;">🔒 Terkunci</span>
                                            <?php elseif ($bolehUbah): ?>
                                                <div class="d-flex justify-content-center align-items-center gap-1">
                                                    <button type="button" class="pp-btn pp-btn-outline pp-btn-sm pp-nest-btn" data-action="indent" title="Jadikan Dropdown Submenu dari menu di atasnya">↳</button>
                                                    <a href="<?= site_url('admin/pengaturan-publik/hapus-menu/' . $idInduk) ?>"
                                                       class="pp-btn pp-btn-danger-outline pp-btn-sm pp-btn-hapus-menu"
                                                       data-label="<?= esc((string) $induk['label_menu']) ?>">Hapus</a>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size:0.75rem;">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>

                                    <?php foreach ($subsInduk as $sub): ?>
                                        <?php
                                        $idSub      = (int) $sub['id'];
                                        $kodeSub    = (string) ($sub['kode_modul'] ?? 'sub_' . $idSub);
                                        $parentKode = (string) ($sub['induk_kode'] ?? $kodeInduk);
                                        ?>
                                        <tr class="pp-menu-row pp-submenu-row"
                                            data-id="<?= $idSub ?>"
                                            data-kode="<?= esc($kodeSub) ?>"
                                            data-is-beranda="0"
                                            data-level="1"
                                            data-parent-kode="<?= esc($parentKode) ?>"
                                            draggable="<?= $bolehUbah ? 'true' : 'false' ?>">
                                            <td>
                                                <div class="pp-drag-cell">
                                                    <?php if ($bolehUbah): ?>
                                                        <span class="pp-drag-handle" title="Tarik untuk memindahkan urutan atau geser ke kiri untuk jadikan menu utama">⋮⋮</span>
                                                    <?php else: ?>
                                                        <span class="pp-lock-handle">•</span>
                                                    <?php endif; ?>
                                                    <input type="number" name="menu[<?= $idSub ?>][urutan]" value="<?= (int) $sub['urutan'] ?>" min="1" class="pp-input pp-menu-urutan" style="padding:0.35rem 0.45rem;" <?= $bolehUbah ? '' : 'readonly' ?>>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="pp-label-cell">
                                                    <button type="button" class="pp-tree-toggle is-hidden" data-parent-kode="<?= esc($kodeSub) ?>">▾</button>
                                                    <div class="pp-submenu-indent">
                                                        <input type="text"
                                                               name="menu[<?= $idSub ?>][label_menu]"
                                                               value="<?= esc((string) $sub['label_menu']) ?>"
                                                               class="pp-input pp-menu-label-input"
                                                               style="padding:0.35rem 0.6rem;"
                                                               <?= $bolehUbah ? '' : 'readonly' ?>>
                                                        <span class="pp-sub-count" style="display:none;">0 dropdown</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <select name="menu[<?= $idSub ?>][induk_kode]" class="pp-select pp-menu-parent-select" style="padding:0.35rem 0.55rem;font-size:0.82rem;" <?= $bolehUbah ? '' : 'disabled' ?>>
                                                    <option value="">Menu Utama</option>
                                                    <?php foreach ($daftarOpsiInduk as $opsi): ?>
                                                        <?php if ($opsi['kode'] !== '' && $opsi['kode'] !== $kodeSub): ?>
                                                            <option value="<?= esc($opsi['kode']) ?>" <?= $opsi['kode'] === $parentKode ? 'selected' : '' ?>>
                                                                ↳ Dropdown: <?= esc($opsi['label']) ?>
                                                            </option>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" name="menu[<?= $idSub ?>][url_tujuan]" value="<?= esc((string) $sub['url_tujuan']) ?>" class="pp-input" autocapitalize="off" autocorrect="off" spellcheck="false" style="padding:0.35rem 0.6rem;" <?= $bolehUbah ? '' : 'readonly' ?>>
                                            </td>
                                            <td style="text-align:center;">
                                                <input type="checkbox" name="menu[<?= $idSub ?>][aktif]" value="1" <?= (int) $sub['aktif'] === 1 ? 'checked' : '' ?> <?= $bolehUbah ? '' : 'disabled' ?>>
                                            </td>
                                            <td style="text-align:center;">
                                                <input type="checkbox" name="menu[<?= $idSub ?>][tampil_beranda]" value="1" <?= (int) $sub['tampil_beranda'] === 1 ? 'checked' : '' ?> <?= $bolehUbah ? '' : 'disabled' ?>>
                                            </td>
                                            <td style="text-align:center;">
                                                <input type="checkbox" name="menu[<?= $idSub ?>][buka_tab_baru]" value="1" <?= (int) $sub['buka_tab_baru'] === 1 ? 'checked' : '' ?> <?= $bolehUbah ? '' : 'disabled' ?>>
                                            </td>
                                            <td style="text-align:center;white-space:nowrap;">
                                                <?php if ($bolehUbah): ?>
                                                    <div class="d-flex justify-content-center align-items-center gap-1">
                                                        <button type="button" class="pp-btn pp-btn-outline pp-btn-sm pp-nest-btn" data-action="outdent" title="Keluarkan dari dropdown menjadi Menu Utama">↰</button>
                                                        <a href="<?= site_url('admin/pengaturan-publik/hapus-menu/' . $idSub) ?>"
                                                           class="pp-btn pp-btn-danger-outline pp-btn-sm pp-btn-hapus-menu"
                                                           data-label="<?= esc((string) $sub['label_menu']) ?>">Hapus</a>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted" style="font-size:0.75rem;">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($bolehUbah): ?>
                        <div class="mt-3 d-flex justify-content-end">
                            <button type="submit" class="pp-btn pp-btn-primary">Simpan Pengaturan Menu</button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <?php if ($bolehUbah): ?>
            <div class="pp-card">
                <div class="pp-card-header">
                    <h2>Tambah Tautan Menu / Submenu Kustom</h2>
                </div>
                <div class="pp-card-body">
                    <form action="<?= site_url('admin/pengaturan-publik/tambah-menu-kustom') ?>"
                          method="post"
                          class="pp-confirm-form"
                          data-confirm-type="save"
                          data-confirm-badge="Menu Kustom"
                          data-confirm-title="Tambahkan Tautan Menu Baru?"
                          data-confirm-message="Tautan menu baru ini akan ditambahkan dan langsung tampil pada navigasi portal publik."
                          data-confirm-btn="Ya, Tambahkan Menu">
                        <?= csrf_field() ?>
                        <div class="pp-form-grid">
                            <div class="pp-col-4">
                                <label class="pp-label">Label Menu</label>
                                <input type="text" name="label_menu" class="pp-input" placeholder="Contoh: APBG / Transparansi Anggaran" required>
                            </div>
                            <div class="pp-col-4">
                                <label class="pp-label">URL Tujuan</label>
                                <input type="text" name="url_tujuan" class="pp-input" autocapitalize="off" autocorrect="off" spellcheck="false" placeholder="Contoh: ppid atau https://..." required>
                            </div>
                            <div class="pp-col-4">
                                <label class="pp-label">Penempatan Induk Menu</label>
                                <select name="induk_kode" class="pp-select">
                                    <option value="">-- Menu Utama (Tingkat Atas) --</option>
                                    <?php foreach (($menuIndukList ?? []) as $induk): ?>
                                        <?php if (! $isMenuBeranda($induk)): ?>
                                            <option value="<?= esc((string) $induk['kode_modul']) ?>">
                                                Submenu dari: <?= esc(str_replace('{sebutan_desa}', $sebutanDesa, (string) $induk['label_menu'])) ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="pp-col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <label class="d-flex align-items-center gap-2" style="font-size:0.86rem;cursor:pointer;margin:0;">
                                    <input type="checkbox" name="buka_tab_baru" value="1">
                                    Buka tautan di tab browser baru
                                </label>
                                <button type="submit" class="pp-btn pp-btn-primary">+ Tambah Tautan Menu</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 4: STATISTIK DEMOGRAFI & JUMLAH WIDGET BERANDA        -->
    <!-- ========================================================= -->
    <div id="tab-statistik" class="pp-tab-panel">
        <form action="<?= site_url('admin/pengaturan-publik/simpan-statistik') ?>"
              method="post"
              class="pp-confirm-form"
              data-confirm-type="save"
              data-confirm-badge="Tab 4 • Statistik & Widget"
              data-confirm-title="Simpan Pengaturan Statistik & Widget?"
              data-confirm-message="Indikator grafik kependudukan dan batas jumlah tampilan berita, UMKM, serta PPID di beranda akan diperbarui."
              data-confirm-btn="Ya, Simpan Statistik">
            <?= csrf_field() ?>
            <div class="pp-card">
                <div class="pp-card-header">
                    <h2>Indikator Statistik Kependudukan &amp; Jumlah Item Beranda</h2>
                </div>
                <div class="pp-card-body">
                    <div class="pp-form-grid">
                        <?php
                        $indikatorStat = [
                            'stat_tampil_penduduk'   => ['Total Penduduk Aktif', 'Menampilkan jumlah total jiwa yang terdaftar aktif'],
                            'stat_tampil_kk'         => ['Jumlah Kepala Keluarga (KK)', 'Menampilkan rekapitulasi jumlah KK'],
                            'stat_tampil_gender'     => ['Komposisi Laki-laki & Perempuan', 'Menampilkan perbandingan jenis kelamin warga'],
                            'stat_tampil_dusun'      => ['Sebaran Penduduk per Dusun', 'Menampilkan grafik distribusi warga per wilayah dusun'],
                            'stat_tampil_pendidikan' => ['Grafik Tingkat Pendidikan', 'Menampilkan ringkasan jenjang pendidikan warga'],
                            'stat_tampil_pekerjaan'  => ['Grafik Mata Pencaharian', 'Menampilkan ringkasan jenis pekerjaan utama warga'],
                        ];
                        foreach ($indikatorStat as $kunciStat => [$judulStat, $ketStat]):
                        ?>
                            <div class="pp-col-6">
                                <div class="pp-switch-row">
                                    <div>
                                        <div class="pp-switch-label"><?= esc($judulStat) ?></div>
                                        <div class="pp-switch-desc"><?= esc($ketStat) ?></div>
                                    </div>
                                    <input type="checkbox" name="<?= esc($kunciStat) ?>" value="1" <?= $val($kunciStat, '1') === '1' ? 'checked' : '' ?> style="width:20px;height:20px;">
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="pp-col-4">
                            <label class="pp-label" for="jumlah_berita_beranda">Jumlah Berita Tampil di Beranda</label>
                            <input type="number" id="jumlah_berita_beranda" name="jumlah_berita_beranda" min="2" max="12" class="pp-input" value="<?= esc($val('jumlah_berita_beranda', '6')) ?>">
                        </div>

                        <div class="pp-col-4">
                            <label class="pp-label" for="jumlah_umkm_beranda">Jumlah Produk UMKM di Beranda</label>
                            <input type="number" id="jumlah_umkm_beranda" name="jumlah_umkm_beranda" min="2" max="12" class="pp-input" value="<?= esc($val('jumlah_umkm_beranda', '4')) ?>">
                        </div>

                        <div class="pp-col-4">
                            <label class="pp-label" for="jumlah_ppid_beranda">Jumlah Dokumen PPID di Beranda</label>
                            <input type="number" id="jumlah_ppid_beranda" name="jumlah_ppid_beranda" min="3" max="15" class="pp-input" value="<?= esc($val('jumlah_ppid_beranda', '5')) ?>">
                        </div>
                    </div>

                    <?php if ($bolehUbah): ?>
                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="pp-btn pp-btn-primary">Simpan Pengaturan Statistik</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 5: KONTAK PUBLIK, PETA, SEO & STATUS PORTAL           -->
    <!-- ========================================================= -->
    <div id="tab-kontak" class="pp-tab-panel">
        <form action="<?= site_url('admin/pengaturan-publik/simpan-kontak') ?>"
              method="post"
              enctype="multipart/form-data"
              class="pp-confirm-form"
              data-confirm-type="save"
              data-confirm-badge="Tab 5 • Kontak, Peta & SEO"
              data-confirm-title="Simpan Kontak, Peta & SEO?"
              data-confirm-message="Informasi kontak kantor, lokasi Google Maps, media sosial, gambar pratinjau SEO, serta status portal publik akan disimpan."
              data-confirm-btn="Ya, Simpan Kontak & SEO">
            <?= csrf_field() ?>
            <div class="pp-card">
                <div class="pp-card-header">
                    <h2>Kontak Layanan Publik, Lokasi Google Maps, Media Sosial &amp; SEO</h2>
                </div>
                <div class="pp-card-body">
                    <div class="pp-form-grid">
                        <div class="pp-col-12">
                            <div class="pp-switch-row">
                                <div>
                                    <div class="pp-switch-label">Status Portal Publik Aktif (Online)</div>
                                    <div class="pp-switch-desc">Jika dimatikan, pengunjung publik akan melihat halaman pemberitahuan pemeliharaan (admin tetap bisa login).</div>
                                </div>
                                <input type="checkbox" name="portal_aktif" value="1" <?= $val('portal_aktif', '1') === '1' ? 'checked' : '' ?> style="width:20px;height:20px;">
                            </div>
                        </div>

                        <div class="pp-col-12">
                            <label class="pp-label" for="pesan_pemeliharaan_publik">Pesan Saat Portal Dalam Pemeliharaan</label>
                            <input type="text" id="pesan_pemeliharaan_publik" name="pesan_pemeliharaan_publik" class="pp-input" value="<?= esc($val('pesan_pemeliharaan_publik')) ?>">
                        </div>

                        <div class="pp-col-6">
                            <label class="pp-label" for="kontak_alamat_publik">Alamat Kantor Pemerintahan</label>
                            <input type="text" id="kontak_alamat_publik" name="kontak_alamat_publik" class="pp-input" value="<?= esc($val('kontak_alamat_publik')) ?>">
                        </div>

                        <div class="pp-col-6">
                            <label class="pp-label" for="kontak_email_publik">Email Resmi Publik</label>
                            <input type="email" id="kontak_email_publik" name="kontak_email_publik" class="pp-input" autocapitalize="off" autocorrect="off" spellcheck="false" value="<?= esc($val('kontak_email_publik')) ?>">
                        </div>

                        <div class="pp-col-6">
                            <label class="pp-label" for="kontak_telepon_publik">Nomor Telepon Kantor</label>
                            <input type="text" id="kontak_telepon_publik" name="kontak_telepon_publik" class="pp-input" value="<?= esc($val('kontak_telepon_publik')) ?>">
                        </div>

                        <div class="pp-col-6">
                            <label class="pp-label" for="kontak_whatsapp_publik">Nomor WhatsApp Layanan Warga</label>
                            <input type="text" id="kontak_whatsapp_publik" name="kontak_whatsapp_publik" class="pp-input" placeholder="Contoh: 6281234567890" value="<?= esc($val('kontak_whatsapp_publik')) ?>">
                        </div>

                        <!-- =============================================== -->
                        <!-- GOOGLE MAPS (LINK BAGIKAN / EMBED / KOORDINAT)  -->
                        <!-- =============================================== -->
                        <div class="pp-col-7">
                            <label class="pp-label" for="peta_embed_url">
                                Tautan Google Maps (Link Bagikan, URL Lengkap, atau Kode Embed)
                            </label>
                            <div class="d-flex gap-2">
                                <input
                                    type="text"
                                    id="peta_embed_url"
                                    name="peta_embed_url"
                                    class="pp-input"
                                    autocapitalize="off"
                                    autocorrect="off"
                                    spellcheck="false"
                                    placeholder="Tempel link Google Maps (maps.app.goo.gl, google.com/maps, kode iframe, dll)..."
                                    value="<?= esc($nilaiInputMaps) ?>"
                                >
                                <button type="button" id="ppBtnPratinjauMaps" class="pp-btn pp-btn-outline pp-btn-sm" style="white-space:nowrap;">
                                    Pratinjau
                                </button>
                            </div>
                            <input type="hidden" id="peta_share_url" name="peta_share_url" value="<?= esc($val('peta_share_url')) ?>">
                            <div class="pp-help">
                                Huruf besar/kecil tautan dijaga 100% sesuai aslinya. Mendukung link bagikan singkat, URL tempat/koordinat, maupun kode iframe.
                            </div>
                        </div>

                        <div class="pp-col-5">
                            <label class="pp-label" for="peta_koordinat">
                                Atau Isi Koordinat Lokasi (Latitude, Longitude)
                            </label>
                            <input
                                type="text"
                                id="peta_koordinat"
                                name="peta_koordinat"
                                class="pp-input"
                                autocapitalize="off"
                                autocorrect="off"
                                spellcheck="false"
                                placeholder="Contoh: 4.956789, 97.765432"
                                value="<?= esc($nilaiKoordinat) ?>"
                            >
                            <div class="pp-help">
                                Terisi otomatis dari tautan Google Maps, atau ketik/tempel koordinat secara manual.
                            </div>
                        </div>

                        <div class="pp-col-12">
                            <div class="pp-map-box">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                    <span class="fw-semibold text-dark" style="font-size:0.84rem;">
                                        Pratinjau Langsung Peta Lokasi Kantor (Tampil di Portal Publik)
                                    </span>
                                    <span id="ppMapsStatusText" style="font-size:0.8rem;color:#0f766e;font-weight:600;">
                                        <?= esc((string) ($petaAwal['pesan'] ?? '')) ?>
                                    </span>
                                </div>

                                <div id="ppMapsPreviewWrap" style="<?= $urlEmbedAwal !== '' ? '' : 'display:none;' ?>">
                                    <iframe
                                        id="ppMapsIframe"
                                        src="<?= esc($urlEmbedAwal) ?>"
                                        class="pp-map-frame"
                                        loading="lazy"
                                        referrerpolicy="no-referrer-when-downgrade"
                                        title="Pratinjau Peta Lokasi Kantor"
                                    ></iframe>
                                </div>

                                <div id="ppMapsPlaceholder" class="pp-map-placeholder" style="<?= $urlEmbedAwal === '' ? '' : 'display:none;' ?>">
                                    Tempel link Google Maps (<code>https://maps.app.goo.gl/...</code>, <code>https://www.google.com/maps/...</code>, kode <code>&lt;iframe&gt;</code>) atau isi koordinat di atas untuk melihat pratinjau peta secara langsung.
                                </div>
                            </div>
                        </div>

                        <div class="pp-col-6">
                            <label class="pp-label" for="sosmed_facebook">Tautan Facebook Resmi</label>
                            <input type="text" id="sosmed_facebook" name="sosmed_facebook" class="pp-input" autocapitalize="off" autocorrect="off" spellcheck="false" value="<?= esc($val('sosmed_facebook')) ?>">
                        </div>

                        <div class="pp-col-6">
                            <label class="pp-label" for="sosmed_instagram">Tautan Instagram Resmi</label>
                            <input type="text" id="sosmed_instagram" name="sosmed_instagram" class="pp-input" autocapitalize="off" autocorrect="off" spellcheck="false" value="<?= esc($val('sosmed_instagram')) ?>">
                        </div>

                        <div class="pp-col-6">
                            <label class="pp-label" for="sosmed_youtube">Tautan Kanal YouTube Resmi</label>
                            <input type="text" id="sosmed_youtube" name="sosmed_youtube" class="pp-input" autocapitalize="off" autocorrect="off" spellcheck="false" value="<?= esc($val('sosmed_youtube')) ?>">
                        </div>

                        <div class="pp-col-6">
                            <label class="pp-label" for="sosmed_tiktok">Tautan TikTok Resmi</label>
                            <input type="text" id="sosmed_tiktok" name="sosmed_tiktok" class="pp-input" autocapitalize="off" autocorrect="off" spellcheck="false" value="<?= esc($val('sosmed_tiktok')) ?>">
                        </div>

                        <!-- Upload + Crop OG Image SEO -->
                        <div class="pp-col-5">
                            <label class="pp-label">Gambar Pratinjau Tautan / SEO (Open Graph)</label>
                            <div class="pp-media-box" data-media-key="og_image" data-ratio="1.9048" data-max-width="1200" data-title="Crop Gambar Pratinjau SEO / WhatsApp (1200×630)">
                                <div class="pp-media-status">
                                    <span class="pp-badge-info <?= $urlOgImage !== '' ? 'saved' : '' ?>" id="status-og_image">
                                        <?= $urlOgImage !== '' ? 'Tersimpan di server' : 'Belum ada gambar' ?>
                                    </span>
                                    <span class="text-muted" id="dim-og_image">Standar 1200×630 px</span>
                                </div>

                                <div class="pp-media-preview-wrap ratio-og" id="preview-wrap-og_image">
                                    <?php if ($urlOgImage !== ''): ?>
                                        <img src="<?= esc($urlOgImage) ?>" alt="OG Image" id="img-preview-og_image" data-original-src="<?= esc($urlOgImage) ?>">
                                    <?php else: ?>
                                        <div class="pp-media-empty" id="empty-og_image">
                                            <div class="pp-media-empty-icon">🔗</div>
                                            <div class="fw-semibold text-dark">Pilih gambar pratinjau tautan</div>
                                            <div class="pp-help">Muncul saat link portal dibagikan ke WhatsApp / Facebook</div>
                                        </div>
                                        <img src="" alt="Preview OG" id="img-preview-og_image" style="display:none;" data-original-src="">
                                    <?php endif; ?>
                                </div>

                                <input type="file" name="og_image" id="input-og_image" accept="image/jpeg,image/png,image/webp" style="display:none;">
                                <input type="hidden" name="og_image_cropped_data" id="cropped-og_image" value="">

                                <div class="pp-media-actions">
                                    <button type="button" class="pp-btn pp-btn-primary pp-btn-sm btn-pilih-crop" data-target="og_image" <?= $bolehUbah ? '' : 'disabled' ?>>
                                        Pilih &amp; Crop Foto
                                    </button>
                                    <button type="button" class="pp-btn pp-btn-outline pp-btn-sm btn-recrop" data-target="og_image" <?= ($urlOgImage !== '' && $bolehUbah) ? '' : 'style="display:none;"' ?>>
                                        Crop Ulang
                                    </button>
                                    <?php if ($urlOgImage !== '' && $bolehUbah): ?>
                                        <a href="<?= site_url('admin/pengaturan-publik/hapus-media/og_image') ?>"
                                           class="pp-btn pp-btn-danger-outline pp-btn-sm pp-btn-hapus-media"
                                           data-confirm-badge="Hapus Media SEO"
                                           data-confirm-title="Hapus Gambar Pratinjau SEO?"
                                           data-confirm-message="Gambar Open Graph (OG Image) untuk pratinjau tautan WhatsApp dan media sosial akan dihapus secara permanen.">
                                            Hapus
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="pp-col-7">
                            <div class="pp-form-grid">
                                <div class="pp-col-12">
                                    <label class="pp-label" for="seo_meta_deskripsi">Deskripsi Meta SEO (Google Search)</label>
                                    <textarea id="seo_meta_deskripsi" name="seo_meta_deskripsi" rows="3" class="pp-input"><?= esc($val('seo_meta_deskripsi')) ?></textarea>
                                </div>

                                <div class="pp-col-12">
                                    <label class="pp-label" for="seo_kata_kunci">Kata Kunci SEO (Pisahkan dengan Koma)</label>
                                    <input type="text" id="seo_kata_kunci" name="seo_kata_kunci" class="pp-input" value="<?= esc($val('seo_kata_kunci')) ?>">
                                </div>

                                <div class="pp-col-12">
                                    <label class="pp-label" for="footer_deskripsi">Deskripsi Singkat di Footer Portal</label>
                                    <textarea id="footer_deskripsi" name="footer_deskripsi" rows="2" class="pp-input"><?= esc($val('footer_deskripsi')) ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($bolehUbah): ?>
                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="pp-btn pp-btn-primary">Simpan Kontak, Peta &amp; SEO</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL DIALOG KONFIRMASI & NOTIFIKASI KUSTOM MODERN        -->
<!-- ========================================================= -->
<div id="ppConfirmModal" class="pp-dialog-backdrop" aria-hidden="true">
    <div id="ppConfirmCard" class="pp-dialog-card variant-save" role="dialog" aria-modal="true" aria-labelledby="ppConfirmTitle">
        <div class="pp-dialog-top-accent"></div>
        <div class="pp-dialog-body">
            <div class="pp-dialog-icon-wrap" id="ppConfirmIcon">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
            </div>
            <div class="pp-dialog-badge" id="ppConfirmBadge">Konfirmasi Aksi</div>
            <h3 class="pp-dialog-title" id="ppConfirmTitle">Konfirmasi Perubahan</h3>
            <p class="pp-dialog-message" id="ppConfirmMessage">Apakah Anda yakin ingin melanjutkan aksi ini?</p>
            <div class="pp-dialog-target-box" id="ppConfirmTargetBox" style="display:none;"></div>
        </div>
        <div class="pp-dialog-footer">
            <button type="button" class="pp-btn pp-btn-outline" id="ppConfirmCancelBtn">Batal</button>
            <button type="button" class="pp-btn pp-btn-primary" id="ppConfirmOkBtn">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL EDITOR CROP FOTO INTERAKTIF (HTML5 CANVAS)          -->
<!-- ========================================================= -->
<div id="ppCropModal" class="pp-crop-backdrop" aria-hidden="true">
    <div class="pp-crop-dialog" role="dialog" aria-modal="true" aria-labelledby="ppCropTitle">
        <div class="pp-crop-header">
            <h3 id="ppCropTitle">Sesuaikan &amp; Crop Foto Sebelum Upload</h3>
            <button type="button" class="pp-crop-close" id="ppCropCloseBtn" aria-label="Tutup">&times;</button>
        </div>

        <div class="pp-crop-toolbar">
            <div class="pp-ratio-group" id="ppRatioGroup">
                <button type="button" class="pp-ratio-btn" data-ratio="0">Bebas</button>
                <button type="button" class="pp-ratio-btn" data-ratio="1.7778">16:9 (Banner)</button>
                <button type="button" class="pp-ratio-btn" data-ratio="1.9048">1.91:1 (OG/SEO)</button>
                <button type="button" class="pp-ratio-btn" data-ratio="0.75">3:4 (Potret)</button>
                <button type="button" class="pp-ratio-btn" data-ratio="1">1:1 (Persegi)</button>
            </div>
            <div class="d-flex gap-1">
                <button type="button" class="pp-btn pp-btn-outline pp-btn-sm" id="ppCropRotateLeft" title="Putar Kiri 90°">↺ -90°</button>
                <button type="button" class="pp-btn pp-btn-outline pp-btn-sm" id="ppCropRotateRight" title="Putar Kanan 90°">↻ +90°</button>
                <button type="button" class="pp-btn pp-btn-outline pp-btn-sm" id="ppCropResetBtn">Reset Area</button>
            </div>
        </div>

        <div class="pp-crop-stage" id="ppCropStage">
            <canvas id="ppCropCanvas"></canvas>
        </div>

        <div class="pp-crop-controls">
            <div class="d-flex align-items-center gap-2" style="min-width:220px;flex:1;">
                <span style="font-size:0.8rem;font-weight:600;color:#334155;">Zoom:</span>
                <input type="range" id="ppCropZoomRange" min="100" max="260" value="100" style="flex:1;">
                <span id="ppCropZoomVal" style="font-size:0.8rem;color:#475569;width:42px;">100%</span>
            </div>
            <div id="ppCropDimInfo" style="font-size:0.8rem;font-weight:600;color:#0f766e;">
                Ukuran Hasil: -
            </div>
        </div>

        <div class="pp-crop-footer">
            <div style="font-size:0.78rem;color:#64748b;">
                Geser kotak seleksi untuk memindahkan posisi, atau tarik sudut kotak untuk mengubah ukuran crop.
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="pp-btn pp-btn-outline" id="ppCropCancelBtn">Batal</button>
                <button type="button" class="pp-btn pp-btn-primary" id="ppCropApplyBtn">Terapkan Hasil Crop</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    // ---------------------------------------------------------
    // 0. BLOKIR TOTAL AUTO-CAPITALIZE / AUTO-CASE GLOBAL PADA FORM INI
    // ---------------------------------------------------------
    const rootWrap = document.getElementById('ppPortalPublikRoot');
    const nativeInputDesc    = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
    const nativeTextareaDesc = Object.getOwnPropertyDescriptor(HTMLTextAreaElement.prototype, 'value');

    function setNilaiInputNormal(el, nilaiBaru) {
        if (!el) return;
        const teks = String(nilaiBaru ?? '');
        el._ppAllowProgrammatic = true;
        el._ppTrueValue = teks;
        el.value = teks;
        el._ppAllowProgrammatic = false;
    }

    function lindungiFormInputDariAutoCase(container) {
        if (!container) return;
        const daftarField = container.querySelectorAll('input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="color"]):not([type="range"]), textarea');

        daftarField.forEach(function (el) {
            if (el._ppCaseProtected) return;
            el._ppCaseProtected = true;

            el.setAttribute('autocapitalize', 'off');
            el.setAttribute('autocorrect', 'off');
            el.setAttribute('spellcheck', 'false');
            el.classList.remove('text-uppercase', 'text-capitalize', 'text-lowercase', 'uppercase', 'capitalize', 'lowercase');
            el.style.setProperty('text-transform', 'none', 'important');

            const desc = el.tagName === 'TEXTAREA' ? nativeTextareaDesc : nativeInputDesc;
            if (!desc || !desc.get || !desc.set) return;

            el._ppTrueValue = desc.get.call(el);

            const sinkronNilaiAsli = function () {
                el._ppTrueValue = desc.get.call(el);
            };

            el.addEventListener('beforeinput', sinkronNilaiAsli, true);
            el.addEventListener('input', sinkronNilaiAsli, true);
            el.addEventListener('paste', function () {
                window.setTimeout(sinkronNilaiAsli, 0);
            }, true);
            el.addEventListener('cut', sinkronNilaiAsli, true);
            el.addEventListener('compositionend', sinkronNilaiAsli, true);

            Object.defineProperty(el, 'value', {
                configurable: true,
                enumerable: true,
                get: function () {
                    return desc.get.call(this);
                },
                set: function (val) {
                    const strVal = String(val ?? '');
                    if (this._ppAllowProgrammatic) {
                        this._ppTrueValue = strVal;
                        desc.set.call(this, strVal);
                        return;
                    }

                    const asli = String(this._ppTrueValue ?? '');
                    // Tolak perubahan yang hanya mengubah huruf besar/kecil dari input pengguna
                    if (strVal !== asli && strVal.toLowerCase() === asli.toLowerCase()) {
                        desc.set.call(this, asli);
                        return;
                    }

                    this._ppTrueValue = strVal;
                    desc.set.call(this, strVal);
                }
            });
        });
    }

    lindungiFormInputDariAutoCase(rootWrap);
    document.addEventListener('DOMContentLoaded', function () {
        lindungiFormInputDariAutoCase(rootWrap);
    });

    const btnIsiNama = document.getElementById('btnIsiNamaPimpinan');
    if (btnIsiNama) {
        btnIsiNama.addEventListener('click', function () {
            const targetNama = document.getElementById('sambutan_nama_pimpinan');
            setNilaiInputNormal(targetNama, this.getAttribute('data-nama') || '');
        });
    }

    // ---------------------------------------------------------
    // 1. NAVIGASI TAB & PENJAGA POSISI TAB (SESSION STORAGE + HASH)
    // ---------------------------------------------------------
    const TAB_STORAGE_KEY = 'pp_pengaturan_publik_active_tab';
    const tabBtns   = document.querySelectorAll('.pp-tab-btn');
    const tabPanels = document.querySelectorAll('.pp-tab-panel');
    let tabAktifSaatIni = 'tab-tampilan';

    function simpanPosisiTabAktif(tabId) {
        if (!tabId) return;
        tabAktifSaatIni = tabId;
        try {
            window.sessionStorage.setItem(TAB_STORAGE_KEY, tabId);
        } catch (e) {}
    }

    function aktifkanTab(tabId, perbaruiUrl) {
        let ditemukan = false;
        tabPanels.forEach(function (panel) {
            if (panel.id === tabId) {
                panel.classList.add('active');
                ditemukan = true;
            } else {
                panel.classList.remove('active');
            }
        });
        if (!ditemukan && tabPanels.length > 0) {
            tabPanels[0].classList.add('active');
            tabId = tabPanels[0].id;
        }
        tabBtns.forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-tab') === tabId);
        });
        simpanPosisiTabAktif(tabId);
        if (perbaruiUrl && window.history && window.history.replaceState) {
            window.history.replaceState(null, '', '#' + tabId);
        }
    }

    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-tab');
            aktifkanTab(targetId, true);
        });
    });

    (function pulihkanTabTerakhir() {
        let tabTujuan = '';
        if (window.location.hash) {
            tabTujuan = window.location.hash.replace('#', '').trim();
        }
        if (!tabTujuan) {
            try {
                tabTujuan = window.sessionStorage.getItem(TAB_STORAGE_KEY) || '';
            } catch (e) {}
        }
        if (tabTujuan) {
            aktifkanTab(tabTujuan, true);
        } else if (tabPanels.length > 0) {
            simpanPosisiTabAktif(tabPanels[0].id);
        }
    })();

    // ---------------------------------------------------------
    // 1A. DIALOG KONFIRMASI & NOTIFIKASI KUSTOM MODERN
    // ---------------------------------------------------------
    const confirmModal     = document.getElementById('ppConfirmModal');
    const confirmCard      = document.getElementById('ppConfirmCard');
    const confirmIcon      = document.getElementById('ppConfirmIcon');
    const confirmBadge     = document.getElementById('ppConfirmBadge');
    const confirmTitle     = document.getElementById('ppConfirmTitle');
    const confirmMessage   = document.getElementById('ppConfirmMessage');
    const confirmTargetBox = document.getElementById('ppConfirmTargetBox');
    const confirmCancelBtn = document.getElementById('ppConfirmCancelBtn');
    const confirmOkBtn     = document.getElementById('ppConfirmOkBtn');

    let confirmState = {
        isOpen: false,
        onConfirm: null,
        isProcessing: false
    };

    const ikonDialogMap = {
        save: '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>',
        danger: '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>',
        warning: '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>'
    };

    function tutupDialogKonfirmasi() {
        if (!confirmModal || confirmState.isProcessing) return;
        confirmModal.classList.remove('open');
        confirmModal.setAttribute('aria-hidden', 'true');
        confirmState.isOpen = false;
        confirmState.onConfirm = null;
    }

    function tampilkanDialogKonfirmasi(opsi) {
        if (!confirmModal) return;
        const tipe       = opsi.type || 'save'; // 'save' | 'danger' | 'warning' | 'alert'
        const badge      = opsi.badge || (tipe === 'danger' ? 'Konfirmasi Penghapusan' : (tipe === 'warning' ? 'Peringatan Sistem' : 'Konfirmasi Simpan'));
        const title      = opsi.title || 'Konfirmasi Aksi';
        const message    = opsi.message || 'Apakah Anda yakin ingin melanjutkan aksi ini?';
        const targetText = opsi.targetText || '';
        const confirmTxt = opsi.confirmText || (tipe === 'danger' ? 'Ya, Hapus' : 'Ya, Simpan');
        const cancelTxt  = opsi.cancelText || 'Batal';
        const isAlert    = tipe === 'alert';
        const visualType = isAlert ? 'warning' : tipe;

        confirmState.isOpen = true;
        confirmState.isProcessing = false;
        confirmState.onConfirm = typeof opsi.onConfirm === 'function' ? opsi.onConfirm : null;

        confirmCard.className = 'pp-dialog-card variant-' + visualType;
        confirmIcon.innerHTML = ikonDialogMap[visualType] || ikonDialogMap.save;
        confirmBadge.textContent = badge;
        confirmTitle.textContent = title;
        confirmMessage.textContent = message;

        if (targetText) {
            confirmTargetBox.textContent = targetText;
            confirmTargetBox.style.display = 'block';
        } else {
            confirmTargetBox.textContent = '';
            confirmTargetBox.style.display = 'none';
        }

        confirmOkBtn.disabled = false;
        confirmCancelBtn.disabled = false;
        confirmOkBtn.textContent = isAlert ? 'Mengerti' : confirmTxt;
        confirmCancelBtn.textContent = cancelTxt;
        confirmCancelBtn.style.display = isAlert ? 'none' : 'inline-flex';

        confirmOkBtn.className = 'pp-btn ' + (
            visualType === 'danger' ? 'pp-btn-danger' :
            visualType === 'warning' ? 'pp-btn-warning' :
            'pp-btn-primary'
        );

        confirmModal.classList.add('open');
        confirmModal.setAttribute('aria-hidden', 'false');
        window.setTimeout(function () {
            confirmOkBtn.focus();
        }, 30);
    }

    function tampilkanNotifikasiKustom(judul, pesan) {
        tampilkanDialogKonfirmasi({
            type: 'alert',
            badge: 'Informasi',
            title: judul,
            message: pesan
        });
    }

    if (confirmCancelBtn) {
        confirmCancelBtn.addEventListener('click', tutupDialogKonfirmasi);
    }

    if (confirmModal) {
        confirmModal.addEventListener('click', function (e) {
            if (e.target === confirmModal) {
                tutupDialogKonfirmasi();
            }
        });
    }

    if (confirmOkBtn) {
        confirmOkBtn.addEventListener('click', function () {
            if (confirmState.isProcessing) return;
            const cb = confirmState.onConfirm;
            if (!cb) {
                tutupDialogKonfirmasi();
                return;
            }
            confirmState.isProcessing = true;
            confirmCancelBtn.disabled = true;
            confirmOkBtn.disabled = true;
            confirmOkBtn.innerHTML = '<span class="pp-spinner"></span> Memproses...';
            cb();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (!confirmState.isOpen) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            tutupDialogKonfirmasi();
        }
    });

    // Hubungkan seluruh form simpan & reset dengan dialog konfirmasi modern + kunci tab aktif
    document.querySelectorAll('form.pp-confirm-form').forEach(function (formEl) {
        formEl.addEventListener('submit', function (e) {
            if (formEl._ppConfirmedSubmit) {
                return;
            }
            e.preventDefault();

            const panelInduk = formEl.closest('.pp-tab-panel');
            const tabTarget  = panelInduk ? panelInduk.id : tabAktifSaatIni;
            simpanPosisiTabAktif(tabTarget);

            tampilkanDialogKonfirmasi({
                type: formEl.getAttribute('data-confirm-type') || 'save',
                badge: formEl.getAttribute('data-confirm-badge') || 'Konfirmasi Simpan',
                title: formEl.getAttribute('data-confirm-title') || 'Simpan Perubahan?',
                message: formEl.getAttribute('data-confirm-message') || 'Perubahan pengaturan akan disimpan ke sistem.',
                confirmText: formEl.getAttribute('data-confirm-btn') || 'Ya, Simpan',
                onConfirm: function () {
                    simpanPosisiTabAktif(tabTarget);
                    formEl._ppConfirmedSubmit = true;
                    HTMLFormElement.prototype.submit.call(formEl);
                }
            });
        });
    });

    // Hubungkan tombol hapus gambar/media (Hero, Foto Pimpinan, OG Image) agar tetap di tab yang sama
    document.querySelectorAll('.pp-btn-hapus-media').forEach(function (linkEl) {
        linkEl.addEventListener('click', function (e) {
            e.preventDefault();
            const hrefTujuan = this.getAttribute('href');
            if (!hrefTujuan) return;

            const panelInduk = this.closest('.pp-tab-panel');
            const tabTarget  = panelInduk ? panelInduk.id : tabAktifSaatIni;
            simpanPosisiTabAktif(tabTarget);

            tampilkanDialogKonfirmasi({
                type: 'danger',
                badge: this.getAttribute('data-confirm-badge') || 'Hapus Media',
                title: this.getAttribute('data-confirm-title') || 'Hapus Media Ini?',
                message: this.getAttribute('data-confirm-message') || 'Berkas gambar akan dihapus secara permanen dari server.',
                confirmText: 'Ya, Hapus Gambar',
                onConfirm: function () {
                    simpanPosisiTabAktif(tabTarget);
                    window.location.assign(hrefTujuan);
                }
            });
        });
    });

    // ---------------------------------------------------------
    // 1B. DRAG & DROP, DROPDOWN & PENATAAN MENU NAVIGASI
    // ---------------------------------------------------------
    const menuTbody          = document.getElementById('ppMenuTbody');
    const btnToggleDropdowns = document.getElementById('ppBtnToggleAllDropdown');
    const sebutanDesaTeks    = <?= json_encode($sebutanDesa) ?>;

    if (menuTbody) {
        let draggedRow  = null;
        let dragGroup   = [];
        let dropTarget  = null;
        let dropMode    = 'after'; // 'before' | 'after' | 'indent'
        let semuaTertutup = false;

        function semuaBarisMenu() {
            return Array.from(menuTbody.querySelectorAll('tr.pp-menu-row'));
        }

        function ambilSubmenuDariInduk(kodeInduk) {
            if (!kodeInduk) return [];
            return semuaBarisMenu().filter(function (r) {
                return r.getAttribute('data-level') === '1'
                    && r.getAttribute('data-parent-kode') === kodeInduk;
            });
        }

        function bersihkanIndikatorDrop() {
            semuaBarisMenu().forEach(function (r) {
                r.classList.remove('drop-before', 'drop-after', 'drop-indent');
            });
        }

        function terapkanVisualBaris(row, level, parentKode) {
            const isSub = level === 1 && parentKode !== '';
            row.setAttribute('data-level', isSub ? '1' : '0');
            row.setAttribute('data-parent-kode', isSub ? parentKode : '');
            row.classList.toggle('pp-submenu-row', isSub);

            const labelCell  = row.querySelector('.pp-label-cell');
            const labelInput = row.querySelector('.pp-menu-label-input');
            const subCount   = row.querySelector('.pp-sub-count');
            const nestBtn    = row.querySelector('.pp-nest-btn');

            if (labelCell && labelInput) {
                const existingIndent = labelCell.querySelector('.pp-submenu-indent');
                if (isSub && !existingIndent) {
                    const wrap = document.createElement('div');
                    wrap.className = 'pp-submenu-indent';
                    labelInput.parentNode.insertBefore(wrap, labelInput);
                    wrap.appendChild(labelInput);
                    if (subCount) wrap.appendChild(subCount);
                    labelInput.style.fontWeight = '400';
                } else if (!isSub && existingIndent) {
                    const holder = document.createElement('div');
                    holder.style.flex = '1';
                    holder.style.minWidth = '0';
                    const inner = document.createElement('div');
                    inner.className = 'd-flex align-items-center gap-1';
                    inner.appendChild(labelInput);
                    if (subCount) inner.appendChild(subCount);
                    holder.appendChild(inner);
                    existingIndent.replaceWith(holder);
                    labelInput.style.fontWeight = '600';
                }
            }

            if (nestBtn) {
                if (isSub) {
                    nestBtn.setAttribute('data-action', 'outdent');
                    nestBtn.title = 'Keluarkan dari dropdown menjadi Menu Utama';
                    nestBtn.textContent = '↰';
                } else {
                    nestBtn.setAttribute('data-action', 'indent');
                    nestBtn.title = 'Jadikan Dropdown Submenu dari menu di atasnya';
                    nestBtn.textContent = '↳';
                }
            }
        }

        function perbaruiStrukturDanUrutanMenu() {
            const rows = semuaBarisMenu();

            // Pastikan menu Beranda selalu berada di paling atas dan berstatus Menu Utama
            const berandaRow = rows.find(function (r) {
                return r.getAttribute('data-is-beranda') === '1';
            });
            if (berandaRow && menuTbody.firstElementChild !== berandaRow) {
                menuTbody.insertBefore(berandaRow, menuTbody.firstElementChild);
            }

            const orderedRows = semuaBarisMenu();
            const daftarIndukAktif = [];
            const petaJumlahSub = {};
            let indukTerakhir = null;

            orderedRows.forEach(function (row) {
                const isBeranda = row.getAttribute('data-is-beranda') === '1';
                const kode      = row.getAttribute('data-kode') || '';
                let level       = parseInt(row.getAttribute('data-level') || '0', 10);
                let parentKode  = row.getAttribute('data-parent-kode') || '';

                if (isBeranda) {
                    level = 0;
                    parentKode = '';
                } else if (level === 1) {
                    // Validasi induk harus ada dan bukan Beranda
                    const indukValid = orderedRows.find(function (cand) {
                        return cand !== row
                            && cand.getAttribute('data-level') === '0'
                            && cand.getAttribute('data-is-beranda') !== '1'
                            && cand.getAttribute('data-kode') === parentKode;
                    });
                    if (!indukValid) {
                        if (indukTerakhir && indukTerakhir.getAttribute('data-is-beranda') !== '1') {
                            parentKode = indukTerakhir.getAttribute('data-kode') || '';
                        } else {
                            level = 0;
                            parentKode = '';
                        }
                    }
                }

                terapkanVisualBaris(row, level, parentKode);

                if (level === 0) {
                    indukTerakhir = row;
                    petaJumlahSub[kode] = 0;
                    if (!isBeranda && kode !== '') {
                        const inpLbl = row.querySelector('.pp-menu-label-input');
                        const lblRaw = inpLbl ? inpLbl.value : kode;
                        daftarIndukAktif.push({
                            kode: kode,
                            label: lblRaw.replace(/\{sebutan_desa\}/g, sebutanDesaTeks)
                        });
                    }
                } else if (parentKode) {
                    petaJumlahSub[parentKode] = (petaJumlahSub[parentKode] || 0) + 1;
                }
            });

            // Hitung ulang nomor urutan & perbarui opsi dropdown induk tiap baris
            let urutanInduk = 0;
            const urutanSubPerInduk = {};

            orderedRows.forEach(function (row) {
                const isBeranda  = row.getAttribute('data-is-beranda') === '1';
                const kode       = row.getAttribute('data-kode') || '';
                const level      = parseInt(row.getAttribute('data-level') || '0', 10);
                const parentKode = row.getAttribute('data-parent-kode') || '';
                const inputUrut  = row.querySelector('.pp-menu-urutan');
                const selectInduk = row.querySelector('.pp-menu-parent-select');
                const toggleBtn  = row.querySelector('.pp-tree-toggle');
                const subCountEl = row.querySelector('.pp-sub-count');
                const nestBtn    = row.querySelector('.pp-nest-btn');

                if (level === 0) {
                    urutanInduk += 1;
                    if (inputUrut) {
                        setNilaiInputNormal(inputUrut, String(urutanInduk));
                    }
                    const jmlSub = petaJumlahSub[kode] || 0;
                    if (toggleBtn) {
                        toggleBtn.classList.toggle('is-hidden', jmlSub === 0);
                    }
                    if (subCountEl) {
                        subCountEl.textContent = jmlSub + ' dropdown';
                        subCountEl.style.display = jmlSub > 0 ? 'inline-flex' : 'none';
                    }
                    if (nestBtn && !isBeranda) {
                        nestBtn.disabled = jmlSub > 0;
                        nestBtn.title = jmlSub > 0
                            ? 'Menu ini memiliki submenu dropdown sehingga tetap menjadi Menu Utama'
                            : 'Jadikan Dropdown Submenu dari menu di atasnya';
                    }
                } else {
                    urutanSubPerInduk[parentKode] = (urutanSubPerInduk[parentKode] || 0) + 1;
                    if (inputUrut) {
                        setNilaiInputNormal(inputUrut, String(urutanSubPerInduk[parentKode]));
                    }
                    if (toggleBtn) {
                        toggleBtn.classList.add('is-hidden');
                    }
                    if (subCountEl) {
                        subCountEl.style.display = 'none';
                    }
                }

                // Sinkronkan isi <select name="menu[ID][induk_kode]">
                if (selectInduk && !isBeranda) {
                    const punyaSub = (level === 0 && (petaJumlahSub[kode] || 0) > 0);
                    selectInduk.innerHTML = '';

                    const optUtama = document.createElement('option');
                    optUtama.value = '';
                    optUtama.textContent = punyaSub ? 'Menu Utama (Memiliki Submenu)' : 'Menu Utama';
                    selectInduk.appendChild(optUtama);

                    if (!punyaSub) {
                        daftarIndukAktif.forEach(function (opsi) {
                            if (opsi.kode !== kode) {
                                const opt = document.createElement('option');
                                opt.value = opsi.kode;
                                opt.textContent = '↳ Dropdown: ' + opsi.label;
                                selectInduk.appendChild(opt);
                            }
                        });
                    }

                    selectInduk.value = level === 1 ? parentKode : '';
                }
            });
        }

        function pindahkanIndukDanSubmenu(rowInduk, parentBaruKode) {
            const kodeRow = rowInduk.getAttribute('data-kode') || '';
            const anakSaatIni = ambilSubmenuDariInduk(kodeRow);
            if (anakSaatIni.length > 0 && parentBaruKode !== '') {
                tampilkanNotifikasiKustom(
                    'Menu Memiliki Submenu',
                    'Menu ini masih memiliki submenu dropdown di dalamnya. Keluarkan atau pindahkan submenunya terlebih dahulu.'
                );
                perbaruiStrukturDanUrutanMenu();
                return;
            }

            if (parentBaruKode === '') {
                // Promosikan menjadi Menu Utama tepat setelah grup induk sebelumnya
                const oldParent = rowInduk.getAttribute('data-parent-kode') || '';
                rowInduk.setAttribute('data-level', '0');
                rowInduk.setAttribute('data-parent-kode', '');
                if (oldParent) {
                    const sisaAnak = ambilSubmenuDariInduk(oldParent);
                    const indukLama = semuaBarisMenu().find(function (r) {
                        return r.getAttribute('data-level') === '0' && r.getAttribute('data-kode') === oldParent;
                    });
                    const titikSisip = sisaAnak.length > 0 ? sisaAnak[sisaAnak.length - 1] : indukLama;
                    if (titikSisip && titikSisip.nextSibling !== rowInduk) {
                        menuTbody.insertBefore(rowInduk, titikSisip.nextSibling);
                    }
                }
            } else {
                // Jadikan submenu dropdown di bawah induk tujuan
                const targetInduk = semuaBarisMenu().find(function (r) {
                    return r.getAttribute('data-level') === '0'
                        && r.getAttribute('data-is-beranda') !== '1'
                        && r.getAttribute('data-kode') === parentBaruKode;
                });
                if (!targetInduk) return;

                rowInduk.setAttribute('data-level', '1');
                rowInduk.setAttribute('data-parent-kode', parentBaruKode);

                const anakTarget = ambilSubmenuDariInduk(parentBaruKode).filter(function (r) {
                    return r !== rowInduk;
                });
                const setelahRow = anakTarget.length > 0 ? anakTarget[anakTarget.length - 1] : targetInduk;
                menuTbody.insertBefore(rowInduk, setelahRow.nextSibling);
            }

            perbaruiStrukturDanUrutanMenu();
        }

        // Event: Buka/Tutup Dropdown per Menu Utama
        menuTbody.addEventListener('click', function (e) {
            const btnToggle = e.target.closest('.pp-tree-toggle');
            if (btnToggle) {
                const kodeParent = btnToggle.getAttribute('data-parent-kode') || '';
                const sedangTutup = btnToggle.classList.toggle('is-collapsed');
                ambilSubmenuDariInduk(kodeParent).forEach(function (subRow) {
                    subRow.classList.toggle('is-collapsed', sedangTutup);
                });
                return;
            }

            // Tombol cepat Indent (↳) / Outdent (↰)
            const btnNest = e.target.closest('.pp-nest-btn');
            if (btnNest && !btnNest.disabled) {
                const row = btnNest.closest('tr.pp-menu-row');
                if (!row || row.getAttribute('data-is-beranda') === '1') return;
                const aksi = btnNest.getAttribute('data-action');
                if (aksi === 'outdent') {
                    pindahkanIndukDanSubmenu(row, '');
                } else if (aksi === 'indent') {
                    const semua = semuaBarisMenu();
                    const idx = semua.indexOf(row);
                    let indukAtas = null;
                    for (let i = idx - 1; i >= 0; i--) {
                        if (semua[i].getAttribute('data-level') === '0' && semua[i].getAttribute('data-is-beranda') !== '1') {
                            indukAtas = semua[i];
                            break;
                        }
                    }
                    if (indukAtas) {
                        pindahkanIndukDanSubmenu(row, indukAtas.getAttribute('data-kode') || '');
                    } else {
                        tampilkanNotifikasiKustom(
                            'Tidak Dapat Dijadikan Submenu',
                            'Tidak ada Menu Utama di atasnya yang dapat dijadikan induk dropdown.'
                        );
                    }
                }
                return;
            }

            // Konfirmasi Hapus Menu dengan Modal Kustom Modern & Tetap di Tab Menu
            const btnHapus = e.target.closest('.pp-btn-hapus-menu');
            if (btnHapus) {
                e.preventDefault();
                const hrefHapus = btnHapus.getAttribute('href');
                if (!hrefHapus) return;

                const row = btnHapus.closest('tr.pp-menu-row');
                const namaMenu = btnHapus.getAttribute('data-label') || 'menu ini';
                const kodeMenu = row ? (row.getAttribute('data-kode') || '') : '';
                const jmlAnak  = row && row.getAttribute('data-level') === '0'
                    ? ambilSubmenuDariInduk(kodeMenu).length
                    : 0;

                const pesanKonfirm = jmlAnak > 0
                    ? 'Menu utama ini memiliki ' + jmlAnak + ' submenu dropdown di dalamnya. Menghapus menu ini akan menghapus seluruh submenu terkait secara permanen.'
                    : 'Tautan navigasi ini akan dihapus secara permanen dari portal publik.';

                simpanPosisiTabAktif('tab-menu');

                tampilkanDialogKonfirmasi({
                    type: 'danger',
                    badge: 'Hapus Menu Navigasi',
                    title: 'Hapus Item Menu Ini?',
                    message: pesanKonfirm,
                    targetText: namaMenu + (jmlAnak > 0 ? ' (+ ' + jmlAnak + ' submenu dropdown)' : ''),
                    confirmText: 'Ya, Hapus Menu',
                    onConfirm: function () {
                        simpanPosisiTabAktif('tab-menu');
                        window.location.assign(hrefHapus);
                    }
                });
            }
        });

        // Event: Ubah Dropdown Induk dari <select>
        menuTbody.addEventListener('change', function (e) {
            const sel = e.target.closest('.pp-menu-parent-select');
            if (!sel) return;
            const row = sel.closest('tr.pp-menu-row');
            if (!row) return;
            pindahkanIndukDanSubmenu(row, sel.value);
        });

        // Perbarui label opsi dropdown saat admin mengetik perubahan label menu induk
        menuTbody.addEventListener('input', function (e) {
            const inp = e.target.closest('.pp-menu-label-input');
            if (!inp) return;
            const row = inp.closest('tr.pp-menu-row');
            if (row && row.getAttribute('data-level') === '0') {
                perbaruiStrukturDanUrutanMenu();
            }
        });

        // Tombol Buka/Tutup Semua Dropdown sekaligus
        if (btnToggleDropdowns) {
            btnToggleDropdowns.addEventListener('click', function () {
                semuaTertutup = !semuaTertutup;
                menuTbody.querySelectorAll('.pp-tree-toggle:not(.is-hidden)').forEach(function (btn) {
                    btn.classList.toggle('is-collapsed', semuaTertutup);
                });
                menuTbody.querySelectorAll('tr.pp-submenu-row').forEach(function (subRow) {
                    subRow.classList.toggle('is-collapsed', semuaTertutup);
                });
            });
        }

        // Drag & Drop Baris Menu
        menuTbody.addEventListener('dragstart', function (e) {
            const row = e.target.closest('tr.pp-menu-row');
            if (!row || row.getAttribute('data-is-beranda') === '1' || row.getAttribute('draggable') !== 'true') {
                e.preventDefault();
                return;
            }
            // Jangan mulai drag jika pengguna sedang menyeleksi teks di dalam input/select
            if (['INPUT', 'SELECT', 'TEXTAREA', 'BUTTON', 'A'].includes(document.activeElement?.tagName || '')) {
                document.activeElement.blur();
            }

            draggedRow = row;
            const kodeRow = row.getAttribute('data-kode') || '';
            const isInduk = row.getAttribute('data-level') === '0';
            dragGroup = isInduk ? [row].concat(ambilSubmenuDariInduk(kodeRow)) : [row];

            dragGroup.forEach(function (r) {
                r.classList.add('is-dragging');
            });

            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', row.getAttribute('data-id') || '');
            }
        });

        menuTbody.addEventListener('dragover', function (e) {
            if (!draggedRow) return;
            e.preventDefault();

            const targetRow = e.target.closest('tr.pp-menu-row');
            if (!targetRow || dragGroup.includes(targetRow)) {
                return;
            }

            bersihkanIndikatorDrop();
            dropTarget = targetRow;

            const rect = targetRow.getBoundingClientRect();
            const offsetY = e.clientY - rect.top;
            const offsetX = e.clientX - rect.left;
            const isTargetBeranda = targetRow.getAttribute('data-is-beranda') === '1';
            const draggedPunyaAnak = dragGroup.length > 1;

            // Beranda tidak bisa didahului atau dijadikan induk dropdown
            if (isTargetBeranda) {
                dropMode = 'after';
                targetRow.classList.add('drop-after');
                return;
            }

            // Geser pointer ke kanan (> 135px dari kiri tabel) untuk menjadikan Dropdown Submenu
            if (!draggedPunyaAnak && offsetX > 135 && offsetY >= rect.height * 0.25) {
                dropMode = 'indent';
                targetRow.classList.add('drop-indent');
            } else if (offsetY < rect.height / 2) {
                dropMode = 'before';
                targetRow.classList.add('drop-before');
            } else {
                dropMode = 'after';
                targetRow.classList.add('drop-after');
            }
        });

        menuTbody.addEventListener('dragleave', function (e) {
            if (!menuTbody.contains(e.relatedTarget)) {
                bersihkanIndikatorDrop();
            }
        });

        menuTbody.addEventListener('drop', function (e) {
            if (!draggedRow) return;
            e.preventDefault();
            bersihkanIndikatorDrop();

            if (!dropTarget || dragGroup.includes(dropTarget)) {
                return;
            }

            const targetLevel  = parseInt(dropTarget.getAttribute('data-level') || '0', 10);
            const targetKode   = dropTarget.getAttribute('data-kode') || '';
            const targetParent = dropTarget.getAttribute('data-parent-kode') || '';
            const draggedPunyaAnak = dragGroup.length > 1;

            if (dropMode === 'indent' && !draggedPunyaAnak) {
                // Jadikan submenu dari targetRow (jika induk) atau induknya targetRow (jika submenu)
                const indukTujuanKode = targetLevel === 0 ? targetKode : targetParent;
                if (indukTujuanKode) {
                    draggedRow.setAttribute('data-level', '1');
                    draggedRow.setAttribute('data-parent-kode', indukTujuanKode);
                    menuTbody.insertBefore(draggedRow, dropTarget.nextSibling);
                }
            } else if (dropMode === 'before') {
                if (targetLevel === 1 && !draggedPunyaAnak) {
                    draggedRow.setAttribute('data-level', '1');
                    draggedRow.setAttribute('data-parent-kode', targetParent);
                } else {
                    draggedRow.setAttribute('data-level', '0');
                    draggedRow.setAttribute('data-parent-kode', '');
                }
                dragGroup.forEach(function (r) {
                    menuTbody.insertBefore(r, dropTarget);
                });
            } else {
                // dropMode === 'after'
                let anchorAfter = dropTarget;
                if (targetLevel === 0) {
                    const anakTarget = ambilSubmenuDariInduk(targetKode).filter(function (r) {
                        return !dragGroup.includes(r);
                    });
                    if (anakTarget.length > 0 && draggedPunyaAnak) {
                        anchorAfter = anakTarget[anakTarget.length - 1];
                    }
                }

                if (targetLevel === 1 && !draggedPunyaAnak) {
                    draggedRow.setAttribute('data-level', '1');
                    draggedRow.setAttribute('data-parent-kode', targetParent);
                } else if (targetLevel === 0 && ambilSubmenuDariInduk(targetKode).filter(function (r) { return !dragGroup.includes(r); }).length > 0 && !draggedPunyaAnak) {
                    // Dijatuhkan tepat di bawah induk yang sedang terbuka submenunya -> masukkan sebagai submenu pertama
                    draggedRow.setAttribute('data-level', '1');
                    draggedRow.setAttribute('data-parent-kode', targetKode);
                } else {
                    draggedRow.setAttribute('data-level', '0');
                    draggedRow.setAttribute('data-parent-kode', '');
                }

                let refNode = anchorAfter.nextSibling;
                dragGroup.forEach(function (r) {
                    menuTbody.insertBefore(r, refNode);
                });
            }

            perbaruiStrukturDanUrutanMenu();
        });

        menuTbody.addEventListener('dragend', function () {
            bersihkanIndikatorDrop();
            dragGroup.forEach(function (r) {
                r.classList.remove('is-dragging');
            });
            draggedRow = null;
            dragGroup  = [];
            dropTarget = null;
        });

        // Sinkronisasi awal saat halaman dimuat
        perbaruiStrukturDanUrutanMenu();
    }

    // ---------------------------------------------------------
    // 2. PENGURAI SEMUA JENIS URL GOOGLE MAPS & KOORDINAT
    // ---------------------------------------------------------
    const mapsInput      = document.getElementById('peta_embed_url');
    const koorInput      = document.getElementById('peta_koordinat');
    const shareHidden    = document.getElementById('peta_share_url');
    const btnPratinjau   = document.getElementById('ppBtnPratinjauMaps');
    const previewWrap    = document.getElementById('ppMapsPreviewWrap');
    const placeholderBox = document.getElementById('ppMapsPlaceholder');
    const iframeMaps     = document.getElementById('ppMapsIframe');
    const statusMapsText = document.getElementById('ppMapsStatusText');
    const resolveMapsUrl = <?= json_encode(site_url('admin/pengaturan-publik/resolve-maps')) ?>;

    let mapsTimer = null;

    function konversiDmsKeDesimal(deg, min, sec, dir) {
        let val = parseFloat(deg) + (parseFloat(min || '0') / 60) + (parseFloat(sec || '0') / 3600);
        if (dir === 'S' || dir === 'W' || dir === 's' || dir === 'w') {
            val = -Math.abs(val);
        }
        return Number.isFinite(val) ? val.toFixed(6) : '';
    }

    function ekstrakKoordinatDariTeks(teks) {
        let str = String(teks || '').trim();
        if (!str) return '';

        try {
            str = decodeURIComponent(str);
        } catch (e) {}

        // 1. Format pb embed (!3d<lat>...!4d<lng> atau !2d<lng>...!3d<lat>)
        const mLat3d = str.match(/!3d(-?\d{1,2}(?:\.\d+)?)/);
        const mLng4d = str.match(/!4d(-?\d{1,3}(?:\.\d+)?)/);
        if (mLat3d && mLng4d) {
            return mLat3d[1] + ', ' + mLng4d[1];
        }
        const mLng2d = str.match(/!2d(-?\d{1,3}(?:\.\d+)?)/);
        if (mLat3d && mLng2d) {
            return mLat3d[1] + ', ' + mLng2d[1];
        }

        // 2. Format @lat,lng pada URL Google Maps
        let m = str.match(/@(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/);
        if (m) {
            return m[1] + ', ' + m[2];
        }

        // 3. Format parameter query (?q=lat,lng, ?ll=, ?center=, ?sll=, ?daddr=, ?destination=)
        m = str.match(/(?:[?&](?:q|query|ll|center|sll|daddr|saddr|destination|origin|viewpoint)=(?:loc:)?)\s*(-?\d{1,2}(?:\.\d+)?)\s*[,+\s]+\s*(-?\d{1,3}(?:\.\d+)?)/i);
        if (m) {
            return m[1] + ', ' + m[2];
        }

        // 4. Format DMS (contoh: 4°57'24.4"N 97°45'55.5"E)
        m = str.match(/(\d{1,2})°\s*(\d{1,2})['′]\s*(\d{1,2}(?:\.\d+)?)["″]?\s*([NS])\s*[,;\s]+\s*(\d{1,3})°\s*(\d{1,2})['′]\s*(\d{1,2}(?:\.\d+)?)["″]?\s*([EW])/i);
        if (m) {
            const latDms = konversiDmsKeDesimal(m[1], m[2], m[3], m[4]);
            const lngDms = konversiDmsKeDesimal(m[5], m[6], m[7], m[8]);
            if (latDms && lngDms) {
                return latDms + ', ' + lngDms;
            }
        }

        // 5. Format koordinat desimal murni
        const bersihKoor = str.replace(/[()]/g, '').replace(/^(?:lat|latitude)\s*[:=]\s*/i, '').replace(/[,;\s]+(?:lng|lon|longitude)\s*[:=]\s*/i, ', ');
        m = bersihKoor.match(/^\s*(-?\d{1,2}\.\d+)\s*[,;\s]+\s*(-?\d{1,3}\.\d+)\s*$/);
        if (m) {
            return m[1] + ', ' + m[2];
        }

        return '';
    }

    function ekstrakQueryTempatDariUrl(urlStr) {
        let str = String(urlStr || '').trim();
        if (!str) return null;

        const mCid = str.match(/[?&]cid=(\d+)/i);
        if (mCid) {
            return { tipe: 'cid', nilai: mCid[1] };
        }

        let mPath = str.match(/\/maps\/(?:place|search)\/([^\/?#]+)/i);
        if (!mPath) {
            mPath = str.match(/\/maps\/dir\/[^\/]*\/([^\/?#]+)/i);
        }
        if (mPath && mPath[1]) {
            let nama = mPath[1].replace(/\+/g, ' ');
            try {
                nama = decodeURIComponent(nama);
            } catch (e) {}
            nama = nama.trim();
            if (nama && !nama.startsWith('@') && !nama.startsWith('data=')) {
                return { tipe: 'q', nilai: nama };
            }
        }

        const mQuery = str.match(/[?&](?:q|query)=([^&#]+)/i);
        if (mQuery && mQuery[1]) {
            let qVal = mQuery[1].replace(/\+/g, ' ');
            try {
                qVal = decodeURIComponent(qVal);
            } catch (e) {}
            qVal = qVal.trim();
            if (qVal) {
                return { tipe: 'q', nilai: qVal };
            }
        }

        return null;
    }

    function bangunEmbedDariQuery(queryObj) {
        if (!queryObj || !queryObj.nilai) return '';
        if (queryObj.tipe === 'cid') {
            return 'https://www.google.com/maps?cid=' + encodeURIComponent(queryObj.nilai) + '&hl=id&z=16&output=embed';
        }
        return 'https://www.google.com/maps?q=' + encodeURIComponent(queryObj.nilai) + '&hl=id&z=16&output=embed';
    }

    function normalisasiProtokolUrl(teks) {
        const s = String(teks || '').trim();
        if (!s) return '';
        if (/^https?:\/\//i.test(s)) return s;
        if (/^(?:www\.)?(?:google\.[a-z.]+|maps\.google\.[a-z.]+|maps\.app\.goo\.gl|goo\.gl\/maps|g\.co\/kgs|share\.google)\b/i.test(s)) {
            return 'https://' + s.replace(/^\/+/, '');
        }
        return s;
    }

    function apakahShortlinkMaps(urlStr) {
        return /^https?:\/\/(?:www\.)?(?:maps\.app\.goo\.gl|goo\.gl\/maps|g\.co\/kgs|share\.google)\//i.test(urlStr);
    }

    function apakahUrlGoogleMaps(urlStr) {
        return /^https?:\/\/(?:www\.)?(?:google\.[a-z.]+\/maps|maps\.google\.[a-z.]+|maps\.app\.goo\.gl|goo\.gl\/maps|g\.co\/kgs|share\.google)/i.test(urlStr);
    }

    function setStatusDanIframe(embedUrl, pesan, warna) {
        if (statusMapsText) {
            statusMapsText.textContent = pesan || '';
            statusMapsText.style.color = warna || '#0f766e';
        }
        if (embedUrl) {
            if (iframeMaps) {
                iframeMaps.src = embedUrl;
            }
            if (previewWrap) previewWrap.style.display = '';
            if (placeholderBox) placeholderBox.style.display = 'none';
        } else {
            if (previewWrap) previewWrap.style.display = 'none';
            if (placeholderBox) placeholderBox.style.display = '';
        }
    }

    function uraikanUrlLengkapKeEmbed(urlLengkap) {
        if (/\/maps\/embed/i.test(urlLengkap) || /[?&]output=embed\b/i.test(urlLengkap)) {
            const koorEmbed = ekstrakKoordinatDariTeks(urlLengkap);
            if (koorEmbed && koorInput && !koorInput.value.trim()) {
                setNilaiInputNormal(koorInput, koorEmbed);
            }
            return {
                embedUrl: urlLengkap,
                koordinat: koorEmbed,
                pesan: 'Pratinjau embed Google Maps aktif.'
            };
        }

        const koorUrl = ekstrakKoordinatDariTeks(urlLengkap);
        if (koorUrl) {
            return {
                embedUrl: 'https://www.google.com/maps?q=' + encodeURIComponent(koorUrl) + '&hl=id&z=16&output=embed',
                koordinat: koorUrl,
                pesan: 'Koordinat lokasi terbaca: ' + koorUrl
            };
        }

        const qTempat = ekstrakQueryTempatDariUrl(urlLengkap);
        if (qTempat) {
            return {
                embedUrl: bangunEmbedDariQuery(qTempat),
                koordinat: '',
                pesan: 'Lokasi peta terbaca: ' + qTempat.nilai
            };
        }

        return null;
    }

    async function perbaruiPratinjauMaps(sumber) {
        let rawUrl  = mapsInput ? mapsInput.value.trim() : '';
        let rawKoor = koorInput ? koorInput.value.trim() : '';

        // 1. Jika menempel potongan tag <iframe src="...">
        if (rawUrl && /<iframe/i.test(rawUrl)) {
            const mSrc = rawUrl.match(/src\s*=\s*["']([^"']+)["']/i);
            if (mSrc && mSrc[1]) {
                rawUrl = mSrc[1].trim();
                setNilaiInputNormal(mapsInput, rawUrl);
            }
        }

        rawUrl = normalisasiProtokolUrl(rawUrl);

        // 2. Jika input berasal dari kolom koordinat
        if (sumber === 'koordinat' && rawKoor) {
            const koorValid = ekstrakKoordinatDariTeks(rawKoor);
            if (koorValid) {
                const embedKoor = 'https://www.google.com/maps?q=' + encodeURIComponent(koorValid) + '&hl=id&z=16&output=embed';
                setStatusDanIframe(embedKoor, 'Koordinat lokasi terbaca: ' + koorValid, '#0f766e');
                return;
            }
        }

        // 3. Jika user menempelkan koordinat langsung ke kolom tautan maps
        if (rawUrl && !/^https?:\/\//i.test(rawUrl)) {
            const koorDariKolomUrl = ekstrakKoordinatDariTeks(rawUrl);
            if (koorDariKolomUrl) {
                setNilaiInputNormal(koorInput, koorDariKolomUrl);
                const embedKoor = 'https://www.google.com/maps?q=' + encodeURIComponent(koorDariKolomUrl) + '&hl=id&z=16&output=embed';
                setStatusDanIframe(embedKoor, 'Koordinat lokasi terbaca: ' + koorDariKolomUrl, '#0f766e');
                return;
            }
        }

        // 4. Jika link bagikan singkat Google Maps (maps.app.goo.gl, goo.gl/maps, g.co/kgs, share.google)
        if (rawUrl && apakahShortlinkMaps(rawUrl)) {
            if (shareHidden) {
                shareHidden.value = rawUrl;
            }
            if (statusMapsText) {
                statusMapsText.textContent = 'Mengurai tautan bagikan Google Maps...';
                statusMapsText.style.color = '#0369a1';
            }
            try {
                const res = await fetch(resolveMapsUrl + '?url=' + encodeURIComponent(rawUrl), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                const json = await res.json();
                const d = (json && typeof json === 'object')
                    ? (json.data || json.result || json)
                    : null;

                if (d) {
                    const koorServer = String(d.koordinat || (d.lat && d.lng ? (d.lat + ', ' + d.lng) : '')).trim();
                    if (koorServer) {
                        setNilaiInputNormal(koorInput, koorServer);
                    }

                    const embedServer = String(d.embed_url || d.embedUrl || d.url_embed || '').trim();
                    if (embedServer) {
                        setStatusDanIframe(embedServer, d.pesan || 'Tautan bagikan Google Maps berhasil dimuat.', '#0f766e');
                        return;
                    }

                    const urlTujuanServer = String(d.resolved_url || d.final_url || d.redirect_url || d.share_url || '').trim();
                    if (urlTujuanServer && urlTujuanServer !== rawUrl) {
                        const hasilUrai = uraikanUrlLengkapKeEmbed(urlTujuanServer);
                        if (hasilUrai) {
                            if (hasilUrai.koordinat) {
                                setNilaiInputNormal(koorInput, hasilUrai.koordinat);
                            }
                            setStatusDanIframe(hasilUrai.embedUrl, hasilUrai.pesan, '#0f766e');
                            return;
                        }
                    }

                    if (koorServer) {
                        const embedDariKoor = 'https://www.google.com/maps?q=' + encodeURIComponent(koorServer) + '&hl=id&z=16&output=embed';
                        setStatusDanIframe(embedDariKoor, 'Koordinat berhasil diurai: ' + koorServer, '#0f766e');
                        return;
                    }
                }

                setStatusDanIframe('', (d && d.pesan) || 'Tautan singkat terdeteksi. Klik Simpan untuk memproses atau tempel URL lengkap dari browser.', '#b45309');
            } catch (err) {
                setStatusDanIframe('', 'Tautan singkat Google Maps terdeteksi — akan otomatis dikonversi saat Anda menekan Simpan.', '#b45309');
            }
            return;
        }

        // 5. Jika URL lengkap Google Maps
        if (rawUrl && apakahUrlGoogleMaps(rawUrl)) {
            if (shareHidden && !/\/maps\/embed/i.test(rawUrl) && !/[?&]output=embed\b/i.test(rawUrl)) {
                shareHidden.value = rawUrl;
            }
            const hasilUrl = uraikanUrlLengkapKeEmbed(rawUrl);
            if (hasilUrl) {
                if (hasilUrl.koordinat) {
                    setNilaiInputNormal(koorInput, hasilUrl.koordinat);
                }
                setStatusDanIframe(hasilUrl.embedUrl, hasilUrl.pesan, '#0f766e');
                return;
            }
        }

        // 6. Jika URL lain atau teks alamat/nama lokasi ditempelkan
        if (rawUrl) {
            if (/^https?:\/\//i.test(rawUrl)) {
                const hasilUmum = uraikanUrlLengkapKeEmbed(rawUrl);
                if (hasilUmum) {
                    if (hasilUmum.koordinat) {
                        setNilaiInputNormal(koorInput, hasilUmum.koordinat);
                    }
                    setStatusDanIframe(hasilUmum.embedUrl, hasilUmum.pesan, '#0f766e');
                    return;
                }
            } else {
                const embedAlamat = 'https://www.google.com/maps?q=' + encodeURIComponent(rawUrl) + '&hl=id&z=16&output=embed';
                setStatusDanIframe(embedAlamat, 'Pratinjau lokasi berdasarkan nama/alamat.', '#0f766e');
                return;
            }
        }

        // 7. Fallback jika kolom koordinat terisi
        if (rawKoor) {
            const koorValid = ekstrakKoordinatDariTeks(rawKoor);
            if (koorValid) {
                const embedKoor = 'https://www.google.com/maps?q=' + encodeURIComponent(koorValid) + '&hl=id&z=16&output=embed';
                setStatusDanIframe(embedKoor, 'Koordinat lokasi terbaca: ' + koorValid, '#0f766e');
                return;
            }
        }

        setStatusDanIframe('', '', '#0f766e');
    }

    function jadwalkanPratinjauMaps(sumber, jedaMs) {
        window.clearTimeout(mapsTimer);
        mapsTimer = window.setTimeout(function () {
            perbaruiPratinjauMaps(sumber);
        }, typeof jedaMs === 'number' ? jedaMs : 200);
    }

    if (mapsInput) {
        mapsInput.addEventListener('paste', function (e) {
            if (e.clipboardData) {
                const teksTempel = e.clipboardData.getData('text/plain');
                if (typeof teksTempel === 'string' && teksTempel.length > 0) {
                    e.preventDefault();
                    const bersih = teksTempel.trim();
                    const start  = mapsInput.selectionStart ?? mapsInput.value.length;
                    const end    = mapsInput.selectionEnd ?? mapsInput.value.length;
                    const gabungan = mapsInput.value.slice(0, start) + bersih + mapsInput.value.slice(end);
                    setNilaiInputNormal(mapsInput, gabungan);
                    const pos = start + bersih.length;
                    if (mapsInput.setSelectionRange) {
                        mapsInput.setSelectionRange(pos, pos);
                    }
                    perbaruiPratinjauMaps('url');
                    return;
                }
            }
            jadwalkanPratinjauMaps('url', 20);
        }, true);

        mapsInput.addEventListener('input', function () {
            jadwalkanPratinjauMaps('url', 220);
        });
        mapsInput.addEventListener('change', function () {
            perbaruiPratinjauMaps('url');
        });
    }

    if (koorInput) {
        koorInput.addEventListener('paste', function (e) {
            if (e.clipboardData) {
                const teksTempel = e.clipboardData.getData('text/plain');
                if (typeof teksTempel === 'string' && teksTempel.length > 0) {
                    e.preventDefault();
                    const bersih = teksTempel.trim();
                    setNilaiInputNormal(koorInput, bersih);
                    perbaruiPratinjauMaps('koordinat');
                    return;
                }
            }
            jadwalkanPratinjauMaps('koordinat', 20);
        }, true);

        koorInput.addEventListener('input', function () {
            jadwalkanPratinjauMaps('koordinat', 220);
        });
        koorInput.addEventListener('change', function () {
            perbaruiPratinjauMaps('koordinat');
        });
    }

    if (btnPratinjau) {
        btnPratinjau.addEventListener('click', function () {
            perbaruiPratinjauMaps('url');
        });
    }

    // ---------------------------------------------------------
    // 3. EDITOR CROP FOTO INTERAKTIF (HTML5 CANVAS)
    // ---------------------------------------------------------
    const modal       = document.getElementById('ppCropModal');
    const titleEl     = document.getElementById('ppCropTitle');
    const canvas      = document.getElementById('ppCropCanvas');
    const ctx         = canvas.getContext('2d');
    const zoomRange   = document.getElementById('ppCropZoomRange');
    const zoomValEl   = document.getElementById('ppCropZoomVal');
    const dimInfoEl   = document.getElementById('ppCropDimInfo');
    const ratioBtns   = document.querySelectorAll('.pp-ratio-btn');

    let state = {
        targetKey: '',
        maxWidth: 1920,
        aspectRatio: 0,
        sourceImg: null,
        baseCanvas: null,
        rotation: 0,
        zoom: 1,
        scaleToDisplay: 1,
        crop: { x: 0, y: 0, w: 100, h: 100 },
        dragMode: null,
        startX: 0,
        startY: 0,
        startCrop: null,
        mimeType: 'image/jpeg'
    };

    function bangunBaseCanvas() {
        const img = state.sourceImg;
        if (!img) return;

        const rot = ((state.rotation % 360) + 360) % 360;
        const swap = (rot === 90 || rot === 270);
        const w = swap ? img.naturalHeight : img.naturalWidth;
        const h = swap ? img.naturalWidth : img.naturalHeight;

        const off = document.createElement('canvas');
        off.width  = w;
        off.height = h;
        const octx = off.getContext('2d');
        octx.save();
        octx.translate(w / 2, h / 2);
        octx.rotate((rot * Math.PI) / 180);
        octx.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2);
        octx.restore();

        state.baseCanvas = off;
    }

    function sesuaikanUkuranCanvas() {
        if (!state.baseCanvas) return;
        const maxStageW = Math.min(760, window.innerWidth - 64);
        const maxStageH = Math.min(440, Math.round(window.innerHeight * 0.52));

        const bw = state.baseCanvas.width;
        const bh = state.baseCanvas.height;
        const fitScale = Math.min(maxStageW / bw, maxStageH / bh, 1);

        state.scaleToDisplay = fitScale;
        canvas.width  = Math.max(180, Math.round(bw * fitScale));
        canvas.height = Math.max(140, Math.round(bh * fitScale));
    }

    function inisialisasiKotakCrop() {
        const cw = canvas.width;
        const ch = canvas.height;
        let w = cw * 0.86;
        let h = ch * 0.86;

        if (state.aspectRatio > 0) {
            if (w / h > state.aspectRatio) {
                w = h * state.aspectRatio;
            } else {
                h = w / state.aspectRatio;
            }
        }

        state.crop = {
            x: Math.round((cw - w) / 2),
            y: Math.round((ch - h) / 2),
            w: Math.round(w),
            h: Math.round(h)
        };
    }

    function perbaruiInfoDimensi() {
        if (!state.baseCanvas) return;
        const rasioKeAsli = 1 / (state.scaleToDisplay * state.zoom);
        let outW = Math.round(state.crop.w * rasioKeAsli);
        let outH = Math.round(state.crop.h * rasioKeAsli);

        if (outW > state.maxWidth && state.maxWidth > 0) {
            const skala = state.maxWidth / outW;
            outW = state.maxWidth;
            outH = Math.round(outH * skala);
        }
        dimInfoEl.textContent = 'Ukuran Hasil: ' + outW + ' × ' + outH + ' px';
    }

    function gambarCanvas() {
        if (!state.baseCanvas) return;
        const cw = canvas.width;
        const ch = canvas.height;

        ctx.clearRect(0, 0, cw, ch);

        const zw = cw * state.zoom;
        const zh = ch * state.zoom;
        const zx = (cw - zw) / 2;
        const zy = (ch - zh) / 2;
        ctx.drawImage(state.baseCanvas, zx, zy, zw, zh);

        const c = state.crop;
        ctx.save();
        ctx.fillStyle = 'rgba(15, 23, 42, 0.62)';
        ctx.beginPath();
        ctx.rect(0, 0, cw, ch);
        ctx.rect(c.x, c.y, c.w, c.h);
        ctx.fill('evenodd');
        ctx.restore();

        ctx.save();
        ctx.strokeStyle = '#14b8a6';
        ctx.lineWidth = 2;
        ctx.strokeRect(c.x, c.y, c.w, c.h);

        ctx.strokeStyle = 'rgba(255, 255, 255, 0.38)';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(c.x + c.w / 3, c.y);
        ctx.lineTo(c.x + c.w / 3, c.y + c.h);
        ctx.moveTo(c.x + (2 * c.w) / 3, c.y);
        ctx.lineTo(c.x + (2 * c.w) / 3, c.y + c.h);
        ctx.moveTo(c.x, c.y + c.h / 3);
        ctx.lineTo(c.x + c.w, c.y + c.h / 3);
        ctx.moveTo(c.x, c.y + (2 * c.h) / 3);
        ctx.lineTo(c.x + c.w, c.y + (2 * c.h) / 3);
        ctx.stroke();

        const hs = 10;
        const handles = [
            [c.x, c.y],
            [c.x + c.w, c.y],
            [c.x, c.y + c.h],
            [c.x + c.w, c.y + c.h]
        ];
        ctx.fillStyle = '#ffffff';
        ctx.strokeStyle = '#0f766e';
        ctx.lineWidth = 2;
        handles.forEach(function (pt) {
            ctx.fillRect(pt[0] - hs / 2, pt[1] - hs / 2, hs, hs);
            ctx.strokeRect(pt[0] - hs / 2, pt[1] - hs / 2, hs, hs);
        });
        ctx.restore();

        perbaruiInfoDimensi();
    }

    function setRasioAktif(ratioVal) {
        state.aspectRatio = parseFloat(ratioVal) || 0;
        ratioBtns.forEach(function (btn) {
            const btnRatio = parseFloat(btn.getAttribute('data-ratio')) || 0;
            btn.classList.toggle('active', Math.abs(btnRatio - state.aspectRatio) < 0.02);
        });
        if (state.baseCanvas) {
            inisialisasiKotakCrop();
            gambarCanvas();
        }
    }

    function bukaModalCrop(targetKey, imageSrc, mimeType) {
        const box = document.querySelector('.pp-media-box[data-media-key="' + targetKey + '"]');
        if (!box) return;

        state.targetKey       = targetKey;
        state.maxWidth        = parseInt(box.getAttribute('data-max-width') || '1920', 10);
        state.rotation        = 0;
        state.zoom            = 1;
        state.mimeType        = (mimeType === 'image/png' || mimeType === 'image/webp') ? mimeType : 'image/jpeg';
        zoomRange.value       = '100';
        zoomValEl.textContent = '100%';
        titleEl.textContent   = box.getAttribute('data-title') || 'Sesuaikan & Crop Foto';

        const defaultRatio = parseFloat(box.getAttribute('data-ratio') || '0');

        const img = new Image();
        img.onload = function () {
            state.sourceImg = img;
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            bangunBaseCanvas();
            sesuaikanUkuranCanvas();
            setRasioAktif(defaultRatio);
        };
        img.onerror = function () {
            tampilkanNotifikasiKustom(
                'Gagal Memuat Gambar',
                'Gambar tidak dapat dimuat ke editor crop. Pastikan format berkas JPG, PNG, atau WEBP.'
            );
        };
        img.src = imageSrc;
    }

    function tutupModalCrop() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
    }

    function posisiPointer(evt) {
        const rect = canvas.getBoundingClientRect();
        const clientX = evt.touches ? evt.touches[0].clientX : evt.clientX;
        const clientY = evt.touches ? evt.touches[0].clientY : evt.clientY;
        return {
            x: (clientX - rect.left) * (canvas.width / rect.width),
            y: (clientY - rect.top) * (canvas.height / rect.height)
        };
    }

    function deteksiModeDrag(px, py) {
        const c = state.crop;
        const tol = 16;
        if (Math.abs(px - c.x) <= tol && Math.abs(py - c.y) <= tol) return 'nw';
        if (Math.abs(px - (c.x + c.w)) <= tol && Math.abs(py - c.y) <= tol) return 'ne';
        if (Math.abs(px - c.x) <= tol && Math.abs(py - (c.y + c.h)) <= tol) return 'sw';
        if (Math.abs(px - (c.x + c.w)) <= tol && Math.abs(py - (c.y + c.h)) <= tol) return 'se';
        if (px >= c.x && px <= c.x + c.w && py >= c.y && py <= c.y + c.h) return 'move';
        return null;
    }

    function mulaiDrag(evt) {
        const pt = posisiPointer(evt);
        const mode = deteksiModeDrag(pt.x, pt.y);
        if (!mode) return;
        evt.preventDefault();
        state.dragMode  = mode;
        state.startX    = pt.x;
        state.startY    = pt.y;
        state.startCrop = Object.assign({}, state.crop);
    }

    function gerakDrag(evt) {
        const pt = posisiPointer(evt);
        if (!state.dragMode) {
            const hover = deteksiModeDrag(pt.x, pt.y);
            canvas.style.cursor = hover === 'move' ? 'move' : (hover ? 'nwse-resize' : 'crosshair');
            return;
        }
        evt.preventDefault();

        const dx = pt.x - state.startX;
        const dy = pt.y - state.startY;
        const sc = state.startCrop;
        const cw = canvas.width;
        const ch = canvas.height;
        const minSize = 36;

        if (state.dragMode === 'move') {
            state.crop.x = Math.max(0, Math.min(cw - sc.w, sc.x + dx));
            state.crop.y = Math.max(0, Math.min(ch - sc.h, sc.y + dy));
            gambarCanvas();
            return;
        }

        let nx = sc.x;
        let ny = sc.y;
        let nw = sc.w;
        let nh = sc.h;

        if (state.dragMode === 'se') {
            nw = Math.max(minSize, Math.min(cw - sc.x, sc.w + dx));
            nh = state.aspectRatio > 0 ? nw / state.aspectRatio : Math.max(minSize, Math.min(ch - sc.y, sc.h + dy));
            if (sc.y + nh > ch) {
                nh = ch - sc.y;
                if (state.aspectRatio > 0) nw = nh * state.aspectRatio;
            }
        } else if (state.dragMode === 'sw') {
            const maxW = sc.x + sc.w;
            nw = Math.max(minSize, Math.min(maxW, sc.w - dx));
            nh = state.aspectRatio > 0 ? nw / state.aspectRatio : Math.max(minSize, Math.min(ch - sc.y, sc.h + dy));
            if (sc.y + nh > ch) {
                nh = ch - sc.y;
                if (state.aspectRatio > 0) nw = nh * state.aspectRatio;
            }
            nx = maxW - nw;
        } else if (state.dragMode === 'ne') {
            const maxH = sc.y + sc.h;
            nw = Math.max(minSize, Math.min(cw - sc.x, sc.w + dx));
            nh = state.aspectRatio > 0 ? nw / state.aspectRatio : Math.max(minSize, Math.min(maxH, sc.h - dy));
            if (nh > maxH) {
                nh = maxH;
                if (state.aspectRatio > 0) nw = nh * state.aspectRatio;
            }
            ny = maxH - nh;
        } else if (state.dragMode === 'nw') {
            const maxW = sc.x + sc.w;
            const maxH = sc.y + sc.h;
            nw = Math.max(minSize, Math.min(maxW, sc.w - dx));
            nh = state.aspectRatio > 0 ? nw / state.aspectRatio : Math.max(minSize, Math.min(maxH, sc.h - dy));
            if (nh > maxH) {
                nh = maxH;
                if (state.aspectRatio > 0) nw = nh * state.aspectRatio;
            }
            nx = maxW - nw;
            ny = maxH - nh;
        }

        state.crop = {
            x: Math.round(nx),
            y: Math.round(ny),
            w: Math.round(nw),
            h: Math.round(nh)
        };
        gambarCanvas();
    }

    function selesaiDrag() {
        state.dragMode = null;
    }

    canvas.addEventListener('mousedown', mulaiDrag);
    window.addEventListener('mousemove', gerakDrag);
    window.addEventListener('mouseup', selesaiDrag);
    canvas.addEventListener('touchstart', mulaiDrag, { passive: false });
    window.addEventListener('touchmove', gerakDrag, { passive: false });
    window.addEventListener('touchend', selesaiDrag);

    ratioBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            setRasioAktif(this.getAttribute('data-ratio'));
        });
    });

    zoomRange.addEventListener('input', function () {
        state.zoom = parseInt(this.value, 10) / 100;
        zoomValEl.textContent = this.value + '%';
        gambarCanvas();
    });

    document.getElementById('ppCropRotateLeft').addEventListener('click', function () {
        state.rotation -= 90;
        bangunBaseCanvas();
        sesuaikanUkuranCanvas();
        inisialisasiKotakCrop();
        gambarCanvas();
    });

    document.getElementById('ppCropRotateRight').addEventListener('click', function () {
        state.rotation += 90;
        bangunBaseCanvas();
        sesuaikanUkuranCanvas();
        inisialisasiKotakCrop();
        gambarCanvas();
    });

    document.getElementById('ppCropResetBtn').addEventListener('click', function () {
        state.zoom = 1;
        zoomRange.value = '100';
        zoomValEl.textContent = '100%';
        inisialisasiKotakCrop();
        gambarCanvas();
    });

    document.getElementById('ppCropCloseBtn').addEventListener('click', tutupModalCrop);
    document.getElementById('ppCropCancelBtn').addEventListener('click', tutupModalCrop);

    document.getElementById('ppCropApplyBtn').addEventListener('click', function () {
        if (!state.baseCanvas || !state.targetKey) return;

        const cw = canvas.width;
        const ch = canvas.height;
        const bw = state.baseCanvas.width;
        const bh = state.baseCanvas.height;

        const zw = cw * state.zoom;
        const zh = ch * state.zoom;
        const zx = (cw - zw) / 2;
        const zy = (ch - zh) / 2;

        let sx = ((state.crop.x - zx) / zw) * bw;
        let sy = ((state.crop.y - zy) / zh) * bh;
        let sw = (state.crop.w / zw) * bw;
        let sh = (state.crop.h / zh) * bh;

        sx = Math.max(0, Math.min(bw - 1, sx));
        sy = Math.max(0, Math.min(bh - 1, sy));
        sw = Math.max(10, Math.min(bw - sx, sw));
        sh = Math.max(10, Math.min(bh - sy, sh));

        let outW = Math.round(sw);
        let outH = Math.round(sh);
        if (outW > state.maxWidth && state.maxWidth > 0) {
            const skala = state.maxWidth / outW;
            outW = state.maxWidth;
            outH = Math.round(outH * skala);
        }

        const hasilCanvas = document.createElement('canvas');
        hasilCanvas.width  = outW;
        hasilCanvas.height = outH;
        const hctx = hasilCanvas.getContext('2d');

        if (state.mimeType === 'image/jpeg') {
            hctx.fillStyle = '#ffffff';
            hctx.fillRect(0, 0, outW, outH);
        }

        hctx.drawImage(state.baseCanvas, sx, sy, sw, sh, 0, 0, outW, outH);
        const dataUrl = hasilCanvas.toDataURL(state.mimeType, 0.90);

        const key           = state.targetKey;
        const fileInput     = document.getElementById('input-' + key);
        const hiddenCropped = document.getElementById('cropped-' + key);
        const imgPreview    = document.getElementById('img-preview-' + key);
        const emptyBox      = document.getElementById('empty-' + key);
        const statusBadge   = document.getElementById('status-' + key);
        const dimBadge      = document.getElementById('dim-' + key);
        const recropBtn     = document.querySelector('.btn-recrop[data-target="' + key + '"]');

        if (hiddenCropped) hiddenCropped.value = dataUrl;
        if (fileInput) fileInput.value = '';
        if (emptyBox) emptyBox.style.display = 'none';
        if (imgPreview) {
            imgPreview.src = dataUrl;
            imgPreview.style.display = 'block';
        }
        if (statusBadge) {
            statusBadge.textContent = 'Siap diunggah (Sudah di-crop)';
            statusBadge.className = 'pp-badge-info cropped';
        }
        if (dimBadge) {
            dimBadge.textContent = outW + ' × ' + outH + ' px';
        }
        if (recropBtn) {
            recropBtn.style.display = 'inline-flex';
        }

        tutupModalCrop();
    });

    // ---------------------------------------------------------
    // 4. PENGHUBUNG KARTU UPLOAD (PILIH FILE, DRAG & DROP, CROP ULANG)
    // ---------------------------------------------------------
    function bacaBerkasKeCropper(targetKey, file) {
        if (!file) return;
        const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            tampilkanNotifikasiKustom('Format Tidak Didukung', 'Format berkas gambar harus JPG, PNG, atau WEBP.');
            return;
        }
        if (file.size > 12 * 1024 * 1024) {
            tampilkanNotifikasiKustom('Ukuran Terlalu Besar', 'Ukuran file gambar maksimal 12 MB.');
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            const imgPreview = document.getElementById('img-preview-' + targetKey);
            if (imgPreview) {
                imgPreview.setAttribute('data-original-src', e.target.result);
            }
            bukaModalCrop(targetKey, e.target.result, file.type);
        };
        reader.readAsDataURL(file);
    }

    document.querySelectorAll('.btn-pilih-crop').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = this.getAttribute('data-target');
            const input = document.getElementById('input-' + key);
            if (input) {
                input.value = '';
                input.click();
            }
        });
    });

    document.querySelectorAll('input[type="file"][id^="input-"]').forEach(function (input) {
        input.addEventListener('change', function () {
            const key = this.id.replace('input-', '');
            if (this.files && this.files[0]) {
                bacaBerkasKeCropper(key, this.files[0]);
            }
        });
    });

    document.querySelectorAll('.btn-recrop').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = this.getAttribute('data-target');
            const imgPreview = document.getElementById('img-preview-' + key);
            if (!imgPreview) return;

            const src = imgPreview.getAttribute('data-original-src') || imgPreview.src;
            if (!src) return;

            if (src.startsWith('data:')) {
                bukaModalCrop(key, src, 'image/jpeg');
            } else {
                fetch(src)
                    .then(function (res) { return res.blob(); })
                    .then(function (blob) {
                        const objUrl = URL.createObjectURL(blob);
                        bukaModalCrop(key, objUrl, blob.type || 'image/jpeg');
                    })
                    .catch(function () {
                        bukaModalCrop(key, src, 'image/jpeg');
                    });
            }
        });
    });

    document.querySelectorAll('.pp-media-box').forEach(function (box) {
        const key = box.getAttribute('data-media-key');
        box.addEventListener('dragover', function (e) {
            e.preventDefault();
            this.classList.add('dragover');
        });
        box.addEventListener('dragleave', function () {
            this.classList.remove('dragover');
        });
        box.addEventListener('drop', function (e) {
            e.preventDefault();
            this.classList.remove('dragover');
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                bacaBerkasKeCropper(key, e.dataTransfer.files[0]);
            }
        });
    });
})();
</script>

<?php if ($layoutExtend !== ''): ?>
    <?= $this->endSection() ?>
<?php elseif ($footerInclude !== '' && is_file(APPPATH . 'Views/' . $footerInclude . '.php')): ?>
    <?= $this->include($footerInclude) ?>
<?php endif; ?>
