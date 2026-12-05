<?php
$admin        = perangkat_login();
$segmenAktif  = trim(uri_string(), '/');
$sebutanDesa  = pengaturan_desa('sebutan_desa', 'Desa');
$namaDesa     = pengaturan_desa('nama_desa', '');
$isSuperAdmin = (int) ($admin['super_admin'] ?? 0) === 1;

$versiCss = is_file(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : '1';
$versiJs  = is_file(FCPATH . 'assets/js/app.js') ? filemtime(FCPATH . 'assets/js/app.js') : '1';

$tampilGrupPemerintahan = $isSuperAdmin
    || punya_akses_modul('pengaturan_desa')
    || punya_akses_modul('pengaturan_wilayah')
    || punya_akses_modul('perangkat_desa')
    || punya_akses_modul('pengaturan_notifikasi')
    || punya_akses_modul('akun_perangkat')
    || punya_akses_modul('akun_warga');

$tampilGrupSistem = $isSuperAdmin
    || punya_akses_modul('pengaturan_sistem')
    || punya_akses_modul('pengaturan_publik')
    || punya_akses_modul('log_sistem')
    || punya_akses_modul('server');

$namaProfilLogin = trim((string) ($admin['nama_lengkap'] ?? 'Perangkat'));
$bagianNamaLogin = preg_split('/\s+/', $namaProfilLogin) ?: ['PR'];
$inisialLogin    = strtoupper(
    substr($bagianNamaLogin[0] ?? 'P', 0, 1)
    . (isset($bagianNamaLogin[1]) ? substr($bagianNamaLogin[1], 0, 1) : substr($bagianNamaLogin[0] ?? 'R', 1, 1))
);

$fotoProfilLogin = trim((string) ($admin['foto_profil'] ?? ''));
if ($fotoProfilLogin === '' && ! empty($admin['id'])) {
    try {
        $dbLayout = \Config\Database::connect();
        if ($dbLayout->tableExists('akun_perangkat')) {
            $kolomAkunLayout = $dbLayout->getFieldNames('akun_perangkat');
            if (in_array('foto_profil', $kolomAkunLayout, true)) {
                $barisFotoLayout = $dbLayout->table('akun_perangkat')
                    ->select('foto_profil')
                    ->where('id', (int) $admin['id'])
                    ->get()
                    ->getRowArray();
                $fotoProfilLogin = trim((string) ($barisFotoLayout['foto_profil'] ?? ''));
            }
        }
    } catch (\Throwable $e) {
        $fotoProfilLogin = '';
    }
}

$namaFileFotoLogin    = basename($fotoProfilLogin);
$adaFotoLogin         = $namaFileFotoLogin !== '' && is_file(FCPATH . 'uploads/profil/' . $namaFileFotoLogin);
$urlFotoLogin         = $adaFotoLogin ? site_url('admin/profil-akun/foto/' . $namaFileFotoLogin) : '';
$urlFotoLoginFallback = $adaFotoLogin ? base_url('uploads/profil/' . $namaFileFotoLogin) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <?= $this->include('partials/_favicon') ?>
    <title><?= esc($judul_halaman ?? 'Administrasi') ?> - <?= esc($sebutanDesa . ' ' . $namaDesa) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=' . $versiCss) ?>">
    <style>
        .panel-utama {
            display: flex;
            flex-direction: column;
        }
        .panel-konten {
            flex: 1 0 auto;
        }

        /* Pengaman Modal Global agar tidak bocor/tampil terbuka di bawah footer */
        .modal-latar,
        .modal-backdrop,
        .modal-overlay,
        .modal-pembungkus,
        .modal-wrapper,
        .modal-container,
        .panel-utama > footer.panel-footer ~ * {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 9980;
            background: rgba(15, 23, 42, 0.52);
            backdrop-filter: blur(2px);
            align-items: center;
            justify-content: center;
            padding: 16px;
            overflow-y: auto;
        }
        .modal-latar.terbuka,
        .modal-latar.aktif,
        .modal-latar.open,
        .modal-latar.show,
        .modal-backdrop.terbuka,
        .modal-backdrop.aktif,
        .modal-backdrop.open,
        .modal-backdrop.show,
        .modal-overlay.terbuka,
        .modal-overlay.aktif,
        .modal-overlay.open,
        .modal-overlay.show,
        .modal-pembungkus.terbuka,
        .modal-pembungkus.aktif,
        .modal-pembungkus.open,
        .modal-pembungkus.show,
        .modal-wrapper.terbuka,
        .modal-wrapper.aktif,
        .modal-wrapper.open,
        .modal-wrapper.show,
        .modal-container.terbuka,
        .modal-container.aktif,
        .modal-container.open,
        .modal-container.show,
        .panel-utama > footer.panel-footer ~ .terbuka,
        .panel-utama > footer.panel-footer ~ .aktif,
        .panel-utama > footer.panel-footer ~ .open,
        .panel-utama > footer.panel-footer ~ .show {
            display: flex;
        }
        .modal-kotak,
        .modal-kartu,
        .modal-box,
        .modal-dialog,
        .modal-content {
            width: 100%;
            max-width: 540px;
            max-height: calc(100vh - 32px);
            overflow-y: auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 20px 38px -10px rgba(15, 23, 42, 0.28);
            margin: auto;
        }

        @media (max-width: 992px) {
            html,
            body {
                height: auto !important;
                min-height: 100% !important;
                overflow-x: hidden !important;
                overflow-y: auto !important;
                -webkit-overflow-scrolling: touch;
            }
            .panel-pembungkus,
            .panel-utama,
            .panel-konten {
                height: auto !important;
                min-height: 0 !important;
                max-height: none !important;
                overflow: visible !important;
            }
            .sidebar-overlay:not(.terbuka):not(.aktif) {
                display: none !important;
                pointer-events: none !important;
            }
        }
        input.form-kontrol:not(.input-kapital):not([data-kapital]),
        textarea.form-kontrol:not(.input-kapital):not([data-kapital]) {
            text-transform: none !important;
        }
        .input-kapital,
        [data-kapital] {
            text-transform: uppercase !important;
        }

        /* Indikator progres navigasi tanpa reload */
        #pjaxProgressBar {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            width: 0%;
            background: linear-gradient(90deg, var(--warna-utama, #0f766e), #14b8a6);
            z-index: 99999;
            opacity: 0;
            pointer-events: none;
            transition: width 0.25s ease, opacity 0.2s ease;
        }
        .panel-konten.sedang-memuat {
            opacity: 0.55;
            pointer-events: none;
            transition: opacity 0.15s ease;
        }

        /* Dropdown Profil Topbar */
        .profil-dropdown-wrap {
            position: relative;
        }
        .profil-dropdown-tombol {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 5px 10px 5px 6px;
            cursor: pointer;
            text-align: right;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .profil-dropdown-tombol:hover,
        .profil-dropdown-tombol[aria-expanded="true"] {
            background: #f1f5f9;
            border-color: #cbd5e1;
        }
        .profil-avatar-bulat {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: var(--warna-utama, #0f766e);
            color: #ffffff;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            letter-spacing: 0.03em;
            overflow: hidden;
        }
        .profil-avatar-bulat img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .profil-dropdown-panah {
            color: #64748b;
            transition: transform 0.18s ease;
            flex-shrink: 0;
        }
        .profil-dropdown-tombol[aria-expanded="true"] .profil-dropdown-panah {
            transform: rotate(180deg);
        }
        .profil-dropdown-menu {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: 256px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.14), 0 4px 10px -4px rgba(15, 23, 42, 0.08);
            padding: 6px;
            z-index: 1200;
            display: none;
        }
        .profil-dropdown-menu.terbuka {
            display: block;
        }
        .profil-dropdown-header {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            margin-bottom: 6px;
        }
        .profil-dropdown-nama {
            font-size: 0.88rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.3;
        }
        .profil-dropdown-jabatan {
            font-size: 0.76rem;
            color: #64748b;
            margin-top: 2px;
        }
        .profil-dropdown-badge {
            display: inline-block;
            margin-top: 6px;
            padding: 2px 8px;
            font-size: 0.7rem;
            font-weight: 600;
            border-radius: 999px;
            background: #f0fdfa;
            color: #0f766e;
            border: 1px solid #ccfbf1;
        }
        .profil-dropdown-item {
            display: flex;
            align-items: center;
            gap: 9px;
            width: 100%;
            padding: 9px 12px;
            border: none;
            background: transparent;
            border-radius: 8px;
            font-size: 0.84rem;
            font-weight: 500;
            color: #1e293b;
            text-decoration: none;
            cursor: pointer;
            text-align: left;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .profil-dropdown-item:hover {
            background: #f8fafc;
            color: var(--warna-utama, #0f766e);
        }
        .profil-dropdown-pemisah {
            height: 1px;
            background: #f1f5f9;
            margin: 6px 0;
        }
        .profil-dropdown-item.bahaya {
            color: #dc2626;
        }
        .profil-dropdown-item.bahaya:hover {
            background: #fef2f2;
            color: #b91c1c;
        }
    </style>
</head>
<body>
<div id="pjaxProgressBar" aria-hidden="true"></div>

<div class="panel-pembungkus">
    <div id="sidebarOverlay" class="sidebar-overlay"></div>

    <aside id="panelSidebar" class="panel-sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-kiri">
                <div class="sidebar-brand-ikon"><?= esc(strtoupper(substr($namaDesa ?: 'DS', 0, 2))) ?></div>
                <div class="sidebar-brand-teks">
                    <div class="sidebar-brand-judul"><?= esc($sebutanDesa . ' ' . $namaDesa) ?></div>
                    <div class="sidebar-brand-sub">Panel Pemerintahan</div>
                </div>
            </div>
            <button type="button" id="btnTutupSidebar" class="tombol-menu-mobile" style="background: #1e293b; border-color: #334155; color: #ffffff;" aria-label="Tutup Menu">
                <span data-ikon="tutup"></span>
            </button>
        </div>

        <nav class="sidebar-nav" aria-label="Menu Administrasi">
            <a href="<?= site_url('admin/dashboard') ?>" class="sidebar-link <?= $segmenAktif === 'admin/dashboard' ? 'aktif' : '' ?>">
                <span data-ikon="beranda"></span>
                <span>Dashboard Utama</span>
            </a>

            <!-- Kelompok 1: Kependudukan -->
            <?php if (punya_akses_modul('penduduk') || punya_akses_modul('keluarga') || punya_akses_modul('mutasi')) : ?>
                <div class="sidebar-grup-judul">Kependudukan</div>

                <?php if (punya_akses('penduduk', 'lihat')) : ?>
                    <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/kependudukan/penduduk') ? 'aktif' : '' ?>">
                        <span data-ikon="penduduk"></span>
                        <span>Data Penduduk</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses('keluarga', 'lihat')) : ?>
                    <a href="<?= site_url('admin/kependudukan/kk') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/kependudukan/kk') ? 'aktif' : '' ?>">
                        <span data-ikon="keluarga"></span>
                        <span>Data Keluarga</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses('mutasi', 'lihat')) : ?>
                    <a href="<?= site_url('admin/kependudukan/mutasi') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/kependudukan/mutasi') ? 'aktif' : '' ?>">
                        <span data-ikon="mutasi"></span>
                        <span>Mutasi Penduduk</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Kelompok 2: Pelayanan & Program -->
            <?php if (punya_akses_modul('surat') || punya_akses_modul('buku_administrasi') || punya_akses_modul('bansos') || punya_akses_modul('umkm') || punya_akses('umkm', 'lihat') || punya_akses_modul('berita') || punya_akses('berita', 'lihat') || punya_akses_modul('ppid') || punya_akses('ppid', 'lihat') || punya_akses_modul('pengaduan') || punya_akses('pengaduan', 'lihat') || punya_akses('pengaduan', 'tanggapi') || punya_akses_modul('event') || punya_akses('event', 'lihat') || punya_akses('event', 'kelola') || $isSuperAdmin) : ?>
                <div class="sidebar-grup-judul">Pelayanan &amp; Program</div>
                <?php if (punya_akses_modul('surat')) : ?>
                    <?php
                    $isSuratAktif    = str_starts_with($segmenAktif, 'admin/surat');
                    $isBuatAktif     = str_starts_with($segmenAktif, 'admin/surat/buat') || str_starts_with($segmenAktif, 'admin/surat/ubah');
                    $isArsipAktif    = ($segmenAktif === 'admin/surat');
                    $isTemplateAktif = str_starts_with($segmenAktif, 'admin/surat/jenis');
                    $isAturAktif     = str_starts_with($segmenAktif, 'admin/surat/pengaturan');
                    ?>
                    <div class="sidebar-grup-item <?= $isSuratAktif ? 'terbuka aktif' : '' ?>">
                        <button type="button" class="sidebar-induk <?= $isSuratAktif ? 'aktif' : '' ?>" data-toggle-sidebar-sub aria-expanded="<?= $isSuratAktif ? 'true' : 'false' ?>">
                            <span class="sidebar-induk-kiri">
                                <span data-ikon="surat"></span>
                                <span>Pelayanan Surat</span>
                            </span>
                            <span data-ikon="chevron-bawah" class="ikon-kecil sidebar-panah"></span>
                        </button>
                        <div class="sidebar-submenu <?= $isSuratAktif ? 'terbuka' : '' ?>">
                            <?php if (punya_akses('surat', 'buat') || punya_akses('surat', 'tambah')) : ?>
                                <a href="<?= site_url('admin/surat/buat') ?>" class="sidebar-sublink <?= $isBuatAktif ? 'aktif' : '' ?>">Buat Surat</a>
                            <?php endif; ?>
                            <?php if (punya_akses('surat', 'lihat') || punya_akses('surat', 'buat')) : ?>
                                <a href="<?= site_url('admin/surat') ?>" class="sidebar-sublink <?= $isArsipAktif ? 'aktif' : '' ?>">Arsip Surat Keluar</a>
                            <?php endif; ?>
                            <?php if (punya_akses('surat', 'template') || punya_akses('surat', 'ubah')) : ?>
                                <a href="<?= site_url('admin/surat/jenis') ?>" class="sidebar-sublink <?= $isTemplateAktif ? 'aktif' : '' ?>">Template Surat</a>
                            <?php endif; ?>
                            <?php if (punya_akses('surat', 'pengaturan') || punya_akses('surat', 'ubah')) : ?>
                                <a href="<?= site_url('admin/surat/pengaturan') ?>" class="sidebar-sublink <?= $isAturAktif ? 'aktif' : '' ?>">Pengaturan Surat</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (punya_akses('buku_administrasi', 'lihat')) : ?>
                    <a href="<?= site_url('admin/buku-administrasi') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/buku-administrasi') ? 'aktif' : '' ?>">
                        <span data-ikon="buku"></span>
                        <span>Buku Administrasi <?= esc($sebutanDesa) ?></span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses_modul('bansos')) : ?>
                    <?php
                    $isBansosAktif  = str_starts_with($segmenAktif, 'admin/bansos');
                    $isProgramAktif = str_starts_with($segmenAktif, 'admin/bansos/program');
                    $isWargaAktif   = str_starts_with($segmenAktif, 'admin/bansos/warga');
                    ?>
                    <div class="sidebar-grup-item <?= $isBansosAktif ? 'terbuka aktif' : '' ?>">
                        <button type="button" class="sidebar-induk <?= $isBansosAktif ? 'aktif' : '' ?>" data-toggle-sidebar-sub aria-expanded="<?= $isBansosAktif ? 'true' : 'false' ?>">
                            <span class="sidebar-induk-kiri">
                                <span data-ikon="bansos"></span>
                                <span>Bansos</span>
                            </span>
                            <span data-ikon="chevron-bawah" class="ikon-kecil sidebar-panah"></span>
                        </button>
                        <div class="sidebar-submenu <?= $isBansosAktif ? 'terbuka' : '' ?>">
                            <?php if (punya_akses('bansos', 'program')) : ?>
                                <a href="<?= site_url('admin/bansos/program') ?>" class="sidebar-sublink <?= $isProgramAktif ? 'aktif' : '' ?>">Program Bansos</a>
                            <?php endif; ?>
                            <?php if (punya_akses('bansos', 'warga') || punya_akses('bansos', 'lihat')) : ?>
                                <a href="<?= site_url('admin/bansos/warga') ?>" class="sidebar-sublink <?= $isWargaAktif ? 'aktif' : '' ?>">Bansos Warga</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (punya_akses_modul('umkm') || punya_akses('umkm', 'lihat') || punya_akses('umkm', 'kelola') || $isSuperAdmin) : ?>
                    <a href="<?= site_url('admin/umkm') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/umkm') ? 'aktif' : '' ?>">
                        <span data-ikon="umkm"></span>
                        <span>UMKM</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses_modul('berita') || punya_akses('berita', 'lihat') || punya_akses('berita', 'kelola') || $isSuperAdmin) : ?>
                    <a href="<?= site_url('admin/berita') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/berita') ? 'aktif' : '' ?>">
                        <span data-ikon="berita"></span>
                        <span>Berita</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses_modul('ppid') || punya_akses('ppid', 'lihat') || punya_akses('ppid', 'kelola') || $isSuperAdmin) : ?>
                    <a href="<?= site_url('admin/ppid') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/ppid') ? 'aktif' : '' ?>">
                        <span data-ikon="ppid"></span>
                        <span>PPID</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses_modul('pengaduan') || punya_akses('pengaduan', 'lihat') || punya_akses('pengaduan', 'tanggapi') || $isSuperAdmin) : ?>
                    <?php
                    $isPengaduanAktif  = str_starts_with($segmenAktif, 'admin/pengaduan');
                    $statusAduanQuery  = trim((string) ($_GET['status'] ?? ''));
                    $isAduanBelumAktif = $isPengaduanAktif && $statusAduanQuery === 'menunggu';
                    $isAduanSudahAktif = $isPengaduanAktif && $statusAduanQuery === 'selesai';
                    $isAduanMasukAktif = $isPengaduanAktif && ! $isAduanBelumAktif && ! $isAduanSudahAktif;
                    ?>
                    <div class="sidebar-grup-item <?= $isPengaduanAktif ? 'terbuka aktif' : '' ?>">
                        <button type="button" class="sidebar-induk <?= $isPengaduanAktif ? 'aktif' : '' ?>" data-toggle-sidebar-sub aria-expanded="<?= $isPengaduanAktif ? 'true' : 'false' ?>">
                            <span class="sidebar-induk-kiri">
                                <span data-ikon="pengaduan"></span>
                                <span>Pengaduan Warga</span>
                            </span>
                            <span data-ikon="chevron-bawah" class="ikon-kecil sidebar-panah"></span>
                        </button>
                        <div class="sidebar-submenu <?= $isPengaduanAktif ? 'terbuka' : '' ?>">
                            <?php if (punya_akses('pengaduan', 'lihat') || punya_akses_modul('pengaduan') || $isSuperAdmin) : ?>
                                <a href="<?= site_url('admin/pengaduan') ?>" class="sidebar-sublink <?= $isAduanMasukAktif ? 'aktif' : '' ?>">Aduan Masuk</a>
                                <a href="<?= site_url('admin/pengaduan?status=selesai') ?>" class="sidebar-sublink <?= $isAduanSudahAktif ? 'aktif' : '' ?>">Aduan Sudah Ditangani</a>
                            <?php endif; ?>
                            <?php if (punya_akses('pengaduan', 'tanggapi') || punya_akses('pengaduan', 'lihat') || punya_akses_modul('pengaduan') || $isSuperAdmin) : ?>
                                <a href="<?= site_url('admin/pengaduan?status=menunggu') ?>" class="sidebar-sublink <?= $isAduanBelumAktif ? 'aktif' : '' ?>">Aduan Belum Ditangani</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (punya_akses_modul('event') || punya_akses('event', 'lihat') || punya_akses('event', 'kelola') || $isSuperAdmin) : ?>
                    <a href="<?= site_url('admin/event') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/event') ? 'aktif' : '' ?>">
                        <span data-ikon="event"></span>
                        <span>Event &amp; Banner Publik</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Kelompok 3: Pemerintahan & Akun -->
            <?php if ($tampilGrupPemerintahan) : ?>
                <div class="sidebar-grup-judul">Pemerintahan &amp; Akun</div>

                <?php if (punya_akses('pengaturan_desa', 'lihat')) : ?>
                    <a href="<?= site_url('admin/pengaturan-desa') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/pengaturan-desa') ? 'aktif' : '' ?>">
                        <span data-ikon="pengaturan"></span>
                        <span>Pengaturan <?= esc($sebutanDesa) ?></span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses_modul('pengaturan_wilayah') || punya_akses('pengaturan_wilayah', 'lihat')) : ?>
                    <?php
                    $sebutanKadusMenu   = trim((string) pengaturan_desa('sebutan_kepala_dusun', 'Kepala Dusun')) ?: 'Kepala Dusun';
                    $isWilayahAktif     = str_starts_with($segmenAktif, 'admin/wilayah');
                    $isKepalaWilAktif   = str_starts_with($segmenAktif, 'admin/wilayah/kepala-wilayah');
                    $isDataDusunAktif   = $isWilayahAktif && ! $isKepalaWilAktif;
                    ?>
                    <div class="sidebar-grup-item <?= $isWilayahAktif ? 'terbuka aktif' : '' ?>">
                        <button type="button" class="sidebar-induk <?= $isWilayahAktif ? 'aktif' : '' ?>" data-toggle-sidebar-sub aria-expanded="<?= $isWilayahAktif ? 'true' : 'false' ?>">
                            <span class="sidebar-induk-kiri">
                                <span data-ikon="wilayah"></span>
                                <span>Pengaturan Wilayah</span>
                            </span>
                            <span data-ikon="chevron-bawah" class="ikon-kecil sidebar-panah"></span>
                        </button>
                        <div class="sidebar-submenu <?= $isWilayahAktif ? 'terbuka' : '' ?>">
                            <a href="<?= site_url('admin/wilayah') ?>" class="sidebar-sublink <?= $isDataDusunAktif ? 'aktif' : '' ?>">
                                Data Wilayah &amp; Dusun
                            </a>
                            <a href="<?= site_url('admin/wilayah/kepala-wilayah') ?>" class="sidebar-sublink <?= $isKepalaWilAktif ? 'aktif' : '' ?>">
                                <?= esc($sebutanKadusMenu) ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (punya_akses('pengaturan_notifikasi', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Pengaturan Notifikasi untuk konfigurasi integrasi bot Telegram dan pemberitahuan otomatis akan dibangun pada tahap pengaturan." class="sidebar-link">
                        <span data-ikon="notifikasi"></span>
                        <span>Pengaturan Notifikasi</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses_modul('perangkat_desa') || punya_akses('perangkat_desa', 'lihat')) : ?>
                    <a href="<?= site_url('admin/perangkat') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/perangkat') ? 'aktif' : '' ?>">
                        <span data-ikon="perangkat"></span>
                        <span>Perangkat <?= esc(pengaturan_desa('sebutan_desa', 'Gampong')) ?></span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses_modul('akun_perangkat') || punya_akses('akun_perangkat', 'lihat')) : ?>
                    <a href="<?= site_url('admin/akun-perangkat') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/akun-perangkat') ? 'aktif' : '' ?>">
                        <span data-ikon="akun-perangkat"></span>
                        <span>Akun Perangkat <?= esc($sebutanDesa) ?></span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses_modul('akun_warga') || punya_akses('akun_warga', 'lihat')) : ?>
                    <a href="<?= site_url('admin/akun-warga') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/akun-warga') ? 'aktif' : '' ?>">
                        <span data-ikon="akun-warga"></span>
                        <span>Akun Warga</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Kelompok 4: Sistem & Infrastruktur -->
            <?php if ($tampilGrupSistem) : ?>
                <div class="sidebar-grup-judul">Sistem &amp; Infrastruktur</div>

                <?php if (punya_akses('pengaturan_sistem', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Pengaturan Sistem untuk mengaktifkan atau menonaktifkan mode pemeliharaan portal publik akan dibangun pada tahap pengaturan sistem." class="sidebar-link">
                        <span data-ikon="sistem"></span>
                        <span>Pengaturan Sistem</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses_modul('pengaturan_publik') || punya_akses('pengaturan_publik', 'lihat') || $isSuperAdmin) : ?>
                    <a href="<?= site_url('admin/pengaturan-publik') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/pengaturan-publik') ? 'aktif' : '' ?>">
                        <span data-ikon="globe"></span>
                        <span>Pengaturan Portal Publik</span>
                    </a>
                <?php endif; ?>

                <?php if ($isSuperAdmin) : ?>
                    <a href="<?= site_url('admin/super-admin') ?>" class="sidebar-link <?= str_starts_with($segmenAktif, 'admin/super-admin') ? 'aktif' : '' ?>">
                        <span data-ikon="super-admin"></span>
                        <span>Akun Super Admin</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses('log_sistem', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Log Sistem untuk memantau riwayat aktivitas pengguna dan catatan kesalahan aplikasi akan dibangun pada tahap pemeliharaan." class="sidebar-link">
                        <span data-ikon="log"></span>
                        <span>Log Sistem</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses('server', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Server untuk memantau versi PHP, status database, kapasitas penyimpanan, dan informasi lingkungan hosting akan dibangun pada tahap pemeliharaan." class="sidebar-link">
                        <span data-ikon="server"></span>
                        <span>Server</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <div class="sidebar-grup-judul">Tautan Cepat</div>

            <a href="<?= site_url('/') ?>" target="_blank" class="sidebar-link">
                <span data-ikon="globe"></span>
                <span>Lihat Portal Publik</span>
            </a>
        </nav>

        <div class="sidebar-kaki">
            Wilayah: <strong><?= filter_dusun_aktif() ? esc($admin['nama_dusun']) : 'Seluruh ' . esc($sebutanDesa) ?></strong>
        </div>
    </aside>

    <!-- Area Kerja Utama -->
    <div class="panel-utama">
        <header class="panel-topbar">
            <div class="topbar-kiri">
                <button type="button" id="btnToggleSidebar" class="tombol-menu-mobile" aria-label="Buka Menu">
                    <span data-ikon="menu"></span>
                </button>
                <div class="topbar-judul-halaman"><?= esc($judul_halaman ?? 'Dashboard Utama') ?></div>
            </div>

            <div class="topbar-kanan">
                <div class="profil-dropdown-wrap" id="wrapDropdownProfil">
                    <button type="button" class="profil-dropdown-tombol" id="btnToggleDropdownProfil" aria-expanded="false" aria-haspopup="true" aria-controls="menuDropdownProfil">
                        <div class="profil-ringkas">
                            <div class="profil-ringkas-nama"><?= esc($admin['nama_lengkap'] ?? '') ?></div>
                            <div class="profil-ringkas-peran"><?= esc($admin['jabatan'] ?? '') ?></div>
                        </div>
                        <span class="profil-avatar-bulat" aria-hidden="true">
                            <?php if ($adaFotoLogin) : ?>
                                <img
                                    src="<?= esc($urlFotoLogin) ?>"
                                    onerror="if (this.dataset.fb !== '1') { this.dataset.fb = '1'; this.src = '<?= esc($urlFotoLoginFallback, 'js') ?>'; }"
                                    alt="Foto Profil"
                                >
                            <?php else : ?>
                                <?= esc($inisialLogin) ?>
                            <?php endif; ?>
                        </span>
                        <span data-ikon="chevron-bawah" class="ikon-kecil profil-dropdown-panah"></span>
                    </button>

                    <div class="profil-dropdown-menu" id="menuDropdownProfil" role="menu">
                        <div class="profil-dropdown-header">
                            <div class="profil-dropdown-nama"><?= esc($admin['nama_lengkap'] ?? '') ?></div>
                            <div class="profil-dropdown-jabatan"><?= esc($admin['jabatan'] ?? ($isSuperAdmin ? 'Super Administrator' : 'Perangkat ' . $sebutanDesa)) ?></div>
                            <span class="profil-dropdown-badge">
                                <?= filter_dusun_aktif() ? esc($admin['nama_dusun']) : 'Wilayah: Seluruh ' . esc($sebutanDesa) ?>
                            </span>
                        </div>

                        <a href="<?= site_url('admin/profil-akun') ?>" class="profil-dropdown-item" role="menuitem">
                            <span data-ikon="pengaturan" class="ikon-kecil"></span>
                            <span>Pengaturan Akun</span>
                        </a>

                        <div class="profil-dropdown-pemisah"></div>

                        <form action="<?= site_url('admin/logout') ?>" method="post" data-judul="Keluar dari Sistem" data-konfirmasi="Apakah Anda yakin ingin mengakhiri sesi kerja saat ini?" data-bahaya>
                            <?= csrf_field() ?>
                            <button type="submit" class="profil-dropdown-item bahaya" role="menuitem">
                                <span data-ikon="keluar" class="ikon-kecil"></span>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="panel-konten" id="panelKontenUtama">
            <?php if (session()->getFlashdata('sukses')) : ?>
                <div class="pemberitahuan pemberitahuan-sukses">
                    <div class="pemberitahuan-isi">
                        <span data-ikon="centang" class="ikon-kecil"></span>
                        <span><?= esc(session()->getFlashdata('sukses')) ?></span>
                    </div>
                    <button type="button" class="tutup-alert" data-tutup-alert>&times;</button>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')) : ?>
                <div class="pemberitahuan pemberitahuan-error">
                    <div class="pemberitahuan-isi">
                        <span data-ikon="peringatan" class="ikon-kecil"></span>
                        <span><?= esc(session()->getFlashdata('error')) ?></span>
                    </div>
                    <button type="button" class="tutup-alert" data-tutup-alert>&times;</button>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('konten') ?>
        </main>

        <footer class="panel-footer">
            <span>Sistem Informasi Pemerintahan <?= esc($sebutanDesa . ' ' . $namaDesa) ?></span>
            <span>Kode Wilayah: <?= esc(pengaturan_desa('kode_wilayah_kemendagri', '-')) ?></span>
        </footer>
    </div>
</div>
<script src="<?= base_url('assets/js/app.js?v=' . $versiJs) ?>"></script>
<script>
(function () {
    'use strict';

    const KAMUS_GELAR = {
        'dr': 'Dr.', 'drs': 'Drs.', 'dra': 'Dra.', 'ir': 'Ir.', 'prof': 'Prof.',
        'h': 'H.', 'hj': 'Hj.', 'tgk': 'Tgk.', 't': 'T.', 'cut': 'Cut', 'pocut': 'Pocut',
        'ust': 'Ust.', 'kh': 'K.H.', 'ns': 'Ns.', 'apt': 'Apt.',
        'sh': 'S.H.', 'se': 'S.E.', 'st': 'S.T.', 'si': 'S.I.', 'ss': 'S.S.',
        'spd': 'S.Pd.', 'spdi': 'S.Pd.I.', 'skom': 'S.Kom.', 'ssos': 'S.Sos.',
        'skep': 'S.Kep.', 'skm': 'S.K.M.', 'sag': 'S.Ag.', 'sip': 'S.I.P.',
        'sikom': 'S.I.Kom.', 'sp': 'S.P.', 'spi': 'S.Pi.', 'spt': 'S.Pt.',
        'sfarm': 'S.Farm.', 'spsi': 'S.Psi.', 'sgz': 'S.Gz.', 'sei': 'S.E.I.',
        'ssy': 'S.Sy.', 'shi': 'S.H.I.', 'sak': 'S.Ak.', 'sm': 'S.M.',
        'sstat': 'S.Stat.', 'smat': 'S.Mat.', 'ssi': 'S.Si.', 'sked': 'S.Ked.', 'skeb': 'S.Keb.',
        'mh': 'M.H.', 'mm': 'M.M.', 'mt': 'M.T.', 'msi': 'M.Si.', 'mpd': 'M.Pd.', 'mpdi': 'M.Pd.I.',
        'mkom': 'M.Kom.', 'mkes': 'M.Kes.', 'mag': 'M.Ag.', 'map': 'M.A.P.', 'mak': 'M.Ak.',
        'me': 'M.E.', 'mei': 'M.E.I.', 'msy': 'M.Sy.', 'mhi': 'M.H.I.', 'msos': 'M.Sos.',
        'mikom': 'M.I.Kom.', 'mkn': 'M.Kn.', 'mpsi': 'M.Psi.', 'mfarm': 'M.Farm.',
        'mhum': 'M.Hum.', 'mhan': 'M.Han.', 'phd': 'Ph.D.', 'msc': 'M.Sc.', 'mba': 'M.B.A.',
        'amd': 'A.Md.', 'amdkeb': 'A.Md.Keb.', 'amdkep': 'A.Md.Kep.', 'amdpd': 'A.Md.Pd.',
        'amdkom': 'A.Md.Kom.', 'amdak': 'A.Md.Ak.', 'amdfarm': 'A.Md.Farm.', 'amdgz': 'A.Md.Gz.',
        'ama': 'A.Ma.', 'amapd': 'A.Ma.Pd.', 'ners': 'Ners'
    };

    function formatTitleCase(teks) {
        return teks.toLowerCase().replace(/(^|[\s\-\/(\.])([a-z\u00C0-\u017F])/g, function (_, pemisah, huruf) {
            return pemisah + huruf.toUpperCase();
        });
    }

    function formatAlamatJudul(teks) {
        return formatTitleCase(teks).replace(/(^|[\s\/])(Rt|Rw)(?=[\s\/0-9]|$)/g, function (_, pemisah, singkatan) {
            return pemisah + singkatan.toUpperCase();
        });
    }

    function formatNamaGelar(teks, paksaSemua) {
        const bagianList = teks.split(/(\s+|,)/);
        return bagianList.map(function (bagian, idx) {
            if (!bagian || /^(\s+|,)+$/.test(bagian)) return bagian;
            const kataSudahSelesai = paksaSemua || idx < bagianList.length - 1;
            const kunci = bagian.replace(/\./g, '').toLowerCase();
            if (kataSudahSelesai && KAMUS_GELAR[kunci]) {
                return KAMUS_GELAR[kunci];
            }
            return formatTitleCase(bagian);
        }).join('');
    }

    function adalahKolomNamaGelar(el) {
        if (el.hasAttribute('data-nama-gelar') || el.classList.contains('input-nama-gelar')) return true;
        const identitas = ((el.name || '') + ' ' + (el.id || '')).toLowerCase();
        return identitas.includes('nama');
    }

    function dikecualikan(el) {
        if (!el || (el.tagName !== 'INPUT' && el.tagName !== 'TEXTAREA')) return true;
        if (el.readOnly || el.disabled) return true;

        const tipeSkip = ['password', 'email', 'number', 'url', 'date', 'hidden', 'file', 'tel', 'search'];
        if (tipeSkip.includes((el.type || '').toLowerCase())) return true;

        const formInduk = el.closest('form');
        if (formInduk && (formInduk.getAttribute('method') || '').toLowerCase() === 'get') {
            return true;
        }

        const identitas = ((el.name || '') + ' ' + (el.id || '')).toLowerCase();
        const kataKunciSkip = ['username', 'sandi', 'password', 'token', 'chat_id', 'slug', 'url', 'link', 'kode', 'telepon', 'hp', 'wa'];
        for (let i = 0; i < kataKunciSkip.length; i++) {
            if (identitas.includes(kataKunciSkip[i])) return true;
        }

        return Boolean(
            el.closest('.input-sandi-grup') ||
            el.hasAttribute('data-no-format') ||
            el.hasAttribute('data-nik') ||
            el.hasAttribute('data-kk') ||
            el.hasAttribute('data-tanggal') ||
            el.hasAttribute('data-kapital') ||
            el.classList.contains('input-kapital')
        );
    }

    function siapkanAtributInput(root) {
        (root || document).querySelectorAll('input, textarea').forEach(function (el) {
            if (el.hasAttribute('data-kapital') || el.classList.contains('input-kapital')) {
                el.setAttribute('autocapitalize', 'characters');
                el.setAttribute('autocorrect', 'off');
                el.setAttribute('spellcheck', 'false');
                el.style.setProperty('text-transform', 'uppercase', 'important');
                return;
            }
            if (!dikecualikan(el)) {
                el.setAttribute('autocomplete', 'off');
                el.setAttribute('autocapitalize', 'words');
                el.setAttribute('autocorrect', 'off');
                el.setAttribute('spellcheck', 'false');
                el.style.setProperty('text-transform', 'none', 'important');
            }
        });
    }

    function formatElemenLive(target, paksaSelesai, sedangMenghapus) {
        if (!target || dikecualikan(target)) return;

        const nilaiAsli = target.value;
        if (nilaiAsli === '') return;

        const isNama = adalahKolomNamaGelar(target);
        const posKursor = typeof target.selectionStart === 'number' ? target.selectionStart : nilaiAsli.length;
        const sebelum   = nilaiAsli.slice(0, posKursor);
        const sesudah   = nilaiAsli.slice(posKursor);

        let sebelumBaru, sesudahBaru;
        if (isNama) {
            sebelumBaru = sedangMenghapus ? formatTitleCase(sebelum) : formatNamaGelar(sebelum, paksaSelesai);
            sesudahBaru = formatTitleCase(sesudah);
        } else {
            sebelumBaru = formatAlamatJudul(sebelum);
            sesudahBaru = formatAlamatJudul(sesudah);
        }

        const hasil = sebelumBaru + sesudahBaru;
        target.style.setProperty('text-transform', 'none', 'important');

        if (nilaiAsli !== hasil) {
            target.value = hasil;
            if (typeof target.selectionStart === 'number') {
                try {
                    target.setSelectionRange(sebelumBaru.length, sebelumBaru.length);
                } catch (err) {}
            }
        }
    }

    window.FormatTeksDesa = {
        titleCase: formatAlamatJudul,
        namaGelar: function (teks) {
            return formatNamaGelar(teks, true);
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        siapkanAtributInput(document);

        if (typeof MutationObserver !== 'undefined') {
            const pengamat = new MutationObserver(function (mutasiList) {
                mutasiList.forEach(function (m) {
                    m.addedNodes.forEach(function (node) {
                        if (node.nodeType === 1) {
                            siapkanAtributInput(node);
                        }
                    });
                });
            });
            pengamat.observe(document.body, { childList: true, subtree: true });
        }
    });

    function tanganiKetikanLangsung(e) {
        const target = e.target;
        if (!target) return;

        if (target.hasAttribute('data-kapital') || target.classList.contains('input-kapital')) {
            const pos = target.selectionStart;
            const atas = target.value.toUpperCase();
            if (target.value !== atas) {
                target.value = atas;
                if (typeof pos === 'number') {
                    try { target.setSelectionRange(pos, pos); } catch (err) {}
                }
            }
            return;
        }

        if (dikecualikan(target)) return;

        const sedangMenghapus = Boolean(e.inputType && e.inputType.startsWith('delete'));
        formatElemenLive(target, false, sedangMenghapus);

        setTimeout(function () {
            if (document.activeElement === target) {
                formatElemenLive(target, false, sedangMenghapus);
            }
        }, 0);
    }

    document.addEventListener('input', tanganiKetikanLangsung);
    document.addEventListener('keyup', tanganiKetikanLangsung);
    document.addEventListener('compositionend', function (e) {
        formatElemenLive(e.target, false, false);
    });

    document.addEventListener('focusout', function (e) {
        const target = e.target;
        if (dikecualikan(target)) return;
        const bersih = target.value.trim();
        target.value = bersih !== ''
            ? (adalahKolomNamaGelar(target) ? formatNamaGelar(bersih, true) : formatAlamatJudul(bersih))
            : '';
    });

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form) return;
        form.querySelectorAll('input, textarea').forEach(function (el) {
            if (dikecualikan(el)) return;
            const bersih = el.value.trim();
            if (bersih !== '') {
                el.value = adalahKolomNamaGelar(el)
                    ? formatNamaGelar(bersih, true)
                    : formatAlamatJudul(bersih);
            }
        });
    }, true);
})();

/* ==========================================================================
   DROPDOWN PROFIL PENGGUNA DI TOPBAR KANAN
   ========================================================================== */
(function () {
    'use strict';

    const wrapDropdown = document.getElementById('wrapDropdownProfil');
    const btnToggle    = document.getElementById('btnToggleDropdownProfil');
    const menuDropdown = document.getElementById('menuDropdownProfil');

    if (!wrapDropdown || !btnToggle || !menuDropdown) return;

    function tutupDropdownProfil() {
        menuDropdown.classList.remove('terbuka');
        btnToggle.setAttribute('aria-expanded', 'false');
    }

    btnToggle.addEventListener('click', function (e) {
        e.stopPropagation();
        const akanBuka = !menuDropdown.classList.contains('terbuka');
        if (akanBuka) {
            menuDropdown.classList.add('terbuka');
            btnToggle.setAttribute('aria-expanded', 'true');
        } else {
            tutupDropdownProfil();
        }
    });

    menuDropdown.addEventListener('click', function (e) {
        if (e.target.closest('a')) {
            tutupDropdownProfil();
        }
    });

    document.addEventListener('click', function (e) {
        if (!wrapDropdown.contains(e.target)) {
            tutupDropdownProfil();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            tutupDropdownProfil();
        }
    });

    window.tutupDropdownProfilTopbar = tutupDropdownProfil;
})();

/* ==========================================================================
   NAVIGASI HALAMAN MODUL TANPA RELOAD (PJAX / AJAX PARTIAL SWAP)
   ========================================================================== */
(function () {
    'use strict';

    const progressBar  = document.getElementById('pjaxProgressBar');
    const panelKonten  = document.getElementById('panelKontenUtama') || document.querySelector('.panel-konten');
    const judulTopbar  = document.querySelector('.topbar-judul-halaman');
    const cacheIkonSvg = {
        'wilayah': '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10z"/><circle cx="12" cy="11" r="2.5"/></svg>',
        'buku': '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
        'umkm': '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
        'berita': '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>',
        'ppid': '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>',
        'pengaduan': '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
        'event': '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>'
    };
    let pengontrolFetch = null;

    if (!panelKonten) return;

    function rekamCacheIkon(root) {
        (root || document).querySelectorAll('[data-ikon]').forEach(function (el) {
            const nama = el.getAttribute('data-ikon');
            if (nama && el.innerHTML.trim() !== '' && !cacheIkonSvg[nama]) {
                cacheIkonSvg[nama] = el.innerHTML;
            }
        });
    }

    function hidrasiIkonBaru(root) {
        rekamCacheIkon(document);
        if (typeof window.renderIkon === 'function') {
            window.renderIkon(root);
        }
        (root || document).querySelectorAll('[data-ikon]').forEach(function (el) {
            const nama = el.getAttribute('data-ikon');
            if (nama && el.innerHTML.trim() === '' && cacheIkonSvg[nama]) {
                el.innerHTML = cacheIkonSvg[nama];
            }
        });
    }

    function bersihkanModalSisaLuarKonten() {
        document.querySelectorAll(
            'body > #modalCropFoto, body > .modal-latar, body > .modal-backdrop, body > .modal-overlay, body > .modal-pembungkus, .panel-utama > footer.panel-footer ~ *'
        ).forEach(function (elModal) {
            if (elModal.id !== 'admModalKonfirmasi' && elModal.id !== 'admToastContainer' && elModal.id !== 'toolbarContainer') {
                elModal.remove();
            }
        });
    }

    function mulaiProgres() {
        if (!progressBar) return;
        progressBar.style.opacity = '1';
        progressBar.style.width = '32%';
        clearTimeout(progressBar._timer);
        progressBar._timer = setTimeout(function () {
            progressBar.style.width = '78%';
        }, 120);
    }

    function selesaiProgres() {
        if (!progressBar) return;
        clearTimeout(progressBar._timer);
        progressBar.style.width = '100%';
        setTimeout(function () {
            progressBar.style.opacity = '0';
            setTimeout(function () {
                progressBar.style.width = '0%';
            }, 200);
        }, 150);
    }

    function tutupSidebarMobile() {
        const sidebar = document.getElementById('panelSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (sidebar) sidebar.classList.remove('terbuka', 'aktif');
        if (overlay) overlay.classList.remove('terbuka', 'aktif');
        document.documentElement.classList.remove('kunci-gulir', 'sidebar-terbuka', 'no-scroll', 'overflow-hidden');
        document.body.classList.remove('kunci-gulir', 'sidebar-terbuka', 'no-scroll', 'overflow-hidden');
        document.documentElement.style.overflow = '';
        document.body.style.overflow = '';
        document.body.style.position = '';
        document.body.style.top = '';
        document.body.style.width = '';
    }

    function perbaruiMenuAktif(urlTujuan) {
        let pathAktif = '';
        let statusQueryAktif = '';
        try {
            const urlAktifObj = new URL(urlTujuan, window.location.origin);
            pathAktif = urlAktifObj.pathname.replace(/\/+$/, '');
            statusQueryAktif = urlAktifObj.searchParams.get('status') || '';
        } catch (e) {
            return;
        }

        document.querySelectorAll('.sidebar-nav .sidebar-grup-item').forEach(function (grup) {
            grup.classList.remove('aktif');
            const induk = grup.querySelector('.sidebar-induk');
            if (induk) induk.classList.remove('aktif');
        });

        document.querySelectorAll('.sidebar-nav .sidebar-link, .sidebar-nav .sidebar-sublink').forEach(function (link) {
            const href = link.getAttribute('href');
            if (!href || href === '#' || link.hasAttribute('data-tahap-berikutnya') || link.getAttribute('target') === '_blank') {
                return;
            }

            let pathMenu = '';
            let statusQueryMenu = '';
            try {
                const urlMenuObj = new URL(href, window.location.origin);
                pathMenu = urlMenuObj.pathname.replace(/\/+$/, '');
                statusQueryMenu = urlMenuObj.searchParams.get('status') || '';
            } catch (e) {
                return;
            }

            const isSublink       = link.classList.contains('sidebar-sublink');
            const isMenuPengaduan = pathMenu.endsWith('/admin/pengaduan');
            let cocokExact        = pathAktif === pathMenu;

            if (isMenuPengaduan && isSublink) {
                if (statusQueryMenu !== '') {
                    cocokExact = (pathAktif === pathMenu) && (statusQueryAktif === statusQueryMenu);
                } else {
                    cocokExact = (pathAktif === pathMenu || pathAktif.startsWith(pathMenu + '/detail')) && statusQueryAktif !== 'menunggu' && statusQueryAktif !== 'selesai';
                }
            }

            const cocokUbah       = pathMenu.endsWith('/admin/surat/buat') && pathAktif.startsWith(pathMenu.replace(/\/buat$/, '/ubah'));
            const cocokWilayahSub = pathMenu.endsWith('/admin/wilayah') && (pathAktif === pathMenu || pathAktif.startsWith(pathMenu + '/tambah') || pathAktif.startsWith(pathMenu + '/ubah'));
            const cocokPrefix     = !isSublink && !pathMenu.endsWith('/admin/dashboard') && pathAktif.startsWith(pathMenu + '/');
            const aktif           = cocokExact || cocokUbah || cocokWilayahSub || cocokPrefix;

            link.classList.toggle('aktif', aktif);

            if (aktif && isSublink) {
                const grupItem = link.closest('.sidebar-grup-item');
                if (grupItem) {
                    grupItem.classList.add('terbuka', 'aktif');
                    const tombolInduk = grupItem.querySelector('[data-toggle-sidebar-sub]');
                    const submenu     = grupItem.querySelector('.sidebar-submenu');
                    if (tombolInduk) {
                        tombolInduk.classList.add('aktif');
                        tombolInduk.setAttribute('aria-expanded', 'true');
                    }
                    if (submenu) submenu.classList.add('terbuka');
                }
            }
        });
    }

    function jalankanSkripDalamKonten(wadah) {
        const skripList = Array.from(wadah.querySelectorAll('script'));
        if (skripList.length === 0) return;

        const antrianDomReady = [];
        const asliAddEventListener = document.addEventListener.bind(document);

        document.addEventListener = function (tipe, pendengar, opsi) {
            if (tipe === 'DOMContentLoaded' && typeof pendengar === 'function') {
                antrianDomReady.push(pendengar);
                return;
            }
            return asliAddEventListener(tipe, pendengar, opsi);
        };

        try {
            skripList.forEach(function (skripLama) {
                const skripBaru = document.createElement('script');
                Array.from(skripLama.attributes).forEach(function (attr) {
                    skripBaru.setAttribute(attr.name, attr.value);
                });
                skripBaru.textContent = skripLama.textContent;
                skripLama.parentNode.replaceChild(skripBaru, skripLama);
            });
        } finally {
            document.addEventListener = asliAddEventListener;
        }

        antrianDomReady.forEach(function (fn) {
            try {
                fn.call(document, new Event('DOMContentLoaded'));
            } catch (err) {
                console.error('Gagal menginisialisasi skrip halaman:', err);
            }
        });
    }

    function bolehNavigasiAjax(link) {
        if (!link || link.tagName !== 'A') return false;
        if (link.hasAttribute('download') || link.hasAttribute('data-no-pjax') || link.hasAttribute('data-tahap-berikutnya')) return false;
        if (link.getAttribute('target') === '_blank') return false;

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return false;
        }

        let urlObj;
        try {
            urlObj = new URL(href, window.location.origin);
        } catch (e) {
            return false;
        }

        if (urlObj.origin !== window.location.origin) return false;

        const pathLower = urlObj.pathname.toLowerCase();
        if (
            pathLower.includes('/ekspor-excel') ||
            pathLower.includes('/import/template') ||
            pathLower.endsWith('/cetak') ||
            pathLower.includes('/cetak/') ||
            pathLower.endsWith('.xlsx') ||
            pathLower.endsWith('.pdf') ||
            pathLower.endsWith('.csv')
        ) {
            return false;
        }

        return true;
    }

    async function muatHalamanTanpaReload(urlTujuan, simpanHistory) {
        if (pengontrolFetch) {
            pengontrolFetch.abort();
        }
        pengontrolFetch = new AbortController();

        if (typeof window.tutupDropdownProfilTopbar === 'function') {
            window.tutupDropdownProfilTopbar();
        }

        mulaiProgres();
        panelKonten.classList.add('sedang-memuat');

        try {
            const respon = await fetch(urlTujuan, {
                method: 'GET',
                credentials: 'same-origin',
                signal: pengontrolFetch.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-Pjax': 'true'
                }
            });

            const tipeKonten = (respon.headers.get('Content-Type') || '').toLowerCase();
            if (!tipeKonten.includes('text/html')) {
                window.location.href = respon.url || urlTujuan;
                return;
            }

            const htmlTeks   = await respon.text();
            const parser     = new DOMParser();
            const docBaru    = parser.parseFromString(htmlTeks, 'text/html');
            const kontenBaru = docBaru.querySelector('#panelKontenUtama') || docBaru.querySelector('.panel-konten');

            if (!kontenBaru) {
                window.location.href = respon.url || urlTujuan;
                return;
            }

            const urlFinal = respon.url || urlTujuan;

            if (docBaru.title) {
                document.title = docBaru.title;
            }

            const judulBaru = docBaru.querySelector('.topbar-judul-halaman');
            if (judulTopbar && judulBaru) {
                judulTopbar.textContent = judulBaru.textContent;
            }

            bersihkanModalSisaLuarKonten();

            panelKonten.innerHTML = kontenBaru.innerHTML;
            panelKonten.classList.remove('sedang-memuat');

            if (simpanHistory) {
                window.history.pushState({ pjaxUrl: urlFinal }, document.title, urlFinal);
            }

            perbaruiMenuAktif(urlFinal);
            tutupSidebarMobile();
            hidrasiIkonBaru(panelKonten);
            jalankanSkripDalamKonten(panelKonten);

            window.scrollTo({ top: 0, behavior: 'smooth' });
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            window.location.href = urlTujuan;
        } finally {
            panelKonten.classList.remove('sedang-memuat');
            selesaiProgres();
        }
    }

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
            return;
        }

        const link = e.target.closest('a');
        if (!bolehNavigasiAjax(link)) return;

        if (!link.closest('.sidebar-nav') && !link.closest('.panel-konten') && !link.closest('.profil-dropdown-menu')) {
            return;
        }

        e.preventDefault();
        muatHalamanTanpaReload(link.href, true);
    });

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || !form.closest('.panel-konten')) return;
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
        if (form.hasAttribute('data-no-pjax')) return;

        e.preventDefault();
        const actionUrl = new URL(form.getAttribute('action') || window.location.href, window.location.origin);
        const params    = new URLSearchParams(new FormData(form));
        actionUrl.search = params.toString();

        muatHalamanTanpaReload(actionUrl.toString(), true);
    });

    window.addEventListener('popstate', function () {
        muatHalamanTanpaReload(window.location.href, false);
    });

    document.addEventListener('DOMContentLoaded', function () {
        hidrasiIkonBaru(document);
        window.history.replaceState({ pjaxUrl: window.location.href }, document.title, window.location.href);
    });
})();
</script>
<?php
$flashToastList = [];
$petaFlash = [
    'sukses'     => 'sukses',
    'success'    => 'sukses',
    'error'      => 'error',
    'gagal'      => 'error',
    'warning'    => 'peringatan',
    'peringatan' => 'peringatan',
    'info'       => 'info',
];

foreach ($petaFlash as $kunciFlash => $jenisToast) {
    $isiFlash = session()->getFlashdata($kunciFlash);
    if (! empty($isiFlash)) {
        if (is_array($isiFlash)) {
            foreach ($isiFlash as $itemPesan) {
                if (trim((string) $itemPesan) !== '') {
                    $flashToastList[] = [
                        'jenis' => $jenisToast,
                        'pesan' => (string) $itemPesan,
                    ];
                }
            }
        } elseif (trim((string) $isiFlash) !== '') {
            $flashToastList[] = [
                'jenis' => $jenisToast,
                'pesan' => (string) $isiFlash,
            ];
        }
    }
}
?>

<!-- Komponen Global: Toast Notifikasi & Modal Konfirmasi Admin -->
<style>
    /* Wadah Toast Notifikasi */
    .adm-toast-container {
        position: fixed;
        top: 18px;
        right: 18px;
        z-index: 10050;
        display: flex;
        flex-direction: column;
        gap: 10px;
        width: min(390px, calc(100vw - 32px));
        pointer-events: none;
    }
    .adm-toast {
        pointer-events: auto;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left-width: 4px;
        border-radius: 10px;
        box-shadow: 0 12px 28px -8px rgba(15, 23, 42, 0.18);
        overflow: hidden;
        opacity: 0;
        transform: translateX(18px);
        transition: opacity 0.2s ease, transform 0.2s ease;
    }
    .adm-toast.tampil {
        opacity: 1;
        transform: translateX(0);
    }
    .adm-toast.sukses { border-left-color: #0f766e; }
    .adm-toast.error { border-left-color: #dc2626; }
    .adm-toast.peringatan { border-left-color: #d97706; }
    .adm-toast.info { border-left-color: #2563eb; }

    .adm-toast-isi {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 13px 14px 12px;
    }
    .adm-toast-ikon {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .adm-toast.sukses .adm-toast-ikon { background: #f0fdfa; color: #0f766e; }
    .adm-toast.error .adm-toast-ikon { background: #fef2f2; color: #dc2626; }
    .adm-toast.peringatan .adm-toast-ikon { background: #fffbeb; color: #d97706; }
    .adm-toast.info .adm-toast-ikon { background: #eff6ff; color: #2563eb; }

    .adm-toast-teks {
        flex: 1;
        min-width: 0;
    }
    .adm-toast-judul {
        font-size: 0.82rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 2px;
    }
    .adm-toast-pesan {
        font-size: 0.82rem;
        color: #475569;
        line-height: 1.45;
        word-break: break-word;
    }
    .adm-toast-tutup {
        background: transparent;
        border: none;
        color: #94a3b8;
        font-size: 1.1rem;
        line-height: 1;
        padding: 2px 4px;
        cursor: pointer;
        border-radius: 5px;
    }
    .adm-toast-tutup:hover {
        color: #334155;
        background: #f1f5f9;
    }
    .adm-toast-progres {
        height: 3px;
        width: 100%;
        background: #f1f5f9;
    }
    .adm-toast-progres-bar {
        height: 100%;
        width: 100%;
        transform-origin: left center;
        transition: transform linear;
    }
    .adm-toast.sukses .adm-toast-progres-bar { background: #0f766e; }
    .adm-toast.error .adm-toast-progres-bar { background: #dc2626; }
    .adm-toast.peringatan .adm-toast-progres-bar { background: #d97706; }
    .adm-toast.info .adm-toast-progres-bar { background: #2563eb; }

    /* Modal Konfirmasi Aksi Terpusat */
    .adm-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.52);
        backdrop-filter: blur(2px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        z-index: 9999;
        opacity: 0;
        transition: opacity 0.16s ease;
    }
    .adm-modal-backdrop.aktif {
        display: flex;
        opacity: 1;
    }
    .adm-modal-box {
        width: 100%;
        max-width: 430px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 20px 38px -10px rgba(15, 23, 42, 0.28);
        overflow: hidden;
        transform: translateY(8px) scale(0.98);
        transition: transform 0.16s ease;
    }
    .adm-modal-backdrop.aktif .adm-modal-box {
        transform: translateY(0) scale(1);
    }
    .adm-modal-body {
        padding: 22px 22px 18px;
        display: flex;
        gap: 14px;
        align-items: flex-start;
    }
    .adm-modal-ikon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .adm-modal-ikon.bahaya {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }
    .adm-modal-ikon.peringatan {
        background: #fffbeb;
        color: #d97706;
        border: 1px solid #fde68a;
    }
    .adm-modal-ikon.utama {
        background: #f0fdfa;
        color: #0f766e;
        border: 1px solid #99f6e4;
    }
    .adm-modal-konten {
        flex: 1;
        min-width: 0;
    }
    .adm-modal-judul {
        margin: 0 0 6px;
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.35;
    }
    .adm-modal-pesan {
        margin: 0;
        font-size: 0.86rem;
        color: #475569;
        line-height: 1.5;
        word-break: break-word;
    }
    .adm-modal-detail {
        margin-top: 10px;
        padding: 8px 11px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-size: 0.81rem;
        font-weight: 600;
        color: #1e293b;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        word-break: break-word;
        display: none;
    }
    .adm-modal-footer {
        padding: 12px 22px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    .adm-modal-btn-batal {
        padding: 8px 15px;
        font-size: 0.84rem;
        font-weight: 600;
        color: #334155;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        cursor: pointer;
    }
    .adm-modal-btn-batal:hover {
        background: #f1f5f9;
    }
    .adm-modal-btn-lanjut {
        padding: 8px 16px;
        font-size: 0.84rem;
        font-weight: 600;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        cursor: pointer;
    }
    .adm-modal-btn-lanjut.bahaya { background: #dc2626; }
    .adm-modal-btn-lanjut.bahaya:hover { background: #b91c1c; }
    .adm-modal-btn-lanjut.peringatan { background: #d97706; }
    .adm-modal-btn-lanjut.peringatan:hover { background: #b45309; }
    .adm-modal-btn-lanjut.utama { background: var(--warna-utama, #0f766e); }
    .adm-modal-btn-lanjut.utama:hover { opacity: 0.92; }
</style>

<div id="admToastContainer" class="adm-toast-container" aria-live="polite" aria-atomic="true"></div>

<div id="admModalKonfirmasi" class="adm-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="admModalJudul">
    <div class="adm-modal-box">
        <div class="adm-modal-body">
            <div id="admModalIkon" class="adm-modal-ikon peringatan"></div>
            <div class="adm-modal-konten">
                <h3 id="admModalJudul" class="adm-modal-judul">Konfirmasi Tindakan</h3>
                <p id="admModalPesan" class="adm-modal-pesan">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
                <div id="admModalDetail" class="adm-modal-detail"></div>
            </div>
        </div>
        <div class="adm-modal-footer">
            <button type="button" id="admModalBtnBatal" class="adm-modal-btn-batal">Tutup</button>
            <button type="button" id="admModalBtnLanjut" class="adm-modal-btn-lanjut peringatan">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<script>
(function () {
    // Pembersih karakter escape JS (\x2F, \u002F, \/, \', \") dan entitas HTML agar terbaca normal
    function decodeEscapeTeks(str) {
        if (str === null || typeof str === 'undefined') return '';
        let hasil = String(str)
            .replace(/\\x([0-9A-Fa-f]{2})/g, function (_, hex) {
                return String.fromCharCode(parseInt(hex, 16));
            })
            .replace(/\\u([0-9A-Fa-f]{4})/g, function (_, hex) {
                return String.fromCharCode(parseInt(hex, 16));
            })
            .replace(/\\\//g, '/')
            .replace(/\\'/g, "'")
            .replace(/\\"/g, '"')
            .replace(/\\n/g, '\n')
            .replace(/\\r/g, '')
            .replace(/\\t/g, ' ')
            .replace(/\\\\/g, '\\');

        if (hasil.indexOf('&') !== -1) {
            const penampung = document.createElement('textarea');
            penampung.innerHTML = hasil;
            hasil = penampung.value;
        }
        return hasil;
    }

    // 1. Sistem Toast Notifikasi Global
    const toastContainer = document.getElementById('admToastContainer');
    const ikonToastMap = {
        sukses: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
        error: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
        peringatan: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        info: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
    };
    const judulToastMap = {
        sukses: 'Berhasil',
        error: 'Terjadi Kesalahan',
        peringatan: 'Perhatian',
        info: 'Informasi'
    };

    window.tampilkanToast = function (pesan, jenis, judulKustom, durasiMs) {
        if (!toastContainer || !pesan) return;

        const tipe = ['sukses', 'error', 'peringatan', 'info'].includes(jenis) ? jenis : 'info';
        const durasi = typeof durasiMs === 'number' ? durasiMs : (tipe === 'error' ? 6000 : 4500);
        const judulTampil = decodeEscapeTeks(judulKustom || judulToastMap[tipe]);
        const pesanTampil = decodeEscapeTeks(pesan);

        const toastEl = document.createElement('div');
        toastEl.className = 'adm-toast ' + tipe;
        toastEl.setAttribute('role', 'status');

        toastEl.innerHTML =
            '<div class="adm-toast-isi">' +
                '<div class="adm-toast-ikon">' + ikonToastMap[tipe] + '</div>' +
                '<div class="adm-toast-teks">' +
                    '<div class="adm-toast-judul"></div>' +
                    '<div class="adm-toast-pesan"></div>' +
                '</div>' +
                '<button type="button" class="adm-toast-tutup" aria-label="Tutup notifikasi">&times;</button>' +
            '</div>' +
            '<div class="adm-toast-progres"><div class="adm-toast-progres-bar"></div></div>';

        toastEl.querySelector('.adm-toast-judul').textContent = judulTampil;
        toastEl.querySelector('.adm-toast-pesan').textContent = pesanTampil;

        const barEl = toastEl.querySelector('.adm-toast-progres-bar');
        const btnTutup = toastEl.querySelector('.adm-toast-tutup');

        let timerTutup = null;
        let sisaWaktu = durasi;
        let waktuMulai = Date.now();

        function hapusToast() {
            clearTimeout(timerTutup);
            toastEl.classList.remove('tampil');
            setTimeout(function () {
                if (toastEl.parentNode) toastEl.parentNode.removeChild(toastEl);
            }, 220);
        }

        function mulaiTimer() {
            waktuMulai = Date.now();
            barEl.style.transitionDuration = sisaWaktu + 'ms';
            requestAnimationFrame(function () {
                barEl.style.transform = 'scaleX(0)';
            });
            timerTutup = setTimeout(hapusToast, sisaWaktu);
        }

        function jedaTimer() {
            clearTimeout(timerTutup);
            const terpakai = Date.now() - waktuMulai;
            sisaWaktu = Math.max(400, sisaWaktu - terpakai);
            const rasio = Math.max(0, Math.min(1, sisaWaktu / durasi));
            barEl.style.transitionDuration = '0ms';
            barEl.style.transform = 'scaleX(' + rasio + ')';
        }

        btnTutup.addEventListener('click', hapusToast);
        toastEl.addEventListener('mouseenter', jedaTimer);
        toastEl.addEventListener('mouseleave', mulaiTimer);

        toastContainer.appendChild(toastEl);
        requestAnimationFrame(function () {
            toastEl.classList.add('tampil');
            mulaiTimer();
        });
    };

    // 2. Sistem Modal Konfirmasi Terpusat
    const backdrop  = document.getElementById('admModalKonfirmasi');
    const ikonEl    = document.getElementById('admModalIkon');
    const judulEl   = document.getElementById('admModalJudul');
    const pesanEl   = document.getElementById('admModalPesan');
    const detailEl  = document.getElementById('admModalDetail');
    const btnBatal  = document.getElementById('admModalBtnBatal');
    const btnLanjut = document.getElementById('admModalBtnLanjut');

    if (!backdrop) return;

    let aksiTerjadwal = null;

    const daftarIkonModal = {
        bahaya: '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>',
        peringatan: '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        utama: '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="9 12 11 14 15 10"/></svg>'
    };

    function deteksiKonfigurasi(el, pesanMentah, submitter) {
        const pesanBersih  = decodeEscapeTeks(pesanMentah);
        const judulAttr    = decodeEscapeTeks(
            el.getAttribute('data-konfirmasi-judul') ||
            el.getAttribute('data-judul') ||
            ''
        );
        const detailAttr   = decodeEscapeTeks(el.getAttribute('data-konfirmasi-detail') || '');
        const tombolAttr   = decodeEscapeTeks(el.getAttribute('data-konfirmasi-tombol') || '');

        const teksPemicu   = submitter
            ? (submitter.textContent || submitter.value || '')
            : (el.tagName !== 'FORM' ? (el.textContent || '') : '');

        const teksGabungan = (
            (el.getAttribute('data-konfirmasi-jenis') || '') + ' ' +
            judulAttr + ' ' +
            pesanBersih + ' ' +
            teksPemicu
        ).toLowerCase();

        let jenis = el.getAttribute('data-konfirmasi-jenis');
        if (!['bahaya', 'peringatan', 'utama'].includes(jenis)) {
            if (el.hasAttribute('data-bahaya') || /\b(hapus|delete|permanen|buang|musnah|reset)\b/.test(teksGabungan)) {
                jenis = 'bahaya';
            } else if (/\b(batal|batalkan|nonaktif|blokir|tolak|cabut|arsip)\b/.test(teksGabungan)) {
                jenis = 'peringatan';
            } else {
                jenis = 'utama';
            }
        }

        let judul = judulAttr;
        if (!judul) {
            if (jenis === 'bahaya') {
                judul = 'Konfirmasi Penghapusan';
            } else if (/\b(batal|batalkan)\b/.test(teksGabungan)) {
                judul = 'Konfirmasi Pembatalan';
            } else if (jenis === 'peringatan') {
                judul = 'Konfirmasi Perubahan Status';
            } else {
                judul = 'Konfirmasi Simpan Data';
            }
        }

        let labelTombol = tombolAttr;
        if (!labelTombol) {
            if (jenis === 'bahaya') {
                labelTombol = 'Ya, Hapus Data';
            } else if (/\b(batal|batalkan)\b/.test(teksGabungan)) {
                labelTombol = 'Ya, Batalkan';
            } else if (jenis === 'peringatan') {
                labelTombol = 'Ya, Lanjutkan';
            } else {
                labelTombol = 'Ya, Simpan';
            }
        }

        return {
            jenis: jenis,
            judul: judul,
            pesan: pesanBersih || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
            detail: detailAttr,
            labelTombol: labelTombol
        };
    }

    function bukaDialog(konfig, callbackEksekusi) {
        aksiTerjadwal = callbackEksekusi;

        ikonEl.className = 'adm-modal-ikon ' + konfig.jenis;
        ikonEl.innerHTML = daftarIkonModal[konfig.jenis] || daftarIkonModal.peringatan;

        judulEl.textContent = konfig.judul;
        pesanEl.textContent = konfig.pesan;

        if (konfig.detail) {
            detailEl.textContent = konfig.detail;
            detailEl.style.display = 'block';
        } else {
            detailEl.textContent = '';
            detailEl.style.display = 'none';
        }

        btnLanjut.className = 'adm-modal-btn-lanjut ' + konfig.jenis;
        btnLanjut.textContent = konfig.labelTombol;

        backdrop.classList.add('aktif');
        btnLanjut.focus();
    }

    function tutupDialog() {
        backdrop.classList.remove('aktif');
        aksiTerjadwal = null;
    }

    btnBatal.addEventListener('click', tutupDialog);
    backdrop.addEventListener('click', function (e) {
        if (e.target === backdrop) tutupDialog();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && backdrop.classList.contains('aktif')) {
            tutupDialog();
        }
    });
    btnLanjut.addEventListener('click', function () {
        const jalankan = aksiTerjadwal;
        tutupDialog();
        if (typeof jalankan === 'function') {
            jalankan();
        }
    });

    // Otomatis konversi atribut onsubmit/onclick="return confirm('...')" di seluruh modul
    function migrasiConfirmBawaan(akar) {
        if (!akar || !akar.querySelectorAll) return;

        akar.querySelectorAll('form[onsubmit]').forEach(function (form) {
            const attr = form.getAttribute('onsubmit') || '';
            const cocok = attr.match(/confirm\s*\(\s*(['"])([\s\S]*?)\1\s*\)/);
            if (cocok) {
                if (!form.hasAttribute('data-konfirmasi')) {
                    form.setAttribute('data-konfirmasi', decodeEscapeTeks(cocok[2]));
                }
                form.removeAttribute('onsubmit');
            }
        });

        akar.querySelectorAll('a[onclick], button[onclick]').forEach(function (el) {
            const attr = el.getAttribute('onclick') || '';
            const cocok = attr.match(/confirm\s*\(\s*(['"])([\s\S]*?)\1\s*\)/);
            if (cocok) {
                if (!el.hasAttribute('data-konfirmasi')) {
                    el.setAttribute('data-konfirmasi', decodeEscapeTeks(cocok[2]));
                }
                el.removeAttribute('onclick');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        migrasiConfirmBawaan(document);

        if (typeof MutationObserver !== 'undefined' && document.body) {
            const observer = new MutationObserver(function (mutasi) {
                mutasi.forEach(function (m) {
                    m.addedNodes.forEach(function (node) {
                        if (node.nodeType === 1) migrasiConfirmBawaan(node);
                    });
                });
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }

        // Tampilkan flashdata sesi otomatis dalam bentuk toast
        const daftarFlash = <?= json_encode($flashToastList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        if (Array.isArray(daftarFlash)) {
            daftarFlash.forEach(function (item, idx) {
                setTimeout(function () {
                    window.tampilkanToast(item.pesan, item.jenis);
                }, idx * 140);
            });
        }
    });

    // Intersepsi pengiriman form (Hapus, Batalkan, Toggle Status, dll.)
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.konfirmasiLolos === '1') {
            delete form.dataset.konfirmasiLolos;
            return;
        }

        const submitter = e.submitter || null;
        const pemicu = (submitter && submitter.hasAttribute('data-konfirmasi')) ? submitter : form;
        if (!pemicu.hasAttribute('data-konfirmasi')) return;

        e.preventDefault();
        e.stopImmediatePropagation();

        const konfig = deteksiKonfigurasi(pemicu, pemicu.getAttribute('data-konfirmasi'), submitter);
        bukaDialog(konfig, function () {
            if (submitter && submitter.name) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = submitter.name;
                hidden.value = submitter.value;
                form.appendChild(hidden);
            }
            form.dataset.konfirmasiLolos = '1';
            form.submit();
        });
    }, true);

    // Intersepsi klik tautan <a> atau tombol biasa yang memakai data-konfirmasi
    document.addEventListener('click', function (e) {
        const el = e.target.closest('a[data-konfirmasi], button[type="button"][data-konfirmasi]');
        if (!el) return;

        e.preventDefault();
        e.stopImmediatePropagation();

        const konfig = deteksiKonfigurasi(el, el.getAttribute('data-konfirmasi'));
        bukaDialog(konfig, function () {
            if (el.tagName === 'A' && el.href) {
                window.location.href = el.href;
                return;
            }
            const targetFormId = el.getAttribute('data-target-form');
            if (targetFormId) {
                const targetForm = document.getElementById(targetFormId);
                if (targetForm) {
                    targetForm.dataset.konfirmasiLolos = '1';
                    targetForm.submit();
                }
            }
        });
    }, true);
})();
</script>
</body>
</html>
