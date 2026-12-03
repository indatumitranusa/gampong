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

$barisKontak = [];
if (! empty($profilDesa['alamat_kantor'])) {
    $barisKontak[] = 'Alamat: ' . $profilDesa['alamat_kantor'];
}
if (! empty($profilDesa['kode_pos'])) {
    $barisKontak[] = 'Kode Pos ' . $profilDesa['kode_pos'];
}
if (! empty($profilDesa['telepon_desa'])) {
    $barisKontak[] = 'Telp: ' . $profilDesa['telepon_desa'];
}
if (! empty($profilDesa['email_desa'])) {
    $barisKontak[] = 'Email: ' . $profilDesa['email_desa'];
}

// Secara default tampilkan anggota berstatus HIDUP, dengan opsi menampilkan seluruh riwayat anggota
$anggotaHidup = array_values(array_filter(
    $anggota,
    static fn ($a) => mb_strtoupper((string) ($a['status_dasar'] ?? 'HIDUP'), 'UTF-8') === 'HIDUP'
));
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
            margin: 10mm 13mm;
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
            line-height: 1.32;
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
            gap: 12px;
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
            padding: 10mm 13mm;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.15);
        }

        .kop-surat {
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            padding-bottom: 7px;
            border-bottom: 3px double #000000;
            margin-bottom: 10px;
            min-height: 70px;
        }

        .kop-logo {
            position: absolute;
            left: 8mm;
            top: 0;
            width: 60px;
            height: 60px;
            object-fit: contain;
        }

        .kop-teks {
            text-align: center;
            padding: 0 26mm;
        }

        .kop-baris-1,
        .kop-baris-2 {
            font-size: 12.5pt;
            font-weight: 700;
            letter-spacing: 0.4px;
        }

        .kop-baris-3 {
            font-size: 15pt;
            font-weight: 700;
            letter-spacing: 0.6px;
            margin-top: 1px;
        }

        .kop-alamat {
            font-size: 9pt;
            font-style: italic;
            margin-top: 2px;
        }

        .judul-kk {
            text-align: center;
            margin-bottom: 10px;
        }

        .judul-kk h1 {
            margin: 0;
            font-size: 13.5pt;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-decoration: underline;
        }

        .nomor-kk-judul {
            font-size: 12pt;
            font-weight: 700;
            margin-top: 2px;
            letter-spacing: 0.8px;
        }

        .grid-info-kk {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 10px;
            font-size: 9.5pt;
        }

        .tabel-meta {
            width: 100%;
            border-collapse: collapse;
        }

        .tabel-meta td {
            padding: 2px 3px;
            vertical-align: top;
        }

        .tabel-kk {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
            margin-bottom: 10px;
        }

        .tabel-kk th,
        .tabel-kk td {
            border: 1px solid #000000;
            padding: 4px 5px;
            vertical-align: middle;
        }

        .tabel-kk th {
            background: #f1f5f9;
            font-weight: 700;
            text-align: center;
        }

        .tengah {
            text-align: center;
        }

        .tebal {
            font-weight: 700;
        }

        .blok-ttd-dua {
            margin-top: 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 0 12mm;
            break-inside: avoid;
        }

        .kotak-ttd {
            width: 82mm;
            text-align: center;
            font-size: 10pt;
        }

        .ruang-ttd {
            height: 18mm;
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
            <strong>Pratinjau Cetak Kartu Keluarga: <?= esc($nomorKk) ?></strong>
            <span style="opacity: 0.8; margin-left: 8px;">(<?= esc($ringkasanKk['kepala_nama']) ?>)</span>
        </div>
        <div class="bilah-aksi-grup">
            <label style="display: inline-flex; align-items: center; gap: 5px; cursor: pointer;">
                <input type="checkbox" id="cekTtdKepalaKeluarga" checked onchange="toggleTtdKepalaKeluarga()">
                <span>Tampilkan TTD Kepala Keluarga</span>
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
        <!-- Kop Surat Resmi -->
<?= $this->include('admin/kependudukan/_kop_surat') ?>

        <!-- Judul Salinan Kartu Keluarga -->
        <div class="judul-kk">
            <h1>SALINAN DATA KARTU KELUARGA</h1>
            <div class="nomor-kk-judul">No. <?= esc($nomorKk) ?></div>
        </div>

        <!-- Identitas Kepala Keluarga & Wilayah -->
        <div class="grid-info-kk">
            <table class="tabel-meta">
                <tr>
                    <td style="width: 145px;" class="tebal">Nama Kepala Keluarga</td>
                    <td style="width: 10px;">:</td>
                    <td class="tebal"><?= esc(mb_strtoupper((string) $ringkasanKk['kepala_nama'], 'UTF-8')) ?></td>
                </tr>
                <tr>
                    <td class="tebal">Alamat Domisili</td>
                    <td>:</td>
                    <td><?= esc($ringkasanKk['alamat']) ?></td>
                </tr>
                <tr>
                    <td class="tebal">Wilayah Dusun</td>
                    <td>:</td>
                    <td><?= esc($ringkasanKk['nama_dusun']) ?></td>
                </tr>
                <tr>
                    <td class="tebal"><?= esc($profilDesa['sebutan_desa'] ?? 'Desa') ?></td>
                    <td>:</td>
                    <td><?= esc($namaDesaCap !== '' ? $namaDesaCap : '-') ?></td>
                </tr>
            </table>

            <table class="tabel-meta">
                <tr>
                    <td style="width: 145px;" class="tebal"><?= esc($profilDesa['sebutan_kecamatan'] ?? 'Kecamatan') ?></td>
                    <td style="width: 10px;">:</td>
                    <td><?= esc(! empty($profilDesa['nama_kecamatan']) ? $profilDesa['nama_kecamatan'] : '-') ?></td>
                </tr>
                <tr>
                    <td class="tebal"><?= esc($profilDesa['sebutan_kabupaten'] ?? 'Kabupaten') ?></td>
                    <td>:</td>
                    <td><?= esc(! empty($profilDesa['nama_kabupaten']) ? $profilDesa['nama_kabupaten'] : '-') ?></td>
                </tr>
                <tr>
                    <td class="tebal">Kode Pos</td>
                    <td>:</td>
                    <td><?= esc(! empty($profilDesa['kode_pos']) ? $profilDesa['kode_pos'] : '-') ?></td>
                </tr>
                <tr>
                    <td class="tebal">Status Kartu Keluarga</td>
                    <td>:</td>
                    <td class="tebal"><?= esc($ringkasanKk['status_kk']) ?> (<?= count($anggotaHidup) ?> Anggota Aktif)</td>
                </tr>
            </table>
        </div>

        <!-- Bagian I: Tabel Biodata Utama Anggota Keluarga -->
        <table class="tabel-kk">
            <thead>
                <tr>
                    <th style="width: 26px;">No</th>
                    <th style="width: 155px;">Nama Lengkap</th>
                    <th style="width: 112px;">NIK</th>
                    <th style="width: 68px;">Jenis Kelamin</th>
                    <th style="width: 95px;">Tempat Lahir</th>
                    <th style="width: 68px;">Tanggal Lahir</th>
                    <th style="width: 56px;">Agama</th>
                    <th style="width: 115px;">Pendidikan</th>
                    <th>Jenis Pekerjaan</th>
                    <th style="width: 54px;">Gol. Darah</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($anggotaHidup)) : ?>
                    <tr>
                        <td colspan="10" class="tengah" style="padding: 14px;">Belum ada anggota keluarga aktif pada Kartu Keluarga ini.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($anggotaHidup as $idx => $w) : ?>
                        <?php
                        $tglLahir = (! empty($w['tanggal_lahir']) && $w['tanggal_lahir'] !== '0000-00-00')
                            ? date('d-m-Y', strtotime($w['tanggal_lahir']))
                            : '-';
                        ?>
                        <tr>
                            <td class="tengah"><?= $idx + 1 ?></td>
                            <td class="tebal"><?= esc($w['nama_lengkap'] ?? '-') ?></td>
                            <td class="tengah"><?= esc($w['nik'] ?? '-') ?></td>
                            <td class="tengah"><?= esc($w['jenis_kelamin'] ?? '-') ?></td>
                            <td><?= esc($w['tempat_lahir'] ?? '-') ?></td>
                            <td class="tengah"><?= esc($tglLahir) ?></td>
                            <td class="tengah"><?= esc($w['agama'] ?? '-') ?></td>
                            <td><?= esc($w['pendidikan_kk'] ?? '-') ?></td>
                            <td><?= esc($w['jenis_pekerjaan'] ?? '-') ?></td>
                            <td class="tengah"><?= esc($w['golongan_darah'] ?? 'Tidak Tahu') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Bagian II: Tabel Status Perkawinan, Hubungan Keluarga & Orang Tua -->
        <table class="tabel-kk">
            <thead>
                <tr>
                    <th style="width: 26px;" rowspan="2">No</th>
                    <th style="width: 92px;" rowspan="2">Status Perkawinan</th>
                    <th style="width: 72px;" rowspan="2">Tanggal Perkawinan</th>
                    <th style="width: 118px;" rowspan="2">Status Hubungan Dalam Keluarga</th>
                    <th style="width: 66px;" rowspan="2">Kewarga-negaraan</th>
                    <th colspan="2">Dokumen Imigrasi</th>
                    <th colspan="2">Nama Orang Tua</th>
                </tr>
                <tr>
                    <th style="width: 82px;">No. Paspor</th>
                    <th style="width: 82px;">No. KITAP</th>
                    <th>Ayah</th>
                    <th>Ibu</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($anggotaHidup)) : ?>
                    <tr>
                        <td colspan="9" class="tengah" style="padding: 14px;">-</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($anggotaHidup as $idx => $w) : ?>
                        <?php
                        $tglKawin = (! empty($w['tanggal_perkawinan']) && $w['tanggal_perkawinan'] !== '0000-00-00')
                            ? date('d-m-Y', strtotime($w['tanggal_perkawinan']))
                            : '-';
                        ?>
                        <tr>
                            <td class="tengah"><?= $idx + 1 ?></td>
                            <td class="tengah"><?= esc($w['status_perkawinan'] ?? '-') ?></td>
                            <td class="tengah"><?= esc($tglKawin) ?></td>
                            <td class="tengah tebal"><?= esc($w['status_hubungan_keluarga'] ?? '-') ?></td>
                            <td class="tengah"><?= esc($w['kewarganegaraan'] ?? 'WNI') ?></td>
                            <td class="tengah"><?= esc(! empty($w['no_paspor']) ? $w['no_paspor'] : '-') ?></td>
                            <td class="tengah"><?= esc(! empty($w['no_kitap']) ? $w['no_kitap'] : '-') ?></td>
                            <td><?= esc(! empty($w['nama_ayah']) ? $w['nama_ayah'] : '-') ?></td>
                            <td><?= esc(! empty($w['nama_ibu']) ? $w['nama_ibu'] : '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Blok Pengesahan Kepala Keluarga & Kepala Desa/Keuchik -->
        <div class="blok-ttd-dua">
            <div class="kotak-ttd" id="blokTtdKepalaKeluarga">
                <div>&nbsp;</div>
                <div>KEPALA KELUARGA</div>
                <div class="ruang-ttd"></div>
                <div class="tebal" style="text-decoration: underline;">
                    <?= esc($ringkasanKk['kepala_nama'] !== '(Belum Ditentukan)' ? $ringkasanKk['kepala_nama'] : '........................................') ?>
                </div>
            </div>

            <div class="kotak-ttd">
                <div><?= esc($namaDesaCap !== '' ? $namaDesaCap : 'Tempat') ?>, <?= esc($tanggalCetakIndo) ?></div>
                <div><?= esc(mb_strtoupper((string) ($profilDesa['sebutan_kepala_desa'] ?? 'KEPALA DESA') . ' ' . $namaDesaCap, 'UTF-8')) ?></div>
                <div class="ruang-ttd"></div>
                <div class="tebal" style="text-decoration: underline;">
                    <?= esc(! empty($profilDesa['nama_kepala_desa']) ? $profilDesa['nama_kepala_desa'] : '........................................') ?>
                </div>
                <?php if (! empty($profilDesa['nip_kepala_desa'])) : ?>
                    <div style="font-size: 9pt;">NIP. <?= esc($profilDesa['nip_kepala_desa']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleTtdKepalaKeluarga() {
            var tampil = document.getElementById('cekTtdKepalaKeluarga').checked;
            var blok   = document.getElementById('blokTtdKepalaKeluarga');
            if (blok) {
                blok.style.visibility = tampil ? 'visible' : 'hidden';
            }
        }
    </script>
</body>
</html>
