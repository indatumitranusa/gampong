<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Daftar Kartu Keluarga</div>
            <div class="kartu-sub">Rekapitulasi kepala keluarga dan jumlah anggota aktif per Kartu Keluarga</div>
        </div>
        <div class="grup-tombol">
            <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="penduduk" class="ikon-kecil"></span>
                <span>Buku Induk Penduduk</span>
            </a>
            <?php if (punya_akses('penduduk', 'tambah')) : ?>
                <a href="<?= site_url('admin/kependudukan/penduduk/tambah') ?>" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="akun-warga" class="ikon-kecil"></span>
                    <span>Tambah Penduduk</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <form method="get" action="<?= site_url('admin/kependudukan/kk') ?>" class="grid-3" style="margin-bottom: 18px;">
        <div>
            <input type="text" name="q" class="form-kontrol input-bebas" placeholder="Cari Nomor KK, Kepala Keluarga, atau Alamat..." value="<?= esc($kataKunci) ?>">
        </div>
        <div>
            <select name="dusun" class="form-kontrol" <?= $terkunciDusun ? 'disabled' : '' ?>>
                <option value="">Semua Wilayah Dusun</option>
                <?php foreach ($daftarDusun as $dusun) : ?>
                    <option value="<?= $dusun['id'] ?>" <?= (int) $filterDusun === (int) $dusun['id'] ? 'selected' : '' ?>>
                        <?= esc($dusun['nama_dusun']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="grup-tombol">
            <button type="submit" class="tombol tombol-lembut" style="flex: 1;">Saring Data</button>
            <a href="<?= site_url('admin/kependudukan/kk') ?>" class="tombol tombol-garis">Reset</a>
        </div>
    </form>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Nomor KK</th>
                    <th>Kepala Keluarga</th>
                    <th>Dusun &amp; Alamat</th>
                    <th>Anggota Aktif</th>
                    <th>Status KK</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarKk)) : ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 28px; color: var(--warna-redup);">
                            Belum ada data Kartu Keluarga yang tercatat.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($daftarKk as $kk) : ?>
                        <tr>
                            <td style="font-weight: 700;"><?= esc($kk['nomor_kk']) ?></td>
                            <td>
                                <div style="font-weight: 600;"><?= esc($kk['kepala_keluarga_nama']) ?></div>
                                <?php if (! empty($kk['kepala_keluarga_nik'])) : ?>
                                    <div style="font-size: 12px; color: var(--warna-redup);">NIK: <?= esc($kk['kepala_keluarga_nik']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight: 600;"><?= esc($kk['nama_dusun'] ?? '-') ?></div>
                                <div style="font-size: 12px; color: var(--warna-redup);"><?= esc($kk['alamat'] ?? '-') ?></div>
                            </td>
                            <td>
                                <span class="lencana lencana-biru"><?= (int) $kk['jumlah_anggota'] ?> Jiwa</span>
                            </td>
                            <td>
                                <?php
                                $kelasKk = match ($kk['status_kk']) {
                                    'AKTIF'  => 'lencana-hijau',
                                    'PINDAH' => 'lencana-kuning',
                                    default  => 'lencana-abu',
                                };
                                ?>
                                <span class="lencana <?= $kelasKk ?>"><?= esc($kk['status_kk']) ?></span>
                            </td>
                            <td>
                                <a href="<?= site_url('admin/kependudukan/kk/' . $kk['nomor_kk']) ?>" class="tombol tombol-garis tombol-kecil">
                                    Rincian Anggota
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
