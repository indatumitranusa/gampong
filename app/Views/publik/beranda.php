<?= $this->extend('layouts/publik') ?>

<?= $this->section('konten') ?>
<?php
$sebutanDesa = pengaturan_desa('sebutan_desa', 'Desa');
$namaDesa = pengaturan_desa('nama_desa', '');
?>

<section id="beranda" class="hero-publik">
    <div class="wadah-portal">
        <div class="hero-grid">
            <div>
                <span class="hero-lencana">
                    <span data-ikon="perisai" class="ikon-kecil"></span>
                    <span>Sistem Informasi Pemerintahan <?= esc($sebutanDesa) ?> Terpadu</span>
                </span>
                <h1>Portal Resmi <?= esc($sebutanDesa . ' ' . $namaDesa) ?></h1>
                <p class="hero-deskripsi">
                    Pusat pelayanan administrasi kependudukan, pengajuan surat keterangan mandiri berverifikasi kode QR, keterbukaan data bantuan sosial, serta informasi pembangunan bagi seluruh masyarakat.
                </p>
                <div class="grup-tombol grup-tombol-mobile-penuh">
                    <a href="<?= site_url('login') ?>" class="tombol tombol-putih">
                        <span data-ikon="masuk" class="ikon-kecil"></span>
                        <span>Masuk Layanan Warga</span>
                    </a>
                    <a href="#layanan" class="tombol tombol-garis-putih">
                        <span data-ikon="surat" class="ikon-kecil"></span>
                        <span>Jelajahi Layanan</span>
                    </a>
                </div>
            </div>

            <div class="hero-panel-akses">
                <h2>Akses Cepat Layanan Mandiri</h2>
                <p>Gunakan 16 digit Nomor Induk Kependudukan Anda untuk mengakses data keluarga dan mengajukan surat secara daring.</p>
                <div class="kaki-daftar">
                    <a href="<?= site_url('login') ?>" class="tombol tombol-putih tombol-penuh">
                        <span data-ikon="penduduk" class="ikon-kecil"></span>
                        <span>Login Warga dengan 16 Digit NIK</span>
                    </a>
                    <a href="<?= site_url('admin/login') ?>" class="tombol tombol-garis-putih tombol-penuh">
                        <span data-ikon="pengaturan" class="ikon-kecil"></span>
                        <span>Login Perangkat <?= esc($sebutanDesa) ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="wadah-portal">
    <!-- Ringkasan Statistik Demografi -->
    <div class="grid-4" style="margin-top: -36px; margin-bottom: 24px;">
        <div class="kartu-stat">
            <div>
                <div class="kartu-stat-nilai"><?= number_format((int) $jumlah_penduduk, 0, ',', '.') ?></div>
                <div class="kartu-stat-label">Penduduk Terdata</div>
            </div>
            <div class="kartu-stat-ikon">
                <span data-ikon="penduduk" class="ikon-besar"></span>
            </div>
        </div>

        <div class="kartu-stat">
            <div>
                <div class="kartu-stat-nilai"><?= number_format((int) $jumlah_keluarga, 0, ',', '.') ?></div>
                <div class="kartu-stat-label">Kepala Keluarga</div>
            </div>
            <div class="kartu-stat-ikon">
                <span data-ikon="keluarga" class="ikon-besar"></span>
            </div>
        </div>

        <div class="kartu-stat">
            <div>
                <div class="kartu-stat-nilai"><?= number_format((int) $jumlah_dusun, 0, ',', '.') ?></div>
                <div class="kartu-stat-label">Wilayah <?= esc(pengaturan_desa('sebutan_dusun', 'Dusun')) ?></div>
            </div>
            <div class="kartu-stat-ikon">
                <span data-ikon="peta" class="ikon-besar"></span>
            </div>
        </div>

        <div class="kartu-stat">
            <div>
                <div class="kartu-stat-nilai" style="color: var(--warna-utama);">Terpadu</div>
                <div class="kartu-stat-label">Pelayanan Mandiri</div>
            </div>
            <div class="kartu-stat-ikon">
                <span data-ikon="centang" class="ikon-besar"></span>
            </div>
        </div>
    </div>

    <!-- Layanan Digital Terpadu -->
    <section id="layanan" class="bagian-publik">
        <h2 class="judul-bagian">Layanan Digital Terpadu</h2>
        <p class="sub-bagian">Seluruh modul pelayanan terhubung langsung dengan basis pusat data kependudukan.</p>

        <div class="grid-3">
            <div class="kartu kartu-interaktif">
                <div>
                    <div class="ikon-fitur-kotak"><span data-ikon="surat" class="ikon-besar"></span></div>
                    <h3 style="font-size: 16px; margin-bottom: 6px;">Pelayanan Surat Mandiri</h3>
                    <p style="color: var(--warna-redup); margin-bottom: 16px;">Pengajuan surat keterangan secara daring oleh warga menggunakan 16 digit NIK dengan tanda tangan elektronik berbasis kode QR resmi.</p>
                </div>
                <a href="<?= site_url('login') ?>" class="tombol tombol-lembut tombol-kecil tombol-penuh">
                    <span>Ajukan melalui Portal Warga</span>
                    <span data-ikon="panah-kanan" class="ikon-kecil"></span>
                </a>
            </div>

            <div class="kartu kartu-interaktif">
                <div>
                    <div class="ikon-fitur-kotak"><span data-ikon="keluarga" class="ikon-besar"></span></div>
                    <h3 style="font-size: 16px; margin-bottom: 6px;">Data Keluarga &amp; Penduduk</h3>
                    <p style="color: var(--warna-redup); margin-bottom: 16px;">Pemantauan kesesuaian elemen data pribadi dan anggota dalam satu Kartu Keluarga secara mandiri oleh warga terdaftar.</p>
                </div>
                <a href="<?= site_url('login') ?>" class="tombol tombol-lembut tombol-kecil tombol-penuh">
                    <span>Periksa Data Keluarga</span>
                    <span data-ikon="panah-kanan" class="ikon-kecil"></span>
                </a>
            </div>

            <div class="kartu kartu-interaktif">
                <div>
                    <div class="ikon-fitur-kotak"><span data-ikon="bansos" class="ikon-besar"></span></div>
                    <h3 style="font-size: 16px; margin-bottom: 6px;">Transparansi Bantuan Sosial</h3>
                    <p style="color: var(--warna-redup); margin-bottom: 16px;">Keterbukaan data penerima program bantuan sosial pemerintah agar penyaluran tepat sasaran dan bebas duplikasi NIK.</p>
                </div>
                <a href="<?= site_url('login') ?>" class="tombol tombol-garis tombol-kecil tombol-penuh">
                    <span>Cek Status Kepesertaan</span>
                    <span data-ikon="panah-kanan" class="ikon-kecil"></span>
                </a>
            </div>

            <div class="kartu kartu-interaktif">
                <div>
                    <div class="ikon-fitur-kotak"><span data-ikon="umkm" class="ikon-besar"></span></div>
                    <h3 style="font-size: 16px; margin-bottom: 6px;">Direktori UMKM <?= esc($sebutanDesa) ?></h3>
                    <p style="color: var(--warna-redup); margin-bottom: 16px;">Pendataan dan promosi produk usaha mikro milik warga guna mendorong kemandirian ekonomi lokal yang berdaya saing.</p>
                </div>
                <span class="lencana lencana-hijau">Terintegrasi Pusat Data</span>
            </div>

            <div class="kartu kartu-interaktif">
                <div>
                    <div class="ikon-fitur-kotak"><span data-ikon="pengaduan" class="ikon-besar"></span></div>
                    <h3 style="font-size: 16px; margin-bottom: 6px;">Pengaduan &amp; Aspirasi</h3>
                    <p style="color: var(--warna-redup); margin-bottom: 16px;">Saluran resmi penyampaian laporan dan aspirasi masyarakat dengan pemantauan status tindak lanjut oleh perangkat berwenang.</p>
                </div>
                <a href="<?= site_url('login') ?>" class="tombol tombol-lembut tombol-kecil tombol-penuh">
                    <span>Sampaikan Laporan</span>
                    <span data-ikon="panah-kanan" class="ikon-kecil"></span>
                </a>
            </div>

            <div class="kartu kartu-interaktif">
                <div>
                    <div class="ikon-fitur-kotak"><span data-ikon="berita" class="ikon-besar"></span></div>
                    <h3 style="font-size: 16px; margin-bottom: 6px;">Informasi &amp; Agenda Kegiatan</h3>
                    <p style="color: var(--warna-redup); margin-bottom: 16px;">Publikasi resmi kegiatan pemerintahan, pengumuman pelayanan publik, serta jadwal musyawarah masyarakat.</p>
                </div>
                <span class="lencana lencana-biru">Keterbukaan Informasi Publik</span>
            </div>
        </div>
    </section>

    <!-- Alur Layanan Mandiri -->
    <section id="alur" class="bagian-publik">
        <div class="kartu">
            <div class="kartu-header">
                <div>
                    <div class="kartu-judul">Alur Pelayanan Mandiri Warga</div>
                    <div class="kartu-sub">Tiga langkah ringkas pengurusan administrasi dari rumah</div>
                </div>
            </div>

            <div class="grid-3">
                <div>
                    <div class="nomor-langkah">1</div>
                    <h3 style="font-size: 15px; margin-bottom: 4px;">Masuk Menggunakan 16 Digit NIK</h3>
                    <p style="color: var(--warna-redup); font-size: 13.5px;">Warga yang telah terdaftar pada pusat data kependudukan masuk melalui Portal Warga menggunakan NIK dan kata sandi.</p>
                </div>

                <div>
                    <div class="nomor-langkah">2</div>
                    <h3 style="font-size: 15px; margin-bottom: 4px;">Pilih Jenis Layanan &amp; Ajukan</h3>
                    <p style="color: var(--warna-redup); font-size: 13.5px;">Pilih surat keterangan yang dibutuhkan atau kirimkan laporan pengaduan. Data diri terisi otomatis dari pusat data.</p>
                </div>

                <div>
                    <div class="nomor-langkah">3</div>
                    <h3 style="font-size: 15px; margin-bottom: 4px;">Verifikasi &amp; Terima Notifikasi</h3>
                    <p style="color: var(--warna-redup); font-size: 13.5px;">Perangkat berwenang memverifikasi permohonan, menerbitkan dokumen berkode QR, dan sistem mengirimkan pemberitahuan otomatis.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Sambutan & Visi Misi -->
    <section id="profil" class="bagian-publik">
        <div class="grid-2">
            <div class="kartu">
                <span class="lencana lencana-hijau" style="margin-bottom: 10px;">
                    <span data-ikon="perisai" class="ikon-kecil"></span>
                    <span>Sambutan <?= esc(pengaturan_desa('sebutan_kepala_desa', 'Kepala Desa')) ?></span>
                </span>
                <h2 style="font-size: 18px; margin-bottom: 10px;">
                    <?= esc(pengaturan_desa('judul_sambutan', '')) ?>
                </h2>
                <p style="color: var(--warna-redup); margin-bottom: 16px;">
                    <?= nl2br(esc(pengaturan_desa('isi_sambutan', ''))) ?>
                </p>
                <div style="border-top: 1px solid var(--warna-batas); padding-top: 12px;">
                    <strong><?= esc(pengaturan_desa('nama_kepala_desa', '')) ?></strong><br>
                    <span style="font-size: 12.5px; color: var(--warna-redup);">
                        <?= esc(pengaturan_desa('sebutan_kepala_desa', 'Kepala Desa') . ' ' . $namaDesa) ?>
                    </span>
                </div>
            </div>

            <div class="kartu">
                <span class="lencana lencana-biru" style="margin-bottom: 10px;">
                    <span data-ikon="peta" class="ikon-kecil"></span>
                    <span>Arah Pembangunan</span>
                </span>
                <h3 style="font-size: 15.5px; margin-bottom: 6px; color: var(--warna-utama);">Visi</h3>
                <p style="color: var(--warna-redup); margin-bottom: 16px;">
                    <?= nl2br(esc(pengaturan_desa('visi_desa', ''))) ?>
                </p>

                <h3 style="font-size: 15.5px; margin-bottom: 6px; color: var(--warna-utama);">Misi</h3>
                <div style="color: var(--warna-redup);">
                    <?= nl2br(esc(pengaturan_desa('misi_desa', ''))) ?>
                </div>
            </div>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
