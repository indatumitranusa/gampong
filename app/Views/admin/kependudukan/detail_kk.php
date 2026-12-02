<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$anggotaAktif  = array_filter($anggota, static fn ($a) => mb_strtoupper((string) ($a['status_dasar'] ?? 'HIDUP'), 'UTF-8') === 'HIDUP');
$statusKk      = strtoupper((string) ($ringkasanKk['status_kk'] ?? 'AKTIF'));
$kelasStatusKk = match ($statusKk) {
    'AKTIF'  => 'lencana-hijau',
    'PINDAH' => 'lencana-kuning',
    default  => 'lencana-abu',
};
?>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Rincian Kartu Keluarga: <?= esc($nomorKk) ?></div>
            <div class="kartu-sub">Daftar susunan anggota keluarga yang tercatat dalam satu Nomor Kartu Keluarga</div>
        </div>
        <div class="grup-tombol">
            <a href="<?= site_url('admin/kependudukan/kk/' . $nomorKk . '/cetak') ?>" target="_blank" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="cetak" class="ikon-kecil"></span>
                <span>Cetak Kartu Keluarga</span>
            </a>
            <a href="<?= site_url('admin/kependudukan/kk') ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="panah-kiri" class="ikon-kecil"></span>
                <span>Kembali ke Daftar KK</span>
            </a>
            <?php if (punya_akses('penduduk', 'tambah')) : ?>
                <a href="<?= site_url('admin/kependudukan/penduduk/tambah') ?>" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="akun-warga" class="ikon-kecil"></span>
                    <span>Tambah Anggota Keluarga</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Informasi Utama Kartu Keluarga -->
    <div style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); padding: 16px; margin-bottom: 18px;">
        <div class="grid-4">
            <div>
                <div style="font-size: 12px; color: var(--warna-redup); margin-bottom: 3px;">Nomor Kartu Keluarga</div>
                <div style="font-weight: 700; font-size: 15px; color: var(--warna-teks);"><?= esc($nomorKk) ?></div>
            </div>
            <div>
                <div style="font-size: 12px; color: var(--warna-redup); margin-bottom: 3px;">Kepala Keluarga</div>
                <div style="font-weight: 700; font-size: 14px; color: var(--warna-teks);"><?= esc($ringkasanKk['kepala_nama']) ?></div>
                <?php if (! empty($ringkasanKk['kepala_nik'])) : ?>
                    <div style="font-size: 12px; color: var(--warna-redup);">NIK: <?= esc($ringkasanKk['kepala_nik']) ?></div>
                <?php endif; ?>
            </div>
            <div>
                <div style="font-size: 12px; color: var(--warna-redup); margin-bottom: 3px;">Wilayah Dusun &amp; Alamat</div>
                <div style="font-weight: 600; font-size: 13.5px; color: var(--warna-teks);"><?= esc($ringkasanKk['nama_dusun']) ?></div>
                <div style="font-size: 12px; color: var(--warna-redup);"><?= esc($ringkasanKk['alamat']) ?></div>
            </div>
            <div>
                <div style="font-size: 12px; color: var(--warna-redup); margin-bottom: 3px;">Jumlah Anggota &amp; Status KK</div>
                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 2px;">
                    <span class="lencana lencana-biru"><?= count($anggotaAktif) ?> Jiwa Aktif</span>
                    <span class="lencana <?= $kelasStatusKk ?>"><?= esc($statusKk) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Susunan Anggota Keluarga -->
    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 44px;">No</th>
                    <th>NIK</th>
                    <th>Nama Lengkap</th>
                    <th>L/P</th>
                    <th>Tempat, Tanggal Lahir</th>
                    <th>Hubungan Keluarga</th>
                    <th>Pendidikan &amp; Pekerjaan</th>
                    <th>Status Kawin</th>
                    <th>Nama Orang Tua</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($anggota)) : ?>
                    <tr>
                        <td colspan="11" style="text-align: center; padding: 28px; color: var(--warna-redup);">
                            Belum ada biodata anggota keluarga yang terhubung dengan Nomor KK ini.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($anggota as $idx => $w) : ?>
                        <?php
                        $tglLahir = (! empty($w['tanggal_lahir']) && $w['tanggal_lahir'] !== '0000-00-00')
                            ? date('d/m/Y', strtotime($w['tanggal_lahir']))
                            : '-';
                        $stDasarUpper = mb_strtoupper((string) ($w['status_dasar'] ?? 'HIDUP'), 'UTF-8');
                        $kelasDasar   = match ($stDasarUpper) {
                            'HIDUP'  => 'lencana-hijau',
                            'PINDAH' => 'lencana-kuning',
                            'MATI'   => 'lencana-merah',
                            default  => 'lencana-abu',
                        };
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td style="font-weight: 700; white-space: nowrap;"><?= esc($w['nik']) ?></td>
                            <td>
                                <div style="font-weight: 600;"><?= esc($w['nama_lengkap']) ?></div>
                                <div style="font-size: 11.5px; color: var(--warna-redup);">
                                    Agama: <?= esc($w['agama'] ?? '-') ?> &bull; Gol. Darah: <?= esc($w['golongan_darah'] ?? 'Tidak Tahu') ?>
                                </div>
                            </td>
                            <td><?= mb_strtoupper((string) $w['jenis_kelamin'], 'UTF-8') === 'LAKI-LAKI' ? 'L' : 'P' ?></td>
                            <td style="white-space: nowrap;">
                                <?= esc($w['tempat_lahir'] ?? '-') ?>, <?= esc($tglLahir) ?>
                                <span class="lencana lencana-abu" style="margin-left: 4px;"><?= (int) ($w['umur'] ?? 0) ?> Th</span>
                            </td>
                            <td><strong><?= esc($w['status_hubungan_keluarga'] ?? '-') ?></strong></td>
                            <td>
                                <div><?= esc($w['jenis_pekerjaan'] ?? '-') ?></div>
                                <div style="font-size: 11.5px; color: var(--warna-redup);"><?= esc($w['pendidikan_kk'] ?? '-') ?></div>
                            </td>
                            <td><?= esc($w['status_perkawinan'] ?? '-') ?></td>
                            <td>
                                <div style="font-size: 12px;">Ayah: <strong><?= esc($w['nama_ayah'] ?: '-') ?></strong></div>
                                <div style="font-size: 12px;">Ibu: <strong><?= esc($w['nama_ibu'] ?: '-') ?></strong></div>
                            </td>
                            <td>
                                <span class="lencana <?= $kelasDasar ?>"><?= esc($w['status_dasar'] ?? 'Hidup') ?></span>
                            </td>
                            <td>
                                <?php if (punya_akses('penduduk', 'ubah')) : ?>
                                    <a href="<?= site_url('admin/kependudukan/penduduk/ubah/' . $w['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                        Ubah
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
