<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$perPageAktif   = (int) ($perPage ?? 30);
$pilihanPerPage = $pilihanLimit ?? [10, 30, 100, 500];

$halamanAktif = isset($pager) ? max(1, (int) $pager->getCurrentPage('mutasi')) : 1;
$totalHalaman = isset($pager) ? max(1, (int) $pager->getPageCount('mutasi')) : 1;
$totalData    = isset($pager) ? (int) $pager->getTotal('mutasi') : count($daftarMutasi);
$mulaiDari    = $totalData > 0 ? (($halamanAktif - 1) * $perPageAktif) + 1 : 0;
$sampaiDengan = min($halamanAktif * $perPageAktif, $totalData);

$filterQ         = (string) ($filter['q'] ?? '');
$filterDusun     = (string) ($filter['dusun'] ?? '');
$filterJenis     = (string) ($filter['jenis_mutasi'] ?? '');
$filterTglDari   = (string) ($filter['tgl_dari'] ?? '');
$filterTglSampai = (string) ($filter['tgl_sampai'] ?? '');

$jumlahFilterAktif = 0;
if ($filterQ !== '') $jumlahFilterAktif++;
if (empty($terkunciDusun) && $filterDusun !== '') $jumlahFilterAktif++;
if ($filterJenis !== '') $jumlahFilterAktif++;
if ($filterTglDari !== '' || $filterTglSampai !== '') $jumlahFilterAktif++;

$parameterFilter = array_filter([
    'q'            => $filterQ,
    'dusun'        => $filterDusun,
    'jenis_mutasi' => $filterJenis,
    'tgl_dari'     => $filterTglDari,
    'tgl_sampai'   => $filterTglSampai,
], static fn ($v) => $v !== '' && $v !== null);

$queryEkspor    = http_build_query($parameterFilter);
$urlEksporExcel = site_url('admin/kependudukan/mutasi/ekspor-excel') . ($queryEkspor !== '' ? '?' . $queryEkspor : '');
$urlCetakMutasi = site_url('admin/kependudukan/mutasi/cetak') . ($queryEkspor !== '' ? '?' . $queryEkspor : '');

$buatUrlHalamanMutasi = static function (int $halaman, ?int $limitBaru = null) use ($parameterFilter, $perPageAktif): string {
    $params = array_merge($parameterFilter, [
        'per_page'    => $limitBaru ?? $perPageAktif,
        'page_mutasi' => $halaman,
    ]);

    return site_url('admin/kependudukan/mutasi') . '?' . http_build_query($params);
};

$tahunStat = esc($statistik['tahun'] ?? date('Y'));
?>

<!-- Ringkasan Statistik Peristiwa Mutasi Tahun Berjalan -->
<div class="grid-4" style="margin-bottom: 20px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($statistik['lahir'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Kelahiran Tahun <?= $tahunStat ?></div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="akun-warga"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($statistik['datang'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Penduduk Datang <?= $tahunStat ?></div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="penduduk"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($statistik['pindah'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Penduduk Pindah <?= $tahunStat ?></div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="peringatan"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($statistik['mati'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Meninggal Dunia <?= $tahunStat ?></div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="tutup"></span></div>
    </div>
</div>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Buku Mutasi Penduduk</div>
            <div class="kartu-sub">Pencatatan peristiwa kelahiran, kedatangan, kepindahan, dan kematian yang tersinkronisasi dengan Buku Induk Penduduk</div>
        </div>
        <div class="grup-tombol">
            <a id="btnExportExcelMutasi" href="<?= esc($urlEksporExcel) ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="surat" class="ikon-kecil"></span>
                <span id="teksExportExcelMutasi"><?= $jumlahFilterAktif > 0 ? 'Export Excel (Hasil Filter)' : 'Export Excel (Semua Data)' ?></span>
            </a>
            <a id="btnCetakMutasi" href="<?= esc($urlCetakMutasi) ?>" target="_blank" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="cetak" class="ikon-kecil"></span>
                <span>Cetak Buku Mutasi</span>
            </a>
            <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="penduduk" class="ikon-kecil"></span>
                <span>Buku Induk Penduduk</span>
            </a>
            <?php if (punya_akses('mutasi', 'tambah') || punya_akses('penduduk', 'tambah')) : ?>
                <a href="<?= site_url('admin/kependudukan/mutasi/tambah') ?>" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="centang" class="ikon-kecil"></span>
                    <span>Catat Mutasi Baru</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Panel Penyaringan Lipat -->
    <div style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); margin-bottom: 18px; overflow: hidden;">
        <div
            id="headerToggleFilterMutasi"
            role="button"
            tabindex="0"
            aria-expanded="false"
            aria-controls="isiPanelFilterMutasi"
            style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 14px; cursor: pointer; user-select: none;"
        >
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span data-ikon="sistem" class="ikon-kecil" style="color: var(--warna-utama);"></span>
                <span style="font-weight: 700; font-size: 13.5px; color: var(--warna-teks);">Pencarian &amp; Filter Data Mutasi</span>
                <span id="badgeFilterAktifMutasi" class="lencana lencana-hijau" style="<?= $jumlahFilterAktif > 0 ? '' : 'display:none;' ?>">
                    <?= $jumlahFilterAktif ?> Filter Aktif
                </span>
            </div>

            <div style="display: flex; align-items: center; gap: 8px;">
                <button
                    type="button"
                    id="btnToggleFilterMutasi"
                    class="tombol tombol-garis tombol-kecil"
                    style="min-height: 30px; padding: 4px 10px; font-size: 12px;"
                >
                    <span id="labelToggleFilterMutasi">Buka Filter</span>
                    <span id="ikonToggleFilterMutasi" data-ikon="chevron-bawah" class="ikon-kecil" style="transition: transform 0.2s ease;"></span>
                </button>
            </div>
        </div>

        <form
            id="isiPanelFilterMutasi"
            method="get"
            action="<?= site_url('admin/kependudukan/mutasi') ?>"
            autocomplete="off"
            style="display: none; padding: 14px; border-top: 1px solid var(--warna-batas); background: #ffffff;"
        >
            <input type="hidden" name="per_page" value="<?= $perPageAktif ?>">
            <?php if (! empty($terkunciDusun)) : ?>
                <input type="hidden" name="dusun" value="<?= (int) $terkunciDusun ?>">
            <?php endif; ?>

            <div class="grid-3" style="margin-bottom: 12px;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label" for="inputCariLiveMutasi" style="font-size: 12px;">Kata Kunci Pencarian</label>
                        <span id="statusCariLiveMutasi" style="font-size: 11px; color: var(--warna-utama); font-weight: 600;"></span>
                    </div>
                    <input
                        type="text"
                        id="inputCariLiveMutasi"
                        name="q"
                        class="form-kontrol input-bebas"
                        autocomplete="off"
                        placeholder="NIK, No. KK, Nama, No. Surat, Asal/Tujuan..."
                        value="<?= esc($filterQ) ?>"
                    >
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Wilayah Dusun</label>
                    <select name="dusun" class="form-kontrol" <?= ! empty($terkunciDusun) ? 'disabled' : '' ?>>
                        <option value="">Semua Wilayah Dusun</option>
                        <?php foreach ($daftarDusun as $dusun) : ?>
                            <option value="<?= $dusun['id'] ?>" <?= (int) $filterDusun === (int) $dusun['id'] ? 'selected' : '' ?>>
                                <?= esc($dusun['nama_dusun']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Jenis Peristiwa Mutasi</label>
                    <select name="jenis_mutasi" class="form-kontrol">
                        <option value="">Semua Jenis Mutasi</option>
                        <option value="LAHIR" <?= $filterJenis === 'LAHIR' ? 'selected' : '' ?>>Kelahiran (Lahir)</option>
                        <option value="DATANG" <?= $filterJenis === 'DATANG' ? 'selected' : '' ?>>Kedatangan (Datang)</option>
                        <option value="PINDAH" <?= $filterJenis === 'PINDAH' ? 'selected' : '' ?>>Kepindahan (Pindah)</option>
                        <option value="MATI" <?= $filterJenis === 'MATI' ? 'selected' : '' ?>>Kematian (Meninggal)</option>
                        <option value="HILANG" <?= $filterJenis === 'HILANG' ? 'selected' : '' ?>>Hilang</option>
                    </select>
                </div>
            </div>

            <div class="grid-3" style="margin-bottom: 14px;">
                <div>
                    <label class="form-label" style="font-size: 12px;">Tanggal Peristiwa Dari</label>
                    <input type="date" name="tgl_dari" class="form-kontrol" value="<?= esc($filterTglDari) ?>">
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Tanggal Peristiwa Sampai</label>
                    <input type="date" name="tgl_sampai" class="form-kontrol" value="<?= esc($filterTglSampai) ?>">
                </div>

                <div style="display: flex; align-items: flex-end; justify-content: flex-end; gap: 8px;">
                    <a href="<?= site_url('admin/kependudukan/mutasi') ?>" class="tombol tombol-garis tombol-kecil">Reset Filter</a>
                    <button type="submit" class="tombol tombol-utama tombol-kecil">Terapkan Filter</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Kontrol Jumlah Baris Per Halaman -->
    <div class="flex-antara" style="margin-bottom: 12px;">
        <div id="infoJumlahMutasi" style="font-size: 13px; color: var(--warna-redup);">
            Menampilkan <strong><?= number_format($mulaiDari, 0, ',', '.') ?></strong> - <strong><?= number_format($sampaiDengan, 0, ',', '.') ?></strong> dari <strong><?= number_format($totalData, 0, ',', '.') ?></strong> catatan mutasi
        </div>
        <div id="kontrolLimitMutasi" style="display: flex; align-items: center; gap: 8px;">
            <span style="font-size: 13px; color: var(--warna-teks-sekunder);">Tampilkan:</span>
            <?php foreach ($pilihanPerPage as $jml) : ?>
                <a
                    href="<?= esc($buatUrlHalamanMutasi(1, $jml)) ?>"
                    class="tombol tombol-kecil <?= $perPageAktif === (int) $jml ? 'tombol-utama' : 'tombol-garis' ?>"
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
                    <th style="width: 44px;">No</th>
                    <th>Tanggal</th>
                    <th>Peristiwa</th>
                    <th>NIK &amp; Nomor KK</th>
                    <th>Nama Lengkap</th>
                    <th>L/P</th>
                    <th>Wilayah Dusun</th>
                    <th>Nomor Surat &amp; Asal/Tujuan</th>
                    <th>Keterangan</th>
                    <th style="width: 110px; text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody id="tbodyMutasi">
                <?php if (empty($daftarMutasi)) : ?>
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 28px; color: var(--warna-redup);">
                            Belum ada catatan peristiwa mutasi penduduk yang sesuai kriteria.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($daftarMutasi as $idx => $m) : ?>
                        <?php
                        $jenisUpper = strtoupper((string) ($m['jenis_mutasi'] ?? ''));
                        $kelasJenis = match ($jenisUpper) {
                            'LAHIR'  => 'lencana-hijau',
                            'DATANG' => 'lencana-biru',
                            'PINDAH' => 'lencana-kuning',
                            'MATI'   => 'lencana-merah',
                            default  => 'lencana-abu',
                        };
                        $tglMutasi = ! empty($m['tanggal_mutasi']) ? date('d/m/Y', strtotime($m['tanggal_mutasi'])) : '-';
                        $bolehPulihkan = punya_akses('mutasi', 'ubah') || punya_akses('mutasi', 'hapus') || punya_akses('penduduk', 'ubah');
                        $teksKonfirmasi = in_array($jenisUpper, ['MATI', 'PINDAH', 'HILANG'], true)
                            ? 'Pulihkan data ' . $m['nama_lengkap'] . ' (NIK: ' . $m['nik'] . ') kembali menjadi penduduk aktif dan kembalikan susunan keluarganya seperti semula?'
                            : 'Batalkan pencatatan mutasi masuk (' . $jenisUpper . ') atas nama ' . $m['nama_lengkap'] . '?';
                        ?>
                        <tr>
                            <td><?= $mulaiDari + $idx ?></td>
                            <td style="white-space: nowrap; font-weight: 600;"><?= esc($tglMutasi) ?></td>
                            <td>
                                <span class="lencana <?= $kelasJenis ?>"><?= esc($jenisUpper) ?></span>
                            </td>
                            <td>
                                <div style="font-weight: 700;"><?= esc($m['nik']) ?></div>
                                <a href="<?= site_url('admin/kependudukan/kk/' . $m['nomor_kk']) ?>" style="font-size: 12px;">
                                    KK: <?= esc($m['nomor_kk']) ?>
                                </a>
                            </td>
                            <td style="font-weight: 600;"><?= esc($m['nama_lengkap']) ?></td>
                            <td><?= mb_strtoupper((string) $m['jenis_kelamin'], 'UTF-8') === 'LAKI-LAKI' ? 'L' : 'P' ?></td>
                            <td><?= esc($m['nama_dusun'] ?? '-') ?></td>
                            <td>
                                <?php if (! empty($m['nomor_surat'])) : ?>
                                    <div style="font-size: 12px; font-weight: 600;">No: <?= esc($m['nomor_surat']) ?></div>
                                <?php endif; ?>
                                <div style="font-size: 12px; color: var(--warna-redup);">
                                    <?= esc(! empty($m['daerah_asal_tujuan']) ? $m['daerah_asal_tujuan'] : '-') ?>
                                </div>
                            </td>
                            <td style="font-size: 12.5px;"><?= esc(! empty($m['alasan_keterangan']) ? $m['alasan_keterangan'] : '-') ?></td>
                            <td style="text-align: center; white-space: nowrap;">
                                <?php if ($bolehPulihkan) : ?>
                                    <form
                                        action="<?= site_url('admin/kependudukan/mutasi/pulihkan/' . (int) $m['id']) ?>"
                                        method="post"
                                        style="display: inline;"
                                        data-judul="Pulihkan Data Penduduk"
                                        data-konfirmasi="<?= esc($teksKonfirmasi) ?>"
                                    >
                                        <?= csrf_field() ?>
                                        <button type="submit" class="tombol tombol-garis tombol-kecil" style="color: var(--warna-utama); border-color: var(--warna-utama);">
                                            <span data-ikon="centang" class="ikon-kecil"></span>
                                            <span>Pulihkan</span>
                                        </button>
                                    </form>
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

    <!-- Navigasi Previous / Next -->
    <div id="paginasiMutasi">
        <?php if ($totalHalaman > 1) : ?>
            <div class="flex-antara" style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--warna-batas);">
                <div style="font-size: 13px; color: var(--warna-redup);">
                    Halaman <strong><?= $halamanAktif ?></strong> dari <strong><?= $totalHalaman ?></strong>
                </div>
                <div class="grup-tombol">
                    <?php if ($halamanAktif > 1) : ?>
                        <a href="<?= esc($buatUrlHalamanMutasi($halamanAktif - 1)) ?>" class="tombol tombol-garis tombol-kecil">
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
                        <a href="<?= esc($buatUrlHalamanMutasi($halamanAktif + 1)) ?>" class="tombol tombol-utama tombol-kecil">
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
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const headerFilter   = document.getElementById('headerToggleFilterMutasi');
    const panelFilter    = document.getElementById('isiPanelFilterMutasi');
    const labelToggle    = document.getElementById('labelToggleFilterMutasi');
    const ikonToggle     = document.getElementById('ikonToggleFilterMutasi');
    const inputCariLive  = document.getElementById('inputCariLiveMutasi');
    const statusCariLive = document.getElementById('statusCariLiveMutasi');

    if (!headerFilter || !panelFilter) return;

    function ubahStatusFilter() {
        const sedangTerbuka = panelFilter.style.display !== 'none';
        const akanBuka      = !sedangTerbuka;

        panelFilter.style.display = akanBuka ? 'block' : 'none';
        headerFilter.setAttribute('aria-expanded', akanBuka ? 'true' : 'false');
        if (labelToggle) labelToggle.textContent = akanBuka ? 'Tutup Filter' : 'Buka Filter';
        if (ikonToggle) ikonToggle.style.transform = akanBuka ? 'rotate(180deg)' : 'rotate(0deg)';
    }

    headerFilter.addEventListener('click', ubahStatusFilter);
    headerFilter.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            ubahStatusFilter();
        }
    });

    // Pencarian Langsung
    let timerCari       = null;
    let pengontrolFetch = null;

    function jalankanPencarianLangsung() {
        if (pengontrolFetch) {
            pengontrolFetch.abort();
        }
        pengontrolFetch = new AbortController();

        const formData = new FormData(panelFilter);
        const params   = new URLSearchParams();

        formData.forEach(function (val, key) {
            const nilai = String(val).trim();
            if (nilai !== '') {
                params.set(key, nilai);
            }
        });

        const urlTujuan = panelFilter.getAttribute('action') + (params.toString() !== '' ? '?' + params.toString() : '');
        if (statusCariLive) statusCariLive.textContent = 'Mencari...';

        fetch(urlTujuan, {
            signal: pengontrolFetch.signal,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.text(); })
        .then(function (html) {
            const parser = new DOMParser();
            const doc    = parser.parseFromString(html, 'text/html');

            ['tbodyMutasi', 'infoJumlahMutasi', 'kontrolLimitMutasi', 'paginasiMutasi'].forEach(function (idEl) {
                const asal   = doc.getElementById(idEl);
                const target = document.getElementById(idEl);
                if (asal && target) {
                    target.innerHTML = asal.innerHTML;
                }
            });

            const exportBaru = doc.getElementById('btnExportExcelMutasi');
            const exportLama = document.getElementById('btnExportExcelMutasi');
            if (exportBaru && exportLama) {
                exportLama.setAttribute('href', exportBaru.getAttribute('href'));
                const teksBaru = doc.getElementById('teksExportExcelMutasi');
                const teksLama = document.getElementById('teksExportExcelMutasi');
                if (teksBaru && teksLama) teksLama.textContent = teksBaru.textContent;
            }

            const cetakBaru = doc.getElementById('btnCetakMutasi');
            const cetakLama = document.getElementById('btnCetakMutasi');
            if (cetakBaru && cetakLama) {
                cetakLama.setAttribute('href', cetakBaru.getAttribute('href'));
            }

            const badgeBaru = doc.getElementById('badgeFilterAktifMutasi');
            const badgeLama = document.getElementById('badgeFilterAktifMutasi');
            if (badgeBaru && badgeLama) {
                badgeLama.style.display = badgeBaru.style.display;
                badgeLama.textContent   = badgeBaru.textContent;
            }

            window.history.replaceState(null, '', urlTujuan);
            if (statusCariLive) statusCariLive.textContent = '';
        })
        .catch(function (err) {
            if (err.name !== 'AbortError' && statusCariLive) {
                statusCariLive.textContent = '';
            }
        });
    }

    if (inputCariLive) {
        inputCariLive.addEventListener('input', function () {
            clearTimeout(timerCari);
            timerCari = setTimeout(jalankanPencarianLangsung, 250);
        });
    }
});
</script>

<?= $this->endSection() ?>
