<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$isUbah = ($mode ?? 'tambah') === 'ubah';
$actionUrl = $isUbah
    ? site_url('admin/bansos/program/perbarui/' . (int) ($program['id'] ?? 0))
    : site_url('admin/bansos/program/simpan');
?>

<div class="kartu" style="max-width: 820px; margin: 0 auto;">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul"><?= $isUbah ? 'Ubah Program Bantuan Sosial' : 'Tambah Program Bantuan Sosial' ?></div>
            <div class="kartu-sub">Lengkapi rincian program bantuan, sumber anggaran, sasaran penerima, serta syarat kriteria</div>
        </div>
        <a href="<?= site_url('admin/bansos/program') ?>" class="tombol tombol-netral tombol-kecil">
            &larr; Kembali
        </a>
    </div>

    <form method="post" action="<?= $actionUrl ?>">
        <?= csrf_field() ?>

        <div class="grid-3" style="margin-bottom: 14px;">
            <div class="form-grup">
                <label class="form-label" for="kode_program">Kode Program</label>
                <input
                    type="text"
                    id="kode_program"
                    name="kode_program"
                    class="form-kontrol input-kapital"
                    data-kapital
                    placeholder="Contoh: BLT-DD / PKH"
                    value="<?= esc(old('kode_program', $program['kode_program'] ?? '')) ?>"
                >
            </div>

            <div class="form-grup">
                <label class="form-label" for="tahun_anggaran">Tahun Anggaran *</label>
                <input
                    type="number"
                    id="tahun_anggaran"
                    name="tahun_anggaran"
                    class="form-kontrol"
                    min="2020"
                    max="2099"
                    required
                    value="<?= esc(old('tahun_anggaran', $program['tahun_anggaran'] ?? date('Y'))) ?>"
                >
            </div>

            <div class="form-grup">
                <label class="form-label" for="status">Status Program *</label>
                <?php $valStatus = old('status', $program['status'] ?? 'aktif'); ?>
                <select id="status" name="status" class="form-kontrol" required>
                    <option value="aktif" <?= $valStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $valStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
        </div>

        <div class="form-grup" style="margin-bottom: 14px;">
            <label class="form-label" for="nama_program">Nama Program Bantuan *</label>
            <input
                type="text"
                id="nama_program"
                name="nama_program"
                class="form-kontrol"
                placeholder="Contoh: Bantuan Langsung Tunai Dana Desa (BLT-DD)"
                required
                value="<?= esc(old('nama_program', $program['nama_program'] ?? '')) ?>"
            >
        </div>

        <div class="grid-3" style="margin-bottom: 14px;">
            <div class="form-grup">
                <label class="form-label" for="sumber_dana">Sumber Dana *</label>
                <?php $valSumber = old('sumber_dana', $program['sumber_dana'] ?? 'APBN'); ?>
                <select id="sumber_dana" name="sumber_dana" class="form-kontrol" required>
                    <?php foreach (['APBN', 'APBA / Provinsi', 'APBK / Kab-Kota', 'APBG / Dana Desa', 'Lainnya'] as $sd) : ?>
                        <option value="<?= esc($sd) ?>" <?= $valSumber === $sd ? 'selected' : '' ?>><?= esc($sd) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="jenis_bantuan">Jenis Bantuan *</label>
                <?php $valJenis = old('jenis_bantuan', $program['jenis_bantuan'] ?? 'Uang Tunai'); ?>
                <select id="jenis_bantuan" name="jenis_bantuan" class="form-kontrol" required>
                    <?php foreach (['Uang Tunai', 'Sembako / Pangan', 'Bantuan Pendidikan', 'Bantuan Kesehatan', 'Bantuan Modal Usaha', 'Lainnya'] as $jb) : ?>
                        <option value="<?= esc($jb) ?>" <?= $valJenis === $jb ? 'selected' : '' ?>><?= esc($jb) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="sasaran_target">Sasaran Penerima *</label>
                <?php $valSasaran = old('sasaran_target', $program['sasaran_target'] ?? 'KK'); ?>
                <select id="sasaran_target" name="sasaran_target" class="form-kontrol" required>
                    <option value="KK" <?= $valSasaran === 'KK' ? 'selected' : '' ?>>Per Keluarga (1 Nomor KK)</option>
                    <option value="INDIVIDU" <?= $valSasaran === 'INDIVIDU' ? 'selected' : '' ?>>Individu / Per Jiwa (NIK)</option>
                </select>
            </div>
        </div>

        <div class="grid-3" style="margin-bottom: 14px;">
            <div class="form-grup">
                <label class="form-label" for="nominal_bantuan">Nominal Bantuan (Rp)</label>
                <input
                    type="number"
                    id="nominal_bantuan"
                    name="nominal_bantuan"
                    class="form-kontrol"
                    min="0"
                    step="1000"
                    placeholder="Contoh: 300000"
                    value="<?= esc(old('nominal_bantuan', isset($program['nominal_bantuan']) ? (int) $program['nominal_bantuan'] : 0)) ?>"
                >
            </div>

            <div class="form-grup">
                <label class="form-label" for="periode_salur">Periode Penyaluran</label>
                <?php $valPeriode = old('periode_salur', $program['periode_salur'] ?? 'Bulanan'); ?>
                <select id="periode_salur" name="periode_salur" class="form-kontrol">
                    <?php foreach (['Bulanan', 'Triwulan (3 Bulan)', 'Semester (6 Bulan)', 'Tahunan', 'Insidentil / Sekali Salur'] as $pr) : ?>
                        <option value="<?= esc($pr) ?>" <?= $valPeriode === $pr ? 'selected' : '' ?>><?= esc($pr) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="kuota">Kuota Penerima (0 = Tanpa Batas)</label>
                <input
                    type="number"
                    id="kuota"
                    name="kuota"
                    class="form-kontrol"
                    min="0"
                    value="<?= esc(old('kuota', $program['kuota'] ?? 0)) ?>"
                >
            </div>
        </div>

        <div class="form-grup" style="margin-bottom: 18px;">
            <label class="form-label" for="kriteria">Ketentuan &amp; Kriteria Penerima</label>
            <textarea
                id="kriteria"
                name="kriteria"
                rows="3"
                class="form-kontrol"
                placeholder="Tuliskan kriteria kelayakan warga (misal: Keluarga miskin ekstrem, lansia tunggal, belum menerima PKH/BPNT)..."
            ><?= esc(old('kriteria', $program['kriteria'] ?? '')) ?></textarea>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 12px; border-top: 1px solid var(--warna-batas);">
            <a href="<?= site_url('admin/bansos/program') ?>" class="tombol tombol-netral tombol-kecil">Batal</a>
            <button type="submit" class="tombol tombol-utama tombol-kecil">
                <span data-ikon="centang" class="ikon-kecil"></span>
                <span><?= $isUbah ? 'Simpan Perubahan' : 'Simpan Program' ?></span>
            </button>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
