<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$sebutanDesa   = $pengaturan['sebutan_desa'] !== '' ? $pengaturan['sebutan_desa'] : 'Desa';
$sebutanKab    = $pengaturan['sebutan_kabupaten'] !== '' ? $pengaturan['sebutan_kabupaten'] : 'Kabupaten';
$sebutanKec    = $pengaturan['sebutan_kecamatan'] !== '' ? $pengaturan['sebutan_kecamatan'] : 'Kecamatan';
$sebutanKades  = $pengaturan['sebutan_kepala_desa'] !== '' ? $pengaturan['sebutan_kepala_desa'] : 'Kepala Desa';
$sebutanSekdes = $pengaturan['sebutan_sekretaris_desa'] !== '' ? $pengaturan['sebutan_sekretaris_desa'] : 'Sekretaris Desa';
$readonlyAttr  = ! empty($bolehUbah) ? '' : 'disabled';

$daftarLogo = [
    'logo_kabupaten' => [
        'judul'      => 'Logo ' . $sebutanKab,
        'keterangan' => 'Ditampilkan di sisi kiri kop surat resmi dan header portal publik. Otomatis dipotong & dikompres.',
        'accept'     => '.png,.jpg,.jpeg,.webp,.svg',
        'rasio'      => 'bebas',
        'dimensi'    => 512,
    ],
    'logo_desa' => [
        'judul'      => 'Logo ' . $sebutanDesa . ' (Opsional)',
        'keterangan' => 'Opsional. Identitas khusus ' . $sebutanDesa . ' pada portal publik dan dokumen tertentu.',
        'accept'     => '.png,.jpg,.jpeg,.webp,.svg',
        'rasio'      => 'bebas',
        'dimensi'    => 512,
    ],
    'logo_tpg' => [
        'judul'      => 'Logo TPG / Lembaga ' . $sebutanDesa . ' (Opsional)',
        'keterangan' => 'Opsional. Digunakan untuk kop surat atau dokumen Tuha Peut Gampong (TPG) / BPD.',
        'accept'     => '.png,.jpg,.jpeg,.webp,.svg',
        'rasio'      => 'bebas',
        'dimensi'    => 512,
    ],
    'favicon' => [
        'judul'      => 'Favicon Peramban',
        'keterangan' => 'Ikon kecil pada tab browser. Disarankan rasio persegi 1:1 dan otomatis dikompres ringan.',
        'accept'     => '.png,.jpg,.jpeg,.ico,.webp,.svg',
        'rasio'      => 'persegi',
        'dimensi'    => 128,
    ],
];

// Susunan baris ke-4 kop surat (Alamat + Kode Pos)
$barisEmpatBagian = [];
if (trim((string) $pengaturan['alamat_kantor']) !== '') {
    $barisEmpatBagian[] = trim((string) $pengaturan['alamat_kantor']);
}
if (trim((string) $pengaturan['kode_pos']) !== '') {
    $barisEmpatBagian[] = 'Kode Pos ' . trim((string) $pengaturan['kode_pos']);
}
$teksBarisEmpatKop = implode(', ', $barisEmpatBagian);

// Susunan baris ke-5 kop surat (Wa : ... | Email : ... | Web : ...)
$barisLimaBagian = [];
if (trim((string) $pengaturan['telepon_desa']) !== '') {
    $barisLimaBagian[] = 'Wa : ' . trim((string) $pengaturan['telepon_desa']);
}
if (trim((string) $pengaturan['email_desa']) !== '') {
    $barisLimaBagian[] = 'Email : ' . trim((string) $pengaturan['email_desa']);
}
if (trim((string) $pengaturan['website_desa']) !== '') {
    $barisLimaBagian[] = 'Web : ' . trim((string) $pengaturan['website_desa']);
}
$teksBarisLimaKop = implode(' | ', $barisLimaBagian);
?>

<style>
    .nav-tab-pengaturan {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        border-bottom: 1px solid var(--warna-batas);
        padding-bottom: 12px;
        margin-bottom: 18px;
    }
    .tombol-tab-pengaturan {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 14px;
        border-radius: var(--radius-sedang);
        border: 1px solid var(--warna-batas);
        background: #f8fafc;
        color: var(--warna-teks-sekunder);
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .tombol-tab-pengaturan:hover {
        background: #f1f5f9;
        color: var(--warna-teks);
    }
    .tombol-tab-pengaturan.aktif {
        background: var(--warna-utama);
        border-color: var(--warna-utama);
        color: #ffffff;
    }
    .kartu-aset-logo {
        border: 1px solid var(--warna-batas);
        border-radius: var(--radius-sedang);
        background: #ffffff;
        padding: 14px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 12px;
    }
    .kotak-pratinjau-logo {
        height: 116px;
        border: 1px dashed #cbd5e1;
        border-radius: var(--radius-sedang);
        background-color: #f8fafc;
        background-image: linear-gradient(45deg, #f1f5f9 25%, transparent 25%),
            linear-gradient(-45deg, #f1f5f9 25%, transparent 25%),
            linear-gradient(45deg, transparent 75%, #f1f5f9 75%),
            linear-gradient(-45deg, transparent 75%, #f1f5f9 75%);
        background-size: 16px 16px;
        background-position: 0 0, 0 8px, 8px -8px, -8px 0;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 10px;
        overflow: hidden;
    }
    .kotak-pratinjau-logo img {
        max-height: 92px;
        max-width: 100%;
        object-fit: contain;
    }
    .pratinjau-kop-box {
        border: 1px solid var(--warna-batas);
        border-radius: var(--radius-sedang);
        background: #ffffff;
        padding: 14px 18px;
        margin-bottom: 18px;
    }
    .pratinjau-kop-isi {
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        min-height: 76px;
        border-bottom: 3px double #0f172a;
        padding-bottom: 8px;
        font-family: "Times New Roman", Times, serif;
        color: #0f172a;
    }
    .pratinjau-kop-logo {
        position: absolute;
        left: 10px;
        width: 60px;
        height: 60px;
        object-fit: contain;
    }
    .kop-baris-detail {
        font-size: 9pt;
        font-style: italic;
        line-height: 1.3;
        margin-top: 2px;
    }

    /* Modal Crop Gambar */
    .modal-crop-latar {
        position: fixed;
        inset: 0;
        z-index: 9500;
        background: rgba(15, 23, 42, 0.65);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .modal-crop-latar.terbuka {
        display: flex;
    }
    .modal-crop-kartu {
        background: #ffffff;
        border: 1px solid var(--warna-batas);
        border-radius: var(--radius-sedang);
        width: 100%;
        max-width: 540px;
        box-shadow: 0 20px 38px rgba(15, 23, 42, 0.25);
        overflow: hidden;
    }
    .modal-crop-header {
        padding: 13px 16px;
        border-bottom: 1px solid var(--warna-batas);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .modal-crop-body {
        padding: 16px;
    }
    .kanvas-crop-wrap {
        width: 100%;
        height: 300px;
        border: 1px solid var(--warna-batas);
        border-radius: var(--radius-sedang);
        background-color: #e2e8f0;
        background-image: linear-gradient(45deg, #cbd5e1 25%, transparent 25%),
            linear-gradient(-45deg, #cbd5e1 25%, transparent 25%),
            linear-gradient(45deg, transparent 75%, #cbd5e1 75%),
            linear-gradient(-45deg, transparent 75%, #cbd5e1 75%);
        background-size: 16px 16px;
        background-position: 0 0, 0 8px, 8px -8px, -8px 0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        touch-action: none;
        cursor: grab;
    }
    .kanvas-crop-wrap:active {
        cursor: grabbing;
    }
    .modal-crop-footer {
        padding: 12px 16px;
        border-top: 1px solid var(--warna-batas);
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
</style>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Pengaturan Identitas &amp; Profil <?= esc($sebutanDesa) ?></div>
            <div class="kartu-sub">Konfigurasi data wilayah administratif, pejabat penanda tangan dokumen, serta logo resmi kop surat dan portal</div>
        </div>
        <div>
            <span class="lencana lencana-hijau">
                Kode Wilayah: <?= esc($pengaturan['kode_wilayah_kemendagri'] !== '' ? $pengaturan['kode_wilayah_kemendagri'] : 'Belum Diatur') ?>
            </span>
        </div>
    </div>

    <!-- Navigasi Tab -->
    <div class="nav-tab-pengaturan" role="tablist" aria-label="Kategori Pengaturan">
        <button
            type="button"
            role="tab"
            class="tombol-tab-pengaturan <?= $tabAktif === 'identitas' ? 'aktif' : '' ?>"
            data-tab-target="identitas"
            aria-selected="<?= $tabAktif === 'identitas' ? 'true' : 'false' ?>"
        >
            <span data-ikon="wilayah" class="ikon-kecil"></span>
            <span>1. Identitas Wilayah &amp; Kontak</span>
        </button>

        <button
            type="button"
            role="tab"
            class="tombol-tab-pengaturan <?= $tabAktif === 'pimpinan' ? 'aktif' : '' ?>"
            data-tab-target="pimpinan"
            aria-selected="<?= $tabAktif === 'pimpinan' ? 'true' : 'false' ?>"
        >
            <span data-ikon="perangkat" class="ikon-kecil"></span>
            <span>2. Pimpinan &amp; Penanda Tangan</span>
        </button>

        <button
            type="button"
            role="tab"
            class="tombol-tab-pengaturan <?= $tabAktif === 'visual' ? 'aktif' : '' ?>"
            data-tab-target="visual"
            aria-selected="<?= $tabAktif === 'visual' ? 'true' : 'false' ?>"
        >
            <span data-ikon="pengaturan" class="ikon-kecil"></span>
            <span>3. Logo &amp; Identitas Visual</span>
        </button>
    </div>

    <form
        id="formPengaturanDesa"
        method="post"
        action="<?= site_url('admin/pengaturan-desa/simpan') ?>"
        enctype="multipart/form-data"
        autocomplete="off"
    >
        <?= csrf_field() ?>
        <input type="hidden" name="tab_aktif" id="inputTabAktif" value="<?= esc($tabAktif) ?>">

        <!-- TAB 1: IDENTITAS WILAYAH & KONTAK -->
        <div class="panel-tab-pengaturan" id="tabPanel_identitas" style="<?= $tabAktif === 'identitas' ? '' : 'display: none;' ?>">
            <div style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); padding: 16px; margin-bottom: 16px;">
                <div style="font-weight: 700; font-size: 14px; color: var(--warna-teks); margin-bottom: 12px;">
                    Kode Wilayah &amp; Nomenklatur Pemerintahan
                </div>
<?php
                $klasifikasiAktif = strtolower((string) old('klasifikasi_desa', $pengaturan['klasifikasi_desa'] ?? 'swakarya'));
                if (! in_array($klasifikasiAktif, ['swadaya', 'swakarya', 'swasembada'], true)) {
                    $klasifikasiAktif = 'swakarya';
                }
                $ketKlasifikasiMap = [
                    'swadaya'    => 'Struktur Perangkat: 2 Kaur (Tata Usaha & Umum, Keuangan) dan 2 Kasi (Pemerintahan, Kesejahteraan & Pelayanan).',
                    'swakarya'   => 'Struktur Perangkat: Maksimal 3 Kaur dan 3 Kasi, paling sedikit 2 urusan dan 2 seksi sesuai kebutuhan dan kemampuan ' . strtolower($sebutanDesa) . '.',
                    'swasembada' => 'Struktur Perangkat: Lengkap 3 Kaur (Tata Usaha & Umum, Keuangan, Perencanaan) dan 3 Kasi (Pemerintahan, Kesejahteraan, Pelayanan).',
                ];
                ?>
                <div class="grid-2" style="margin-top: 12px; align-items: start;">
                    <div>
                        <label class="form-label" for="selectKlasifikasiDesa">Klasifikasi <?= esc($sebutanDesa) ?></label>
                        <select
                            id="selectKlasifikasiDesa"
                            name="klasifikasi_desa"
                            class="form-kontrol"
                            <?= $readonlyAttr ?>
                        >
                            <option value="swadaya" <?= $klasifikasiAktif === 'swadaya' ? 'selected' : '' ?>>
                                <?= esc($sebutanDesa) ?> Swadaya (2 Kaur &amp; 2 Kasi)
                            </option>
                            <option value="swakarya" <?= $klasifikasiAktif === 'swakarya' ? 'selected' : '' ?>>
                                <?= esc($sebutanDesa) ?> Swakarya (Maks. 3 Kaur &amp; 3 Kasi / Min. 2 Kaur &amp; 2 Kasi)
                            </option>
                            <option value="swasembada" <?= $klasifikasiAktif === 'swasembada' ? 'selected' : '' ?>>
                                <?= esc($sebutanDesa) ?> Swasembada (Lengkap 3 Kaur &amp; 3 Kasi)
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label">Ketentuan Struktur Kasi &amp; Kaur</label>
                        <div
                            id="infoKlasifikasiDesa"
                            style="padding: 9px 12px; background: var(--warna-utama-lembut); border: 1px solid #bbf7d0; border-radius: var(--radius-sedang); font-size: 12.5px; color: var(--warna-utama-gelap); line-height: 1.45;"
                        >
                            <?= esc($ketKlasifikasiMap[$klasifikasiAktif]) ?>
                        </div>
                    </div>
                </div>
                <div class="grid-3" style="margin-bottom: 12px;">
                    <div>
                        <label class="form-label" for="inputKodeKemendagri">Kode Wilayah Kemendagri</label>
                        <input
                            type="text"
                            id="inputKodeKemendagri"
                            name="kode_wilayah_kemendagri"
                            class="form-kontrol input-bebas"
                            data-no-format
                            autocomplete="off"
                            placeholder="Contoh: 11.03.14.2007"
                            value="<?= esc(old('kode_wilayah_kemendagri', $pengaturan['kode_wilayah_kemendagri'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputProvinsi">Nama Provinsi</label>
                        <input
                            type="text"
                            id="inputProvinsi"
                            name="provinsi"
                            class="form-kontrol input-bebas"
                            autocomplete="off"
                            placeholder="Contoh: Aceh"
                            value="<?= esc(old('provinsi', $pengaturan['provinsi'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputKodePos">Kode Pos</label>
                        <input
                            type="text"
                            id="inputKodePos"
                            name="kode_pos"
                            class="form-kontrol input-bebas pantau-kop"
                            data-no-format
                            maxlength="5"
                            inputmode="numeric"
                            autocomplete="off"
                            placeholder="Contoh: 24454"
                            value="<?= esc(old('kode_pos', $pengaturan['kode_pos'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>
                </div>

                <div class="grid-2" style="margin-bottom: 12px;">
                    <div>
                        <label class="form-label" for="inputSebutanKab">Sebutan Tingkat II</label>
                        <input
                            type="text"
                            id="inputSebutanKab"
                            name="sebutan_kabupaten"
                            class="form-kontrol input-bebas pantau-kop"
                            autocomplete="off"
                            placeholder="Kabupaten / Kota"
                            value="<?= esc(old('sebutan_kabupaten', $pengaturan['sebutan_kabupaten'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputNamaKab">Nama <?= esc($sebutanKab) ?></label>
                        <input
                            type="text"
                            id="inputNamaKab"
                            name="nama_kabupaten"
                            class="form-kontrol input-bebas pantau-kop"
                            autocomplete="off"
                            placeholder="Contoh: Aceh Timur"
                            value="<?= esc(old('nama_kabupaten', $pengaturan['nama_kabupaten'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>
                </div>

                <div class="grid-2" style="margin-bottom: 12px;">
                    <div>
                        <label class="form-label" for="inputSebutanKec">Sebutan Kecamatan</label>
                        <input
                            type="text"
                            id="inputSebutanKec"
                            name="sebutan_kecamatan"
                            class="form-kontrol input-bebas pantau-kop"
                            autocomplete="off"
                            placeholder="Kecamatan / Distrik"
                            value="<?= esc(old('sebutan_kecamatan', $pengaturan['sebutan_kecamatan'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputNamaKec">Nama <?= esc($sebutanKec) ?></label>
                        <input
                            type="text"
                            id="inputNamaKec"
                            name="nama_kecamatan"
                            class="form-kontrol input-bebas pantau-kop"
                            autocomplete="off"
                            placeholder="Contoh: Idi Tunong"
                            value="<?= esc(old('nama_kecamatan', $pengaturan['nama_kecamatan'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>
                </div>

                <div class="grid-3">
                    <div>
                        <label class="form-label" for="inputSebutanDesa">Sebutan Desa</label>
                        <input
                            type="text"
                            id="inputSebutanDesa"
                            name="sebutan_desa"
                            class="form-kontrol input-bebas pantau-kop"
                            autocomplete="off"
                            placeholder="Gampong / Desa / Kelurahan"
                            value="<?= esc(old('sebutan_desa', $pengaturan['sebutan_desa'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputNamaDesa">Nama <?= esc($sebutanDesa) ?> <span style="color: #dc2626;">*</span></label>
                        <input
                            type="text"
                            id="inputNamaDesa"
                            name="nama_desa"
                            class="form-kontrol input-bebas pantau-kop"
                            autocomplete="off"
                            placeholder="Contoh: Bantayan Barat"
                            value="<?= esc(old('nama_desa', $pengaturan['nama_desa'])) ?>"
                            required
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputSebutanDusun">Sebutan Wilayah Bagian</label>
                        <input
                            type="text"
                            id="inputSebutanDusun"
                            name="sebutan_dusun"
                            class="form-kontrol input-bebas"
                            autocomplete="off"
                            placeholder="Dusun / Jurong / Lingkungan"
                            value="<?= esc(old('sebutan_dusun', $pengaturan['sebutan_dusun'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>
                </div>
            </div>

            <div style="background: #ffffff; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); padding: 16px;">
                <div style="font-weight: 700; font-size: 14px; color: var(--warna-teks); margin-bottom: 12px;">
                    Alamat Kantor &amp; Kontak Resmi
                </div>

                <div style="margin-bottom: 12px;">
                    <label class="form-label" for="inputAlamatKantor">Alamat Lengkap Kantor Pemerintahan</label>
                    <input
                        type="text"
                        id="inputAlamatKantor"
                        name="alamat_kantor"
                        class="form-kontrol input-bebas pantau-kop"
                        autocomplete="off"
                        placeholder="Contoh: Jln. Medan - Banda Aceh Km. 375, Gampong Bantayan Barat"
                        value="<?= esc(old('alamat_kantor', $pengaturan['alamat_kantor'])) ?>"
                        <?= $readonlyAttr ?>
                    >
                </div>

                <div class="grid-3">
                    <div>
                        <label class="form-label" for="inputTeleponDesa">Nomor Telepon / WhatsApp Kantor</label>
                        <input
                            type="text"
                            id="inputTeleponDesa"
                            name="telepon_desa"
                            class="form-kontrol input-bebas pantau-kop"
                            data-no-format
                            autocomplete="off"
                            placeholder="Contoh: 0812xxxxxxxx"
                            value="<?= esc(old('telepon_desa', $pengaturan['telepon_desa'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputEmailDesa">Email Resmi</label>
                        <input
                            type="email"
                            id="inputEmailDesa"
                            name="email_desa"
                            class="form-kontrol input-bebas pantau-kop"
                            data-no-format
                            autocomplete="off"
                            placeholder="Contoh: gampongbantayanbarat@gmail.com"
                            value="<?= esc(old('email_desa', $pengaturan['email_desa'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputWebsiteDesa">Alamat Website / Domain</label>
                        <input
                            type="text"
                            id="inputWebsiteDesa"
                            name="website_desa"
                            class="form-kontrol input-bebas pantau-kop"
                            data-no-format
                            autocomplete="off"
                            placeholder="Contoh: https://bantayanbarat.desa.id"
                            value="<?= esc(old('website_desa', $pengaturan['website_desa'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: PIMPINAN & PENANDA TANGAN -->
        <div class="panel-tab-pengaturan" id="tabPanel_pimpinan" style="<?= $tabAktif === 'pimpinan' ? '' : 'display: none;' ?>">
            <div style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); padding: 16px; margin-bottom: 16px;">
                <div style="font-weight: 700; font-size: 14px; color: var(--warna-teks); margin-bottom: 4px;">
                    Pimpinan Pemerintahan (<?= esc($sebutanKades) ?>)
                </div>
                <div style="font-size: 12.5px; color: var(--warna-redup); margin-bottom: 12px;">
                    Identitas ini otomatis dicetak pada blok pengesahan surat keterangan, Buku Induk Penduduk, dan Buku Mutasi.
                </div>

                <div class="grid-3">
                    <div>
                        <label class="form-label" for="inputSebutanKades">Sebutan Jabatan Pimpinan</label>
                        <input
                            type="text"
                            id="inputSebutanKades"
                            name="sebutan_kepala_desa"
                            class="form-kontrol input-bebas"
                            autocomplete="off"
                            placeholder="Keuchik / Kepala Desa / Lurah"
                            value="<?= esc(old('sebutan_kepala_desa', $pengaturan['sebutan_kepala_desa'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputNamaKades">Nama Lengkap &amp; Gelar <?= esc($sebutanKades) ?></label>
                        <input
                            type="text"
                            id="inputNamaKades"
                            name="nama_kepala_desa"
                            class="form-kontrol input-bebas input-nama-gelar"
                            data-nama-gelar
                            autocomplete="off"
                            placeholder="Nama lengkap beserta gelar resmi"
                            value="<?= esc(old('nama_kepala_desa', $pengaturan['nama_kepala_desa'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputNipKades">NIP / NIAP (Opsional)</label>
                        <input
                            type="text"
                            id="inputNipKades"
                            name="nip_kepala_desa"
                            class="form-kontrol input-bebas"
                            data-no-format
                            autocomplete="off"
                            placeholder="Kosongkan jika bukan PNS"
                            value="<?= esc(old('nip_kepala_desa', $pengaturan['nip_kepala_desa'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>
                </div>
            </div>

            <div style="background: #ffffff; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); padding: 16px;">
                <div style="font-weight: 700; font-size: 14px; color: var(--warna-teks); margin-bottom: 4px;">
                    Sekretariat Pemerintahan (<?= esc($sebutanSekdes) ?>)
                </div>
                <div style="font-size: 12.5px; color: var(--warna-redup); margin-bottom: 12px;">
                    Digunakan sebagai pejabat alternatif atau penanda tangan atas nama (a.n.) pada dokumen administrasi.
                </div>

                <div class="grid-3">
                    <div>
                        <label class="form-label" for="inputSebutanSekdes">Sebutan Jabatan Sekretaris</label>
                        <input
                            type="text"
                            id="inputSebutanSekdes"
                            name="sebutan_sekretaris_desa"
                            class="form-kontrol input-bebas"
                            autocomplete="off"
                            placeholder="Sekretaris Gampong / Sekretaris Desa"
                            value="<?= esc(old('sebutan_sekretaris_desa', $pengaturan['sebutan_sekretaris_desa'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputNamaSekdes">Nama Lengkap &amp; Gelar <?= esc($sebutanSekdes) ?></label>
                        <input
                            type="text"
                            id="inputNamaSekdes"
                            name="nama_sekretaris_desa"
                            class="form-kontrol input-bebas input-nama-gelar"
                            data-nama-gelar
                            autocomplete="off"
                            placeholder="Nama lengkap beserta gelar resmi"
                            value="<?= esc(old('nama_sekretaris_desa', $pengaturan['nama_sekretaris_desa'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>

                    <div>
                        <label class="form-label" for="inputNipSekdes">NIP / NIAP (Opsional)</label>
                        <input
                            type="text"
                            id="inputNipSekdes"
                            name="nip_sekretaris_desa"
                            class="form-kontrol input-bebas"
                            data-no-format
                            autocomplete="off"
                            placeholder="Nomor Induk Pegawai / Perangkat"
                            value="<?= esc(old('nip_sekretaris_desa', $pengaturan['nip_sekretaris_desa'])) ?>"
                            <?= $readonlyAttr ?>
                        >
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: LOGO & IDENTITAS VISUAL -->
        <div class="panel-tab-pengaturan" id="tabPanel_visual" style="<?= $tabAktif === 'visual' ? '' : 'display: none;' ?>">
            <!-- Pratinjau Susunan Kop Surat 5 Baris -->
            <div class="pratinjau-kop-box">
                <div style="font-size: 12px; font-weight: 700; color: var(--warna-redup); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.04em;">
                    Pratinjau Tampilan Kop Surat Resmi
                </div>
                <?php
                $logoKopPath = trim((string) ($pengaturan['logo_kabupaten'] ?: $pengaturan['logo_desa']));
                $logoKopUrl  = $logoKopPath !== ''
                    ? (str_starts_with($logoKopPath, 'http') ? $logoKopPath : base_url(ltrim($logoKopPath, '/')))
                    : '';
                ?>
                <div class="pratinjau-kop-isi">
                    <img
                        src="<?= esc($logoKopUrl) ?>"
                        alt="Logo Kop"
                        class="pratinjau-kop-logo"
                        id="imgPratinjauKopUtama"
                        style="<?= $logoKopUrl !== '' ? '' : 'display: none;' ?>"
                    >
                    <div style="text-align: center; padding: 0 76px;">
                        <div id="kopBaris1" style="font-size: 12pt; font-weight: 700;">
                            PEMERINTAH <?= esc(mb_strtoupper($sebutanKab . ' ' . $pengaturan['nama_kabupaten'], 'UTF-8')) ?>
                        </div>
                        <div id="kopBaris2" style="font-size: 12pt; font-weight: 700;">
                            <?= esc(mb_strtoupper($sebutanKec . ' ' . $pengaturan['nama_kecamatan'], 'UTF-8')) ?>
                        </div>
                        <div id="kopBaris3" style="font-size: 14pt; font-weight: 700;">
                            PEMERINTAH <?= esc(mb_strtoupper($sebutanDesa . ' ' . $pengaturan['nama_desa'], 'UTF-8')) ?>
                        </div>
                        <div id="kopBaris4" class="kop-baris-detail" style="<?= $teksBarisEmpatKop !== '' ? '' : 'display: none;' ?>">
                            <?= esc($teksBarisEmpatKop) ?>
                        </div>
                        <div id="kopBaris5" class="kop-baris-detail" style="<?= $teksBarisLimaKop !== '' ? '' : 'display: none;' ?>">
                            <?= esc($teksBarisLimaKop) ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid-2">
                <?php foreach ($daftarLogo as $kunciLogo => $infoLogo) : ?>
                    <?php
                    $nilaiPath = trim((string) ($pengaturan[$kunciLogo] ?? ''));
                    $urlGambar = $nilaiPath !== ''
                        ? (str_starts_with($nilaiPath, 'http') ? $nilaiPath : base_url(ltrim($nilaiPath, '/')))
                        : '';
                    ?>
                    <div class="kartu-aset-logo">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 4px;">
                                <span style="font-weight: 700; font-size: 13.5px; color: var(--warna-teks);">
                                    <?= esc($infoLogo['judul']) ?>
                                </span>
                                <span id="badgeStatus_<?= esc($kunciLogo) ?>" class="lencana <?= $urlGambar !== '' ? 'lencana-hijau' : 'lencana-abu' ?>">
                                    <?= $urlGambar !== '' ? 'Terpasang' : 'Kosong' ?>
                                </span>
                            </div>
                            <div style="font-size: 12px; color: var(--warna-redup); margin-bottom: 10px;">
                                <?= esc($infoLogo['keterangan']) ?>
                            </div>

                            <div class="kotak-pratinjau-logo">
                                <img
                                    id="preview_<?= esc($kunciLogo) ?>"
                                    src="<?= esc($urlGambar) ?>"
                                    alt="<?= esc($infoLogo['judul']) ?>"
                                    style="<?= $urlGambar !== '' ? '' : 'display: none;' ?>"
                                >
                                <span
                                    id="placeholder_<?= esc($kunciLogo) ?>"
                                    style="<?= $urlGambar !== '' ? 'display: none;' : '' ?> font-size: 12px; color: var(--warna-redup);"
                                >
                                    Belum ada gambar terpasang
                                </span>
                            </div>
                        </div>

                        <?php if (! empty($bolehUbah)) : ?>
                            <div>
                                <input
                                    type="file"
                                    name="<?= esc($kunciLogo) ?>"
                                    id="inputFile_<?= esc($kunciLogo) ?>"
                                    class="input-file-logo"
                                    data-target-preview="<?= esc($kunciLogo) ?>"
                                    data-judul-aset="<?= esc($infoLogo['judul']) ?>"
                                    data-rasio="<?= esc($infoLogo['rasio']) ?>"
                                    data-dimensi="<?= (int) $infoLogo['dimensi'] ?>"
                                    accept="<?= esc($infoLogo['accept']) ?>"
                                    style="display: none;"
                                >
                                <input type="hidden" name="cropped_<?= esc($kunciLogo) ?>" id="inputCropped_<?= esc($kunciLogo) ?>" value="">

                                <div id="infoKompresi_<?= esc($kunciLogo) ?>" style="display: none; font-size: 11.5px; color: var(--warna-utama); font-weight: 600; margin-bottom: 8px;"></div>

                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <label
                                        for="inputFile_<?= esc($kunciLogo) ?>"
                                        class="tombol tombol-garis tombol-kecil"
                                        style="cursor: pointer; flex: 1; justify-content: center; border-color: var(--warna-utama); color: var(--warna-utama);"
                                    >
                                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="17 8 12 3 7 8"/>
                                            <line x1="12" y1="3" x2="12" y2="15"/>
                                        </svg>
                                        <span id="labelTombolUpload_<?= esc($kunciLogo) ?>"><?= $urlGambar !== '' ? 'Ganti &amp; Crop Gambar' : 'Pilih &amp; Crop Gambar' ?></span>
                                    </label>

                                    <?php if ($urlGambar !== '') : ?>
                                        <button
                                            type="submit"
                                            form="formHapusLogo_<?= esc($kunciLogo) ?>"
                                            class="tombol tombol-garis tombol-kecil"
                                            style="color: #dc2626; border-color: #fecaca;"
                                        >
                                            <span data-ikon="tutup" class="ikon-kecil"></span>
                                            <span>Hapus</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (! empty($bolehUbah)) : ?>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--warna-batas);">
                <button type="submit" class="tombol tombol-utama">
                    <span data-ikon="centang" class="ikon-kecil"></span>
                    <span>Simpan Pengaturan <?= esc($sebutanDesa) ?></span>
                </button>
            </div>
        <?php endif; ?>
    </form>

    <!-- Form Terpisah Penghapusan Logo -->
    <?php if (! empty($bolehUbah)) : ?>
        <?php foreach ($daftarLogo as $kunciLogo => $infoLogo) : ?>
            <form
                id="formHapusLogo_<?= esc($kunciLogo) ?>"
                method="post"
                action="<?= site_url('admin/pengaturan-desa/hapus-logo/' . $kunciLogo) ?>"
                style="display: none;"
                data-judul="Hapus Aset Visual"
                data-konfirmasi="Apakah Anda yakin ingin menghapus <?= esc($infoLogo['judul']) ?> yang sedang terpasang?"
                data-bahaya
            >
                <?= csrf_field() ?>
            </form>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal Potong (Crop) & Kompresi Gambar Sebelum Simpan -->
<div id="modalCropLogo" class="modal-crop-latar" role="dialog" aria-modal="true" aria-labelledby="judulModalCrop">
    <div class="modal-crop-kartu">
        <div class="modal-crop-header">
            <div>
                <div id="judulModalCrop" style="font-weight: 700; font-size: 14.5px; color: var(--warna-teks);">Potong &amp; Kompres Gambar</div>
                <div style="font-size: 12px; color: var(--warna-redup);">Geser gambar untuk memposisikan area bingkai potong</div>
            </div>
            <button type="button" id="btnTutupModalCrop" class="tombol tombol-garis tombol-kecil" style="padding: 4px 9px;">
                <span data-ikon="tutup" class="ikon-kecil"></span>
            </button>
        </div>

        <div class="modal-crop-body">
            <div id="kanvasCropWrap" class="kanvas-crop-wrap">
                <canvas id="kanvasCropPreview" width="460" height="280"></canvas>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 12px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 8px; flex: 1; min-width: 210px;">
                    <label for="sliderZoomCrop" style="font-size: 12px; font-weight: 600; color: var(--warna-teks-sekunder); white-space: nowrap;">Perbesar:</label>
                    <input type="range" id="sliderZoomCrop" min="0.4" max="2.5" step="0.05" value="1" style="flex: 1; accent-color: var(--warna-utama);">
                    <span id="labelZoomCrop" style="font-size: 12px; font-weight: 700; width: 42px; text-align: right;">100%</span>
                </div>

                <div style="display: flex; align-items: center; gap: 6px;">
                    <button type="button" id="btnRasioPersegi" class="tombol tombol-utama tombol-kecil" style="font-size: 12px;">1:1 Persegi</button>
                    <button type="button" id="btnRasioLebar" class="tombol tombol-garis tombol-kecil" style="font-size: 12px;">4:3 Melebar</button>
                </div>
            </div>
        </div>

        <div class="modal-crop-footer">
            <div id="infoUkuranHasilCrop" style="font-size: 12px; color: var(--warna-teks-sekunder);">
                Otomatis dikompres ringan saat diterapkan
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="button" id="btnBatalCrop" class="tombol tombol-garis tombol-kecil">Batal</button>
                <button type="button" id="btnTerapkanCrop" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="centang" class="ikon-kecil"></span>
                    <span>Terapkan &amp; Kompres</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tombolTabs    = document.querySelectorAll('.tombol-tab-pengaturan');
    const panelTabs     = document.querySelectorAll('.panel-tab-pengaturan');
    const inputTabAktif = document.getElementById('inputTabAktif');

    function aktifkanTab(namaTab) {
        tombolTabs.forEach(function (btn) {
            const cocok = btn.getAttribute('data-tab-target') === namaTab;
            btn.classList.toggle('aktif', cocok);
            btn.setAttribute('aria-selected', cocok ? 'true' : 'false');
        });

        panelTabs.forEach(function (panel) {
            panel.style.display = panel.id === 'tabPanel_' + namaTab ? 'block' : 'none';
        });

        if (inputTabAktif) {
            inputTabAktif.value = namaTab;
        }

        try {
            const urlSekarang = new URL(window.location.href);
            urlSekarang.searchParams.set('tab', namaTab);
            window.history.replaceState({ pjaxUrl: urlSekarang.toString() }, document.title, urlSekarang.toString());
        } catch (err) {}
    }

    tombolTabs.forEach(function (btn) {
        btn.addEventListener('click', function () {
            aktifkanTab(this.getAttribute('data-tab-target'));
        });
    });

    // Pembaruan langsung pratinjau kop surat 5 baris saat kolom di Tab 1 diubah
    function perbaruiPratinjauKopTeks() {
        const sebKab   = (document.getElementById('inputSebutanKab')?.value || '').trim();
        const namKab   = (document.getElementById('inputNamaKab')?.value || '').trim();
        const sebKec   = (document.getElementById('inputSebutanKec')?.value || '').trim();
        const namKec   = (document.getElementById('inputNamaKec')?.value || '').trim();
        const sebDesa  = (document.getElementById('inputSebutanDesa')?.value || '').trim();
        const namDesa  = (document.getElementById('inputNamaDesa')?.value || '').trim();
        const alamat   = (document.getElementById('inputAlamatKantor')?.value || '').trim();
        const kodePos  = (document.getElementById('inputKodePos')?.value || '').trim();
        const wa       = (document.getElementById('inputTeleponDesa')?.value || '').trim();
        const email    = (document.getElementById('inputEmailDesa')?.value || '').trim();
        const web      = (document.getElementById('inputWebsiteDesa')?.value || '').trim();

        const elB1 = document.getElementById('kopBaris1');
        const elB2 = document.getElementById('kopBaris2');
        const elB3 = document.getElementById('kopBaris3');
        const elB4 = document.getElementById('kopBaris4');
        const elB5 = document.getElementById('kopBaris5');

        if (elB1) elB1.textContent = ('PEMERINTAH ' + sebKab + ' ' + namKab).toUpperCase();
        if (elB2) elB2.textContent = (sebKec + ' ' + namKec).toUpperCase();
        if (elB3) elB3.textContent = ('PEMERINTAH ' + sebDesa + ' ' + namDesa).toUpperCase();

        const b4Bagian = [];
        if (alamat) b4Bagian.push(alamat);
        if (kodePos) b4Bagian.push('Kode Pos ' + kodePos);
        if (elB4) {
            elB4.textContent = b4Bagian.join(', ');
            elB4.style.display = b4Bagian.length > 0 ? 'block' : 'none';
        }

        const b5Bagian = [];
        if (wa) b5Bagian.push('Wa : ' + wa);
        if (email) b5Bagian.push('Email : ' + email);
        if (web) b5Bagian.push('Web : ' + web);
        if (elB5) {
            elB5.textContent = b5Bagian.join(' | ');
            elB5.style.display = b5Bagian.length > 0 ? 'block' : 'none';
        }
    }

    document.querySelectorAll('.pantau-kop').forEach(function (el) {
        el.addEventListener('input', perbaruiPratinjauKopTeks);
    });

    // =========================================================================
    // FITUR CROP & KOMPRESI GAMBAR OTOMATIS SEBELUM SIMPAN
    // =========================================================================
    const modalCrop        = document.getElementById('modalCropLogo');
    const kanvas           = document.getElementById('kanvasCropPreview');
    const ctx              = kanvas ? kanvas.getContext('2d') : null;
    const sliderZoom       = document.getElementById('sliderZoomCrop');
    const labelZoom        = document.getElementById('labelZoomCrop');
    const btnRasioPersegi  = document.getElementById('btnRasioPersegi');
    const btnRasioLebar    = document.getElementById('btnRasioLebar');
    const btnTerapkanCrop  = document.getElementById('btnTerapkanCrop');
    const btnBatalCrop     = document.getElementById('btnBatalCrop');
    const btnTutupModal    = document.getElementById('btnTutupModalCrop');
    const judulModalCrop   = document.getElementById('judulModalCrop');

    let stateCrop = {
        kunciTarget: '',
        dimensiMaks: 512,
        rasioMode: 'persegi',
        gambar: null,
        zoom: 1,
        offsetX: 0,
        offsetY: 0,
        sedangGeser: false,
        mulaiX: 0,
        mulaiY: 0
    };

    function hitungKotakBingkai() {
        const wKanvas = kanvas.width;
        const hKanvas = kanvas.height;
        if (stateCrop.rasioMode === 'lebar') {
            const bw = 280;
            const bh = 210;
            return { x: (wKanvas - bw) / 2, y: (hKanvas - bh) / 2, w: bw, h: bh };
        }
        const sisi = 220;
        return { x: (wKanvas - sisi) / 2, y: (hKanvas - sisi) / 2, w: sisi, h: sisi };
    }

    function gambarUlangKanvasCrop() {
        if (!ctx || !stateCrop.gambar) return;

        const wK = kanvas.width;
        const hK = kanvas.height;
        ctx.clearRect(0, 0, wK, hK);

        const img = stateCrop.gambar;
        const skalaDasar = Math.min(220 / img.width, 220 / img.height);
        const lebarGambar  = img.width * skalaDasar * stateCrop.zoom;
        const tinggiGambar = img.height * skalaDasar * stateCrop.zoom;
        const posX = (wK - lebarGambar) / 2 + stateCrop.offsetX;
        const posY = (hK - tinggiGambar) / 2 + stateCrop.offsetY;

        ctx.drawImage(img, posX, posY, lebarGambar, tinggiGambar);

        // Gelapkan area di luar bingkai potong
        const kotak = hitungKotakBingkai();
        ctx.save();
        ctx.fillStyle = 'rgba(15, 23, 42, 0.52)';
        ctx.beginPath();
        ctx.rect(0, 0, wK, hK);
        ctx.rect(kotak.x, kotak.y, kotak.w, kotak.h);
        ctx.fill('evenodd');

        // Garis tepi & kisi panduan 3x3
        ctx.strokeStyle = '#ffffff';
        ctx.lineWidth = 2;
        ctx.strokeRect(kotak.x, kotak.y, kotak.w, kotak.h);

        ctx.strokeStyle = 'rgba(255, 255, 255, 0.35)';
        ctx.lineWidth = 1;
        for (let i = 1; i <= 2; i++) {
            ctx.beginPath();
            ctx.moveTo(kotak.x + (kotak.w * i) / 3, kotak.y);
            ctx.lineTo(kotak.x + (kotak.w * i) / 3, kotak.y + kotak.h);
            ctx.stroke();

            ctx.beginPath();
            ctx.moveTo(kotak.x, kotak.y + (kotak.h * i) / 3);
            ctx.lineTo(kotak.x + kotak.w, kotak.y + (kotak.h * i) / 3);
            ctx.stroke();
        }
        ctx.restore();
    }

    function setRasioCrop(mode) {
        stateCrop.rasioMode = mode;
        if (btnRasioPersegi && btnRasioLebar) {
            btnRasioPersegi.className = 'tombol tombol-kecil ' + (mode === 'persegi' ? 'tombol-utama' : 'tombol-garis');
            btnRasioLebar.className   = 'tombol tombol-kecil ' + (mode === 'lebar' ? 'tombol-utama' : 'tombol-garis');
        }
        gambarUlangKanvasCrop();
    }

    function tutupModalCrop(resetInput) {
        if (resetInput && stateCrop.kunciTarget) {
            const inp = document.getElementById('inputFile_' + stateCrop.kunciTarget);
            if (inp) inp.value = '';
        }
        if (modalCrop) modalCrop.classList.remove('terbuka');
    }

    function terapkanPratinjauKeKartu(kunci, dataUrl, keteranganKompres) {
        const imgPreview   = document.getElementById('preview_' + kunci);
        const placeholder  = document.getElementById('placeholder_' + kunci);
        const badgeStatus  = document.getElementById('badgeStatus_' + kunci);
        const infoKompresi = document.getElementById('infoKompresi_' + kunci);
        const labelTombol  = document.getElementById('labelTombolUpload_' + kunci);

        if (imgPreview) {
            imgPreview.src = dataUrl;
            imgPreview.style.display = 'block';
        }
        if (placeholder) placeholder.style.display = 'none';
        if (badgeStatus) {
            badgeStatus.textContent = 'Siap Simpan';
            badgeStatus.className = 'lencana lencana-hijau';
        }
        if (labelTombol) labelTombol.textContent = 'Ganti & Crop Gambar';
        if (infoKompresi && keteranganKompres) {
            infoKompresi.textContent = keteranganKompres;
            infoKompresi.style.display = 'block';
        }

        if (kunci === 'logo_kabupaten') {
            const imgKop = document.getElementById('imgPratinjauKopUtama');
            if (imgKop) {
                imgKop.src = dataUrl;
                imgKop.style.display = 'block';
            }
        }
    }

    if (kanvas) {
        kanvas.addEventListener('pointerdown', function (e) {
            stateCrop.sedangGeser = true;
            stateCrop.mulaiX = e.clientX - stateCrop.offsetX;
            stateCrop.mulaiY = e.clientY - stateCrop.offsetY;
            kanvas.setPointerCapture(e.pointerId);
        });

        kanvas.addEventListener('pointermove', function (e) {
            if (!stateCrop.sedangGeser) return;
            stateCrop.offsetX = e.clientX - stateCrop.mulaiX;
            stateCrop.offsetY = e.clientY - stateCrop.mulaiY;
            gambarUlangKanvasCrop();
        });

        kanvas.addEventListener('pointerup', function () {
            stateCrop.sedangGeser = false;
        });
    }

    if (sliderZoom) {
        sliderZoom.addEventListener('input', function () {
            stateCrop.zoom = parseFloat(this.value) || 1;
            if (labelZoom) labelZoom.textContent = Math.round(stateCrop.zoom * 100) + '%';
            gambarUlangKanvasCrop();
        });
    }

    if (btnRasioPersegi) btnRasioPersegi.addEventListener('click', function () { setRasioCrop('persegi'); });
    if (btnRasioLebar) btnRasioLebar.addEventListener('click', function () { setRasioCrop('lebar'); });
    if (btnBatalCrop) btnBatalCrop.addEventListener('click', function () { tutupModalCrop(true); });
    if (btnTutupModal) btnTutupModal.addEventListener('click', function () { tutupModalCrop(true); });

    if (btnTerapkanCrop) {
        btnTerapkanCrop.addEventListener('click', function () {
            if (!stateCrop.gambar || !stateCrop.kunciTarget) return;

            const kotak = hitungKotakBingkai();
            const img   = stateCrop.gambar;
            const skalaDasar   = Math.min(220 / img.width, 220 / img.height);
            const lebarGambar  = img.width * skalaDasar * stateCrop.zoom;
            const tinggiGambar = img.height * skalaDasar * stateCrop.zoom;
            const posX = (kanvas.width - lebarGambar) / 2 + stateCrop.offsetX;
            const posY = (kanvas.height - tinggiGambar) / 2 + stateCrop.offsetY;

            // Skala output terkompresi sesuai dimensi maksimal aset
            const skalaOutput = stateCrop.dimensiMaks / kotak.w;
            const outW = Math.round(kotak.w * skalaOutput);
            const outH = Math.round(kotak.h * skalaOutput);

            const kanvasHasil = document.createElement('canvas');
            kanvasHasil.width  = outW;
            kanvasHasil.height = outH;
            const ctxHasil = kanvasHasil.getContext('2d');

            ctxHasil.clearRect(0, 0, outW, outH);
            ctxHasil.drawImage(
                img,
                (posX - kotak.x) * skalaOutput,
                (posY - kotak.y) * skalaOutput,
                lebarGambar * skalaOutput,
                tinggiGambar * skalaOutput
            );

            // Kompres ke WebP (atau PNG jika browser lama) dengan menjaga transparansi
            let dataUrlKompres = kanvasHasil.toDataURL('image/webp', 0.82);
            if (!dataUrlKompres.startsWith('data:image/webp')) {
                dataUrlKompres = kanvasHasil.toDataURL('image/png');
            }

            const ukuranKb = Math.max(1, Math.round((dataUrlKompres.length * 3) / 4 / 1024));
            const inputCropped = document.getElementById('inputCropped_' + stateCrop.kunciTarget);
            const inputFile    = document.getElementById('inputFile_' + stateCrop.kunciTarget);

            if (inputCropped) inputCropped.value = dataUrlKompres;
            if (inputFile) inputFile.value = '';

            terapkanPratinjauKeKartu(
                stateCrop.kunciTarget,
                dataUrlKompres,
                'Siap disimpan (' + outW + 'x' + outH + ' px, ~' + ukuranKb + ' KB)'
            );
            tutupModalCrop(false);
        });
    }

    document.querySelectorAll('.input-file-logo').forEach(function (inputFile) {
        inputFile.addEventListener('change', function () {
            const kunci      = this.getAttribute('data-target-preview');
            const judulAset  = this.getAttribute('data-judul-aset') || 'Gambar';
            const dimensi    = parseInt(this.getAttribute('data-dimensi') || '512', 10);
            const file       = this.files && this.files[0];

            if (!file) return;

            const pembaca = new FileReader();
            pembaca.onload = function (e) {
                const hasilDataUrl = e.target.result;

                // Berkas SVG atau ICO tidak perlu crop raster
                if (file.type === 'image/svg+xml' || file.name.toLowerCase().endsWith('.ico')) {
                    const inputCropped = document.getElementById('inputCropped_' + kunci);
                    if (inputCropped) inputCropped.value = '';
                    terapkanPratinjauKeKartu(kunci, hasilDataUrl, 'Berkas vektor/ikon siap disimpan');
                    return;
                }

                const imgObj = new Image();
                imgObj.onload = function () {
                    stateCrop.kunciTarget = kunci;
                    stateCrop.dimensiMaks = dimensi;
                    stateCrop.gambar      = imgObj;
                    stateCrop.zoom        = 1;
                    stateCrop.offsetX     = 0;
                    stateCrop.offsetY     = 0;

                    if (sliderZoom) sliderZoom.value = '1';
                    if (labelZoom) labelZoom.textContent = '100%';
                    if (judulModalCrop) judulModalCrop.textContent = 'Potong & Kompres ' + judulAset;

                    setRasioCrop('persegi');
                    if (modalCrop) modalCrop.classList.add('terbuka');
                };
                imgObj.src = hasilDataUrl;
            };
            pembaca.readAsDataURL(file);
        });
    });
    const selectKlasifikasi = document.getElementById('selectKlasifikasiDesa');
    const infoKlasifikasi   = document.getElementById('infoKlasifikasiDesa');
    if (selectKlasifikasi && infoKlasifikasi) {
        const petaKeterangan = {
            swadaya: 'Struktur Perangkat: 2 Kaur (Tata Usaha & Umum, Keuangan) dan 2 Kasi (Pemerintahan, Kesejahteraan & Pelayanan).',
            swakarya: 'Struktur Perangkat: Maksimal 3 Kaur dan 3 Kasi, paling sedikit 2 urusan dan 2 seksi sesuai kebutuhan dan kemampuan wilayah.',
            swasembada: 'Struktur Perangkat: Lengkap 3 Kaur (Tata Usaha & Umum, Keuangan, Perencanaan) dan 3 Kasi (Pemerintahan, Kesejahteraan, Pelayanan).'
        };
        selectKlasifikasi.addEventListener('change', function () {
            infoKlasifikasi.textContent = petaKeterangan[this.value] || petaKeterangan.swakarya;
        });
    }
});
</script>

<?= $this->endSection() ?>
