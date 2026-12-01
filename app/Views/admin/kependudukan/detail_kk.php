<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<div class="kartu" style="margin-bottom: 20px;">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Kartu Keluarga No. <?= esc($kk['nomor_kk']) ?></div>
            <div class="kartu-sub">Susunan anggota keluarga standar Dukcapil</div>
        </div>
        <div class="grup-tombol">
            <a href="<?= site_url('admin/kependudukan/kk') ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="panah-kiri" class="ikon-kecil"></span>
                <span>Daftar KK</span>
            </a>
            <?php if (punya_akses('penduduk', 'tambah')) : ?>
                <a href="<?= site_url('admin/kependudukan/penduduk/tambah') ?>" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="akun-warga" class="ikon-kecil"></span>
                    <span>Tambah Anggota</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid-3">
        <div>
            <div style="font-size: 12px; color: var(--warna-redup);">Nama Kepala Keluarga</div>
            <div style="font-weight: 700; font-size: 15px;"><?= esc($kk['kepala_keluarga_nama']) ?></div>
        </div>
        <div>
            <div style="font-size: 12px; color: var(--warna-redup);">Wilayah Dusun &amp; Kode Pos</div>
            <div style="font-weight: 600;"><?= esc($kk['nama_dusun'] ?? '-') ?> (<?= esc($kk['kode_pos'] ?? '24455') ?>)</div>
        </div>
        <div>
            <div style="font-size: 12px; color: var(--warna-redup);">Alamat Domisili</div>
            <div style="font-weight: 600;"><?= esc($kk['alamat'] ?? '-') ?></div>
        </div>
    </div>
</div>

<div class="kartu">
    <div class="kartu-header">
        <div class="kartu-judul">Daftar Anggota Keluarga (<?= count($anggota) ?> Orang)</div>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Lengkap</th>
                    <th>NIK</th>
                    <th>L/P</th>
                    <th>Tempat, Tgl Lahir</th>
                    <th>Agama</th>
                    <th>Pendidikan</th>
                    <th>Pekerjaan</th>
                    <th>Status Kawin</th>
                    <th>Hubungan</th>
                    <th>Orang Tua</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($anggota)) : ?>
                    <tr>
                        <td colspan="13" style="text-align: center; padding: 24px; color: var(--warna-redup);">
                            Belum ada anggota keluarga terdaftar pada nomor KK ini.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($anggota as $i => $w) : ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td style="font-weight: 600; white-space: nowrap;"><?= esc($w['nama_lengkap']) ?></td>
                            <td><?= esc($w['nik']) ?></td>
                            <td><?= $w['jenis_kelamin'] === 'LAKI-LAKI' ? 'L' : 'P' ?></td>
                            <td style="white-space: nowrap;"><?= esc($w['tempat_lahir']) ?>, <?= date('d-m-Y', strtotime($w['tanggal_lahir'])) ?></td>
                            <td><?= esc($w['agama']) ?></td>
                            <td><?= esc($w['pendidikan_kk']) ?></td>
                            <td><?= esc($w['jenis_pekerjaan']) ?></td>
                            <td><?= esc($w['status_perkawinan']) ?></td>
                            <td><?= esc($w['status_hubungan_keluarga']) ?></td>
                            <td style="font-size: 12px;">
                                Ayah: <?= esc($w['nama_ayah']) ?><br>
                                Ibu: <?= esc($w['nama_ibu']) ?>
                            </td>
                            <td>
                                <span class="lencana <?= $w['status_dasar'] === 'HIDUP' ? 'lencana-hijau' : 'lencana-abu' ?>">
                                    <?= esc($w['status_dasar']) ?>
                                </span>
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
