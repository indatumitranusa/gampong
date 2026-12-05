<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$halamanAktif  = $pager->getCurrentPage('penduduk');
$totalHalaman  = $pager->getPageCount('penduduk');
$totalData     = $pager->getTotal('penduduk');
$mulaiDari     = $totalData > 0 ? (($halamanAktif - 1) * $perPage) + 1 : 0;
$sampaiDengan  = min($halamanAktif * $perPage, $totalData);

$filterQ          = (string) ($filter['q'] ?? '');
$filterDusun      = (string) ($filter['dusun'] ?? '');
$filterStatus     = (string) ($filter['status'] ?? 'HIDUP');
$filterJk         = (string) ($filter['jenis_kelamin'] ?? '');
$filterHubungan   = (string) ($filter['hubungan'] ?? '');
$filterPerkawinan = (string) ($filter['perkawinan'] ?? '');
$filterPendidikan = (string) ($filter['pendidikan'] ?? '');
$filterPekerjaan  = (string) ($filter['pekerjaan'] ?? '');
$filterUmurMin    = (string) ($filter['umur_min'] ?? '');
$filterUmurMax    = (string) ($filter['umur_max'] ?? '');

$jumlahFilterAktif = 0;
if ($filterQ !== '') $jumlahFilterAktif++;
if (! $terkunciDusun && $filterDusun !== '') $jumlahFilterAktif++;
if (strtoupper($filterStatus) !== 'HIDUP') $jumlahFilterAktif++;
if ($filterJk !== '') $jumlahFilterAktif++;
if ($filterHubungan !== '') $jumlahFilterAktif++;
if ($filterPerkawinan !== '') $jumlahFilterAktif++;
if ($filterPendidikan !== '') $jumlahFilterAktif++;
if ($filterPekerjaan !== '') $jumlahFilterAktif++;
if ($filterUmurMin !== '' || $filterUmurMax !== '') $jumlahFilterAktif++;

$adaFilterAktif = (count($_GET) > 0) && ($jumlahFilterAktif > 0 || isset($_GET['status']));

$parameterFilter = array_filter([
    'q'             => $filterQ,
    'dusun'         => $filterDusun,
    'status'        => $filterStatus,
    'jenis_kelamin' => $filterJk,
    'hubungan'      => $filterHubungan,
    'perkawinan'    => $filterPerkawinan,
    'pendidikan'    => $filterPendidikan,
    'pekerjaan'     => $filterPekerjaan,
    'umur_min'      => $filterUmurMin,
    'umur_max'      => $filterUmurMax,
], static fn ($v) => $v !== '' && $v !== null);

$queryEkspor    = $adaFilterAktif ? http_build_query($parameterFilter) : '';
$urlEksporExcel = site_url('admin/kependudukan/penduduk/ekspor-excel') . ($queryEkspor !== '' ? '?' . $queryEkspor : '');

$buatUrlHalaman = static function (int $halaman, ?int $limitBaru = null) use ($parameterFilter, $perPage): string {
    $params = array_merge($parameterFilter, [
        'per_page'      => $limitBaru ?? $perPage,
        'page_penduduk' => $halaman,
    ]);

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
            <a id="btnExportExcelPenduduk" href="<?= esc($urlEksporExcel) ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="surat" class="ikon-kecil"></span>
                <span id="teksExportExcelPenduduk"><?= $adaFilterAktif ? 'Export Excel (Hasil Filter)' : 'Export Excel (Semua Data)' ?></span>
            </a>
            <?php if (punya_akses('penduduk', 'tambah')) : ?>
                <a href="<?= site_url('admin/kependudukan/penduduk/import') ?>" class="tombol tombol-garis tombol-kecil">
                    <span data-ikon="centang" class="ikon-kecil"></span>
                    <span>Import Excel</span>
                </a>
            <?php endif; ?>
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

    <!-- Panel Penyaringan Lipat (Default Tertutup) -->
    <div style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); margin-bottom: 18px; overflow: hidden;">
        <div
            id="headerToggleFilter"
            role="button"
            tabindex="0"
            aria-expanded="false"
            aria-controls="isiPanelFilter"
            style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 14px; cursor: pointer; user-select: none;"
        >
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span data-ikon="sistem" class="ikon-kecil" style="color: var(--warna-utama);"></span>
                <span style="font-weight: 700; font-size: 13.5px; color: var(--warna-teks);">Pencarian &amp; Filter Data Penduduk</span>
                <span id="badgeFilterAktifPenduduk" class="lencana lencana-hijau" style="<?= $jumlahFilterAktif > 0 ? '' : 'display:none;' ?>">
                    <?= $jumlahFilterAktif ?> Filter Aktif
                </span>
            </div>

            <div style="display: flex; align-items: center; gap: 8px;">
                <button
                    type="button"
                    id="btnToggleFilter"
                    class="tombol tombol-garis tombol-kecil"
                    style="min-height: 30px; padding: 4px 10px; font-size: 12px;"
                >
                    <span id="labelToggleFilter">Buka Filter</span>
                    <span id="ikonToggleFilter" data-ikon="chevron-bawah" class="ikon-kecil" style="transition: transform 0.2s ease;"></span>
                </button>
            </div>
        </div>

        <form
            id="isiPanelFilter"
            method="get"
            action="<?= site_url('admin/kependudukan/penduduk') ?>"
            autocomplete="off"
            style="display: none; padding: 14px; border-top: 1px solid var(--warna-batas); background: #ffffff;"
        >
            <input type="hidden" name="per_page" value="<?= (int) $perPage ?>">
            <?php if ($terkunciDusun) : ?>
                <input type="hidden" name="dusun" value="<?= (int) $terkunciDusun ?>">
            <?php endif; ?>

            <div class="grid-3" style="margin-bottom: 12px;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label" for="inputCariLivePenduduk" style="font-size: 12px;">Kata Kunci Pencarian</label>
                        <span id="statusCariLivePenduduk" style="font-size: 11px; color: var(--warna-utama); font-weight: 600;"></span>
                    </div>
                    <input type="text" id="inputCariLivePenduduk" name="q" class="form-kontrol input-bebas" autocomplete="off" placeholder="NIK, No. KK, Nama, Ayah/Ibu..." value="<?= esc($filterQ) ?>">
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Wilayah Dusun</label>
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
                    <label class="form-label" style="font-size: 12px;">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="form-kontrol">
                        <option value="">Semua Jenis Kelamin</option>
                        <?php foreach ($referensi['jenis_kelamin'] as $jk) : ?>
                            <option value="<?= esc($jk) ?>" <?= mb_strtoupper($filterJk, 'UTF-8') === mb_strtoupper($jk, 'UTF-8') ? 'selected' : '' ?>>
                                <?= esc($jk) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid-3" style="margin-bottom: 12px;">
                <div>
                    <label class="form-label" style="font-size: 12px;">Status Dasar</label>
                    <select name="status" class="form-kontrol">
                        <option value="HIDUP" <?= strtoupper($filterStatus) === 'HIDUP' ? 'selected' : '' ?>>Hidup</option>
                        <option value="PINDAH" <?= strtoupper($filterStatus) === 'PINDAH' ? 'selected' : '' ?>>Pindah</option>
                        <option value="MATI" <?= strtoupper($filterStatus) === 'MATI' ? 'selected' : '' ?>>Meninggal</option>
                        <option value="HILANG" <?= strtoupper($filterStatus) === 'HILANG' ? 'selected' : '' ?>>Hilang</option>
                        <option value="SEMUA" <?= strtoupper($filterStatus) === 'SEMUA' ? 'selected' : '' ?>>Semua Status</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Hubungan Keluarga</label>
                    <select name="hubungan" class="form-kontrol">
                        <option value="">Semua Hubungan</option>
                        <?php foreach ($referensi['status_hubungan'] as $sh) : ?>
                            <option value="<?= esc($sh) ?>" <?= mb_strtoupper($filterHubungan, 'UTF-8') === mb_strtoupper($sh, 'UTF-8') ? 'selected' : '' ?>>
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
                            <option value="<?= esc($sk) ?>" <?= mb_strtoupper($filterPerkawinan, 'UTF-8') === mb_strtoupper($sk, 'UTF-8') ? 'selected' : '' ?>>
                                <?= esc($sk) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid-3" style="margin-bottom: 14px;">
                <div>
                    <label class="form-label" style="font-size: 12px;">Pendidikan Dalam KK</label>
                    <select name="pendidikan" class="form-kontrol">
                        <option value="">Semua Tingkat Pendidikan</option>
                        <?php foreach ($referensi['pendidikan_kk'] ?? [] as $pd) : ?>
                            <option value="<?= esc($pd) ?>" <?= mb_strtoupper($filterPendidikan, 'UTF-8') === mb_strtoupper($pd, 'UTF-8') ? 'selected' : '' ?>>
                                <?= esc($pd) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Jenis Pekerjaan</label>
                    <select name="pekerjaan" class="form-kontrol">
                        <option value="">Semua Jenis Pekerjaan</option>
                        <?php foreach ($referensi['pekerjaan'] ?? [] as $pk) : ?>
                            <option value="<?= esc($pk) ?>" <?= mb_strtoupper($filterPekerjaan, 'UTF-8') === mb_strtoupper($pk, 'UTF-8') ? 'selected' : '' ?>>
                                <?= esc($pk) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Rentang Umur (Tahun)</label>
                    <div style="display: grid; grid-template-columns: 1fr auto 1fr; gap: 6px; align-items: center;">
                        <input type="number" name="umur_min" min="0" max="150" class="form-kontrol input-bebas" autocomplete="off" placeholder="Min" value="<?= esc($filterUmurMin) ?>">
                        <span style="color: var(--warna-redup); font-weight: 600;">s/d</span>
                        <input type="number" name="umur_max" min="0" max="150" class="form-kontrol input-bebas" autocomplete="off" placeholder="Max" value="<?= esc($filterUmurMax) ?>">
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 12px; border-top: 1px solid var(--warna-batas);">
                <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis tombol-kecil">Reset Filter</a>
                <button type="submit" class="tombol tombol-utama tombol-kecil">Terapkan Filter</button>
            </div>
        </form>
    </div>

    <!-- Kontrol Jumlah Baris Per Halaman -->
    <div class="flex-antara" style="margin-bottom: 12px;">
        <div id="infoJumlahPenduduk" style="font-size: 13px; color: var(--warna-redup);">
            Menampilkan <strong><?= number_format($mulaiDari, 0, ',', '.') ?></strong> - <strong><?= number_format($sampaiDengan, 0, ',', '.') ?></strong> dari <strong><?= number_format($totalData, 0, ',', '.') ?></strong> data penduduk
        </div>
        <div id="kontrolLimitPenduduk" style="display: flex; align-items: center; gap: 8px;">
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
            <tbody id="tbodyPenduduk">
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
    <div id="paginasiPenduduk">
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
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const headerFilter   = document.getElementById('headerToggleFilter');
    const panelFilter    = document.getElementById('isiPanelFilter');
    const labelToggle    = document.getElementById('labelToggleFilter');
    const ikonToggle     = document.getElementById('ikonToggleFilter');
    const inputCariLive  = document.getElementById('inputCariLivePenduduk');
    const statusCariLive = document.getElementById('statusCariLivePenduduk');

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

    // Pencarian Langsung (Real-Time) untuk NIK, Nomor KK, Nama, maupun Ayah/Ibu
    let timerCari = null;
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

            const elemenSinkron = [
                'tbodyPenduduk',
                'infoJumlahPenduduk',
                'kontrolLimitPenduduk',
                'paginasiPenduduk'
            ];

            elemenSinkron.forEach(function (idEl) {
                const asal   = doc.getElementById(idEl);
                const target = document.getElementById(idEl);
                if (asal && target) {
                    target.innerHTML = asal.innerHTML;
                }
            });

            const exportBaru = doc.getElementById('btnExportExcelPenduduk');
            const exportLama = document.getElementById('btnExportExcelPenduduk');
            if (exportBaru && exportLama) {
                exportLama.setAttribute('href', exportBaru.getAttribute('href'));
                const teksBaru = doc.getElementById('teksExportExcelPenduduk');
                const teksLama = document.getElementById('teksExportExcelPenduduk');
                if (teksBaru && teksLama) teksLama.textContent = teksBaru.textContent;
            }

            const badgeBaru = doc.getElementById('badgeFilterAktifPenduduk');
            const badgeLama = document.getElementById('badgeFilterAktifPenduduk');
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
