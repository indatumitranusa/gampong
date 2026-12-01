<?php
$admin       = perangkat_login();$segmenAktif = uri_string();
$sebutanDesa = pengaturan_desa('sebutan_desa', 'Desa');$namaDesa    = pengaturan_desa('nama_desa', '');
$isSuperAdmin = (int) ($admin['super_admin'] ?? 0) === 1;

$versiCss = is_file(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : '1';
$versiJs  = is_file(FCPATH . 'assets/js/app.js') ? filemtime(FCPATH . 'assets/js/app.js') : '1';

$tampilGrupPemerintahan =$isSuperAdmin
    || punya_akses_modul('pengaturan_desa')
    || punya_akses_modul('perangkat_desa')
    || punya_akses_modul('pengaturan_notifikasi')
    || punya_akses_modul('akun_perangkat')
    || punya_akses_modul('akun_warga');

$tampilGrupSistem =$isSuperAdmin
    || punya_akses_modul('pengaturan_sistem')
    || punya_akses_modul('pengaturan_publik')
    || punya_akses_modul('log_sistem')
    || punya_akses_modul('server');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= esc($judul_halaman ?? 'Administrasi') ?> - <?= esc($sebutanDesa . ' ' .$namaDesa) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=' . $versiCss) ?>">
</head>
<body>
<div class="panel-pembungkus">
    <div id="sidebarOverlay" class="sidebar-overlay"></div>

    <aside id="panelSidebar" class="panel-sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-kiri">
                <div class="sidebar-brand-ikon"><?= esc(strtoupper(substr($namaDesa ?: 'DS', 0, 2))) ?></div>
                <div class="sidebar-brand-teks">
                    <div class="sidebar-brand-judul"><?= esc($sebutanDesa . ' ' .$namaDesa) ?></div>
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
            <?php if (punya_akses_modul('surat') || punya_akses_modul('bansos') || punya_akses_modul('umkm') || punya_akses_modul('pengaduan') || punya_akses_modul('event')) : ?>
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
                <div class="profil-ringkas">
                    <div class="profil-ringkas-nama"><?= esc($admin['nama_lengkap'] ?? '') ?></div>
                    <div class="profil-ringkas-peran"><?= esc($admin['jabatan'] ?? '') ?></div>
                </div>
                <form action="<?= site_url('admin/logout') ?>" method="post" data-judul="Keluar dari Sistem" data-konfirmasi="Apakah Anda yakin ingin mengakhiri sesi kerja saat ini?" data-bahaya>
                    <?= csrf_field() ?>
                    <button type="submit" class="tombol tombol-bahaya tombol-kecil">
                        <span data-ikon="keluar" class="ikon-kecil"></span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="panel-konten">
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
            <span>Sistem Informasi Pemerintahan <?= esc($sebutanDesa . ' ' .$namaDesa) ?></span>
            <span>Kode Wilayah: <?= esc(pengaturan_desa('kode_wilayah_kemendagri', '-')) ?></span>
        </footer>
    </div>
</div>
<script src="<?= base_url('assets/js/app.js?v=' . $versiJs) ?>"></script>
</body>
</html>
