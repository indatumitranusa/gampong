<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$perPageAktif   = (int) ($perPage ?? 30);
$pilihanPerPage = [10, 30, 100, 500];
$mulaiDari      = $totalData > 0 ? (($halamanAktif - 1) * $perPageAktif) + 1 : 0;
$sampaiDengan   = min($halamanAktif * $perPageAktif, $totalData);

$filterTahun       = (string) ($filter['tahun'] ?? '');
$filterQ           = (string) ($filter['q'] ?? '');
$filterProgram     = (string) ($filter['id_program'] ?? '');
$filterDusun       = (string) ($filter['dusun'] ?? '');
$filterStatus      = (string) ($filter['status_penerima'] ?? '');
$filterStatusSalur = (string) ($filter['status_salur'] ?? '');
$filterPeriode     = (string) ($filter['periode'] ?? '');
$tahunRekap        = (string) ($tahunRekapAktif ?? ($filterTahun !== '' ? $filterTahun : $tahunTerbaru));

$jumlahFilterAktif = 0;
if ($filterQ !== '') $jumlahFilterAktif++;
if (empty($terkunciDusun) && $filterDusun !== '') $jumlahFilterAktif++;
if ($filterStatus !== '') $jumlahFilterAktif++;
if ($filterStatusSalur !== '') $jumlahFilterAktif++;
if ($filterPeriode !== '') $jumlahFilterAktif++;

$parameterFilter = array_filter([
    'tahun'           => $filterTahun !== '' ? $filterTahun : 'semua',
    'q'               => $filterQ,
    'id_program'      => $filterProgram,
    'dusun'           => $filterDusun,
    'status_penerima' => $filterStatus,
    'status_salur'    => $filterStatusSalur,
    'periode'         => $filterPeriode,
], static fn ($v) => $v !== '' && $v !== null);

$queryEkspor    = http_build_query($parameterFilter);
$urlEksporExcel = site_url('admin/bansos/warga/ekspor-excel') . ($queryEkspor !== '' ? '?' . $queryEkspor : '');
$urlCetakBansos = site_url('admin/bansos/warga/cetak') . ($queryEkspor !== '' ? '?' . $queryEkspor : '');
$urlTambahWarga = site_url('admin/bansos/warga/tambah') . ($filterProgram !== '' ? '?id_program=' . (int) $filterProgram : '');

$buatUrlHalaman = static function (int $hal, ?int $limitBaru = null) use ($parameterFilter, $perPageAktif): string {
    $params = array_merge($parameterFilter, [
        'per_page' => $limitBaru ?? $perPageAktif,
        'page'     => $hal,
    ]);

    return site_url('admin/bansos/warga') . '?' . http_build_query($params);
};

$buatUrlTabProgram = static function (string $idProgBaru) use ($parameterFilter, $perPageAktif): string {
    $params = $parameterFilter;
    if ($idProgBaru === '') {
        unset($params['id_program']);
    } else {
        $params['id_program'] = $idProgBaru;
    }
    $params['per_page'] = $perPageAktif;
    $params['page']     = 1;

    return site_url('admin/bansos/warga') . '?' . http_build_query($params);
};

$labelKonteksStat = ! empty($programTabAktif['nama_program'])
    ? esc($programTabAktif['nama_program']) . ($filterTahun !== '' ? ' · ' . esc($filterTahun) : '')
    : ($filterPeriode !== ''
        ? esc($filterPeriode) . ($filterTahun !== '' ? ' · ' . esc($filterTahun) : '')
        : ($filterTahun !== '' ? 'Tahun ' . esc($filterTahun) : 'Semua Tahun'));

$daftarOpsiPeriode = [
    'Triwulan' => ['Triwulan I', 'Triwulan II', 'Triwulan III', 'Triwulan IV'],
    'Bulanan'  => [
        'Bulan Januari', 'Bulan Februari', 'Bulan Maret', 'Bulan April',
        'Bulan Mei', 'Bulan Juni', 'Bulan Juli', 'Bulan Agustus',
        'Bulan September', 'Bulan Oktober', 'Bulan November', 'Bulan Desember',
    ],
    'Semester' => ['Semester I', 'Semester II'],
    'Tahunan'  => ['Tahap Tahunan', 'Sekali Salur'],
];
?>

<!-- 1. Kartu Ringkasan Status & Total Tersalurkan -->
<div class="grid-4" style="margin-bottom: 18px;">
    <div class="kartu-stat">
        <div>
            <div id="statNilaiAktif" class="kartu-stat-nilai"><?= number_format((int) ($statistik['total_aktif'] ?? 0), 0, ',', '.') ?></div>
            <div id="statLabelAktif" class="kartu-stat-label">Penerima Aktif (<?= $labelKonteksStat ?>)</div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="penduduk"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div id="statNilaiSudah" class="kartu-stat-nilai" style="color: #0f766e;"><?= number_format((int) ($statistik['sudah_salur'] ?? 0), 0, ',', '.') ?></div>
            <div id="statLabelSudah" class="kartu-stat-label">Sudah Salur (<?= $labelKonteksStat ?>)</div>
        </div>
        <div class="kartu-stat-ikon" style="background: #f0fdfa; color: #0f766e;"><span data-ikon="centang"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div id="statNilaiBelum" class="kartu-stat-nilai" style="color: #d97706;"><?= number_format((int) ($statistik['belum_salur'] ?? 0), 0, ',', '.') ?></div>
            <div id="statLabelBelum" class="kartu-stat-label">Belum Salur (<?= $labelKonteksStat ?>)</div>
        </div>
        <div class="kartu-stat-ikon" style="background: #fffbeb; color: #d97706;"><span data-ikon="peringatan"></span></div>
    </div>

    <div class="kartu-stat">
        <div>
            <div id="statNilaiDana" class="kartu-stat-nilai" style="font-size: 1.25rem; color: #0f172a;">
                Rp <?= number_format((float) ($statistik['total_dana_tersalurkan'] ?? 0), 0, ',', '.') ?>
            </div>
            <div id="statLabelDana" class="kartu-stat-label">Total Tersalurkan (<?= $labelKonteksStat ?>)</div>
        </div>
        <div class="kartu-stat-ikon"><span data-ikon="bansos"></span></div>
    </div>
</div>

<!-- 2. Rekap Akumulasi per Kategori Bansos -->
<div id="blokRekapAkumulasi" class="kartu" style="margin-bottom: 18px; padding: 14px 16px;">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
        <div>
            <div style="font-weight: 700; font-size: 14.5px; color: var(--warna-teks);">
                Rekap Akumulasi per Kategori Bansos
            </div>
            <div style="font-size: 12px; color: var(--warna-redup);">
                Ringkasan penerima dan total dana tersalurkan pada masing-masing program bansos
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <div style="display: inline-flex; align-items: center; gap: 6px; background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: 8px; padding: 3px 10px;">
                <label for="selectTahunRekap" style="font-size: 12px; font-weight: 700; color: var(--warna-teks-sekunder); margin: 0;">Tahun:</label>
                <select id="selectTahunRekap" class="form-kontrol" style="min-height: 28px; height: 28px; padding: 2px 6px; font-size: 12.5px; font-weight: 700; border: none; background: transparent; width: auto;">
                    <?php foreach (($daftarTahunRekap ?? $daftarTahun) as $thRek) : ?>
                        <option value="<?= (int) $thRek ?>" <?= (string) $thRek === $tahunRekap ? 'selected' : '' ?>>
                            <?= (int) $thRek ?>
                        </option>
                    <?php endforeach; ?>
                    <?php if (count($daftarTahunRekap ?? $daftarTahun) > 1) : ?>
                        <option value="semua" <?= $tahunRekap === 'semua' ? 'selected' : '' ?>>Semua Tahun</option>
                    <?php endif; ?>
                </select>
            </div>

            <button type="button" id="btnToggleRekapSalur" class="tombol tombol-garis tombol-kecil">
                Sembunyikan
            </button>
        </div>
    </div>

    <div id="isiRekapAkumulasi" style="margin-top: 12px;">
        <div class="tabel-pembungkus">
            <table class="tabel" style="font-size: 13px;">
                <thead>
                    <tr>
                        <th>Kategori / Program Bansos</th>
                        <th style="text-align: center;">Total Penerima</th>
                        <th style="text-align: center;">Sudah Salur</th>
                        <th style="text-align: center;">Belum Salur</th>
                        <th style="text-align: right;">Total Akumulasi Dana</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rekapKategori)) : ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 18px; color: var(--warna-redup);">
                                Belum ada data penerima aktif pada tahun <?= $tahunRekap === 'semua' ? 'mana pun' : esc($tahunRekap) ?>.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php
                        $grandTotalPenerima = 0;
                        $grandSudahSalur    = 0;
                        $grandBelumSalur    = 0;
                        $grandTotalDana     = 0.0;
                        ?>
                        <?php foreach ($rekapKategori as $kat) : ?>
                            <?php
                            $jmlPenerima = (int) ($kat['total_penerima'] ?? 0);
                            $jmlSudah    = (int) ($kat['sudah_salur'] ?? 0);
                            $jmlBelum    = (int) ($kat['belum_salur'] ?? 0);
                            $danaKat     = (float) ($kat['total_dana'] ?? 0);
                            $konfigKat   = $kat['konfig_periode'] ?? [];
                            $daftarPer   = $kat['daftar_periode'] ?? [];

                            $grandTotalPenerima += $jmlPenerima;
                            $grandSudahSalur    += $jmlSudah;
                            $grandBelumSalur    += $jmlBelum;
                            $grandTotalDana     += $danaKat;
                            ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 700; color: var(--warna-teks);">
                                        <?= esc($kat['nama_program'] ?? '-') ?>
                                    </div>
                                    <div style="font-size: 11.5px; color: var(--warna-redup); margin-top: 2px;">
                                        <?= esc($kat['sumber_dana'] ?? '-') ?> &bull; <?= esc($konfigKat['nama_jenis'] ?? 'Triwulan') ?>
                                        <?php if (! empty($daftarPer)) : ?>
                                            &bull; <span style="color: #0f766e; font-weight: 600;">Periode: <?= esc(implode(', ', $daftarPer)) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="text-align: center; font-weight: 700;">
                                    <?= number_format($jmlPenerima, 0, ',', '.') ?> KPM
                                </td>
                                <td style="text-align: center;">
                                    <span class="lencana lencana-hijau"><?= number_format($jmlSudah, 0, ',', '.') ?> KPM</span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="lencana <?= $jmlBelum > 0 ? 'lencana-kuning' : 'lencana-abu' ?>">
                                        <?= number_format($jmlBelum, 0, ',', '.') ?> KPM
                                    </span>
                                </td>
                                <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; color: <?= $danaKat > 0 ? '#0f766e' : 'var(--warna-redup)' ?>;">
                                    Rp <?= number_format($danaKat, 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background: #f8fafc;">
                            <td style="font-weight: 700; color: var(--warna-teks);">
                                TOTAL SEMUA KATEGORI <?= $tahunRekap !== 'semua' ? '(' . esc($tahunRekap) . ')' : '' ?>
                            </td>
                            <td style="text-align: center; font-weight: 700;">
                                <?= number_format($grandTotalPenerima, 0, ',', '.') ?> KPM
                            </td>
                            <td style="text-align: center; font-weight: 700; color: #0f766e;">
                                <?= number_format($grandSudahSalur, 0, ',', '.') ?> KPM
                            </td>
                            <td style="text-align: center; font-weight: 700; color: #d97706;">
                                <?= number_format($grandBelumSalur, 0, ',', '.') ?> KPM
                            </td>
                            <td style="text-align: right; font-weight: 700; font-size: 13.5px; font-variant-numeric: tabular-nums; color: #0f172a;">
                                Rp <?= number_format($grandTotalDana, 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 3. Kartu Utama Penerima Bansos Ber-Tab sesuai Program Bansos -->
<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Daftar Penerima &amp; Status Penyaluran Bansos</div>
            <div class="kartu-sub">Pilih tab program bansos di bawah untuk mengonfigurasi dan mencatat penyaluran per program</div>
        </div>
        <div class="grup-tombol" style="align-items: center;">
            <div style="display: inline-flex; align-items: center; gap: 6px; background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: 8px; padding: 3px 8px;">
                <label for="selectTahunBansos" style="font-size: 12px; font-weight: 700; color: var(--warna-teks-sekunder); margin: 0;">Tahun:</label>
                <select id="selectTahunBansos" class="form-kontrol" style="min-height: 28px; height: 28px; padding: 2px 6px; font-size: 12.5px; font-weight: 700; border: none; background: transparent; width: auto;">
                    <?php foreach ($daftarTahun as $th) : ?>
                        <option value="<?= $th ?>" <?= (string) $th === $filterTahun ? 'selected' : '' ?>>
                            <?= $th ?><?= $th === $tahunTerbaru ? ' (Terbaru)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="semua" <?= $filterTahun === '' ? 'selected' : '' ?>>Semua Tahun</option>
                </select>
            </div>

            <div style="display: inline-flex; align-items: center; gap: 6px; background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 8px; padding: 3px 8px;">
                <label for="selectPeriodeCepat" style="font-size: 12px; font-weight: 700; color: #0f766e; margin: 0;">Periode:</label>
                <select id="selectPeriodeCepat" class="form-kontrol" style="min-height: 28px; height: 28px; padding: 2px 6px; font-size: 12.5px; font-weight: 700; color: #0f766e; border: none; background: transparent; width: auto;">
                    <option value="" <?= $filterPeriode === '' ? 'selected' : '' ?>>Semua Periode (Akumulasi)</option>
                    <?php foreach ($daftarOpsiPeriode as $grup => $items) : ?>
                        <optgroup label="Penyaluran <?= esc($grup) ?>">
                            <?php foreach ($items as $it) : ?>
                                <option value="<?= esc($it) ?>" <?= $filterPeriode === $it ? 'selected' : '' ?>><?= esc($it) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <a id="btnExportExcelBansos" href="<?= esc($urlEksporExcel) ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="surat" class="ikon-kecil"></span>
                <span>Export Excel</span>
            </a>

            <a id="btnCetakBansos" href="<?= esc($urlCetakBansos) ?>" target="_blank" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="cetak" class="ikon-kecil"></span>
                <span>Cetak</span>
            </a>

            <?php if (punya_akses('bansos', 'program')) : ?>
                <a href="<?= site_url('admin/bansos/program') ?>" class="tombol tombol-garis tombol-kecil">
                    <span>Kelola Program</span>
                </a>
            <?php endif; ?>

            <?php if (punya_akses('bansos', 'warga')) : ?>
                <a id="btnTambahPenerimaBansos" href="<?= esc($urlTambahWarga) ?>" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="centang" class="ikon-kecil"></span>
                    <span>Tambah Penerima</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Navigasi Tab Program Bansos -->
    <div id="wadahTabProgramBansos" style="margin-bottom: 16px;">
        <div
            role="tablist"
            aria-label="Tab Program Bantuan Sosial"
            style="display: flex; align-items: center; gap: 6px; overflow-x: auto; padding-bottom: 10px; border-bottom: 1px solid var(--warna-batas);"
        >
            <?php $isSemuaAktif = ($filterProgram === ''); ?>
            <a
                href="<?= esc($buatUrlTabProgram('')) ?>"
                role="tab"
                aria-selected="<?= $isSemuaAktif ? 'true' : 'false' ?>"
                class="tab-program-bansos"
                data-program-id=""
                style="display: inline-flex; align-items: center; gap: 7px; padding: 8px 13px; border-radius: 9px; font-size: 13px; font-weight: 700; text-decoration: none; white-space: nowrap; transition: all 0.15s ease; <?= $isSemuaAktif ? 'background: #0f766e; color: #ffffff; box-shadow: 0 2px 6px rgba(15,118,110,0.22);' : 'background: #f8fafc; color: #334155; border: 1px solid #e2e8f0;' ?>"
            >
                <span>Semua Program</span>
                <span style="padding: 1px 7px; border-radius: 999px; font-size: 11px; font-weight: 700; <?= $isSemuaAktif ? 'background: rgba(255,255,255,0.22); color: #ffffff;' : 'background: #e2e8f0; color: #475569;' ?>">
                    <?= number_format((int) ($totalSemuaProgram ?? 0), 0, ',', '.') ?>
                </span>
            </a>

            <?php foreach (($daftarTabProgram ?? []) as $tp) : ?>
                <?php
                $pidTab      = (string) ((int) $tp['id']);
                $isTabAktif  = ($filterProgram === $pidTab);
                $konfigTab   = $tp['konfig_periode'] ?? [];
                $jmlKpmTab   = (int) ($tp['jumlah_penerima'] ?? 0);
                ?>
                <a
                    href="<?= esc($buatUrlTabProgram($pidTab)) ?>"
                    role="tab"
                    aria-selected="<?= $isTabAktif ? 'true' : 'false' ?>"
                    class="tab-program-bansos"
                    data-program-id="<?= esc($pidTab) ?>"
                    style="display: inline-flex; align-items: center; gap: 7px; padding: 8px 13px; border-radius: 9px; font-size: 13px; font-weight: 700; text-decoration: none; white-space: nowrap; transition: all 0.15s ease; <?= $isTabAktif ? 'background: #0f766e; color: #ffffff; box-shadow: 0 2px 6px rgba(15,118,110,0.22);' : 'background: #f8fafc; color: #334155; border: 1px solid #e2e8f0;' ?>"
                >
                    <span><?= esc($tp['nama_program']) ?></span>
                    <span style="font-size: 11px; font-weight: 600; <?= $isTabAktif ? 'color: #ccfbf1;' : 'color: #64748b;' ?>">
                        (<?= esc($konfigTab['nama_jenis'] ?? 'Triwulan') ?>)
                    </span>
                    <span style="padding: 1px 7px; border-radius: 999px; font-size: 11px; font-weight: 700; <?= $isTabAktif ? 'background: rgba(255,255,255,0.22); color: #ffffff;' : 'background: #e2e8f0; color: #475569;' ?>">
                        <?= number_format($jmlKpmTab, 0, ',', '.') ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Bilah Konfigurasi Cepat Program Terpilih -->
        <?php if (! empty($programTabAktif)) : ?>
            <?php
            $konfigAktif = $programTabAktif['konfig_periode'] ?? \App\Models\BansosPenerimaModel::getKonfigurasiPeriodeProgram($programTabAktif['periode_salur'] ?? 'Triwulan');
            $kuotaProg   = (int) ($programTabAktif['kuota'] ?? 0);
            $terisiProg  = (int) ($programTabAktif['jumlah_penerima'] ?? $totalData);
            ?>
            <div style="margin-top: 10px; background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 10px; padding: 10px 14px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; font-size: 12.5px; color: #0f172a;">
                    <div>
                        <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #0f766e; display: block;">Program Aktif</span>
                        <strong><?= esc($programTabAktif['nama_program']) ?></strong>
                        <?php if (! empty($programTabAktif['kode_program'])) : ?>
                            <span style="color: #64748b;">(<?= esc($programTabAktif['kode_program']) ?>)</span>
                        <?php endif; ?>
                    </div>
                    <div style="height: 24px; width: 1px; background: #99f6e4;"></div>
                    <div>
                        <span style="font-size: 11px; color: #475569; display: block;">Jadwal &amp; Target Salur</span>
                        <strong><?= esc($konfigAktif['nama_jenis']) ?> (<?= (int) $konfigAktif['total_target'] ?> <?= esc($konfigAktif['satuan']) ?>/Tahun)</strong>
                    </div>
                    <div style="height: 24px; width: 1px; background: #99f6e4;"></div>
                    <div>
                        <span style="font-size: 11px; color: #475569; display: block;">Nominal Bantuan</span>
                        <strong style="color: #0f766e;">Rp <?= number_format((float) ($programTabAktif['nominal_bantuan'] ?? 0), 0, ',', '.') ?> / <?= esc($konfigAktif['satuan']) ?></strong>
                    </div>
                    <div style="height: 24px; width: 1px; background: #99f6e4;"></div>
                    <div>
                        <span style="font-size: 11px; color: #475569; display: block;">Sumber &amp; Sasaran</span>
                        <strong><?= esc($programTabAktif['sumber_dana'] ?? '-') ?> &bull; <?= ($programTabAktif['sasaran_target'] ?? 'KK') === 'KK' ? 'Per KK' : 'Individu' ?></strong>
                    </div>
                    <?php if ($kuotaProg > 0) : ?>
                        <div style="height: 24px; width: 1px; background: #99f6e4;"></div>
                        <div>
                            <span style="font-size: 11px; color: #475569; display: block;">Kuota Terisi</span>
                            <strong><?= number_format($terisiProg, 0, ',', '.') ?> / <?= number_format($kuotaProg, 0, ',', '.') ?> KPM</strong>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="display: flex; align-items: center; gap: 6px;">
                    <?php if (punya_akses('bansos', 'program')) : ?>
                        <a href="<?= site_url('admin/bansos/program/ubah/' . (int) $programTabAktif['id']) ?>" class="tombol tombol-garis tombol-kecil" style="background: #ffffff; border-color: #5eead4; color: #0f766e;">
                            <span data-ikon="sistem" class="ikon-kecil"></span>
                            <span>Atur Jadwal &amp; Nominal Program</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Panel Filter Lipat -->
    <div style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); margin-bottom: 16px; overflow: hidden;">
        <div
            id="headerToggleFilterBansos"
            role="button"
            tabindex="0"
            aria-expanded="false"
            aria-controls="isiPanelFilterBansos"
            style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 14px; cursor: pointer; user-select: none;"
        >
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span data-ikon="sistem" class="ikon-kecil" style="color: var(--warna-utama);"></span>
                <span style="font-weight: 700; font-size: 13px; color: var(--warna-teks);">Filter Status Penyaluran &amp; Pencarian Warga</span>
                <span id="badgeFilterAktifBansos" class="lencana lencana-hijau" style="<?= $jumlahFilterAktif > 0 ? '' : 'display:none;' ?>">
                    <?= $jumlahFilterAktif ?> Filter Aktif
                </span>
            </div>

            <button type="button" id="btnToggleFilterBansos" class="tombol tombol-garis tombol-kecil" style="min-height: 28px; padding: 3px 10px; font-size: 12px;">
                <span id="labelToggleFilterBansos">Buka Filter</span>
                <span id="ikonToggleFilterBansos" data-ikon="chevron-bawah" class="ikon-kecil" style="transition: transform 0.2s ease;"></span>
            </button>
        </div>

        <form
            id="isiPanelFilterBansos"
            method="get"
            action="<?= site_url('admin/bansos/warga') ?>"
            autocomplete="off"
            style="display: none; padding: 14px; border-top: 1px solid var(--warna-batas); background: #ffffff;"
        >
            <input type="hidden" name="per_page" value="<?= $perPageAktif ?>">
            <input type="hidden" id="inputTahunPanelBansos" name="tahun" value="<?= $filterTahun !== '' ? esc($filterTahun) : 'semua' ?>">
            <input type="hidden" id="inputTahunRekapPanel" name="tahun_rekap" value="<?= esc($tahunRekap) ?>">
            <?php if (! empty($terkunciDusun)) : ?>
                <input type="hidden" name="dusun" value="<?= (int) $terkunciDusun ?>">
            <?php endif; ?>

            <div class="grid-3" style="margin-bottom: 12px;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label" for="inputCariLiveBansos" style="font-size: 12px;">NIK / No. KK / Nama</label>
                        <span id="statusCariLiveBansos" style="font-size: 11px; color: var(--warna-utama); font-weight: 600;"></span>
                    </div>
                    <input type="text" id="inputCariLiveBansos" name="q" class="form-kontrol" data-no-format placeholder="Cari NIK, No. KK, Nama, KKS..." value="<?= esc($filterQ) ?>">
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Program Bansos</label>
                    <select id="selectProgramPanel" name="id_program" class="form-kontrol">
                        <option value="">Semua Program Bansos</option>
                        <?php foreach ($daftarProgram as $prog) : ?>
                            <option value="<?= (int) $prog['id'] ?>" <?= (int) $filterProgram === (int) $prog['id'] ? 'selected' : '' ?>>
                                <?= esc($prog['nama_program']) ?> (<?= esc($prog['tahun_anggaran']) ?> · <?= esc($prog['periode_salur']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Status Penyaluran</label>
                    <select name="status_salur" class="form-kontrol">
                        <option value="">Semua (Sudah &amp; Belum Salur)</option>
                        <option value="sudah" <?= $filterStatusSalur === 'sudah' ? 'selected' : '' ?>>Sudah Salur</option>
                        <option value="belum" <?= $filterStatusSalur === 'belum' ? 'selected' : '' ?>>Belum Salur</option>
                    </select>
                </div>
            </div>

            <div class="grid-3" style="margin-bottom: 12px;">
                <div>
                    <label class="form-label" style="font-size: 12px;">Periode / Tahap / Triwulan</label>
                    <select id="selectPeriodePanel" name="periode" class="form-kontrol">
                        <option value="">Semua Periode (Akumulasi)</option>
                        <?php foreach ($daftarOpsiPeriode as $grup => $items) : ?>
                            <optgroup label="Penyaluran <?= esc($grup) ?>">
                                <?php foreach ($items as $it) : ?>
                                    <option value="<?= esc($it) ?>" <?= $filterPeriode === $it ? 'selected' : '' ?>><?= esc($it) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Wilayah Dusun</label>
                    <select name="dusun" class="form-kontrol" <?= ! empty($terkunciDusun) ? 'disabled' : '' ?>>
                        <option value="">Semua Wilayah Dusun</option>
                        <?php foreach ($daftarDusun as $dusun) : ?>
                            <option value="<?= (int) $dusun['id'] ?>" <?= (int) $filterDusun === (int) $dusun['id'] ? 'selected' : '' ?>>
                                <?= esc($dusun['nama_dusun']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 12px;">Status Kepesertaan</label>
                    <select name="status_penerima" class="form-kontrol">
                        <option value="">Semua Kepesertaan</option>
                        <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="usulan" <?= $filterStatus === 'usulan' ? 'selected' : '' ?>>Usulan Baru</option>
                        <option value="graduasi" <?= $filterStatus === 'graduasi' ? 'selected' : '' ?>>Graduasi</option>
                        <option value="ditolak" <?= $filterStatus === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <a href="<?= site_url('admin/bansos/warga') ?>" class="tombol tombol-garis tombol-kecil">Reset Filter</a>
                <button type="submit" class="tombol tombol-utama tombol-kecil">Terapkan Filter</button>
            </div>
        </form>
    </div>

    <!-- Kontrol Limit Per Halaman -->
    <div class="flex-antara" style="margin-bottom: 12px;">
        <div id="infoJumlahBansos" style="font-size: 13px; color: var(--warna-redup);">
            Menampilkan <strong><?= number_format($mulaiDari, 0, ',', '.') ?></strong> - <strong><?= number_format($sampaiDengan, 0, ',', '.') ?></strong> dari <strong><?= number_format($totalData, 0, ',', '.') ?></strong> penerima
        </div>
        <div id="kontrolLimitBansos" style="display: flex; align-items: center; gap: 8px;">
            <span style="font-size: 13px; color: var(--warna-teks-sekunder);">Tampilkan:</span>
            <?php foreach ($pilihanPerPage as $jml) : ?>
                <a href="<?= esc($buatUrlHalaman(1, $jml)) ?>" class="tombol tombol-kecil <?= $perPageAktif === (int) $jml ? 'tombol-utama' : 'tombol-garis' ?>" style="min-height: 30px; padding: 3px 10px; font-size: 12.5px;">
                    <?= $jml ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Tabel Utama Penerima Bansos -->
    <div class="tabel-pembungkus">
        <table class="tabel" style="font-size: 13px;">
            <thead>
                <tr>
                    <th style="width: 44px; text-align: center;">No</th>
                    <th style="min-width: 210px;">Penerima Manfaat</th>
                    <th style="min-width: 170px;">Program &amp; Nominal</th>
                    <th style="min-width: 175px;">Progres Penyaluran</th>
                    <th style="min-width: 195px;">Rincian Tersalurkan</th>
                    <th style="min-width: 135px; text-align: right;">Total Diterima</th>
                    <th style="width: 190px; text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody id="tbodyBansos">
                <?php if (empty($daftarPenerima)) : ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 34px 16px; color: var(--warna-redup);">
                            Belum ada data penerima bantuan sosial pada tab/filter ini.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($daftarPenerima as $idx => $b) : ?>
                        <?php
                        $konfig        = $b['konfig_periode'] ?? \App\Models\BansosPenerimaModel::getKonfigurasiPeriodeProgram($b['periode_salur'] ?? 'Triwulan');
                        $targetUnit    = (int) ($b['target_periode'] ?? $konfig['total_target']);
                        $jumlahSudah   = (int) ($b['jumlah_sudah_unit'] ?? 0);
                        $sisaUnit      = (int) ($b['sisa_periode'] ?? max(0, $targetUnit - $jumlahSudah));
                        $tersalurSemua = ! empty($b['tersalur_semua']);
                        $totalDiterima = (float) ($b['total_nominal_salur'] ?? 0);
                        $riwayatSalur  = $b['riwayat_salur'] ?? [];
                        $rentangSalur  = $b['rentang_salur'] ?? [];
                        $persenSalur   = $targetUnit > 0 ? min(100, (int) round(($jumlahSudah / $targetUnit) * 100)) : 0;

                        $checkedKeList = [];
                        foreach ($riwayatSalur as $rw) {
                            if (strtoupper((string) ($rw['jenis_periode'] ?? '')) === $konfig['jenis']) {
                                $checkedKeList[] = (int) $rw['periode_ke'];
                            }
                        }
                        ?>
                        <tr>
                            <td style="text-align: center; color: var(--warna-redup); font-weight: 600; vertical-align: middle;">
                                <?= $mulaiDari + $idx ?>
                            </td>

                            <td style="vertical-align: middle;">
                                <div style="font-weight: 700; font-size: 13.5px; color: var(--warna-teks);">
                                    <?= esc($b['nama_lengkap'] ?? '-') ?>
                                </div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    NIK <?= esc($b['nik'] ?? '-') ?>
                                </div>
                                <?php if (! empty($b['nomor_kk'])) : ?>
                                    <div style="font-size: 11.5px; color: #64748b; margin-top: 1px;">
                                        KK <?= esc($b['nomor_kk']) ?>
                                    </div>
                                <?php endif; ?>
                                <div style="font-size: 11.5px; color: #64748b; margin-top: 1px;">
                                    Dusun <?= esc($b['nama_dusun'] ?? '-') ?>
                                </div>
                            </td>

                            <td style="vertical-align: middle;">
                                <div style="font-weight: 700; color: var(--warna-teks);">
                                    <?= esc($b['nama_program'] ?? '-') ?>
                                </div>
                                <div style="font-size: 12px; color: #0f766e; font-weight: 600; margin-top: 2px;">
                                    Rp <?= number_format((float) ($b['nominal_bantuan'] ?? 0), 0, ',', '.') ?>
                                    <span style="color: var(--warna-redup); font-weight: 400;">/ <?= esc($konfig['satuan']) ?></span>
                                </div>
                                <div style="font-size: 11.5px; color: var(--warna-redup); margin-top: 1px;">
                                    <?= esc($konfig['nama_jenis']) ?> &bull; Th. <?= esc($b['tahun_penerima']) ?>
                                </div>
                            </td>

                            <td style="vertical-align: middle;">
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 4px;">
                                    <?php if ($jumlahSudah <= 0) : ?>
                                        <span class="lencana lencana-kuning">Belum Salur</span>
                                        <span style="font-size: 11.5px; font-weight: 700; color: #b45309;">0/<?= $targetUnit ?></span>
                                    <?php elseif ($tersalurSemua) : ?>
                                        <span class="lencana lencana-hijau">Tersalur Semua</span>
                                        <span style="font-size: 11.5px; font-weight: 700; color: #0f766e;"><?= $jumlahSudah ?>/<?= $targetUnit ?></span>
                                    <?php else : ?>
                                        <span class="lencana lencana-biru">Berjalan</span>
                                        <span style="font-size: 11.5px; font-weight: 700; color: #0369a1;"><?= $jumlahSudah ?>/<?= $targetUnit ?> <?= esc($konfig['satuan_singkat'] ?? '') ?></span>
                                    <?php endif; ?>
                                </div>

                                <div style="height: 5px; background: #e2e8f0; border-radius: 999px; overflow: hidden;">
                                    <div style="height: 100%; width: <?= $persenSalur ?>%; background: <?= $tersalurSemua ? '#0f766e' : ($jumlahSudah > 0 ? '#0284c7' : '#cbd5e1') ?>;"></div>
                                </div>

                                <div style="font-size: 11.5px; color: var(--warna-redup); margin-top: 3px;">
                                    <?= $tersalurSemua ? 'Lunas 100% (' . $targetUnit . ' ' . esc($konfig['satuan']) . ')' : 'Sisa ' . $sisaUnit . ' ' . esc($konfig['satuan']) . ' lagi' ?>
                                </div>
                            </td>

                            <td style="vertical-align: middle;">
                                <?php if (empty($rentangSalur)) : ?>
                                    <span style="font-size: 12px; color: var(--warna-redup); font-style: italic;">
                                        Belum ada penyaluran
                                    </span>
                                <?php else : ?>
                                    <div style="display: flex; flex-direction: column; gap: 4px; align-items: flex-start;">
                                        <?php foreach ($rentangSalur as $rng) : ?>
                                            <span
                                                title="<?= esc($rng['tooltip']) ?>"
                                                style="display: inline-flex; align-items: center; gap: 6px; background: #f0fdfa; border: 1px solid #99f6e4; color: #0f766e; padding: 3px 9px; border-radius: 7px; font-size: 12px; font-weight: 700; white-space: nowrap;"
                                            >
                                                <span>&#10003; <?= esc($rng['label']) ?></span>
                                                <?php if ((int) $rng['jumlah'] > 1) : ?>
                                                    <span style="background: #0f766e; color: #ffffff; padding: 0 5px; border-radius: 999px; font-size: 10.5px; font-weight: 700;">
                                                        <?= (int) $rng['jumlah'] ?> <?= esc($rng['satuan']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td style="text-align: right; white-space: nowrap; vertical-align: middle; font-variant-numeric: tabular-nums;">
                                <div style="font-weight: 700; font-size: 13.5px; color: <?= $totalDiterima > 0 ? '#0f766e' : 'var(--warna-redup)' ?>;">
                                    Rp <?= number_format($totalDiterima, 0, ',', '.') ?>
                                </div>
                                <div style="font-size: 11px; color: var(--warna-redup); margin-top: 2px;">
                                    <?= $jumlahSudah > 0 ? $jumlahSudah . ' &times; Rp ' . number_format((float) ($b['nominal_bantuan'] ?? 0), 0, ',', '.') : 'Belum cair' ?>
                                </div>
                            </td>

                            <td style="text-align: center; white-space: nowrap; vertical-align: middle;">
                                <?php if (punya_akses('bansos', 'warga')) : ?>
                                    <div class="grup-tombol" style="justify-content: center;">
                                        <button
                                            type="button"
                                            class="tombol tombol-utama tombol-kecil btn-buka-modal-salur"
                                            data-id="<?= (int) $b['id'] ?>"
                                            data-nama="<?= esc($b['nama_lengkap'] ?? '') ?>"
                                            data-program="<?= esc($b['nama_program'] ?? '') ?>"
                                            data-nominal="<?= (int) ($b['nominal_bantuan'] ?? 0) ?>"
                                            data-konfig="<?= esc(json_encode($konfig)) ?>"
                                            data-terpilih="<?= esc(json_encode($checkedKeList)) ?>"
                                        >
                                            Salurkan
                                        </button>
                                        <a href="<?= site_url('admin/bansos/warga/ubah/' . (int) $b['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                            Ubah
                                        </a>
                                        <form
                                            action="<?= site_url('admin/bansos/warga/hapus/' . (int) $b['id']) ?>"
                                            method="post"
                                            style="display: inline;"
                                            data-judul="Hapus Data Penerima"
                                            data-konfirmasi="Hapus <?= esc($b['nama_lengkap'] ?? 'warga ini') ?> beserta seluruh riwayat penyalurannya?"
                                            data-konfirmasi-jenis="bahaya"
                                        >
                                            <?= csrf_field() ?>
                                            <button type="submit" class="tombol tombol-bahaya tombol-kecil">Hapus</button>
                                        </form>
                                    </div>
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

    <!-- Paginasi -->
    <div id="paginasiBansos">
        <?php if ($totalHalaman > 1) : ?>
            <div class="flex-antara" style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--warna-batas);">
                <div style="font-size: 13px; color: var(--warna-redup);">
                    Halaman <strong><?= $halamanAktif ?></strong> dari <strong><?= $totalHalaman ?></strong>
                </div>
                <div class="grup-tombol">
                    <?php if ($halamanAktif > 1) : ?>
                        <a href="<?= esc($buatUrlHalaman($halamanAktif - 1)) ?>" class="tombol tombol-garis tombol-kecil">Previous</a>
                    <?php endif; ?>
                    <?php if ($halamanAktif < $totalHalaman) : ?>
                        <a href="<?= esc($buatUrlHalaman($halamanAktif + 1)) ?>" class="tombol tombol-utama tombol-kecil">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Checklist Penyaluran Sinkron Program -->
<div id="modalCatatSalur" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="judulModalSalur">
    <div class="modal-box" style="max-width: 580px;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--warna-batas); display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 id="judulModalSalur" style="margin: 0; font-size: 1rem; font-weight: 700;">Checklist Penyaluran Bantuan</h3>
                <div id="subModalSalur" style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">-</div>
            </div>
            <button type="button" id="btnTutupModalSalur" style="background: none; border: none; font-size: 1.35rem; cursor: pointer; color: #64748b;">&times;</button>
        </div>

        <form method="post" action="<?= site_url('admin/bansos/warga/salurkan') ?>" style="padding: 18px 20px;">
            <?= csrf_field() ?>
            <input type="hidden" name="id_penerima" id="salurIdPenerima" value="">
            <input type="hidden" name="redirect_query" id="salurRedirectQuery" value="<?= esc($_SERVER['QUERY_STRING'] ?? '') ?>">

            <div style="background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 10px; padding: 12px 14px; margin-bottom: 14px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #0f766e;" id="salurBadgeJadwal">
                            Jadwal Program: Triwulan (4 Tahap)
                        </div>
                        <div style="font-size: 14px; font-weight: 700; color: #0f172a; margin-top: 2px;" id="salurRingkasanProgress">
                            0 dari 4 Triwulan Terpilih (Sisa 4 Triwulan lagi)
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 11px; color: #475569;">Total Akumulasi Dana</div>
                        <div style="font-size: 15px; font-weight: 700; color: #0f766e;" id="salurTotalAkumulasi">Rp 0</div>
                    </div>
                </div>
            </div>

            <div class="form-grup" style="margin-bottom: 14px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <label class="form-label" style="margin: 0;">Centang Periode yang Sudah Disalurkan:</label>
                    <div style="display: flex; gap: 6px;">
                        <button type="button" id="btnCentangSemuaSalur" class="tombol tombol-garis tombol-kecil" style="min-height: 26px; padding: 2px 8px; font-size: 11.5px;">Centang Semua</button>
                        <button type="button" id="btnKosongkanSalur" class="tombol tombol-netral tombol-kecil" style="min-height: 26px; padding: 2px 8px; font-size: 11.5px;">Kosongkan</button>
                    </div>
                </div>

                <div
                    id="gridChecklistSalur"
                    style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px;"
                ></div>
            </div>

            <div class="grid-2" style="margin-bottom: 12px;">
                <div class="form-grup">
                    <label class="form-label" for="salurNominal">Nominal per Periode (Rp) *</label>
                    <input type="number" id="salurNominal" name="nominal_salur" class="form-kontrol" min="0" step="1000" required value="0">
                </div>

                <div class="form-grup">
                    <label class="form-label" for="salurTanggal">Tanggal Penyaluran *</label>
                    <input type="date" id="salurTanggal" name="tanggal_salur" class="form-kontrol" required value="<?= date('Y-m-d') ?>">
                </div>
            </div>

            <div class="grid-2" style="margin-bottom: 16px;">
                <div class="form-grup">
                    <label class="form-label" for="salurMetode">Metode Penyaluran</label>
                    <select id="salurMetode" name="metode_salur" class="form-kontrol">
                        <option value="Tunai Langsung">Tunai Langsung (Kantor Gampong / Pos)</option>
                        <option value="Transfer Rekening / KKS">Transfer Rekening / Kartu KKS</option>
                        <option value="Barang / Sembako">Barang / Paket Sembako</option>
                    </select>
                </div>

                <div class="form-grup">
                    <label class="form-label" for="salurCatatan">Catatan (Opsional)</label>
                    <input type="text" id="salurCatatan" name="catatan" class="form-kontrol" placeholder="Keterangan tambahan">
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 12px; border-top: 1px solid var(--warna-batas);">
                <button type="button" id="btnBatalModalSalur" class="tombol tombol-netral tombol-kecil">Batal</button>
                <button type="submit" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="centang" class="ikon-kecil"></span>
                    <span>Simpan Checklist Penyaluran</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const headerFilter          = document.getElementById('headerToggleFilterBansos');
    const panelFilter           = document.getElementById('isiPanelFilterBansos');
    const labelToggle           = document.getElementById('labelToggleFilterBansos');
    const ikonToggle            = document.getElementById('ikonToggleFilterBansos');
    const inputCariLive         = document.getElementById('inputCariLiveBansos');
    const statusCariLive        = document.getElementById('statusCariLiveBansos');
    const selectTahunAtas       = document.getElementById('selectTahunBansos');
    const inputTahunPanel       = document.getElementById('inputTahunPanelBansos');
    const inputTahunRekapPanel  = document.getElementById('inputTahunRekapPanel');
    const selectProgramPanel    = document.getElementById('selectProgramPanel');
    const selectPeriodeCepat    = document.getElementById('selectPeriodeCepat');
    const selectPeriodePanel    = document.getElementById('selectPeriodePanel');

    // Delegasi tombol Sembunyikan/Tampilkan pada kotak Rekap Akumulasi
    document.addEventListener('click', function (e) {
        const btnRekap = e.target.closest('#btnToggleRekapSalur');
        if (!btnRekap) return;
        const isiRekap = document.getElementById('isiRekapAkumulasi');
        if (!isiRekap) return;
        const tertutup = isiRekap.style.display === 'none';
        isiRekap.style.display = tertutup ? 'block' : 'none';
        btnRekap.textContent = tertutup ? 'Sembunyikan' : 'Tampilkan';
    });

    // Delegasi pilihan Tahun khusus di dalam kotak Rekap Akumulasi
    document.addEventListener('change', function (e) {
        if (e.target && e.target.id === 'selectTahunRekap') {
            if (inputTahunRekapPanel) {
                inputTahunRekapPanel.value = e.target.value;
            }
            jalankanFilterLangsung();
        }
    });

    // Delegasi klik Tab Program Bansos
    document.addEventListener('click', function (e) {
        const tabBtn = e.target.closest('.tab-program-bansos');
        if (!tabBtn || !selectProgramPanel) return;
        e.preventDefault();
        selectProgramPanel.value = tabBtn.getAttribute('data-program-id') || '';
        jalankanFilterLangsung();
    });

    if (headerFilter && panelFilter) {
        headerFilter.addEventListener('click', function () {
            const akanBuka = panelFilter.style.display === 'none';
            panelFilter.style.display = akanBuka ? 'block' : 'none';
            headerFilter.setAttribute('aria-expanded', akanBuka ? 'true' : 'false');
            if (labelToggle) labelToggle.textContent = akanBuka ? 'Tutup Filter' : 'Buka Filter';
            if (ikonToggle) ikonToggle.style.transform = akanBuka ? 'rotate(180deg)' : 'rotate(0deg)';
        });
    }

    let timerCari       = null;
    let pengontrolFetch = null;

    function jalankanFilterLangsung() {
        if (!panelFilter) return;
        if (pengontrolFetch) pengontrolFetch.abort();
        pengontrolFetch = new AbortController();

        const formData = new FormData(panelFilter);
        const params   = new URLSearchParams();
        formData.forEach(function (val, key) {
            const nilai = String(val).trim();
            if (nilai !== '') params.set(key, nilai);
        });

        const urlTujuan = panelFilter.getAttribute('action') + (params.toString() !== '' ? '?' + params.toString() : '');
        if (statusCariLive) statusCariLive.textContent = 'Memuat...';

        fetch(urlTujuan, {
            signal: pengontrolFetch.signal,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.text(); })
        .then(function (html) {
            const doc = new DOMParser().parseFromString(html, 'text/html');

            [
                'statNilaiAktif', 'statLabelAktif',
                'statNilaiSudah', 'statLabelSudah',
                'statNilaiBelum', 'statLabelBelum',
                'statNilaiDana', 'statLabelDana'
            ].forEach(function (idStat) {
                const asal   = doc.getElementById(idStat);
                const target = document.getElementById(idStat);
                if (asal && target) target.textContent = asal.textContent;
            });

            [
                'blokRekapAkumulasi',
                'wadahTabProgramBansos',
                'tbodyBansos',
                'infoJumlahBansos',
                'kontrolLimitBansos',
                'paginasiBansos'
            ].forEach(function (idEl) {
                const asal   = doc.getElementById(idEl);
                const target = document.getElementById(idEl);
                if (asal && target) target.innerHTML = asal.innerHTML;
            });

            ['btnExportExcelBansos', 'btnCetakBansos', 'btnTambahPenerimaBansos'].forEach(function (idBtn) {
                const baru = doc.getElementById(idBtn);
                const lama = document.getElementById(idBtn);
                if (baru && lama) lama.setAttribute('href', baru.getAttribute('href'));
            });

            const badgeBaru = doc.getElementById('badgeFilterAktifBansos');
            const badgeLama = document.getElementById('badgeFilterAktifBansos');
            if (badgeBaru && badgeLama) {
                badgeLama.style.display = badgeBaru.style.display;
                badgeLama.textContent   = badgeBaru.textContent;
            }

            window.history.replaceState(null, '', urlTujuan);
            if (statusCariLive) statusCariLive.textContent = '';
        })
        .catch(function (err) {
            if (err.name !== 'AbortError' && statusCariLive) statusCariLive.textContent = '';
        });
    }

    if (selectTahunAtas && inputTahunPanel) {
        selectTahunAtas.addEventListener('change', function () {
            inputTahunPanel.value = this.value;
            if (inputTahunRekapPanel && this.value !== 'semua') {
                inputTahunRekapPanel.value = this.value;
            }
            jalankanFilterLangsung();
        });
    }

    if (selectPeriodeCepat && selectPeriodePanel) {
        selectPeriodeCepat.addEventListener('change', function () {
            selectPeriodePanel.value = this.value;
            jalankanFilterLangsung();
        });
    }

    if (inputCariLive) {
        inputCariLive.addEventListener('input', function () {
            clearTimeout(timerCari);
            timerCari = setTimeout(jalankanFilterLangsung, 250);
        });
    }

    // Logika Modal Checklist Penyaluran
    const modalSalur      = document.getElementById('modalCatatSalur');
    const subModal        = document.getElementById('subModalSalur');
    const inputIdSalur    = document.getElementById('salurIdPenerima');
    const inputRedirect   = document.getElementById('salurRedirectQuery');
    const badgeJadwal     = document.getElementById('salurBadgeJadwal');
    const ringkasanProg   = document.getElementById('salurRingkasanProgress');
    const totalAkumulasi  = document.getElementById('salurTotalAkumulasi');
    const gridChecklist   = document.getElementById('gridChecklistSalur');
    const inputNominal    = document.getElementById('salurNominal');
    const btnCentangSemua = document.getElementById('btnCentangSemuaSalur');
    const btnKosongkan    = document.getElementById('btnKosongkanSalur');
    const btnTutup        = document.getElementById('btnTutupModalSalur');
    const btnBatal        = document.getElementById('btnBatalModalSalur');

    let konfigAktifModal = null;

    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function perbaruiRingkasanModal() {
        if (!konfigAktifModal || !gridChecklist) return;

        const semuaBox     = gridChecklist.querySelectorAll('input[type="checkbox"]');
        const terpilihBox  = gridChecklist.querySelectorAll('input[type="checkbox"]:checked');
        const jumlahSudah  = terpilihBox.length;
        const totalTarget  = parseInt(konfigAktifModal.total_target, 10) || semuaBox.length;
        const sisa         = Math.max(0, totalTarget - jumlahSudah);
        const satuan       = konfigAktifModal.satuan || 'Tahap';
        const nominalUnit  = parseFloat(inputNominal.value) || 0;

        semuaBox.forEach(function (cb) {
            const kartu = cb.closest('label');
            if (!kartu) return;
            if (cb.checked) {
                kartu.style.background = '#f0fdfa';
                kartu.style.borderColor = '#0f766e';
                kartu.style.color = '#0f172a';
            } else {
                kartu.style.background = '#ffffff';
                kartu.style.borderColor = '#cbd5e1';
                kartu.style.color = '#475569';
            }
        });

        if (jumlahSudah === 0) {
            ringkasanProg.textContent = 'Belum Salur (0 dari ' + totalTarget + ' ' + satuan + ' · Sisa ' + totalTarget + ' ' + satuan + ' lagi)';
        } else if (jumlahSudah >= totalTarget) {
            ringkasanProg.textContent = 'Tersalur Semua (' + jumlahSudah + ' dari ' + totalTarget + ' ' + satuan + ' · Lunas 100%)';
        } else {
            ringkasanProg.textContent = jumlahSudah + ' dari ' + totalTarget + ' ' + satuan + ' Sudah Salur (Sisa ' + sisa + ' ' + satuan + ' lagi)';
        }

        totalAkumulasi.textContent = formatRupiah(jumlahSudah * nominalUnit);
    }

    function renderChecklistModal(konfig, terpilihList) {
        konfigAktifModal = konfig;
        gridChecklist.innerHTML = '';

        badgeJadwal.textContent = 'Jadwal Program: ' + (konfig.nama_jenis || 'Triwulan') + ' (' + konfig.total_target + ' ' + konfig.satuan + ')';

        (konfig.items || []).forEach(function (item) {
            const ke         = parseInt(item.ke, 10);
            const isChecked  = terpilihList.includes(ke);
            const labelKartu = document.createElement('label');

            labelKartu.style.cssText = 'display: flex; align-items: flex-start; gap: 8px; padding: 9px 10px; border: 1.5px solid #cbd5e1; border-radius: 8px; cursor: pointer; user-select: none; transition: all 0.15s ease;';

            const cb = document.createElement('input');
            cb.type    = 'checkbox';
            cb.name    = 'periode_ke[]';
            cb.value   = String(ke);
            cb.checked = isChecked;
            cb.style.marginTop = '3px';
            cb.addEventListener('change', perbaruiRingkasanModal);

            const teksWrap = document.createElement('div');
            const judulItem = document.createElement('div');
            judulItem.style.cssText = 'font-size: 12.5px; font-weight: 700; line-height: 1.25;';
            judulItem.textContent = item.label_pendek || item.label;

            const ketItem = document.createElement('div');
            ketItem.style.cssText = 'font-size: 11px; color: #64748b; margin-top: 2px;';
            ketItem.textContent = item.keterangan || '';

            teksWrap.appendChild(judulItem);
            teksWrap.appendChild(ketItem);

            labelKartu.appendChild(cb);
            labelKartu.appendChild(teksWrap);
            gridChecklist.appendChild(labelKartu);
        });

        perbaruiRingkasanModal();
    }

    if (inputNominal) {
        inputNominal.addEventListener('input', perbaruiRingkasanModal);
    }

    if (btnCentangSemua) {
        btnCentangSemua.addEventListener('click', function () {
            gridChecklist.querySelectorAll('input[type="checkbox"]').forEach(function (cb) { cb.checked = true; });
            perbaruiRingkasanModal();
        });
    }

    if (btnKosongkan) {
        btnKosongkan.addEventListener('click', function () {
            gridChecklist.querySelectorAll('input[type="checkbox"]').forEach(function (cb) { cb.checked = false; });
            perbaruiRingkasanModal();
        });
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-buka-modal-salur');
        if (!btn || !modalSalur) return;

        inputIdSalur.value = btn.getAttribute('data-id') || '';
        if (inputRedirect) {
            inputRedirect.value = window.location.search.replace(/^\?/, '');
        }
        subModal.textContent = (btn.getAttribute('data-nama') || '-') + ' • ' + (btn.getAttribute('data-program') || '-');
        inputNominal.value = btn.getAttribute('data-nominal') || '0';

        let konfig = null;
        let terpilih = [];
        try {
            konfig = JSON.parse(btn.getAttribute('data-konfig') || 'null');
            terpilih = JSON.parse(btn.getAttribute('data-terpilih') || '[]');
        } catch (err) {}

        if (konfig) {
            renderChecklistModal(konfig, terpilih);
        }

        modalSalur.classList.add('aktif');
    });

    function tutupModalSalur() {
        if (modalSalur) modalSalur.classList.remove('aktif');
    }

    if (btnTutup) btnTutup.addEventListener('click', tutupModalSalur);
    if (btnBatal) btnBatal.addEventListener('click', tutupModalSalur);
    if (modalSalur) {
        modalSalur.addEventListener('click', function (e) {
            if (e.target === modalSalur) tutupModalSalur();
        });
    }
});
</script>

<?= $this->endSection() ?>
