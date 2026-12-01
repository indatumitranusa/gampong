<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$admin = perangkat_login();
$sebutanDesa = pengaturan_desa('sebutan_desa', 'Desa');
$kamusOtoritas = daftar_modul_otoritas();
?>

<div class="kartu" style="margin-bottom: 20px;">
    <div class="flex-antara">
        <div>
            <h2 style="font-size: 18px; margin-bottom: 4px;">Selamat Datang, <?= esc($admin['nama_lengkap']) ?></h2>
            <p style="color: var(--warna-redup);">
                Jabatan: <strong><?= esc($admin['jabatan']) ?></strong> &bull;
                Cakupan Wewenang Data:
                <span class="lencana lencana-hijau">
                    <?= filter_dusun_aktif() ? esc($admin['nama_dusun']) : 'Seluruh Wilayah ' . esc($sebutanDesa) ?>
                </span>
            </p>
        </div>
        <a href="<?= site_url('/') ?>" target="_blank" class="tombol tombol-garis tombol-kecil">
            <span data-ikon="globe" class="ikon-kecil"></span>
            <span>Buka Halaman Depan</span>
        </a>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 20px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai">0</div>
            <div class="kartu-stat-label">Penduduk Aktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="penduduk" class="ikon-besar"></span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai">0</div>
            <div class="kartu-stat-label">Kartu Keluarga</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="keluarga" class="ikon-besar"></span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai">0</div>
            <div class="kartu-stat-label">Permohonan Surat</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="surat" class="ikon-besar"></span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai">0</div>
            <div class="kartu-stat-label">Pengaduan Masuk</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="pengaduan" class="ikon-besar"></span>
        </div>
    </div>
</div>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Matriks Otoritas Modul &amp; Aksi Akun Anda</div>
            <div class="kartu-sub">Sinkron dengan menu navigasi dan konfigurasi hak akses pada modul Akun Perangkat</div>
        </div>
        <?php if ((int) ($admin['super_admin'] ?? 0) === 1) : ?>
            <span class="lencana lencana-hijau">Akses Penuh Super Admin</span>
        <?php endif; ?>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Modul Sistem</th>
                    <th>Hak Aksi yang Diizinkan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kamusOtoritas as $kodeModul => $infoModul) : ?>
                    <tr>
                        <td style="color: var(--warna-redup); font-size: 12.5px; white-space: nowrap;">
                            <?= esc($infoModul['grup']) ?>
                        </td>
                        <td><strong><?= esc($infoModul['nama']) ?></strong></td>
                        <td>
                            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                <?php foreach ($infoModul['aksi'] as $kodeAksi => $labelAksi) : ?>
                                    <?php $diizinkan = punya_akses($kodeModul, $kodeAksi); ?>
                                    <span class="lencana <?= $diizinkan ? 'lencana-hijau' : 'lencana-abu' ?>">
                                        <?= esc($labelAksi) ?>: <?= $diizinkan ? 'Ya' : 'Tidak' ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
