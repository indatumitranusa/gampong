<?php
$namaBulanIndo = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
$tanggalCetakIndo = date('d') . ' ' . $namaBulanIndo[(int) date('n')] . ' ' . date('Y');

// Ambil langsung dari tabel pengaturan_desa agar seluruh kolom kontak & logo terbaca lengkap
$db = \Config\Database::connect();
$dataDbPengaturan = [];
if ($db->tableExists('pengaturan_desa')) {
    $kolomDb = $db->getFieldNames('pengaturan_desa');
    if (in_array('kunci', $kolomDb, true) && in_array('nilai', $kolomDb, true)) {
        foreach ($db->table('pengaturan_desa')->get()->getResultArray() as $baris) {
            $k = (string) ($baris['kunci'] ?? '');
            if ($k !== '' && $baris['nilai'] !== null) {
                $dataDbPengaturan[$k] = (string) $baris['nilai'];
            }
        }
    } else {
        $dataDbPengaturan = $db->table('pengaturan_desa')->orderBy('id', 'ASC')->get()->getRowArray() ?? [];
    }
}

$profilController = array_filter(
    $profilDesa ?? [],
    static fn ($val) => $val !== null && trim((string) $val) !== ''
);
$profil = array_merge($dataDbPengaturan, $profilController);

$sebutanKab  = mb_strtoupper(trim((string) ($profil['sebutan_kabupaten'] ?? 'Kabupaten')), 'UTF-8');
$namaKab     = mb_strtoupper(trim((string) ($profil['nama_kabupaten'] ?? '')), 'UTF-8');
$sebutanKec  = mb_strtoupper(trim((string) ($profil['sebutan_kecamatan'] ?? 'Kecamatan')), 'UTF-8');
$namaKec     = mb_strtoupper(trim((string) ($profil['nama_kecamatan'] ?? '')), 'UTF-8');
$sebutanDesa = mb_strtoupper(trim((string) ($profil['sebutan_desa'] ?? 'Desa')), 'UTF-8');
$namaDesa    = mb_strtoupper(trim((string) ($profil['nama_desa'] ?? '')), 'UTF-8');
$namaDesaCap = trim((string) ($profil['nama_desa'] ?? ''));

// Prioritaskan Logo Desa/Gampong, cadangan Logo Kabupaten jika Logo Desa belum diunggah
$kandidatLogo = [
    $profil['logo_desa'] ?? '',
    $profil['logo_gampong'] ?? '',
    $profil['logo'] ?? '',
    $profil['logo_kabupaten'] ?? '',
];

$logoPath = '';
foreach ($kandidatLogo as $kandidat) {
    $kandidat = trim((string) $kandidat);
    if ($kandidat !== '') {
        $logoPath = $kandidat;
        break;
    }
}

// Konversi file logo lokal ke Data URI Base64 agar tidak bergantung pada setting base_url()
$logoSrc = '';
if ($logoPath !== '') {
    if (str_starts_with($logoPath, 'data:')) {
        $logoSrc = $logoPath;
    } else {
        $relatifLogo = ltrim($logoPath, '/');
        if (str_starts_with($logoPath, 'http://') || str_starts_with($logoPath, 'https://')) {
            $urlPath = (string) parse_url($logoPath, PHP_URL_PATH);
            $posUp   = strpos($urlPath, 'uploads/');
            if ($posUp !== false) {
                $relatifLogo = substr($urlPath, $posUp);
            }
        }

        $fileFisik = FCPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relatifLogo);
        if (is_file($fileFisik)) {
            $ekstensi = strtolower(pathinfo($fileFisik, PATHINFO_EXTENSION));
            $mime = match ($ekstensi) {
                'webp'       => 'image/webp',
                'png'        => 'image/png',
                'jpg', 'jpeg'=> 'image/jpeg',
                'svg'        => 'image/svg+xml',
                default      => (@mime_content_type($fileFisik) ?: 'image/png'),
            };
            $isiFile = @file_get_contents($fileFisik);
            if ($isiFile !== false) {
                $logoSrc = 'data:' . $mime . ';base64,' . base64_encode($isiFile);
            }
        }

        if ($logoSrc === '') {
            $logoSrc = '/' . $relatifLogo;
        }
    }
}

// Baris ke-4 Kop Surat: Alamat Kantor & Kode Pos
$alamatKantor  = trim((string) ($profil['alamat_kantor'] ?? ''));
$kodePos       = trim((string) ($profil['kode_pos'] ?? ''));
$barisEmpatKop = [];
if ($alamatKantor !== '') {
    $barisEmpatKop[] = $alamatKantor;
}
if ($kodePos !== '') {
    $barisEmpatKop[] = 'Kode Pos ' . $kodePos;
}

// Baris ke-5 Kop Surat: Wa, Email, dan Web
$teleponDesa  = trim((string) ($profil['telepon_desa'] ?? $profil['telepon'] ?? $profil['no_telepon'] ?? ''));
$emailDesa    = trim((string) ($profil['email_desa'] ?? $profil['email'] ?? ''));
$websiteDesa  = trim((string) ($profil['website_desa'] ?? $profil['website'] ?? ''));
$barisLimaKop = [];
if ($teleponDesa !== '') {
    $barisLimaKop[] = 'Wa : ' . $teleponDesa;
}
if ($emailDesa !== '') {
    $barisLimaKop[] = 'Email : ' . $emailDesa;
}
if ($websiteDesa !== '') {
    $barisLimaKop[] = 'Web : ' . $websiteDesa;
}

$sebutanKades = trim((string) ($profil['sebutan_kepala_desa'] ?? 'Kepala Desa'));
$namaKades    = trim((string) ($profil['nama_kepala_desa'] ?? ''));
$nipKades     = trim((string) ($profil['nip_kepala_desa'] ?? ''));

$jumlahKkRekap   = isset($totalKk) ? (int) $totalKk : count($daftarKk ?? []);
$jumlahJiwaRekap = isset($totalJiwa) ? (int) $totalJiwa : (int) array_sum(array_column($daftarKk ?? [], 'jumlah_anggota'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= $this->include('partials/_favicon') ?>
    <title><?= esc($judul_halaman ?? 'Cetak Rekapitulasi Kartu Keluarga') ?> - <?= esc($namaDesaCap) ?></title>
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
            font-size: 11pt;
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
            min-height: 84px;
        }

        .kop-logo {
            position: absolute;
            left: 8mm;
            top: 50%;
            transform: translateY(-50%);
            width: 70px;
            height: 70px;
            object-fit: contain;
        }

        .kop-teks {
            text-align: center;
            padding: 0 28mm;
        }

        .kop-baris-1 {
            font-size: 13pt;
            font-weight: 700;
            letter-spacing: 0.4px;
        }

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
            line-height: 1.3;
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

        .tabel-rekap {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
        }

        .tabel-rekap thead {
            display: table-header-group;
        }

        .tabel-rekap tr {
            break-inside: avoid;
        }

        .tabel-rekap th,
        .tabel-rekap td {
            border: 1px solid #000000;
            padding: 5px 6px;
            vertical-align: top;
        }

        .tabel-rekap th {
            background: #f1f5f9;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .tengah {
            text-align: center;
        }

        .kanan {
            text-align: right;
        }

        .tebal {
            font-weight: 700;
        }

        .blok-ttd {
            margin-top: 20px;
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
            <strong>Pratinjau Cetak Rekapitulasi Kartu Keluarga</strong>
            <span style="opacity: 0.8; margin-left: 8px;">(<?= number_format($jumlahKkRekap, 0, ',', '.') ?> KK / <?= number_format($jumlahJiwaRekap, 0, ',', '.') ?> Jiwa)</span>
        </div>
        <div class="bilah-aksi-grup">
            <label style="display: inline-flex; align-items: center; gap: 5px; cursor: pointer;">
                <input type="checkbox" id="cekTampilAnggota" checked onchange="toggleKolomAnggota()">
                <span>Tampilkan Daftar Nama Anggota</span>
            </label>
            <button type="button" class="tombol-cetak tombol-cetak-utama" onclick="window.print()">
                Cetak / Simpan PDF
            </button>
            <button type="button" class="tombol-cetak tombol-cetak-sekunder" onclick="window.close()">
                Tutup Tab
            </button>
        </div>
    </div>

    <div class="lembar-kertas">
        <!-- Kop Surat Resmi 5 Baris -->
<?= $this->include('admin/kependudukan/_kop_surat') ?>

        <!-- Judul Dokumen -->
        <div class="judul-laporan">
            <h1>REKAPITULASI DATA KARTU KELUARGA</h1>
            <div class="sub-laporan">
                Kriteria: <?= esc($keteranganFilter ?? 'Seluruh Data Kartu Keluarga') ?> &bull; Dicetak tanggal <?= esc($tanggalCetakIndo) ?>
            </div>
        </div>

        <!-- Tabel Rekapitulasi Kartu Keluarga -->
        <table class="tabel-rekap">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 112px;">Nomor KK</th>
                    <th style="width: 112px;">NIK Kepala Keluarga</th>
                    <th style="width: 150px;">Nama Kepala Keluarga</th>
                    <th style="width: 105px;">Wilayah Dusun</th>
                    <th style="width: 135px;">Alamat Domisili</th>
                    <th style="width: 56px;">Anggota Aktif</th>
                    <th class="kolom-anggota">Daftar Nama Anggota Keluarga Aktif</th>
                    <th style="width: 64px;">Status KK</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarKk)) : ?>
                    <tr>
                        <td colspan="9" class="tengah" style="padding: 18px;">
                            Tidak ada data Kartu Keluarga yang sesuai dengan kriteria cetak.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($daftarKk as $idx => $kk) : ?>
                        <tr>
                            <td class="tengah"><?= $idx + 1 ?></td>
                            <td class="tengah tebal"><?= esc($kk['nomor_kk'] ?? '-') ?></td>
                            <td class="tengah"><?= esc(! empty($kk['kepala_keluarga_nik']) ? $kk['kepala_keluarga_nik'] : '-') ?></td>
                            <td class="tebal"><?= esc(! empty($kk['kepala_keluarga_nama']) ? $kk['kepala_keluarga_nama'] : '(Belum Ditentukan)') ?></td>
                            <td><?= esc($kk['nama_dusun'] ?? '-') ?></td>
                            <td><?= esc($kk['alamat'] ?? '-') ?></td>
                            <td class="tengah tebal"><?= (int) ($kk['jumlah_anggota'] ?? 0) ?> Jiwa</td>
                            <td class="kolom-anggota"><?= esc(! empty($kk['daftar_anggota']) ? $kk['daftar_anggota'] : '-') ?></td>
                            <td class="tengah"><?= esc(strtoupper((string) ($kk['status_kk'] ?? 'AKTIF'))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="6" class="kanan tebal" style="background: #f8fafc;">TOTAL REKAPITULASI (<?= number_format($jumlahKkRekap, 0, ',', '.') ?> KARTU KELUARGA)</td>
                        <td class="tengah tebal" style="background: #f8fafc;"><?= number_format($jumlahJiwaRekap, 0, ',', '.') ?> Jiwa</td>
                        <td id="selSisaTotalKk" colspan="2" style="background: #f8fafc;"></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Blok Pengesahan / Tanda Tangan -->
        <div class="blok-ttd">
            <div class="kotak-ttd">
                <div><?= esc($namaDesaCap !== '' ? $namaDesaCap : 'Tempat') ?>, <?= esc($tanggalCetakIndo) ?></div>
                <div><?= esc($sebutanKades) ?> <?= esc($namaDesaCap) ?></div>
                <div class="ruang-ttd"></div>
                <div class="tebal" style="text-decoration: underline;">
                    <?= esc($namaKades !== '' ? $namaKades : '........................................') ?>
                </div>
                <?php if ($nipKades !== '') : ?>
                    <div style="font-size: 9.5pt;">NIP. <?= esc($nipKades) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleKolomAnggota() {
            var tampil = document.getElementById('cekTampilAnggota').checked;
            var selKolom = document.querySelectorAll('.kolom-anggota');
            selKolom.forEach(function (el) {
                el.style.display = tampil ? '' : 'none';
            });
            var selSisa = document.getElementById('selSisaTotalKk');
            if (selSisa) {
                selSisa.colSpan = tampil ? 2 : 1;
            }
        }
    </script>
</body>
</html>
