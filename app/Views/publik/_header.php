<?php
$identitasDesa = is_array($identitasDesa ?? null) ? $identitasDesa : [];
$pengaturan    = is_array($pengaturan ?? null) ? $pengaturan : [];
$sebutanDesa   = trim((string) ($sebutanDesa ?? ($pengaturan['sebutan_desa'] ?? ($identitasDesa['sebutan_desa'] ?? 'Gampong')))) ?: 'Gampong';
$namaDesa      = trim((string) ($namaDesa ?? ($pengaturan['nama_desa'] ?? ($identitasDesa['nama_desa'] ?? ($identitasDesa['nama_gampong'] ?? '')))));
$desaLengkap   = trim((string) ($desaLengkap ?? trim($sebutanDesa . ' ' . $namaDesa)));
if ($desaLengkap === '' || strcasecmp($desaLengkap, $sebutanDesa) === 0) {
    $desaLengkap = 'Gampong Bantayan Barat';
}

$menuData = is_array($menuData ?? null) ? $menuData : ['induk' => [], 'submenu_map' => [], 'status_modul' => []];

$resolveMediaHeader = static function (?string $nilai, string $folderDefault = 'uploads/profil/'): string {
    $v = trim((string) $nilai);
    if ($v === '') {
        return '';
    }
    if (preg_match('~^(https?:)?//~i', $v) || str_starts_with($v, 'data:')) {
        return $v;
    }
    $bersih = ltrim($v, '/');
    if (strpos($bersih, '/') !== false) {
        return base_url($bersih);
    }
    return base_url(rtrim($folderDefault, '/') . '/' . $bersih);
};

$logoKandidat = [
    $logoDesaUrl ?? '',
    $logoUrl ?? '',
    $pengaturan['logo_desa'] ?? '',
    $pengaturan['lambang_desa'] ?? '',
    $pengaturan['logo'] ?? '',
    $identitasDesa['logo_desa'] ?? '',
    $identitasDesa['lambang_desa'] ?? '',
    $identitasDesa['logo'] ?? '',
];

$logoDesaUrl = '';
foreach ($logoKandidat as $lk) {
    $resolved = $resolveMediaHeader((string) $lk, 'uploads/profil/');
    if ($resolved !== '') {
        $logoDesaUrl = $resolved;
        break;
    }
}

$faviconKandidat = [
    $faviconDesaUrl ?? '',
    $faviconUrl ?? '',
    $pengaturan['favicon'] ?? '',
    $identitasDesa['favicon'] ?? '',
    $logoDesaUrl,
];

$faviconDesaUrl = '';
foreach ($faviconKandidat as $fk) {
    $resolved = $resolveMediaHeader((string) $fk, 'uploads/profil/');
    if ($resolved !== '') {
        $faviconDesaUrl = $resolved;
        break;
    }
}

$judulKandidat = trim((string) (
    $pageTitle
    ?? $title
    ?? $judul_halaman
    ?? $meta_title
    ?? ''
));

if ($judulKandidat === '') {
    $pageTitle = 'Portal Resmi ' . $desaLengkap;
} elseif (stripos($judulKandidat, $desaLengkap) === false) {
    $pageTitle = $judulKandidat . ' | ' . $desaLengkap;
} else {
    $pageTitle = $judulKandidat;
}

$set = static function (string $kunci, string $default = '') use ($pengaturan): string {
    if (! array_key_exists($kunci, $pengaturan) || $pengaturan[$kunci] === null) {
        return $default;
    }
    return (string) $pengaturan[$kunci];
};

$hitungTeksKontras = static function (string $hexColor): string {
    $hex = ltrim(trim($hexColor), '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return '#ffffff';
    }
    $r   = hexdec(substr($hex, 0, 2));
    $g   = hexdec(substr($hex, 2, 2));
    $b   = hexdec(substr($hex, 4, 2));
    $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
    return $yiq >= 165 ? '#0f172a' : '#ffffff';
};

$hexKeRgb = static function (string $hexColor): string {
    $hex = ltrim(trim($hexColor), '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return '15, 118, 110';
    }
    return hexdec(substr($hex, 0, 2)) . ', ' . hexdec(substr($hex, 2, 2)) . ', ' . hexdec(substr($hex, 4, 2));
};

$warnaUtama = trim($set('warna_utama_publik', '#0f766e'));
if (! preg_match('/^#[0-9a-fA-F]{6}$/', $warnaUtama)) {
    $warnaUtama = '#0f766e';
}
$warnaAksen = trim($set('warna_aksen_publik', '#d97706'));
if (! preg_match('/^#[0-9a-fA-F]{6}$/', $warnaAksen)) {
    $warnaAksen = '#d97706';
}

$warnaUtamaRgb    = $hexKeRgb($warnaUtama);
$teksUtamaKontras = $hitungTeksKontras($warnaUtama);
$teksAksenKontras = $hitungTeksKontras($warnaAksen);

$menuInduk   = is_array($menuData['induk'] ?? null) ? $menuData['induk'] : [];
$submenuMap  = is_array($menuData['submenu_map'] ?? null) ? $menuData['submenu_map'] : [];
$statusModul = is_array($menuData['status_modul'] ?? null) ? $menuData['status_modul'] : [];

$modulAktif = static function (string $kode) use ($statusModul): bool {
    if (! isset($statusModul[$kode])) {
        return true;
    }
    return (bool) ($statusModul[$kode]['aktif'] ?? true);
};

$cssFile = FCPATH . 'assets/css/publik/beranda.css';
$cssVer  = is_file($cssFile) ? (string) filemtime($cssFile) : '7';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="<?= esc($warnaUtama) ?>">
    <title><?= esc($pageTitle) ?></title>
    <meta name="description" content="<?= esc($set('seo_meta_deskripsi')) ?>">

    <?php if ($faviconDesaUrl !== ''): ?>
        <link rel="icon" href="<?= esc($faviconDesaUrl) ?>">
        <link rel="shortcut icon" href="<?= esc($faviconDesaUrl) ?>">
        <link rel="apple-touch-icon" href="<?= esc($faviconDesaUrl) ?>">
    <?php endif; ?>
<link rel="stylesheet" href="<?= base_url('assets/css/publik.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/publik.css') ?: '1' ?>">
    <style>
        html {
            -webkit-text-size-adjust: 100%;
            scroll-behavior: smooth;
        }
        .pb-body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            background-color: #f8fafc;
            color: #0f172a;
            padding-left: env(safe-area-inset-left);
            padding-right: env(safe-area-inset-right);
        }
        .pb-main-page {
            flex: 1;
        }
        .pb-body .pb-btn-utama,
        .pb-body a.pb-btn-utama,
        .pb-body button.pb-btn-utama {
            background-color: var(--pb-utama, <?= esc($warnaUtama) ?>) !important;
            border-color: var(--pb-utama, <?= esc($warnaUtama) ?>) !important;
            color: var(--pb-utama-teks, <?= esc($teksUtamaKontras) ?>) !important;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.18s ease, filter 0.18s ease, box-shadow 0.18s ease;
        }
        .pb-body .pb-btn-utama:hover,
        .pb-body a.pb-btn-utama:hover,
        .pb-body button.pb-btn-utama:hover {
            filter: brightness(0.93);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.14);
        }
        .pb-brand-logo-box {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3px;
            flex-shrink: 0;
        }
        .pb-brand-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        /* Header Sub-Halaman Layanan Publik */
        .pb-subhero {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, var(--pb-utama, <?= esc($warnaUtama) ?>) 0%, #0f172a 100%);
            color: #ffffff;
            padding: 2.35rem 0 3.75rem;
        }
        .pb-subhero::after {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 86% 18%, rgba(255, 255, 255, 0.1), transparent 50%);
            pointer-events: none;
        }
        .pb-subhero-inner {
            position: relative;
            z-index: 2;
            max-width: 760px;
        }
        .pb-breadcrumb {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.85);
            margin-bottom: 0.75rem;
        }
        .pb-breadcrumb a {
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
        }
        .pb-breadcrumb a:hover {
            text-decoration: underline;
        }
        .pb-subhero h1 {
            margin: 0 0 0.5rem;
            font-size: clamp(1.45rem, 3.2vw, 2.2rem);
            font-weight: 800;
            line-height: 1.22;
            letter-spacing: -0.02em;
            color: #ffffff;
        }
        .pb-subhero p {
            margin: 0;
            font-size: clamp(0.88rem, 1.4vw, 1rem);
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.9);
            max-width: 64ch;
        }

        /* Navigasi Tab Layanan Publik */
        .pb-service-tabs-wrap {
            margin-top: -1.4rem;
            position: relative;
            z-index: 5;
        }
        .pb-service-tabs {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.55rem;
            background: #ffffff;
            padding: 0.45rem;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
        }
        .pb-service-tab {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.7rem 0.65rem;
            border-radius: 11px;
            font-size: 0.85rem;
            font-weight: 700;
            color: #475569;
            text-decoration: none;
            text-align: center;
            transition: background-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
        }
        .pb-service-tab:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .pb-service-tab.is-active {
            background: var(--pb-utama, <?= esc($warnaUtama) ?>);
            color: var(--pb-utama-teks, <?= esc($teksUtamaKontras) ?>);
            box-shadow: 0 4px 12px rgba(var(--pb-utama-rgb, <?= esc($warnaUtamaRgb) ?>), 0.28);
        }
        @media (max-width: 640px) {
            .pb-service-tabs {
                gap: 0.35rem;
                padding: 0.35rem;
            }
            .pb-service-tab {
                flex-direction: column;
                gap: 0.25rem;
                padding: 0.55rem 0.35rem;
                font-size: 0.74rem;
                line-height: 1.2;
            }
        }
    </style>
</head>
<body class="pb-body" style="--pb-utama: <?= esc($warnaUtama) ?>; --pb-utama-rgb: <?= esc($warnaUtamaRgb) ?>; --pb-aksen: <?= esc($warnaAksen) ?>; --pb-utama-teks: <?= esc($teksUtamaKontras) ?>; --pb-aksen-teks: <?= esc($teksAksenKontras) ?>;">

<!-- Running Text -->
<?php if ($set('running_text_aktif', '1') === '1' && trim($set('running_text_isi')) !== ''): ?>
    <div class="pb-ticker" role="region" aria-label="Informasi Terkini">
        <div class="pb-container pb-ticker-inner">
            <span class="pb-ticker-badge">INFO TERKINI</span>
            <div class="pb-ticker-track">
                <span class="pb-ticker-text"><?= esc($set('running_text_isi')) ?></span>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Header Navigasi Utama -->
<header class="pb-navbar" id="pbNavbar">
    <div class="pb-container pb-navbar-inner">
        <a href="<?= site_url('/') ?>" class="pb-brand">
            <?php if ($logoDesaUrl !== ''): ?>
                <div class="pb-brand-logo-box">
                    <img src="<?= esc($logoDesaUrl) ?>" alt="Logo <?= esc($desaLengkap) ?>">
                </div>
            <?php else: ?>
                <div class="pb-brand-mark"><?= esc(mb_substr($namaDesa !== '' ? $namaDesa : $sebutanDesa, 0, 1)) ?></div>
            <?php endif; ?>
            <div class="pb-brand-text">
                <div class="pb-brand-title"><?= esc($desaLengkap) ?></div>
                <div class="pb-brand-sub">Portal Pelayanan &amp; Informasi Publik</div>
            </div>
        </a>

        <!-- Menu Desktop -->
        <nav class="pb-nav-desktop" aria-label="Navigasi Utama">
            <?php foreach ($menuInduk as $m): ?>
                <?php
                $kode   = (string) ($m['kode_modul'] ?? '');
                $subs   = is_array($submenuMap[$kode] ?? null) ? $submenuMap[$kode] : [];
                $url    = trim((string) ($m['url_tujuan'] ?? '#'));
                $href   = ($url === '#' || preg_match('#^https?://#i', $url)) ? $url : site_url(ltrim($url, '/'));
                $target = ((int) ($m['buka_tab_baru'] ?? 0) === 1) ? ' target="_blank" rel="noopener"' : '';
                ?>
                <div class="pb-nav-item">
                    <a href="<?= esc($href) ?>" class="pb-nav-link"<?= $target ?><?= $url === '#' ? ' onclick="return false;"' : '' ?>>
                        <span><?= esc((string) ($m['label_tampil'] ?? $m['label_menu'] ?? '')) ?></span>
                        <?php if (! empty($subs)): ?>
                            <svg class="pb-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                            </svg>
                        <?php endif; ?>
                    </a>

                    <?php if (! empty($subs)): ?>
                        <div class="pb-dropdown">
                            <?php foreach ($subs as $sub): ?>
                                <?php
                                $sUrl  = trim((string) ($sub['url_tujuan'] ?? '#'));
                                $sHref = preg_match('#^https?://#i', $sUrl) ? $sUrl : site_url(ltrim($sUrl, '/'));
                                $sTgt  = ((int) ($sub['buka_tab_baru'] ?? 0) === 1) ? ' target="_blank" rel="noopener"' : '';
                                ?>
                                <a href="<?= esc($sHref) ?>"<?= $sTgt ?>>
                                    <span><?= esc((string) ($sub['label_tampil'] ?? $sub['label_menu'] ?? '')) ?></span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </nav>

        <!-- Tombol Aksi Desktop -->
        <div class="pb-nav-actions">
            <?php if ($modulAktif('layanan_mandiri')): ?>
                <a href="<?= site_url('warga/login') ?>" class="pb-btn pb-btn-sm pb-btn-utama">Login Warga</a>
            <?php endif; ?>
            <a href="<?= site_url('admin/login') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Login Admin</a>
        </div>

        <!-- Tombol Menu Seluler -->
        <button type="button" class="pb-burger" id="pbOpenDrawer" aria-label="Buka Menu Navigasi" aria-expanded="false" aria-controls="pbMobileDrawer">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
    </div>
</header>

<!-- Drawer Navigasi Seluler -->
<div class="pb-drawer-backdrop" id="pbDrawerBackdrop"></div>
<aside class="pb-drawer" id="pbMobileDrawer" aria-label="Menu Navigasi Seluler">
    <div class="pb-drawer-head">
        <div style="display:flex;align-items:center;gap:0.6rem;min-width:0;">
            <?php if ($logoDesaUrl !== ''): ?>
                <img src="<?= esc($logoDesaUrl) ?>" alt="Logo <?= esc($desaLengkap) ?>" style="width:32px;height:32px;object-fit:contain;flex-shrink:0;">
            <?php endif; ?>
            <span style="font-weight:800;font-size:0.95rem;color:var(--pb-teks);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($desaLengkap) ?></span>
        </div>
        <button type="button" class="pb-mob-toggle" id="pbCloseDrawer" aria-label="Tutup Menu">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    </div>

    <div class="pb-drawer-body">
        <?php foreach ($menuInduk as $idxMenu => $m): ?>
            <?php
            $kode   = (string) ($m['kode_modul'] ?? 'menu_' . $idxMenu);
            $subs   = is_array($submenuMap[$kode] ?? null) ? $submenuMap[$kode] : [];
            $url    = trim((string) ($m['url_tujuan'] ?? '#'));
            $href   = ($url === '#' || preg_match('#^https?://#i', $url)) ? $url : site_url(ltrim($url, '/'));
            $target = ((int) ($m['buka_tab_baru'] ?? 0) === 1) ? ' target="_blank" rel="noopener"' : '';
            $subId  = 'pbMobSub_' . preg_replace('/[^a-zA-Z0-9_]/', '', $kode);
            ?>
            <div class="pb-mob-group">
                <div class="pb-mob-row">
                    <?php if ($url === '#' && ! empty($subs)): ?>
                        <button type="button" class="pb-mob-link" style="background:none;border:0;text-align:left;cursor:pointer;" onclick="var btn=this.parentElement.querySelector('.pb-mob-toggle');if(btn)btn.click();">
                            <?= esc((string) ($m['label_tampil'] ?? $m['label_menu'] ?? '')) ?>
                        </button>
                    <?php else: ?>
                        <a href="<?= esc($href) ?>" class="pb-mob-link"<?= $target ?>>
                            <?= esc((string) ($m['label_tampil'] ?? $m['label_menu'] ?? '')) ?>
                        </a>
                    <?php endif; ?>

                    <?php if (! empty($subs)): ?>
                        <button type="button" class="pb-mob-toggle" data-target="<?= esc($subId) ?>" aria-expanded="false" aria-label="Tampilkan Submenu">
                            <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    <?php endif; ?>
                </div>

                <?php if (! empty($subs)): ?>
                    <div class="pb-mob-sublist" id="<?= esc($subId) ?>">
                        <?php foreach ($subs as $sub): ?>
                            <?php
                            $sUrl  = trim((string) ($sub['url_tujuan'] ?? '#'));
                            $sHref = preg_match('#^https?://#i', $sUrl) ? $sUrl : site_url(ltrim($sUrl, '/'));
                            $sTgt  = ((int) ($sub['buka_tab_baru'] ?? 0) === 1) ? ' target="_blank" rel="noopener"' : '';
                            ?>
                            <a href="<?= esc($sHref) ?>"<?= $sTgt ?>><?= esc((string) ($sub['label_tampil'] ?? $sub['label_menu'] ?? '')) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="pb-drawer-foot">
        <?php if ($modulAktif('layanan_mandiri')): ?>
            <a href="<?= site_url('warga/login') ?>" class="pb-btn pb-btn-sm pb-btn-utama">Login Warga</a>
        <?php endif; ?>
        <a href="<?= site_url('admin/login') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Login Admin</a>
    </div>
</aside>

<main class="pb-main-page">
