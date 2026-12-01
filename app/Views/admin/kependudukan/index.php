<div class="grid-4" style="margin-bottom: 20px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($statistik['total_hidup'], 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Penduduk Aktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="penduduk"></span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($statistik['kepala_kk'], 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Kepala Keluarga</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="keluarga"></span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($statistik['laki_laki'], 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Laki-Laki</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="perangkat"></span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($statistik['perempuan'], 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Perempuan</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="penduduk"></span>
        </div>
    </div>
</div>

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

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Buku Induk Penduduk Standar Dukcapil</div>
            <div class="kartu-sub">Pengelolaan biodata penduduk terintegrasi berdasarkan Nomor Induk Kependudukan dan Kartu Keluarga</div>
        </div>
        <div class="grup-tombol">
            <a href="<?= site_url('admin/kependudukan/kk') ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="keluarga" class="ikon-kecil"></span>
                <span>Daftar Kartu Keluarga</span>
            </a>
            <a href="<?= site_url('admin/kependudukan/penduduk/tambah') ?>" class="tombol tombol-utama tombol-kecil">
                <span data-ikon="akun-warga" class="ikon-kecil"></span>
                <span>Tambah Penduduk</span>
            </a>
        </div>
    </div>

    <form method="get" action="<?= site_url('admin/kependudukan/penduduk') ?>" class="grid-4" style="margin-bottom: 18px;">
        <div>
            <input type="text" name="q" class="form-kontrol input-bebas" placeholder="Cari NIK, No. KK, atau Nama..." value="<?= esc($kataKunci) ?>">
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
        <div>
            <select name="status" class="form-kontrol">
                <option value="HIDUP" <?= $statusDasar === 'HIDUP' ? 'selected' : '' ?>>Status: Hidup</option>
                <option value="PINDAH" <?= $statusDasar === 'PINDAH' ? 'selected' : '' ?>>Status: Pindah</option>
                <option value="MATI" <?= $statusDasar === 'MATI' ? 'selected' : '' ?>>Status: Meninggal</option>
                <option value="HILANG" <?= $statusDasar === 'HILANG' ? 'selected' : '' ?>>Status: Hilang</option>
                <option value="SEMUA" <?= $statusDasar === 'SEMUA' ? 'selected' : '' ?>>Semua Status</option>
            </select>
        </div>
        <div class="grup-tombol">
            <button type="submit" class="tombol tombol-lembut" style="flex: 1;">Saring Data</button>
            <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis">Reset</a>
        </div>
    </form>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th>NIK &amp; Nomor KK</th>
                    <th>Nama Lengkap</th>
                    <th>L/P</th>
                    <th>Tempat, Tanggal Lahir</th>
                    <th>Hubungan KK</th>
                    <th>Dusun</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarWarga)) : ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 28px; color: var(--warna-redup);">
                            Belum ada data penduduk yang sesuai dengan kriteria pencarian.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($daftarWarga as $warga) : ?>
                        <tr>
                            <td>
                                <div style="font-weight: 700;"><?= esc($warga['nik']) ?></div>
                                <a href="<?= site_url('admin/kependudukan/kk/' . $warga['nomor_kk']) ?>" style="font-size: 12px;">
                                    KK: <?= esc($warga['nomor_kk']) ?>
                                </a>
                            </td>
                            <td>
                                <div style="font-weight: 600;"><?= esc($warga['nama_lengkap']) ?></div>
                                <div style="font-size: 12px; color: var(--warna-redup);"><?= esc($warga['jenis_pekerjaan']) ?></div>
                            </td>
                            <td><?= $warga['jenis_kelamin'] === 'LAKI-LAKI' ? 'L' : 'P' ?></td>
                            <td><?= esc($warga['tempat_lahir']) ?>, <?= date('d-m-Y', strtotime($warga['tanggal_lahir'])) ?></td>
                            <td><?= esc($warga['status_hubungan_keluarga']) ?></td>
                            <td><?= esc($warga['nama_dusun'] ?? '-') ?></td>
                            <td>
                                <?php
                                $kelasStatus = match ($warga['status_dasar']) {
                                    'HIDUP'  => 'lencana-hijau',
                                    'PINDAH' => 'lencana-kuning',
                                    'MATI'   => 'lencana-merah',
                                    default  => 'lencana-abu',
                                };
                                ?>
                                <span class="lencana <?= $kelasStatus ?>"><?= esc($warga['status_dasar']) ?></span>
                            </td>
                            <td>
                                <a href="<?= site_url('admin/kependudukan/penduduk/ubah/' . $warga['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                    Ubah
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
