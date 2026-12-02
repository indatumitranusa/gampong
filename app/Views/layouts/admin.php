<?php
$admin        = perangkat_login();
$segmenAktif  = uri_string();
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= esc($judul_halaman ?? 'Administrasi') ?> - <?= esc($sebutanDesa . ' ' . $namaDesa) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=' . $versiCss) ?>">
    <style>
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
                    <a href="#" data-tahap-berikutnya="Modul Mutasi Penduduk untuk kelahiran, kematian, pindah, datang, dan pemulihan data akan dibangun pada tahap berikutnya." class="sidebar-link">
                        <span data-ikon="mutasi"></span>
                        <span>Mutasi Penduduk</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Kelompok 2: Pelayanan & Program -->
            <?php if (punya_akses_modul('surat') || punya_akses_modul('buku_administrasi') || punya_akses_modul('bansos') || punya_akses_modul('umkm') || punya_akses_modul('pengaduan') || punya_akses_modul('event')) : ?>
                <div class="sidebar-grup-judul">Pelayanan &amp; Program</div>

                <?php if (punya_akses_modul('surat')) : ?>
                    <div class="sidebar-grup-item">
                        <button type="button" class="sidebar-induk" data-toggle-sidebar-sub aria-expanded="false">
                            <span class="sidebar-induk-kiri">
                                <span data-ikon="surat"></span>
                                <span>Pelayanan Surat</span>
                            </span>
                            <span data-ikon="chevron-bawah" class="ikon-kecil sidebar-panah"></span>
                        </button>
                        <div class="sidebar-submenu">
                            <?php if (punya_akses('surat', 'buat') || punya_akses('surat', 'lihat')) : ?>
                                <a href="#" data-tahap-berikutnya="Submenu Buat Surat untuk penerbitan dan verifikasi permohonan surat warga akan dibangun pada tahap pelayanan surat." class="sidebar-sublink">Buat Surat</a>
                            <?php endif; ?>
                            <?php if (punya_akses('surat', 'template')) : ?>
                                <a href="#" data-tahap-berikutnya="Submenu Template Surat untuk penyusunan format naskah dan variabel otomatis NIK akan dibangun pada tahap pelayanan surat." class="sidebar-sublink">Template Surat</a>
                            <?php endif; ?>
                            <?php if (punya_akses('surat', 'pengaturan')) : ?>
                                <a href="#" data-tahap-berikutnya="Submenu Pengaturan Surat untuk kop surat resmi, penomoran otomatis, dan tanda tangan QR akan dibangun pada tahap pelayanan surat." class="sidebar-sublink">Pengaturan Surat</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (punya_akses('buku_administrasi', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Buku Administrasi <?= esc($sebutanDesa) ?> sesuai standar Permendagri (Buku Peraturan, Keputusan, Inventaris, Aparat, Tanah Kas, Agenda, Ekspedisi, dan Buku Induk Penduduk) akan dibangun pada tahap berikutnya." class="sidebar-link">
                        <span data-ikon="buku"></span>
                        <span>Buku Administrasi <?= esc($sebutanDesa) ?></span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses_modul('bansos')) : ?>
                    <div class="sidebar-grup-item">
                        <button type="button" class="sidebar-induk" data-toggle-sidebar-sub aria-expanded="false">
                            <span class="sidebar-induk-kiri">
                                <span data-ikon="bansos"></span>
                                <span>Bansos</span>
                            </span>
                            <span data-ikon="chevron-bawah" class="ikon-kecil sidebar-panah"></span>
                        </button>
                        <div class="sidebar-submenu">
                            <?php if (punya_akses('bansos', 'program')) : ?>
                                <a href="#" data-tahap-berikutnya="Submenu Program Bansos untuk mengatur jenis program bantuan beserta ketentuan kriterianya akan dibangun pada tahap modul Bansos." class="sidebar-sublink">Program Bansos</a>
                            <?php endif; ?>
                            <?php if (punya_akses('bansos', 'warga') || punya_akses('bansos', 'lihat')) : ?>
                                <a href="#" data-tahap-berikutnya="Submenu Bansos Warga untuk mencatat daftar warga penerima dan jenis bantuan yang diterima akan dibangun pada tahap modul Bansos." class="sidebar-sublink">Bansos Warga</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (punya_akses('umkm', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul UMKM untuk pendataan pelaku usaha mikro dan jenis usaha masyarakat akan dibangun pada tahap berikutnya." class="sidebar-link">
                        <span data-ikon="umkm"></span>
                        <span>UMKM</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses_modul('pengaduan')) : ?>
                    <div class="sidebar-grup-item">
                        <button type="button" class="sidebar-induk" data-toggle-sidebar-sub aria-expanded="false">
                            <span class="sidebar-induk-kiri">
                                <span data-ikon="pengaduan"></span>
                                <span>Pengaduan Warga</span>
                            </span>
                            <span data-ikon="chevron-bawah" class="ikon-kecil sidebar-panah"></span>
                        </button>
                        <div class="sidebar-submenu">
                            <?php if (punya_akses('pengaduan', 'lihat')) : ?>
                                <a href="#" data-tahap-berikutnya="Submenu Aduan Masuk untuk memantau laporan terbaru yang dikirimkan warga akan dibangun pada tahap modul pengaduan." class="sidebar-sublink">Aduan Masuk</a>
                                <a href="#" data-tahap-berikutnya="Submenu Aduan Sudah Ditangani untuk arsip laporan masyarakat yang telah selesai ditindaklanjuti akan dibangun pada tahap modul pengaduan." class="sidebar-sublink">Aduan Sudah Ditangani</a>
                            <?php endif; ?>
                            <?php if (punya_akses('pengaduan', 'tanggapi') || punya_akses('pengaduan', 'lihat')) : ?>
                                <a href="#" data-tahap-berikutnya="Submenu Aduan Belum Ditangani untuk memantau laporan yang masih menunggu tindak lanjut perangkat akan dibangun pada tahap modul pengaduan." class="sidebar-sublink">Aduan Belum Ditangani</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (punya_akses('event', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Event untuk mengatur banner kegiatan dan pemberitahuan penting di halaman publik akan dibangun pada tahap publikasi." class="sidebar-link">
                        <span data-ikon="kalender"></span>
                        <span>Event</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Kelompok 3: Pemerintahan & Akun -->
            <?php if ($tampilGrupPemerintahan) : ?>
                <div class="sidebar-grup-judul">Pemerintahan &amp; Akun</div>

                <?php if (punya_akses('pengaturan_desa', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Pengaturan Desa bertab untuk identitas wilayah, kode Kemendagri, sebutan wilayah, logo kabupaten, logo desa opsional, logo TPG, dan favicon akan dibangun pada tahap pengaturan." class="sidebar-link">
                        <span data-ikon="pengaturan"></span>
                        <span>Pengaturan <?= esc($sebutanDesa) ?></span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses('pengaturan_wilayah', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Pengaturan Wilayah untuk mengelola pembagian wilayah administratif dusun, lorong, RT/RW, serta kepala wilayahnya akan dibangun pada tahap pengaturan." class="sidebar-link">
                        <span data-ikon="wilayah"></span>
                        <span>Pengaturan Wilayah</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses('pengaturan_notifikasi', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Pengaturan Notifikasi untuk konfigurasi integrasi bot Telegram dan pemberitahuan otomatis akan dibangun pada tahap pengaturan." class="sidebar-link">
                        <span data-ikon="notifikasi"></span>
                        <span>Pengaturan Notifikasi</span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses('perangkat_desa', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Perangkat Desa untuk mengelola struktur jabatan dan daftar perangkat pemerintahan akan dibangun pada tahap pengaturan." class="sidebar-link">
                        <span data-ikon="perangkat"></span>
                        <span>Perangkat <?= esc($sebutanDesa) ?></span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses('akun_perangkat', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Akun Perangkat Desa untuk mengatur username, kata sandi, dan hak akses tiap perangkat akan dibangun pada tahap manajemen akun." class="sidebar-link">
                        <span data-ikon="akun-perangkat"></span>
                        <span>Akun Perangkat <?= esc($sebutanDesa) ?></span>
                    </a>
                <?php endif; ?>

                <?php if (punya_akses('akun_warga', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Akun Warga untuk aktivasi dan pengaturan akun layanan mandiri penduduk berdasarkan NIK akan dibangun pada tahap manajemen akun." class="sidebar-link">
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

                <?php if (punya_akses('pengaturan_publik', 'lihat')) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Pengaturan Portal Publik untuk menyesuaikan konten beranda, sambutan, visi misi, dan kontak halaman depan akan dibangun pada tahap pengaturan sistem." class="sidebar-link">
                        <span data-ikon="globe"></span>
                        <span>Pengaturan Portal Publik</span>
                    </a>
                <?php endif; ?>

                <?php if ($isSuperAdmin) : ?>
                    <a href="#" data-tahap-berikutnya="Modul Akun Super Admin untuk pengelolaan kredensial pengelola tertinggi sistem akan dibangun pada tahap pengaturan sistem." class="sidebar-link">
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
                        <span class="profil-avatar-bulat" aria-hidden="true"><?= esc($inisialLogin) ?></span>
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

                        <a href="#" data-tahap-berikutnya="Halaman Pengaturan Akun untuk memperbarui profil, username, dan kata sandi akun yang sedang login akan dibangun pada tahap manajemen akun." class="profil-dropdown-item" role="menuitem">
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
        'buku': '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>'
    };
    let pengontrolFetch = null;

    if (!panelKonten) return;

    // Simpan cache SVG dari seluruh ikon yang sudah dirender app.js saat load pertama
    function rekamCacheIkon(root) {
        (root || document).querySelectorAll('[data-ikon]').forEach(function (el) {
            const nama = el.getAttribute('data-ikon');
            if (nama && el.innerHTML.trim() !== '' && !cacheIkonSvg[nama]) {
                cacheIkonSvg[nama] = el.innerHTML;
            }
        });
    }

    // Isi ulang SVG pada elemen [data-ikon] yang kosong atau baru dimuat via AJAX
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
    }

    function perbaruiMenuAktif(urlTujuan) {
        let pathAktif = '';
        try {
            pathAktif = new URL(urlTujuan, window.location.origin).pathname.replace(/\/+$/, '');
        } catch (e) {
            return;
        }

        document.querySelectorAll('.sidebar-nav .sidebar-link, .sidebar-nav .sidebar-sublink').forEach(function (link) {
            const href = link.getAttribute('href');
            if (!href || href === '#' || link.hasAttribute('data-tahap-berikutnya') || link.getAttribute('target') === '_blank') {
                return;
            }

            let pathMenu = '';
            try {
                pathMenu = new URL(href, window.location.origin).pathname.replace(/\/+$/, '');
            } catch (e) {
                return;
            }

            const cocokExact  = pathAktif === pathMenu;
            const cocokPrefix = !pathMenu.endsWith('/admin/dashboard') && pathAktif.startsWith(pathMenu + '/');
            const aktif       = cocokExact || cocokPrefix;

            link.classList.toggle('aktif', aktif);

            if (aktif && link.classList.contains('sidebar-sublink')) {
                const grupItem = link.closest('.sidebar-grup-item');
                if (grupItem) {
                    const tombolInduk = grupItem.querySelector('[data-toggle-sidebar-sub]');
                    const submenu     = grupItem.querySelector('.sidebar-submenu');
                    if (tombolInduk) tombolInduk.setAttribute('aria-expanded', 'true');
                    if (submenu) submenu.classList.add('terbuka');
                }
            }
        });
    }

    // Jalankan ulang semua <script> di dalam konten baru termasuk listener DOMContentLoaded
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

        // Jangan cegat unduhan file biner atau halaman cetak khusus
        const pathLower = urlObj.pathname.toLowerCase();
        if (
            pathLower.includes('/ekspor-excel') ||
            pathLower.includes('/import/template') ||
            pathLower.endsWith('/cetak') ||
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

            // Jika sesi habis (dialihkan ke halaman login), lakukan redirect penuh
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

    // Tangkap klik pada semua tautan menu sidebar maupun tombol/tautan di dalam panel konten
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

    // Tangkap form filter/pencarian (method="get") di dalam area konten agar tidak reload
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

    // Tangani tombol Back / Forward pada browser
    window.addEventListener('popstate', function () {
        muatHalamanTanpaReload(window.location.href, false);
    });

    document.addEventListener('DOMContentLoaded', function () {
        hidrasiIkonBaru(document);
        window.history.replaceState({ pjaxUrl: window.location.href }, document.title, window.location.href);
    });
})();
</script>
</body>
</html>
