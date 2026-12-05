<?php
$bulanIndo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$formatTanggalIndo = static function (?string $tgl) use ($bulanIndo): string {
    if (empty($tgl) || $tgl === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($tgl);
    if ($ts === false) {
        return (string) $tgl;
    }
    return date('d', $ts) . ' ' . ($bulanIndo[(int) date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
};

$sebutanDesa     = trim((string) pengaturan_desa('sebutan_desa', 'Gampong'));
$namaDesa        = trim((string) pengaturan_desa('nama_desa', ''));
$sebutanNamaDesa = trim($sebutanDesa . ' ' . $namaDesa);
$sebutanKades    = trim((string) pengaturan_desa('sebutan_kepala_desa', 'Keuchik'));

$ukuranKertasDefault = strtolower((string) ($pengaturanCetak['ukuran_kertas'] ?? pengaturan_desa('surat_ukuran_kertas', 'f4')));
$isA4Default         = ($ukuranKertasDefault === 'a4');
$tampilkanQr         = ((string) ($pengaturanCetak['tampilkan_qr'] ?? pengaturan_desa('surat_tampilkan_qr', '1')) === '1');

// Sebutan desa hanya ditampilkan pada bagian jabatan penanda tangan
$jabatanTersimpan = trim((string) ($surat['penanda_tangan_jabatan'] ?? ''));
if ($jabatanTersimpan === '') {
    $jabatanTampil = trim($sebutanKades . ' ' . $sebutanNamaDesa);
} elseif ($sebutanDesa !== '' && $namaDesa !== '' && stripos($jabatanTersimpan, $sebutanDesa) === false && stripos($jabatanTersimpan, $namaDesa) !== false) {
    $jabatanTampil = trim((string) preg_replace('/' . preg_quote($namaDesa, '/') . '/i', $sebutanNamaDesa, $jabatanTersimpan, 1));
} else {
    $jabatanTampil = $jabatanTersimpan;
}

$ttlTeks    = trim(($surat['tempat_lahir'] ?? '') . ', ' . $formatTanggalIndo($surat['tanggal_lahir'] ?? ''), ', ');
$wnAgama    = trim(($surat['kewarganegaraan'] ?? 'WNI') . ' / ' . ($surat['agama'] ?? 'Islam'), ' /');
$alamatTeks = trim((string) ($surat['alamat_lengkap'] ?? ''));
if (! empty($surat['nama_dusun']) && stripos($alamatTeks, (string) $surat['nama_dusun']) === false) {
    $alamatTeks = trim($alamatTeks . ', ' . $surat['nama_dusun'], ', ');
}

$definisiKolom = json_decode((string) ($surat['kolom_tambahan'] ?? '[]'), true) ?: [];
$nilaiTambahan = json_decode((string) ($surat['data_tambahan'] ?? '{}'), true) ?: [];
$barisKhusus   = [];
foreach ($definisiKolom as $def) {
    $kName = (string) ($def['name'] ?? '');
    $kVal  = trim((string) ($nilaiTambahan[$kName] ?? ''));
    if ($kName !== '' && $kVal !== '') {
        $barisKhusus[] = [
            'label' => (string) ($def['label'] ?? $kName),
            'nilai' => $kVal,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" id="metaViewport" content="width=900">
    <title><?= esc($judul_halaman) ?></title>
    <?= $this->include('partials/_favicon') ?>
    <style id="styleUkuranHalaman">
        @page {
            size: <?= $isA4Default ? 'A4 portrait' : '215mm 330mm' ?>;
            margin: 0;
        }
    </style>
    <style id="styleUtamaSurat">
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            min-width: 900px;
            background: #e9ecef;
            font-family: "Times New Roman", Times, serif;
            font-size: 13pt;
            line-height: 1.5;
            color: #000000;
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }
        .toolbar-cetak {
            width: 100%;
            min-width: 900px;
            background: #1e293b;
            color: #ffffff;
            padding: 10px 20px;
            display: flex;
            flex-wrap: nowrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 13px;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .toolbar-cetak button, .toolbar-cetak select, .toolbar-cetak a {
            padding: 6px 12px;
            border-radius: 6px;
            border: 1px solid #475569;
            background: #334155;
            color: #ffffff;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
        }
        .toolbar-cetak button.btn-cetak-utama {
            background: #2563eb;
            border-color: #2563eb;
            font-weight: 600;
        }
        .lembar-kertas {
            width: 215mm;
            min-height: 330mm;
            margin: 18px auto;
            padding: 14mm 18mm 14mm 20mm;
            background: #ffffff;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.15);
            position: relative;
        }
        .lembar-kertas.ukuran-a4 {
            width: 210mm;
            min-height: 297mm;
        }
        .watermark-batal {
            position: absolute;
            top: 42%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-32deg);
            font-size: 64pt;
            font-weight: 800;
            color: rgba(220, 38, 38, 0.18);
            border: 6px solid rgba(220, 38, 38, 0.18);
            padding: 10px 30px;
            pointer-events: none;
            letter-spacing: 6px;
        }

        /* Judul & Nomor Surat */
        .judul-surat-blok {
            text-align: center;
            margin: 14px 0 18px 0;
        }
        .judul-surat-teks {
            font-size: 15pt;
            font-weight: 700;
            text-decoration: underline;
            letter-spacing: 0.4px;
            margin: 0;
        }
        .nomor-surat-teks {
            font-size: 12.5pt;
            margin-top: 3px;
        }

        /* Isi Surat */
        .paragraf-surat {
            text-align: justify;
            text-indent: 34px;
            font-size: 13pt;
            line-height: 1.55;
            margin: 0 0 12px 0;
        }
        .tabel-biodata {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 14px 24px;
        }
        .tabel-biodata td {
            padding: 3px 4px;
            vertical-align: top;
            font-size: 13pt;
            line-height: 1.48;
        }
        .tabel-biodata td.kol-label {
            width: 195px;
        }
        .tabel-biodata td.kol-titik {
            width: 14px;
            text-align: center;
        }
        .tabel-biodata td.kol-nilai {
            padding-right: 24px;
        }

        /* Bagian Bawah: Penanda Tanganan Kanan & QR Code Lebih ke Bawah Kiri */
        .bagian-ttd {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .bagian-ttd td.kol-qr-bawah-kiri {
            width: 48%;
            vertical-align: bottom;
            padding-top: 190px;
            padding-right: 12px;
        }
        .bagian-ttd td.kol-ttd-kanan {
            width: 52%;
            vertical-align: top;
        }
        .kotak-qr-verifikasi {
            width: 280px;
            border: 1px solid #cbd5e1;
            padding: 10px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: 11px;
        }
        .kotak-qr-verifikasi canvas,
        .kotak-qr-verifikasi img {
            width: 108px !important;
            height: 108px !important;
            flex-shrink: 0;
        }
        .teks-qr-verifikasi {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            line-height: 1.35;
            color: #334155;
        }
        .blok-pejabat {
            width: 315px;
            margin-left: auto;
            text-align: left;
            font-size: 13pt;
            line-height: 1.45;
        }
        .baris-tanggal-ttd,
        .baris-jabatan-ttd {
            white-space: nowrap;
        }
        .ruang-ttd {
            height: 74px;
        }
        .nama-pejabat {
            font-weight: 700;
            text-decoration: underline;
            text-transform: uppercase;
        }
        @media print {
            html, body {
                min-width: 0 !important;
                width: 100% !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
            }
            .toolbar-cetak {
                display: none !important;
            }
            .lembar-kertas,
            .lembar-kertas.ukuran-a4 {
                width: 100% !important;
                max-width: 100% !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 6mm 18mm 8mm 20mm !important;
                box-shadow: none !important;
                top: 0 !important;
                left: 0 !important;
            }
            #lembarKertas > *:first-child,
            #lembarKertas > *:first-child > *:first-child {
                margin-top: 0 !important;
                padding-top: 0 !important;
            }
            #lembarKertas > *:first-child h1,
            #lembarKertas > *:first-child h2,
            #lembarKertas > *:first-child h3,
            #lembarKertas > *:first-child h4,
            #lembarKertas > *:first-child p,
            #lembarKertas > *:first-child table {
                margin-top: 0 !important;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar-cetak">
        <div>
            <strong>Pratinjau Cetak Surat</strong> &mdash; <?= esc($surat['nomor_surat']) ?>
        </div>
        <div style="display: flex; gap: 8px; align-items: center;">
            <label for="pilihKertas">Kertas:</label>
            <select id="pilihKertas" onchange="ubahUkuranKertas(this.value)">
                <option value="f4" <?= ! $isA4Default ? 'selected' : '' ?>>F4 / Folio (215 x 330 mm)</option>
                <option value="a4" <?= $isA4Default ? 'selected' : '' ?>>A4 (210 x 297 mm)</option>
            </select>
            <button type="button" class="btn-cetak-utama" onclick="cetakSurat()">Cetak / Simpan PDF</button>
            <a href="<?= site_url('admin/surat') ?>">Tutup</a>
        </div>
    </div>

    <div class="lembar-kertas<?= $isA4Default ? ' ukuran-a4' : '' ?>" id="lembarKertas">
        <?php if (($surat['status_surat'] ?? '') === 'DIBATALKAN'): ?>
            <div class="watermark-batal">DIBATALKAN</div>
        <?php endif; ?>

        <?= $this->include('admin/kependudukan/_kop_surat') ?>

        <div class="judul-surat-blok">
            <h1 class="judul-surat-teks"><?= esc($surat['judul_cetak'] ?? $surat['nama_surat']) ?></h1>
            <div class="nomor-surat-teks">Nomor : <?= esc($surat['nomor_surat']) ?></div>
        </div>

        <p class="paragraf-surat"><?= esc($surat['paragraf_pembuka']) ?></p>

        <table class="tabel-biodata">
            <tr>
                <td class="kol-label">Nama Lengkap</td>
                <td class="kol-titik">:</td>
                <td class="kol-nilai"><strong><?= esc($surat['nama_lengkap']) ?></strong></td>
            </tr>
            <tr>
                <td class="kol-label">NIK</td>
                <td class="kol-titik">:</td>
                <td class="kol-nilai"><?= esc($surat['nik']) ?></td>
            </tr>
            <tr>
                <td class="kol-label">Tempat / Tanggal Lahir</td>
                <td class="kol-titik">:</td>
                <td class="kol-nilai"><?= esc($ttlTeks ?: '-') ?></td>
            </tr>
            <tr>
                <td class="kol-label">Jenis Kelamin</td>
                <td class="kol-titik">:</td>
                <td class="kol-nilai"><?= esc($surat['jenis_kelamin'] ?: '-') ?></td>
            </tr>
            <tr>
                <td class="kol-label">Kewarganegaraan/Agama</td>
                <td class="kol-titik">:</td>
                <td class="kol-nilai"><?= esc($wnAgama ?: '-') ?></td>
            </tr>
            <tr>
                <td class="kol-label">Status Perkawinan</td>
                <td class="kol-titik">:</td>
                <td class="kol-nilai"><?= esc($surat['status_perkawinan'] ?: '-') ?></td>
            </tr>
            <tr>
                <td class="kol-label">Pekerjaan</td>
                <td class="kol-titik">:</td>
                <td class="kol-nilai"><?= esc($surat['jenis_pekerjaan'] ?: '-') ?></td>
            </tr>
            <tr>
                <td class="kol-label">Alamat</td>
                <td class="kol-titik">:</td>
                <td class="kol-nilai"><?= esc($alamatTeks ?: '-') ?></td>
            </tr>
            <?php foreach ($barisKhusus as $bk): ?>
                <tr>
                    <td class="kol-label"><?= esc($bk['label']) ?></td>
                    <td class="kol-titik">:</td>
                    <td class="kol-nilai"><?= esc($bk['nilai']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (! empty($surat['keperluan'])): ?>
                <tr>
                    <td class="kol-label">Keperluan</td>
                    <td class="kol-titik">:</td>
                    <td class="kol-nilai"><?= esc($surat['keperluan']) ?></td>
                </tr>
            <?php endif; ?>
        </table>

        <p class="paragraf-surat"><?= esc($surat['paragraf_penutup']) ?></p>

        <table class="bagian-ttd">
            <tr>
                <td class="kol-qr-bawah-kiri">
                    <?php if ($tampilkanQr): ?>
                        <div class="kotak-qr-verifikasi">
                            <div id="wadahQrVerifikasi"></div>
                            <div class="teks-qr-verifikasi">
                                <strong>Verifikasi Keaslian Dokumen</strong><br>
                                Pindai kode QR di samping untuk memeriksa keabsahan surat pada sistem resmi <?= esc($sebutanNamaDesa) ?>.
                            </div>
                        </div>
                        <?php $catatanKakiCetak = trim((string) ($pengaturanCetak['catatan_kaki'] ?? pengaturan_desa('surat_catatan_kaki', ''))); ?>
                    <?php if ($catatanKakiCetak !== ''): ?>
                        <div style="margin-top: 6px; font-family: Arial, Helvetica, sans-serif; font-size: 7.5pt; font-style: italic; color: #334155; max-width: 280px; line-height: 1.35;">
                            <?= esc($catatanKakiCetak) ?>
                        </div>
                    <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td class="kol-ttd-kanan">
                    <div class="blok-pejabat">
                        <div class="baris-tanggal-ttd"><?= esc($namaDesa) ?>, <?= esc($formatTanggalIndo($surat['tanggal_surat'])) ?></div>
                        <?php if ((int) ($surat['atas_nama'] ?? 0) === 1): ?>
                            <div class="baris-jabatan-ttd">a.n. <?= esc(trim($sebutanKades . ' ' . $sebutanNamaDesa)) ?></div>
                        <?php endif; ?>
                        <div class="baris-jabatan-ttd"><?= esc($jabatanTampil) ?></div>
                        <div class="ruang-ttd"></div>
                        <div class="nama-pejabat"><?= esc(function_exists('mb_strtoupper') ? mb_strtoupper((string) ($surat['penanda_tangan_nama'] ?? ''), 'UTF-8') : strtoupper((string) ($surat['penanda_tangan_nama'] ?? ''))) ?></div>
                        <?php if (! empty($surat['penanda_tangan_nip'])): ?>
                            <div>NIP. <?= esc($surat['penanda_tangan_nip']) ?></div>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        const judulDokumenAsli = document.title;

        document.addEventListener('DOMContentLoaded', function () {
            const wadah = document.getElementById('wadahQrVerifikasi');
            const urlVerif = <?= json_encode($urlVerifikasi) ?>;
            if (typeof QRCode !== 'undefined' && wadah) {
                new QRCode(wadah, {
                    text: urlVerif,
                    width: 108,
                    height: 108,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        });

        function ubahUkuranKertas(ukuran) {
            const lembar = document.getElementById('lembarKertas');
            const stylePage = document.getElementById('styleUkuranHalaman');
            const ukuranPage = ukuran === 'a4' ? 'A4 portrait' : '215mm 330mm';
            if (ukuran === 'a4') {
                lembar.classList.add('ukuran-a4');
            } else {
                lembar.classList.remove('ukuran-a4');
            }
            stylePage.textContent = '@page { size: ' + ukuranPage + '; margin: 0; }';
        }

        function cetakSurat() {
            const lembarAsli = document.getElementById('lembarKertas');
            if (!lembarAsli) {
                window.print();
                return;
            }

            const salinan = lembarAsli.cloneNode(true);

            // Pastikan QR code yang dirender sebagai canvas ikut tersalin sebagai gambar tajam
            const canvasAsli = lembarAsli.querySelector('#wadahQrVerifikasi canvas');
            const wadahSalinan = salinan.querySelector('#wadahQrVerifikasi');
            if (canvasAsli && wadahSalinan) {
                try {
                    const dataQr = canvasAsli.toDataURL('image/png');
                    wadahSalinan.innerHTML = '<img src="' + dataQr + '" alt="QR Verifikasi" style="width:108px;height:108px;">';
                } catch (e) {}
            }

            let semuaStyle = '';
            document.querySelectorAll('style').forEach(function (st) {
                semuaStyle += st.outerHTML + '\n';
            });

            const lama = document.getElementById('iframeCetakBersih');
            if (lama) {
                lama.remove();
            }

            const iframe = document.createElement('iframe');
            iframe.id = 'iframeCetakBersih';
            iframe.style.position = 'fixed';
            iframe.style.right = '0';
            iframe.style.bottom = '0';
            iframe.style.width = '0';
            iframe.style.height = '0';
            iframe.style.border = '0';
            document.body.appendChild(iframe);

            const docCetak = iframe.contentWindow.document;
            docCetak.open();
            docCetak.write(
                '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title></title>' +
                '<base href="' + document.baseURI + '">' +
                semuaStyle +
                '</head><body>' + salinan.outerHTML + '</body></html>'
            );
            docCetak.close();

            const jalankanPrint = function () {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            };

            const daftarGambar = Array.from(docCetak.images || []);
            if (daftarGambar.length === 0) {
                setTimeout(jalankanPrint, 120);
            } else {
                let selesai = 0;
                const cekSelesai = function () {
                    selesai++;
                    if (selesai >= daftarGambar.length) {
                        setTimeout(jalankanPrint, 80);
                    }
                };
                daftarGambar.forEach(function (img) {
                    if (img.complete) {
                        cekSelesai();
                    } else {
                        img.addEventListener('load', cekSelesai);
                        img.addEventListener('error', cekSelesai);
                    }
                });
            }
        }

        window.addEventListener('beforeprint', function () {
            const metaViewport = document.getElementById('metaViewport');
            if (metaViewport) {
                metaViewport.setAttribute('content', 'width=device-width, initial-scale=1.0');
            }
            document.title = '\u00A0';
        });

        window.addEventListener('afterprint', function () {
            const metaViewport = document.getElementById('metaViewport');
            if (metaViewport) {
                metaViewport.setAttribute('content', 'width=900');
            }
            document.title = judulDokumenAsli;
        });
    </script>
</body>
</html>
