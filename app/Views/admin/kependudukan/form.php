<?= $this->extend('admin/layout') ?>

<?= $this->section('konten') ?>

<?php
$aksiForm = $mode === 'ubah'
    ? site_url('admin/kependudukan/penduduk/perbarui/' . $penduduk['id'])
    : site_url('admin/kependudukan/penduduk/simpan');
?>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul"><?= esc($judul_halaman) ?></div>
            <div class="kartu-sub">Lengkapi elemen biodata kependudukan sesuai dokumen Kartu Keluarga atau KTP-el</div>
        </div>
        <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis tombol-kecil">
            <span data-ikon="panah-kiri" class="ikon-kecil"></span>
            <span>Kembali ke Daftar</span>
        </a>
    </div>

    <form action="<?= $aksiForm ?>" method="post" data-konfirmasi="Pastikan seluruh 16 digit NIK, Nomor KK, dan biodata penduduk sudah sesuai dengan dokumen resmi. Lanjutkan menyimpan?">
        <?= csrf_field() ?>

        <div class="grid-3">
            <div class="form-grup">
                <label class="form-label" for="nik">Nomor Induk Kependudukan *</label>
                <input type="text" id="nik" name="nik" class="form-kontrol input-bebas" data-nik maxlength="16" inputmode="numeric" value="<?= esc(old('nik', $penduduk['nik'] ?? '')) ?>" placeholder="16 digit NIK" required>
            </div>

            <div class="form-grup">
                <label class="form-label" for="nomor_kk">Nomor Kartu Keluarga *</label>
                <input type="text" id="nomor_kk" name="nomor_kk" class="form-kontrol input-bebas" data-kk maxlength="16" inputmode="numeric" value="<?= esc(old('nomor_kk', $penduduk['nomor_kk'] ?? '')) ?>" placeholder="16 digit Nomor KK" required>
            </div>

            <div class="form-grup">
                <label class="form-label" for="nama_lengkap">Nama Lengkap Beserta Gelar *</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-kontrol input-nama-gelar" data-nama-gelar value="<?= esc(old('nama_lengkap', $penduduk['nama_lengkap'] ?? '')) ?>" placeholder="Contoh: Dr. H. Syarifuddin, S.Sos." required>
            </div>
        </div>

        <div class="grid-4">
            <div class="form-grup">
                <label class="form-label" for="jenis_kelamin">Jenis Kelamin *</label>
                <?php $jk = old('jenis_kelamin', $penduduk['jenis_kelamin'] ?? ''); ?>
                <select id="jenis_kelamin" name="jenis_kelamin" class="form-kontrol" required>
                    <option value="">-- Pilih --</option>
                    <option value="LAKI-LAKI" <?= $jk === 'LAKI-LAKI' ? 'selected' : '' ?>>LAKI-LAKI</option>
                    <option value="PEREMPUAN" <?= $jk === 'PEREMPUAN' ? 'selected' : '' ?>>PEREMPUAN</option>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="tempat_lahir">Tempat Lahir *</label>
                <input type="text" id="tempat_lahir" name="tempat_lahir" class="form-kontrol input-kapital" data-kapital value="<?= esc(old('tempat_lahir', $penduduk['tempat_lahir'] ?? '')) ?>" required>
            </div>

            <div class="form-grup">
                <label class="form-label" for="tanggal_lahir">Tanggal Lahir *</label>
                <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-kontrol" value="<?= esc(old('tanggal_lahir', $penduduk['tanggal_lahir'] ?? '')) ?>" required>
            </div>

            <div class="form-grup">
                <label class="form-label" for="golongan_darah">Golongan Darah</label>
                <?php $golDarah = old('golongan_darah', $penduduk['golongan_darah'] ?? 'TIDAK TAHU'); ?>
                <select id="golongan_darah" name="golongan_darah" class="form-kontrol">
                    <?php foreach ($referensi['golongan_darah'] as $gd) : ?>
                        <option value="<?= esc($gd) ?>" <?= $golDarah === $gd ? 'selected' : '' ?>><?= esc($gd) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid-3">
            <div class="form-grup">
                <label class="form-label" for="agama">Agama *</label>
                <?php $agama = old('agama', $penduduk['agama'] ?? 'ISLAM'); ?>
                <select id="agama" name="agama" class="form-kontrol" required>
                    <?php foreach ($referensi['agama'] as $ag) : ?>
                        <option value="<?= esc($ag) ?>" <?= $agama === $ag ? 'selected' : '' ?>><?= esc($ag) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="pendidikan_kk">Pendidikan Dalam KK *</label>
                <?php $pendidikan = old('pendidikan_kk', $penduduk['pendidikan_kk'] ?? ''); ?>
                <select id="pendidikan_kk" name="pendidikan_kk" class="form-kontrol" required>
                    <option value="">-- Pilih Pendidikan --</option>
                    <?php foreach ($referensi['pendidikan_kk'] as $pd) : ?>
                        <option value="<?= esc($pd) ?>" <?= $pendidikan === $pd ? 'selected' : '' ?>><?= esc($pd) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="jenis_pekerjaan">Jenis Pekerjaan *</label>
                <input type="text" id="jenis_pekerjaan" name="jenis_pekerjaan" class="form-kontrol input-kapital" data-kapital value="<?= esc(old('jenis_pekerjaan', $penduduk['jenis_pekerjaan'] ?? '')) ?>" placeholder="Contoh: PETANI / PEKEBUN" required>
            </div>
        </div>

        <div class="grid-3">
            <div class="form-grup">
                <label class="form-label" for="status_perkawinan">Status Perkawinan *</label>
                <?php $kawin = old('status_perkawinan', $penduduk['status_perkawinan'] ?? ''); ?>
                <select id="status_perkawinan" name="status_perkawinan" class="form-kontrol" required>
                    <option value="">-- Pilih Status --</option>
                    <?php foreach ($referensi['status_perkawinan'] as $sk) : ?>
                        <option value="<?= esc($sk) ?>" <?= $kawin === $sk ? 'selected' : '' ?>><?= esc($sk) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="tanggal_perkawinan">Tanggal Perkawinan</label>
                <input type="date" id="tanggal_perkawinan" name="tanggal_perkawinan" class="form-kontrol" value="<?= esc(old('tanggal_perkawinan', $penduduk['tanggal_perkawinan'] ?? '')) ?>">
            </div>

            <div class="form-grup">
                <label class="form-label" for="status_hubungan_keluarga">Status Hubungan Dalam Keluarga *</label>
                <?php $hub = old('status_hubungan_keluarga', $penduduk['status_hubungan_keluarga'] ?? ''); ?>
                <select id="status_hubungan_keluarga" name="status_hubungan_keluarga" class="form-kontrol" required>
                    <option value="">-- Pilih Hubungan --</option>
                    <?php foreach ($referensi['status_hubungan'] as $sh) : ?>
                        <option value="<?= esc($sh) ?>" <?= $hub === $sh ? 'selected' : '' ?>><?= esc($sh) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid-4">
            <div class="form-grup">
                <label class="form-label" for="kewarganegaraan">Kewarganegaraan *</label>
                <?php $wn = old('kewarganegaraan', $penduduk['kewarganegaraan'] ?? 'WNI'); ?>
                <select id="kewarganegaraan" name="kewarganegaraan" class="form-kontrol" required>
                    <option value="WNI" <?= $wn === 'WNI' ? 'selected' : '' ?>>WNI</option>
                    <option value="WNA" <?= $wn === 'WNA' ? 'selected' : '' ?>>WNA</option>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="no_paspor">Nomor Paspor</label>
                <input type="text" id="no_paspor" name="no_paspor" class="form-kontrol input-kapital" data-kapital value="<?= esc(old('no_paspor', $penduduk['no_paspor'] ?? '')) ?>">
            </div>

            <div class="form-grup">
                <label class="form-label" for="no_kitap">Nomor KITAP / KITAS</label>
                <input type="text" id="no_kitap" name="no_kitap" class="form-kontrol input-kapital" data-kapital value="<?= esc(old('no_kitap', $penduduk['no_kitap'] ?? '')) ?>">
            </div>

            <div class="form-grup">
                <label class="form-label" for="no_telepon">Nomor Telepon / WhatsApp</label>
                <input type="text" id="no_telepon" name="no_telepon" class="form-kontrol input-bebas" value="<?= esc(old('no_telepon', $penduduk['no_telepon'] ?? '')) ?>">
            </div>
        </div>

        <div class="grid-4">
            <div class="form-grup">
                <label class="form-label" for="nik_ayah">NIK Ayah</label>
                <input type="text" id="nik_ayah" name="nik_ayah" class="form-kontrol input-bebas" data-nik maxlength="16" inputmode="numeric" value="<?= esc(old('nik_ayah', $penduduk['nik_ayah'] ?? '')) ?>">
            </div>

            <div class="form-grup">
                <label class="form-label" for="nama_ayah">Nama Lengkap Ayah *</label>
                <input type="text" id="nama_ayah" name="nama_ayah" class="form-kontrol input-kapital" data-kapital value="<?= esc(old('nama_ayah', $penduduk['nama_ayah'] ?? '')) ?>" required>
            </div>

            <div class="form-grup">
                <label class="form-label" for="nik_ibu">NIK Ibu</label>
                <input type="text" id="nik_ibu" name="nik_ibu" class="form-kontrol input-bebas" data-nik maxlength="16" inputmode="numeric" value="<?= esc(old('nik_ibu', $penduduk['nik_ibu'] ?? '')) ?>">
            </div>

            <div class="form-grup">
                <label class="form-label" for="nama_ibu">Nama Lengkap Ibu *</label>
                <input type="text" id="nama_ibu" name="nama_ibu" class="form-kontrol input-kapital" data-kapital value="<?= esc(old('nama_ibu', $penduduk['nama_ibu'] ?? '')) ?>" required>
            </div>
        </div>

        <div class="grid-3">
            <div class="form-grup">
                <label class="form-label" for="id_dusun">Wilayah Dusun *</label>
                <?php $idDusun = $terkunciDusun ?: old('id_dusun', $penduduk['id_dusun'] ?? ''); ?>
                <?php if ($terkunciDusun) : ?>
                    <input type="hidden" name="id_dusun" value="<?= (int) $terkunciDusun ?>">
                <?php endif; ?>
                <select id="id_dusun" name="id_dusun" class="form-kontrol" <?= $terkunciDusun ? 'disabled' : 'required' ?>>
                    <option value="">-- Pilih Dusun --</option>
                    <?php foreach ($daftarDusun as $dusun) : ?>
                        <option value="<?= $dusun['id'] ?>" <?= (int) $idDusun === (int) $dusun['id'] ? 'selected' : '' ?>>
                            <?= esc($dusun['nama_dusun']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="alamat_sekarang">Alamat Domisili</label>
                <input type="text" id="alamat_sekarang" name="alamat_sekarang" class="form-kontrol input-kapital" data-kapital value="<?= esc(old('alamat_sekarang', $penduduk['alamat_sekarang'] ?? '')) ?>">
            </div>

            <?php if ($mode === 'ubah') : ?>
                <div class="form-grup">
                    <label class="form-label" for="status_dasar">Status Dasar Penduduk *</label>
                    <?php $stDasar = old('status_dasar', $penduduk['status_dasar'] ?? 'HIDUP'); ?>
                    <select id="status_dasar" name="status_dasar" class="form-kontrol" required>
                        <option value="HIDUP" <?= $stDasar === 'HIDUP' ? 'selected' : '' ?>>HIDUP</option>
                        <option value="PINDAH" <?= $stDasar === 'PINDAH' ? 'selected' : '' ?>>PINDAH</option>
                        <option value="MATI" <?= $stDasar === 'MATI' ? 'selected' : '' ?>>MATI</option>
                        <option value="HILANG" <?= $stDasar === 'HILANG' ? 'selected' : '' ?>>HILANG</option>
                    </select>
                </div>
            <?php endif; ?>
        </div>

        <div class="grup-tombol" style="margin-top: 10px;">
            <button type="submit" class="tombol tombol-utama">
                <span data-ikon="centang" class="ikon-kecil"></span>
                <span>Simpan Biodata Penduduk</span>
            </button>
            <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis">Batal</a>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
