<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$perPageAktif   = (int) ($perPage ?? 30);
$pilihanPerPage = $pilihanLimit ?? [10, 30, 100, 500];

$halamanAktif = isset($pager) ? max(1, (int) $pager->getCurrentPage('kk')) : 1;
$totalHalaman = isset($pager) ? max(1, (int) $pager->getPageCount('kk')) : 1;
$totalData    = isset($pager) ? (int) $pager->getTotal('kk') : count($daftarKk);
$mulaiDari    = $totalData > 0 ? (($halamanAktif - 1) *$perPageAktif) + 1 : 0;
$sampaiDengan = min($halamanAktif * $perPageAktif,$totalData);

$filterQ          = (string) ($kataKunci ?? ($filter['q'] ?? ''));$filterDusunVal   = (string) ($filterDusun ?? ($filter['dusun'] ?? ''));
$filterStatusKk   = (string) ($filter['status_kk'] ?? '');
$filterKelengkapan = (string) ($filter['kelengkapan_kepala'] ?? '');
$filterUrutkan    = (string) ($filter['urutkan'] ?? '');
$filterAnggotaMin = (string) ($filter['anggota_min'] ?? '');
$filterAnggotaMax = (string) ($filter['anggota_max'] ?? '');

$jumlahFilterAktif = 0;
if ($filterQ !== '')$jumlahFilterAktif++;
if (empty($terkunciDusun) && $filterDusunVal !== '')$jumlahFilterAktif++;
if ($filterStatusKk !== '')$jumlahFilterAktif++;
if ($filterKelengkapan !== '')$jumlahFilterAktif++;
if ($filterUrutkan !== '')$jumlahFilterAktif++;
if ($filterAnggotaMin !== '' || $filterAnggotaMax !== '')$jumlahFilterAktif++;

$parameterFilter = array_filter([
    'q'                  => $filterQ,
    'dusun'              => $filterDusunVal,
    'status_kk'          => $filterStatusKk,
    'kelengkapan_kepala' => $filterKelengkapan,
    'urutkan'            => $filterUrutkan,
    'anggota_min'        => $filterAnggotaMin,
    'anggota_max'        => $filterAnggotaMax,
], static fn ($v) => $v !== '' &&$v !== null);

$queryEkspor    = http_build_query($parameterFilter);
$urlEksporExcel = site_url('admin/kependudukan/kk/ekspor-excel') . ($queryEkspor !== '' ? '?' . $queryEkspor : '');$urlCetakKk     = site_url('admin/kependudukan/kk/cetak') . ($queryEkspor !== '' ? '?' .$queryEkspor : '');

$buatUrlHalamanKk = static function (int $halaman, ?int $limitBaru = null) use ($parameterFilter,$perPageAktif): string {
    $params = array_merge($parameterFilter, [
        'per_page' => $limitBaru ?? $perPageAktif,
        'page_kk'  => $halaman,
    ]);

    return site_url('admin/kependudukan/kk') . '?' . http_build_query($params);
};
?>

<?php if (! empty($statistik)) : ?>
<div class="grid-4" style="margin-bottom: 20px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($statistik['total_kk_aktif'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total KK Aktif</div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="keluarga"></span></div>
    </div>
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($statistik['total_anggota_aktif'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Anggota Aktif</div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="penduduk"></span></div>
    </div>
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($statistik['kk_pindah'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">KK Pindah</div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="peringatan"></span></div>
    </div>
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($statistik['kk_nonaktif'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">KK Non-Aktif</div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="tutup"></span></div>
    </div>
</div>
<?php endif; ?>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Daftar Kartu Keluarga</div>
            <div class="kartu-sub">Rekapitulasi kepala keluarga dan jumlah anggota aktif per Kartu Keluarga</div>
        </div>
        <div class="grup-tombol">
            <a id="btnExportExcelKk" href="<?= esc($urlEksporExcel) ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="surat" class="ikon-kecil"></span>
                <span id="teksExportExcelKk"><?= $jumlahFilterAktif > 0 ? 'Export Excel (Hasil Filter)' : 'Export Excel (Semua KK)' ?></span>
            </a>
            <?php if (punya_akses('penduduk', 'tambah')) : ?>
                <a href="<?= site_url('admin/kependudukan/kk/import') ?>" class="tombol tombol-garis tombol-kecil">
                    <span data-ikon="centang" class="ikon-kecil"></span>
                    <span>Import Excel KK</span>
                </a>
            <?php endif; ?>
            <a id="btnCetakKk" href="<?= esc($urlCetakKk) ?>" target="_blank" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="cetak" class="ikon-kecil"></span>
                <span>Cetak Rekap</span>
            </a>
            <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="penduduk" class="ikon-kecil"></span>
                <span>Buku Induk Penduduk</span>
            </a>
            <?php if (punya_akses('penduduk', 'tambah')) : ?>
                <a href="<?= site_url('admin/kependudukan/penduduk/tambah') ?>" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="akun-warga" class="ikon-kecil"></span>
                    <span>Tambah Penduduk</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Panel Penyaringan Lipat (Desain Identik dengan Data Penduduk) -->
    <div style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); margin-bottom: 18px; overflow: hidden;">
        <div
            id="headerToggleFilterKk"
            role="button"
            tabindex="0"
            aria-expanded="false"
            aria-controls="isiPanelFilterKk"
            style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 14px; cursor: pointer; user-select: none;"
        >
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span data-ikon="sistem" class="ikon-kecil" style="color: var(--warna-utama);"></span>
                <span style="font-weight: 700; font-size: 13.5px; color: var(--warna-teks);">Pencarian &amp; Filter Data Kartu Keluarga</span>
                <span id="badgeFilterAktifKk" class="lencana lencana-hijau" style="<?= $jumlahFilterAktif > 0 ? '' : 'display:none;' ?>">
                    <?= $jumlahFilterAktif ?> Filter Aktif
                </span>
            </div>

            <div style="display: flex; align-items: center; gap: 8px;">
                <button
                    type="button"
                    id="btnToggleFilterKk"
                    class="tombol tombol-garis tombol-kecil"
                    style="min-height: 30px; padding: 4px 10px; font-size: 12px;"
                >
                    <span id="labelToggleFilterKk">Buka Filter</span>
                    <span id="ikonToggleFilterKk" data-ikon="chevron-bawah" class="ikon-kecil" style="transition: transform 0.2s ease;"></span>
                </button>
            </div>
        </div>

        <form
            id="isiPanelFilterKk"
            method="get"
            action="<?= site_url('admin/kependudukan/kk') ?>"
            autocomplete="off"
            style="display: none; padding: 14px; border-top: 1px solid var(--warna-batas); background: #ffffff;"
        >
            <input type="hidden" name="per_page" id="inputPerPageKk" value="<?= $perPageAktif ?>">
            <?php if (! empty($terkunciDusun)) : ?>
                <input type="hidden" name="dusun" value="<?= (int) $terkunciDusun ?>">
            <?php endif; ?>

            <div class="grid-3" style="margin-bottom: 12px;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label" for="inputCariLiveKk" style="font-size: 12px;">Kata Kunci Pencarian</label>
                        <span id="statusCariLiveKk" style="font-size: 11px; color: var(--warna-utama); font-weight: 600;"></span>
                    </div>
                    <input
                        type="text"
                        id="inputCariLiveKk"
                        name="q"
                        class="form-kontrol input-bebas"
                        autocomplete="off"
                        placeholder="NIK, No. KK, Nama Kepala/Anggota, Alamat..."
                        value="<?= esc($filterQ) ?>"
                    >
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Wilayah Dusun</label>
                    <select name="dusun" class="form-kontrol" <?= ! empty($terkunciDusun) ? 'disabled' : '' ?>>
                        <option value="">Semua Wilayah Dusun</option>
                        <?php foreach ($daftarDusun as$dusun) : ?>
                            <option value="<?= $dusun['id'] ?>" <?= (int) $filterDusunVal === (int)$dusun['id'] ? 'selected' : '' ?>>
                                <?= esc($dusun['nama_dusun']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Status Kartu Keluarga</label>
                    <select name="status_kk" class="form-kontrol">
                        <option value="">Semua Status KK</option>
                        <option value="AKTIF" <?= $filterStatusKk === 'AKTIF' ? 'selected' : '' ?>>Aktif</option>
                        <option value="PINDAH" <?= $filterStatusKk === 'PINDAH' ? 'selected' : '' ?>>Pindah</option>
                        <option value="NONAKTIF" <?= $filterStatusKk === 'NONAKTIF' ? 'selected' : '' ?>>Non-Aktif</option>
                    </select>
                </div>
            </div>

            <div class="grid-3" style="margin-bottom: 14px;">
                <div>
                    <label class="form-label" style="font-size: 12px;">Kelengkapan Kepala Keluarga</label>
                    <select name="kelengkapan_kepala" class="form-kontrol">
                        <option value="">Semua Kartu Keluarga</option>
                        <option value="ADA" <?= $filterKelengkapan === 'ADA' ? 'selected' : '' ?>>Sudah Ada Kepala Keluarga</option>
                        <option value="BELUM" <?= $filterKelengkapan === 'BELUM' ? 'selected' : '' ?>>Belum Ada Kepala Keluarga</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Urutkan Data</label>
                    <select name="urutkan" class="form-kontrol">
                        <option value="">Dusun &amp; Nomor KK</option>
                        <option value="nama_asc" <?= $filterUrutkan === 'nama_asc' ? 'selected' : '' ?>>Nama Kepala Keluarga (A - Z)</option>
                        <option value="anggota_desc" <?= $filterUrutkan === 'anggota_desc' ? 'selected' : '' ?>>Anggota Aktif Terbanyak</option>
                        <option value="anggota_asc" <?= $filterUrutkan === 'anggota_asc' ? 'selected' : '' ?>>Anggota Aktif Tersedikit</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Jumlah Anggota Aktif (Jiwa)</label>
                    <div style="display: grid; grid-template-columns: 1fr auto 1fr; gap: 6px; align-items: center;">
                        <input type="number" name="anggota_min" min="0" max="50" class="form-kontrol input-bebas" autocomplete="off" placeholder="Min" value="<?= esc($filterAnggotaMin) ?>">
                        <span style="color: var(--warna-redup); font-weight: 600;">s/d</span>
                        <input type="number" name="anggota_max" min="0" max="50" class="form-kontrol input-bebas" autocomplete="off" placeholder="Max" value="<?= esc($filterAnggotaMax) ?>">
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 12px; border-top: 1px solid var(--warna-batas);">
                <a href="<?= site_url('admin/kependudukan/kk') ?>" class="tombol tombol-garis tombol-kecil">Reset Filter</a>
                <button type="submit" class="tombol tombol-utama tombol-kecil">Terapkan Filter</button>
            </div>
        </form>
    </div>

    <!-- Kontrol Jumlah Baris Per Halaman -->
    <div class="flex-antara" style="margin-bottom: 12px;">
        <div id="infoJumlahKk" style="font-size: 13px; color: var(--warna-redup);">
            Menampilkan <strong><?= number_format($mulaiDari, 0, ',', '.') ?></strong> - <strong><?= number_format($sampaiDengan, 0, ',', '.') ?></strong> dari <strong><?= number_format($totalData, 0, ',', '.') ?></strong> data kartu keluarga
        </div>
        <div id="kontrolLimitKk" style="display: flex; align-items: center; gap: 8px;">
            <span style="font-size: 13px; color: var(--warna-teks-sekunder);">Tampilkan:</span>
            <?php foreach ($pilihanPerPage as$jml) : ?>
                <a
                    href="<?= esc($buatUrlHalamanKk(1,$jml)) ?>"
                    class="tombol tombol-kecil <?= $perPageAktif === (int)$jml ? 'tombol-utama' : 'tombol-garis' ?>"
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
                    <th style="width: 48px;">No</th>
                    <th>Nomor KK</th>
                    <th>Kepala Keluarga</th>
                    <th>Dusun &amp; Alamat</th>
                    <th>Anggota Aktif</th>
                    <th>Status KK</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="tbodyKartuKeluarga">
                <?php if (empty($daftarKk)) : ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 28px; color: var(--warna-redup);">
                            Belum ada data Kartu Keluarga yang sesuai dengan kriteria pencarian.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($daftarKk as $idx =>$kk) : ?>
                        <tr>
                            <td><?= $mulaiDari +$idx ?></td>
                            <td style="font-weight: 700;"><?= esc($kk['nomor_kk']) ?></td>
                            <td>
                                <div style="font-weight: 600;"><?= esc($kk['kepala_keluarga_nama'] ?: '(Belum Ditentukan)') ?></div>
                                <?php if (! empty($kk['kepala_keluarga_nik'])) : ?>
                                    <div style="font-size: 12px; color: var(--warna-redup);">NIK: <?= esc($kk['kepala_keluarga_nik']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight: 600;"><?= esc($kk['nama_dusun'] ?? '-') ?></div>
                                <div style="font-size: 12px; color: var(--warna-redup);"><?= esc($kk['alamat'] ?? '-') ?></div>
                            </td>
                            <td>
                                <span class="lencana lencana-biru"><?= (int) $kk['jumlah_anggota'] ?> Jiwa</span>
                            </td>
                            <td>
                                <?php
                                $statusTeks = strtoupper((string) ($kk['status_kk'] ?? 'AKTIF'));
                                $kelasKk = match ($statusTeks) {
                                    'AKTIF'  => 'lencana-hijau',
                                    'PINDAH' => 'lencana-kuning',
                                    default  => 'lencana-abu',
                                };
                                ?>
                                <span class="lencana <?= $kelasKk ?>"><?= esc($statusTeks) ?></span>
                            </td>
                            <td>
                                <a href="<?= site_url('admin/kependudukan/kk/' . $kk['nomor_kk']) ?>" class="tombol tombol-garis tombol-kecil">
                                    Rincian Anggota
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Navigasi Previous / Next -->
    <div id="paginasiKartuKeluarga">
        <?php if ($totalHalaman > 1) : ?>
            <div class="flex-antara" style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--warna-batas);">
                <div style="font-size: 13px; color: var(--warna-redup);">
                    Halaman <strong><?= $halamanAktif ?></strong> dari <strong><?= $totalHalaman ?></strong>
                </div>
                <div class="grup-tombol">
                    <?php if ($halamanAktif > 1) : ?>
                        <a href="<?= esc($buatUrlHalamanKk($halamanAktif - 1)) ?>" class="tombol tombol-garis tombol-kecil">
                            <span data-ikon="panah-kiri" class="ikon-kecil"></span>
                            <span>Previous</span>
                        </a>
                    <?php else : ?>
                        <button type="button" class="tombol tombol-garis tombol-kecil" disabled>
                            <span data-ikon="panah-kiri" class="ikon-kecil"></span>
                            <span>Previous</span>
                        </button>
                    <?php endif; ?>

                    <?php if ($halamanAktif <$totalHalaman) : ?>
                        <a href="<?= esc($buatUrlHalamanKk($halamanAktif + 1)) ?>" class="tombol tombol-utama tombol-kecil">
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
    const headerFilter   = document.getElementById('headerToggleFilterKk');
    const panelFilter    = document.getElementById('isiPanelFilterKk');
    const labelToggle    = document.getElementById('labelToggleFilterKk');
    const ikonToggle     = document.getElementById('ikonToggleFilterKk');
    const inputCariLive  = document.getElementById('inputCariLiveKk');
    const statusCariLive = document.getElementById('statusCariLiveKk');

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

    // Pencarian Langsung (Real-Time) untuk Nama, NIK, Nomor KK, maupun Alamat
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
                'tbodyKartuKeluarga',
                'infoJumlahKk',
                'kontrolLimitKk',
                'paginasiKartuKeluarga'
            ];

            elemenSinkron.forEach(function (idEl) {
                const asal   = doc.getElementById(idEl);
                const target = document.getElementById(idEl);
                if (asal && target) {
                    target.innerHTML = asal.innerHTML;
                }
            });

            const exportBaru = doc.getElementById('btnExportExcelKk');
            const exportLama = document.getElementById('btnExportExcelKk');
            if (exportBaru && exportLama) {
                exportLama.setAttribute('href', exportBaru.getAttribute('href'));
                const teksBaru = doc.getElementById('teksExportExcelKk');
                const teksLama = document.getElementById('teksExportExcelKk');
                if (teksBaru && teksLama) teksLama.textContent = teksBaru.textContent;
            }

            const cetakBaru = doc.getElementById('btnCetakKk');
            const cetakLama = document.getElementById('btnCetakKk');
            if (cetakBaru && cetakLama) {
                cetakLama.setAttribute('href', cetakBaru.getAttribute('href'));
            }

            const badgeBaru = doc.getElementById('badgeFilterAktifKk');
            const badgeLama = document.getElementById('badgeFilterAktifKk');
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
