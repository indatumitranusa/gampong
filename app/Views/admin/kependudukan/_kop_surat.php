<?php
$sebutanKab = trim((string) ($sebutanKab ?? pengaturan_desa('sebutan_kabupaten', 'Kabupaten')));
$namaKab    = trim((string) ($namaKab ?? pengaturan_desa('nama_kabupaten', pengaturan_desa('kabupaten', ''))));
$sebutanKec = trim((string) ($sebutanKec ?? pengaturan_desa('sebutan_kecamatan', 'Kecamatan')));
$namaKec    = trim((string) ($namaKec ?? pengaturan_desa('nama_kecamatan', pengaturan_desa('kecamatan', ''))));
$sebutanDes = trim((string) ($sebutanDes ?? pengaturan_desa('sebutan_desa', 'Gampong')));
$namaDes    = trim((string) ($namaDes ?? pengaturan_desa('nama_desa', '')));
$alamat     = trim((string) ($alamat ?? pengaturan_desa('alamat_kantor', pengaturan_desa('alamat_desa', ''))));
$kodePos    = trim((string) ($kodePos ?? pengaturan_desa('kode_pos', '')));
$telepon    = trim((string) ($telepon ?? pengaturan_desa('telepon_desa', pengaturan_desa('telepon', ''))));
$email      = trim((string) ($email ?? pengaturan_desa('email_desa', pengaturan_desa('email', ''))));
$website    = trim((string) ($website ?? pengaturan_desa('website_desa', pengaturan_desa('website', ''))));

$baris1 = mb_strtoupper(trim('PEMERINTAH ' . $sebutanKab . ' ' . $namaKab), 'UTF-8');
$baris2 = mb_strtoupper(trim($sebutanKec . ' ' . $namaKec), 'UTF-8');
$baris3 = mb_strtoupper(trim($sebutanDes . ' ' . $namaDes), 'UTF-8');

$alamatDasar = $alamat !== ''
    ? $alamat
    : trim('Alamat Kantor ' . $sebutanDes . ' ' . $namaDes);

if ($kodePos !== '' && stripos($alamatDasar, $kodePos) === false) {
    $baris4 = trim($alamatDasar . ' Kode Pos ' . $kodePos);
} else {
    $baris4 = $alamatDasar;
}

$baris5Kustom = trim((string) ($baris5 ?? pengaturan_desa('kop_baris_5', '')));
if ($baris5Kustom !== '') {
    $baris5 = $baris5Kustom;
} else {
    $infoKontak = [];
    if ($telepon !== '') {
        $infoKontak[] = 'Telp. ' . $telepon;
    }
    if ($email !== '') {
        $infoKontak[] = 'Email: ' . $email;
    }
    if ($website !== '') {
        $infoKontak[] = 'Website: ' . $website;
    }
    $baris5 = ! empty($infoKontak)
        ? implode(' | ', $infoKontak)
        : trim($sebutanKab . ' ' . $namaKab);
}

// Pencarian file lambang daerah dari pengaturan desa atau folder publik
$logoSrc = trim((string) ($logoUrl ?? ''));
if ($logoSrc === '') {
    $logoDb = trim((string) (
        pengaturan_desa('logo_desa', '')
        ?: pengaturan_desa('lambang_desa', '')
        ?: pengaturan_desa('logo', '')
    ));
    if ($logoDb !== '') {
        if (preg_match('/^https?:\/\//i', $logoDb)) {
            $logoSrc = $logoDb;
        } else {
            $logoClean = ltrim($logoDb, '/');
            foreach ([$logoClean, 'uploads/' . $logoClean, 'assets/img/' . $logoClean] as $pathCek) {
                if (is_file(FCPATH . $pathCek)) {
                    $logoSrc = base_url($pathCek);
                    break;
                }
            }
        }
    }
}
if ($logoSrc === '') {
    foreach (['uploads/logo_desa.png', 'uploads/logo.png', 'assets/img/logo-kabupaten.png', 'assets/img/logo.png'] as $kandidat) {
        if (is_file(FCPATH . $kandidat)) {
            $logoSrc = base_url($kandidat);
            break;
        }
    }
}
?>

<style>
    .kop-surat-resmi {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 4px;
    }
    .kop-surat-resmi td.kop-kolom-logo {
        width: 27mm !important;
        vertical-align: middle !important;
        text-align: left !important;
        padding-right: 4mm !important;
    }
    .kop-surat-resmi img.kop-logo-img {
        width: 25mm !important;
        height: 25mm !important;
        max-width: none !important;
        max-height: none !important;
        object-fit: contain !important;
        display: block;
    }
    .kop-surat-resmi td.kop-kolom-teks {
        vertical-align: middle !important;
        text-align: center !important;
        line-height: 1.24 !important;
    }
    .kop-surat-resmi .kop-baris-1 {
        font-size: 15pt !important;
        font-weight: 700 !important;
        letter-spacing: 0.4px;
    }
    .kop-surat-resmi .kop-baris-2 {
        font-size: 15pt !important;
        font-weight: 700 !important;
        letter-spacing: 0.4px;
        margin-top: 1px;
    }
    .kop-surat-resmi .kop-baris-3 {
        font-size: 18.5pt !important;
        font-weight: 800 !important;
        letter-spacing: 0.6px;
        margin-top: 2px;
    }
    .kop-surat-resmi .kop-baris-4 {
        font-size: 11.5pt !important;
        font-weight: 400 !important;
        margin-top: 3px;
    }
    .kop-surat-resmi .kop-baris-5 {
        font-size: 10pt !important;
        font-weight: 400 !important;
        font-style: italic;
        margin-top: 1px;
    }
    .kop-garis-penutup {
        border-top: 3px solid #000000;
        border-bottom: 1px solid #000000;
        height: 3px;
        margin-top: 6px;
        margin-bottom: 14px;
    }
</style>

<table class="kop-surat-resmi">
    <tr>
        <?php if ($logoSrc !== ''): ?>
            <td class="kop-kolom-logo">
                <img src="<?= esc($logoSrc) ?>" alt="Lambang Daerah" class="kop-logo-img" onerror="this.style.display='none'">
            </td>
        <?php endif; ?>
        <td class="kop-kolom-teks">
            <div class="kop-baris-1"><?= esc($baris1) ?></div>
            <div class="kop-baris-2"><?= esc($baris2) ?></div>
            <div class="kop-baris-3"><?= esc($baris3) ?></div>
            <div class="kop-baris-4"><?= esc($baris4) ?></div>
            <div class="kop-baris-5"><?= esc($baris5) ?></div>
        </td>
    </tr>
</table>
<div class="kop-garis-penutup"></div>
