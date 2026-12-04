<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan = esc($sebutanDesa ?? 'Gampong');
?>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);"><?= esc($judul_halaman) ?></h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Publikasi artikel, pengumuman resmi, dokumentasi kegiatan, serta banner promosi dan informasi <?= $sebutan ?>
        </p>
    </div>
    <div class="grup-tombol">
        <?php if (! empty($bolehTambah)): ?>
            <a href="<?= site_url('admin/berita/tambah') ?>" class="tombol tombol-utama">
                + Tulis Berita Baru
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 18px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['total'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Artikel Berita</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['terbit'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Status Terbit</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['headline'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Berita Headline</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['total_dibaca'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Tayangan Dibaca</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </span>
        </div>
    </div>
</div>

<div class="kartu">
    <div class="kartu-header" style="gap: 12px; flex-wrap: wrap;">
        <div>
            <div class="kartu-judul">Daftar Publikasi Berita &amp; Informasi</div>
            <div class="kartu-sub">Kelola artikel, banner sponsor/iklan terpasang, status tayang, dan berita unggulan</div>
        </div>

        <form method="get" action="<?= site_url('admin/berita') ?>" autocomplete="off" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
            <select name="kategori" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="semua" <?= $filterKategori === 'semua' ? 'selected' : '' ?>>Semua Kategori</option>
                <?php foreach (($daftarKategori ?? []) as $kat): ?>
                    <option value="<?= esc($kat) ?>" <?= $filterKategori === $kat ? 'selected' : '' ?>><?= esc($kat) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="status" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="terbit" <?= $filterStatus === 'terbit' ? 'selected' : '' ?>>Terbit</option>
                <option value="draft" <?= $filterStatus === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="arsip" <?= $filterStatus === 'arsip' ? 'selected' : '' ?>>Arsip</option>
            </select>

            <input
                type="text"
                name="q"
                value="<?= esc($kataKunci) ?>"
                placeholder="Cari judul, penulis, tag..."
                class="form-kontrol"
                data-no-format
                autocomplete="off"
                style="width: auto; min-width: 210px; height: 38px;"
            >
            <button type="submit" class="tombol tombol-garis tombol-kecil" style="height: 38px; white-space: nowrap;">Filter</button>
            <?php if ($filterStatus !== 'semua' || $filterKategori !== 'semua' || $kataKunci !== ''): ?>
                <a href="<?= site_url('admin/berita') ?>" class="tombol tombol-netral tombol-kecil" style="height: 38px; white-space: nowrap;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 44px;">No</th>
                    <th style="width: 96px;">Sampul</th>
                    <th>Judul Berita &amp; Ringkasan</th>
                    <th style="width: 155px;">Kategori &amp; Banner</th>
                    <th style="width: 145px;">Penulis &amp; Tayang</th>
                    <th style="width: 110px;">Status</th>
                    <?php if (! empty($bolehUbah) || ! empty($bolehHapus)): ?>
                        <th style="width: 165px; text-align: right;">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarBerita)): ?>
                    <tr>
                        <td colspan="<?= (! empty($bolehUbah) || ! empty($bolehHapus)) ? 7 : 6 ?>" style="text-align: center; padding: 32px 16px; color: var(--warna-redup);">
                            Belum ada berita yang diterbitkan. Klik tombol <strong>+ Tulis Berita Baru</strong> untuk mulai membuat artikel.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarBerita as $i => $br): ?>
                        <?php
                        $fileSampul = basename(trim((string) ($br['gambar_utama'] ?? '')));
                        $adaSampul  = $fileSampul !== '' && is_file(FCPATH . 'uploads/berita/' . $fileSampul);
                        $urlSampul  = $adaSampul ? base_url('uploads/berita/' . $fileSampul) : '';

                        $statusBr   = (string) ($br['status'] ?? 'draft');
                        $isHeadline = (int) ($br['unggulan'] ?? 0) === 1;
                        $adaBanner  = ! empty($br['banner_atas']) || ! empty($br['banner_bawah']);
                        $tglTampil  = ! empty($br['tanggal_terbit'])
                            ? date('d/m/Y H:i', strtotime((string) $br['tanggal_terbit']))
                            : '-';
                        ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <?php if ($adaSampul): ?>
                                    <img
                                        src="<?= esc($urlSampul) ?>"
                                        alt="Sampul"
                                        style="width: 82px; height: 50px; object-fit: cover; border-radius: 7px; border: 1px solid #e2e8f0; display: block;"
                                    >
                                <?php else: ?>
                                    <div style="width: 82px; height: 50px; border-radius: 7px; background: #f1f5f9; border: 1px dashed #cbd5e1; display: flex; align-items: center; justify-content: center; font-size: 10.5px; color: #64748b;">
                                        Tanpa Foto
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: var(--warna-teks); line-height: 1.35;">
                                    <?= esc($br['judul']) ?>
                                    <?php if ($isHeadline): ?>
                                        <span class="lencana lencana-hijau" style="margin-left: 4px;">Headline</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 3px; line-height: 1.4;">
                                    <?= esc(mb_strimwidth((string) ($br['ringkasan'] ?? ''), 0, 115, '...', 'UTF-8')) ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 12.5px; font-weight: 600; color: var(--warna-teks-sekunder);">
                                    <?= esc($br['kategori'] ?? 'Berita Gampong') ?>
                                </div>
                                <div style="margin-top: 4px; display: flex; gap: 4px; flex-wrap: wrap;">
                                    <?php if ($adaBanner): ?>
                                        <span class="lencana lencana-hijau" style="font-size: 10.5px;">Banner/Iklan</span>
                                    <?php endif; ?>
                                    <span style="font-size: 11.5px; color: var(--warna-redup);">
                                        <?= number_format((int) ($br['dibaca'] ?? 0), 0, ',', '.') ?>x dibaca
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 12.5px; font-weight: 600; color: var(--warna-teks);">
                                    <?= esc($br['penulis'] ?? 'Admin') ?>
                                </div>
                                <div style="font-size: 11.5px; color: var(--warna-redup); margin-top: 2px;">
                                    <?= esc($tglTampil) ?>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 4px; align-items: flex-start;">
                                    <?php if (! empty($bolehUbah)): ?>
                                        <form method="post" action="<?= site_url('admin/berita/toggle-status/' . (int) $br['id']) ?>" style="display: inline;">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="lencana <?= $statusBr === 'terbit' ? 'lencana-hijau' : 'lencana-abu' ?>" style="border: none; cursor: pointer;" title="Klik untuk ubah status">
                                                <?= $statusBr === 'terbit' ? 'Terbit' : ($statusBr === 'arsip' ? 'Arsip' : 'Draft') ?>
                                            </button>
                                        </form>
                                        <form method="post" action="<?= site_url('admin/berita/toggle-unggulan/' . (int) $br['id']) ?>" style="display: inline;">
                                            <?= csrf_field() ?>
                                            <button type="submit" style="background: transparent; border: none; padding: 0; font-size: 11px; color: <?= $isHeadline ? '#0f766e' : '#64748b' ?>; cursor: pointer; font-weight: 600;">
                                                <?= $isHeadline ? '★ Utama' : '☆ Jadikan Utama' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="lencana <?= $statusBr === 'terbit' ? 'lencana-hijau' : 'lencana-abu' ?>">
                                            <?= ucfirst(esc($statusBr)) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <?php if (! empty($bolehUbah) || ! empty($bolehHapus)): ?>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div class="grup-tombol" style="justify-content: flex-end;">
                                        <?php if (! empty($bolehUbah)): ?>
                                            <a href="<?= site_url('admin/berita/ubah/' . (int) $br['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                                Ubah
                                            </a>
                                        <?php endif; ?>
                                        <?php if (! empty($bolehHapus)): ?>
                                            <form
                                                method="post"
                                                action="<?= site_url('admin/berita/hapus/' . (int) $br['id']) ?>"
                                                style="display: inline;"
                                                data-judul="Hapus Berita"
                                                data-konfirmasi="Hapus permanen berita &quot;<?= esc($br['judul']) ?>&quot; beserta gambar lampirannya?"
                                                data-bahaya
                                            >
                                                <?= csrf_field() ?>
                                                <button type="submit" class="tombol tombol-bahaya tombol-kecil">
                                                    Hapus
                                                </button>
                                            </form>
                                        <?php endif; ?>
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
