<?php
$isExcel      = ! empty($modeExcel);
$sebutan      = strtoupper(trim((string) ($sebutanDesa ?? 'GAMPONG')));
$namaWilayah  = strtoupper(trim((string) ($namaDesa ?? '')));
$tahunLabel   = ! empty($filter['tahun']) ? 'TAHUN ' . strtoupper((string) $filter['tahun']) : 'SEMUA TAHUN';
$periodeLabel = ! empty($filter['periode']) ? ' — ' . strtoupper((string) $filter['periode']) : ' (AKUMULASI PENYALURAN)';

$labelKades = trim((string) ($sebutanKades ?? 'Keuchik'));
if ($sebutan !== '' && stripos($labelKades, $sebutan) === false) {
    $labelKades .= ' ' . $sebutan;
}
$labelKades = strtoupper(trim($labelKades . ' ' . $namaWilayah));

$rawSekdes = trim((string) ($sebutanSekdes ?? ''));
if ($rawSekdes === '') {
    $rawSekdes = 'Sekretaris ' . $sebutan;
} elseif (strcasecmp($rawSekdes, 'Sekretaris') === 0 && $sebutan !== '') {
    $rawSekdes .= ' ' . $sebutan;
}
$labelSekdes = strtoupper($rawSekdes);

$konfigDipilih = ! empty($programDipilih)
    ? \App\Models\BansosPenerimaModel::getKonfigurasiPeriodeProgram($programDipilih['periode_salur'] ?? 'Triwulan (3 Bulan)')
    : null;

$totalSemuaNominal = 0.0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <?= $this->include('partials/_favicon') ?>
    <title>Laporan Penyaluran Bantuan Sosial - <?= esc($sebutanDesa . ' ' . $namaDesa) ?></title>
    <style>
        @page { size: A4 landscape; margin: 14mm 12mm; }
        body { font-family: "Times New Roman", Times, serif; font-size: 10pt; color: #000; margin: 0; padding: 14px; }
        .judul-dokumen { text-align: center; margin: 10px 0 14px; }
        .judul-dokumen h2 { margin: 0; font-size: 11.5pt; text-decoration: underline; }
        .judul-dokumen div { font-size: 9.5pt; margin-top: 3px; }
        table.reg { width: 100%; border-collapse: collapse; font-size: 8.8pt; }
        table.reg th, table.reg td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; }
        table.reg th { background: #f1f5f9; text-align: center; font-weight: bold; }
        .ttd-wrap { width: 100%; margin-top: 24px; display: table; }
        .ttd-kolom { display: table-cell; width: 50%; text-align: center; vertical-align: top; }
        .no-print { margin-bottom: 12px; text-align: right; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
<?php if (! $isExcel) : ?>
    <div class="no-print">
        <button onclick="window.print()" style="padding: 7px 14px; font-weight: bold; cursor: pointer;">Cetak Laporan (A4 Landscape)</button>
    </div>
<?php endif; ?>

<?= $this->include('admin/kependudukan/_kop_surat') ?>

<div class="judul-dokumen">
    <h2>LAPORAN PENYALURAN BANTUAN SOSIAL <?= esc($tahunLabel . $periodeLabel) ?></h2>
    <div>
        <?php if (! empty($programDipilih['nama_program']) && $konfigDipilih !== null) : ?>
            Program: <strong><?= esc($programDipilih['nama_program']) ?></strong>
            (<?= esc($programDipilih['sumber_dana'] ?? '-') ?> &bull;
            Jadwal: <?= esc($konfigDipilih['nama_jenis']) ?> &bull;
            Nominal: Rp <?= number_format((float) ($programDipilih['nominal_bantuan'] ?? 0), 0, ',', '.') ?> / <?= esc($konfigDipilih['satuan']) ?>)
        <?php else : ?>
            Seluruh Program Bantuan Sosial
        <?php endif; ?>
    </div>
</div>

<table class="reg">
    <thead>
        <tr>
            <th style="width: 30px;">No</th>
            <th>NIK</th>
            <th>Nomor KK</th>
            <th>Nama Lengkap</th>
            <th>Dusun</th>
            <th>Program &amp; Jadwal</th>
            <th>Status &amp; Sisa Penyaluran</th>
            <th>Rincian Periode Tersalurkan</th>
            <th style="text-align: right;">Akumulasi Diterima (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($daftarPenerima)) : ?>
            <tr>
                <td colspan="9" style="text-align: center;">Nihil / Belum ada data penerima bantuan sosial.</td>
            </tr>
        <?php else : ?>
            <?php foreach ($daftarPenerima as $i => $b) : ?>
                <?php
                $konfig        = $b['konfig_periode'] ?? \App\Models\BansosPenerimaModel::getKonfigurasiPeriodeProgram($b['periode_salur'] ?? 'Triwulan (3 Bulan)');
                $targetUnit    = (int) ($b['target_periode'] ?? $konfig['total_target']);
                $jumlahSudah   = (int) ($b['jumlah_sudah_unit'] ?? 0);
                $sisaUnit      = (int) ($b['sisa_periode'] ?? max(0, $targetUnit - $jumlahSudah));
                $nominalUnit   = (float) ($b['nominal_bantuan'] ?? 0);
                $totalDiterima = (float) ($b['total_nominal_salur'] ?? 0);
                if ($totalDiterima <= 0 && $jumlahSudah > 0 && $nominalUnit > 0) {
                    $totalDiterima = $jumlahSudah * $nominalUnit;
                }
                $totalSemuaNominal += $totalDiterima;

                $rincianPeriodeTgl = [];
                foreach (($b['riwayat_salur'] ?? []) as $rw) {
                    $lbl = str_replace('Bulan ', '', (string) ($rw['label_periode'] ?? ''));
                    $tgl = (! empty($rw['tanggal_salur']) && $rw['tanggal_salur'] !== '0000-00-00')
                        ? date('d/m/Y', strtotime((string) $rw['tanggal_salur']))
                        : '-';
                    $rincianPeriodeTgl[] = "{$lbl} ({$tgl})";
                }

                if ($jumlahSudah <= 0) {
                    $statusTeks = 'BELUM SALUR (0/' . $targetUnit . ' ' . $konfig['satuan'] . ')';
                } elseif ($jumlahSudah >= $targetUnit) {
                    $statusTeks = 'TERSALUR SEMUA (' . $jumlahSudah . '/' . $targetUnit . ' ' . $konfig['satuan'] . ')';
                } else {
                    $statusTeks = 'SUDAH SALUR ' . $jumlahSudah . '/' . $targetUnit . ' ' . $konfig['satuan'] . ' (Sisa ' . $sisaUnit . ' ' . $konfig['satuan'] . ')';
                }
                ?>
                <tr>
                    <td style="text-align: center;"><?= $i + 1 ?></td>
                    <td style="mso-number-format:'\@';"><?= esc($b['nik'] ?? '-') ?></td>
                    <td style="mso-number-format:'\@';"><?= esc($b['nomor_kk'] ?? '-') ?></td>
                    <td><?= esc($b['nama_lengkap'] ?? '-') ?></td>
                    <td><?= esc($b['nama_dusun'] ?? '-') ?></td>
                    <td><?= esc($b['nama_program'] ?? '-') ?> (<?= esc($konfig['nama_jenis']) ?>)</td>
                    <td style="font-weight: bold;"><?= esc($statusTeks) ?></td>
                    <td><?= ! empty($rincianPeriodeTgl) ? esc(implode(', ', $rincianPeriodeTgl)) : '-' ?></td>
                    <td style="text-align: right; font-weight: bold;">
                        <?= $isExcel ? (int) $totalDiterima : number_format($totalDiterima, 0, ',', '.') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="8" style="text-align: right; font-weight: bold; background: #f8fafc;">TOTAL AKUMULASI DANA TERSALURKAN</td>
                <td style="text-align: right; font-weight: bold; background: #f8fafc;">
                    <?= $isExcel ? (int) $totalSemuaNominal : 'Rp ' . number_format($totalSemuaNominal, 0, ',', '.') ?>
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<div class="ttd-wrap">
    <div class="ttd-kolom">
        <div>Mengetahui,</div>
        <div><strong><?= esc($labelKades) ?></strong></div>
        <div style="height: 58px;"></div>
        <div><strong><u><?= esc($namaKades) ?></u></strong></div>
    </div>
    <div class="ttd-kolom">
        <div><?= esc(ucwords(strtolower($namaWilayah))) ?>, <?= date('d/m/Y') ?></div>
        <div><strong><?= esc($labelSekdes) ?></strong></div>
        <div style="height: 58px;"></div>
        <div><strong><u><?= esc($namaSekdes) ?></u></strong></div>
    </div>
</div>
</body>
</html>
