<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$perPageAktif   = (int) ($perPage ?? 30);
$pilihanPerPage = $pilihanLimit ?? [10, 30, 100, 500];

$halamanAktif = isset($pager) ? max(1, (int) $pager->getCurrentPage('kk')) : 1;
$totalHalaman = isset($pager) ? max(1, (int) $pager->getPageCount('kk')) : 1;
$totalData    = isset($pager) ? (int) $pager->getTotal('kk') : count($daftarKk);
$mulaiDari    = $totalData > 0 ? (($halamanAktif - 1) * $perPageAktif) + 1 : 0;
$sampaiDengan = min($halamanAktif * $perPageAktif, $totalData);

$filterQ           = (string) ($kataKunci ?? ($filter['q'] ?? ''));
$filterDusunVal    = (string) ($filterDusun ?? ($filter['dusun'] ?? ''));
$filterStatusKk    = (string) ($filter['status_kk'] ?? '');
$filterKelengkapan = (string) ($filter['kelengkapan_kepala'] ?? '');
$filterUrutkan     = (string) ($filter['urutkan'] ?? '');
$filterAnggotaMin  = (string) ($filter['anggota_min'] ?? '');
$filterAnggotaMax  = (string) ($filter['anggota_max'] ?? '');

$jumlahFilterAktif = 0;
if ($filterQ !== '') $jumlahFilterAktif++;
if (empty($terkunciDusun) && $filterDusunVal !== '') $jumlahFilterAktif++;
if ($filterStatusKk !== '') $jumlahFilterAktif++;
if ($filterKelengkapan !== '') $jumlahFilterAktif++;
if ($filterUrutkan !== '') $jumlahFilterAktif++;
if ($filterAnggotaMin !== '' || $filterAnggotaMax !== '') $jumlahFilterAktif++;

$parameterFilter = array_filter([
    'q'                  => $filterQ,
    'dusun'              => $filterDusunVal,
    'status_kk'          => $filterStatusKk,
    'kelengkapan_kepala' => $filterKelengkapan,
    'urutkan'            => $filterUrutkan,
    'anggota_min'        => $filterAnggotaMin,
    'anggota_max'        => $filterAnggotaMax,
], static fn ($v) => $v !== '' && $v !== null);

$queryEkspor    = http_build_query($parameterFilter);
$urlEksporExcel = site_url('admin/kependudukan/kk/ekspor-excel') . ($queryEkspor !== '' ? '?' . $queryEkspor : '');
$urlCetakKk     = site_url('admin/kependudukan/kk/cetak') . ($queryEkspor !== '' ? '?' . $queryEkspor : '');

$buatUrlHalamanKk = static function (int $halaman, ?int $limitBaru = null) use ($parameterFilter, $perPageAktif): string {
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
                    <span id="ikonToggleFilterKk" data-ikon="chevron-bawah" class="ikon-kecil" style="display: inline-flex; align-items: center; transition: transform 0.2s ease;"></span>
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
                        <?php foreach ($daftarDusun as $dusun) : ?>
                            <option value="<?= $dusun['id'] ?>" <?= (int) $filterDusunVal === (int) $dusun['id'] ? 'selected' : '' ?>>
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
            <?php foreach ($pilihanPerPage as $jml) : ?>
                <a
                    href="<?= esc($buatUrlHalamanKk(1, $jml)) ?>"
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
                    <?php foreach ($daftarKk as $idx => $kk) : ?>
                        <tr>
                            <td><?= $mulaiDari + $idx ?></td>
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

                    <?php if ($halamanAktif < $totalHalaman) : ?>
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
    const fallbackSvgIkon = {
        'keluarga': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'penduduk': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'peringatan': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        'tutup': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
        'surat': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>',
        'centang': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
        'cetak': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>',
        'akun-warga': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>',
        'sistem': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>',
        'chevron-bawah': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>',
        'panah-kiri': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>',
        'panah-kanan': '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>'
    };

    function pastikanIkonTampil() {
        ['renderSemuaIkon', 'renderIkon', 'isiIkon', 'initIkon', 'terapkanIkon', 'muatIkon'].forEach(function (fnName) {
            if (typeof window[fnName] === 'function') {
                try {
                    window[fnName]();
                } catch (e) {}
            }
        });

        document.querySelectorAll('[data-ikon]').forEach(function (el) {
            const nama = (el.getAttribute('data-ikon') || '').trim();
            if (!nama) return;

            if (el.tagName.toLowerCase() === 'svg') return;

            if (el.children.length === 0 && el.textContent.trim() === '' && fallbackSvgIkon[nama]) {
                const ukuran = el.closest('.kartu-stat-ikon') ? '22' : '16';
                el.innerHTML = fallbackSvgIkon[nama].replace('<svg ', '<svg width="' + ukuran + '" height="' + ukuran + '" ');
                if (!el.style.display) {
                    el.style.display = 'inline-flex';
                    el.style.alignItems = 'center';
                    el.style.justifyContent = 'center';
                }
            }
        });
    }

    pastikanIkonTampil();
    window.addEventListener('load', pastikanIkonTampil);
    window.addEventListener('pageshow', pastikanIkonTampil);

    const headerFilter   = document.getElementById('headerToggleFilterKk');
    const panelFilter    = document.getElementById('isiPanelFilterKk');
    const labelToggle    = document.getElementById('labelToggleFilterKk');
    const inputCariLive  = document.getElementById('inputCariLiveKk');
    const statusCariLive = document.getElementById('statusCariLiveKk');

    if (!headerFilter || !panelFilter) return;

    function ubahStatusFilter() {
        const sedangTerbuka = panelFilter.style.display !== 'none';
        const akanBuka      = !sedangTerbuka;

        panelFilter.style.display = akanBuka ? 'block' : 'none';
        headerFilter.setAttribute('aria-expanded', akanBuka ? 'true' : 'false');
        if (labelToggle) labelToggle.textContent = akanBuka ? 'Tutup Filter' : 'Buka Filter';

        const ikonToggle = document.getElementById('ikonToggleFilterKk')
            || headerFilter.querySelector('[data-ikon="chevron-bawah"]')
            || headerFilter.querySelector('button svg');
        if (ikonToggle) {
            ikonToggle.style.transition = 'transform 0.2s ease';
            ikonToggle.style.transform  = akanBuka ? 'rotate(180deg)' : 'rotate(0deg)';
        }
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
            pastikanIkonTampil();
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
