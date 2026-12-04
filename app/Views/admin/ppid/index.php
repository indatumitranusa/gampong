<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan = esc($sebutanDesa ?? 'Gampong');
$klasifikasiMap = is_array($klasifikasiList ?? null) ? $klasifikasiList : [];

if (! function_exists('formatUkuranBerkasPpid')) {
    function formatUkuranBerkasPpid(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $satuan  = ['B', 'KB', 'MB', 'GB'];
        $pangkat = min((int) floor(log($bytes, 1024)), count($satuan) - 1);
        return number_format($bytes / (1024 ** $pangkat), $pangkat > 0 ? 1 : 0, ',', '.') . ' ' . $satuan[$pangkat];
    }
}
?>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);"><?= esc($judul_halaman) ?></h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Pengelolaan Daftar Informasi Publik sesuai UU No. 14 Tahun 2008 &amp; PerKI No. 1 Tahun 2018 beserta rekam jejak perubahan peraturan
        </p>
    </div>
    <div class="grup-tombol">
        <?php if (! empty($bolehTambah)): ?>
            <a href="<?= site_url('admin/ppid/tambah') ?>" class="tombol tombol-utama">
                + Tambah Dokumen / Aturan PPID
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 18px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['total'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Daftar Informasi</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['berlaku'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Aturan / Dokumen Berlaku</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['diganti'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Arsip Aturan Diganti</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['total_unduh'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Unduhan Warga</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            </span>
        </div>
    </div>
</div>

<div class="kartu">
    <div class="kartu-header" style="gap: 12px; flex-wrap: wrap;">
        <div>
            <div class="kartu-judul">Daftar Informasi Publik &amp; Regulasi <?= $sebutan ?></div>
            <div class="kartu-sub">Aturan yang diperbarui dengan aturan baru otomatis berstatus diganti dan berkas lamanya tetap tersimpan sebagai rekam jejak</div>
        </div>

        <form method="get" action="<?= site_url('admin/ppid') ?>" autocomplete="off" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
            <select name="klasifikasi" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="semua" <?= $filterKlasifikasi === 'semua' ? 'selected' : '' ?>>Semua Klasifikasi KIP</option>
                <?php foreach ($klasifikasiMap as $kodeKlas => $metaKlas): ?>
                    <option value="<?= esc($kodeKlas) ?>" <?= $filterKlasifikasi === $kodeKlas ? 'selected' : '' ?>>
                        <?= esc($metaKlas['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="status_aturan" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="semua" <?= $filterStatusAturan === 'semua' ? 'selected' : '' ?>>Semua Status Aturan</option>
                <option value="berlaku" <?= $filterStatusAturan === 'berlaku' ? 'selected' : '' ?>>Berlaku</option>
                <option value="diganti" <?= $filterStatusAturan === 'diganti' ? 'selected' : '' ?>>Aturan Diganti</option>
                <option value="dicabut" <?= $filterStatusAturan === 'dicabut' ? 'selected' : '' ?>>Dicabut</option>
            </select>

            <select name="tahun" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="semua" <?= $filterTahun === 'semua' ? 'selected' : '' ?>>Semua Tahun</option>
                <?php foreach (($daftarTahun ?? []) as $thn): ?>
                    <option value="<?= (int) $thn ?>" <?= (string) $filterTahun === (string) $thn ? 'selected' : '' ?>>
                        Tahun <?= (int) $thn ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input
                type="text"
                name="q"
                value="<?= esc($kataKunci) ?>"
                placeholder="Cari nomor, judul, jenis..."
                class="form-kontrol"
                data-no-format
                autocomplete="off"
                style="width: auto; min-width: 195px; height: 38px;"
            >
            <button type="submit" class="tombol tombol-garis tombol-kecil" style="height: 38px; white-space: nowrap;">Filter</button>
            <?php if ($filterKlasifikasi !== 'semua' || $filterStatusAturan !== 'semua' || $filterTahun !== 'semua' || $kataKunci !== ''): ?>
                <a href="<?= site_url('admin/ppid') ?>" class="tombol tombol-netral tombol-kecil" style="height: 38px; white-space: nowrap;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 44px;">No</th>
                    <th>Nomor &amp; Judul Informasi / Regulasi</th>
                    <th style="width: 175px;">Klasifikasi &amp; Jenis</th>
                    <th style="width: 155px;">Berkas &amp; Kompresi</th>
                    <th style="width: 195px;">Status Aturan &amp; Rekam Jejak</th>
                    <th style="width: 185px; text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarPpid)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 32px 16px; color: var(--warna-redup);">
                            Belum ada dokumen informasi publik yang tercatat. Klik <strong>+ Tambah Dokumen / Aturan PPID</strong> untuk memulai.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarPpid as $i => $row): ?>
                        <?php
                        $kodeKlas    = (string) ($row['klasifikasi'] ?? 'setiap_saat');
                        $infoKlas    = $klasifikasiMap[$kodeKlas] ?? ['nama' => 'Informasi Setiap Saat', 'badge' => 'lencana-abu'];
                        $statusAtr   = (string) ($row['status_aturan'] ?? 'berlaku');
                        $adaFile     = ! empty($row['nama_file']) && is_file(FCPATH . 'uploads/ppid/' . basename((string) $row['nama_file']));
                        $ukuranAsli  = (int) ($row['ukuran_asli'] ?? 0);
                        $ukuranFile  = (int) ($row['ukuran_file'] ?? 0);
                        $hematPersen = ($ukuranAsli > 0 && $ukuranFile > 0 && $ukuranFile < $ukuranAsli)
                            ? (int) round((($ukuranAsli - $ukuranFile) / $ukuranAsli) * 100)
                            : 0;
                        $isPublik    = (int) ($row['tampil_publik'] ?? 0) === 1;
                        $tglPenetapanTampil = ! empty($row['tanggal_penetapan'])
                            ? date('d/m/Y', strtotime((string) $row['tanggal_penetapan']))
                            : '-';
                        $tglDigantiTampil = ! empty($row['tanggal_diganti'])
                            ? date('d/m/Y', strtotime((string) $row['tanggal_diganti']))
                            : '';
                        ?>
                        <tr style="<?= $statusAtr === 'diganti' ? 'background: #fffbeb;' : '' ?>">
                            <td><?= $i + 1 ?></td>
                            <td>
                                <div style="font-size: 12px; font-weight: 700; color: var(--warna-utama-gelap);">
                                    <?= esc($row['nomor_dokumen']) ?> &bull; Tgl. <?= esc($tglPenetapanTampil) ?>
                                </div>
                                <div style="font-weight: 700; color: var(--warna-teks); margin-top: 2px; line-height: 1.35;">
                                    <?= esc($row['judul']) ?>
                                </div>
                                <?php if (! empty($row['ringkasan'])): ?>
                                    <div style="font-size: 12px; color: var(--warna-redup); margin-top: 3px; line-height: 1.4;">
                                        <?= esc(mb_strimwidth((string) $row['ringkasan'], 0, 110, '...', 'UTF-8')) ?>
                                    </div>
                                <?php endif; ?>
                                <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">
                                    Penguasa Info: <strong><?= esc($row['pejabat_penguasa']) ?></strong>
                                    <?php if (! empty($row['waktu_tempat_pembuatan'])): ?>
                                        &bull; <?= esc($row['waktu_tempat_pembuatan']) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="lencana <?= esc($infoKlas['badge']) ?>">
                                    <?= esc($infoKlas['nama']) ?>
                                </span>
                                <div style="font-size: 12px; color: var(--warna-teks-sekunder); margin-top: 5px; font-weight: 600;">
                                    <?= esc($row['jenis_dokumen']) ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($adaFile): ?>
                                    <div style="display: flex; align-items: center; gap: 6px;">
                                        <span class="lencana lencana-abu" style="text-transform: uppercase;">
                                            <?= esc($row['ekstensi_file'] ?? 'FILE') ?>
                                        </span>
                                        <span style="font-size: 12.5px; font-weight: 700; color: var(--warna-teks);">
                                            <?= esc(formatUkuranBerkasPpid($ukuranFile)) ?>
                                        </span>
                                    </div>
                                    <?php if ($hematPersen > 0): ?>
                                        <div style="font-size: 11px; color: #0f766e; margin-top: 3px; font-weight: 600;">
                                            Terkompresi &bull; Hemat <?= $hematPersen ?>%
                                        </div>
                                    <?php endif; ?>
                                    <div style="font-size: 11px; color: var(--warna-redup); margin-top: 2px;">
                                        Diunduh <?= number_format((int) ($row['diunduh'] ?? 0), 0, ',', '.') ?>x
                                    </div>
                                <?php else: ?>
                                    <span style="font-size: 12px; color: var(--warna-redup);">
                                        <?= $kodeKlas === 'dikecualikan' ? 'Dikecualikan' : 'Belum ada berkas' ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($statusAtr === 'berlaku'): ?>
                                    <span class="lencana lencana-hijau">Berlaku</span>
                                <?php elseif ($statusAtr === 'diganti'): ?>
                                    <span class="lencana" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a;">
                                        Aturan Diganti dengan Aturan Baru
                                    </span>
                                <?php else: ?>
                                    <span class="lencana lencana-abu">Dicabut</span>
                                <?php endif; ?>

                                <?php if (! empty($row['diganti_oleh_id'])): ?>
                                    <div style="font-size: 11.5px; color: #b45309; margin-top: 5px; line-height: 1.35;">
                                        Digantikan oleh:
                                        <a href="<?= site_url('admin/ppid/ubah/' . (int) $row['diganti_oleh_id']) ?>" style="font-weight: 700; color: #92400e; text-decoration: underline;">
                                            <?= esc($row['nomor_aturan_baru'] ?? 'Aturan Baru') ?>
                                        </a>
                                        <?= $tglDigantiTampil !== '' ? ' pada ' . esc($tglDigantiTampil) : '' ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (! empty($row['menggantikan_id'])): ?>
                                    <div style="font-size: 11.5px; color: #0f766e; margin-top: 5px; line-height: 1.35;">
                                        Menggantikan:
                                        <a href="<?= site_url('admin/ppid/ubah/' . (int) $row['menggantikan_id']) ?>" style="font-weight: 700; color: #0f766e; text-decoration: underline;">
                                            <?= esc($row['nomor_aturan_lama'] ?? 'Aturan Lama') ?>
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <div style="margin-top: 5px;">
                                    <?php if (! empty($bolehUbah)): ?>
                                        <form method="post" action="<?= site_url('admin/ppid/toggle-publik/' . (int) $row['id']) ?>" style="display: inline;">
                                            <?= csrf_field() ?>
                                            <button type="submit" style="background: transparent; border: none; padding: 0; font-size: 11px; color: <?= $isPublik ? '#0f766e' : '#64748b' ?>; cursor: pointer; font-weight: 600;">
                                                <?= $isPublik ? '● Tayang di Portal' : '○ Internal Saja' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="font-size: 11px; color: var(--warna-redup);">
                                            <?= $isPublik ? 'Tayang di Portal' : 'Internal Saja' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div class="grup-tombol" style="justify-content: flex-end; flex-wrap: wrap;">
                                    <?php if ($adaFile): ?>
                                        <a href="<?= site_url('admin/ppid/unduh/' . (int) $row['id']) ?>" class="tombol tombol-garis tombol-kecil" title="Unduh berkas">
                                            Unduh
                                        </a>
                                    <?php endif; ?>

                                    <?php if (! empty($bolehUbah)): ?>
                                        <a href="<?= site_url('admin/ppid/ubah/' . (int) $row['id']) ?>" class="tombol tombol-garis tombol-kecil" title="Ubah metadata atau timpa berkas">
                                            Ubah
                                        </a>
                                        <?php if ($statusAtr === 'berlaku'): ?>
                                            <a href="<?= site_url('admin/ppid/ubah/' . (int) $row['id'] . '?mode=aturan_baru') ?>" class="tombol tombol-utama tombol-kecil" title="Terbitkan aturan baru pengganti aturan ini tanpa menghapus berkas lama">
                                                Ganti Aturan
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if (! empty($bolehHapus)): ?>
                                        <form
                                            method="post"
                                            action="<?= site_url('admin/ppid/hapus/' . (int) $row['id']) ?>"
                                            style="display: inline;"
                                            data-judul="Hapus Dokumen PPID"
                                            data-konfirmasi="Hapus permanen dokumen &quot;<?= esc($row['nomor_dokumen']) ?>&quot;?"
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
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
