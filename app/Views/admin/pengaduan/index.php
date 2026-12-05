<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan   = esc($sebutanDesa ?? 'Gampong');
$statusMap = is_array($statusList ?? null) ? $statusList : [];
?>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);"><?= esc($judul_halaman) ?></h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Pemantauan laporan, keluhan pelayanan, dan aspirasi pembangunan dari masyarakat <?= $sebutan ?>
        </p>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 18px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['total'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Laporan Masuk</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['menunggu'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Menunggu Verifikasi</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['diproses'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Sedang Ditindaklanjuti</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['selesai'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Selesai Ditangani</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
            </span>
        </div>
    </div>
</div>

<div class="kartu">
    <div class="kartu-header" style="gap: 12px; flex-wrap: wrap;">
        <div>
            <div class="kartu-judul">Daftar Pengaduan &amp; Aspirasi Masyarakat</div>
            <div class="kartu-sub">Klik tombol Periksa &amp; Tanggapi untuk membaca rincian laporan, melihat bukti foto, dan memberikan jawaban resmi</div>
        </div>

        <form method="get" action="<?= site_url('admin/pengaduan') ?>" autocomplete="off" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
            <select name="status" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <?php foreach ($statusMap as $kodeSt => $metaSt): ?>
                    <option value="<?= esc($kodeSt) ?>" <?= $filterStatus === $kodeSt ? 'selected' : '' ?>>
                        <?= esc($metaSt['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="kategori" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="semua" <?= $filterKategori === 'semua' ? 'selected' : '' ?>>Semua Kategori</option>
                <?php foreach (($kategoriList ?? []) as $kat): ?>
                    <option value="<?= esc($kat) ?>" <?= $filterKategori === $kat ? 'selected' : '' ?>>
                        <?= esc($kat) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input
                type="text"
                name="q"
                value="<?= esc($kataKunci) ?>"
                placeholder="Cari tiket, pelapor, judul..."
                class="form-kontrol"
                data-no-format
                autocomplete="off"
                style="width: auto; min-width: 195px; height: 38px;"
            >
            <button type="submit" class="tombol tombol-garis tombol-kecil" style="height: 38px;">Filter</button>
            <?php if ($filterStatus !== 'semua' || $filterKategori !== 'semua' || $kataKunci !== ''): ?>
                <a href="<?= site_url('admin/pengaduan') ?>" class="tombol tombol-netral tombol-kecil" style="height: 38px;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 44px;">No</th>
                    <th style="width: 145px;">Tiket &amp; Tanggal</th>
                    <th>Judul &amp; Kategori Pengaduan</th>
                    <th style="width: 185px;">Pelapor &amp; Dusun</th>
                    <th style="width: 175px;">Status &amp; Disposisi</th>
                    <th style="width: 175px; text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarPengaduan)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 32px 16px; color: var(--warna-redup);">
                            Belum ada laporan pengaduan warga yang masuk sesuai filter yang dipilih.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarPengaduan as $i => $row): ?>
                        <?php
                        $stKode    = (string) ($row['status'] ?? 'menunggu');
                        $infoSt    = $statusMap[$stKode] ?? ['nama' => 'Menunggu Verifikasi', 'badge' => 'lencana-kuning'];
                        $tglMasuk  = ! empty($row['created_at']) ? date('d/m/Y', strtotime((string) $row['created_at'])) : '-';
                        $jamMasuk  = ! empty($row['created_at']) ? date('H:i', strtotime((string) $row['created_at'])) : '';
                        $isAnonim  = (int) ($row['anonim'] ?? 0) === 1;
                        ?>
                        <tr style="<?= $stKode === 'menunggu' ? 'background: #fffbeb;' : '' ?>">
                            <td><?= $i + 1 ?></td>
                            <td>
                                <div style="font-weight: 700; font-size: 12.5px; color: var(--warna-utama-gelap);">
                                    #<?= esc($row['nomor_tiket']) ?>
                                </div>
                                <div style="font-size: 11.5px; color: var(--warna-redup); margin-top: 2px;">
                                    <?= esc($tglMasuk) ?> <?= $jamMasuk !== '' ? '&bull; ' . esc($jamMasuk) : '' ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: var(--warna-teks); line-height: 1.35;">
                                    <?= esc($row['judul']) ?>
                                </div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    <?= esc(mb_strimwidth((string) $row['isi_pengaduan'], 0, 105, '...', 'UTF-8')) ?>
                                </div>
                                <div style="margin-top: 4px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                    <span class="lencana lencana-abu"><?= esc($row['kategori']) ?></span>
                                    <?php if (! empty($row['lampiran_bukti'])): ?>
                                        <span class="lencana lencana-biru">Ada Bukti</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: var(--warna-teks);">
                                    <?= esc($row['nama_pelapor']) ?>
                                    <?php if ($isAnonim): ?>
                                        <span class="lencana lencana-abu" style="font-size: 10px;">Anonim Publik</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (! empty($row['dusun'])): ?>
                                    <div style="font-size: 11.5px; color: var(--warna-redup); margin-top: 2px;">
                                        Dusun: <?= esc($row['dusun']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (! empty($row['no_hp_pelapor'])): ?>
                                    <div style="font-size: 11.5px; color: #0f766e; margin-top: 2px;">
                                        HP/WA: <?= esc($row['no_hp_pelapor']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="lencana <?= esc($infoSt['badge']) ?>">
                                    <?= esc($infoSt['nama']) ?>
                                </span>
                                <?php if (! empty($row['disposisi_ke'])): ?>
                                    <div style="font-size: 11.5px; color: var(--warna-teks-sekunder); margin-top: 4px;">
                                        Disposisi: <strong><?= esc($row['disposisi_ke']) ?></strong>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div class="grup-tombol" style="justify-content: flex-end;">
                                    <a href="<?= site_url('admin/pengaduan/detail/' . (int) $row['id']) ?>" class="tombol tombol-utama tombol-kecil">
                                        Periksa &amp; Tanggapi
                                    </a>
                                    <?php if (! empty($bolehHapus)): ?>
                                        <form
                                            method="post"
                                            action="<?= site_url('admin/pengaduan/hapus/' . (int) $row['id']) ?>"
                                            style="display: inline;"
                                            data-judul="Hapus Pengaduan Warga"
                                            data-konfirmasi="Hapus permanen laporan tiket #<?= esc($row['nomor_tiket']) ?> beserta seluruh lampirannya?"
                                            data-bahaya
                                        >
                                            <?= csrf_field() ?>
                                            <button type="submit" class="tombol tombol-bahaya tombol-kecil">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
