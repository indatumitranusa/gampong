<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$slug        = $meta['slug'];
$sebutan     = esc($sebutanDesa ?? 'Gampong');
$kades       = esc($sebutanKades ?? 'Keuchik');
$queryEkstra = $slug === 'agenda' ? ('?tab=' . esc($tabAgenda)) : '';
$tahunOpsi   = range((int) date('Y') + 1, (int) date('Y') - 10);

$fmtTgl = static function (?string $tgl): string {
    $tgl = trim((string) $tgl);
    if ($tgl === '' || $tgl === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($tgl);
    if ($ts === false) {
        return esc($tgl);
    }
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    return date('d', $ts) . ' ' . ($bulan[(int) date('n', $ts)] ?? date('m', $ts)) . ' ' . date('Y', $ts);
};

$totalEntri  = count($rows);
$totalAuto   = 0;
$totalManual = 0;
$totalLuas   = 0.0;
$totalNilai  = 0.0;

foreach ($rows as $itemRow) {
    if (($itemRow['sumber_modul'] ?? 'manual') !== 'manual') {
        $totalAuto++;
    } else {
        $totalManual++;
    }
    if (isset($itemRow['luas_m2'])) {
        $totalLuas += (float) $itemRow['luas_m2'];
    }
    if (isset($itemRow['nilai_perolehan'])) {
        $totalNilai += (float) $itemRow['nilai_perolehan'];
    }
}
?>

<style>
    /* Bar Navigasi Antar Buku */
    .buku-switcher-kartu {
        background: #ffffff;
        border: 1px solid var(--warna-garis, #e2e8f0);
        border-radius: 12px;
        padding: 10px 14px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .buku-pills-scroll {
        display: flex;
        align-items: center;
        gap: 6px;
        overflow-x: auto;
        flex: 1;
        min-width: 0;
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    .buku-pills-scroll::-webkit-scrollbar {
        display: none;
    }
    .buku-pill {
        white-space: nowrap;
        padding: 6px 11px;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #475569;
        transition: all 0.15s ease;
    }
    .buku-pill:hover {
        background: #f0fdfa;
        border-color: #99f6e4;
        color: var(--warna-utama, #0f766e);
    }
    .buku-pill.aktif {
        background: var(--warna-utama, #0f766e);
        border-color: var(--warna-utama, #0f766e);
        color: #ffffff;
    }

    /* Ringkasan Statistik Register */
    .buku-stat-strip {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }
    .buku-stat-item {
        background: #ffffff;
        border: 1px solid var(--warna-garis, #e2e8f0);
        border-radius: 10px;
        padding: 12px 15px;
    }
    .buku-stat-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .buku-stat-nilai {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
        margin-top: 3px;
        line-height: 1.2;
    }
    .buku-stat-ket {
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 2px;
    }

    /* Tab Agenda Surat */
    .agenda-tab-bar {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 10px;
        gap: 4px;
        border: 1px solid #e2e8f0;
    }
    .agenda-tab-link {
        padding: 7px 14px;
        border-radius: 7px;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        color: #475569;
        transition: all 0.15s ease;
    }
    .agenda-tab-link:hover {
        color: #0f172a;
    }
    .agenda-tab-link.aktif {
        background: #ffffff;
        color: var(--warna-utama, #0f766e);
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
    }

    /* Penyempurnaan Tabel Register */
    .tabel-register {
        width: 100%;
        border-collapse: collapse;
    }
    .tabel-register th {
        background: #f8fafc;
        color: #334155;
        font-size: 0.77rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 11px 12px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
        white-space: nowrap;
    }
    .tabel-register td {
        padding: 11px 12px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-size: 0.84rem;
        color: #1e293b;
        line-height: 1.45;
    }
    .tabel-register tbody tr:hover {
        background: #f8fafc;
    }
    .sel-utama {
        font-weight: 600;
        color: #0f172a;
    }
    .sel-sub {
        font-size: 0.77rem;
        color: #64748b;
        margin-top: 2px;
    }
    .sel-angka {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .sel-tengah {
        text-align: center;
    }
    .sel-nowrap {
        white-space: nowrap;
    }
    .aksi-grup-sel {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
        white-space: nowrap;
    }

    /* Modal Form Buku Administrasi */
    #modalFormBuku.buku-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.58);
        backdrop-filter: blur(2px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        z-index: 99990;
        box-sizing: border-box;
    }
    #modalFormBuku.buku-modal-backdrop.terbuka {
        display: flex;
    }
    #modalFormBuku .buku-modal-box {
        width: 100%;
        max-width: 740px;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.32);
        overflow: hidden;
        box-sizing: border-box;
    }
    #modalFormBuku .buku-modal-head {
        flex-shrink: 0;
        padding: 15px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    #modalFormBuku #formEntriBuku {
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        min-height: 0;
        overflow: hidden;
        margin: 0;
    }
    #modalFormBuku .buku-modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        gap: 13px;
        box-sizing: border-box;
    }
    #modalFormBuku .buku-modal-body .form-grup {
        display: flex;
        flex-direction: column;
        margin-bottom: 0;
        min-width: 0;
    }
    #modalFormBuku .buku-modal-body .form-label {
        display: block;
        font-size: 0.81rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 5px;
        line-height: 1.3;
    }
    #modalFormBuku .buku-modal-body .form-kontrol {
        display: block;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        font-family: inherit;
        font-size: 0.85rem;
        line-height: 1.4;
        color: #0f172a;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 7px 11px;
        margin: 0;
    }
    #modalFormBuku .buku-modal-body select.form-kontrol,
    #modalFormBuku .buku-modal-body input.form-kontrol {
        height: 38px;
        min-height: 38px;
    }
    #modalFormBuku .buku-modal-body textarea.form-kontrol {
        height: auto;
        min-height: 70px;
        resize: vertical;
    }
    #modalFormBuku .buku-modal-body .form-kontrol:focus {
        outline: none;
        border-color: var(--warna-utama, #0f766e);
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.14);
    }
    #modalFormBuku .buku-modal-foot {
        flex-shrink: 0;
        padding: 13px 20px;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        display: flex;
        justify-content: flex-end;
        gap: 8px;
    }
    #modalFormBuku .buku-form-seksi {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #0f766e;
        padding-bottom: 4px;
        border-bottom: 1px dashed #cbd5e1;
        margin-top: 4px;
    }
    #modalFormBuku .buku-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    #modalFormBuku .buku-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }
    #modalFormBuku .buku-grid-4 {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }
    #modalFormBuku .buku-grid-2 > *,
    #modalFormBuku .buku-grid-3 > *,
    #modalFormBuku .buku-grid-4 > * {
        min-width: 0;
    }
    @media (max-width: 640px) {
        #modalFormBuku .buku-grid-2,
        #modalFormBuku .buku-grid-3 {
            grid-template-columns: 1fr;
        }
        #modalFormBuku .buku-grid-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
</style>

<!-- Bar Navigasi Cepat Antar 9 Buku -->
<div class="buku-switcher-kartu">
    <a href="<?= site_url('admin/buku-administrasi') ?>" class="tombol tombol-netral tombol-kecil" style="flex-shrink: 0;">
        &larr; Daftar Buku
    </a>
    <div class="buku-pills-scroll">
        <?php foreach ($daftarBuku as $sItem => $mItem): ?>
            <a href="<?= site_url('admin/buku-administrasi/buku/' . $sItem) ?>" class="buku-pill <?= $sItem === $slug ? 'aktif' : '' ?>">
                <?= esc($mItem['kode'] . ' · ' . $mItem['singkat']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Header Judul & Tombol Aksi Utama -->
<div class="flex-antara" style="margin-bottom: 16px;">
    <div>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span class="lencana lencana-hijau"><?= esc($meta['kode']) ?></span>
            <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks); margin: 0;">
                <?= esc($meta['judul']) ?>
            </h2>
        </div>
        <p style="font-size: 0.84rem; color: var(--warna-redup); margin: 4px 0 0;">
            <?= esc($meta['deskripsi']) ?>
        </p>
    </div>

    <div class="grup-tombol">
        <?php if (! empty($meta['auto_sync'])): ?>
            <form method="post" action="<?= site_url('admin/buku-administrasi/sinkron') ?>" style="display: inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="redirect_to" value="<?= esc(current_url() . $queryEkstra) ?>">
                <button type="submit" class="tombol tombol-garis tombol-kecil">Sinkron Ulang</button>
            </form>
        <?php endif; ?>

        <a id="btnCetakBuku" href="<?= site_url('admin/buku-administrasi/cetak/' . $slug . $queryEkstra . ($tahunFilter !== '' ? ($queryEkstra !== '' ? '&' : '?') . 'tahun=' . esc($tahunFilter) : '')) ?>" target="_blank" class="tombol tombol-garis tombol-kecil">
            Cetak Resmi
        </a>

        <a id="btnEksporBuku" href="<?= site_url('admin/buku-administrasi/ekspor-excel/' . $slug . $queryEkstra) ?>" class="tombol tombol-netral tombol-kecil">
            Ekspor Excel
        </a>

        <?php if ($bisaTambah): ?>
            <button type="button" id="btnTambahEntriBuku" class="tombol tombol-utama tombol-kecil">
                + Tambah Catatan
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Ringkasan Statistik Buku -->
<div id="stripStatBuku" class="buku-stat-strip">
    <div class="buku-stat-item">
        <div class="buku-stat-label">Total Catatan Ditampilkan</div>
        <div class="buku-stat-nilai"><?= number_format($totalEntri, 0, ',', '.') ?></div>
        <div class="buku-stat-ket"><?= $tahunFilter !== '' ? 'Filter Tahun ' . esc($tahunFilter) : 'Seluruh periode tersimpan' ?></div>
    </div>

    <?php if (in_array($slug, ['tanah-kas-desa', 'tanah-di-desa'], true)): ?>
        <div class="buku-stat-item">
            <div class="buku-stat-label">Total Luas Tercatat</div>
            <div class="buku-stat-nilai"><?= number_format($totalLuas, 2, ',', '.') ?> m&sup2;</div>
            <div class="buku-stat-ket">Setara <?= number_format($totalLuas / 10000, 4, ',', '.') ?> Hektar</div>
        </div>
    <?php elseif ($slug === 'inventaris-desa'): ?>
        <div class="buku-stat-item">
            <div class="buku-stat-label">Total Nilai Perolehan</div>
            <div class="buku-stat-nilai">Rp <?= number_format($totalNilai, 0, ',', '.') ?></div>
            <div class="buku-stat-ket">Akumulasi nilai aset terfilter</div>
        </div>
    <?php elseif (! empty($meta['auto_sync'])): ?>
        <div class="buku-stat-item">
            <div class="buku-stat-label">Sinkronisasi Otomatis</div>
            <div class="buku-stat-nilai"><?= number_format($totalAuto, 0, ',', '.') ?></div>
            <div class="buku-stat-ket"><?= number_format($totalManual, 0, ',', '.') ?> entri input manual</div>
        </div>
    <?php endif; ?>

    <div class="buku-stat-item">
        <div class="buku-stat-label">Standar Regulasi</div>
        <div class="buku-stat-nilai" style="font-size: 1rem; padding-top: 3px;">Permendagri 47/2016</div>
        <div class="buku-stat-ket">Format Register <?= esc($meta['kode']) ?></div>
    </div>
</div>

<!-- Kartu Utama: Tab Agenda (jika ada), Filter, & Tabel Register -->
<div class="kartu">
    <?php if ($slug === 'agenda'): ?>
        <div class="kartu-header" style="margin-bottom: 14px;">
            <div class="agenda-tab-bar">
                <a href="<?= site_url('admin/buku-administrasi/buku/agenda?tab=keluar') ?>" class="agenda-tab-link <?= $tabAgenda === 'keluar' ? 'aktif' : '' ?>">
                    Agenda Surat Keluar (<?= (int) $jumlahKeluar ?>) &bull; Otomatis Pelayanan Surat
                </a>
                <a href="<?= site_url('admin/buku-administrasi/buku/agenda?tab=masuk') ?>" class="agenda-tab-link <?= $tabAgenda === 'masuk' ? 'aktif' : '' ?>">
                    Agenda Surat Masuk (<?= (int) $jumlahMasuk ?>)
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Bilah Penyaringan Live -->
    <form id="formFilterBuku" method="get" action="<?= site_url('admin/buku-administrasi/buku/' . $slug) ?>" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 16px;">
        <?php if ($slug === 'agenda'): ?>
            <input type="hidden" name="tab" value="<?= esc($tabAgenda) ?>">
        <?php endif; ?>

        <select id="selectTahunBuku" name="tahun" class="form-kontrol" style="width: 150px;">
            <option value="">Semua Tahun</option>
            <?php foreach ($tahunOpsi as $th): ?>
                <option value="<?= $th ?>" <?= (string) $th === $tahunFilter ? 'selected' : '' ?>>Tahun <?= $th ?></option>
            <?php endforeach; ?>
        </select>

        <div style="position: relative; flex: 1; min-width: 230px; display: flex; align-items: center;">
            <input type="text" id="inputCariLiveBuku" name="q" value="<?= esc($kataKunci) ?>" placeholder="Ketik untuk mencari nomor, nama, tentang, lokasi, atau keterangan..." class="form-kontrol" style="width: 100%; padding-right: 88px;" data-no-format autocomplete="off">
            <span id="statusCariLiveBuku" style="position: absolute; right: 11px; font-size: 0.74rem; font-weight: 600; color: var(--warna-utama, #0f766e); pointer-events: none;"></span>
        </div>

        <button type="submit" class="tombol tombol-utama tombol-kecil">Saring Data</button>
        <a
            id="btnResetFilterBuku"
            href="<?= site_url('admin/buku-administrasi/buku/' . $slug . $queryEkstra) ?>"
            class="tombol tombol-netral tombol-kecil"
            style="<?= ($tahunFilter !== '' || $kataKunci !== '') ? '' : 'display: none;' ?>"
        >
            Reset
        </a>
    </form>

    <!-- Tabel Register Terstruktur -->
    <div class="tabel-responsif">
        <table class="tabel-register">
            <thead>
                <?php if ($slug === 'peraturan-desa'): ?>
                    <tr>
                        <th class="sel-tengah" style="width: 44px;">No</th>
                        <th style="min-width: 195px;">Jenis &amp; Nomor Ditetapkan</th>
                        <th style="min-width: 240px;">Tentang &amp; Uraian Singkat</th>
                        <th style="min-width: 175px;">Kesepakatan &amp; Pelaporan</th>
                        <th style="min-width: 165px;">Pengundangan</th>
                        <th style="min-width: 140px;">Keterangan</th>
                        <th style="width: 125px; text-align: right;">Aksi</th>
                    </tr>
                <?php elseif ($slug === 'keputusan-kades'): ?>
                    <tr>
                        <th class="sel-tengah" style="width: 44px;">No</th>
                        <th style="min-width: 185px;">Nomor &amp; Tgl Keputusan</th>
                        <th style="min-width: 260px;">Tentang &amp; Uraian Singkat</th>
                        <th style="min-width: 175px;">Nomor &amp; Tgl Dilaporkan</th>
                        <th style="min-width: 150px;">Keterangan</th>
                        <th style="width: 125px; text-align: right;">Aksi</th>
                    </tr>
                <?php elseif ($slug === 'inventaris-desa'): ?>
                    <tr>
                        <th class="sel-tengah" style="width: 44px;">No</th>
                        <th style="min-width: 110px;">Tahun &amp; Kode</th>
                        <th style="min-width: 200px;">Jenis Barang / Bangunan</th>
                        <th style="min-width: 175px;">Asal Perolehan</th>
                        <th style="min-width: 125px;">Awal Tahun</th>
                        <th style="min-width: 115px;">Penghapusan</th>
                        <th style="min-width: 125px;">Akhir Tahun</th>
                        <th class="sel-angka" style="min-width: 135px;">Nilai (Rp)</th>
                        <th style="width: 125px; text-align: right;">Aksi</th>
                    </tr>
                <?php elseif ($slug === 'aparat-desa'): ?>
                    <tr>
                        <th class="sel-tengah" style="width: 44px;">No</th>
                        <th style="min-width: 205px;">Nama Lengkap &amp; NIAP/NIP</th>
                        <th style="min-width: 155px;">L/P &amp; Kelahiran</th>
                        <th style="min-width: 185px;">Jabatan &amp; Pendidikan</th>
                        <th style="min-width: 170px;">SK Pengangkatan</th>
                        <th style="min-width: 125px;">Sumber</th>
                        <th style="width: 125px; text-align: right;">Aksi</th>
                    </tr>
                <?php elseif ($slug === 'tanah-kas-desa'): ?>
                    <tr>
                        <th class="sel-tengah" style="width: 44px;">No</th>
                        <th style="min-width: 195px;">Asal Tanah &amp; Sertifikat</th>
                        <th class="sel-angka" style="min-width: 115px;">Luas (m&sup2;)</th>
                        <th style="min-width: 180px;">Perolehan &amp; Jenis TKD</th>
                        <th style="min-width: 135px;">Patok &amp; Papan</th>
                        <th style="min-width: 200px;">Lokasi &amp; Peruntukan</th>
                        <th style="width: 125px; text-align: right;">Aksi</th>
                    </tr>
                <?php elseif ($slug === 'tanah-di-desa'): ?>
                    <tr>
                        <th class="sel-tengah" style="width: 44px;">No</th>
                        <th style="min-width: 195px;">Nama Pemilik</th>
                        <th class="sel-angka" style="min-width: 115px;">Luas (m&sup2;)</th>
                        <th style="min-width: 145px;">Status Hak</th>
                        <th style="min-width: 150px;">Penggunaan Tanah</th>
                        <th style="min-width: 195px;">No. Sertifikat &amp; Lokasi</th>
                        <th style="min-width: 160px;">Mutasi &amp; Keterangan</th>
                        <th style="width: 125px; text-align: right;">Aksi</th>
                    </tr>
                <?php elseif ($slug === 'agenda'): ?>
                    <tr>
                        <th class="sel-tengah" style="width: 44px;">No</th>
                        <th style="min-width: 120px;">Tgl <?= $tabAgenda === 'masuk' ? 'Terima' : 'Kirim' ?></th>
                        <th style="min-width: 185px;">Nomor &amp; Tgl Surat</th>
                        <th style="min-width: 195px;"><?= $tabAgenda === 'masuk' ? 'Pengirim' : 'Ditujukan Kepada' ?></th>
                        <th style="min-width: 245px;">Isi Singkat / Perihal</th>
                        <th style="min-width: 155px;">Sumber &amp; Ket.</th>
                        <th style="width: 125px; text-align: right;">Aksi</th>
                    </tr>
                <?php elseif ($slug === 'ekspedisi'): ?>
                    <tr>
                        <th class="sel-tengah" style="width: 44px;">No</th>
                        <th style="min-width: 120px;">Tgl Kirim</th>
                        <th style="min-width: 185px;">Nomor &amp; Tgl Surat</th>
                        <th style="min-width: 235px;">Isi Singkat Surat</th>
                        <th style="min-width: 185px;">Ditujukan Kepada</th>
                        <th style="min-width: 165px;">Penerima &amp; Tgl Terima</th>
                        <th style="min-width: 120px;">Sumber</th>
                        <th style="width: 125px; text-align: right;">Aksi</th>
                    </tr>
                <?php elseif ($slug === 'lembaran-desa'): ?>
                    <tr>
                        <th class="sel-tengah" style="width: 44px;">No</th>
                        <th style="min-width: 155px;">Jenis Pengundangan</th>
                        <th style="min-width: 185px;">Nomor &amp; Tgl Diundangkan</th>
                        <th style="min-width: 245px;">Tentang</th>
                        <th style="min-width: 185px;">Nomor &amp; Tgl Ditetapkan</th>
                        <th style="min-width: 140px;">Keterangan</th>
                        <th style="width: 125px; text-align: right;">Aksi</th>
                    </tr>
                <?php endif; ?>
            </thead>
            <tbody id="tbodyBukuAdministrasi">
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 32px 16px; color: var(--warna-redup);">
                            Belum ada catatan pada <strong><?= esc($meta['judul']) ?></strong>. Klik <strong>+ Tambah Catatan</strong> untuk mulai mengisi register.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $idx => $r): ?>
                        <?php
                        $isAuto  = ($r['sumber_modul'] ?? 'manual') !== 'manual';
                        $jsonRow = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td class="sel-tengah" style="color: #64748b; font-weight: 600;"><?= $idx + 1 ?></td>

                            <?php if ($slug === 'peraturan-desa'): ?>
                                <td>
                                    <span class="lencana lencana-abu" style="margin-bottom: 4px;"><?= esc($r['jenis_peraturan']) ?></span>
                                    <div class="sel-utama"><?= esc($r['nomor_ditetapkan']) ?></div>
                                    <div class="sel-sub">Tgl: <?= $fmtTgl($r['tanggal_ditetapkan']) ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['tentang']) ?></div>
                                    <?php if (! empty($r['uraian_singkat'])): ?>
                                        <div class="sel-sub"><?= esc($r['uraian_singkat']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="sel-sub">Sepakat: <strong><?= $fmtTgl($r['tanggal_kesepakatan'] ?? '') ?></strong></div>
                                    <div class="sel-sub">Lapor: <?= esc($r['nomor_dilaporkan'] ?: '-') ?> <?= ! empty($r['tanggal_dilaporkan']) ? '(' . $fmtTgl($r['tanggal_dilaporkan']) . ')' : '' ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nomor_diundangkan'] ?: '-') ?></div>
                                    <div class="sel-sub"><?= $fmtTgl($r['tanggal_diundangkan'] ?? '') ?></div>
                                </td>
                                <td><?= esc($r['keterangan'] ?: '-') ?></td>

                            <?php elseif ($slug === 'keputusan-kades'): ?>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nomor_keputusan']) ?></div>
                                    <div class="sel-sub">Tgl: <?= $fmtTgl($r['tanggal_keputusan']) ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['tentang']) ?></div>
                                    <?php if (! empty($r['uraian_singkat'])): ?>
                                        <div class="sel-sub"><?= esc($r['uraian_singkat']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nomor_dilaporkan'] ?: '-') ?></div>
                                    <div class="sel-sub"><?= $fmtTgl($r['tanggal_dilaporkan'] ?? '') ?></div>
                                </td>
                                <td><?= esc($r['keterangan'] ?: '-') ?></td>

                            <?php elseif ($slug === 'inventaris-desa'): ?>
                                <?php $totalAsal = (int)$r['asal_dibeli_sendiri'] + (int)$r['asal_bantuan_pemerintah'] + (int)$r['asal_bantuan_provinsi'] + (int)$r['asal_bantuan_kabkota'] + (int)$r['asal_sumbangan']; ?>
                                <td>
                                    <div class="sel-utama"><?= esc($r['tahun_anggaran']) ?></div>
                                    <div class="sel-sub">Kode: <?= esc($r['kode_barang'] ?: '-') ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['jenis_barang']) ?></div>
                                    <?php if (! empty($r['keterangan'])): ?>
                                        <div class="sel-sub"><?= esc($r['keterangan']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= $totalAsal ?> Unit</div>
                                    <div class="sel-sub">Sendiri: <?= (int)$r['asal_dibeli_sendiri'] ?> &bull; Bantuan: <?= $totalAsal - (int)$r['asal_dibeli_sendiri'] ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama">Baik: <?= (int)$r['awal_baik'] ?></div>
                                    <div class="sel-sub">Rusak: <?= (int)$r['awal_rusak'] ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= (int)$r['hapus_rusak'] + (int)$r['hapus_dijual'] + (int)$r['hapus_disumbangkan'] ?> Unit</div>
                                    <div class="sel-sub">Dihapuskan</div>
                                </td>
                                <td>
                                    <div class="sel-utama" style="color: #0f766e;">Baik: <?= (int)$r['akhir_baik'] ?></div>
                                    <div class="sel-sub">Rusak: <?= (int)$r['akhir_rusak'] ?></div>
                                </td>
                                <td class="sel-angka">
                                    <div class="sel-utama"><?= number_format((float)$r['nilai_perolehan'], 0, ',', '.') ?></div>
                                </td>

                            <?php elseif ($slug === 'aparat-desa'): ?>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nama_lengkap']) ?></div>
                                    <div class="sel-sub">NIAP: <?= esc($r['niap'] ?: '-') ?> &bull; NIP: <?= esc($r['nip'] ?: '-') ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['jenis_kelamin']) ?></div>
                                    <div class="sel-sub"><?= esc($r['tempat_lahir'] ?: '-') ?><?= ! empty($r['tanggal_lahir']) ? ', ' . $fmtTgl($r['tanggal_lahir']) : '' ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['jabatan']) ?></div>
                                    <div class="sel-sub">Pendidikan: <?= esc($r['pendidikan_terakhir'] ?: '-') ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nomor_pengangkatan'] ?: '-') ?></div>
                                    <div class="sel-sub"><?= $fmtTgl($r['tanggal_pengangkatan'] ?? '') ?></div>
                                </td>
                                <td>
                                    <span class="lencana <?= $isAuto ? 'lencana-hijau' : 'lencana-abu' ?>">
                                        <?= $isAuto ? 'Auto Perangkat' : 'Manual' ?>
                                    </span>
                                </td>

                            <?php elseif ($slug === 'tanah-kas-desa'): ?>
                                <td>
                                    <div class="sel-utama"><?= esc($r['asal_tanah']) ?></div>
                                    <div class="sel-sub">No: <?= esc($r['nomor_sertifikat'] ?: '-') ?> (Kelas <?= esc($r['kelas_tanah'] ?: '-') ?>)</div>
                                </td>
                                <td class="sel-angka">
                                    <div class="sel-utama"><?= number_format((float)$r['luas_m2'], 2, ',', '.') ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['jenis_tkd']) ?></div>
                                    <div class="sel-sub"><?= esc($r['perolehan_sumber']) ?> &bull; <?= $fmtTgl($r['tanggal_perolehan'] ?? '') ?></div>
                                </td>
                                <td>
                                    <div class="sel-sub">Patok: <strong><?= esc($r['patok_batas']) ?></strong></div>
                                    <div class="sel-sub">Papan: <strong><?= esc($r['papan_nama']) ?></strong></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['lokasi']) ?></div>
                                    <div class="sel-sub">Peruntukan: <?= esc($r['peruntukan'] ?: '-') ?></div>
                                </td>

                            <?php elseif ($slug === 'tanah-di-desa'): ?>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nama_pemilik']) ?></div>
                                    <div class="sel-sub"><?= esc($r['jenis_pemilik']) ?></div>
                                </td>
                                <td class="sel-angka">
                                    <div class="sel-utama"><?= number_format((float)$r['luas_m2'], 2, ',', '.') ?></div>
                                </td>
                                <td>
                                    <span class="lencana lencana-abu"><?= esc($r['status_hak']) ?></span>
                                </td>
                                <td><?= esc($r['penggunaan_tanah']) ?></td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nomor_persil_sertifikat'] ?: '-') ?></div>
                                    <div class="sel-sub"><?= esc($r['lokasi'] ?: '-') ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['mutasi_tanah'] ?: '-') ?></div>
                                    <?php if (! empty($r['keterangan'])): ?>
                                        <div class="sel-sub"><?= esc($r['keterangan']) ?></div>
                                    <?php endif; ?>
                                </td>

                            <?php elseif ($slug === 'agenda'): ?>
                                <td class="sel-nowrap">
                                    <div class="sel-utama"><?= $fmtTgl($r['tanggal_agenda']) ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nomor_surat']) ?></div>
                                    <div class="sel-sub">Tgl Surat: <?= $fmtTgl($r['tanggal_surat']) ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['pengirim_tujuan']) ?></div>
                                </td>
                                <td><?= esc($r['isi_singkat']) ?></td>
                                <td>
                                    <span class="lencana <?= $isAuto ? 'lencana-hijau' : 'lencana-abu' ?>">
                                        <?= $isAuto ? 'Pelayanan Surat' : 'Input Manual' ?>
                                    </span>
                                    <?php if (! empty($r['keterangan'])): ?>
                                        <div class="sel-sub"><?= esc($r['keterangan']) ?></div>
                                    <?php endif; ?>
                                </td>

                            <?php elseif ($slug === 'ekspedisi'): ?>
                                <td class="sel-nowrap">
                                    <div class="sel-utama"><?= $fmtTgl($r['tanggal_pengiriman']) ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nomor_surat']) ?></div>
                                    <div class="sel-sub">Tgl Surat: <?= $fmtTgl($r['tanggal_surat']) ?></div>
                                </td>
                                <td><?= esc($r['isi_singkat']) ?></td>
                                <td><?= esc($r['ditujukan_kepada']) ?></td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nama_penerima'] ?: '-') ?></div>
                                    <div class="sel-sub"><?= $fmtTgl($r['tanggal_diterima'] ?? '') ?></div>
                                </td>
                                <td>
                                    <span class="lencana <?= $isAuto ? 'lencana-hijau' : 'lencana-abu' ?>">
                                        <?= $isAuto ? 'Auto Surat' : 'Manual' ?>
                                    </span>
                                </td>

                            <?php elseif ($slug === 'lembaran-desa'): ?>
                                <td>
                                    <span class="lencana lencana-abu"><?= esc($r['jenis_lembaran']) ?></span>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nomor_diundangkan']) ?></div>
                                    <div class="sel-sub">Tgl: <?= $fmtTgl($r['tanggal_diundangkan']) ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['tentang']) ?></div>
                                </td>
                                <td>
                                    <div class="sel-utama"><?= esc($r['nomor_ditetapkan']) ?></div>
                                    <div class="sel-sub">Tgl: <?= $fmtTgl($r['tanggal_ditetapkan']) ?></div>
                                </td>
                                <td><?= esc($r['keterangan'] ?: '-') ?></td>
                            <?php endif; ?>

                            <td style="text-align: right;">
                                <div class="aksi-grup-sel">
                                    <?php if ($bisaUbah): ?>
                                        <button type="button" class="tombol tombol-garis tombol-kecil btn-ubah-entri-buku" data-row="<?= $jsonRow ?>">
                                            Ubah
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($bisaHapus && ! $isAuto): ?>
                                        <form method="post" action="<?= site_url('admin/buku-administrasi/hapus/' . $slug . '/' . (int) $r['id']) ?>" data-konfirmasi="Hapus entri ini secara permanen dari buku administrasi?" data-konfirmasi-jenis="bahaya" style="margin: 0;">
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

<!-- Modal Tambah / Ubah Catatan Buku Administrasi -->
<div id="modalFormBuku" class="buku-modal-backdrop" role="dialog" aria-modal="true">
    <div class="buku-modal-box">
        <div class="buku-modal-head">
            <div id="judulModalFormBuku" style="font-weight: 700; font-size: 1rem; color: #0f172a;">
                Tambah Catatan <?= esc($meta['singkat']) ?>
            </div>
            <button type="button" id="btnTutupModalBuku" style="background: none; border: none; font-size: 1.45rem; line-height: 1; cursor: pointer; color: #64748b;" aria-label="Tutup">&times;</button>
        </div>

        <form id="formEntriBuku" method="post" action="<?= site_url('admin/buku-administrasi/simpan/' . $slug) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="fieldBukuId" value="0">

            <div class="buku-modal-body">
                <?php if ($slug === 'peraturan-desa'): ?>
                    <div class="buku-form-seksi">Identitas &amp; Penetapan Peraturan</div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Jenis Peraturan</label>
                            <select name="jenis_peraturan" id="f_jenis_peraturan" class="form-kontrol">
                                <option value="Peraturan <?= $sebutan ?>">Peraturan <?= $sebutan ?></option>
                                <option value="Peraturan <?= $kades ?>">Peraturan <?= $kades ?></option>
                                <option value="Peraturan Bersama Kepala <?= $sebutan ?>">Peraturan Bersama Kepala <?= $sebutan ?></option>
                            </select>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Nomor Ditetapkan *</label>
                            <input type="text" name="nomor_ditetapkan" id="f_nomor_ditetapkan" class="form-kontrol" data-no-format required>
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Tanggal Ditetapkan *</label>
                            <input type="date" name="tanggal_ditetapkan" id="f_tanggal_ditetapkan" class="form-kontrol" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Kesepakatan BPD / Tuha Peut</label>
                            <input type="date" name="tanggal_kesepakatan" id="f_tanggal_kesepakatan" class="form-kontrol">
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Tentang *</label>
                        <input type="text" name="tentang" id="f_tentang" class="form-kontrol" required>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Uraian Singkat</label>
                        <textarea name="uraian_singkat" id="f_uraian_singkat" rows="2" class="form-kontrol"></textarea>
                    </div>

                    <div class="buku-form-seksi">Pelaporan &amp; Pengundangan</div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nomor Dilaporkan</label>
                            <input type="text" name="nomor_dilaporkan" id="f_nomor_dilaporkan" class="form-kontrol" data-no-format>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Dilaporkan</label>
                            <input type="date" name="tanggal_dilaporkan" id="f_tanggal_dilaporkan" class="form-kontrol">
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nomor Diundangkan</label>
                            <input type="text" name="nomor_diundangkan" id="f_nomor_diundangkan" class="form-kontrol" data-no-format>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Diundangkan</label>
                            <input type="date" name="tanggal_diundangkan" id="f_tanggal_diundangkan" class="form-kontrol">
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="keterangan" id="f_keterangan" class="form-kontrol">
                    </div>

                <?php elseif ($slug === 'keputusan-kades'): ?>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nomor Keputusan *</label>
                            <input type="text" name="nomor_keputusan" id="f_nomor_keputusan" class="form-kontrol" data-no-format required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Keputusan *</label>
                            <input type="date" name="tanggal_keputusan" id="f_tanggal_keputusan" class="form-kontrol" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Tentang *</label>
                        <input type="text" name="tentang" id="f_tentang" class="form-kontrol" required>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Uraian Singkat</label>
                        <textarea name="uraian_singkat" id="f_uraian_singkat" rows="2" class="form-kontrol"></textarea>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nomor Dilaporkan</label>
                            <input type="text" name="nomor_dilaporkan" id="f_nomor_dilaporkan" class="form-kontrol" data-no-format>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Dilaporkan</label>
                            <input type="date" name="tanggal_dilaporkan" id="f_tanggal_dilaporkan" class="form-kontrol">
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="keterangan" id="f_keterangan" class="form-kontrol">
                    </div>

                <?php elseif ($slug === 'inventaris-desa'): ?>
                    <div class="buku-form-seksi">Identitas Barang / Aset</div>
                    <div class="buku-grid-3">
                        <div class="form-grup">
                            <label class="form-label">Tahun Anggaran *</label>
                            <input type="number" name="tahun_anggaran" id="f_tahun_anggaran" class="form-kontrol" value="<?= date('Y') ?>" required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Kode Barang</label>
                            <input type="text" name="kode_barang" id="f_kode_barang" class="form-kontrol" data-no-format>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Nilai Perolehan (Rp)</label>
                            <input type="number" name="nilai_perolehan" id="f_nilai_perolehan" class="form-kontrol" value="0">
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Jenis Barang / Bangunan *</label>
                        <input type="text" name="jenis_barang" id="f_jenis_barang" class="form-kontrol" required>
                    </div>

                    <div class="buku-form-seksi">Asal Usul Perolehan (Unit)</div>
                    <div class="buku-grid-3">
                        <div class="form-grup">
                            <label class="form-label">Dibeli Sendiri</label>
                            <input type="number" name="asal_dibeli_sendiri" id="f_asal_dibeli_sendiri" class="form-kontrol" value="0" min="0">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Bantuan Pemerintah</label>
                            <input type="number" name="asal_bantuan_pemerintah" id="f_asal_bantuan_pemerintah" class="form-kontrol" value="0" min="0">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Bantuan Provinsi</label>
                            <input type="number" name="asal_bantuan_provinsi" id="f_asal_bantuan_provinsi" class="form-kontrol" value="0" min="0">
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Bantuan Kab/Kota</label>
                            <input type="number" name="asal_bantuan_kabkota" id="f_asal_bantuan_kabkota" class="form-kontrol" value="0" min="0">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Sumbangan</label>
                            <input type="number" name="asal_sumbangan" id="f_asal_sumbangan" class="form-kontrol" value="0" min="0">
                        </div>
                    </div>

                    <div class="buku-form-seksi">Keadaan Awal, Penghapusan &amp; Keadaan Akhir</div>
                    <div class="buku-grid-4">
                        <div class="form-grup">
                            <label class="form-label">Awal Baik</label>
                            <input type="number" name="awal_baik" id="f_awal_baik" class="form-kontrol" value="1" min="0">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Awal Rusak</label>
                            <input type="number" name="awal_rusak" id="f_awal_rusak" class="form-kontrol" value="0" min="0">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Akhir Baik</label>
                            <input type="number" name="akhir_baik" id="f_akhir_baik" class="form-kontrol" value="1" min="0">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Akhir Rusak</label>
                            <input type="number" name="akhir_rusak" id="f_akhir_rusak" class="form-kontrol" value="0" min="0">
                        </div>
                    </div>
                    <div class="buku-grid-3">
                        <div class="form-grup">
                            <label class="form-label">Hapus Rusak</label>
                            <input type="number" name="hapus_rusak" id="f_hapus_rusak" class="form-kontrol" value="0" min="0">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Hapus Dijual</label>
                            <input type="number" name="hapus_dijual" id="f_hapus_dijual" class="form-kontrol" value="0" min="0">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Hapus Disumbangkan</label>
                            <input type="number" name="hapus_disumbangkan" id="f_hapus_disumbangkan" class="form-kontrol" value="0" min="0">
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="keterangan" id="f_keterangan" class="form-kontrol">
                    </div>

                <?php elseif ($slug === 'aparat-desa'): ?>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nama Lengkap &amp; Gelar *</label>
                            <input type="text" name="nama_lengkap" id="f_nama_lengkap" class="form-kontrol input-nama-gelar" required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Jabatan *</label>
                            <input type="text" name="jabatan" id="f_jabatan" class="form-kontrol" required>
                        </div>
                    </div>
                    <div class="buku-grid-3">
                        <div class="form-grup">
                            <label class="form-label">NIAP</label>
                            <input type="text" name="niap" id="f_niap" class="form-kontrol" data-no-format>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">NIP</label>
                            <input type="text" name="nip" id="f_nip" class="form-kontrol" data-no-format>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Jenis Kelamin</label>
                            <select name="jenis_kelamin" id="f_jenis_kelamin" class="form-kontrol">
                                <option value="Laki-laki">Laki-laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                        </div>
                    </div>
                    <div class="buku-grid-3">
                        <div class="form-grup">
                            <label class="form-label">Tempat Lahir</label>
                            <input type="text" name="tempat_lahir" id="f_tempat_lahir" class="form-kontrol">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" id="f_tanggal_lahir" class="form-kontrol">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Pendidikan Terakhir</label>
                            <input type="text" name="pendidikan_terakhir" id="f_pendidikan_terakhir" class="form-kontrol" data-no-format>
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nomor SK Pengangkatan</label>
                            <input type="text" name="nomor_pengangkatan" id="f_nomor_pengangkatan" class="form-kontrol" data-no-format>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal SK Pengangkatan</label>
                            <input type="date" name="tanggal_pengangkatan" id="f_tanggal_pengangkatan" class="form-kontrol">
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nomor SK Pemberhentian</label>
                            <input type="text" name="nomor_pemberhentian" id="f_nomor_pemberhentian" class="form-kontrol" data-no-format>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal SK Pemberhentian</label>
                            <input type="date" name="tanggal_pemberhentian" id="f_tanggal_pemberhentian" class="form-kontrol">
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="keterangan" id="f_keterangan" class="form-kontrol">
                    </div>

                <?php elseif ($slug === 'tanah-kas-desa'): ?>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Asal Tanah Kas <?= $sebutan ?> *</label>
                            <input type="text" name="asal_tanah" id="f_asal_tanah" class="form-kontrol" required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Nomor Sertifikat / Persil / Letter C</label>
                            <input type="text" name="nomor_sertifikat" id="f_nomor_sertifikat" class="form-kontrol" data-no-format>
                        </div>
                    </div>
                    <div class="buku-grid-3">
                        <div class="form-grup">
                            <label class="form-label">Luas (m&sup2;) *</label>
                            <input type="number" step="0.01" name="luas_m2" id="f_luas_m2" class="form-kontrol" required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Kelas Tanah</label>
                            <input type="text" name="kelas_tanah" id="f_kelas_tanah" class="form-kontrol" data-no-format>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Perolehan</label>
                            <input type="date" name="tanggal_perolehan" id="f_tanggal_perolehan" class="form-kontrol">
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Sumber Perolehan TKD</label>
                            <select name="perolehan_sumber" id="f_perolehan_sumber" class="form-kontrol">
                                <option value="Asli Milik <?= $sebutan ?>">Asli Milik <?= $sebutan ?></option>
                                <option value="Bantuan Pemerintah">Bantuan Pemerintah</option>
                                <option value="Bantuan Provinsi">Bantuan Provinsi</option>
                                <option value="Bantuan Kab/Kota">Bantuan Kab/Kota</option>
                                <option value="Lain-lain">Lain-lain</option>
                            </select>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Jenis Tanah Kas</label>
                            <select name="jenis_tkd" id="f_jenis_tkd" class="form-kontrol">
                                <option value="Tanah Darat / Kering">Tanah Darat / Kering</option>
                                <option value="Sawah">Sawah</option>
                                <option value="Tegalan">Tegalan</option>
                                <option value="Kebun">Kebun</option>
                                <option value="Tambak / Kolam">Tambak / Kolam</option>
                            </select>
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Patok Tanda Batas</label>
                            <select name="patok_batas" id="f_patok_batas" class="form-kontrol">
                                <option value="Ada">Ada</option>
                                <option value="Tidak Ada">Tidak Ada</option>
                            </select>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Papan Nama</label>
                            <select name="papan_nama" id="f_papan_nama" class="form-kontrol">
                                <option value="Ada">Ada</option>
                                <option value="Tidak Ada">Tidak Ada</option>
                            </select>
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Lokasi *</label>
                            <input type="text" name="lokasi" id="f_lokasi" class="form-kontrol" required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Peruntukan</label>
                            <input type="text" name="peruntukan" id="f_peruntukan" class="form-kontrol">
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Mutasi / Keterangan</label>
                        <input type="text" name="keterangan" id="f_keterangan" class="form-kontrol">
                    </div>

                <?php elseif ($slug === 'tanah-di-desa'): ?>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nama Perorangan / Badan Hukum *</label>
                            <input type="text" name="nama_pemilik" id="f_nama_pemilik" class="form-kontrol input-nama-gelar" required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Kategori Pemilik</label>
                            <select name="jenis_pemilik" id="f_jenis_pemilik" class="form-kontrol">
                                <option value="Perorangan">Perorangan</option>
                                <option value="Badan Hukum">Badan Hukum</option>
                            </select>
                        </div>
                    </div>
                    <div class="buku-grid-3">
                        <div class="form-grup">
                            <label class="form-label">Luas Tanah (m&sup2;) *</label>
                            <input type="number" step="0.01" name="luas_m2" id="f_luas_m2" class="form-kontrol" required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Status Hak Tanah</label>
                            <select name="status_hak" id="f_status_hak" class="form-kontrol">
                                <option value="HM (Hak Milik)">HM (Hak Milik)</option>
                                <option value="HGB (Hak Guna Bangunan)">HGB (Hak Guna Bangunan)</option>
                                <option value="HP (Hak Pakai)">HP (Hak Pakai)</option>
                                <option value="HGU (Hak Guna Usaha)">HGU (Hak Guna Usaha)</option>
                                <option value="HPL (Hak Pengelolaan)">HPL (Hak Pengelolaan)</option>
                                <option value="MA (Milik Adat)">MA (Milik Adat)</option>
                                <option value="TN (Tanah Negara)">TN (Tanah Negara)</option>
                            </select>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Penggunaan Tanah</label>
                            <select name="penggunaan_tanah" id="f_penggunaan_tanah" class="form-kontrol">
                                <option value="Perumahan">Perumahan</option>
                                <option value="Perdagangan / Jasa">Perdagangan / Jasa</option>
                                <option value="Perkantoran">Perkantoran</option>
                                <option value="Industri">Industri</option>
                                <option value="Fasilitas Umum">Fasilitas Umum</option>
                                <option value="Sawah">Sawah</option>
                                <option value="Tegalan">Tegalan</option>
                                <option value="Perkebunan">Perkebunan</option>
                                <option value="Peternakan / Perikanan">Peternakan / Perikanan</option>
                                <option value="Tanah Kosong">Tanah Kosong</option>
                            </select>
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nomor Sertifikat / Persil</label>
                            <input type="text" name="nomor_persil_sertifikat" id="f_nomor_persil_sertifikat" class="form-kontrol" data-no-format>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Lokasi Dusun / Jalan</label>
                            <input type="text" name="lokasi" id="f_lokasi" class="form-kontrol">
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Mutasi Tanah</label>
                            <input type="text" name="mutasi_tanah" id="f_mutasi_tanah" class="form-kontrol">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Keterangan</label>
                            <input type="text" name="keterangan" id="f_keterangan" class="form-kontrol">
                        </div>
                    </div>

                <?php elseif ($slug === 'agenda'): ?>
                    <input type="hidden" name="jenis_agenda" id="f_jenis_agenda" value="<?= esc($tabAgenda) ?>">
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Tanggal <?= $tabAgenda === 'masuk' ? 'Penerimaan' : 'Pengiriman' ?> *</label>
                            <input type="date" name="tanggal_agenda" id="f_tanggal_agenda" class="form-kontrol" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Surat *</label>
                            <input type="date" name="tanggal_surat" id="f_tanggal_surat" class="form-kontrol" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nomor Surat *</label>
                            <input type="text" name="nomor_surat" id="f_nomor_surat" class="form-kontrol" data-no-format required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label"><?= $tabAgenda === 'masuk' ? 'Instansi / Pengirim *' : 'Ditujukan Kepada *' ?></label>
                            <input type="text" name="pengirim_tujuan" id="f_pengirim_tujuan" class="form-kontrol" required>
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Isi Singkat / Perihal Surat *</label>
                        <textarea name="isi_singkat" id="f_isi_singkat" rows="2" class="form-kontrol" required></textarea>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Keterangan / Disposisi</label>
                        <input type="text" name="keterangan" id="f_keterangan" class="form-kontrol">
                    </div>

                <?php elseif ($slug === 'ekspedisi'): ?>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Tanggal Pengiriman *</label>
                            <input type="date" name="tanggal_pengiriman" id="f_tanggal_pengiriman" class="form-kontrol" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Surat *</label>
                            <input type="date" name="tanggal_surat" id="f_tanggal_surat" class="form-kontrol" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nomor Surat *</label>
                            <input type="text" name="nomor_surat" id="f_nomor_surat" class="form-kontrol" data-no-format required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Ditujukan Kepada *</label>
                            <input type="text" name="ditujukan_kepada" id="f_ditujukan_kepada" class="form-kontrol" required>
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Isi Singkat Surat yang Dikirim *</label>
                        <textarea name="isi_singkat" id="f_isi_singkat" rows="2" class="form-kontrol" required></textarea>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nama Penerima</label>
                            <input type="text" name="nama_penerima" id="f_nama_penerima" class="form-kontrol input-nama-gelar">
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Diterima</label>
                            <input type="date" name="tanggal_diterima" id="f_tanggal_diterima" class="form-kontrol">
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="keterangan" id="f_keterangan" class="form-kontrol">
                    </div>

                <?php elseif ($slug === 'lembaran-desa'): ?>
                    <div class="form-grup">
                        <label class="form-label">Jenis Pengundangan</label>
                        <select name="jenis_lembaran" id="f_jenis_lembaran" class="form-kontrol">
                            <option value="Lembaran <?= $sebutan ?>">Lembaran <?= $sebutan ?> (Peraturan <?= $sebutan ?>)</option>
                            <option value="Berita <?= $sebutan ?>">Berita <?= $sebutan ?> (Peraturan <?= $kades ?>)</option>
                        </select>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nomor Diundangkan *</label>
                            <input type="text" name="nomor_diundangkan" id="f_nomor_diundangkan" class="form-kontrol" data-no-format required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Diundangkan *</label>
                            <input type="date" name="tanggal_diundangkan" id="f_tanggal_diundangkan" class="form-kontrol" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Tentang *</label>
                        <input type="text" name="tentang" id="f_tentang" class="form-kontrol" required>
                    </div>
                    <div class="buku-grid-2">
                        <div class="form-grup">
                            <label class="form-label">Nomor Ditetapkan *</label>
                            <input type="text" name="nomor_ditetapkan" id="f_nomor_ditetapkan" class="form-kontrol" data-no-format required>
                        </div>
                        <div class="form-grup">
                            <label class="form-label">Tanggal Ditetapkan *</label>
                            <input type="date" name="tanggal_ditetapkan" id="f_tanggal_ditetapkan" class="form-kontrol" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="form-grup">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="keterangan" id="f_keterangan" class="form-kontrol">
                    </div>
                <?php endif; ?>
            </div>

            <div class="buku-modal-foot">
                <button type="button" id="btnBatalModalBuku" class="tombol tombol-netral tombol-kecil">Batal</button>
                <button type="submit" class="tombol tombol-utama tombol-kecil">Simpan Catatan</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    function initDetailBukuAdministrasi() {
        document.querySelectorAll('body > #modalFormBuku').forEach(function (el) {
            el.remove();
        });

        const modal      = document.getElementById('modalFormBuku');
        const form       = document.getElementById('formEntriBuku');
        const modalBody  = modal ? modal.querySelector('.buku-modal-body') : null;
        const judulModal = document.getElementById('judulModalFormBuku');
        const fieldId    = document.getElementById('fieldBukuId');
        const btnTambah  = document.getElementById('btnTambahEntriBuku');
        const btnTutup   = document.getElementById('btnTutupModalBuku');
        const btnBatal   = document.getElementById('btnBatalModalBuku');

        // 1. Pencarian Live & Filter Tahun Tanpa Kehilangan Fokus
        const formFilter      = document.getElementById('formFilterBuku');
        const selectTahun     = document.getElementById('selectTahunBuku');
        const inputCariLive   = document.getElementById('inputCariLiveBuku');
        const statusCariLive  = document.getElementById('statusCariLiveBuku');
        const btnResetFilter  = document.getElementById('btnResetFilterBuku');
        const tbodyBuku       = document.getElementById('tbodyBukuAdministrasi');
        let timerCariLive     = null;
        let ctrlCariLive      = null;
        let timerStatusLive   = null;

        function perbaruiTombolReset() {
            if (!btnResetFilter) return;
            const adaTahun = selectTahun && selectTahun.value !== '';
            const adaKata  = inputCariLive && inputCariLive.value.trim() !== '';
            btnResetFilter.style.display = (adaTahun || adaKata) ? '' : 'none';
        }

        async function jalankanFilterLiveBuku() {
            if (!formFilter || !tbodyBuku) return;

            if (ctrlCariLive) {
                ctrlCariLive.abort();
            }
            ctrlCariLive = new AbortController();

            const actionUrl = new URL(formFilter.getAttribute('action') || window.location.href, window.location.origin);
            const params    = new URLSearchParams(new FormData(formFilter));
            actionUrl.search = params.toString();

            if (statusCariLive) {
                clearTimeout(timerStatusLive);
                statusCariLive.textContent = 'Mencari...';
            }
            tbodyBuku.style.opacity = '0.55';
            tbodyBuku.style.transition = 'opacity 0.15s ease';

            try {
                const respon = await fetch(actionUrl.toString(), {
                    method: 'GET',
                    credentials: 'same-origin',
                    signal: ctrlCariLive.signal,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!respon.ok) {
                    throw new Error('HTTP ' + respon.status);
                }

                const htmlTeks = await respon.text();
                const docBaru  = new DOMParser().parseFromString(htmlTeks, 'text/html');
                const tbodyBaru = docBaru.querySelector('#tbodyBukuAdministrasi');

                if (!tbodyBaru) {
                    window.location.href = actionUrl.toString();
                    return;
                }

                tbodyBuku.innerHTML = tbodyBaru.innerHTML;

                const stripBaru = docBaru.querySelector('#stripStatBuku');
                const stripLama = document.querySelector('#stripStatBuku');
                if (stripBaru && stripLama) {
                    stripLama.innerHTML = stripBaru.innerHTML;
                }

                const btnCetakBaru = docBaru.querySelector('#btnCetakBuku');
                const btnCetakLama = document.querySelector('#btnCetakBuku');
                if (btnCetakBaru && btnCetakLama) {
                    btnCetakLama.setAttribute('href', btnCetakBaru.getAttribute('href') || '');
                }

                const btnEksporBaru = docBaru.querySelector('#btnEksporBuku');
                const btnEksporLama = document.querySelector('#btnEksporBuku');
                if (btnEksporBaru && btnEksporLama) {
                    btnEksporLama.setAttribute('href', btnEksporBaru.getAttribute('href') || '');
                }

                perbaruiTombolReset();

                if (typeof window.renderIkon === 'function') {
                    window.renderIkon(tbodyBuku);
                }

                if (window.history && typeof window.history.replaceState === 'function') {
                    window.history.replaceState({ pjaxUrl: actionUrl.toString() }, document.title, actionUrl.toString());
                }

                if (statusCariLive) {
                    statusCariLive.textContent = 'Selesai';
                    timerStatusLive = setTimeout(function () {
                        statusCariLive.textContent = '';
                    }, 1200);
                }
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                if (statusCariLive) {
                    statusCariLive.textContent = 'Gagal memuat';
                }
            } finally {
                tbodyBuku.style.opacity = '1';
            }
        }

        if (inputCariLive && formFilter) {
            inputCariLive.addEventListener('input', function () {
                clearTimeout(timerCariLive);
                if (statusCariLive) {
                    clearTimeout(timerStatusLive);
                    statusCariLive.textContent = 'Mengetik...';
                }
                timerCariLive = setTimeout(jalankanFilterLiveBuku, 300);
            });
        }

        if (selectTahun && formFilter) {
            selectTahun.addEventListener('change', function () {
                clearTimeout(timerCariLive);
                jalankanFilterLiveBuku();
            });
        }

        if (formFilter) {
            formFilter.addEventListener('submit', function (e) {
                e.preventDefault();
                clearTimeout(timerCariLive);
                jalankanFilterLiveBuku();
            });
        }

        if (btnResetFilter && formFilter) {
            btnResetFilter.addEventListener('click', function (e) {
                e.preventDefault();
                clearTimeout(timerCariLive);
                if (selectTahun) selectTahun.value = '';
                if (inputCariLive) inputCariLive.value = '';
                jalankanFilterLiveBuku();
            });
        }

        // 2. Modal Tambah & Ubah Catatan
        if (!modal || !form) return;

        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }

        function bukaModal() {
            modal.classList.add('terbuka');
            if (modalBody) modalBody.scrollTop = 0;
        }

        function tutupModal() {
            modal.classList.remove('terbuka');
        }

        if (btnTambah) {
            btnTambah.addEventListener('click', function () {
                form.reset();
                if (fieldId) fieldId.value = '0';
                if (judulModal) judulModal.textContent = 'Tambah Catatan <?= esc($meta['singkat'], 'js') ?>';
                bukaModal();
            });
        }

        if (btnTutup) btnTutup.addEventListener('click', tutupModal);
        if (btnBatal) btnBatal.addEventListener('click', tutupModal);

        modal.addEventListener('click', function (e) {
            if (e.target === modal) tutupModal();
        });

        if (!window.__bukuModalEscBound) {
            window.__bukuModalEscBound = true;
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    const m = document.getElementById('modalFormBuku');
                    if (m && m.classList.contains('terbuka')) {
                        m.classList.remove('terbuka');
                    }
                }
            });
        }

        if (tbodyBuku) {
            tbodyBuku.addEventListener('click', function (e) {
                const btn = e.target.closest('.btn-ubah-entri-buku');
                if (!btn) return;

                let data = {};
                try {
                    data = JSON.parse(btn.getAttribute('data-row') || '{}');
                } catch (err) {
                    data = {};
                }

                form.reset();
                if (fieldId) fieldId.value = data.id || '0';
                if (judulModal) judulModal.textContent = 'Ubah Catatan <?= esc($meta['singkat'], 'js') ?>';

                Object.keys(data).forEach(function (kunci) {
                    const input = document.getElementById('f_' + kunci);
                    if (!input || data[kunci] === null || data[kunci] === undefined) return;

                    let nilai = String(data[kunci]);
                    if (input.type === 'date') {
                        nilai = (nilai === '0000-00-00' || nilai.startsWith('0000-00-00')) ? '' : nilai.slice(0, 10);
                    }
                    input.value = nilai;
                });

                bukaModal();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDetailBukuAdministrasi);
    } else {
        initDetailBukuAdministrasi();
    }
})();
</script>
<?= $this->endSection() ?>
