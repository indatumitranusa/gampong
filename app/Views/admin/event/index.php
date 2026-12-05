<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$totalItem   = (int) ($statistik['total'] ?? 0);
$totalAktif  = (int) ($statistik['aktif'] ?? 0);
$totalBanner = (int) ($statistik['banner'] ?? 0);
$totalSelesai = (int) ($statistik['selesai'] ?? 0);
?>

<div class="kartu" style="margin-bottom: 18px;">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
        <div>
            <h2 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: #0f172a;">Event &amp; Banner Publik</h2>
            <p style="margin: 4px 0 0; font-size: 0.85rem; color: #64748b;">
                Kelola agenda kegiatan masyarakat serta spanduk promosi utama yang tayang di portal publik <?= esc(pengaturan_desa('sebutan_desa', 'Gampong') . ' ' . pengaturan_desa('nama_desa', '')) ?>.
            </p>
        </div>
        <?php if ($bolehKelola) : ?>
            <a href="<?= site_url('admin/event/tambah') ?>" class="tombol tombol-utama">
                <span data-ikon="tambah" class="ikon-kecil"></span>
                <span>Tambah Event / Banner</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Ringkasan Statistik -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; margin-bottom: 18px;">
    <div class="kartu" style="padding: 16px;">
        <div style="font-size: 0.78rem; font-weight: 600; color: #64748b; margin-bottom: 4px;">Total Publikasi</div>
        <div style="font-size: 1.45rem; font-weight: 700; color: #0f172a;"><?= number_format($totalItem, 0, ',', '.') ?></div>
    </div>
    <div class="kartu" style="padding: 16px;">
        <div style="font-size: 0.78rem; font-weight: 600; color: #64748b; margin-bottom: 4px;">Tayang Aktif</div>
        <div style="font-size: 1.45rem; font-weight: 700; color: #0f766e;"><?= number_format($totalAktif, 0, ',', '.') ?></div>
    </div>
    <div class="kartu" style="padding: 16px;">
        <div style="font-size: 0.78rem; font-weight: 600; color: #64748b; margin-bottom: 4px;">Slider Banner Utama</div>
        <div style="font-size: 1.45rem; font-weight: 700; color: #2563eb;"><?= number_format($totalBanner, 0, ',', '.') ?></div>
    </div>
    <div class="kartu" style="padding: 16px;">
        <div style="font-size: 0.78rem; font-weight: 600; color: #64748b; margin-bottom: 4px;">Agenda Selesai</div>
        <div style="font-size: 1.45rem; font-weight: 700; color: #475569;"><?= number_format($totalSelesai, 0, ',', '.') ?></div>
    </div>
</div>

<!-- Filter & Tabel Data -->
<div class="kartu">
    <form action="<?= site_url('admin/event') ?>" method="get" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 16px;">
        <div style="flex: 1 1 240px; min-width: 200px;">
            <input
                type="text"
                name="q"
                value="<?= esc($kataKunci) ?>"
                placeholder="Cari judul event, banner, atau lokasi..."
                class="form-kontrol"
                data-no-format
            >
        </div>
        <div style="min-width: 165px;">
            <select name="jenis" class="form-kontrol">
                <option value="">Semua Kategori</option>
                <option value="event" <?= $filterJenis === 'event' ? 'selected' : '' ?>>Event Kegiatan</option>
                <option value="banner" <?= $filterJenis === 'banner' ? 'selected' : '' ?>>Banner Publik</option>
            </select>
        </div>
        <div style="min-width: 155px;">
            <select name="status" class="form-kontrol">
                <option value="">Semua Status</option>
                <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="draft" <?= $filterStatus === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="selesai" <?= $filterStatus === 'selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>
        </div>
        <button type="submit" class="tombol tombol-utama">
            <span data-ikon="cari" class="ikon-kecil"></span>
            <span>Filter</span>
        </button>
        <?php if ($kataKunci !== '' || $filterJenis !== '' || $filterStatus !== '') : ?>
            <a href="<?= site_url('admin/event') ?>" class="tombol tombol-sekunder">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($daftarEvent)) : ?>
        <div style="padding: 42px 20px; text-align: center; border: 1px dashed #cbd5e1; border-radius: 10px; background: #f8fafc;">
            <div style="font-weight: 700; color: #1e293b; margin-bottom: 4px;">Belum ada data Event atau Banner Publik</div>
            <div style="font-size: 0.84rem; color: #64748b;">Klik tombol <strong>Tambah Event / Banner</strong> di kanan atas untuk menambahkan publikasi baru.</div>
        </div>
    <?php else : ?>
        <div class="tabel-pembungkus">
            <table class="tabel-data">
                <thead>
                    <tr>
                        <th style="width: 56px;">Urut</th>
                        <th style="width: 112px;">Gambar</th>
                        <th>Judul &amp; Detail</th>
                        <th style="width: 145px;">Kategori</th>
                        <th style="width: 175px;">Jadwal</th>
                        <th style="width: 105px;">Status</th>
                        <?php if ($bolehKelola) : ?>
                            <th style="width: 215px; text-align: right;">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftarEvent as $row) : ?>
                        <?php
                        $namaGambar = basename((string) ($row['gambar'] ?? ''));
                        $adaGambar  = $namaGambar !== '' && is_file(FCPATH . 'uploads/event/' . $namaGambar);
                        $tglMulai   = ! empty($row['tanggal_mulai']) ? date('d/m/Y', strtotime($row['tanggal_mulai'])) : '';
                        $tglSelesai = ! empty($row['tanggal_selesai']) ? date('d/m/Y', strtotime($row['tanggal_selesai'])) : '';
                        ?>
                        <tr>
                            <td><strong>#<?= (int) $row['urutan'] ?></strong></td>
                            <td>
                                <?php if ($adaGambar) : ?>
                                    <img
                                        src="<?= base_url('uploads/event/' . $namaGambar) ?>"
                                        alt="<?= esc($row['judul']) ?>"
                                        style="width: 96px; height: 54px; object-fit: cover; border-radius: 8px; border: 1px solid #e2e8f0; display: block; background: #f8fafc;"
                                    >
                                <?php else : ?>
                                    <div style="width: 96px; height: 54px; border-radius: 8px; border: 1px dashed #cbd5e1; background: #f8fafc; color: #94a3b8; font-size: 0.72rem; display: flex; align-items: center; justify-content: center; text-align: center;">
                                        Tidak ada
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0f172a; margin-bottom: 3px; line-height: 1.35;">
                                    <?= esc($row['judul']) ?>
                                </div>
                                <?php if (! empty($row['lokasi'])) : ?>
                                    <div style="font-size: 0.79rem; color: #475569;">Lokasi: <?= esc($row['lokasi']) ?></div>
                                <?php endif; ?>
                                <?php if (! empty($row['ringkasan'])) : ?>
                                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">
                                        <?= esc(mb_strimwidth((string) $row['ringkasan'], 0, 95, '...')) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['jenis'] === 'banner') : ?>
                                    <span class="badge badge-info">Banner Publik</span>
                                <?php else : ?>
                                    <span class="badge badge-utama">Event Kegiatan</span>
                                <?php endif; ?>

                                <?php if ((int) ($row['tampil_banner_utama'] ?? 0) === 1) : ?>
                                    <div style="margin-top: 4px;">
                                        <span class="badge badge-sukses">Banner Utama</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($tglMulai !== '') : ?>
                                    <div style="font-weight: 600; color: #0f172a; font-size: 0.83rem;">
                                        <?= esc($tglMulai) ?>
                                        <?php if ($tglSelesai !== '' && $tglSelesai !== $tglMulai) : ?>
                                            &ndash; <?= esc($tglSelesai) ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (! empty($row['waktu_mulai'])) : ?>
                                        <div style="font-size: 0.77rem; color: #64748b; margin-top: 2px;">
                                            Pukul <?= esc(substr((string) $row['waktu_mulai'], 0, 5)) ?>
                                            <?= ! empty($row['waktu_selesai']) ? ' - ' . esc(substr((string) $row['waktu_selesai'], 0, 5)) : '' ?> WIB
                                        </div>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <span style="font-size: 0.79rem; color: #64748b;">Tanpa jadwal khusus</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['status'] === 'aktif') : ?>
                                    <span class="badge badge-sukses">Aktif</span>
                                <?php elseif ($row['status'] === 'selesai') : ?>
                                    <span class="badge badge-sekunder">Selesai</span>
                                <?php else : ?>
                                    <span class="badge badge-peringatan">Draft</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($bolehKelola) : ?>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                        <form action="<?= site_url('admin/event/status/' . (int) $row['id']) ?>" method="post" style="margin: 0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="<?= $row['status'] === 'aktif' ? 'draft' : 'aktif' ?>">
                                            <button type="submit" class="tombol tombol-kecil tombol-sekunder" title="Ubah status tayang">
                                                <?= $row['status'] === 'aktif' ? 'Nonaktifkan' : 'Tayangkan' ?>
                                            </button>
                                        </form>

                                        <a href="<?= site_url('admin/event/ubah/' . (int) $row['id']) ?>" class="tombol tombol-kecil tombol-sekunder">
                                            Ubah
                                        </a>

                                        <form
                                            action="<?= site_url('admin/event/hapus/' . (int) $row['id']) ?>"
                                            method="post"
                                            style="margin: 0;"
                                            data-bahaya
                                            data-judul="Hapus Event / Banner"
                                            data-konfirmasi="Apakah Anda yakin ingin menghapus publikasi ini secara permanen beserta file gambarnya?"
                                            data-konfirmasi-detail="<?= esc($row['judul']) ?>"
                                        >
                                            <?= csrf_field() ?>
                                            <button type="submit" class="tombol tombol-kecil tombol-bahaya">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top: 14px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; font-size: 0.82rem; color: #64748b;">
            <div>Menampilkan <?= count($daftarEvent) ?> publikasi</div>
            <div><?= $pager->links('event', 'default_full') ?></div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
