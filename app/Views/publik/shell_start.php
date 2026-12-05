<?php
$sebutanDesa = (string) ($sebutanDesa ?? 'Gampong');
$namaDesa    = (string) ($namaDesa ?? '');
$namaLengkap = (string) ($namaLengkap ?? trim($sebutanDesa . ' ' . $namaDesa));
$pengaturan  = (array) ($pengaturan ?? []);
$menuPublik  = (array) ($menuPublik ?? []);
$warnaUtama  = (string) ($pengaturan['warna_utama_publik'] ?? '#0f766e');
$warnaAksen  = (string) ($pengaturan['warna_aksen_publik'] ?? '#d97706');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc(($judul_halaman ?? 'Portal Publik') . ' - ' . $namaLengkap) ?></title>
    <meta name="description" content="<?= esc((string) ($pengaturan['seo_meta_deskripsi'] ?? '')) ?>">
    <style>
        :root {
            --pub-primary: <?= esc($warnaUtama) ?>;
            --pub-accent: <?= esc($warnaAksen) ?>;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            line-height: 1.55;
        }
        a { color: inherit; text-decoration: none; }
        .pub-topbar {
            background: #0f172a;
            color: #e2e8f0;
            font-size: 0.8rem;
            padding: 0.4rem 1rem;
        }
        .pub-container {
            max-width: 1180px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        .pub-topbar-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .pub-navbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }
        .pub-nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 68px;
            gap: 1rem;
        }
        .pub-brand {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-weight: 800;
            font-size: 1.05rem;
            color: var(--pub-primary);
        }
        .pub-brand-badge {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--pub-primary);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1rem;
        }
        .pub-nav-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.25rem;
        }
        .pub-nav-item {
            position: relative;
        }
        .pub-nav-link {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.55rem 0.8rem;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 600;
            color: #334155;
            transition: all 0.15s ease;
        }
        .pub-nav-link:hover {
            background: #f1f5f9;
            color: var(--pub-primary);
        }
        .pub-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            min-width: 245px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0.45rem;
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.12);
            display: none;
            z-index: 200;
        }
        .pub-nav-item:hover .pub-dropdown {
            display: block;
        }
        .pub-dropdown a {
            display: block;
            padding: 0.55rem 0.8rem;
            border-radius: 8px;
            font-size: 0.86rem;
            font-weight: 500;
            color: #1e293b;
        }
        .pub-dropdown a:hover {
            background: #f0fdfa;
            color: var(--pub-primary);
        }
        .pub-mobile-btn {
            display: none;
            border: 1px solid #cbd5e1;
            background: #fff;
            border-radius: 8px;
            padding: 0.45rem 0.7rem;
            font-size: 1.1rem;
            cursor: pointer;
        }
        @media (max-width: 991px) {
            .pub-mobile-btn { display: inline-flex; }
            .pub-nav-list {
                display: none;
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                padding-bottom: 1rem;
            }
            .pub-nav-list.open { display: flex; }
            .pub-nav-inner { flex-wrap: wrap; padding-top: 0.65rem; padding-bottom: 0.65rem; }
            .pub-dropdown {
                position: static;
                box-shadow: none;
                border: 0;
                padding-left: 1rem;
                background: #f8fafc;
                display: block;
            }
        }
        .pub-hero-sub {
            background: linear-gradient(135deg, var(--pub-primary) 0%, #0f172a 100%);
            color: #fff;
            padding: 2.25rem 0;
            margin-bottom: 1.75rem;
        }
        .pub-hero-sub h1 {
            margin: 0 0 0.35rem;
            font-size: 1.65rem;
            font-weight: 800;
        }
        .pub-hero-sub p {
            margin: 0;
            opacity: 0.92;
            font-size: 0.95rem;
        }
        .pub-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
            margin-bottom: 1.5rem;
        }
        .pub-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.15rem;
        }
        @media (max-width: 767px) {
            .pub-grid-2 { grid-template-columns: 1fr; }
        }
        .pub-label {
            display: block;
            font-size: 0.86rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 0.35rem;
        }
        .pub-input {
            width: 100%;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            padding: 0.72rem 0.95rem;
            font-size: 0.98rem;
            color: #0f172a;
            background: #fff;
        }
        .pub-input:focus {
            outline: none;
            border-color: var(--pub-primary);
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.14);
        }
        .pub-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.72rem 1.35rem;
            border-radius: 10px;
            border: 0;
            font-weight: 700;
            font-size: 0.92rem;
            cursor: pointer;
            transition: opacity 0.15s ease;
        }
        .pub-btn:hover { opacity: 0.92; }
        .pub-btn-primary {
            background: var(--pub-primary);
            color: #fff;
        }
        .pub-btn-outline {
            background: #fff;
            border: 1.5px solid #cbd5e1;
            color: #334155;
        }
        .pub-alert-err {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 0.95rem 1.1rem;
            border-radius: 12px;
            font-weight: 600;
            margin-bottom: 1.25rem;
        }
        .pub-alert-ok {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
            padding: 0.95rem 1.1rem;
            border-radius: 12px;
            font-weight: 600;
            margin-bottom: 1.25rem;
        }
        .pub-quick-links {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        .pub-quick-pill {
            background: rgba(255, 255, 255, 0.14);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .pub-quick-pill:hover {
            background: rgba(255, 255, 255, 0.24);
        }
        .pub-footer {
            background: #0f172a;
            color: #cbd5e1;
            padding: 2.25rem 0 1.5rem;
            margin-top: 3rem;
            font-size: 0.86rem;
        }
    </style>
</head>
<body>
    <div class="pub-topbar">
        <div class="pub-container pub-topbar-inner">
            <div>Portal Informasi &amp; Layanan Publik Resmi <?= esc($namaLengkap) ?></div>
            <div>
                <a href="<?= site_url('cek-bansos') ?>">Cek Bansos</a> &bull;
                <a href="<?= site_url('cek-penduduk') ?>">Cek Identitas</a> &bull;
                <a href="<?= site_url('verifikasi-surat') ?>">Verifikasi QR Surat</a> &bull;
                <a href="<?= site_url('warga/login') ?>">Login Warga</a>
            </div>
        </div>
    </div>

    <nav class="pub-navbar">
        <div class="pub-container pub-nav-inner">
            <a href="<?= site_url('/') ?>" class="pub-brand">
                <span class="pub-brand-badge"><?= esc(mb_strtoupper(mb_substr($sebutanDesa, 0, 1))) ?></span>
                <span><?= esc($namaLengkap) ?></span>
            </a>

            <button type="button" class="pub-mobile-btn" onclick="document.getElementById('pubNavList').classList.toggle('open')">
                ☰ Menu
            </button>

            <ul class="pub-nav-list" id="pubNavList">
                <?php foreach ($menuPublik as $menu): ?>
                    <?php $subList = (array) ($menu['submenu'] ?? []); ?>
                    <li class="pub-nav-item">
                        <a href="<?= esc((string) ($menu['href'] ?? '#')) ?>"
                           class="pub-nav-link"
                           <?= (int) ($menu['buka_tab_baru'] ?? 0) === 1 ? 'target="_blank" rel="noopener"' : '' ?>>
                            <?= esc((string) ($menu['label_tampil'] ?? $menu['label_menu'] ?? '')) ?>
                            <?php if (! empty($subList)): ?>
                                <span style="font-size:0.7rem;">▼</span>
                            <?php endif; ?>
                        </a>

                        <?php if (! empty($subList)): ?>
                            <div class="pub-dropdown">
                                <?php foreach ($subList as $sub): ?>
                                    <a href="<?= esc((string) ($sub['href'] ?? '#')) ?>"
                                       <?= (int) ($sub['buka_tab_baru'] ?? 0) === 1 ? 'target="_blank" rel="noopener"' : '' ?>>
                                        <?= esc((string) ($sub['label_tampil'] ?? $sub['label_menu'] ?? '')) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>
