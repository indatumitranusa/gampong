<?php
$sebutanDesa   = pengaturan_desa('sebutan_desa', 'Desa');
$namaDesa      = pengaturan_desa('nama_desa', '');
$kecamatan     = pengaturan_desa('kecamatan', '');
$kabupaten     = pengaturan_desa('kabupaten', '');
$alamatKantor  = pengaturan_desa('alamat_kantor', '');
$kodeWilayah   = pengaturan_desa('kode_wilayah_kemendagri', '-');
$jabatanKepala = strtolower($sebutanDesa) === 'gampong' ? 'Keuchik' : 'Kepala ' . $sebutanDesa;
$namaKepala    = pengaturan_desa('nama_kepala_desa', '........................................');
$perangkat     = perangkat_login();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= $this->include('partials/_favicon') ?>
    <title><?= esc($judul_halaman) ?> - <?= esc($sebutanDesa . ' ' . $namaDesa) ?></title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            color: #000000;
            background: #f1f5f9;
            margin: 0;
            padding: 16px;
            font-size: 11pt;
        }
        .bilah-aksi {
            max-width: 1120px;
            margin: 0 auto 14px auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: Arial, sans-serif;
            font-size: 13px;
        }
        .tombol-cetak {
            background: #0f766e;
            color: #ffffff;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
        }
        .tombol-tutup {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            padding: 8px 14px;
            border-radius: 5px;
            cursor: pointer;
            margin-left: 6px;
        }
        .lembar-kertas {
            max-width: 1120px;
            margin: 0 auto;
            background: #ffffff;
            padding: 20px 24px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }
        .kop-surat {
            text-align: center;
            border-bottom: 3px double #000000;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .kop-baris-1 {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .kop-baris-2 {
            font-size: 15pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 2px 0;
        }
        .kop-alamat {
            font-size: 9.5pt;
            font-style: italic;
        }
        .judul-laporan {
            text-align: center;
            margin-bottom: 12px;
        }
        .judul-laporan h2 {
            margin: 0 0 4px 0;
            font-size: 12.5pt;
            text-transform: uppercase;
            text-decoration: underline;
        }
        .info-filter {
            font-family: Arial, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
        }
        .ringkasan-baris {
            display: flex;
            justify-content: space-between;
            font-family: Arial, sans-serif;
            font-size: 9pt;
            margin-bottom: 8px;
            padding: 6px 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
        }
        table.tabel-laporan {
            width: 100%;
            border-collapse: collapse;
            font-family: Arial, sans-serif;
            font-size: 8.5pt;
        }
        table.tabel-laporan th,
        table.tabel-laporan td {
            border: 1px solid #000000;
            padding: 4px 6px;
            vertical-align: top;
        }
        table.tabel-laporan th {
            background: #e2e8f0;
            font-weight: bold;
            text-align: center;
        }
        .tengah {
            text-align: center;
        }
        .blok-ttd {
            margin-top: 22px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }
        .kolom-ttd {
            width: 280px;
            text-align: center;
            font-size: 10.5pt;
        }
        .ruang-ttd {
            height: 64px;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .bilah-aksi {
                display: none !important;
            }
            .lembar-kertas {
                max-width: 100%;
                padding: 0;
                box-shadow: none;
            }
            table.tabel-laporan th {
                background: #e2e8f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

<div class="bilah-aksi">
    <div>
        <strong>Pratinjau Cetak Laporan Kependudukan</strong> &mdash; <?= number_format($ringkasanAngka['total'], 0, ',', '.') ?> data siap dicetak
    </div>
    <div>
        <button type="button" class="tombol-cetak" onclick="window.print()">Cetak Sekarang</button>
        <button type="button" class="tombol-tutup" onclick="window.close()">Tutup</button>
    </div>
</div>

<div class="lembar-kertas">
    <div class="kop-surat">
        <?php if ($kabupaten !== '') : ?>
            <div class="kop-baris-1">Pemerintah Kabupaten <?= esc($kabupaten) ?></div>
        <?php endif; ?>
        <?php if ($kecamatan !== '') : ?>
            <div class="kop-baris-1">Kecamatan <?= esc($kecamatan) ?></div>
        <?php endif; ?>
        <div class="kop-baris-2">Pemerintah <?= esc($sebutanDesa . ' ' . $namaDesa) ?></div>
        <div class="kop-alamat">
            <?= esc($alamatKantor !== '' ? $alamatKantor : $sebutanDesa . ' ' . $namaDesa) ?> &bull; Kode Wilayah Kemendagri: <?= esc($kodeWilayah) ?>
        </div>
    </div>

    <div class="judul-laporan">
        <h2>Laporan Buku Induk Penduduk</h2>
        <div class="info-filter"><?= esc($infoFilter) ?></div>
    </div>

    <div class="ringkasan-baris">
        <div><strong>Total Penduduk:</strong> <?= number_format($ringkasanAngka['total'], 0, ',', '.') ?> Jiwa</div>
        <div><strong>Laki-Laki:</strong> <?= number_format($ringkasanAngka['laki'], 0, ',', '.') ?> Jiwa</div>
        <div><strong>Perempuan:</strong> <?= number_format($ringkasanAngka['perempuan'], 0, ',', '.') ?> Jiwa</div>
        <div><strong>Jumlah Kartu Keluarga:</strong> <?= number_format($ringkasanAngka['kk'], 0, ',', '.') ?> KK</div>
        <div><strong>Dicetak:</strong> <?= date('d/m/Y H:i') ?> WIB</div>
    </div>

    <table class="tabel-laporan">
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th style="width: 112px;">NIK</th>
                <th style="width: 112px;">Nomor KK</th>
                <th>Nama Lengkap</th>
                <th style="width: 28px;">L/P</th>
                <th>Tempat, Tgl Lahir</th>
                <th style="width: 34px;">Umur</th>
                <th>Pendidikan</th>
                <th>Pekerjaan</th>
                <th>Hubungan KK</th>
                <th>Dusun</th>
                <th style="width: 56px;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($daftarWarga)) : ?>
                <tr>
                    <td colspan="12" class="tengah" style="padding: 18px;">Tidak ada data penduduk yang sesuai dengan kriteria filter.</td>
                </tr>
            <?php else : ?>
                <?php foreach ($daftarWarga as $idx => $w) : ?>
                    <tr>
                        <td class="tengah"><?= $idx + 1 ?></td>
                        <td><?= esc($w['nik']) ?></td>
                        <td><?= esc($w['nomor_kk']) ?></td>
                        <td><strong><?= esc($w['nama_lengkap']) ?></strong></td>
                        <td class="tengah"><?= mb_strtoupper((string) $w['jenis_kelamin'], 'UTF-8') === 'LAKI-LAKI' ? 'L' : 'P' ?></td>
                        <td><?= esc($w['tempat_lahir']) ?>, <?= date('d/m/Y', strtotime($w['tanggal_lahir'])) ?></td>
                        <td class="tengah"><?= (int) ($w['umur'] ?? 0) ?></td>
                        <td><?= esc($w['pendidikan_kk'] ?? '-') ?></td>
                        <td><?= esc($w['jenis_pekerjaan'] ?? '-') ?></td>
                        <td><?= esc($w['status_hubungan_keluarga'] ?? '-') ?></td>
                        <td><?= esc($w['nama_dusun'] ?? '-') ?></td>
                        <td class="tengah"><?= esc($w['status_dasar'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="blok-ttd">
        <div class="kolom-ttd">
            <div>Dicetak Oleh,</div>
            <div><?= esc($perangkat['jabatan'] ?? 'Operator Kependudukan') ?></div>
            <div class="ruang-ttd"></div>
            <div><strong><u><?= esc($perangkat['nama_lengkap'] ?? '') ?></u></strong></div>
        </div>

        <div class="kolom-ttd">
            <div><?= esc($namaDesa) ?>, <?= date('d/m/Y') ?></div>
            <div>Mengetahui, <?= esc($jabatanKepala . ' ' . $namaDesa) ?></div>
            <div class="ruang-ttd"></div>
            <div><strong><u><?= esc($namaKepala) ?></u></strong></div>
        </div>
    </div>
</div>

</body>
</html>
