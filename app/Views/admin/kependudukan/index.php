<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$halamanAktif  = $pager->getCurrentPage('penduduk');
$totalHalaman  = $pager->getPageCount('penduduk');
$totalData     = $pager->getTotal('penduduk');
$mulaiDari     = $totalData > 0 ? (($halamanAktif - 1) * $perPage) + 1 : 0;
$sampaiDengan  = min($halamanAktif * $perPage, $totalData);

$buatUrlHalaman = static function (int $halaman, ?int $limitBaru = null) use ($filter, $perPage): string {
    $params = array_filter([
        'q'             => $filter['q'] ?? '',
        'dusun'         => $filter['dusun'] ?? '',
        'status'        => $filter['status'] ?? 'HIDUP',
        'jenis_kelamin' => $filter['jenis_kelamin'] ?? '',
        'hubungan'      => $filter['hubungan'] ?? '',
        'perkawinan'    => $filter['perkawinan'] ?? '',
        'umur_min'      => $filter['umur_min'] ?? '',
        'umur_max'      => $filter['umur_max'] ?? '',
        'per_page'      => $limitBaru ?? $perPage,
        'page_penduduk' => $halaman,
    ], static fn ($v) => $v !== '' && $v !== null && $v !== 0);

    return site_url('admin/kependudukan/penduduk') . '?' . http_build_query($params);
};
?>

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

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Buku Induk Penduduk Standar Dukcapil</div>
            <div class="kartu-sub">Pengelolaan biodata penduduk terintegrasi berdasarkan Nomor Induk Kependudukan dan Kartu Keluarga</div>
        </div>
        <div class="grup-tombol">
            <?php if (punya_akses('keluarga', 'lihat')) : ?>
                <a href="<?= site_url('admin/kependudukan/kk') ?>" class="tombol tombol-garis tombol-kecil">
                    <span data-ikon="keluarga" class="ikon-kecil"></span>
                    <span>Daftar Kartu Keluarga</span>
                </a>
            <?php endif; ?>
            <?php if (punya_akses('penduduk', 'tambah')) : ?>
                <a href="<?= site_url('admin/kependudukan/penduduk/tambah') ?>" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="akun-warga" class="ikon-kecil"></span>
                    <span>Tambah Penduduk</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Form Penyaringan Lengkap -->
    <form method="get" action="<?= site_url('admin/kependudukan/penduduk') ?>" autocomplete="off" style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); padding: 14px; margin-bottom: 18px;">
        <input type="hidden" name="per_page" value="<?= (int) $perPage ?>">

        <div class="grid-4" style="margin-bottom: 10px;">
            <div>
                <label class="form-label" style="font-size: 12px;">Kata Kunci Pencarian</label>
                <input type="text" name="q" class="form-kontrol input-bebas" autocomplete="off" placeholder="NIK, No. KK, Nama, Ayah/Ibu..." value="<?= esc($filter['q']) ?>">
            </div>

            <div>
                <label class="form-label" style="font-size: 12px;">Wilayah Dusun</label>
                <select name="dusun" class="form-kontrol" <?= $terkunciDusun ? 'disabled' : '' ?>>
                    <option value="">Semua Wilayah Dusun</option>
                    <?php foreach ($daftarDusun as $dusun) : ?>
                        <option value="<?= $dusun['id'] ?>" <?= (int) $filter['dusun'] === (int) $dusun['id'] ? 'selected' : '' ?>>
                            <?= esc($dusun['nama_dusun']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="form-label" style="font-size: 12px;">Jenis Kelamin</label>
                <select name="jenis_kelamin" class="form-kontrol">
                    <option value="">Semua Jenis Kelamin</option>
                    <?php foreach ($referensi['jenis_kelamin'] as $jk) : ?>
                        <option value="<?= esc($jk) ?>" <?= mb_strtoupper($filter['jenis_kelamin'], 'UTF-8') === mb_strtoupper($jk, 'UTF-8') ? 'selected' : '' ?>>
                            <?= esc($jk) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="form-label" style="font-size: 12px;">Status Dasar</label>
                <select name="status" class="form-kontrol">
                    <option value="HIDUP" <?= strtoupper($filter['status']) === 'HIDUP' ? 'selected' : '' ?>>Hidup</option>
                    <option value="PINDAH" <?= strtoupper($filter['status']) === 'PINDAH' ? 'selected' : '' ?>>Pindah</option>
                    <option value="MATI" <?= strtoupper($filter['status']) === 'MATI' ? 'selected' : '' ?>>Mati</option>
                    <option value="HILANG" <?= strtoupper($filter['status']) === 'HILANG' ? 'selected' : '' ?>>Hilang</option>
                    <option value="SEMUA" <?= strtoupper($filter['status']) === 'SEMUA' ? 'selected' : '' ?>>Semua Status</option>
                </select>
            </div>
        </div>

        <div class="grid-4" style="align-items: end;">
            <div>
                <label class="form-label" style="font-size: 12px;">Hubungan Keluarga</label>
                <select name="hubungan" class="form-kontrol">
                    <option value="">Semua Hubungan</option>
                    <?php foreach ($referensi['status_hubungan'] as $sh) : ?>
                        <option value="<?= esc($sh) ?>" <?= mb_strtoupper($filter['hubungan'], 'UTF-8') === mb_strtoupper($sh, 'UTF-8') ? 'selected' : '' ?>>
                            <?= esc($sh) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="form-label" style="font-size: 12px;">Status Perkawinan</label>
                <select name="perkawinan" class="form-kontrol">
                    <option value="">Semua Status Kawin</option>
                    <?php foreach ($referensi['status_perkawinan'] as $sk) : ?>
                        <option value="<?= esc($sk) ?>" <?= mb_strtoupper($filter['perkawinan'], 'UTF-8') === mb_strtoupper($sk, 'UTF-8') ? 'selected' : '' ?>>
                            <?= esc($sk) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="form-label" style="font-size: 12px;">Rentang Umur (Tahun)</label>
                <div style="display: grid; grid-template-columns: 1fr auto 1fr; gap: 6px; align-items: center;">
                    <input type="number" name="umur_min" min="0" max="150" class="form-kontrol input-bebas" autocomplete="off" placeholder="Min" value="<?= esc($filter['umur_min']) ?>">
                    <span style="color: var(--warna-redup); font-weight: 600;">s/d</span>
                    <input type="number" name="umur_max" min="0" max="150" class="form-kontrol input-bebas" autocomplete="off" placeholder="Max" value="<?= esc($filter['umur_max']) ?>">
                </div>
            </div>

            <div class="grup-tombol">
                <button type="submit" class="tombol tombol-utama" style="flex: 1;">Terapkan Filter</button>
                <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis">Reset</a>
            </div>
        </div>
    </form>

    <!-- Kontrol Jumlah Baris Per Halaman -->
    <div class="flex-antara" style="margin-bottom: 12px;">
        <div style="font-size: 13px; color: var(--warna-redup);">
            Menampilkan <strong><?= number_format($mulaiDari, 0, ',', '.') ?></strong> - <strong><?= number_format($sampaiDengan, 0, ',', '.') ?></strong> dari <strong><?= number_format($totalData, 0, ',', '.') ?></strong> data penduduk
        </div>
        <div style="display: flex; align-items: center; gap: 8px;">
            <span style="font-size: 13px; color: var(--warna-teks-sekunder);">Tampilkan:</span>
            <?php foreach ($pilihanLimit as $jml) : ?>
                <a
                    href="<?= esc($buatUrlHalaman(1, $jml)) ?>"
                    class="tombol tombol-kecil <?= (int) $perPage === (int) $jml ? 'tombol-utama' : 'tombol-garis' ?>"
                    style="min-height: 32px; padding: 4px 10px; font-size: 12.5px;"
                >
                    <?= $jml ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NIK &amp; Nomor KK</th>
                    <th>Nama Lengkap</th>
                    <th>L/P</th>
                    <th>Tempat, Tgl Lahir (Umur)</th>
                    <th>Hubungan KK</th>
                    <th>Dusun</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarWarga)) : ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 28px; color: var(--warna-redup);">
                            Belum ada data penduduk yang sesuai dengan kriteria filter.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($daftarWarga as $idx => $warga) : ?>
                        <tr>
                            <td><?= $mulaiDari + $idx ?></td>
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
                            <td><?= mb_strtoupper($warga['jenis_kelamin'], 'UTF-8') === 'LAKI-LAKI' ? 'L' : 'P' ?></td>
                            <td style="white-space: nowrap;">
                                <?= esc($warga['tempat_lahir']) ?>, <?= date('d/m/Y', strtotime($warga['tanggal_lahir'])) ?>
                                <span class="lencana lencana-abu" style="margin-left: 4px;"><?= (int) ($warga['umur'] ?? 0) ?> Th</span>
                            </td>
                            <td><?= esc($warga['status_hubungan_keluarga']) ?></td>
                            <td><?= esc($warga['nama_dusun'] ?? '-') ?></td>
                            <td>
                                <?php
                                $stUpper = mb_strtoupper($warga['status_dasar'], 'UTF-8');
                                $kelasStatus = match ($stUpper) {
                                    'HIDUP'  => 'lencana-hijau',
                                    'PINDAH' => 'lencana-kuning',
                                    'MATI'   => 'lencana-merah',
                                    default  => 'lencana-abu',
                                };
                                ?>
                                <span class="lencana <?= $kelasStatus ?>"><?= esc($warga['status_dasar']) ?></span>
                            </td>
                            <td>
                                <?php if (punya_akses('penduduk', 'ubah')) : ?>
                                    <a href="<?= site_url('admin/kependudukan/penduduk/ubah/' . $warga['id']) ?>" class="tombol tombol-garis tombol-kecil">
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

    <!-- Navigasi Previous / Next -->
    <?php if ($totalHalaman > 1) : ?>
        <div class="flex-antara" style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--warna-batas);">
            <div style="font-size: 13px; color: var(--warna-redup);">
                Halaman <strong><?= $halamanAktif ?></strong> dari <strong><?= $totalHalaman ?></strong>
            </div>
            <div class="grup-tombol">
                <?php if ($halamanAktif > 1) : ?>
                    <a href="<?= esc($buatUrlHalaman($halamanAktif - 1)) ?>" class="tombol tombol-garis tombol-kecil">
                        <span data-ikon="panah-kiri" class="ikon-kecil"></span>
                        <span>Previous</span>
                    </a>
                <?php else : ?>
                    <button type="button" class="tombol tombol-garis tombol-kecil" disabled>
                        <span data-ikon="panah-kiri" class="ikon-kecil"></span>
                        <span>Previous</span>
                    </button>
                <?php endif; ?>

                <?php if ($halamanAktif < $totalHalaman) : ?>
                    <a href="<?= esc($buatUrlHalaman($halamanAktif + 1)) ?>" class="tombol tombol-utama tombol-kecil">
                        <span>Next</span>
                        <span data-ikon="panah-kanan" class="ikon-kecil"></span>
                    </a>
                <?php else : ?>
                    <button type="button" class="tombol tombol-utama tombol-kecil" disabled>
                        <span>Next</span>
                        <span data-ikon="panah-kanan" class="ikon-kecil"></span>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
