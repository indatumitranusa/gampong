<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$isUbah = (($mode ?? 'buat') === 'ubah' && is_array($surat ?? null));
$actionUrl = $isUbah
    ? site_url('admin/surat/perbarui/' . $surat['id'])
    : site_url('admin/surat/simpan');

$tglSuratVal = $isUbah && ! empty($surat['tanggal_surat'])
    ? date('d/m/Y', strtotime($surat['tanggal_surat']))
    : date('d/m/Y');

$tglLahirVal = $isUbah && ! empty($surat['tanggal_lahir']) && $surat['tanggal_lahir'] !== '0000-00-00'
    ? date('d/m/Y', strtotime($surat['tanggal_lahir']))
    : '';

$dataTambahanTersimpan = $isUbah
    ? (json_decode((string) ($surat['data_tambahan'] ?? '{}'), true) ?: [])
    : [];

$petaJenisJson = [];
foreach (($daftarJenis ?? []) as $j) {
    $petaJenisJson[(int) $j['id']] = [
        'id'                => (int) $j['id'],
        'kode_surat'        => $j['kode_surat'],
        'klasifikasi_nomor' => $j['klasifikasi_nomor'],
        'nama_surat'        => $j['nama_surat'],
        'deskripsi'         => $j['deskripsi'] ?? '',
        'kolom_tambahan'    => json_decode((string) ($j['kolom_tambahan'] ?? '[]'), true) ?: [],
    ];
}

// Ambil komponen penomoran dengan cadangan aman dari string nomor_surat
$bagianNomorAwal = explode('/', (string) ($nomorOtomatis['nomor_surat'] ?? ''));
$urutDefaultVal  = (int) ($nomorOtomatis['nomor_urut'] ?? 1);
$digitUrutVal    = (int) ($nomorOtomatis['digit_urut'] ?? 3);
$kode6AwalVal    = (string) ($nomorOtomatis['kode_6_awal'] ?? ($bagianNomorAwal[2] ?? '110314'));
$kode4AkhirVal   = (string) ($nomorOtomatis['kode_4_akhir'] ?? ($bagianNomorAwal[3] ?? '2020'));

// Penyeragaman nilai dropdown biodata pemohon
$jkRaw = strtoupper(trim((string) old('jenis_kelamin', $surat['jenis_kelamin'] ?? 'Laki-Laki')));
$jkVal = in_array($jkRaw, ['P', 'PEREMPUAN', 'WANITA'], true) ? 'Perempuan' : 'Laki-Laki';

$wnRaw = strtoupper(trim((string) old('kewarganegaraan', $surat['kewarganegaraan'] ?? 'WNI')));
$wnVal = ($wnRaw === 'WNA') ? 'WNA' : 'WNI';

$agamaRaw = strtoupper(trim((string) old('agama', $surat['agama'] ?? 'Islam')));
$petaAgama = [
    'ISLAM'     => 'Islam',
    'KRISTEN'   => 'Kristen',
    'KATOLIK'   => 'Katolik',
    'HINDU'     => 'Hindu',
    'BUDDHA'    => 'Buddha',
    'BUDHA'     => 'Buddha',
    'KHONGHUCU' => 'Khonghucu',
    'KONGHUCU'  => 'Khonghucu',
];
$agamaVal = $petaAgama[$agamaRaw] ?? 'Islam';

$kawinRaw = strtoupper(trim((string) old('status_perkawinan', $surat['status_perkawinan'] ?? 'Belum Kawin')));
$petaKawin = [
    'BELUM KAWIN'          => 'Belum Kawin',
    'KAWIN'                => 'Kawin Tercatat',
    'KAWIN TERCATAT'       => 'Kawin Tercatat',
    'KAWIN BELUM TERCATAT' => 'Kawin Belum Tercatat',
    'CERAI HIDUP'          => 'Cerai Hidup',
    'CERAI MATI'           => 'Cerai Mati',
];
$kawinVal = $petaKawin[$kawinRaw] ?? 'Belum Kawin';
?>

<style>
    .surat-form-wrap {
        max-width: 1180px;
        margin: 0 auto;
    }
    .surat-form-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }
    .surat-form-judul {
        margin: 0;
        font-size: 1.2rem;
        font-weight: 700;
        color: #0f172a;
    }
    .surat-form-subjudul {
        margin: 4px 0 0;
        font-size: 0.85rem;
        color: #64748b;
    }
    .btn-surat-utama {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 16px;
        font-size: 0.86rem;
        font-weight: 600;
        color: #ffffff;
        background: var(--warna-utama, #0f766e);
        border: 1px solid var(--warna-utama, #0f766e);
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none;
        transition: opacity 0.15s ease;
    }
    .btn-surat-utama:hover {
        opacity: 0.92;
    }
    .btn-surat-outline-utama {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 15px;
        font-size: 0.86rem;
        font-weight: 600;
        color: var(--warna-utama, #0f766e);
        background: #f0fdfa;
        border: 1px solid #99f6e4;
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .btn-surat-outline-utama:hover {
        background: #ccfbf1;
        border-color: #5eead4;
    }
    .btn-surat-sekunder {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 14px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #334155;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .btn-surat-sekunder:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }

    /* Layout Utama 2 Kolom */
    .surat-layout-grid {
        display: grid;
        grid-template-columns: minmax(320px, 5fr) minmax(0, 7fr);
        gap: 18px;
        align-items: start;
    }
    @media (max-width: 960px) {
        .surat-layout-grid {
            grid-template-columns: 1fr;
        }
    }
    .surat-kolom-stack {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    /* Kartu Panel */
    .surat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        overflow: visible;
    }
    .surat-card-header {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 13px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        border-radius: 12px 12px 0 0;
        font-size: 0.9rem;
        font-weight: 700;
        color: #0f172a;
    }
    .surat-card-header svg {
        color: var(--warna-utama, #0f766e);
        flex-shrink: 0;
    }
    .surat-card-body {
        padding: 18px;
    }

    /* Grid Form */
    .sf-baris {
        display: grid;
        gap: 12px;
        margin-bottom: 13px;
    }
    .sf-baris:last-child {
        margin-bottom: 0;
    }
    .sf-col-2 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .sf-col-3 {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    .sf-col-nama {
        grid-template-columns: minmax(0, 8fr) minmax(0, 4fr);
    }
    .sf-col-ttl {
        grid-template-columns: minmax(0, 5fr) minmax(0, 4fr) minmax(0, 3fr);
    }
    .sf-col-alamat {
        grid-template-columns: minmax(0, 4fr) minmax(0, 8fr);
    }
    @media (max-width: 640px) {
        .sf-col-2,
        .sf-col-3,
        .sf-col-nama,
        .sf-col-ttl,
        .sf-col-alamat {
            grid-template-columns: 1fr;
        }
    }

    .sf-field {
        margin-bottom: 13px;
    }
    .sf-field:last-child {
        margin-bottom: 0;
    }
    .sf-label {
        display: block;
        font-size: 0.82rem;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 5px;
    }
    .sf-wajib {
        color: #dc2626;
    }
    .sf-input {
        width: 100%;
        padding: 8px 11px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.88rem;
        color: #0f172a;
        background: #ffffff;
        box-sizing: border-box;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .sf-input:focus {
        outline: none;
        border-color: var(--warna-utama, #0f766e);
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
    }
    .sf-input:disabled {
        background: #f1f5f9;
        color: #64748b;
        cursor: not-allowed;
    }
    .sf-mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }
    .sf-urut-grup {
        display: flex;
        align-items: stretch;
        gap: 6px;
    }
    .btn-reset-urut {
        padding: 0 11px;
        font-size: 0.78rem;
        font-weight: 600;
        color: #334155;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .btn-reset-urut:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }
    .sf-bantuan {
        margin-top: 5px;
        font-size: 0.78rem;
        color: #64748b;
        line-height: 1.4;
    }

    /* Autocomplete Pencarian Warga */
    .cari-warga-wrap {
        position: relative;
    }
    .cari-warga-dropdown {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 12px 24px -6px rgba(15, 23, 42, 0.16);
        z-index: 1100;
        max-height: 270px;
        overflow-y: auto;
        display: none;
    }
    .cari-warga-item {
        display: block;
        width: 100%;
        padding: 9px 12px;
        border: none;
        border-bottom: 1px solid #f1f5f9;
        background: #ffffff;
        text-align: left;
        cursor: pointer;
        transition: background-color 0.12s ease;
    }
    .cari-warga-item:last-child {
        border-bottom: none;
    }
    .cari-warga-item:hover {
        background: #f0fdfa;
    }
    .cari-warga-atas {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }
    .cari-warga-nama {
        font-size: 0.85rem;
        font-weight: 700;
        color: #0f172a;
    }
    .cari-warga-badge {
        padding: 1px 7px;
        font-size: 0.7rem;
        font-weight: 600;
        border-radius: 999px;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
    }
    .cari-warga-sub {
        margin-top: 2px;
        font-size: 0.76rem;
        color: #64748b;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }
    .cari-warga-kosong {
        padding: 10px 12px;
        font-size: 0.82rem;
        color: #64748b;
    }

    .surat-form-footer-aksi {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 10px;
        padding-top: 15px;
        margin-top: 15px;
        border-top: 1px solid #e2e8f0;
    }
</style>

<div class="surat-form-wrap">
    <div class="surat-form-header">
        <div>
            <h2 class="surat-form-judul"><?= esc($judul_halaman) ?></h2>
            <p class="surat-form-subjudul">Cari NIK atau nama warga untuk mengisi biodata pemohon secara otomatis</p>
        </div>
        <a href="<?= site_url('admin/surat') ?>" class="btn-surat-sekunder">
            <span>&larr; Kembali ke Arsip Surat</span>
        </a>
    </div>

    <form method="post" action="<?= esc($actionUrl) ?>" autocomplete="off" id="formPelayananSurat">
        <?= csrf_field() ?>
        <input type="hidden" name="id_penduduk" id="inputIdPenduduk" value="<?= esc(old('id_penduduk', $surat['id_penduduk'] ?? '')) ?>">

        <div class="surat-layout-grid">
            <!-- Kolom Kiri: Jenis Surat, Nomor Surat, & Pencarian Pemohon -->
            <div class="surat-kolom-stack">
                <div class="surat-card">
                    <div class="surat-card-header">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        <span>1. Jenis &amp; Penomoran Surat</span>
                    </div>
                    <div class="surat-card-body">
                        <div class="sf-field">
                            <label class="sf-label" for="selectJenisSurat">Pilih Jenis Layanan Surat <span class="sf-wajib">*</span></label>
                            <select name="id_jenis_surat" id="selectJenisSurat" class="form-kontrol sf-input" required>
                                <?php $jenisSelected = (int) old('id_jenis_surat', $jenisAktif['id'] ?? 0); ?>
                                <?php foreach (($daftarJenis ?? []) as $j): ?>
                                    <option value="<?= esc($j['id']) ?>" <?= $jenisSelected === (int) $j['id'] ? 'selected' : '' ?>>
                                        [<?= esc($j['kode_surat']) ?>] <?= esc($j['nama_surat']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="sf-bantuan" id="deskripsiJenisSurat"><?= esc($jenisAktif['deskripsi'] ?? '') ?></div>
                        </div>

                        <div class="sf-baris sf-col-2">
                            <div>
                                <label class="sf-label" for="inputNomorUrut">No. Urut Surat <span class="sf-wajib">*</span></label>
                                <div class="sf-urut-grup">
                                    <input type="number" name="nomor_urut" id="inputNomorUrut" min="1" value="<?= esc(old('nomor_urut', $urutDefaultVal)) ?>" class="form-kontrol sf-input sf-mono" data-no-format style="font-weight: 700;" required autocomplete="off">
                                    <button type="button" id="btnResetUrutSurat" class="btn-reset-urut" title="Kembalikan ke urutan bawaan">
                                        Reset
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="sf-label" for="inputTanggalSurat">Tanggal Surat <span class="sf-wajib">*</span></label>
                                <input type="text" name="tanggal_surat" id="inputTanggalSurat" value="<?= esc(old('tanggal_surat', $tglSuratVal)) ?>" class="form-kontrol sf-input" data-tanggal placeholder="dd/mm/yyyy" maxlength="10" required autocomplete="off">
                            </div>
                        </div>

                        <div class="sf-field">
                            <label class="sf-label" for="inputNomorSurat">Nomor Surat Lengkap <span class="sf-wajib">*</span></label>
                            <input type="text" name="nomor_surat" id="inputNomorSurat" value="<?= esc(old('nomor_surat', $nomorOtomatis['nomor_surat'] ?? '')) ?>" class="form-kontrol sf-input input-kapital sf-mono" data-kapital style="font-weight: 700;" required autocomplete="off">
                            <div class="sf-bantuan">
                                Format: <code>No.Urut/Klasifikasi/<?= esc($kode6AwalVal) ?>/<?= esc($kode4AkhirVal) ?>/Tahun</code>. Mengubah No. Urut, Jenis Surat, atau Tanggal akan memperbarui nomor secara otomatis.
                            </div>
                        </div>

                        <div class="sf-field">
                            <label class="sf-label" for="selectModeTtd">Pejabat Penanda Tangan <span class="sf-wajib">*</span></label>
                            <?php $modeTtdVal = old('mode_ttd', ($isUbah && (int) ($surat['atas_nama'] ?? 0) === 1) ? 'sekdes' : 'kades'); ?>
                            <select name="mode_ttd" id="selectModeTtd" class="form-kontrol sf-input">
                                <option value="kades" <?= $modeTtdVal === 'kades' ? 'selected' : '' ?>>
                                    <?= esc($penandaTangan['kades']['label'] ?? '') ?>
                                </option>
                                <option value="sekdes" <?= $modeTtdVal === 'sekdes' ? 'selected' : '' ?>>
                                    <?= esc($penandaTangan['sekdes']['label'] ?? '') ?>
                                </option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Kotak Pencarian Cepat Warga -->
                <div class="surat-card">
                    <div class="surat-card-header">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <span>2. Cari Penduduk Terdaftar</span>
                    </div>
                    <div class="surat-card-body">
                        <label class="sf-label" for="inputCariWarga">Ketik NIK (16 Digit), Nomor KK, atau Nama Warga</label>
                        <div class="cari-warga-wrap">
                            <input type="text" id="inputCariWarga" class="form-kontrol sf-input" data-no-format placeholder="Minimal 2 huruf atau angka..." autocomplete="off">
                            <div id="hasilCariWarga" class="cari-warga-dropdown"></div>
                        </div>
                        <div class="sf-bantuan">
                            Memilih warga dari daftar akan otomatis mengisi seluruh biodata pemohon di samping.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Biodata Pemohon & Keterangan Khusus -->
            <div class="surat-kolom-stack">
                <div class="surat-card">
                    <div class="surat-card-header">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>3. Biodata Pemohon Surat</span>
                    </div>
                    <div class="surat-card-body">
                        <div class="sf-baris sf-col-2">
                            <div>
                                <label class="sf-label" for="inputNik">NIK Pemohon (16 Digit) <span class="sf-wajib">*</span></label>
                                <input type="text" name="nik" id="inputNik" value="<?= esc(old('nik', $surat['nik'] ?? '')) ?>" class="form-kontrol sf-input sf-mono" data-nik maxlength="16" pattern="\d{16}" inputmode="numeric" required autocomplete="off">
                            </div>
                            <div>
                                <label class="sf-label" for="inputNomorKk">Nomor Kartu Keluarga (16 Digit)</label>
                                <input type="text" name="nomor_kk" id="inputNomorKk" value="<?= esc(old('nomor_kk', $surat['nomor_kk'] ?? '')) ?>" class="form-kontrol sf-input sf-mono" data-kk maxlength="16" inputmode="numeric" autocomplete="off">
                            </div>
                        </div>

                        <div class="sf-baris sf-col-nama">
                            <div>
                                <label class="sf-label" for="inputNamaLengkap">Nama Lengkap Beserta Gelar <span class="sf-wajib">*</span></label>
                                <input type="text" name="nama_lengkap" id="inputNamaLengkap" value="<?= esc(old('nama_lengkap', $surat['nama_lengkap'] ?? '')) ?>" class="form-kontrol sf-input input-nama-gelar" data-nama-gelar required autocomplete="off">
                            </div>
                            <div>
                                <label class="sf-label" for="inputJenisKelamin">Jenis Kelamin</label>
                                <select name="jenis_kelamin" id="inputJenisKelamin" class="form-kontrol sf-input">
                                    <option value="Laki-Laki" <?= $jkVal === 'Laki-Laki' ? 'selected' : '' ?>>Laki-Laki</option>
                                    <option value="Perempuan" <?= $jkVal === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                        </div>

                        <div class="sf-baris sf-col-ttl">
                            <div>
                                <label class="sf-label" for="inputTempatLahir">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" id="inputTempatLahir" value="<?= esc(old('tempat_lahir', $surat['tempat_lahir'] ?? '')) ?>" class="form-kontrol sf-input" autocomplete="off">
                            </div>
                            <div>
                                <label class="sf-label" for="inputTanggalLahir">Tanggal Lahir</label>
                                <input type="text" name="tanggal_lahir" id="inputTanggalLahir" value="<?= esc(old('tanggal_lahir', $tglLahirVal)) ?>" class="form-kontrol sf-input" data-tanggal placeholder="dd/mm/yyyy" maxlength="10" autocomplete="off">
                            </div>
                            <div>
                                <label class="sf-label" for="inputKewarganegaraan">Kewarganegaraan</label>
                                <select name="kewarganegaraan" id="inputKewarganegaraan" class="form-kontrol sf-input">
                                    <option value="WNI" <?= $wnVal === 'WNI' ? 'selected' : '' ?>>WNI</option>
                                    <option value="WNA" <?= $wnVal === 'WNA' ? 'selected' : '' ?>>WNA</option>
                                </select>
                            </div>
                        </div>

                        <div class="sf-baris sf-col-3">
                            <div>
                                <label class="sf-label" for="inputAgama">Agama</label>
                                <select name="agama" id="inputAgama" class="form-kontrol sf-input">
                                    <?php foreach (['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu'] as $ag): ?>
                                        <option value="<?= esc($ag) ?>" <?= $agamaVal === $ag ? 'selected' : '' ?>><?= esc($ag) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="sf-label" for="inputStatusPerkawinan">Status Perkawinan</label>
                                <select name="status_perkawinan" id="inputStatusPerkawinan" class="form-kontrol sf-input">
                                    <?php foreach (['Belum Kawin', 'Kawin Tercatat', 'Kawin Belum Tercatat', 'Cerai Hidup', 'Cerai Mati'] as $kw): ?>
                                        <option value="<?= esc($kw) ?>" <?= $kawinVal === $kw ? 'selected' : '' ?>><?= esc($kw) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="sf-label" for="inputPekerjaan">Jenis Pekerjaan</label>
                                <input type="text" name="jenis_pekerjaan" id="inputPekerjaan" value="<?= esc(old('jenis_pekerjaan', $surat['jenis_pekerjaan'] ?? '')) ?>" class="form-kontrol sf-input" autocomplete="off">
                            </div>
                        </div>

                        <div class="sf-baris sf-col-alamat">
                            <div>
                                <label class="sf-label" for="inputIdDusun">Wilayah Dusun</label>
                                <?php $dusunVal = (string) old('id_dusun', ($terkunciDusun ?? '') ?: ($surat['id_dusun'] ?? '')); ?>
                                <select name="id_dusun" id="inputIdDusun" class="form-kontrol sf-input" <?= ! empty($terkunciDusun) ? 'disabled' : '' ?>>
                                    <option value="">-- Pilih Dusun --</option>
                                    <?php foreach (($daftarDusun ?? []) as $d): ?>
                                        <option value="<?= esc($d['id']) ?>" <?= $dusunVal === (string) $d['id'] ? 'selected' : '' ?>>
                                            <?= esc($d['nama_dusun']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="sf-label" for="inputAlamat">Alamat Domisili Lengkap</label>
                                <input type="text" name="alamat_lengkap" id="inputAlamat" value="<?= esc(old('alamat_lengkap', $surat['alamat_lengkap'] ?? '')) ?>" class="form-kontrol sf-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Khusus Jenis Surat & Keperluan -->
                <div class="surat-card">
                    <div class="surat-card-header">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        <span>4. Keterangan Khusus &amp; Keperluan Surat</span>
                    </div>
                    <div class="surat-card-body">
                        <div id="wadahKolomTambahan" class="sf-baris sf-col-2" style="margin-bottom: 13px;"></div>

                        <div class="sf-field">
                            <label class="sf-label" for="inputKeperluan">Keperluan Penerbitan Surat</label>
                            <input type="text" name="keperluan" id="inputKeperluan" value="<?= esc(old('keperluan', $surat['keperluan'] ?? '')) ?>" class="form-kontrol sf-input" data-no-format placeholder="Contoh: Melengkapi persyaratan administrasi perbankan / pendidikan" autocomplete="off">
                        </div>

                        <div class="surat-form-footer-aksi">
                            <button type="submit" name="aksi_simpan" value="simpan" class="btn-surat-outline-utama">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                <span>Simpan Arsip Saja</span>
                            </button>
                            <button type="submit" name="aksi_simpan" value="simpan_cetak" class="btn-surat-utama">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                <span>Simpan &amp; Cetak Surat</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const petaJenis = <?= json_encode($petaJenisJson, JSON_UNESCAPED_UNICODE) ?>;
    const nilaiTambahanAwal = <?= json_encode(old('tambahan') ?: $dataTambahanTersimpan, JSON_UNESCAPED_UNICODE) ?>;

    const selectJenis    = document.getElementById('selectJenisSurat');
    const deskripsiEl    = document.getElementById('deskripsiJenisSurat');
    const inputUrut      = document.getElementById('inputNomorUrut');
    const inputTanggal   = document.getElementById('inputTanggalSurat');
    const inputNomor     = document.getElementById('inputNomorSurat');
    const btnResetUrut   = document.getElementById('btnResetUrutSurat');
    const wadahTambahan  = document.getElementById('wadahKolomTambahan');

    const urutBawaan      = <?= $urutDefaultVal ?>;
    const digitUrutSurat  = <?= in_array($digitUrutVal, [2, 3, 4], true) ? $digitUrutVal : 3 ?>;
    const kode6AwalSurat  = <?= json_encode($kode6AwalVal) ?>;
    const kode4AkhirSurat = <?= json_encode($kode4AkhirVal) ?>;

    function normalisasiJenisKelamin(val) {
        const v = String(val || '').trim().toUpperCase();
        return (v === 'P' || v === 'PEREMPUAN' || v === 'WANITA') ? 'Perempuan' : 'Laki-Laki';
    }

    function normalisasiAgama(val) {
        const v = String(val || '').trim().toUpperCase();
        const peta = {
            'ISLAM': 'Islam',
            'KRISTEN': 'Kristen',
            'KATOLIK': 'Katolik',
            'HINDU': 'Hindu',
            'BUDDHA': 'Buddha',
            'BUDHA': 'Buddha',
            'KHONGHUCU': 'Khonghucu',
            'KONGHUCU': 'Khonghucu'
        };
        return peta[v] || 'Islam';
    }

    function normalisasiStatusPerkawinan(val) {
        const v = String(val || '').trim().toUpperCase();
        const peta = {
            'BELUM KAWIN': 'Belum Kawin',
            'KAWIN': 'Kawin Tercatat',
            'KAWIN TERCATAT': 'Kawin Tercatat',
            'KAWIN BELUM TERCATAT': 'Kawin Belum Tercatat',
            'CERAI HIDUP': 'Cerai Hidup',
            'CERAI MATI': 'Cerai Mati'
        };
        return peta[v] || 'Belum Kawin';
    }

    function normalisasiKewarganegaraan(val) {
        return String(val || '').trim().toUpperCase() === 'WNA' ? 'WNA' : 'WNI';
    }

    function rakitNomorSuratOtomatis() {
        if (!selectJenis || !inputUrut || !inputNomor) return;

        const info        = petaJenis[parseInt(selectJenis.value, 10)];
        const klasifikasi = (info && info.klasifikasi_nomor) ? info.klasifikasi_nomor : '470';
        const urutAngka   = Math.max(1, parseInt(inputUrut.value, 10) || urutBawaan);
        const urutPad     = String(urutAngka).padStart(digitUrutSurat, '0');

        let tahun = (new Date()).getFullYear();
        if (inputTanggal && /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.test(inputTanggal.value.trim())) {
            const m = inputTanggal.value.trim().match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
            const tParsed = parseInt(m[3], 10);
            if (tParsed >= 2000) tahun = tParsed;
        }

        inputNomor.value = urutPad + '/' + klasifikasi + '/' + kode6AwalSurat + '/' + kode4AkhirSurat + '/' + tahun;
    }

    function renderKolomTambahan(idJenis, perbaruiNomor) {
        const info = petaJenis[idJenis];
        if (!info || !wadahTambahan) return;

        if (deskripsiEl) {
            deskripsiEl.textContent = info.deskripsi || '';
        }

        if (perbaruiNomor) {
            rakitNomorSuratOtomatis();
        }

        wadahTambahan.innerHTML = '';
        const daftarKolom = Array.isArray(info.kolom_tambahan) ? info.kolom_tambahan : [];

        if (daftarKolom.length === 0) {
            wadahTambahan.style.display = 'none';
            return;
        }

        wadahTambahan.style.display = 'grid';
        daftarKolom.forEach(function (kol) {
            const colDiv = document.createElement('div');

            const label = document.createElement('label');
            label.className = 'sf-label';
            label.innerHTML = escapeHtml(kol.label) + (kol.required ? ' <span class="sf-wajib">*</span>' : '');

            const input = document.createElement('input');
            input.type = 'text';
            input.name = 'tambahan[' + kol.name + ']';
            input.className = 'form-kontrol sf-input';
            input.setAttribute('data-no-format', '');
            input.placeholder = kol.placeholder || '';
            input.autocomplete = 'off';
            if (kol.required) {
                input.required = true;
            }
            if (nilaiTambahanAwal && typeof nilaiTambahanAwal[kol.name] !== 'undefined') {
                input.value = nilaiTambahanAwal[kol.name];
            }

            colDiv.appendChild(label);
            colDiv.appendChild(input);
            wadahTambahan.appendChild(colDiv);
        });
    }

    if (selectJenis && selectJenis.value) {
        selectJenis.addEventListener('change', function () {
            renderKolomTambahan(parseInt(this.value, 10), true);
        });
        renderKolomTambahan(parseInt(selectJenis.value, 10), false);
    }

    if (inputUrut) {
        inputUrut.addEventListener('input', rakitNomorSuratOtomatis);
    }
    if (inputTanggal) {
        inputTanggal.addEventListener('change', rakitNomorSuratOtomatis);
        inputTanggal.addEventListener('blur', rakitNomorSuratOtomatis);
        inputTanggal.addEventListener('input', function () {
            if (this.value.trim().length === 10) {
                rakitNomorSuratOtomatis();
            }
        });
    }
    if (btnResetUrut && inputUrut) {
        btnResetUrut.addEventListener('click', function () {
            inputUrut.value = urutBawaan;
            rakitNomorSuratOtomatis();
        });
    }
    if (inputNomor && inputUrut) {
        inputNomor.addEventListener('input', function () {
            const cocok = this.value.match(/^(\d+)\//);
            if (cocok && parseInt(cocok[1], 10) > 0) {
                inputUrut.value = parseInt(cocok[1], 10);
            }
        });
    }

    // Batasi NIK & KK hanya angka 16 digit
    ['inputNik', 'inputNomorKk'].forEach(function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 16);
        });
    });

    // Pencarian AJAX penduduk terdaftar
    const inputCari = document.getElementById('inputCariWarga');
    const boxHasil = document.getElementById('hasilCariWarga');
    let timerCari = null;

    if (inputCari && boxHasil) {
        inputCari.addEventListener('input', function () {
            clearTimeout(timerCari);
            const q = this.value.trim();
            if (q.length < 2) {
                boxHasil.style.display = 'none';
                boxHasil.innerHTML = '';
                return;
            }

            timerCari = setTimeout(function () {
                fetch('<?= site_url('admin/surat/cari-warga') ?>?q=' + encodeURIComponent(q), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    const list = Array.isArray(data.hasil) ? data.hasil : [];
                    boxHasil.innerHTML = '';

                    if (list.length === 0) {
                        const kosong = document.createElement('div');
                        kosong.className = 'cari-warga-kosong';
                        kosong.textContent = 'Data penduduk tidak ditemukan.';
                        boxHasil.appendChild(kosong);
                        boxHasil.style.display = 'block';
                        return;
                    }

                    list.forEach(function (w) {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = 'cari-warga-item';
                        item.innerHTML =
                            '<div class="cari-warga-atas">' +
                                '<span class="cari-warga-nama">' + escapeHtml(w.nama_lengkap) + '</span>' +
                                '<span class="cari-warga-badge">' + escapeHtml(w.status_dasar) + '</span>' +
                            '</div>' +
                            '<div class="cari-warga-sub">NIK: ' + escapeHtml(w.nik) + ' &bull; Dusun: ' + escapeHtml(w.nama_dusun || '-') + '</div>';

                        item.addEventListener('click', function () {
                            const setVal = function (id, val) {
                                const el = document.getElementById(id);
                                if (el) el.value = val;
                            };

                            setVal('inputIdPenduduk', w.id || '');
                            setVal('inputNik', w.nik || '');
                            setVal('inputNomorKk', w.nomor_kk || '');
                            setVal('inputNamaLengkap', w.nama_lengkap || '');
                            setVal('inputJenisKelamin', normalisasiJenisKelamin(w.jenis_kelamin));
                            setVal('inputTempatLahir', w.tempat_lahir || '');
                            setVal('inputTanggalLahir', w.tanggal_lahir || '');
                            setVal('inputKewarganegaraan', normalisasiKewarganegaraan(w.kewarganegaraan));
                            setVal('inputAgama', normalisasiAgama(w.agama));
                            setVal('inputStatusPerkawinan', normalisasiStatusPerkawinan(w.status_perkawinan));
                            setVal('inputPekerjaan', w.jenis_pekerjaan || '');

                            const selDusun = document.getElementById('inputIdDusun');
                            if (selDusun && !selDusun.disabled && w.id_dusun) {
                                selDusun.value = String(w.id_dusun);
                            }
                            setVal('inputAlamat', w.alamat_sekarang || w.nama_dusun || '');

                            boxHasil.style.display = 'none';
                            inputCari.value = w.nik + ' - ' + w.nama_lengkap;
                        });

                        boxHasil.appendChild(item);
                    });

                    boxHasil.style.display = 'block';
                })
                .catch(function () {
                    boxHasil.style.display = 'none';
                });
            }, 280);
        });

        document.addEventListener('click', function (e) {
            if (!boxHasil.contains(e.target) && e.target !== inputCari) {
                boxHasil.style.display = 'none';
            }
        });
    }

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }
});
</script>
<?= $this->endSection() ?>
