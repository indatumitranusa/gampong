<?php
$warga = warga_login();
$segmenAktif = uri_string();
$sebutanDesa = pengaturan_desa('sebutan_desa', 'Desa');
$namaDesa = pengaturan_desa('nama_desa', '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <?= $this->include('partials/_favicon') ?>
    <title><?= esc($judul_halaman ?? 'Portal Warga') ?> - <?= esc($sebutanDesa . ' ' . $namaDesa) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body>
<div class="panel-pembungkus">
    <div id="sidebarOverlay" class="sidebar-overlay"></div>

    <aside id="panelSidebar" class="panel-sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-kiri">
                <div class="sidebar-brand-ikon"><?= esc(strtoupper(substr($namaDesa ?: 'DS', 0, 2))) ?></div>
                <div class="sidebar-brand-teks">
                    <div class="sidebar-brand-judul">Layanan Warga</div>
                    <div class="sidebar-brand-sub"><?= esc($sebutanDesa . ' ' . $namaDesa) ?></div>
                </div>
            </div>
            <button type="button" id="btnTutupSidebar" class="tombol-menu-mobile" style="background: #1e293b; border-color: #334155; color: #ffffff;" aria-label="Tutup Menu">
                <span data-ikon="tutup"></span>
            </button>
        </div>

        <nav class="sidebar-nav">
            <a href="<?= site_url('warga/beranda') ?>" class="sidebar-link <?= $segmenAktif === 'warga/beranda' ? 'aktif' : '' ?>">
                <span data-ikon="beranda"></span>
                <span>Beranda Layanan</span>
            </a>

            <div class="sidebar-grup-judul">Data &amp; Layanan Mandiri</div>

            <a href="#" data-tahap-berikutnya="Tampilan rincian anggota Kartu Keluarga Anda akan aktif setelah pusat data kependudukan diisi." class="sidebar-link">
                <span data-ikon="keluarga"></span>
                <span>Data Keluarga Saya</span>
            </a>

            <a href="#" data-tahap-berikutnya="Pengajuan surat keterangan mandiri akan tersedia setelah modul pelayanan surat diaktifkan." class="sidebar-link">
                <span data-ikon="surat"></span>
                <span>Permohonan Surat</span>
            </a>

            <a href="#" data-tahap-berikutnya="Status kepesertaan Bantuan Sosial Anda akan tampil setelah modul Bansos terhubung." class="sidebar-link">
                <span data-ikon="bansos"></span>
                <span>Info Bantuan Sosial</span>
            </a>

            <a href="#" data-tahap-berikutnya="Saluran pengaduan dan aspirasi warga akan diaktifkan pada tahap berikutnya." class="sidebar-link">
                <span data-ikon="pengaduan"></span>
                <span>Pengaduan &amp; Aspirasi</span>
            </a>

            <div class="sidebar-grup-judul">Informasi Umum</div>

            <a href="<?= site_url('/') ?>" class="sidebar-link">
                <span data-ikon="globe"></span>
                <span>Beranda Portal Publik</span>
            </a>
        </nav>

        <div class="sidebar-kaki">
            No. KK: <strong><?= esc($warga['nomor_kk'] ?? '-') ?></strong>
        </div>
    </aside>

    <div class="panel-utama">
        <header class="panel-topbar">
            <div class="topbar-kiri">
                <button type="button" id="btnToggleSidebar" class="tombol-menu-mobile" aria-label="Buka Menu">
                    <span data-ikon="menu"></span>
                </button>
                <div class="topbar-judul-halaman"><?= esc($judul_halaman ?? 'Beranda Layanan Warga') ?></div>
            </div>

            <div class="topbar-kanan">
                <div class="profil-ringkas">
                    <div class="profil-ringkas-nama"><?= esc($warga['nama_lengkap'] ?? '') ?></div>
                    <div class="profil-ringkas-peran">NIK: <?= esc($warga['nik'] ?? '') ?></div>
                </div>
                <form action="<?= site_url('logout') ?>" method="post" data-judul="Keluar dari Portal" data-konfirmasi="Apakah Anda yakin ingin keluar dari layanan mandiri warga?" data-bahaya>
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
            <span>Portal Layanan Mandiri Warga &bull; <?= esc($sebutanDesa . ' ' . $namaDesa) ?></span>
            <span>Data terlindungi standar keamanan identitas digital</span>
        </footer>
    </div>
</div>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
</body>
</html>
