<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$isUbah    = ($mode ?? 'tambah') === 'ubah';
$actionUrl = $isUbah
    ? site_url('admin/bansos/program/perbarui/' . (int) ($program['id'] ?? 0))
    : site_url('admin/bansos/program/simpan');

$opsiPeriode = [
    'Triwulan (3 Bulan)'        => 'Triwulan (3 Bulan) — 4 Tahap: Triwulan I s.d. IV',
    'Bulanan'                   => 'Bulanan — 12 Tahap: Januari s.d. Desember',
    'Semester (6 Bulan)'        => 'Semester (6 Bulan) — 2 Tahap: Semester I & II',
    'Tahunan'                   => 'Tahunan — 1x Penyaluran per Tahun',
    'Insidentil / Sekali Salur' => 'Insidentil / Sekali Salur — 1x Penyaluran',
];
$valPeriode = (string) old('periode_salur', $program['periode_salur'] ?? 'Triwulan (3 Bulan)');
?>

<div class="kartu" style="max-width: 820px; margin: 0 auto;">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul"><?= $isUbah ? 'Ubah Program Bantuan Sosial' : 'Tambah Program Bantuan Sosial' ?></div>
            <div class="kartu-sub">Jadwal penyaluran yang dipilih di sini akan otomatis menjadi pilihan checklist pada Form Penerima Warga</div>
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
                    class="form-kontrol"
                    data-no-format
                    placeholder="Contoh: BLT-DD / PKH / BPNT"
                    value="<?= esc(old('kode_program', $program['kode_program'] ?? '')) ?>"
                >
            </div>

            <div class="form-grup" style="grid-column: span 2;">
                <label class="form-label" for="nama_program">Nama Program Bantuan Sosial *</label>
                <input
                    type="text"
                    id="nama_program"
                    name="nama_program"
                    class="form-kontrol"
                    required
                    placeholder="Contoh: BLT Dana Desa / Program Keluarga Harapan (PKH)"
                    value="<?= esc(old('nama_program', $program['nama_program'] ?? '')) ?>"
                >
            </div>
        </div>

        <div class="grid-3" style="margin-bottom: 14px;">
            <div class="form-grup">
                <label class="form-label" for="sumber_dana">Sumber Dana *</label>
                <?php $valSumber = old('sumber_dana', $program['sumber_dana'] ?? 'Dana Desa (APBG)'); ?>
                <select id="sumber_dana" name="sumber_dana" class="form-kontrol" required>
                    <?php foreach (['Dana Desa (APBG)', 'APBN (Kemensos)', 'APBA / Provinsi', 'APBK / Kabupaten', 'Lainnya'] as $sd) : ?>
                        <option value="<?= esc($sd) ?>" <?= $valSumber === $sd ? 'selected' : '' ?>><?= esc($sd) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="jenis_bantuan">Jenis Bantuan *</label>
                <?php $valJenis = old('jenis_bantuan', $program['jenis_bantuan'] ?? 'Uang Tunai'); ?>
                <select id="jenis_bantuan" name="jenis_bantuan" class="form-kontrol" required>
                    <?php foreach (['Uang Tunai', 'Sembako / Pangan', 'Non-Tunai (KKS)', 'Bantuan Usaha / Barang'] as $jb) : ?>
                        <option value="<?= esc($jb) ?>" <?= $valJenis === $jb ? 'selected' : '' ?>><?= esc($jb) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="sasaran_target">Sasaran Penerima *</label>
                <?php $valSasaran = old('sasaran_target', $program['sasaran_target'] ?? 'KK'); ?>
                <select id="sasaran_target" name="sasaran_target" class="form-kontrol" required>
                    <option value="KK" <?= $valSasaran === 'KK' ? 'selected' : '' ?>>Per Keluarga (KK)</option>
                    <option value="INDIVIDU" <?= $valSasaran === 'INDIVIDU' ? 'selected' : '' ?>>Per Individu / Jiwa</option>
                </select>
            </div>
        </div>

        <div class="grid-2" style="margin-bottom: 14px;">
            <div class="form-grup">
                <label class="form-label" for="periode_salur">Periode Penyaluran (Sinkron Form Warga) *</label>
                <select id="periode_salur" name="periode_salur" class="form-kontrol" required>
                    <?php foreach ($opsiPeriode as $nilai => $label) : ?>
                        <option value="<?= esc($nilai) ?>" <?= strcasecmp($valPeriode, $nilai) === 0 ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                    <?php if (! array_key_exists($valPeriode, $opsiPeriode) && $valPeriode !== '') : ?>
                        <option value="<?= esc($valPeriode) ?>" selected><?= esc($valPeriode) ?></option>
                    <?php endif; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="nominal_bantuan">Nominal Bantuan per Periode (Rp) *</label>
                <input
                    type="number"
                    id="nominal_bantuan"
                    name="nominal_bantuan"
                    class="form-kontrol"
                    min="0"
                    step="1000"
                    required
                    value="<?= (int) old('nominal_bantuan', $program['nominal_bantuan'] ?? 0) ?>"
                >
            </div>
        </div>

        <div class="grid-3" style="margin-bottom: 14px;">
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
                <label class="form-label" for="kuota">Kuota Penerima (0 = Tanpa Batas)</label>
                <input
                    type="number"
                    id="kuota"
                    name="kuota"
                    class="form-kontrol"
                    min="0"
                    value="<?= (int) old('kuota', $program['kuota'] ?? 0) ?>"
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

        <div class="form-grup" style="margin-bottom: 18px;">
            <label class="form-label" for="kriteria">Kriteria / Syarat Penerima (Opsional)</label>
            <textarea
                id="kriteria"
                name="kriteria"
                class="form-kontrol"
                rows="3"
                placeholder="Catatan kriteria penerima sesuai hasil musyawarah gampong"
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
