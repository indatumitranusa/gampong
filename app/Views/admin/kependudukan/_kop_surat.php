<?php
$p = $profilDesa ?? [];

$sebutanKab = trim((string) ($p['sebutan_kabupaten'] ?? pengaturan_desa('sebutan_kabupaten', 'Kabupaten')));
$namaKab    = trim((string) ($p['nama_kabupaten'] ?? pengaturan_desa('nama_kabupaten', 'Aceh Timur')));
$sebutanKec = trim((string) ($p['sebutan_kecamatan'] ?? pengaturan_desa('sebutan_kecamatan', 'Kecamatan')));
$namaKec    = trim((string) ($p['nama_kecamatan'] ?? pengaturan_desa('nama_kecamatan', '')));
$sebutanDes = trim((string) ($p['sebutan_desa'] ?? pengaturan_desa('sebutan_desa', 'Gampong')));
$namaDes    = trim((string) ($p['nama_desa'] ?? pengaturan_desa('nama_desa', '')));
$alamat     = trim((string) ($p['alamat_kantor'] ?? pengaturan_desa('alamat_kantor', '')));
$kodePos    = trim((string) ($p['kode_pos'] ?? pengaturan_desa('kode_pos', '')));
$telepon    = trim((string) ($p['telepon_desa'] ?? pengaturan_desa('telepon_desa', '')));
$email      = trim((string) ($p['email_desa'] ?? pengaturan_desa('email_desa', '')));

// Deteksi otomatis nama file logo dari berbagai kemungkinan kunci pengaturan
$logoRaw = trim((string) (
    $p['logo_desa']
    ?? pengaturan_desa('logo_desa', '')
    ?: pengaturan_desa('logo', '')
    ?: pengaturan_desa('logo_kabupaten', '')
));

// Cari file logo di folder public/ dan ubah ke data-URI base64 agar 100% tampil saat cetak
$logoSrc = '';
if ($logoRaw !== '') {
    if (str_starts_with($logoRaw, 'http://') || str_starts_with($logoRaw, 'https://') || str_starts_with($logoRaw, 'data:')) {
        $logoSrc = $logoRaw;
    } else {
        $rel = ltrim($logoRaw, '/');
        $kandidatPath = [
            FCPATH . $rel,
            FCPATH . 'uploads/desa/' . basename($rel),
            FCPATH . 'uploads/' . basename($rel),
            FCPATH . 'assets/img/' . basename($rel),
        ];
        foreach ($kandidatPath as $fileFisik) {
            if (is_file($fileFisik)) {
                $mime = mime_content_type($fileFisik) ?: 'image/png';
                $logoSrc = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($fileFisik));
                break;
            }
        }
        // Fallback URL jika tidak terbaca via FCPATH
        if ($logoSrc === '') {
            $logoSrc = str_contains($rel, '/') ? base_url($rel) : base_url('uploads/desa/' . $rel);
        }
    }
}

$baris1 = mb_strtoupper('PEMERINTAH ' . $sebutanKab . ' ' . $namaKab, 'UTF-8');
$baris2 = mb_strtoupper($sebutanKec . ' ' . $namaKec, 'UTF-8');
$baris3 = mb_strtoupper($sebutanDes . ' ' . $namaDes, 'UTF-8');
$baris4 = $alamat !== '' ? $alamat : 'Alamat Kantor ' . $sebutanDes . ' ' . $namaDes;

$kontakBagian = [];
if ($telepon !== '') {
    $kontakBagian[] = 'Telp/HP: ' . $telepon;
}
if ($email !== '') {
    $kontakBagian[] = 'Email: ' . $email;
}
if ($kodePos !== '') {
    $kontakBagian[] = 'Kode Pos: ' . $kodePos;
}
$baris5 = implode(' | ', $kontakBagian);
?>

<style>
    .kop-surat-resmi {
        width: 100%;
        border-collapse: collapse;
        border-bottom: 3px double #000000;
        margin-bottom: 14px;
        padding-bottom: 8px;
    }
    .kop-surat-resmi td {
        border: none !important;
        padding: 0 0 8px 0 !important;
        vertical-align: middle;
    }
    .kop-kolom-logo {
        width: 82px;
        text-align: left;
    }
    .kop-kolom-logo img {
        width: 68px;
        height: auto;
        max-height: 78px;
        object-fit: contain;
        display: block;
    }
    .kop-kolom-teks {
        text-align: center;
        padding-right: 82px !important; /* Menyeimbangkan lebar logo agar teks benar-benar di tengah kertas */
        line-height: 1.25;
        color: #000000;
    }
    .kop-baris-1 { font-size: 13pt; font-weight: 700; letter-spacing: 0.4px; }
    .kop-baris-2 { font-size: 12pt; font-weight: 700; letter-spacing: 0.4px; }
    .kop-baris-3 { font-size: 15pt; font-weight: 800; letter-spacing: 0.6px; margin-top: 1px; }
    .kop-baris-4 { font-size: 9.5pt; font-weight: 400; margin-top: 3px; }
    .kop-baris-5 { font-size: 9pt; font-style: italic; margin-top: 1px; }
</style>

<table class="kop-surat-resmi">
    <tr>
        <td class="kop-kolom-logo">
            <?php if ($logoSrc !== ''): ?>
                <img src="<?= esc($logoSrc) ?>" alt="Logo <?= esc($namaKab) ?>">
            <?php endif; ?>
        </td>
        <td class="kop-kolom-teks">
            <div class="kop-baris-1"><?= esc($baris1) ?></div>
            <div class="kop-baris-2"><?= esc($baris2) ?></div>
            <div class="kop-baris-3"><?= esc($baris3) ?></div>
            <div class="kop-baris-4"><?= esc($baris4) ?></div>
            <?php if ($baris5 !== ''): ?>
                <div class="kop-baris-5"><?= esc($baris5) ?></div>
            <?php endif; ?>
        </td>
    </tr>
</table>
