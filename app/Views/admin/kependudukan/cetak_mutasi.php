<?php
$namaBulanIndo = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
$tanggalCetakIndo = date('d') . ' ' . $namaBulanIndo[(int) date('n')] . ' ' . date('Y');

$sebutanKab  = mb_strtoupper((string) ($profilDesa['sebutan_kabupaten'] ?? 'KABUPATEN'), 'UTF-8');
$namaKab     = mb_strtoupper((string) ($profilDesa['nama_kabupaten'] ?? ''), 'UTF-8');
$sebutanKec  = mb_strtoupper((string) ($profilDesa['sebutan_kecamatan'] ?? 'KECAMATAN'), 'UTF-8');
$namaKec     = mb_strtoupper((string) ($profilDesa['nama_kecamatan'] ?? ''), 'UTF-8');
$sebutanDesa = mb_strtoupper((string) ($profilDesa['sebutan_desa'] ?? 'DESA'), 'UTF-8');
$namaDesa    = mb_strtoupper((string) ($profilDesa['nama_desa'] ?? ''), 'UTF-8');
$namaDesaCap = (string) ($profilDesa['nama_desa'] ?? '');

$logoPath = trim((string) ($profilDesa['logo_desa'] ?? ''));
$logoUrl  = '';
if ($logoPath !== '') {
    $logoUrl = str_starts_with($logoPath, 'http') ? $logoPath : base_url(ltrim($logoPath, '/'));
}

$barisEmpatKop = [];
if (! empty($profilDesa['alamat_kantor'])) {
    $barisEmpatKop[] = trim((string) $profilDesa['alamat_kantor']);
}
if (! empty($profilDesa['kode_pos'])) {
    $barisEmpatKop[] = 'Kode Pos ' . trim((string) $profilDesa['kode_pos']);
}

$barisLimaKop = [];
if (! empty($profilDesa['telepon_desa'])) {
    $barisLimaKop[] = 'Wa : ' . trim((string) $profilDesa['telepon_desa']);
}
if (! empty($profilDesa['email_desa'])) {
    $barisLimaKop[] = 'Email : ' . trim((string) $profilDesa['email_desa']);
}
if (! empty($profilDesa['website_desa'])) {
    $barisLimaKop[] = 'Web : ' . trim((string) $profilDesa['website_desa']);
}

$rekapJenis = [
    'LAHIR'  => 0,
    'DATANG' => 0,
    'PINDAH' => 0,
    'MATI'   => 0,
    'HILANG' => 0,
];
foreach ($daftarMutasi as $m) {
    $j = strtoupper((string) ($m['jenis_mutasi'] ?? ''));
    if (isset($rekapJenis[$j])) {
        $rekapJenis[$j]++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= $this->include('partials/_favicon') ?>
    <title><?= esc($judul_halaman) ?> - <?= esc($namaDesaCap) ?></title>
    <style>
        @page {
            size: F4 landscape;
            margin: 12mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "Times New Roman", Times, serif;
            color: #000000;
            background: #e2e8f0;
            font-size: 10.5pt;
            line-height: 1.35;
        }

        .bilah-aksi-cetak {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0f172a;
            color: #ffffff;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 13px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        .bilah-aksi-grup {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .tombol-cetak {
            border: none;
            border-radius: 6px;
            padding: 7px 14px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .tombol-cetak-utama {
            background: #0f766e;
            color: #ffffff;
        }

        .tombol-cetak-utama:hover {
            background: #115e59;
        }

        .tombol-cetak-sekunder {
            background: #334155;
            color: #f8fafc;
        }

        .tombol-cetak-sekunder:hover {
            background: #475569;
        }

        .lembar-kertas {
            width: 330mm;
            min-height: 215mm;
            margin: 18px auto;
            background: #ffffff;
            padding: 12mm 14mm;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.15);
        }

        .kop-surat {
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            padding-bottom: 8px;
            border-bottom: 3px double #000000;
            margin-bottom: 14px;
            min-height: 76px;
        }

        .kop-logo {
            position: absolute;
            left: 8mm;
            top: 0;
            width: 64px;
            height: 64px;
            object-fit: contain;
        }

        .kop-teks {
            text-align: center;
            padding: 0 26mm;
        }

        .kop-baris-1,
        .kop-baris-2 {
            font-size: 13pt;
            font-weight: 700;
            letter-spacing: 0.4px;
        }

        .kop-baris-3 {
            font-size: 15.5pt;
            font-weight: 700;
            letter-spacing: 0.6px;
            margin-top: 1px;
        }

        .kop-alamat {
            font-size: 9.5pt;
            font-style: italic;
            margin-top: 2px;
        }

        .judul-laporan {
            text-align: center;
            margin-bottom: 12px;
        }

        .judul-laporan h1 {
            margin: 0;
            font-size: 13pt;
            font-weight: 700;
            text-decoration: underline;
            letter-spacing: 0.4px;
        }

        .sub-laporan {
            font-size: 9.5pt;
            margin-top: 4px;
            color: #1e293b;
        }

        .tabel-mutasi {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }

        .tabel-mutasi thead {
            display: table-header-group;
        }

        .tabel-mutasi tr {
            break-inside: avoid;
        }

        .tabel-mutasi th,
        .tabel-mutasi td {
            border: 1px solid #000000;
            padding: 4.5px 6px;
            vertical-align: top;
        }

        .tabel-mutasi th {
            background: #f1f5f9;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .tengah {
            text-align: center;
        }

        .tebal {
            font-weight: 700;
        }

        .ringkasan-bawah {
            margin-top: 10px;
            font-size: 9.5pt;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 10px;
            break-inside: avoid;
        }

        .blok-ttd {
            margin-top: 18px;
            display: flex;
            justify-content: flex-end;
            break-inside: avoid;
        }

        .kotak-ttd {
            width: 78mm;
            text-align: center;
            font-size: 10.5pt;
        }

        .ruang-ttd {
            height: 20mm;
        }

        @media print {
            body {
                background: #ffffff;
            }

            .bilah-aksi-cetak {
                display: none !important;
            }

            .lembar-kertas {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

    <div class="bilah-aksi-cetak">
        <div>
            <strong>Pratinjau Cetak Buku Mutasi Penduduk</strong>
            <span style="opacity: 0.8; margin-left: 8px;">(Total <?= number_format(count($daftarMutasi), 0, ',', '.') ?> Catatan Peristiwa)</span>
        </div>
        <div class="bilah-aksi-grup">
            <button type="button" class="tombol-cetak tombol-cetak-utama" onclick="window.print()">
                Cetak / Simpan PDF
            </button>
            <button type="button" class="tombol-cetak tombol-cetak-sekunder" onclick="window.close()">
                Tutup Tab
            </button>
        </div>
    </div>

    <div class="lembar-kertas">
        <!-- Kop Surat Resmi -->
<?= $this->include('admin/kependudukan/_kop_surat') ?>

        <!-- Judul Laporan -->
        <div class="judul-laporan">
            <h1>BUKU MUTASI PENDUDUK</h1>
            <div class="sub-laporan">
                Kriteria: <?= esc($keteranganFilter) ?> &bull; Dicetak tanggal <?= esc($tanggalCetakIndo) ?>
            </div>
        </div>

        <!-- Tabel Buku Mutasi Penduduk -->
        <table class="tabel-mutasi">
            <thead>
                <tr>
                    <th style="width: 26px;">No</th>
                    <th style="width: 72px;">Tanggal Mutasi</th>
                    <th style="width: 64px;">Jenis Peristiwa</th>
                    <th style="width: 108px;">NIK</th>
                    <th style="width: 108px;">Nomor KK</th>
                    <th style="width: 145px;">Nama Lengkap</th>
                    <th style="width: 34px;">L/P</th>
                    <th style="width: 95px;">Wilayah Dusun</th>
                    <th style="width: 115px;">Nomor Surat / Akta</th>
                    <th style="width: 135px;">Daerah Asal / Tujuan</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarMutasi)) : ?>
                    <tr>
                        <td colspan="11" class="tengah" style="padding: 18px;">
                            Tidak ada catatan peristiwa mutasi penduduk yang sesuai dengan kriteria cetak.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($daftarMutasi as $idx => $m) : ?>
                        <?php
                        $tglMutasi = ! empty($m['tanggal_mutasi'])
                            ? date('d-m-Y', strtotime($m['tanggal_mutasi']))
                            : '-';
                        $lp = mb_strtoupper((string) ($m['jenis_kelamin'] ?? ''), 'UTF-8') === 'LAKI-LAKI' ? 'L' : 'P';
                        ?>
                        <tr>
                            <td class="tengah"><?= $idx + 1 ?></td>
                            <td class="tengah"><?= esc($tglMutasi) ?></td>
                            <td class="tengah tebal"><?= esc(strtoupper((string) ($m['jenis_mutasi'] ?? '-'))) ?></td>
                            <td class="tengah"><?= esc($m['nik'] ?? '-') ?></td>
                            <td class="tengah"><?= esc($m['nomor_kk'] ?? '-') ?></td>
                            <td class="tebal"><?= esc($m['nama_lengkap'] ?? '-') ?></td>
                            <td class="tengah"><?= esc($lp) ?></td>
                            <td><?= esc($m['nama_dusun'] ?? '-') ?></td>
                            <td><?= esc(! empty($m['nomor_surat']) ? $m['nomor_surat'] : '-') ?></td>
                            <td><?= esc(! empty($m['daerah_asal_tujuan']) ? $m['daerah_asal_tujuan'] : '-') ?></td>
                            <td><?= esc(! empty($m['alasan_keterangan']) ? $m['alasan_keterangan'] : '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Rekapitulasi Jumlah Peristiwa -->
        <div class="ringkasan-bawah">
            <div>
                <strong>Rekapitulasi Peristiwa:</strong>
                Lahir: <strong><?= $rekapJenis['LAHIR'] ?></strong> &bull;
                Datang: <strong><?= $rekapJenis['DATANG'] ?></strong> &bull;
                Pindah: <strong><?= $rekapJenis['PINDAH'] ?></strong> &bull;
                Meninggal: <strong><?= $rekapJenis['MATI'] ?></strong> &bull;
                Hilang: <strong><?= $rekapJenis['HILANG'] ?></strong>
                (Total: <strong><?= count($daftarMutasi) ?></strong> Peristiwa)
            </div>
        </div>

        <!-- Blok Pengesahan / Tanda Tangan -->
        <div class="blok-ttd">
            <div class="kotak-ttd">
                <div><?= esc($namaDesaCap !== '' ? $namaDesaCap : 'Tempat') ?>, <?= esc($tanggalCetakIndo) ?></div>
                <div><?= esc($profilDesa['sebutan_kepala_desa'] ?? 'Kepala Desa') ?> <?= esc($namaDesaCap) ?></div>
                <div class="ruang-ttd"></div>
                <div class="tebal" style="text-decoration: underline;">
                    <?= esc(! empty($profilDesa['nama_kepala_desa']) ? $profilDesa['nama_kepala_desa'] : '........................................') ?>
                </div>
                <?php if (! empty($profilDesa['nip_kepala_desa'])) : ?>
                    <div style="font-size: 9.5pt;">NIP. <?= esc($profilDesa['nip_kepala_desa']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</body>
</html>
