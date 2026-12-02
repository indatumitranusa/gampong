<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$jenisLama        = strtoupper((string) old('jenis_mutasi', 'LAHIR'));
$tglMutasiLama    = (string) old('tanggal_mutasi', date('d/m/Y'));
$dusunTerpilih    = ! empty($terkunciDusun) ? (int) $terkunciDusun : (int) old('id_dusun', 0);
$refJenisKelamin  = $referensi['jenis_kelamin'] ?? ['Laki-Laki', 'Perempuan'];
$refGolDarah      = $referensi['golongan_darah'] ?? ['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Tidak Tahu'];
$refAgama         = $referensi['agama'] ?? ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu', 'Kepercayaan Terhadap Tuhan YME'];
$refPendidikan    = $referensi['pendidikan_kk'] ?? ['Tidak/Belum Sekolah', 'Belum Tamat SD/Sederajat', 'Tamat SD/Sederajat', 'SLTP/Sederajat', 'SLTA/Sederajat', 'Diploma I/II', 'Akademi/Diploma III/S. Muda', 'Diploma IV/Strata I', 'Strata II', 'Strata III'];
$refPekerjaan     = $referensi['pekerjaan'] ?? ['Belum/Tidak Bekerja', 'Mengurus Rumah Tangga', 'Pelajar/Mahasiswa', 'Pensiunan', 'Pegawai Negeri Sipil', 'Tentara Nasional Indonesia', 'Kepolisian RI', 'Perdagangan', 'Petani/Pekebun', 'Peternak', 'Nelayan/Perikanan', 'Karyawan Swasta', 'Buruh Harian Lepas', 'Wiraswasta'];
$refPerkawinan    = $referensi['status_perkawinan'] ?? ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'];
$refHubungan      = $referensi['status_hubungan'] ?? ['Kepala Keluarga', 'Suami', 'Istri', 'Anak', 'Menantu', 'Cucu', 'Orang Tua', 'Mertua', 'Famili Lain', 'Pembantu', 'Lainnya'];
?>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Catat Peristiwa Mutasi Penduduk</div>
            <div class="kartu-sub">Pencatatan peristiwa kependudukan yang otomatis memperbarui Buku Induk Penduduk dan Kartu Keluarga</div>
        </div>
        <div class="grup-tombol">
            <a href="<?= site_url('admin/kependudukan/mutasi') ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="panah-kiri" class="ikon-kecil"></span>
                <span>Kembali ke Buku Mutasi</span>
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')) : ?>
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 14px; border-radius: var(--radius-sedang); margin-bottom: 16px; font-size: 13.5px;">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= site_url('admin/kependudukan/mutasi/simpan') ?>" id="formMutasiPenduduk" autocomplete="off">
        <?= csrf_field() ?>

        <!-- Bagian I: Jenis & Detail Administrasi Peristiwa Mutasi -->
        <div style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); padding: 16px; margin-bottom: 18px;">
            <div style="font-weight: 700; font-size: 14px; color: var(--warna-teks); margin-bottom: 12px;">
                I. Jenis &amp; Keterangan Peristiwa Mutasi
            </div>

            <div class="grid-3" style="margin-bottom: 12px;">
                <div>
                    <label class="form-label" for="selectJenisMutasi">Jenis Peristiwa Mutasi <span style="color: #dc2626;">*</span></label>
                    <select name="jenis_mutasi" id="selectJenisMutasi" class="form-kontrol" required>
                        <option value="LAHIR" <?= $jenisLama === 'LAHIR' ? 'selected' : '' ?>>Kelahiran Baru (Mutasi Masuk)</option>
                        <option value="DATANG" <?= $jenisLama === 'DATANG' ? 'selected' : '' ?>>Penduduk Datang / Pindah Masuk (Mutasi Masuk)</option>
                        <option value="PINDAH" <?= $jenisLama === 'PINDAH' ? 'selected' : '' ?>>Penduduk Pindah Keluar (Mutasi Keluar)</option>
                        <option value="MATI" <?= $jenisLama === 'MATI' ? 'selected' : '' ?>>Kematian / Meninggal Dunia (Mutasi Keluar)</option>
                        <option value="HILANG" <?= $jenisLama === 'HILANG' ? 'selected' : '' ?>>Penduduk Hilang (Mutasi Keluar)</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="inputTanggalMutasi">Tanggal Peristiwa (dd/mm/yyyy) <span style="color: #dc2626;">*</span></label>
                    <input
                        type="text"
                        id="inputTanggalMutasi"
                        name="tanggal_mutasi"
                        class="form-kontrol input-bebas format-tanggal"
                        autocomplete="off"
                        maxlength="10"
                        placeholder="dd/mm/yyyy"
                        value="<?= esc($tglMutasiLama) ?>"
                        required
                    >
                </div>

                <div>
                    <label class="form-label" for="inputNomorSurat" id="labelNomorSurat">Nomor Akta Kelahiran / Surat Keterangan</label>
                    <input
                        type="text"
                        id="inputNomorSurat"
                        name="nomor_surat"
                        class="form-kontrol input-bebas"
                        autocomplete="off"
                        placeholder="Contoh: 1103-LU-03122026-0001"
                        value="<?= esc((string) old('nomor_surat', '')) ?>"
                    >
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <label class="form-label" for="inputDaerahAsalTujuan" id="labelDaerahAsalTujuan">Tempat Kelahiran / Fasilitas Kesehatan</label>
                    <input
                        type="text"
                        id="inputDaerahAsalTujuan"
                        name="daerah_asal_tujuan"
                        class="form-kontrol input-bebas format-title-case"
                        autocomplete="off"
                        placeholder="Contoh: Puskesmas Idi Tunong / Rumah Sakit"
                        value="<?= esc((string) old('daerah_asal_tujuan', '')) ?>"
                    >
                </div>

                <div>
                    <label class="form-label" for="inputAlasanKeterangan">Alasan / Catatan Keterangan Tambahan</label>
                    <input
                        type="text"
                        id="inputAlasanKeterangan"
                        name="alasan_keterangan"
                        class="form-kontrol input-bebas"
                        autocomplete="off"
                        placeholder="Keterangan tambahan peristiwa mutasi (opsional)"
                        value="<?= esc((string) old('alasan_keterangan', '')) ?>"
                    >
                </div>
            </div>
        </div>

        <!-- Bagian II-A: Blok Pencarian Penduduk Terdaftar (Untuk PINDAH / MATI / HILANG) -->
        <div id="blokMutasiKeluar" style="display: none; background: #fffbeb; border: 1px solid #fde68a; border-radius: var(--radius-sedang); padding: 16px; margin-bottom: 18px;">
            <div style="font-weight: 700; font-size: 14px; color: #92400e; margin-bottom: 6px;">
                II. Pilih Penduduk Aktif yang Mengalami Peristiwa Mutasi
            </div>
            <div style="font-size: 12.5px; color: #78350f; margin-bottom: 12px;">
                Ketik minimal 2 karakter NIK, Nomor KK, atau Nama Lengkap penduduk aktif untuk memilih data warga.
            </div>

            <div style="position: relative; margin-bottom: 12px;">
                <label class="form-label" for="inputCariWargaKeluar">Cari Penduduk Aktif (NIK / Nomor KK / Nama)</label>
                <input
                    type="text"
                    id="inputCariWargaKeluar"
                    class="form-kontrol input-bebas"
                    autocomplete="off"
                    placeholder="Ketik NIK 16 digit atau nama penduduk..."
                >
                <div
                    id="hasilCariWargaKeluar"
                    style="display: none; position: absolute; left: 0; right: 0; top: 100%; z-index: 30; background: #ffffff; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12); max-height: 260px; overflow-y: auto;"
                ></div>
            </div>

            <input type="hidden" name="nik_terdaftar" id="inputNikTerdaftar" value="<?= esc((string) old('nik_terdaftar', '')) ?>">

            <div
                id="kartuWargaTerpilih"
                style="<?= old('nik_terdaftar') ? '' : 'display: none;' ?> background: #ffffff; border: 1px solid #fcd34d; border-radius: var(--radius-sedang); padding: 12px 14px;"
            >
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; flex-wrap: wrap;">
                    <div>
                        <div style="font-size: 11.5px; color: var(--warna-redup);">Penduduk Terpilih:</div>
                        <div id="teksWargaTerpilihNama" style="font-weight: 700; font-size: 14.5px; color: var(--warna-teks);">
                            <?= old('nik_terdaftar') ? 'NIK: ' . esc((string) old('nik_terdaftar')) : '-' ?>
                        </div>
                        <div id="teksWargaTerpilihDetail" style="font-size: 12.5px; color: var(--warna-teks-sekunder); margin-top: 2px;"></div>
                    </div>
                    <button type="button" id="btnBatalPilihWarga" class="tombol tombol-garis tombol-kecil">
                        Ganti Penduduk
                    </button>
                </div>
            </div>
        </div>

        <!-- Bagian II-B: Blok Input Biodata Penduduk Baru (Untuk LAHIR / DATANG) -->
        <div id="blokMutasiMasuk" style="background: #ffffff; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); padding: 16px; margin-bottom: 18px;">
            <div style="font-weight: 700; font-size: 14px; color: var(--warna-teks); margin-bottom: 4px;" id="judulBlokMutasiMasuk">
                II. Biodata Penduduk Baru (Kelahiran / Kedatangan)
            </div>
            <div style="font-size: 12.5px; color: var(--warna-redup); margin-bottom: 14px;">
                Data yang diisi di bawah ini akan langsung didaftarkan ke Buku Induk Penduduk dan disinkronkan ke Kartu Keluarga.
            </div>

            <div class="grid-3" style="margin-bottom: 12px;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label" for="inputNikBaru">NIK (16 Digit) <span style="color: #dc2626;">*</span></label>
                        <span id="statusCekNikBaru" style="font-size: 11px; font-weight: 600;"></span>
                    </div>
                    <input
                        type="text"
                        id="inputNikBaru"
                        name="nik_baru"
                        class="form-kontrol input-bebas hanya-angka"
                        autocomplete="off"
                        maxlength="16"
                        inputmode="numeric"
                        placeholder="16 digit angka NIK"
                        value="<?= esc((string) old('nik_baru', '')) ?>"
                    >
                </div>

                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label" for="inputNomorKkBaru">Nomor Kartu Keluarga (16 Digit) <span style="color: #dc2626;">*</span></label>
                        <span id="statusCekKkBaru" style="font-size: 11px; font-weight: 600;"></span>
                    </div>
                    <input
                        type="text"
                        id="inputNomorKkBaru"
                        name="nomor_kk_baru"
                        class="form-kontrol input-bebas hanya-angka"
                        autocomplete="off"
                        maxlength="16"
                        inputmode="numeric"
                        placeholder="16 digit angka Nomor KK"
                        value="<?= esc((string) old('nomor_kk_baru', '')) ?>"
                    >
                </div>

                <div>
                    <label class="form-label" for="inputNamaLengkapBaru">Nama Lengkap (Sesuai Akta/KTP) <span style="color: #dc2626;">*</span></label>
                    <input
                        type="text"
                        id="inputNamaLengkapBaru"
                        name="nama_lengkap"
                        class="form-kontrol input-bebas format-nama-gelar"
                        autocomplete="off"
                        placeholder="Nama lengkap dengan huruf kapital awal kata"
                        value="<?= esc((string) old('nama_lengkap', '')) ?>"
                    >
                </div>
            </div>

            <!-- Panel Info Anggota KK Jika Nomor KK Sudah Terdaftar -->
            <div
                id="panelInfoKkDitemukan"
                style="display: none; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: var(--radius-sedang); padding: 10px 14px; margin-bottom: 12px; font-size: 12.5px;"
            >
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <div id="teksInfoKkDitemukan" style="color: #166534;"></div>
                    <button type="button" id="btnIsiOtomatisDariKk" class="tombol tombol-garis tombol-kecil" style="font-size: 12px;">
                        Gunakan Dusun, Alamat &amp; Nama Orang Tua dari KK Ini
                    </button>
                </div>
            </div>

            <div class="grid-4" style="margin-bottom: 12px;">
                <div>
                    <label class="form-label" for="selectJenisKelaminBaru">Jenis Kelamin <span style="color: #dc2626;">*</span></label>
                    <select name="jenis_kelamin" id="selectJenisKelaminBaru" class="form-kontrol">
                        <?php foreach ($refJenisKelamin as $jk) : ?>
                            <option value="<?= esc($jk) ?>" <?= old('jenis_kelamin') === $jk ? 'selected' : '' ?>>
                                <?= esc($jk) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="inputTempatLahirBaru">Tempat Lahir <span style="color: #dc2626;">*</span></label>
                    <input
                        type="text"
                        id="inputTempatLahirBaru"
                        name="tempat_lahir"
                        class="form-kontrol input-bebas format-title-case"
                        autocomplete="off"
                        placeholder="Kabupaten / Kota lahir"
                        value="<?= esc((string) old('tempat_lahir', '')) ?>"
                    >
                </div>

                <div>
                    <label class="form-label" for="inputTanggalLahirBaru">Tanggal Lahir (dd/mm/yyyy) <span style="color: #dc2626;">*</span></label>
                    <input
                        type="text"
                        id="inputTanggalLahirBaru"
                        name="tanggal_lahir"
                        class="form-kontrol input-bebas format-tanggal"
                        autocomplete="off"
                        maxlength="10"
                        placeholder="dd/mm/yyyy"
                        value="<?= esc((string) old('tanggal_lahir', '')) ?>"
                    >
                </div>

                <div>
                    <label class="form-label" for="selectGolDarahBaru">Golongan Darah</label>
                    <select name="golongan_darah" id="selectGolDarahBaru" class="form-kontrol">
                        <?php foreach ($refGolDarah as $gd) : ?>
                            <option value="<?= esc($gd) ?>" <?= old('golongan_darah', 'Tidak Tahu') === $gd ? 'selected' : '' ?>>
                                <?= esc($gd) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid-4" style="margin-bottom: 12px;">
                <div>
                    <label class="form-label" for="selectAgamaBaru">Agama</label>
                    <select name="agama" id="selectAgamaBaru" class="form-kontrol">
                        <?php foreach ($refAgama as $ag) : ?>
                            <option value="<?= esc($ag) ?>" <?= old('agama', 'Islam') === $ag ? 'selected' : '' ?>>
                                <?= esc($ag) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="selectHubunganBaru">Hubungan Dalam Keluarga <span style="color: #dc2626;">*</span></label>
                    <select name="status_hubungan_keluarga" id="selectHubunganBaru" class="form-kontrol">
                        <?php foreach ($refHubungan as $hb) : ?>
                            <option value="<?= esc($hb) ?>" <?= old('status_hubungan_keluarga', 'Anak') === $hb ? 'selected' : '' ?>>
                                <?= esc($hb) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="selectPerkawinanBaru">Status Perkawinan</label>
                    <select name="status_perkawinan" id="selectPerkawinanBaru" class="form-kontrol">
                        <?php foreach ($refPerkawinan as $pk) : ?>
                            <option value="<?= esc($pk) ?>" <?= old('status_perkawinan', 'Belum Kawin') === $pk ? 'selected' : '' ?>>
                                <?= esc($pk) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="selectPendidikanBaru">Pendidikan Dalam KK</label>
                    <select name="pendidikan_kk" id="selectPendidikanBaru" class="form-kontrol">
                        <?php foreach ($refPendidikan as $pd) : ?>
                            <option value="<?= esc($pd) ?>" <?= old('pendidikan_kk', 'Tidak/Belum Sekolah') === $pd ? 'selected' : '' ?>>
                                <?= esc($pd) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid-3" style="margin-bottom: 12px;">
                <div>
                    <label class="form-label" for="selectPekerjaanBaru">Jenis Pekerjaan</label>
                    <select name="jenis_pekerjaan" id="selectPekerjaanBaru" class="form-kontrol">
                        <?php foreach ($refPekerjaan as $pkj) : ?>
                            <option value="<?= esc($pkj) ?>" <?= old('jenis_pekerjaan', 'Belum/Tidak Bekerja') === $pkj ? 'selected' : '' ?>>
                                <?= esc($pkj) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="inputNamaAyahBaru">Nama Ayah Kandung <span style="color: #dc2626;">*</span></label>
                    <input
                        type="text"
                        id="inputNamaAyahBaru"
                        name="nama_ayah"
                        class="form-kontrol input-bebas format-nama-gelar"
                        autocomplete="off"
                        placeholder="Nama lengkap ayah kandung"
                        value="<?= esc((string) old('nama_ayah', '')) ?>"
                    >
                </div>

                <div>
                    <label class="form-label" for="inputNamaIbuBaru">Nama Ibu Kandung <span style="color: #dc2626;">*</span></label>
                    <input
                        type="text"
                        id="inputNamaIbuBaru"
                        name="nama_ibu"
                        class="form-kontrol input-bebas format-nama-gelar"
                        autocomplete="off"
                        placeholder="Nama lengkap ibu kandung"
                        value="<?= esc((string) old('nama_ibu', '')) ?>"
                    >
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <label class="form-label" for="selectDusunBaru">Wilayah Dusun Domisili <span style="color: #dc2626;">*</span></label>
                    <?php if (! empty($terkunciDusun)) : ?>
                        <input type="hidden" name="id_dusun" value="<?= (int) $terkunciDusun ?>">
                    <?php endif; ?>
                    <select name="id_dusun" id="selectDusunBaru" class="form-kontrol" <?= ! empty($terkunciDusun) ? 'disabled' : '' ?>>
                        <option value="">-- Pilih Wilayah Dusun --</option>
                        <?php foreach ($daftarDusun as $dusun) : ?>
                            <option value="<?= $dusun['id'] ?>" <?= $dusunTerpilih === (int) $dusun['id'] ? 'selected' : '' ?>>
                                <?= esc($dusun['nama_dusun']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="inputAlamatBaru">Alamat Lengkap Domisili</label>
                    <input
                        type="text"
                        id="inputAlamatBaru"
                        name="alamat_sekarang"
                        class="form-kontrol input-bebas format-title-case"
                        autocomplete="off"
                        placeholder="Contoh: Dusun Cot Mee / Lorong Masjid"
                        value="<?= esc((string) old('alamat_sekarang', '')) ?>"
                    >
                </div>
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 10px; border-top: 1px solid var(--warna-batas);">
            <a href="<?= site_url('admin/kependudukan/mutasi') ?>" class="tombol tombol-garis">Batal</a>
            <button type="submit" class="tombol tombol-utama">
                <span data-ikon="centang" class="ikon-kecil"></span>
                <span>Simpan Peristiwa Mutasi</span>
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectJenis       = document.getElementById('selectJenisMutasi');
    const blokKeluar        = document.getElementById('blokMutasiKeluar');
    const blokMasuk         = document.getElementById('blokMutasiMasuk');
    const labelNoSurat      = document.getElementById('labelNomorSurat');
    const labelDaerah       = document.getElementById('labelDaerahAsalTujuan');
    const inputDaerah       = document.getElementById('inputDaerahAsalTujuan');
    const judulBlokMasuk    = document.getElementById('judulBlokMutasiMasuk');
    const inputTglMutasi    = document.getElementById('inputTanggalMutasi');
    const inputTglLahir     = document.getElementById('inputTanggalLahirBaru');

    function sesuaikanTampilanJenisMutasi() {
        const jenis = selectJenis.value;
        const adalahKeluar = ['PINDAH', 'MATI', 'HILANG'].includes(jenis);

        blokKeluar.style.display = adalahKeluar ? 'block' : 'none';
        blokMasuk.style.display  = adalahKeluar ? 'none' : 'block';

        if (jenis === 'LAHIR') {
            labelNoSurat.textContent   = 'Nomor Akta Kelahiran / Surat Keterangan Lahir';
            labelDaerah.textContent    = 'Tempat Kelahiran / Fasilitas Kesehatan';
            inputDaerah.placeholder    = 'Contoh: Puskesmas / Rumah Bersalin / Rumah';
            judulBlokMasuk.textContent = 'II. Biodata Bayi / Kelahiran Baru';
            if (inputTglLahir && inputTglLahir.value.trim() === '' && inputTglMutasi.value.trim() !== '') {
                inputTglLahir.value = inputTglMutasi.value.trim();
            }
        } else if (jenis === 'DATANG') {
            labelNoSurat.textContent   = 'Nomor Surat Keterangan Pindah Datang (SKPWNI)';
            labelDaerah.textContent    = 'Daerah Asal Kedatangan (Desa/Kecamatan/Kabupaten)';
            inputDaerah.placeholder    = 'Contoh: Desa Seuneubok, Kec. Idi Rayeuk';
            judulBlokMasuk.textContent = 'II. Biodata Penduduk Pindah Masuk (Datang)';
        } else if (jenis === 'PINDAH') {
            labelNoSurat.textContent = 'Nomor Surat Keterangan Pindah (SKPWNI)';
            labelDaerah.textContent  = 'Daerah Tujuan Pindah (Desa/Kecamatan/Kabupaten)';
            inputDaerah.placeholder  = 'Contoh: Gampong Jawa, Kec. Idi Rayeuk';
        } else if (jenis === 'MATI') {
            labelNoSurat.textContent = 'Nomor Akta Kematian / Surat Keterangan Meninggal';
            labelDaerah.textContent  = 'Tempat Meninggal Dunia';
            inputDaerah.placeholder  = 'Contoh: Rumah Kediaman / RSUD Dr. Zubir Mahmud';
        } else {
            labelNoSurat.textContent = 'Nomor Surat Keterangan / Laporan Kepolisian';
            labelDaerah.textContent  = 'Lokasi Terakhir Diketahui';
            inputDaerah.placeholder  = 'Keterangan lokasi terakhir';
        }
    }

    selectJenis.addEventListener('change', sesuaikanTampilanJenisMutasi);
    sesuaikanTampilanJenisMutasi();

    // Format otomatis tanggal dd/mm/yyyy
    document.querySelectorAll('.format-tanggal').forEach(function (el) {
        el.addEventListener('input', function () {
            let v = this.value.replace(/\D/g, '').slice(0, 8);
            if (v.length >= 5) {
                this.value = v.slice(0, 2) + '/' + v.slice(2, 4) + '/' + v.slice(4);
            } else if (v.length >= 3) {
                this.value = v.slice(0, 2) + '/' + v.slice(2);
            } else {
                this.value = v;
            }
        });
    });

    // Hanya angka 16 digit untuk NIK dan Nomor KK
    document.querySelectorAll('.hanya-angka').forEach(function (el) {
        el.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 16);
        });
    });

    // Title Case dengan dukungan gelar akademik & kehormatan
    function ubahKeNamaGelar(teks) {
        const petaGelar = {
            'dr.': 'Dr.', 'drs.': 'Drs.', 'dra.': 'Dra.', 'prof.': 'Prof.', 'ir.': 'Ir.',
            'h.': 'H.', 'hj.': 'Hj.', 'tgk.': 'Tgk.', 't.': 'T.', 'cut': 'Cut',
            's.pd.': 'S.Pd.', 's.pd': 'S.Pd.', 's.kom.': 'S.Kom.', 's.kom': 'S.Kom.',
            's.e.': 'S.E.', 's.e': 'S.E.', 's.h.': 'S.H.', 's.h': 'S.H.',
            's.ag.': 'S.Ag.', 's.ag': 'S.Ag.', 's.sos.': 'S.Sos.', 's.sos': 'S.Sos.',
            's.kep.': 'S.Kep.', 's.kep': 'S.Kep.', 's.t.': 'S.T.', 's.t': 'S.T.',
            'm.pd.': 'M.Pd.', 'm.pd': 'M.Pd.', 'm.si.': 'M.Si.', 'm.si': 'M.Si.',
            'm.m.': 'M.M.', 'm.m': 'M.M.', 'm.kes.': 'M.Kes.', 'm.kes': 'M.Kes.',
            'a.md.': 'A.Md.', 'a.md': 'A.Md.', 'a.md.keb.': 'A.Md.Keb.', 'a.md.kep.': 'A.Md.Kep.'
        };

        return teks.trim().replace(/\s+/g, ' ').split(' ').map(function (kata) {
            const rendah = kata.toLowerCase();
            if (petaGelar[rendah]) return petaGelar[rendah];
            if (kata.includes('.')) {
                return kata.split('.').map(function (seg) {
                    return seg ? seg.charAt(0).toUpperCase() + seg.slice(1).toLowerCase() : '';
                }).join('.');
            }
            return kata.charAt(0).toUpperCase() + kata.slice(1).toLowerCase();
        }).join(' ');
    }

    document.querySelectorAll('.format-nama-gelar').forEach(function (el) {
        el.addEventListener('blur', function () {
            if (this.value.trim() !== '') {
                this.value = ubahKeNamaGelar(this.value);
            }
        });
    });

    document.querySelectorAll('.format-title-case').forEach(function (el) {
        el.addEventListener('blur', function () {
            if (this.value.trim() !== '') {
                this.value = this.value.trim().replace(/\s+/g, ' ').split(' ').map(function (w) {
                    return w.charAt(0).toUpperCase() + w.slice(1).toLowerCase();
                }).join(' ');
            }
        });
    });

    // Pencarian AJAX penduduk aktif untuk Mutasi Keluar (PINDAH / MATI / HILANG)
    const inputCariKeluar   = document.getElementById('inputCariWargaKeluar');
    const hasilCariKeluar   = document.getElementById('hasilCariWargaKeluar');
    const inputNikTerdaftar = document.getElementById('inputNikTerdaftar');
    const kartuTerpilih     = document.getElementById('kartuWargaTerpilih');
    const teksNamaTerpilih  = document.getElementById('teksWargaTerpilihNama');
    const teksDetTerpilih   = document.getElementById('teksWargaTerpilihDetail');
    const btnBatalPilih     = document.getElementById('btnBatalPilihWarga');
    const urlCariWarga      = '<?= site_url('admin/kependudukan/mutasi/cari-warga') ?>';
    let timerCariKeluar     = null;

    if (inputCariKeluar) {
        inputCariKeluar.addEventListener('input', function () {
            clearTimeout(timerCariKeluar);
            const q = this.value.trim();
            if (q.length < 2) {
                hasilCariKeluar.style.display = 'none';
                hasilCariKeluar.innerHTML = '';
                return;
            }

            timerCariKeluar = setTimeout(function () {
                fetch(urlCariWarga + '?q=' + encodeURIComponent(q), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    const daftar = data.hasil || [];
                    if (daftar.length === 0) {
                        hasilCariKeluar.innerHTML = '<div style="padding: 10px 12px; font-size: 12.5px; color: var(--warna-redup);">Tidak ditemukan penduduk aktif yang sesuai.</div>';
                        hasilCariKeluar.style.display = 'block';
                        return;
                    }

                    hasilCariKeluar.innerHTML = '';
                    daftar.forEach(function (w) {
                        const item = document.createElement('div');
                        item.style.cssText = 'padding: 9px 12px; border-bottom: 1px solid var(--warna-batas); cursor: pointer; font-size: 13px;';
                        item.innerHTML = '<div style="font-weight: 700;">' + w.nama_lengkap + ' <span style="font-weight: 400; color: var(--warna-redup);">(' + w.nik + ')</span></div>'
                            + '<div style="font-size: 11.5px; color: var(--warna-teks-sekunder);">KK: ' + w.nomor_kk + ' &bull; Dusun: ' + (w.nama_dusun || '-') + '</div>';

                        item.addEventListener('mouseenter', function () { this.style.background = '#f8fafc'; });
                        item.addEventListener('mouseleave', function () { this.style.background = '#ffffff'; });
                        item.addEventListener('click', function () {
                            inputNikTerdaftar.value = w.nik;
                            teksNamaTerpilih.textContent = w.nama_lengkap + ' (NIK: ' + w.nik + ')';
                            teksDetTerpilih.textContent  = 'No. KK: ' + w.nomor_kk + ' | Jenis Kelamin: ' + w.jenis_kelamin + ' | Dusun: ' + (w.nama_dusun || '-');
                            kartuTerpilih.style.display  = 'block';
                            hasilCariKeluar.style.display = 'none';
                            inputCariKeluar.value = '';
                        });

                        hasilCariKeluar.appendChild(item);
                    });
                    hasilCariKeluar.style.display = 'block';
                });
            }, 250);
        });
    }

    if (btnBatalPilih) {
        btnBatalPilih.addEventListener('click', function () {
            inputNikTerdaftar.value     = '';
            kartuTerpilih.style.display = 'none';
            inputCariKeluar.focus();
        });
    }

    // Pengecekan otomatis NIK duplikat dan lookup Nomor KK saat input Mutasi Masuk
    const inputNikBaru      = document.getElementById('inputNikBaru');
    const statusNikBaru     = document.getElementById('statusCekNikBaru');
    const inputKkBaru       = document.getElementById('inputNomorKkBaru');
    const statusKkBaru      = document.getElementById('statusCekKkBaru');
    const panelInfoKk       = document.getElementById('panelInfoKkDitemukan');
    const teksInfoKk        = document.getElementById('teksInfoKkDitemukan');
    const btnIsiDariKk      = document.getElementById('btnIsiOtomatisDariKk');
    let dataAnggotaKkCache  = [];

    if (inputNikBaru) {
        inputNikBaru.addEventListener('input', function () {
            const nik = this.value.trim();
            if (nik.length < 16) {
                statusNikBaru.textContent = nik.length > 0 ? nik.length + '/16 digit' : '';
                statusNikBaru.style.color = 'var(--warna-redup)';
                return;
            }
            statusNikBaru.textContent = 'Memeriksa NIK...';
            fetch(urlCariWarga + '?q=' + encodeURIComponent(nik), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                const cocok = (data.hasil || []).find(function (w) { return w.nik === nik; });
                if (cocok) {
                    statusNikBaru.textContent = 'NIK sudah terdaftar (' + cocok.nama_lengkap + ')';
                    statusNikBaru.style.color = '#dc2626';
                } else {
                    statusNikBaru.textContent = 'NIK tersedia';
                    statusNikBaru.style.color = '#16a34a';
                }
            });
        });
    }

    if (inputKkBaru) {
        inputKkBaru.addEventListener('input', function () {
            const noKk = this.value.trim();
            if (noKk.length < 16) {
                statusKkBaru.textContent  = noKk.length > 0 ? noKk.length + '/16 digit' : '';
                statusKkBaru.style.color  = 'var(--warna-redup)';
                panelInfoKk.style.display = 'none';
                dataAnggotaKkCache        = [];
                return;
            }

            statusKkBaru.textContent = 'Mencari KK...';
            fetch(urlCariWarga + '?q=' + encodeURIComponent(noKk), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                dataAnggotaKkCache = (data.hasil || []).filter(function (w) { return w.nomor_kk === noKk; });
                if (dataAnggotaKkCache.length > 0) {
                    const daftarNama = dataAnggotaKkCache.map(function (a) { return a.nama_lengkap; }).join(', ');
                    statusKkBaru.textContent  = 'KK Terdaftar (' + dataAnggotaKkCache.length + ' anggota)';
                    statusKkBaru.style.color  = '#16a34a';
                    teksInfoKk.innerHTML      = '<strong>Nomor KK Ditemukan:</strong> Anggota aktif saat ini adalah ' + daftarNama + '.';
                    panelInfoKk.style.display = 'block';
                } else {
                    statusKkBaru.textContent  = 'Nomor KK Baru';
                    statusKkBaru.style.color  = '#0284c7';
                    panelInfoKk.style.display = 'none';
                }
            });
        });
    }

    if (btnIsiDariKk) {
        btnIsiDariKk.addEventListener('click', function () {
            if (dataAnggotaKkCache.length === 0) return;
            const refPertama  = dataAnggotaKkCache[0];
            const selectDusun = document.getElementById('selectDusunBaru');
            const inputAlamat = document.getElementById('inputAlamatBaru');
            const inputAyah   = document.getElementById('inputNamaAyahBaru');
            const inputIbu    = document.getElementById('inputNamaIbuBaru');

            if (selectDusun && !selectDusun.disabled && refPertama.id_dusun) {
                selectDusun.value = refPertama.id_dusun;
            }
            if (inputAlamat && refPertama.alamat_sekarang) {
                inputAlamat.value = refPertama.alamat_sekarang;
            }

            const laki = dataAnggotaKkCache.find(function (a) { return (a.jenis_kelamin || '').toUpperCase() === 'LAKI-LAKI'; });
            const pr   = dataAnggotaKkCache.find(function (a) { return (a.jenis_kelamin || '').toUpperCase() === 'PEREMPUAN'; });

            if (inputAyah && laki && inputAyah.value.trim() === '') {
                inputAyah.value = laki.nama_lengkap;
            }
            if (inputIbu && pr && inputIbu.value.trim() === '') {
                inputIbu.value = pr.nama_lengkap;
            }
        });
    }
});
</script>

<?= $this->endSection() ?>
