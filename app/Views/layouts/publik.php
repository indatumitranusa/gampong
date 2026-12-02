<?php
$sebutanDesa = pengaturan_desa('sebutan_desa', 'Desa');
$namaDesa = pengaturan_desa('nama_desa', '');
$sebutanDusun = pengaturan_desa('sebutan_dusun', 'Dusun');
$sebutanKepala = pengaturan_desa('sebutan_kepala_desa', 'Kepala Desa');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <?= $this->include('partials/_favicon') ?>
    <title><?= esc($judul_halaman ?? 'Portal Resmi') ?> - <?= esc($sebutanDesa . ' ' . $namaDesa) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body>

<!-- Bilah Informasi Instansi -->
<div class="bilah-info-atas">
    <div class="wadah-portal flex-antara">
        <div class="info-item-baris">
            <span data-ikon="peta" class="ikon-kecil"></span>
            <span>Kode Wilayah Kemendagri: <strong><?= esc(pengaturan_desa('kode_wilayah_kemendagri', '-')) ?></strong></span>
        </div>
        <div class="info-item-baris">
            <span data-ikon="jam" class="ikon-kecil"></span>
            <span>Jam Pelayanan: <?= esc(pengaturan_desa('jam_layanan', 'Senin - Jumat, 08.00 - 16.00 WIB')) ?></span>
        </div>
    </div>
</div>

<!-- Navigasi Utama dengan Kategori Submenu -->
<header class="navigasi-publik">
    <div class="wadah-portal navigasi-isi">
        <a href="<?= site_url('/') ?>" class="identitas-instansi">
            <div class="lambang-lingkaran"><?= esc(strtoupper(substr($namaDesa ?: 'DS', 0, 2))) ?></div>
            <div class="identitas-teks">
                <div class="identitas-judul">Pemerintah <?= esc($sebutanDesa . ' ' . $namaDesa) ?></div>
                <div class="identitas-sub">Kec. <?= esc(pengaturan_desa('nama_kecamatan', '')) ?>, Kab. <?= esc(pengaturan_desa('nama_kabupaten', '')) ?></div>
            </div>
        </a>

        <button type="button" id="btnToggleMenuPublik" class="tombol-menu-mobile" aria-label="Buka Menu Navigasi">
            <span data-ikon="menu"></span>
        </button>

        <nav id="menuPublik" class="menu-publik" aria-label="Navigasi Utama">
            <div class="nav-item">
                <a href="<?= site_url('/') ?>#beranda" class="tautan-nav">Beranda</a>
            </div>

            <!-- Kategori Profil Pemerintahan -->
            <div class="nav-item">
                <button type="button" class="tautan-nav" data-toggle-submenu aria-expanded="false">
                    <span>Profil <?= esc($sebutanDesa) ?></span>
                    <span data-ikon="chevron-bawah" class="ikon-kecil panah-submenu"></span>
                </button>
                <div class="submenu-kotak">
                    <a href="<?= site_url('/') ?>#profil" class="submenu-link">
                        <span class="submenu-ikon"><span data-ikon="perisai" class="ikon-kecil"></span></span>
                        <div>
                            <div class="submenu-judul">Sambutan <?= esc($sebutanKepala) ?></div>
                            <div class="submenu-ket">Pesan resmi pimpinan pemerintahan</div>
                        </div>
                    </a>
                    <a href="<?= site_url('/') ?>#profil" class="submenu-link">
                        <span class="submenu-ikon"><span data-ikon="peta" class="ikon-kecil"></span></span>
                        <div>
                            <div class="submenu-judul">Visi &amp; Misi Pembangunan</div>
                            <div class="submenu-ket">Arah kebijakan dan program kerja</div>
                        </div>
                    </a>
                    <a href="<?= site_url('/') ?>#beranda" class="submenu-link">
                        <span class="submenu-ikon"><span data-ikon="keluarga" class="ikon-kecil"></span></span>
                        <div>
                            <div class="submenu-judul">Wilayah &amp; Pembagian <?= esc($sebutanDusun) ?></div>
                            <div class="submenu-ket">Data statistik kependudukan wilayah</div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Kategori Layanan Mandiri -->
            <div class="nav-item">
                <button type="button" class="tautan-nav" data-toggle-submenu aria-expanded="false">
                    <span>Layanan Publik</span>
                    <span data-ikon="chevron-bawah" class="ikon-kecil panah-submenu"></span>
                </button>
                <div class="submenu-kotak">
                    <a href="<?= site_url('login') ?>" class="submenu-link">
                        <span class="submenu-ikon"><span data-ikon="surat" class="ikon-kecil"></span></span>
                        <div>
                            <div class="submenu-judul">Pelayanan Surat Mandiri</div>
                            <div class="submenu-ket">Permohonan surat daring berkode QR</div>
                        </div>
                    </a>
                    <a href="<?= site_url('login') ?>" class="submenu-link">
                        <span class="submenu-ikon"><span data-ikon="penduduk" class="ikon-kecil"></span></span>
                        <div>
                            <div class="submenu-judul">Cek Data Keluarga (KK)</div>
                            <div class="submenu-ket">Verifikasi mandiri anggota keluarga</div>
                        </div>
                    </a>
                    <a href="<?= site_url('login') ?>" class="submenu-link">
                        <span class="submenu-ikon"><span data-ikon="pengaduan" class="ikon-kecil"></span></span>
                        <div>
                            <div class="submenu-judul">Pengaduan &amp; Aspirasi</div>
                            <div class="submenu-ket">Saluran laporan masyarakat resmi</div>
                        </div>
                    </a>
                    <a href="<?= site_url('/') ?>#alur" class="submenu-link">
                        <span class="submenu-ikon"><span data-ikon="info" class="ikon-kecil"></span></span>
                        <div>
                            <div class="submenu-judul">Panduan Alur Layanan</div>
                            <div class="submenu-ket">Tata cara pengurusan administrasi</div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Kategori Transparansi & Informasi -->
            <div class="nav-item">
                <button type="button" class="tautan-nav" data-toggle-submenu aria-expanded="false">
                    <span>Informasi &amp; Potensi</span>
                    <span data-ikon="chevron-bawah" class="ikon-kecil panah-submenu"></span>
                </button>
                <div class="submenu-kotak">
                    <a href="<?= site_url('/') ?>#layanan" class="submenu-link">
                        <span class="submenu-ikon"><span data-ikon="bansos" class="ikon-kecil"></span></span>
                        <div>
                            <div class="submenu-judul">Transparansi Bantuan Sosial</div>
                            <div class="submenu-ket">Keterbukaan data penerima program</div>
                        </div>
                    </a>
                    <a href="<?= site_url('/') ?>#layanan" class="submenu-link">
                        <span class="submenu-ikon"><span data-ikon="umkm" class="ikon-kecil"></span></span>
                        <div>
                            <div class="submenu-judul">Direktori UMKM <?= esc($sebutanDesa) ?></div>
                            <div class="submenu-ket">Produk dan usaha ekonomi warga</div>
                        </div>
                    </a>
                    <a href="<?= site_url('/') ?>#layanan" class="submenu-link">
                        <span class="submenu-ikon"><span data-ikon="berita" class="ikon-kecil"></span></span>
                        <div>
                            <div class="submenu-judul">Berita &amp; Agenda Kegiatan</div>
                            <div class="submenu-ket">Pengumuman resmi pemerintahan</div>
                        </div>
                    </a>
                </div>
            </div>

            <div class="nav-item">
                <a href="<?= site_url('/') ?>#kontak" class="tautan-nav">Kontak</a>
            </div>

            <!-- Tombol Portal dengan Ikon Khusus -->
            <div class="menu-publik-aksi">
                <a href="<?= site_url('login') ?>" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="masuk" class="ikon-kecil"></span>
                    <span>Portal Warga</span>
                </a>
                <a href="<?= site_url('admin/login') ?>" class="tombol tombol-garis tombol-kecil">
                    <span data-ikon="perisai" class="ikon-kecil"></span>
                    <span>Perangkat</span>
                </a>
            </div>
        </nav>
    </div>
</header>

<main>
    <?= $this->renderSection('konten') ?>
</main>

<!-- Footer Resmi Pemerintahan -->
<footer id="kontak" class="kaki-publik">
    <div class="wadah-portal">
        <div class="footer-grid">
            <div>
                <div class="footer-brand">
                    <div class="lambang-lingkaran"><?= esc(strtoupper(substr($namaDesa ?: 'DS', 0, 2))) ?></div>
                    <div>
                        <div class="footer-brand-judul">Pemerintah <?= esc($sebutanDesa . ' ' . $namaDesa) ?></div>
                        <div class="footer-brand-sub">Kec. <?= esc(pengaturan_desa('nama_kecamatan', '')) ?>, Kab. <?= esc(pengaturan_desa('nama_kabupaten', '')) ?></div>
                    </div>
                </div>
                <p class="footer-deskripsi">
                    Portal resmi pelayanan administrasi kependudukan, transparansi program pembangunan, dan layanan mandiri berbasis pusat data terpadu.
                </p>
                <div class="footer-kode-wilayah">
                    <span data-ikon="peta" class="ikon-kecil"></span>
                    <span>Kode Kemendagri: <strong><?= esc(pengaturan_desa('kode_wilayah_kemendagri', '-')) ?></strong></span>
                </div>
            </div>

            <div>
                <h3>Profil &amp; Informasi</h3>
                <div class="kaki-daftar">
                    <a href="<?= site_url('/') ?>#profil" class="kaki-tautan">Sambutan <?= esc($sebutanKepala) ?></a>
                    <a href="<?= site_url('/') ?>#profil" class="kaki-tautan">Visi &amp; Misi Pemerintahan</a>
                    <a href="<?= site_url('/') ?>#alur" class="kaki-tautan">Alur Pelayanan Mandiri</a>
                    <a href="<?= site_url('/') ?>#layanan" class="kaki-tautan">Direktori UMKM &amp; Potensi</a>
                    <a href="<?= site_url('/') ?>#layanan" class="kaki-tautan">Transparansi Bantuan Sosial</a>
                </div>
            </div>

            <div>
                <h3>Layanan Digital</h3>
                <div class="kaki-daftar">
                    <a href="<?= site_url('login') ?>" class="kaki-tautan">Permohonan Surat Keterangan</a>
                    <a href="<?= site_url('login') ?>" class="kaki-tautan">Cek Data Kartu Keluarga</a>
                    <a href="<?= site_url('login') ?>" class="kaki-tautan">Pengaduan &amp; Aspirasi Warga</a>
                    <a href="<?= site_url('admin/login') ?>" class="kaki-tautan">Sistem Administrasi Perangkat</a>
                </div>
            </div>

            <div>
                <h3>Kantor &amp; Kontak Resmi</h3>
                <div class="kaki-daftar">
                    <div class="kaki-kontak-item">
                        <span data-ikon="lokasi" class="ikon-kecil"></span>
                        <span><?= esc(pengaturan_desa('alamat_kantor', '')) ?>, Kec. <?= esc(pengaturan_desa('nama_kecamatan', '')) ?>, Kab. <?= esc(pengaturan_desa('nama_kabupaten', '')) ?>, Prov. <?= esc(pengaturan_desa('nama_provinsi', '')) ?> <?= esc(pengaturan_desa('kode_pos', '')) ?></span>
                    </div>
                    <div class="kaki-kontak-item">
                        <span data-ikon="telepon" class="ikon-kecil"></span>
                        <span><?= esc(pengaturan_desa('telepon_kantor', '-')) ?></span>
                    </div>
                    <div class="kaki-kontak-item">
                        <span data-ikon="email" class="ikon-kecil"></span>
                        <span><?= esc(pengaturan_desa('email_kantor', '-')) ?></span>
                    </div>
                    <div class="kaki-kontak-item">
                        <span data-ikon="jam" class="ikon-kecil"></span>
                        <span><?= esc(pengaturan_desa('jam_layanan', 'Senin - Jumat, 08.00 - 16.00 WIB')) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="kaki-bawah">
            <div>&copy; <?= date('Y') ?> Pemerintah <?= esc($sebutanDesa . ' ' . $namaDesa) ?>. Hak Cipta Dilindungi Undang-Undang.</div>
            <div class="kaki-bawah-tautan">
                <a href="<?= site_url('login') ?>">Portal Warga</a>
                <span>&bull;</span>
                <a href="<?= site_url('admin/login') ?>">Administrasi Perangkat</a>
            </div>
        </div>
    </div>
</footer>

<!-- Menu Navigasi Bawah Khusus Mobile (Hanya Berlaku di Portal Publik) -->
<nav class="navigasi-bawah-mobile" aria-label="Navigasi Cepat Seluler">
    <a href="<?= site_url('/') ?>#beranda" class="item-bawah-mobile aktif">
        <span data-ikon="beranda"></span>
        <span>Beranda</span>
    </a>
    <a href="<?= site_url('/') ?>#layanan" class="item-bawah-mobile">
        <span data-ikon="surat"></span>
        <span>Layanan</span>
    </a>
    <a href="<?= site_url('login') ?>" class="item-bawah-mobile item-bawah-utama">
        <span data-ikon="masuk"></span>
        <span>Portal Warga</span>
    </a>
    <a href="<?= site_url('/') ?>#profil" class="item-bawah-mobile">
        <span data-ikon="perisai"></span>
        <span>Profil</span>
    </a>
    <button type="button" id="btnMenuBawahMobile" class="item-bawah-mobile" aria-label="Buka Kategori Menu">
        <span data-ikon="menu"></span>
        <span>Menu</span>
    </button>
</nav>

<script src="<?= base_url('assets/js/app.js') ?>"></script>
</body>
</html>
