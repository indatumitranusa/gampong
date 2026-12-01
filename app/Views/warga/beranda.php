<?= $this->extend('layouts/warga') ?>

<?= $this->section('konten') ?>
<?php
$warga = warga_login();
$sebutanDesa = pengaturan_desa('sebutan_desa', 'Desa');
?>

<div class="kartu" style="margin-bottom: 20px;">
    <h2 style="font-size: 18px; margin-bottom: 6px;">Selamat Datang, <?= esc($warga['nama_lengkap']) ?></h2>
    <p style="color: var(--warna-redup); margin-bottom: 14px;">
        Seluruh layanan mandiri di bawah ini terhubung langsung dengan data kependudukan Anda pada sistem Pemerintah <?= esc($sebutanDesa . ' ' . pengaturan_desa('nama_desa', '')) ?>.
    </p>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <span class="lencana lencana-hijau">NIK: <?= esc($warga['nik']) ?></span>
        <span class="lencana lencana-biru">Nomor KK: <?= esc($warga['nomor_kk']) ?></span>
    </div>
</div>

<div class="grid-3">
    <div class="kartu">
        <h3 style="font-size: 15.5px; margin-bottom: 6px; color: var(--warna-utama);">Data Keluarga Saya</h3>
        <p style="color: var(--warna-redup); margin-bottom: 14px;">Lihat rincian anggota keluarga yang terdaftar dalam satu Nomor Kartu Keluarga Anda.</p>
        <a href="#" data-tahap-berikutnya="Rincian anggota keluarga akan tampil setelah modul pusat data penduduk diisi." class="tombol tombol-garis tombol-kecil">Lihat Anggota Keluarga</a>
    </div>

    <div class="kartu">
        <h3 style="font-size: 15.5px; margin-bottom: 6px; color: var(--warna-utama);">Pengajuan Surat Mandiri</h3>
        <p style="color: var(--warna-redup); margin-bottom: 14px;">Ajukan permohonan surat keterangan secara daring dan pantau status penerbitannya.</p>
        <a href="#" data-tahap-berikutnya="Pengajuan surat mandiri akan aktif pada tahap modul pelayanan surat." class="tombol tombol-utama tombol-kecil">Ajukan Surat</a>
    </div>

    <div class="kartu">
        <h3 style="font-size: 15.5px; margin-bottom: 6px; color: var(--warna-utama);">Pengaduan &amp; Aspirasi</h3>
        <p style="color: var(--warna-redup); margin-bottom: 14px;">Sampaikan laporan atau masukan resmi kepada pemerintah <?= esc(strtolower($sebutanDesa)) ?>.</p>
        <a href="#" data-tahap-berikutnya="Layanan pengaduan warga akan aktif pada tahap berikutnya." class="tombol tombol-garis tombol-kecil">Buat Laporan</a>
    </div>
</div>
<?= $this->endSection() ?>
