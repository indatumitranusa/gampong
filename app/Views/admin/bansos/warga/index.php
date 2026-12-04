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

$panelFilterTerbuka = $jumlahFilterAktif > 0;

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
            aria-expanded="<?= $panelFilterTerbuka ? 'true' : 'false' ?>"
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
                <span id="labelToggleFilterBansos"><?= $panelFilterTerbuka ? 'Tutup Filter' : 'Buka Filter' ?></span>
                <span id="ikonToggleFilterBansos" data-ikon="chevron-bawah" class="ikon-kecil" style="transition: transform 0.2s ease;<?= $panelFilterTerbuka ? ' transform: rotate(180deg);' : '' ?>"></span>
            </button>
        </div>

        <form
            id="isiPanelFilterBansos"
            method="get"
            action="<?= site_url('admin/bansos/warga') ?>"
            autocomplete="off"
            style="display: <?= $panelFilterTerbuka ? 'block' : 'none' ?>; padding: 14px; border-top: 1px solid var(--warna-batas); background: #ffffff;"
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
                                            data-riwayat="<?= esc(json_encode($riwayatSalur)) ?>"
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

<!-- Modal Checklist Penyaluran Bansos (Tanggal Berbeda Per Periode & Format dd/mm/yyyy) -->
<div id="modalSalurBansos" style="display: none; position: fixed; inset: 0; z-index: 999; background: rgba(15, 23, 42, 0.55); align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 14px; width: 100%; max-width: 680px; max-height: 92vh; overflow-y: auto; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.28);">
        <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-weight: 700; font-size: 16px; color: #0f172a;">Catat &amp; Checklist Penyaluran Bansos</div>
                <div id="subJudulModalSalur" style="font-size: 12.5px; color: #475569; margin-top: 2px;">-</div>
            </div>
            <button type="button" id="btnTutupModalSalur" style="background: none; border: none; font-size: 22px; line-height: 1; cursor: pointer; color: #64748b;">&times;</button>
        </div>

        <form method="post" action="<?= site_url('admin/bansos/warga/salurkan') ?>" style="padding: 18px 20px;">
            <?= csrf_field() ?>
            <input type="hidden" name="id_penerima" id="salurIdPenerima" value="">
            <input type="hidden" name="redirect_query" value="<?= esc($_SERVER['QUERY_STRING'] ?? '') ?>">

            <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px; margin-bottom: 14px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                    <div>
                        <div id="judulChecklistModal" style="font-weight: 700; font-size: 13px; color: #0f172a;">Pilih Periode Penyaluran</div>
                        <div id="infoSisaChecklistModal" style="font-size: 12px; font-weight: 600; color: #0f766e; margin-top: 2px;">-</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <div id="totalAkumulasiModal" style="font-size: 12.5px; font-weight: 700; color: #0f766e; background: #f0fdfa; border: 1px solid #99f6e4; padding: 4px 10px; border-radius: 8px;">
                            Total: Rp 0
                        </div>
                        <button type="button" id="btnModalCentangSemua" class="tombol tombol-garis tombol-kecil" style="min-height: 26px; padding: 2px 8px; font-size: 11px;">Semua</button>
                        <button type="button" id="btnModalReset" class="tombol tombol-netral tombol-kecil" style="min-height: 26px; padding: 2px 8px; font-size: 11px;">Reset</button>
                    </div>
                </div>

                <div id="gridChecklistModal" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(195px, 1fr)); gap: 8px;"></div>
            </div>

            <div class="grid-2" style="margin-bottom: 12px;">
                <div class="form-grup">
                    <label class="form-label" for="salurNominalUnit">Nominal Bantuan per Periode (Rp) *</label>
                    <input type="number" id="salurNominalUnit" name="nominal_salur" class="form-kontrol" min="0" step="1000" required value="0">
                </div>

                <div class="form-grup">
                    <label class="form-label" for="salurMetode">Metode Penyaluran *</label>
                    <select id="salurMetode" name="metode_salur" class="form-kontrol">
                        <option value="Tunai Langsung">Tunai Langsung</option>
                        <option value="Transfer Bank / KKS">Transfer Bank / KKS</option>
                        <option value="Kantor Pos">Kantor Pos</option>
                        <option value="Penyerahan Barang / Sembako">Penyerahan Barang / Sembako</option>
                    </select>
                </div>
            </div>

            <div class="form-grup" style="margin-bottom: 16px;">
                <label class="form-label" for="salurCatatan">Catatan Penyaluran (Opsional)</label>
                <input type="text" id="salurCatatan" name="catatan" class="form-kontrol" placeholder="Contoh: Disalurkan di Kantor Keuchik">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 12px; border-top: 1px solid #e2e8f0;">
                <button type="button" id="btnBatalModalSalur" class="tombol tombol-netral tombol-kecil">Batal</button>
                <button type="submit" class="tombol tombol-utama tombol-kecil">Simpan Penyaluran</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    // 1. Toggle Panel Filter Lipat
    const headerFilter = document.getElementById('headerToggleFilterBansos');
    const btnFilter    = document.getElementById('btnToggleFilterBansos');
    const panelFilter  = document.getElementById('isiPanelFilterBansos');
    const labelFilter  = document.getElementById('labelToggleFilterBansos');
    const ikonFilter   = document.getElementById('ikonToggleFilterBansos');

    function aturPanelFilter(buka) {
        if (!panelFilter) return;
        panelFilter.style.display = buka ? 'block' : 'none';
        if (headerFilter) headerFilter.setAttribute('aria-expanded', buka ? 'true' : 'false');
        if (labelFilter) labelFilter.textContent = buka ? 'Tutup Filter' : 'Buka Filter';
        if (ikonFilter) ikonFilter.style.transform = buka ? 'rotate(180deg)' : 'rotate(0deg)';
    }

    function togglePanelFilter() {
        if (!panelFilter) return;
        const sedangTerbuka = window.getComputedStyle(panelFilter).display !== 'none';
        aturPanelFilter(!sedangTerbuka);
    }

    if (headerFilter && panelFilter) {
        headerFilter.addEventListener('click', function (e) {
            if (btnFilter && btnFilter.contains(e.target)) return;
            togglePanelFilter();
        });
        headerFilter.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                togglePanelFilter();
            }
        });
    }

    if (btnFilter && panelFilter) {
        btnFilter.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            togglePanelFilter();
        });
    }

    // 2. Pencarian Live Otomatis pada #inputCariLiveBansos Tanpa Kehilangan Fokus
    const inputCariLive  = document.getElementById('inputCariLiveBansos');
    const statusCariLive = document.getElementById('statusCariLiveBansos');
    const tbodyBansos    = document.getElementById('tbodyBansos');
    let timerCariLive    = null;
    let ctrlCariLive     = null;
    let timerStatusLive  = null;

    function sinkronElemen(docSumber, selector, mode) {
        const sumber = docSumber.querySelector(selector);
        const target = document.querySelector(selector);
        if (!sumber || !target) return;

        if (mode === 'html') {
            target.innerHTML = sumber.innerHTML;
        } else if (mode === 'text') {
            target.textContent = sumber.textContent;
        } else if (mode === 'href') {
            const hrefBaru = sumber.getAttribute('href');
            if (hrefBaru) target.setAttribute('href', hrefBaru);
        } else if (mode === 'badge') {
            target.textContent = sumber.textContent;
            target.style.display = sumber.style.display;
        }
    }

    async function jalankanPencarianLive() {
        if (!panelFilter || !inputCariLive || !tbodyBansos) return;

        if (ctrlCariLive) {
            ctrlCariLive.abort();
        }
        ctrlCariLive = new AbortController();

        const actionUrl = new URL(panelFilter.getAttribute('action') || window.location.href, window.location.origin);
        const params    = new URLSearchParams(new FormData(panelFilter));
        params.set('page', '1');
        actionUrl.search = params.toString();

        if (statusCariLive) {
            clearTimeout(timerStatusLive);
            statusCariLive.textContent = 'Mencari...';
        }
        tbodyBansos.style.opacity = '0.55';
        tbodyBansos.style.transition = 'opacity 0.15s ease';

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

            if (!docBaru.querySelector('#tbodyBansos')) {
                window.location.href = actionUrl.toString();
                return;
            }

            sinkronElemen(docBaru, '#tbodyBansos', 'html');
            sinkronElemen(docBaru, '#infoJumlahBansos', 'html');
            sinkronElemen(docBaru, '#kontrolLimitBansos', 'html');
            sinkronElemen(docBaru, '#paginasiBansos', 'html');
            sinkronElemen(docBaru, '#badgeFilterAktifBansos', 'badge');
            sinkronElemen(docBaru, '#btnExportExcelBansos', 'href');
            sinkronElemen(docBaru, '#btnCetakBansos', 'href');

            sinkronElemen(docBaru, '#statNilaiAktif', 'text');
            sinkronElemen(docBaru, '#statLabelAktif', 'text');
            sinkronElemen(docBaru, '#statNilaiSudah', 'text');
            sinkronElemen(docBaru, '#statLabelSudah', 'text');
            sinkronElemen(docBaru, '#statNilaiBelum', 'text');
            sinkronElemen(docBaru, '#statLabelBelum', 'text');
            sinkronElemen(docBaru, '#statNilaiDana', 'text');
            sinkronElemen(docBaru, '#statLabelDana', 'text');

            if (typeof window.renderIkon === 'function') {
                window.renderIkon(tbodyBansos);
            }

            if (window.history && typeof window.history.replaceState === 'function') {
                window.history.replaceState({ pjaxUrl: actionUrl.toString() }, document.title, actionUrl.toString());
            }

            if (statusCariLive) {
                statusCariLive.textContent = 'Selesai';
                timerStatusLive = setTimeout(function () {
                    statusCariLive.textContent = '';
                }, 1400);
            }
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            if (statusCariLive) {
                statusCariLive.textContent = 'Gagal memuat';
            }
        } finally {
            tbodyBansos.style.opacity = '1';
        }
    }

    if (inputCariLive && panelFilter) {
        inputCariLive.addEventListener('input', function () {
            clearTimeout(timerCariLive);
            if (statusCariLive) {
                clearTimeout(timerStatusLive);
                statusCariLive.textContent = 'Mengetik...';
            }
            timerCariLive = setTimeout(jalankanPencarianLive, 350);
        });

        inputCariLive.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(timerCariLive);
                jalankanPencarianLive();
            }
        });
    }

    // 3. Toggle Sembunyikan / Tampilkan Rekap Akumulasi
    const btnToggleRekap = document.getElementById('btnToggleRekapSalur');
    const isiRekap       = document.getElementById('isiRekapAkumulasi');
    if (btnToggleRekap && isiRekap) {
        btnToggleRekap.addEventListener('click', function () {
            const tersembunyi = window.getComputedStyle(isiRekap).display === 'none';
            isiRekap.style.display = tersembunyi ? 'block' : 'none';
            this.textContent = tersembunyi ? 'Sembunyikan' : 'Tampilkan';
        });
    }

    // 4. Navigasi Cepat Dropdown Tahun, Periode, dan Tahun Rekap (Kompatibel PJAX)
    function pindahFilterCepat(perubahanParam, resetHalaman) {
        const url = new URL(window.location.href);
        Object.keys(perubahanParam).forEach(function (kunci) {
            const nilai = perubahanParam[kunci];
            if (nilai === '' || nilai === null || nilai === undefined) {
                url.searchParams.delete(kunci);
            } else {
                url.searchParams.set(kunci, nilai);
            }
        });
        if (resetHalaman) {
            url.searchParams.set('page', '1');
        }

        if (window.history && typeof window.history.pushState === 'function') {
            window.history.pushState({ pjaxUrl: url.toString() }, document.title, url.toString());
            window.dispatchEvent(new PopStateEvent('popstate'));
        } else {
            window.location.href = url.toString();
        }
    }

    document.getElementById('selectTahunBansos')?.addEventListener('change', function () {
        pindahFilterCepat({ tahun: this.value }, true);
    });

    document.getElementById('selectPeriodeCepat')?.addEventListener('change', function () {
        pindahFilterCepat({ periode: this.value }, true);
    });

    document.getElementById('selectTahunRekap')?.addEventListener('change', function () {
        pindahFilterCepat({ tahun_rekap: this.value }, false);
    });

    // 5. Modal Checklist Penyaluran Bansos (Event Delegation agar Tetap Aktif Setelah Live Search)
    const modal          = document.getElementById('modalSalurBansos');
    const subJudul       = document.getElementById('subJudulModalSalur');
    const idPenerimaInp  = document.getElementById('salurIdPenerima');
    const gridModal      = document.getElementById('gridChecklistModal');
    const judulModal     = document.getElementById('judulChecklistModal');
    const infoSisaModal  = document.getElementById('infoSisaChecklistModal');
    const totalAkumModal = document.getElementById('totalAkumulasiModal');
    const nominalUnitInp = document.getElementById('salurNominalUnit');

    if (!modal || !gridModal) return;

    let konfigAktif = null;

    function tglHariIniDmy() {
        const d = new Date();
        return String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0') + '/' + d.getFullYear();
    }

    function isoKeDmy(iso) {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
        const p = iso.split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }

    function dmyKeIso(dmy) {
        if (!dmy) return '';
        const m = dmy.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
        return m ? (m[3] + '-' + m[2].padStart(2, '0') + '-' + m[1].padStart(2, '0')) : '';
    }

    function formatRp(n) {
        return 'Rp ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function hitungTotalModal() {
        if (!konfigAktif) return;
        const boxes      = gridModal.querySelectorAll('input[type="checkbox"]');
        const checked    = gridModal.querySelectorAll('input[type="checkbox"]:checked');
        const jmlSudah   = checked.length;
        const totalTgt   = parseInt(konfigAktif.total_target, 10) || boxes.length;
        const sisa       = Math.max(0, totalTgt - jmlSudah);
        const satuan     = konfigAktif.satuan || 'Tahap';
        const nomUnit    = parseFloat(nominalUnitInp.value || '0') || 0;

        boxes.forEach(function (cb) {
            const card   = cb.closest('.item-modal-periode');
            const tglInp = card ? card.querySelector('.tgl-modal-item') : null;
            const btnCal = card ? card.querySelector('.btn-cal-modal') : null;
            if (cb.checked) {
                if (card) { card.style.background = '#f0fdfa'; card.style.borderColor = '#0f766e'; }
                if (tglInp) {
                    tglInp.disabled = false;
                    tglInp.style.background = '#ffffff';
                    if (!tglInp.value.trim()) tglInp.value = tglHariIniDmy();
                }
                if (btnCal) btnCal.disabled = false;
            } else {
                if (card) { card.style.background = '#ffffff'; card.style.borderColor = '#cbd5e1'; }
                if (tglInp) { tglInp.disabled = true; tglInp.style.background = '#f1f5f9'; }
                if (btnCal) btnCal.disabled = true;
            }
        });

        infoSisaModal.textContent = jmlSudah >= totalTgt
            ? 'Tersalur Semua (' + jmlSudah + '/' + totalTgt + ' ' + satuan + ' · Lunas 100%)'
            : 'Sudah Salur ' + jmlSudah + '/' + totalTgt + ' ' + satuan + ' (Sisa ' + sisa + ' ' + satuan + ')';
        totalAkumModal.textContent = jmlSudah + ' × ' + formatRp(nomUnit) + ' = ' + formatRp(jmlSudah * nomUnit);
    }

    nominalUnitInp.addEventListener('input', hitungTotalModal);

    function bukaModalSalurDariTombol(btn) {
        const idPenerima = btn.dataset.id || '';
        const namaWarga  = btn.dataset.nama || '-';
        const namaProg   = btn.dataset.program || '-';
        const nomProgram = parseFloat(btn.dataset.nominal || '0') || 0;
        let konfig       = {};
        let riwayat      = [];
        let terpilih     = [];

        try { konfig = JSON.parse(btn.dataset.konfig || '{}'); } catch (e) {}
        try { riwayat = JSON.parse(btn.dataset.riwayat || '[]'); } catch (e) {}
        try { terpilih = JSON.parse(btn.dataset.terpilih || '[]'); } catch (e) {}

        konfigAktif = konfig;
        idPenerimaInp.value = idPenerima;
        subJudul.textContent = namaWarga + ' — ' + namaProg;
        judulModal.textContent = 'Checklist ' + (konfig.nama_jenis || 'Penyaluran');
        nominalUnitInp.value = Math.round(nomProgram);

        const petaSudah = {};
        terpilih.forEach(function (keVal) {
            const ke = parseInt(keVal, 10);
            if (ke > 0) petaSudah[ke] = tglHariIniDmy();
        });
        riwayat.forEach(function (rw) {
            const ke = parseInt(rw.periode_ke, 10);
            if (ke > 0) {
                petaSudah[ke] = isoKeDmy(rw.tanggal_salur) || tglHariIniDmy();
            }
        });

        gridModal.innerHTML = '';
        (konfig.items || []).forEach(function (item) {
            const ke        = parseInt(item.ke, 10);
            const isChecked = Object.prototype.hasOwnProperty.call(petaSudah, ke);
            const tglVal    = petaSudah[ke] || (isChecked ? tglHariIniDmy() : '');

            const card = document.createElement('div');
            card.className = 'item-modal-periode';
            card.style.cssText = 'padding: 8px 10px; border: 1.5px solid #cbd5e1; border-radius: 8px; background: #ffffff;';

            const lbl = document.createElement('label');
            lbl.style.cssText = 'display: flex; align-items: flex-start; gap: 7px; cursor: pointer;';

            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.name = 'periode_ke[]';
            cb.value = String(ke);
            cb.checked = isChecked;
            cb.style.marginTop = '3px';
            cb.addEventListener('change', hitungTotalModal);

            const txt = document.createElement('div');
            txt.innerHTML = '<div style="font-size: 12.5px; font-weight: 700; color: #0f172a;">' + (item.label_pendek || item.label) + '</div>' +
                            '<div style="font-size: 11px; color: #64748b;">' + (item.keterangan || '') + '</div>';

            lbl.appendChild(cb);
            lbl.appendChild(txt);

            const rowTgl = document.createElement('div');
            rowTgl.style.cssText = 'margin-top: 6px; padding-top: 5px; border-top: 1px dashed #cbd5e1; display: flex; gap: 4px;';

            const inpTgl = document.createElement('input');
            inpTgl.type = 'text';
            inpTgl.name = 'tanggal_salur[' + ke + ']';
            inpTgl.className = 'form-kontrol tgl-modal-item';
            inpTgl.setAttribute('data-no-format', '');
            inpTgl.maxLength = 10;
            inpTgl.placeholder = 'dd/mm/yyyy';
            inpTgl.value = tglVal;
            inpTgl.disabled = !isChecked;
            inpTgl.style.cssText = 'height: 27px; min-height: 27px; font-size: 11.5px; padding: 2px 6px;';
            inpTgl.addEventListener('input', function () {
                let v = this.value.replace(/\D/g, '').slice(0, 8);
                this.value = v.length >= 5 ? (v.slice(0, 2) + '/' + v.slice(2, 4) + '/' + v.slice(4))
                    : (v.length >= 3 ? (v.slice(0, 2) + '/' + v.slice(2)) : v);
            });

            const hiddenDate = document.createElement('input');
            hiddenDate.type = 'date';
            hiddenDate.style.cssText = 'position: absolute; opacity: 0; pointer-events: none; width: 0; height: 0;';
            hiddenDate.addEventListener('change', function () {
                if (this.value) inpTgl.value = isoKeDmy(this.value);
            });

            const btnCal = document.createElement('button');
            btnCal.type = 'button';
            btnCal.className = 'tombol tombol-netral btn-cal-modal';
            btnCal.innerHTML = '&#128197;';
            btnCal.disabled = !isChecked;
            btnCal.style.cssText = 'height: 27px; min-height: 27px; padding: 0 6px; font-size: 11px;';
            btnCal.addEventListener('click', function () {
                const iso = dmyKeIso(inpTgl.value);
                if (iso) hiddenDate.value = iso;
                if (typeof hiddenDate.showPicker === 'function') hiddenDate.showPicker();
                else hiddenDate.click();
            });

            rowTgl.appendChild(inpTgl);
            rowTgl.appendChild(hiddenDate);
            rowTgl.appendChild(btnCal);

            card.appendChild(lbl);
            card.appendChild(rowTgl);
            gridModal.appendChild(card);
        });

        hitungTotalModal();
        modal.style.display = 'flex';
    }

    if (tbodyBansos) {
        tbodyBansos.addEventListener('click', function (e) {
            const btnSalur = e.target.closest('.btn-buka-modal-salur');
            if (btnSalur) {
                bukaModalSalurDariTombol(btnSalur);
            }
        });
    }

    document.getElementById('btnModalCentangSemua')?.addEventListener('click', function () {
        gridModal.querySelectorAll('input[type="checkbox"]').forEach(function (cb) { cb.checked = true; });
        hitungTotalModal();
    });
    document.getElementById('btnModalReset')?.addEventListener('click', function () {
        gridModal.querySelectorAll('input[type="checkbox"]').forEach(function (cb) { cb.checked = false; });
        hitungTotalModal();
    });
    document.getElementById('btnTutupModalSalur')?.addEventListener('click', function () { modal.style.display = 'none'; });
    document.getElementById('btnBatalModalSalur')?.addEventListener('click', function () { modal.style.display = 'none'; });
})();
</script>

<?= $this->endSection() ?>
