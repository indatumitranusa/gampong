<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$req            = service('request');
$perPageAktif   = (int) ($perPage ?? 30);
$pilihanPerPage = $pilihanLimit ?? [10, 30, 100, 500];

$halamanAktif = isset($pager) ? max(1, (int) $pager->getCurrentPage('mutasi')) : max(1, (int) ($req->getGet('page_mutasi') ?? 1));
$totalHalaman = isset($pager) ? max(1, (int) $pager->getPageCount('mutasi')) : 1;
$totalData    = isset($pager) ? (int) $pager->getTotal('mutasi') : count($daftarMutasi);

$filterQ         = (string) ($filter['q'] ?? $req->getGet('q') ?? '');
$filterDusun     = (string) ($filter['dusun'] ?? $req->getGet('dusun') ?? '');
$filterJenis     = (string) ($filter['jenis_mutasi'] ?? $req->getGet('jenis_mutasi') ?? '');
$filterTglDari   = (string) ($filter['tgl_dari'] ?? $req->getGet('tgl_dari') ?? '');
$filterTglSampai = (string) ($filter['tgl_sampai'] ?? $req->getGet('tgl_sampai') ?? '');

// Ambil daftar tahun terbaru dan tahun yang memiliki data pada tabel mutasi_penduduk
$tahunSekarang    = (int) date('Y');
$daftarTahun      = [];
$jumlahPerTahun   = [];
$adaInputTahunGet = $req->getGet('tahun') !== null || isset($filter['tahun']);

if (! empty($daftarTahunMutasi) && is_array($daftarTahunMutasi)) {
    foreach ($daftarTahunMutasi as $thItem) {
        $thInt = (int) $thItem;
        if ($thInt > 1900) {
            $daftarTahun[] = $thInt;
        }
    }
} else {
    try {
        $dbMutasi = \Config\Database::connect();
        if ($dbMutasi->tableExists('mutasi_penduduk')) {
            $rowsTahun = $dbMutasi->query(
                "SELECT YEAR(tanggal_mutasi) AS th, COUNT(*) AS jml
                 FROM mutasi_penduduk
                 WHERE tanggal_mutasi IS NOT NULL AND tanggal_mutasi <> '0000-00-00'
                 GROUP BY YEAR(tanggal_mutasi)
                 ORDER BY th DESC"
            )->getResultArray();

            foreach ($rowsTahun as $rt) {
                $thInt = (int) ($rt['th'] ?? 0);
                if ($thInt > 1900) {
                    $daftarTahun[]          = $thInt;
                    $jumlahPerTahun[$thInt] = (int) ($rt['jml'] ?? 0);
                }
            }
        }
    } catch (\Throwable $e) {
        // Gunakan fallback tahun berjalan jika gagal membaca database
    }
}

if (! in_array($tahunSekarang, $daftarTahun, true)) {
    $daftarTahun[] = $tahunSekarang;
}
rsort($daftarTahun, SORT_NUMERIC);
$daftarTahun  = array_values(array_unique($daftarTahun));
$tahunTerbaru = (int) ($daftarTahun[0] ?? $tahunSekarang);

// Tentukan tahun aktif: jika parameter tahun tidak dikirim & tidak ada filter rentang tanggal, default ke tahun terbaru
$rawTahun = $filter['tahun'] ?? $req->getGet('tahun');
if ($rawTahun === null) {
    $filterTahun = ($filterTglDari !== '' || $filterTglSampai !== '') ? '' : (string) $tahunTerbaru;
} else {
    $rawTahunStr = trim((string) $rawTahun);
    $filterTahun = ($rawTahunStr === 'semua' || $rawTahunStr === '') ? '' : (string) ((int) $rawTahunStr);
}

// Sinkronisasi data tabel & statistik sesuai tahun yang dipilih jika controller belum memfilter parameter 'tahun'
if (! isset($filter['tahun'])) {
    try {
        $dbMutasi = $dbMutasi ?? \Config\Database::connect();
        if ($dbMutasi->tableExists('mutasi_penduduk')) {
            $kolomMutasi = $dbMutasi->getFieldNames('mutasi_penduduk');
            $dusunAktif  = ! empty($terkunciDusun) ? (string) ((int) $terkunciDusun) : $filterDusun;

            // 1. Hitung ulang statistik ringkas sesuai tahun terpilih
            $statBuilder = $dbMutasi->table('mutasi_penduduk m');
            if ($filterTahun !== '') {
                $statBuilder->where('YEAR(m.tanggal_mutasi)', (int) $filterTahun);
            }
            if ($dusunAktif !== '') {
                if (in_array('id_dusun', $kolomMutasi, true)) {
                    $statBuilder->where('m.id_dusun', (int) $dusunAktif);
                } elseif (in_array('dusun_id', $kolomMutasi, true)) {
                    $statBuilder->where('m.dusun_id', (int) $dusunAktif);
                } elseif ($dbMutasi->tableExists('penduduk') && in_array('id_penduduk', $kolomMutasi, true)) {
                    $statBuilder->join('penduduk ps', 'ps.id = m.id_penduduk', 'left')
                        ->where('ps.id_dusun', (int) $dusunAktif);
                }
            }
            $rowsStat = $statBuilder
                ->select('UPPER(m.jenis_mutasi) AS jenis, COUNT(*) AS total')
                ->groupBy('UPPER(m.jenis_mutasi)')
                ->get()
                ->getResultArray();

            $statHitung = [
                'tahun'  => $filterTahun !== '' ? $filterTahun : 'Semua Tahun',
                'lahir'  => 0,
                'datang' => 0,
                'pindah' => 0,
                'mati'   => 0,
            ];
            foreach ($rowsStat as $rs) {
                $jns = (string) ($rs['jenis'] ?? '');
                $tot = (int) ($rs['total'] ?? 0);
                if ($jns === 'LAHIR') $statHitung['lahir'] = $tot;
                if ($jns === 'DATANG') $statHitung['datang'] = $tot;
                if ($jns === 'PINDAH') $statHitung['pindah'] = $tot;
                if ($jns === 'MATI') $statHitung['mati'] = $tot;
            }
            $statistik = $statHitung;

            // 2. Saring daftar mutasi pada tabel sesuai tahun & filter aktif
            $builder = $dbMutasi->table('mutasi_penduduk m')->select('m.*');

            $punyaNikLangsung   = in_array('nik', $kolomMutasi, true);
            $punyaNamaLangsung  = in_array('nama_lengkap', $kolomMutasi, true);
            $punyaJkLangsung    = in_array('jenis_kelamin', $kolomMutasi, true);
            $punyaKkLangsung    = in_array('nomor_kk', $kolomMutasi, true);
            $punyaDusunLangsung = in_array('nama_dusun', $kolomMutasi, true);

            $fkPenduduk = in_array('id_penduduk', $kolomMutasi, true) ? 'id_penduduk'
                : (in_array('penduduk_id', $kolomMutasi, true) ? 'penduduk_id' : null);
            $fkKeluarga = in_array('id_keluarga', $kolomMutasi, true) ? 'id_keluarga'
                : (in_array('keluarga_id', $kolomMutasi, true) ? 'keluarga_id' : null);
            $fkDusun = in_array('id_dusun', $kolomMutasi, true) ? 'id_dusun'
                : (in_array('dusun_id', $kolomMutasi, true) ? 'dusun_id' : null);

            if ($fkPenduduk !== null && $dbMutasi->tableExists('penduduk')) {
                $builder->join('penduduk p', 'p.id = m.' . $fkPenduduk, 'left');
                if (! $punyaNikLangsung) $builder->select('p.nik AS nik');
                if (! $punyaNamaLangsung) $builder->select('p.nama_lengkap AS nama_lengkap');
                if (! $punyaJkLangsung) $builder->select('p.jenis_kelamin AS jenis_kelamin');
                if ($fkKeluarga === null) $fkKeluarga = 'p.id_keluarga';
                if ($fkDusun === null) $fkDusun = 'p.id_dusun';
            }

            if (! $punyaKkLangsung && $fkKeluarga !== null && $dbMutasi->tableExists('keluarga')) {
                $kolomJoinKk = str_contains($fkKeluarga, '.') ? $fkKeluarga : ('m.' . $fkKeluarga);
                $builder->join('keluarga k', 'k.id = ' . $kolomJoinKk, 'left')
                    ->select('k.nomor_kk AS nomor_kk');
            }

            $tabelDusunRef = $dbMutasi->tableExists('wilayah_dusun') ? 'wilayah_dusun'
                : ($dbMutasi->tableExists('dusun') ? 'dusun' : null);
            if (! $punyaDusunLangsung && $fkDusun !== null && $tabelDusunRef !== null) {
                $kolomJoinDusun = str_contains($fkDusun, '.') ? $fkDusun : ('m.' . $fkDusun);
                $builder->join($tabelDusunRef . ' d', 'd.id = ' . $kolomJoinDusun, 'left')
                    ->select('d.nama_dusun AS nama_dusun');
            }

            if ($filterTahun !== '') {
                $builder->where('YEAR(m.tanggal_mutasi)', (int) $filterTahun);
            }

            if ($dusunAktif !== '' && $fkDusun !== null) {
                $kolomWhereDusun = str_contains($fkDusun, '.') ? $fkDusun : ('m.' . $fkDusun);
                $builder->where($kolomWhereDusun, (int) $dusunAktif);
            }

            if ($filterJenis !== '') {
                $builder->where('UPPER(m.jenis_mutasi)', strtoupper($filterJenis));
            }

            if ($filterTglDari !== '') {
                $builder->where('m.tanggal_mutasi >=', $filterTglDari);
            }

            if ($filterTglSampai !== '') {
                $builder->where('m.tanggal_mutasi <=', $filterTglSampai);
            }

            if ($filterQ !== '') {
                $builder->groupStart();
                if ($punyaNikLangsung) {
                    $builder->like('m.nik', $filterQ);
                } elseif ($fkPenduduk !== null) {
                    $builder->like('p.nik', $filterQ);
                }
                if ($punyaNamaLangsung) {
                    $builder->orLike('m.nama_lengkap', $filterQ);
                } elseif ($fkPenduduk !== null) {
                    $builder->orLike('p.nama_lengkap', $filterQ);
                }
                if ($punyaKkLangsung) {
                    $builder->orLike('m.nomor_kk', $filterQ);
                } elseif (! $punyaKkLangsung && $fkKeluarga !== null) {
                    $builder->orLike('k.nomor_kk', $filterQ);
                }
                if (in_array('nomor_surat', $kolomMutasi, true)) {
                    $builder->orLike('m.nomor_surat', $filterQ);
                }
                if (in_array('daerah_asal_tujuan', $kolomMutasi, true)) {
                    $builder->orLike('m.daerah_asal_tujuan', $filterQ);
                }
                $builder->groupEnd();
            }

            $totalData    = (int) $builder->countAllResults(false);
            $totalHalaman = max(1, (int) ceil($totalData / $perPageAktif));
            $halamanAktif = min(max(1, (int) ($req->getGet('page_mutasi') ?? 1)), $totalHalaman);
            $offsetMutasi = ($halamanAktif - 1) * $perPageAktif;

            $daftarMutasi = $builder
                ->orderBy('m.tanggal_mutasi', 'DESC')
                ->orderBy('m.id', 'DESC')
                ->limit($perPageAktif, $offsetMutasi)
                ->get()
                ->getResultArray();
        }
    } catch (\Throwable $e) {
        // Pertahankan $daftarMutasi dan $statistik bawaan controller jika terjadi kendala query
    }
}

$mulaiDari    = $totalData > 0 ? (($halamanAktif - 1) * $perPageAktif) + 1 : 0;
$sampaiDengan = min($halamanAktif * $perPageAktif, $totalData);

$jumlahFilterAktif = 0;
if ($filterQ !== '') $jumlahFilterAktif++;
if (empty($terkunciDusun) && $filterDusun !== '') $jumlahFilterAktif++;
if ($filterJenis !== '') $jumlahFilterAktif++;
if ($filterTglDari !== '' || $filterTglSampai !== '') $jumlahFilterAktif++;
if ($adaInputTahunGet && $filterTahun !== (string) $tahunTerbaru) $jumlahFilterAktif++;

$parameterFilter = array_filter([
    'tahun'        => $filterTahun !== '' ? $filterTahun : ($adaInputTahunGet ? 'semua' : ''),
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

$tahunStatNilai = (string) ($statistik['tahun'] ?? ($filterTahun !== '' ? $filterTahun : $tahunTerbaru));
$labelTahunStat = $tahunStatNilai === 'Semua Tahun' ? '(Semua Tahun)' : 'Tahun ' . esc($tahunStatNilai);
?>

<!-- Ringkasan Statistik Peristiwa Mutasi Tahun Terpilih -->
<div id="statistikMutasi" class="grid-4" style="margin-bottom: 20px;">
    <div class="kartu-stat">
        <div>
            <div id="statNilaiLahir" class="kartu-stat-nilai"><?= number_format((int) ($statistik['lahir'] ?? 0), 0, ',', '.') ?></div>
            <div id="statLabelLahir" class="kartu-stat-label">Kelahiran <?= $labelTahunStat ?></div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="akun-warga"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div id="statNilaiDatang" class="kartu-stat-nilai"><?= number_format((int) ($statistik['datang'] ?? 0), 0, ',', '.') ?></div>
            <div id="statLabelDatang" class="kartu-stat-label">Penduduk Datang <?= $labelTahunStat ?></div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="penduduk"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div id="statNilaiPindah" class="kartu-stat-nilai"><?= number_format((int) ($statistik['pindah'] ?? 0), 0, ',', '.') ?></div>
            <div id="statLabelPindah" class="kartu-stat-label">Penduduk Pindah <?= $labelTahunStat ?></div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="peringatan"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div id="statNilaiMati" class="kartu-stat-nilai"><?= number_format((int) ($statistik['mati'] ?? 0), 0, ',', '.') ?></div>
            <div id="statLabelMati" class="kartu-stat-label">Meninggal Dunia <?= $labelTahunStat ?></div>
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
        <div class="grup-tombol" style="align-items: center;">
            <!-- Pemilih Cepat Tahun (Tahun Terbaru & Tahun yang Ada Datanya) -->
            <div style="display: inline-flex; align-items: center; gap: 6px; background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: 8px; padding: 3px 8px;">
                <label for="selectTahunMutasi" style="font-size: 12px; font-weight: 700; color: var(--warna-teks-sekunder); white-space: nowrap; margin: 0;">
                    Tahun:
                </label>
                <select
                    id="selectTahunMutasi"
                    class="form-kontrol"
                    style="min-height: 28px; height: 28px; padding: 2px 8px; font-size: 12.5px; font-weight: 700; border: none; background: transparent; width: auto;"
                >
                    <?php foreach ($daftarTahun as $th) : ?>
                        <?php
                        $jmlTh = $jumlahPerTahun[$th] ?? null;
                        $ketTh = $th === $tahunTerbaru ? 'Terbaru' : '';
                        if ($jmlTh !== null && $jmlTh > 0) {
                            $ketTh .= ($ketTh !== '' ? ' · ' : '') . number_format($jmlTh, 0, ',', '.') . ' data';
                        }
                        ?>
                        <option value="<?= $th ?>" <?= (string) $th === $filterTahun ? 'selected' : '' ?>>
                            <?= $th ?><?= $ketTh !== '' ? ' (' . $ketTh . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="semua" <?= $filterTahun === '' ? 'selected' : '' ?>>Semua Tahun</option>
                </select>
            </div>

            <a id="btnExportExcelMutasi" href="<?= esc($urlEksporExcel) ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="surat" class="ikon-kecil"></span>
                <span id="teksExportExcelMutasi"><?= $jumlahFilterAktif > 0 ? 'Export Excel (Hasil Filter)' : 'Export Excel (' . ($filterTahun !== '' ? 'Tahun ' . esc($filterTahun) : 'Semua Data') . ')' ?></span>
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
                    <span id="ikonToggleFilterMutasi" data-ikon="chevron-bawah" class="ikon-kecil" style="display: inline-flex; align-items: center; transition: transform 0.2s ease;"></span>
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
                    <label class="form-label" for="selectTahunPanelMutasi" style="font-size: 12px;">Tahun Peristiwa</label>
                    <select id="selectTahunPanelMutasi" name="tahun" class="form-kontrol">
                        <?php foreach ($daftarTahun as $th) : ?>
                            <?php $jmlTh = $jumlahPerTahun[$th] ?? null; ?>
                            <option value="<?= $th ?>" <?= (string) $th === $filterTahun ? 'selected' : '' ?>>
                                Tahun <?= $th ?><?= $th === $tahunTerbaru ? ' (Terbaru)' : '' ?><?= ($jmlTh !== null && $jmlTh > 0) ? ' - ' . number_format($jmlTh, 0, ',', '.') . ' data' : '' ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="semua" <?= $filterTahun === '' ? 'selected' : '' ?>>Semua Tahun</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Tanggal Peristiwa Dari</label>
                    <input type="date" name="tgl_dari" class="form-kontrol" value="<?= esc($filterTglDari) ?>">
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Tanggal Peristiwa Sampai</label>
                    <input type="date" name="tgl_sampai" class="form-kontrol" value="<?= esc($filterTglSampai) ?>">
                </div>
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 8px;">
                <a href="<?= site_url('admin/kependudukan/mutasi') ?>" class="tombol tombol-garis tombol-kecil">Reset Filter</a>
                <button type="submit" class="tombol tombol-utama tombol-kecil">Terapkan Filter</button>
            </div>
        </form>
    </div>

    <!-- Kontrol Jumlah Baris Per Halaman -->
    <div class="flex-antara" style="margin-bottom: 12px;">
        <div id="infoJumlahMutasi" style="font-size: 13px; color: var(--warna-redup);">
            Menampilkan <strong><?= number_format($mulaiDari, 0, ',', '.') ?></strong> - <strong><?= number_format($sampaiDengan, 0, ',', '.') ?></strong> dari <strong><?= number_format($totalData, 0, ',', '.') ?></strong> catatan mutasi<?= $filterTahun !== '' ? ' (Tahun <strong>' . esc($filterTahun) . '</strong>)' : '' ?>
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

    const cacheIkonSvg = Object.assign({}, fallbackSvgIkon);

    function rekamCacheIkon() {
        document.querySelectorAll('[data-ikon]').forEach(function (el) {
            const nama = (el.getAttribute('data-ikon') || '').trim();
            if (nama && el.tagName.toLowerCase() !== 'svg' && el.innerHTML.trim() !== '') {
                cacheIkonSvg[nama] = el.innerHTML;
            }
        });
    }

    function pastikanIkonTampil(kontainer) {
        const root = kontainer || document;

        ['renderSemuaIkon', 'renderIkon', 'isiIkon', 'initIkon', 'terapkanIkon', 'muatIkon'].forEach(function (fnName) {
            if (typeof window[fnName] === 'function') {
                try {
                    window[fnName](kontainer);
                } catch (e) {}
            }
        });

        rekamCacheIkon();

        root.querySelectorAll('[data-ikon]').forEach(function (el) {
            const nama = (el.getAttribute('data-ikon') || '').trim();
            if (!nama) return;

            if (el.tagName.toLowerCase() === 'svg') return;

            if (el.children.length === 0 && el.textContent.trim() === '' && cacheIkonSvg[nama]) {
                let htmlSvg = cacheIkonSvg[nama];
                if (htmlSvg.indexOf('width=') === -1) {
                    const ukuran = el.closest('.kartu-stat-ikon') ? '22' : '16';
                    htmlSvg = htmlSvg.replace('<svg ', '<svg width="' + ukuran + '" height="' + ukuran + '" ');
                }
                el.innerHTML = htmlSvg;
                if (!el.style.display) {
                    el.style.display = 'inline-flex';
                    el.style.alignItems = 'center';
                    el.style.justifyContent = 'center';
                }
            }
        });
    }

    pastikanIkonTampil();
    window.addEventListener('load', function () { pastikanIkonTampil(); });
    window.addEventListener('pageshow', function () { pastikanIkonTampil(); });

    const headerFilter     = document.getElementById('headerToggleFilterMutasi');
    const panelFilter      = document.getElementById('isiPanelFilterMutasi');
    const labelToggle      = document.getElementById('labelToggleFilterMutasi');
    const inputCariLive    = document.getElementById('inputCariLiveMutasi');
    const statusCariLive   = document.getElementById('statusCariLiveMutasi');
    const selectTahunAtas  = document.getElementById('selectTahunMutasi');
    const selectTahunPanel = document.getElementById('selectTahunPanelMutasi');

    if (!headerFilter || !panelFilter) return;

    function ubahStatusFilter() {
        const sedangTerbuka = panelFilter.style.display !== 'none';
        const akanBuka      = !sedangTerbuka;

        panelFilter.style.display = akanBuka ? 'block' : 'none';
        headerFilter.setAttribute('aria-expanded', akanBuka ? 'true' : 'false');
        if (labelToggle) labelToggle.textContent = akanBuka ? 'Tutup Filter' : 'Buka Filter';

        const ikonToggle = document.getElementById('ikonToggleFilterMutasi')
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

    // Pencarian Langsung & Perubahan Tahun Otomatis
    let timerCari       = null;
    let pengontrolFetch = null;

    function jalankanPencarianLangsung() {
        rekamCacheIkon();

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
        if (statusCariLive) statusCariLive.textContent = 'Memuat...';

        fetch(urlTujuan, {
            signal: pengontrolFetch.signal,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.text(); })
        .then(function (html) {
            const parser = new DOMParser();
            const doc    = parser.parseFromString(html, 'text/html');

            // Perbarui hanya nilai & label pada 4 kartu statistik agar elemen ikon (.kartu-stat-ikon) tidak tersentuh
            [
                'statNilaiLahir', 'statLabelLahir',
                'statNilaiDatang', 'statLabelDatang',
                'statNilaiPindah', 'statLabelPindah',
                'statNilaiMati', 'statLabelMati'
            ].forEach(function (idStat) {
                const asalStat   = doc.getElementById(idStat);
                const targetStat = document.getElementById(idStat);
                if (asalStat && targetStat) {
                    targetStat.textContent = asalStat.textContent;
                }
            });

            ['tbodyMutasi', 'infoJumlahMutasi', 'kontrolLimitMutasi', 'paginasiMutasi'].forEach(function (idEl) {
                const asal   = doc.getElementById(idEl);
                const target = document.getElementById(idEl);
                if (asal && target) {
                    target.innerHTML = asal.innerHTML;
                    pastikanIkonTampil(target);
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
            pastikanIkonTampil();
            if (statusCariLive) statusCariLive.textContent = '';
        })
        .catch(function (err) {
            if (err.name !== 'AbortError' && statusCariLive) {
                statusCariLive.textContent = '';
            }
        });
    }

    if (selectTahunAtas && selectTahunPanel) {
        selectTahunAtas.addEventListener('change', function () {
            selectTahunPanel.value = this.value;
            jalankanPencarianLangsung();
        });

        selectTahunPanel.addEventListener('change', function () {
            selectTahunAtas.value = this.value;
            jalankanPencarianLangsung();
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
