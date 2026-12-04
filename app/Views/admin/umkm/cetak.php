<?php
$isExcel    = ! empty($modeExcel);
$sebutan    = esc($sebutanDesa ?? 'Gampong');
$namaDesaUp = strtoupper((string) ($namaDesa ?? ''));
$kecUp      = strtoupper((string) ($kecamatan ?? ''));
$kabUp      = strtoupper((string) ($kabupaten ?? ''));

$totalUnit   = count($daftarUmkm ?? []);
$totalAktif  = 0;
$totalBerizin = 0;
foreach (($daftarUmkm ?? []) as $rowCek) {
    if (($rowCek['status'] ?? '') === 'aktif') {
        $totalAktif++;
    }
    if (! empty($rowCek['izin_usaha']) && $rowCek['izin_usaha'] !== 'Belum Ada') {
        $totalBerizin++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
        <?= $this->include('partials/_favicon') ?>
    <title>Laporan Data UMKM <?= esc(($sebutanDesa ?? 'Gampong') . ' ' . ($namaDesa ?? '')) ?></title>
    <style>
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            color: #000000;
            margin: 18px 24px;
        }
        .kop {
            text-align: center;
            border-bottom: 3px double #000000;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .kop-pemkab {
            font-size: 13pt;
            font-weight: bold;
            margin: 0;
        }
        .kop-kec {
            font-size: 12pt;
            font-weight: bold;
            margin: 2px 0;
        }
        .kop-desa {
            font-size: 14pt;
            font-weight: bold;
            margin: 2px 0 0;
        }
        .judul-laporan {
            text-align: center;
            margin: 14px 0 12px;
        }
        .judul-laporan h2 {
            font-size: 12.5pt;
            margin: 0 0 4px;
            text-decoration: underline;
        }
        .judul-laporan p {
            font-size: 10pt;
            margin: 0;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            margin-top: 8px;
        }
        table.data th,
        table.data td {
            border: 1px solid #000000;
            padding: 5px 6px;
            vertical-align: top;
        }
        table.data th {
            background-color: #e2e8f0;
            font-weight: bold;
            text-align: center;
        }
        .ringkasan-bawah {
            margin-top: 10px;
            font-size: 10pt;
        }
        .ttd-wrap {
            width: 100%;
            margin-top: 28px;
            border-collapse: collapse;
        }
        .ttd-wrap td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 10.5pt;
        }
        .no-print {
            margin-bottom: 14px;
            text-align: right;
        }
        .btn-cetak {
            padding: 7px 14px;
            background: #0f766e;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-family: Arial, sans-serif;
            font-size: 12px;
            font-weight: bold;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                margin: 0;
            }
            @page {
                size: A4 landscape;
                margin: 12mm;
            }
        }
    </style>
</head>
<body>

<?php if (! $isExcel) : ?>
    <div class="no-print">
        <button type="button" class="btn-cetak" onclick="window.print()">Cetak Dokumen</button>
    </div>
<?php endif; ?>

<?= $this->include('admin/kependudukan/_kop_surat') ?>

<div class="judul-laporan">
    <h2>LAPORAN DATA USAHA MIKRO, KECIL, DAN MENENGAH (UMKM)</h2>
    <p>
        Wilayah: <?= $namaDusunFilter !== '' ? 'Dusun ' . esc($namaDusunFilter) : 'Seluruh ' . $sebutan ?>
        <?php if (! empty($filter['kategori'])) : ?>
            &bull; Kategori: <?= esc($filter['kategori']) ?>
        <?php endif; ?>
        <?php if (! empty($filter['status'])) : ?>
            &bull; Status: <?= strtoupper(esc($filter['status'])) ?>
        <?php endif; ?>
        &bull; Tanggal Cetak: <?= date('d/m/Y') ?>
    </p>
</div>

<table class="data">
    <thead>
        <tr>
            <th style="width: 32px;">No</th>
            <th>Nama Usaha</th>
            <th>Kategori</th>
            <th>Produk Utama</th>
            <th>Nama Pemilik</th>
            <th>NIK Pemilik</th>
            <th>No. HP / WA</th>
            <th>Dusun &amp; Alamat</th>
            <th>Izin Usaha</th>
            <th>Kisaran Harga</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($daftarUmkm)) : ?>
            <tr>
                <td colspan="11" style="text-align: center; padding: 14px;">Tidak ada data UMKM untuk ditampilkan.</td>
            </tr>
        <?php else : ?>
            <?php foreach ($daftarUmkm as $i => $u) : ?>
                <tr>
                    <td style="text-align: center;"><?= $i + 1 ?></td>
                    <td style="font-weight: bold;"><?= esc($u['nama_usaha'] ?? '-') ?></td>
                    <td><?= esc($u['kategori_usaha'] ?? '-') ?></td>
                    <td><?= esc($u['produk_utama'] ?: '-') ?></td>
                    <td><?= esc($u['nama_pemilik'] ?? '-') ?></td>
                    <td style="mso-number-format:'\@';"><?= esc($u['nik_pemilik'] ?: '-') ?></td>
                    <td style="mso-number-format:'\@';"><?= esc($u['no_hp'] ?: '-') ?></td>
                    <td>
                        <?= ! empty($u['nama_dusun']) ? 'Dusun ' . esc($u['nama_dusun']) : '' ?>
                        <?= (! empty($u['nama_dusun']) && ! empty($u['alamat_usaha'])) ? ' - ' : '' ?>
                        <?= esc($u['alamat_usaha'] ?: (empty($u['nama_dusun']) ? '-' : '')) ?>
                    </td>
                    <td><?= esc($u['izin_usaha'] ?: 'Belum Ada') ?></td>
                    <td><?= esc($u['kisaran_harga'] ?: '-') ?></td>
                    <td style="text-align: center; font-weight: bold;"><?= strtoupper(esc($u['status'] ?? 'AKTIF')) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<div class="ringkasan-bawah">
    <strong>Rekapitulasi:</strong>
    Total UMKM Terdata: <strong><?= $totalUnit ?></strong> unit &bull;
    Aktif Beroperasi: <strong><?= $totalAktif ?></strong> unit &bull;
    Memiliki Izin Usaha: <strong><?= $totalBerizin ?></strong> unit
</div>

<table class="ttd-wrap">
    <tr>
        <td>
            Mengetahui,<br>
            <?= esc($sebutanKades) ?> <?= esc($namaDesa) ?><br><br><br><br><br>
            <strong><u><?= esc($namaKades) ?></u></strong>
        </td>
        <td>
            <?= esc($namaDesa) ?>, <?= date('d/m/Y') ?><br>
            <?= esc($sebutanSekdes) ?><br><br><br><br><br>
            <strong><u><?= esc($namaSekdes) ?></u></strong>
        </td>
    </tr>
</table>

</body>
</html>
