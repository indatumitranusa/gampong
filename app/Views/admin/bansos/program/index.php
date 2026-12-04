<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$totalProgram  = count($daftarProgram);
$totalAktif    = 0;
$totalKuota    = 0;
$totalPenerima = 0;

foreach ($daftarProgram as $prog) {
    if (($prog['status'] ?? '') === 'aktif') {
        $totalAktif++;
    }
    $totalKuota    += (int) ($prog['kuota'] ?? 0);
    $totalPenerima += (int) ($prog['total_penerima_aktif'] ?? 0);
}

$filterQ      = (string) ($filter['q'] ?? '');
$filterTahun  = (string) ($filter['tahun'] ?? '');
$filterSumber = (string) ($filter['sumber_dana'] ?? '');
$filterStatus = (string) ($filter['status'] ?? '');
?>

<!-- Ringkasan Statistik Program Bansos -->
<div class="grid-4" style="margin-bottom: 20px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($totalProgram, 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Program Bansos</div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="bansos"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($totalAktif, 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Program Berstatus Aktif</div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="centang"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($totalKuota, 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Kuota Tersedia</div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="keluarga"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($totalPenerima, 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Penerima Manfaat Aktif</div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="penduduk"></span></div>
    </div>
</div>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Master Program Bantuan Sosial</div>
            <div class="kartu-sub">Pengaturan jenis program bantuan, sumber anggaran, besaran nominal, kuota, dan kriteria penerima manfaat</div>
        </div>
        <div class="grup-tombol">
            <a href="<?= site_url('admin/bansos/warga') ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="penduduk" class="ikon-kecil"></span>
                <span>Data Bansos Warga</span>
            </a>
            <?php if (punya_akses('bansos', 'program')) : ?>
                <a href="<?= site_url('admin/bansos/program/tambah') ?>" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="centang" class="ikon-kecil"></span>
                    <span>Tambah Program</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bilah Filter -->
    <form method="get" action="<?= site_url('admin/bansos/program') ?>" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 16px;">
        <input
            type="text"
            name="q"
            value="<?= esc($filterQ) ?>"
            placeholder="Cari kode, nama program, atau jenis bantuan..."
            class="form-kontrol"
            style="flex: 1; min-width: 220px;"
            data-no-format
        >

        <select name="tahun" class="form-kontrol" style="width: 145px;">
            <option value="">Semua Tahun</option>
            <?php foreach ($daftarTahun as $th) : ?>
                <option value="<?= $th ?>" <?= (string) $th === $filterTahun ? 'selected' : '' ?>>Tahun <?= $th ?></option>
            <?php endforeach; ?>
        </select>

        <select name="sumber_dana" class="form-kontrol" style="width: 170px;">
            <option value="">Semua Sumber Dana</option>
            <?php foreach (['APBN', 'APBA / Provinsi', 'APBK / Kab-Kota', 'APBG / Dana Desa', 'Lainnya'] as $sd) : ?>
                <option value="<?= esc($sd) ?>" <?= $filterSumber === $sd ? 'selected' : '' ?>><?= esc($sd) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="status" class="form-kontrol" style="width: 140px;">
            <option value="">Semua Status</option>
            <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>

        <button type="submit" class="tombol tombol-utama tombol-kecil">Saring</button>
        <?php if ($filterQ !== '' || $filterTahun !== '' || $filterSumber !== '' || $filterStatus !== '') : ?>
            <a href="<?= site_url('admin/bansos/program') ?>" class="tombol tombol-netral tombol-kecil">Reset</a>
        <?php endif; ?>
    </form>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 44px;">No</th>
                    <th>Tahun &amp; Kode</th>
                    <th>Nama Program &amp; Kriteria</th>
                    <th>Sumber &amp; Jenis Bantuan</th>
                    <th>Sasaran</th>
                    <th style="text-align: right;">Nominal</th>
                    <th>Realisasi Kuota</th>
                    <th>Status</th>
                    <th style="width: 150px; text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarProgram)) : ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 30px; color: var(--warna-redup);">
                            Belum ada program bantuan sosial yang sesuai kriteria. Klik <strong>Tambah Program</strong> untuk membuat program baru.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($daftarProgram as $idx => $p) : ?>
                        <?php
                        $kuota       = (int) ($p['kuota'] ?? 0);
                        $terisi      = (int) ($p['total_penerima_aktif'] ?? 0);
                        $usulan      = (int) ($p['total_usulan'] ?? 0);
                        $persenKuota = $kuota > 0 ? min(100, round(($terisi / $kuota) * 100)) : 0;
                        $isAktif     = ($p['status'] ?? '') === 'aktif';
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td style="white-space: nowrap;">
                                <div style="font-weight: 700;"><?= esc($p['tahun_anggaran']) ?></div>
                                <?php if (! empty($p['kode_program'])) : ?>
                                    <span class="lencana lencana-abu" style="font-size: 11px;"><?= esc($p['kode_program']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: var(--warna-teks);"><?= esc($p['nama_program']) ?></div>
                                <?php if (! empty($p['kriteria'])) : ?>
                                    <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                        Kriteria: <?= esc($p['kriteria']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight: 600;"><?= esc($p['sumber_dana']) ?></div>
                                <div style="font-size: 12px; color: var(--warna-redup);">
                                    <?= esc($p['jenis_bantuan']) ?> &bull; <?= esc($p['periode_salur']) ?>
                                </div>
                            </td>
                            <td>
                                <span class="lencana <?= ($p['sasaran_target'] ?? '') === 'KK' ? 'lencana-biru' : 'lencana-kuning' ?>">
                                    <?= ($p['sasaran_target'] ?? '') === 'KK' ? 'Per KK' : 'Individu' ?>
                                </span>
                            </td>
                            <td style="text-align: right; white-space: nowrap; font-weight: 700;">
                                <?= (float) $p['nominal_bantuan'] > 0 ? 'Rp ' . number_format((float) $p['nominal_bantuan'], 0, ',', '.') : '-' ?>
                            </td>
                            <td style="min-width: 145px;">
                                <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 600;">
                                    <a href="<?= site_url('admin/bansos/warga?id_program=' . (int) $p['id'] . '&tahun=' . (int) $p['tahun_anggaran']) ?>">
                                        <?= number_format($terisi, 0, ',', '.') ?><?= $kuota > 0 ? ' / ' . number_format($kuota, 0, ',', '.') : '' ?> Penerima
                                    </a>
                                    <?php if ($kuota > 0) : ?>
                                        <span><?= $persenKuota ?>%</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($kuota > 0) : ?>
                                    <div style="height: 6px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: 4px;">
                                        <div style="height: 100%; width: <?= $persenKuota ?>%; background: <?= $persenKuota >= 100 ? '#dc2626' : 'var(--warna-utama, #0f766e)' ?>;"></div>
                                    </div>
                                <?php endif; ?>
                                <?php if ($usulan > 0) : ?>
                                    <div style="font-size: 11px; color: #d97706; margin-top: 2px;">+ <?= $usulan ?> Usulan</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="lencana <?= $isAktif ? 'lencana-hijau' : 'lencana-abu' ?>">
                                    <?= $isAktif ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                <?php if (punya_akses('bansos', 'program')) : ?>
                                    <div class="grup-tombol" style="justify-content: center;">
                                        <a href="<?= site_url('admin/bansos/program/ubah/' . (int) $p['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                            Ubah
                                        </a>
                                        <form
                                            action="<?= site_url('admin/bansos/program/hapus/' . (int) $p['id']) ?>"
                                            method="post"
                                            style="display: inline;"
                                            data-judul="Hapus Program Bansos"
                                            data-konfirmasi="Yakin ingin menghapus program <?= esc($p['nama_program']) ?>?"
                                            data-konfirmasi-jenis="bahaya"
                                        >
                                            <?= csrf_field() ?>
                                            <button type="submit" class="tombol tombol-bahaya tombol-kecil">Hapus</button>
                                        </form>
                                    </div>
                                <?php else : ?>
                                    <span style="font-size: 12px; color: var(--warna-redup);">-</span>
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
