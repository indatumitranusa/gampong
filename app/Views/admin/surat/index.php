<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$bulanIndo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$formatTanggalIndo = static function (?string $tgl) use ($bulanIndo): string {
    $tgl = trim((string) $tgl);
    if ($tgl === '' || $tgl === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($tgl);
    if ($ts === false) {
        return esc($tgl);
    }
    return date('d', $ts) . ' ' . ($bulanIndo[(int) date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
};

$filterQ         = (string) ($filter['q'] ?? '');
$filterJenis     = (string) ($filter['jenis'] ?? '');
$filterDusun     = (string) ($filter['dusun'] ?? '');
$filterStatus    = (string) ($filter['status'] ?? '');
$filterTglDari   = (string) ($filter['tgl_dari'] ?? '');
$filterTglSampai = (string) ($filter['tgl_sampai'] ?? '');
$terkunciDusun   = ! empty($terkunciDusun);
$perPage         = (int) ($perPage ?? 20);

$adaFilterLanjutan = (
    $filterJenis !== ''
    || (! $terkunciDusun && $filterDusun !== '')
    || $filterStatus !== ''
    || $filterTglDari !== ''
    || $filterTglSampai !== ''
);

$adaFilterAktif = ($filterQ !== '' || $adaFilterLanjutan);

$filterBase = [
    'q'          => $filterQ,
    'jenis'      => $filterJenis,
    'dusun'      => $filterDusun,
    'status'     => $filterStatus,
    'tgl_dari'   => $filterTglDari,
    'tgl_sampai' => $filterTglSampai,
];
?>

<style>
    .surat-arsip-wrap {
        max-width: 1220px;
        margin: 0 auto;
    }
    .surat-arsip-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }
    .surat-arsip-judul {
        margin: 0;
        font-size: 1.2rem;
        font-weight: 700;
        color: #0f172a;
    }
    .surat-arsip-subjudul {
        margin: 4px 0 0;
        font-size: 0.85rem;
        color: #64748b;
    }
    .surat-arsip-aksi-atas {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .btn-arsip-utama {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 8px 15px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #ffffff;
        background: var(--warna-utama, #0f766e);
        border: 1px solid var(--warna-utama, #0f766e);
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none;
        transition: opacity 0.15s ease;
    }
    .btn-arsip-utama:hover {
        opacity: 0.92;
    }
    .btn-arsip-sekunder {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 8px 14px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #334155;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .btn-arsip-sekunder:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }

    /* Grid Statistik */
    .surat-stat-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    .surat-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 18px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .surat-stat-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 6px;
    }
    .surat-stat-angka {
        font-size: 1.45rem;
        font-weight: 800;
        line-height: 1.2;
        color: #0f172a;
    }
    .surat-stat-angka.utama {
        color: var(--warna-utama, #0f766e);
    }
    .surat-stat-angka.hijau {
        color: #15803d;
    }
    .surat-stat-angka.merah {
        color: #dc2626;
    }
    .surat-stat-satuan {
        font-size: 0.82rem;
        font-weight: 500;
        color: #64748b;
    }

    /* Kartu Panel */
    .surat-panel-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        overflow: hidden;
        margin-bottom: 18px;
    }
    .surat-panel-card:last-child {
        margin-bottom: 0;
    }
    .surat-filter-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding: 12px 16px;
        background: #ffffff;
    }
    .surat-live-search-box {
        position: relative;
        flex: 1 1 300px;
        min-width: 220px;
        display: flex;
        align-items: center;
    }
    .surat-live-search-ikon {
        position: absolute;
        left: 11px;
        color: #64748b;
        pointer-events: none;
        display: inline-flex;
    }
    .surat-live-search-input {
        width: 100%;
        height: 38px;
        padding: 7px 104px 7px 34px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.85rem;
        color: #0f172a;
        background: #f8fafc;
        box-sizing: border-box;
        transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .surat-live-search-input:focus {
        outline: none;
        background: #ffffff;
        border-color: var(--warna-utama, #0f766e);
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
    }
    .surat-live-search-meta {
        position: absolute;
        right: 8px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .surat-live-status {
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--warna-utama, #0f766e);
        pointer-events: none;
        white-space: nowrap;
    }
    .btn-clear-search {
        display: none;
        align-items: center;
        justify-content: center;
        width: 20px;
        height: 20px;
        border: none;
        border-radius: 999px;
        background: #e2e8f0;
        color: #475569;
        font-size: 0.85rem;
        line-height: 1;
        cursor: pointer;
        padding: 0;
    }
    .btn-clear-search:hover {
        background: #cbd5e1;
        color: #0f172a;
    }
    .surat-filter-toolbar-kanan {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }
    .btn-toggle-filter {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 38px;
        padding: 0 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        font-size: 0.83rem;
        font-weight: 600;
        color: #0f172a;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .btn-toggle-filter:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .btn-toggle-filter svg {
        color: var(--warna-utama, #0f766e);
    }
    .badge-filter-aktif {
        padding: 1px 7px;
        font-size: 0.71rem;
        font-weight: 700;
        border-radius: 999px;
        background: #f0fdfa;
        color: #0f766e;
        border: 1px solid #99f6e4;
    }
    .surat-limit-grup {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .surat-limit-label {
        font-size: 0.8rem;
        color: #64748b;
    }
    .btn-limit {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 9px;
        font-size: 0.78rem;
        font-weight: 600;
        border-radius: 6px;
        text-decoration: none;
        color: #475569;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        transition: all 0.15s ease;
    }
    .btn-limit:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .btn-limit.aktif {
        color: #ffffff;
        background: var(--warna-utama, #0f766e);
        border-color: var(--warna-utama, #0f766e);
    }

    /* Badan Filter Lanjutan */
    .surat-filter-body {
        display: none;
        padding: 16px 18px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }
    .surat-filter-body.terbuka {
        display: block;
    }
    .surat-filter-grid {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 12px;
    }
    .sfg-col-4 { grid-column: span 4; }
    .sfg-col-3 { grid-column: span 3; }
    .sfg-col-2 { grid-column: span 2; }
    .sfg-col-6 { grid-column: span 6; }
    .sfg-col-12 { grid-column: span 12; }
    .surat-filter-grid > * {
        min-width: 0;
    }
    @media (max-width: 900px) {
        .sfg-col-4, .sfg-col-3, .sfg-col-2, .sfg-col-6 {
            grid-column: span 6;
        }
    }
    @media (max-width: 600px) {
        .sfg-col-4, .sfg-col-3, .sfg-col-2, .sfg-col-6 {
            grid-column: span 12;
        }
    }
    .sf-filter-label {
        display: block;
        font-size: 0.79rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 4px;
    }
    .sf-filter-input {
        width: 100%;
        height: 38px;
        padding: 7px 10px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.85rem;
        color: #0f172a;
        background: #ffffff;
        box-sizing: border-box;
    }
    .sf-filter-input:focus {
        outline: none;
        border-color: var(--warna-utama, #0f766e);
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
    }
    .sf-filter-input:disabled {
        background: #e2e8f0;
        color: #64748b;
        cursor: not-allowed;
    }
    .sf-filter-aksi {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        padding-top: 2px;
    }

    /* Tabel Arsip */
    .surat-tabel-scroll {
        width: 100%;
        overflow-x: auto;
    }
    .surat-tabel {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.85rem;
    }
    .surat-tabel thead th {
        padding: 11px 14px;
        text-align: left;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #475569;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .surat-tabel tbody td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #1e293b;
    }
    .surat-tabel tbody tr:last-child td {
        border-bottom: none;
    }
    .surat-tabel tbody tr:hover {
        background: #f8fafc;
    }
    .badge-kode-jenis {
        display: inline-block;
        padding: 2px 7px;
        margin-bottom: 3px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.73rem;
        font-weight: 700;
        color: #0f766e;
        background: #f0fdfa;
        border: 1px solid #ccfbf1;
        border-radius: 5px;
    }
    .badge-terbit {
        display: inline-block;
        padding: 3px 9px;
        font-size: 0.73rem;
        font-weight: 700;
        color: #15803d;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 999px;
    }
    .badge-batal {
        display: inline-block;
        padding: 3px 9px;
        font-size: 0.73rem;
        font-weight: 700;
        color: #b91c1c;
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 999px;
    }
    .teks-potong {
        max-width: 240px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Tombol Aksi Tabel */
    .aksi-grup {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 5px;
    }
    .btn-ikon-aksi {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-ikon-aksi.cetak {
        color: #0f766e;
        background: #f0fdfa;
        border-color: #99f6e4;
    }
    .btn-ikon-aksi.cetak:hover {
        background: #ccfbf1;
    }
    .btn-ikon-aksi.ubah {
        color: #b45309;
        background: #fffbeb;
        border-color: #fde68a;
    }
    .btn-ikon-aksi.ubah:hover {
        background: #fef3c7;
    }
    .btn-ikon-aksi.batal:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }
    .btn-ikon-aksi.hapus {
        color: #dc2626;
        background: #fef2f2;
        border-color: #fecaca;
    }
    .btn-ikon-aksi.hapus:hover {
        background: #fee2e2;
    }

    /* Paginasi Footer */
    .surat-pager-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding: 12px 18px;
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
    }
    .surat-pager-info {
        font-size: 0.8rem;
        color: #64748b;
    }
    .surat-pager-links ul.pagination {
        display: flex;
        flex-wrap: wrap;
        list-style: none;
        margin: 0;
        padding: 0;
        gap: 4px;
    }
    .surat-pager-links ul.pagination li a,
    .surat-pager-links ul.pagination li span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 30px;
        height: 30px;
        padding: 0 9px;
        font-size: 0.8rem;
        font-weight: 600;
        color: #334155;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        text-decoration: none;
    }
    .surat-pager-links ul.pagination li.active a,
    .surat-pager-links ul.pagination li.active span {
        color: #ffffff;
        background: var(--warna-utama, #0f766e);
        border-color: var(--warna-utama, #0f766e);
    }
    .surat-pager-links ul.pagination li a:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
</style>

<div class="surat-arsip-wrap">
    <div class="surat-arsip-header">
        <div>
            <h2 class="surat-arsip-judul"><?= esc($judul_halaman) ?></h2>
            <p class="surat-arsip-subjudul">Penerbitan surat keterangan/pengantar warga, penomoran otomatis, dan arsip verifikasi QR</p>
        </div>
        <div class="surat-arsip-aksi-atas">
            <a href="<?= site_url('admin/surat/jenis') ?>" class="btn-arsip-sekunder">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>
                <span>Jenis &amp; Templat Surat</span>
            </a>
            <?php if (punya_akses('surat', 'buat') || punya_akses('surat', 'tambah')): ?>
                <a href="<?= site_url('admin/surat/buat') ?>" class="btn-arsip-utama">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Buat Surat Baru</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Kartu Statistik Ringkas -->
    <div class="surat-stat-grid">
        <div class="surat-stat-card">
            <div class="surat-stat-label">Terbit Tahun <?= esc($statistik['tahun']) ?></div>
            <div class="surat-stat-angka utama">
                <?= number_format((int) $statistik['terbit_thn'], 0, ',', '.') ?>
                <span class="surat-stat-satuan">Surat</span>
            </div>
        </div>
        <div class="surat-stat-card">
            <div class="surat-stat-label">Terbit Bulan Ini</div>
            <div class="surat-stat-angka hijau">
                <?= number_format((int) $statistik['terbit_bln'], 0, ',', '.') ?>
                <span class="surat-stat-satuan">Surat</span>
            </div>
        </div>
        <div class="surat-stat-card">
            <div class="surat-stat-label">Surat Dibatalkan</div>
            <div class="surat-stat-angka merah">
                <?= number_format((int) $statistik['dibatalkan'], 0, ',', '.') ?>
                <span class="surat-stat-satuan">Surat</span>
            </div>
        </div>
        <div class="surat-stat-card">
            <div class="surat-stat-label">Layanan Surat Aktif</div>
            <div class="surat-stat-angka">
                <?= number_format((int) $statistik['total_jenis'], 0, ',', '.') ?>
                <span class="surat-stat-satuan">Jenis</span>
            </div>
        </div>
    </div>

    <!-- Filter & Live Search Arsip Surat -->
    <div class="surat-panel-card">
        <form id="formFilterArsipSurat" method="get" action="<?= site_url('admin/surat') ?>" autocomplete="off">
            <input type="hidden" id="inputPerPageSurat" name="per_page" value="<?= esc($perPage) ?>">

            <div class="surat-filter-header">
                <div class="surat-live-search-box">
                    <span class="surat-live-search-ikon">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </span>
                    <input
                        type="text"
                        id="filterQ"
                        name="q"
                        value="<?= esc($filterQ) ?>"
                        class="surat-live-search-input"
                        placeholder="Ketik nomor surat, NIK, nama pemohon, atau keperluan..."
                        autocomplete="off"
                        data-no-format
                    >
                    <div class="surat-live-search-meta">
                        <span id="statusLiveSearchSurat" class="surat-live-status"></span>
                        <button
                            type="button"
                            id="btnClearSearchSurat"
                            class="btn-clear-search"
                            title="Bersihkan kata kunci"
                            aria-label="Bersihkan kata kunci"
                            style="<?= $filterQ !== '' ? 'display: inline-flex;' : '' ?>"
                        >&times;</button>
                    </div>
                </div>

                <div class="surat-filter-toolbar-kanan">
                    <button
                        type="button"
                        class="btn-toggle-filter"
                        aria-expanded="<?= $adaFilterLanjutan ? 'true' : 'false' ?>"
                        aria-controls="panelFilterSurat"
                        id="btnToggleFilterSurat"
                    >
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                        <span>Filter Lanjutan</span>
                        <span
                            id="badgeFilterAktifSurat"
                            class="badge-filter-aktif"
                            style="<?= $adaFilterAktif ? '' : 'display: none;' ?>"
                        >Aktif</span>
                    </button>

                    <div id="wrapLimitSurat" class="surat-limit-grup">
                        <span class="surat-limit-label">Tampil:</span>
                        <?php foreach ($pilihanLimit as $lim): ?>
                            <?php $queryLimit = array_merge($filterBase, ['per_page' => $lim]); ?>
                            <a href="<?= site_url('admin/surat?' . http_build_query($queryLimit)) ?>" data-limit="<?= (int) $lim ?>" class="btn-limit <?= $perPage === (int) $lim ? 'aktif' : '' ?>">
                                <?= (int) $lim ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div id="panelFilterSurat" class="surat-filter-body <?= $adaFilterLanjutan ? 'terbuka' : '' ?>">
                <div class="surat-filter-grid">
                    <div class="sfg-col-4">
                        <label class="sf-filter-label" for="filterJenis">Jenis Layanan Surat</label>
                        <select id="filterJenis" name="jenis" class="sf-filter-input">
                            <option value="">-- Semua Jenis Surat --</option>
                            <?php foreach ($daftarJenis as $j): ?>
                                <option value="<?= esc($j['id']) ?>" <?= $filterJenis === (string) $j['id'] ? 'selected' : '' ?>>
                                    [<?= esc($j['kode_surat']) ?>] <?= esc($j['nama_surat']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sfg-col-2">
                        <label class="sf-filter-label" for="filterDusun">Wilayah Dusun</label>
                        <select id="filterDusun" name="dusun" class="sf-filter-input" <?= $terkunciDusun ? 'disabled' : '' ?>>
                            <option value="">Semua Dusun</option>
                            <?php foreach ($daftarDusun as $d): ?>
                                <option value="<?= esc($d['id']) ?>" <?= $filterDusun === (string) $d['id'] ? 'selected' : '' ?>>
                                    <?= esc($d['nama_dusun']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sfg-col-2">
                        <label class="sf-filter-label" for="filterStatus">Status Dokumen</label>
                        <select id="filterStatus" name="status" class="sf-filter-input">
                            <option value="">Semua Status</option>
                            <option value="TERBIT" <?= $filterStatus === 'TERBIT' ? 'selected' : '' ?>>Terbit / Sah</option>
                            <option value="DIBATALKAN" <?= $filterStatus === 'DIBATALKAN' ? 'selected' : '' ?>>Dibatalkan</option>
                        </select>
                    </div>
                    <div class="sfg-col-2">
                        <label class="sf-filter-label" for="filterTglDari">Dari Tanggal</label>
                        <input type="date" id="filterTglDari" name="tgl_dari" value="<?= esc($filterTglDari) ?>" class="sf-filter-input">
                    </div>
                    <div class="sfg-col-2">
                        <label class="sf-filter-label" for="filterTglSampai">Sampai Tanggal</label>
                        <input type="date" id="filterTglSampai" name="tgl_sampai" value="<?= esc($filterTglSampai) ?>" class="sf-filter-input">
                    </div>
                    <div class="sfg-col-12 sf-filter-aksi">
                        <a id="btnResetFilterSurat" href="<?= site_url('admin/surat?per_page=' . $perPage) ?>" class="btn-arsip-sekunder">Reset Filter</a>
                        <button type="submit" class="btn-arsip-utama">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <span>Terapkan Filter</span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Tabel Arsip Surat Keluar -->
    <div class="surat-panel-card">
        <div class="surat-tabel-scroll">
            <table class="surat-tabel">
                <thead>
                    <tr>
                        <th style="width: 48px;">No</th>
                        <th>Nomor &amp; Tanggal Surat</th>
                        <th>Jenis Surat</th>
                        <th>Pemohon (NIK / Nama)</th>
                        <th>Dusun &amp; Keperluan</th>
                        <th style="width: 110px;">Status</th>
                        <th style="text-align: right; width: 155px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyArsipSurat">
                    <?php if (empty($daftarSurat)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 32px 16px; color: #64748b;">
                                Belum ada data surat keluar yang sesuai kriteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $halaman = max(1, (int) $pager->getCurrentPage('surat'));
                        $noUrut  = (($halaman - 1) * $perPage) + 1;
                        ?>
                        <?php foreach ($daftarSurat as $s): ?>
                            <tr>
                                <td style="color: #64748b; font-weight: 600;"><?= $noUrut++ ?></td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a;"><?= esc($s['nomor_surat']) ?></div>
                                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;"><?= esc($formatTanggalIndo($s['tanggal_surat'])) ?></div>
                                </td>
                                <td>
                                    <span class="badge-kode-jenis"><?= esc($s['kode_surat'] ?? '-') ?></span>
                                    <div style="font-weight: 600; color: #1e293b;"><?= esc($s['nama_surat'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a;"><?= esc($s['nama_lengkap']) ?></div>
                                    <div style="font-size: 0.78rem; color: #64748b; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; margin-top: 2px;"><?= esc($s['nik']) ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 0.82rem;"><span style="color: #64748b;">Dusun:</span> <strong><?= esc($s['nama_dusun'] ?? '-') ?></strong></div>
                                    <div class="teks-potong" style="font-size: 0.78rem; color: #64748b; margin-top: 2px;" title="<?= esc($s['keperluan'] ?? '') ?>">
                                        <?= esc($s['keperluan'] ?: '-') ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($s['status_surat'] === 'TERBIT'): ?>
                                        <span class="badge-terbit">TERBIT</span>
                                    <?php else: ?>
                                        <span class="badge-batal">DIBATALKAN</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div class="aksi-grup">
                                        <a href="<?= site_url('admin/surat/cetak/' . $s['id']) ?>" target="_blank" class="btn-ikon-aksi cetak" title="Cetak Surat">
                                            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                        </a>

                                        <?php if (punya_akses('surat', 'ubah')): ?>
                                            <a href="<?= site_url('admin/surat/ubah/' . $s['id']) ?>" class="btn-ikon-aksi ubah" title="Ubah Surat">
                                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                            </a>

                                            <?php if ($s['status_surat'] === 'TERBIT'): ?>
                                                <form method="post" action="<?= site_url('admin/surat/batalkan/' . $s['id']) ?>" style="display: inline; margin: 0;" onsubmit="return confirm('Batalkan surat nomor <?= esc($s['nomor_surat'], 'js') ?>? Status QR verifikasi akan berubah menjadi DIBATALKAN.');">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn-ikon-aksi batal" title="Batalkan Surat">
                                                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php if (punya_akses('surat', 'hapus')): ?>
                                            <form method="post" action="<?= site_url('admin/surat/hapus/' . $s['id']) ?>" style="display: inline; margin: 0;" onsubmit="return confirm('Hapus permanen arsip surat nomor <?= esc($s['nomor_surat'], 'js') ?>?');">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn-ikon-aksi hapus" title="Hapus Arsip">
                                                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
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

        <div id="wrapPagerSurat">
            <?php if ($pager->getPageCount('surat') > 1): ?>
                <div class="surat-pager-footer">
                    <div class="surat-pager-info">
                        Menampilkan halaman <?= $pager->getCurrentPage('surat') ?> dari <?= $pager->getPageCount('surat') ?>
                    </div>
                    <div class="surat-pager-links">
                        <?= $pager->links('surat', 'default_full') ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
(function () {
    function initArsipSuratKeluar() {
        const formFilter      = document.getElementById('formFilterArsipSurat');
        const panelFilter     = document.getElementById('panelFilterSurat');
        const btnToggleFilter = document.getElementById('btnToggleFilterSurat');
        const badgeAktif      = document.getElementById('badgeFilterAktifSurat');
        const inputQ          = document.getElementById('filterQ');
        const btnClearSearch  = document.getElementById('btnClearSearchSurat');
        const statusLive      = document.getElementById('statusLiveSearchSurat');
        const inputPerPage    = document.getElementById('inputPerPageSurat');
        const selectJenis     = document.getElementById('filterJenis');
        const selectDusun     = document.getElementById('filterDusun');
        const selectStatus    = document.getElementById('filterStatus');
        const inputTglDari    = document.getElementById('filterTglDari');
        const inputTglSampai  = document.getElementById('filterTglSampai');
        const btnResetFilter  = document.getElementById('btnResetFilterSurat');
        const wrapLimit       = document.getElementById('wrapLimitSurat');
        const tbodySurat      = document.getElementById('tbodyArsipSurat');
        const wrapPager       = document.getElementById('wrapPagerSurat');

        let timerDebounce = null;
        let timerStatus   = null;
        let abortCtrl     = null;

        window.toggleFilterArsipSurat = function () {
            if (!panelFilter) return;
            const terbuka = panelFilter.classList.toggle('terbuka');
            if (btnToggleFilter) {
                btnToggleFilter.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
            }
        };

        if (btnToggleFilter) {
            btnToggleFilter.addEventListener('click', window.toggleFilterArsipSurat);
        }

        function sinkronBatasTanggal() {
            if (!inputTglDari || !inputTglSampai) return;
            inputTglSampai.min = inputTglDari.value || '';
            inputTglDari.max   = inputTglSampai.value || '';
        }

        function perbaruiIndikatorFilter() {
            const adaQ = inputQ && inputQ.value.trim() !== '';
            if (btnClearSearch) {
                btnClearSearch.style.display = adaQ ? 'inline-flex' : 'none';
            }

            const adaLanjutan = Boolean(
                (selectJenis && selectJenis.value !== '')
                || (selectDusun && !selectDusun.disabled && selectDusun.value !== '')
                || (selectStatus && selectStatus.value !== '')
                || (inputTglDari && inputTglDari.value !== '')
                || (inputTglSampai && inputTglSampai.value !== '')
            );

            if (badgeAktif) {
                badgeAktif.style.display = (adaQ || adaLanjutan) ? '' : 'none';
            }
        }

        function bangunUrlFilter(urlOverride) {
            if (urlOverride) {
                return new URL(urlOverride, window.location.origin);
            }
            const baseUrl = new URL(
                (formFilter && formFilter.getAttribute('action')) || window.location.pathname,
                window.location.origin
            );
            if (formFilter) {
                const params = new URLSearchParams(new FormData(formFilter));
                params.delete('page_surat');
                baseUrl.search = params.toString();
            }
            return baseUrl;
        }

        async function muatDataArsipSurat(urlOverride) {
            if (!tbodySurat) return;

            if (abortCtrl) {
                abortCtrl.abort();
            }
            abortCtrl = new AbortController();

            const targetUrl = bangunUrlFilter(urlOverride);

            if (statusLive) {
                clearTimeout(timerStatus);
                statusLive.textContent = 'Mencari...';
            }
            tbodySurat.style.opacity = '0.55';
            tbodySurat.style.transition = 'opacity 0.15s ease';

            try {
                const respon = await fetch(targetUrl.toString(), {
                    method: 'GET',
                    credentials: 'same-origin',
                    signal: abortCtrl.signal,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!respon.ok) {
                    throw new Error('HTTP ' + respon.status);
                }

                const htmlText  = await respon.text();
                const docBaru   = new DOMParser().parseFromString(htmlText, 'text/html');
                const tbodyBaru = docBaru.querySelector('#tbodyArsipSurat');

                if (!tbodyBaru) {
                    window.location.href = targetUrl.toString();
                    return;
                }

                tbodySurat.innerHTML = tbodyBaru.innerHTML;

                const pagerBaru = docBaru.querySelector('#wrapPagerSurat');
                if (pagerBaru && wrapPager) {
                    wrapPager.innerHTML = pagerBaru.innerHTML;
                }

                const limitBaru = docBaru.querySelector('#wrapLimitSurat');
                if (limitBaru && wrapLimit) {
                    wrapLimit.innerHTML = limitBaru.innerHTML;
                }

                const perPageParam = targetUrl.searchParams.get('per_page');
                if (perPageParam && inputPerPage) {
                    inputPerPage.value = perPageParam;
                }

                perbaruiIndikatorFilter();

                if (typeof window.renderIkon === 'function') {
                    window.renderIkon(tbodySurat);
                }

                if (window.history && typeof window.history.replaceState === 'function') {
                    window.history.replaceState({ pjaxUrl: targetUrl.toString() }, document.title, targetUrl.toString());
                }

                if (statusLive) {
                    statusLive.textContent = 'Selesai';
                    timerStatus = setTimeout(function () {
                        statusLive.textContent = '';
                    }, 1200);
                }
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                if (statusLive) {
                    statusLive.textContent = 'Gagal memuat';
                }
            } finally {
                tbodySurat.style.opacity = '1';
            }
        }

        if (inputQ) {
            inputQ.addEventListener('input', function () {
                perbaruiIndikatorFilter();
                clearTimeout(timerDebounce);
                if (statusLive) {
                    clearTimeout(timerStatus);
                    statusLive.textContent = 'Mengetik...';
                }
                timerDebounce = setTimeout(function () {
                    muatDataArsipSurat();
                }, 300);
            });
        }

        if (btnClearSearch && inputQ) {
            btnClearSearch.addEventListener('click', function () {
                clearTimeout(timerDebounce);
                inputQ.value = '';
                perbaruiIndikatorFilter();
                inputQ.focus();
                muatDataArsipSurat();
            });
        }

        [selectJenis, selectDusun, selectStatus, inputTglDari, inputTglSampai].forEach(function (el) {
            if (!el) return;
            el.addEventListener('change', function () {
                sinkronBatasTanggal();
                perbaruiIndikatorFilter();
                clearTimeout(timerDebounce);
                muatDataArsipSurat();
            });
        });

        if (formFilter) {
            formFilter.addEventListener('submit', function (e) {
                e.preventDefault();
                clearTimeout(timerDebounce);
                sinkronBatasTanggal();
                perbaruiIndikatorFilter();
                muatDataArsipSurat();
            });
        }

        if (btnResetFilter) {
            btnResetFilter.addEventListener('click', function (e) {
                e.preventDefault();
                clearTimeout(timerDebounce);
                if (inputQ) inputQ.value = '';
                if (selectJenis) selectJenis.value = '';
                if (selectDusun && !selectDusun.disabled) selectDusun.value = '';
                if (selectStatus) selectStatus.value = '';
                if (inputTglDari) inputTglDari.value = '';
                if (inputTglSampai) inputTglSampai.value = '';
                sinkronBatasTanggal();
                perbaruiIndikatorFilter();
                muatDataArsipSurat();
            });
        }

        if (wrapLimit) {
            wrapLimit.addEventListener('click', function (e) {
                const link = e.target.closest('a.btn-limit');
                if (!link) return;
                e.preventDefault();
                clearTimeout(timerDebounce);
                const lim = link.getAttribute('data-limit');
                if (lim && inputPerPage) {
                    inputPerPage.value = lim;
                }
                muatDataArsipSurat(link.href);
            });
        }

        if (wrapPager) {
            wrapPager.addEventListener('click', function (e) {
                const link = e.target.closest('a');
                if (!link || !link.href) return;
                e.preventDefault();
                clearTimeout(timerDebounce);
                muatDataArsipSurat(link.href);
            });
        }

        sinkronBatasTanggal();
        perbaruiIndikatorFilter();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initArsipSuratKeluar);
    } else {
        initArsipSuratKeluar();
    }
})();
</script>
<?= $this->endSection() ?>
