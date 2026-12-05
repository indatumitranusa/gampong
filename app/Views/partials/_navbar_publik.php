<?php
$sebutanDesa   = pengaturan_desa('sebutan_desa', 'Gampong');
$namaDesa      = pengaturan_desa('nama_desa', '');
$warnaUtama    = pengaturan_publik('warna_utama_publik', '#0f766e');
$warnaAksen    = pengaturan_publik('warna_aksen_publik', '#d97706');
$daftarMenuPub = menu_portal_publik();
$segmenPublik  = trim(uri_string(), '/');
?>

<style>
    :root {
        --publik-utama: <?= esc($warnaUtama) ?>;
        --publik-aksen: <?= esc($warnaAksen) ?>;
    }
    .publik-ticker {
        background: var(--publik-utama);
        color: #ffffff;
        font-size: 13px;
        padding: 7px 16px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .publik-ticker-badge {
        background: var(--publik-aksen);
        color: #ffffff;
        font-weight: 700;
        font-size: 11px;
        padding: 2px 9px;
        border-radius: 999px;
        white-space: nowrap;
    }
    .publik-navbar {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        position: sticky;
        top: 0;
        z-index: 1000;
    }
    .publik-nav-inner {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 18px;
        height: 68px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }
    .publik-nav-list {
        display: flex;
        align-items: center;
        gap: 4px;
        list-style: none;
        margin: 0;
        padding: 0;
    }
    .publik-nav-item {
        position: relative;
    }
    .publik-nav-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 13px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        color: #1e293b;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .publik-nav-link:hover,
    .publik-nav-link.aktif {
        background: #f0fdfa;
        color: var(--publik-utama);
    }
    .publik-dropdown {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        min-width: 225px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 14px 30px -8px rgba(15, 23, 42, 0.16);
        padding: 6px;
        list-style: none;
        display: none;
        z-index: 1100;
    }
    .publik-nav-item:hover > .publik-dropdown,
    .publik-nav-item:focus-within > .publik-dropdown {
        display: block;
    }
    .publik-dropdown a {
        display: block;
        padding: 9px 12px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 500;
        color: #334155;
        text-decoration: none;
    }
    .publik-dropdown a:hover {
        background: #f8fafc;
        color: var(--publik-utama);
    }
</style>

<?php if (pengaturan_publik('running_text_aktif', '1') === '1' && trim((string) pengaturan_publik('running_text_isi')) !== ''): ?>
    <div class="publik-ticker">
        <span class="publik-ticker-badge">INFO TERKINI</span>
        <marquee behavior="scroll" direction="left" scrollamount="5"><?= esc(pengaturan_publik('running_text_isi')) ?></marquee>
    </div>
<?php endif; ?>

<header class="publik-navbar">
    <div class="publik-nav-inner">
        <a href="<?= site_url('/') ?>" style="text-decoration: none; display: flex; align-items: center; gap: 10px;">
            <div>
                <div style="font-weight: 800; font-size: 16px; color: #0f172a; line-height: 1.2;">
                    <?= esc($sebutanDesa . ' ' . $namaDesa) ?>
                </div>
                <div style="font-size: 11.5px; color: #64748b;">Portal Informasi &amp; Pelayanan Publik</div>
            </div>
        </a>

        <nav aria-label="Navigasi Utama Portal Publik">
            <ul class="publik-nav-list">
                <?php foreach ($daftarMenuPub as $menu): ?>
                    <?php
                    $punyaSub  = ! empty($menu['submenu']);
                    $pathMenu  = trim((string) ($menu['url_tujuan'] ?? ''), '/');
                    $isAktif   = ($pathMenu === '' && $segmenPublik === '') || ($pathMenu !== '' && $pathMenu !== '#' && str_starts_with($segmenPublik, $pathMenu));
                    $targetTab = (int) ($menu['buka_tab_baru'] ?? 0) === 1 ? ' target="_blank" rel="noopener"' : '';
                    ?>
                    <li class="publik-nav-item">
                        <a href="<?= esc($menu['href']) ?>" class="publik-nav-link <?= $isAktif ? 'aktif' : '' ?>"<?= $targetTab ?>>
                            <span><?= esc($menu['label_tampil']) ?></span>
                            <?php if ($punyaSub): ?>
                                <span style="font-size: 11px;">&#9662;</span>
                            <?php endif; ?>
                        </a>

                        <?php if ($punyaSub): ?>
                            <ul class="publik-dropdown">
                                <?php foreach ($menu['submenu'] as $sub): ?>
                                    <?php $subTarget = (int) ($sub['buka_tab_baru'] ?? 0) === 1 ? ' target="_blank" rel="noopener"' : ''; ?>
                                    <li>
                                        <a href="<?= esc($sub['href']) ?>"<?= $subTarget ?>>
                                            <?= esc($sub['label_tampil']) ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
</header>
