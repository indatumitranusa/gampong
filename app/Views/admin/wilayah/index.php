<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan = esc($sebutanKadus ?? 'Kepala Dusun');
?>
<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);"><?= esc($judul_halaman) ?></h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Pembagian wilayah dusun, penetapan <?= esc(mb_strtolower($sebutanKadus ?? 'Kepala Dusun', 'UTF-8')) ?>, serta rekapitulasi jumlah kepala keluarga dan penduduk
        </p>
    </div>
    <div class="grup-tombol">
        <a href="<?= site_url('admin/wilayah/kepala-wilayah') ?>" class="tombol tombol-garis">
            SK &amp; <?= $sebutan ?>
        </a>
        <?php if (! empty($bolehKelola)): ?>
            <a href="<?= site_url('admin/wilayah/tambah') ?>" class="tombol tombol-utama">
                + Tambah Dusun
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 18px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['total_dusun'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Wilayah Dusun</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6z"/><path d="M9 3v15"/><path d="M15 6v15"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['dusun_aktif'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Dusun Status Aktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['total_kk'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Kepala Keluarga</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['total_jiwa'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Penduduk Hidup Terdaftar</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
        </div>
    </div>
</div>

<div class="kartu">
    <div class="kartu-header" style="gap: 12px; flex-wrap: wrap;">
        <div>
            <div class="kartu-judul">Daftar Pembagian Wilayah Dusun</div>
            <div class="kartu-sub">Data Wilayah</div>
        </div>

        <form method="get" action="<?= site_url('admin/wilayah') ?>" autocomplete="off" style="display: flex; align-items: center; gap: 8px; flex-wrap: nowrap; flex: 1 1 320px; max-width: 100%; justify-content: flex-end;">
            <input
                type="text"
                name="q"
                value="<?= esc($q ?? '') ?>"
                placeholder="Cari dusun, kode, atau <?= esc(mb_strtolower($sebutanKadus ?? 'Kepala Dusun', 'UTF-8')) ?>..."
                class="form-kontrol"
                data-no-format
                autocomplete="off"
                style="width: auto; flex: 1 1 auto; min-width: 0; max-width: 280px; height: 38px;"
            >
            <button type="submit" class="tombol tombol-garis tombol-kecil" style="flex-shrink: 0; height: 38px; white-space: nowrap;">Cari</button>
            <?php if (! empty($q)): ?>
                <a href="<?= site_url('admin/wilayah') ?>" class="tombol tombol-netral tombol-kecil" style="flex-shrink: 0; height: 38px; white-space: nowrap;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 48px;">No</th>
                    <th style="width: 110px;">Kode</th>
                    <th>Nama Dusun &amp; Cakupan Wilayah</th>
                    <th><?= $sebutan ?></th>
                    <th>Statistik Penduduk</th>
                    <th style="width: 105px;">Status</th>
                    <?php if (! empty($bolehKelola)): ?>
                        <th style="width: 155px; text-align: right;">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarDusun)): ?>
                    <tr>
                        <td colspan="<?= ! empty($bolehKelola) ? 7 : 6 ?>" style="text-align: center; padding: 28px 16px; color: var(--warna-redup);">
                            Belum ada data wilayah dusun yang tercatat.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarDusun as $idx => $row): ?>
                        <?php
                        $st     = $row['statistik'] ?? ['jumlah_kk' => 0, 'jumlah_jiwa' => 0, 'jumlah_lk' => 0, 'jumlah_pr' => 0];
                        $aktif  = (int) ($row['aktif'] ?? 1) === 1;
                        $kadus  = trim((string) ($row['nama_kepala_dusun'] ?? ''));
                        $nikKds = trim((string) ($row['nik_kepala_dusun'] ?? ''));
                        $hpKds  = trim((string) ($row['no_hp_kepala_dusun'] ?? ''));
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <span style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-weight: 600; color: var(--warna-teks-sekunder);">
                                    <?= esc($row['kode_dusun'] ?: '-') ?>
                                </span>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: var(--warna-teks);"><?= esc($row['nama_dusun']) ?></div>
                                <?php if (! empty($row['cakupan_wilayah'])): ?>
                                    <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                        Cakupan: <?= esc($row['cakupan_wilayah']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($kadus !== ''): ?>
                                    <div style="font-weight: 600; color: var(--warna-teks);"><?= esc($kadus) ?></div>
                                    <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                        <?= $nikKds !== '' ? 'NIK: ' . esc($nikKds) : '' ?>
                                        <?= ($nikKds !== '' && $hpKds !== '') ? ' &bull; ' : '' ?>
                                        <?= $hpKds !== '' ? 'HP: ' . esc($hpKds) : '' ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--warna-redup); font-style: italic;">Belum ditetapkan</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: var(--warna-teks);">
                                    <?= number_format($st['jumlah_kk'], 0, ',', '.') ?> KK &bull; <?= number_format($st['jumlah_jiwa'], 0, ',', '.') ?> Jiwa
                                </div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    L: <?= number_format($st['jumlah_lk'], 0, ',', '.') ?> &bull; P: <?= number_format($st['jumlah_pr'], 0, ',', '.') ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($aktif): ?>
                                    <span class="lencana lencana-hijau">Aktif</span>
                                <?php else: ?>
                                    <span class="lencana lencana-abu">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <?php if (! empty($bolehKelola)): ?>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div class="grup-tombol" style="justify-content: flex-end;">
                                        <a href="<?= site_url('admin/wilayah/ubah/' . (int) $row['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                            Ubah
                                        </a>
                                        <form method="post" action="<?= site_url('admin/wilayah/hapus/' . (int) $row['id']) ?>" style="display: inline;" onsubmit="return confirm('Hapus wilayah <?= esc($row['nama_dusun'], 'js') ?>?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="tombol tombol-bahaya tombol-kecil">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
