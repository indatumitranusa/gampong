<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$isUbah    = ($mode ?? 'tambah') === 'ubah';
$actionUrl = $isUbah
    ? site_url('admin/event/perbarui/' . (int) ($item['id'] ?? 0))
    : site_url('admin/event/simpan');

$namaGambarLama = basename((string) ($item['gambar'] ?? ''));
$adaGambarLama  = $namaGambarLama !== '' && is_file(FCPATH . 'uploads/event/' . $namaGambarLama);
?>
<style>
    .ev-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
    .ev-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
    }
    @media (max-width: 768px) {
        .ev-grid-2,
        .ev-grid-3 {
            grid-template-columns: 1fr;
        }
    }
    .ev-upload-zona {
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        background: #f8fafc;
        padding: 20px;
        text-align: center;
        cursor: pointer;
        transition: border-color 0.16s ease, background-color 0.16s ease;
    }
    .ev-upload-zona:hover,
    .ev-upload-zona.dragover {
        border-color: var(--warna-utama, #0f766e);
        background: #f0fdfa;
    }
    .ev-upload-ikon {
        width: 44px;
        height: 44px;
        margin: 0 auto 10px;
        border-radius: 10px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: var(--warna-utama, #0f766e);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .ev-preview-kartu {
        margin-top: 12px;
        padding: 12px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 14px;
    }
    .ev-preview-kartu img {
        width: 190px;
        height: 108px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #f1f5f9;
        flex-shrink: 0;
    }
</style>

<div class="kartu" style="margin-bottom: 18px;">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
        <div>
            <h2 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: #0f172a;">
                <?= $isUbah ? 'Ubah Event / Banner Publik' : 'Tambah Event / Banner Publik' ?>
            </h2>
            <p style="margin: 4px 0 0; font-size: 0.84rem; color: #64748b;">
                Lengkapi informasi kegiatan atau spanduk informasi publik. Gambar otomatis dikompresi agar ringan saat diakses warga.
            </p>
        </div>
        <a href="<?= site_url('admin/event') ?>" class="tombol tombol-sekunder">
            <span>&larr; Kembali ke Daftar</span>
        </a>
    </div>
</div>

<div class="kartu">
    <form action="<?= $actionUrl ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="ev-grid-2">
            <div class="form-grup">
                <label for="judul" class="form-label">Judul Event / Banner <span style="color: #dc2626;">*</span></label>
                <input
                    type="text"
                    id="judul"
                    name="judul"
                    class="form-kontrol"
                    value="<?= esc(old('judul', $item['judul'] ?? '')) ?>"
                    placeholder="Contoh: Musyawarah Perencanaan Pembangunan Gampong"
                    required
                >
            </div>

            <div class="form-grup">
                <label for="jenis" class="form-label">Kategori Publikasi <span style="color: #dc2626;">*</span></label>
                <?php $jenisVal = old('jenis', $item['jenis'] ?? 'event'); ?>
                <select id="jenis" name="jenis" class="form-kontrol" required>
                    <option value="event" <?= $jenisVal === 'event' ? 'selected' : '' ?>>Event Kegiatan</option>
                    <option value="banner" <?= $jenisVal === 'banner' ? 'selected' : '' ?>>Banner Publik / Spanduk Informasi</option>
                </select>
            </div>
        </div>

        <div class="form-grup">
            <label for="ringkasan" class="form-label">Ringkasan Singkat</label>
            <input
                type="text"
                id="ringkasan"
                name="ringkasan"
                class="form-kontrol"
                maxlength="300"
                value="<?= esc(old('ringkasan', $item['ringkasan'] ?? '')) ?>"
                placeholder="Keterangan singkat yang tampil pada kartu banner (maksimal 300 karakter)"
                data-no-format
            >
        </div>

        <div class="form-grup">
            <label for="deskripsi" class="form-label">Deskripsi Lengkap</label>
            <textarea
                id="deskripsi"
                name="deskripsi"
                rows="5"
                class="form-kontrol"
                placeholder="Tuliskan detail kegiatan, susunan acara, persyaratan peserta, atau informasi lengkap lainnya..."
                data-no-format
            ><?= esc(old('deskripsi', $item['deskripsi'] ?? '')) ?></textarea>
        </div>

        <div class="ev-grid-2">
            <div class="form-grup">
                <label for="lokasi" class="form-label">Lokasi Kegiatan</label>
                <input
                    type="text"
                    id="lokasi"
                    name="lokasi"
                    class="form-kontrol"
                    value="<?= esc(old('lokasi', $item['lokasi'] ?? '')) ?>"
                    placeholder="Contoh: Meunasah Gampong / Aula Kantor Keuchik"
                >
            </div>

            <div class="form-grup">
                <label for="tautan_eksternal" class="form-label">Tautan Tujuan (Opsional)</label>
                <input
                    type="url"
                    id="tautan_eksternal"
                    name="tautan_eksternal"
                    class="form-kontrol"
                    value="<?= esc(old('tautan_eksternal', $item['tautan_eksternal'] ?? '')) ?>"
                    placeholder="https://contoh.go.id/pendaftaran"
                    data-no-format
                >
                <small style="display: block; margin-top: 4px; font-size: 0.77rem; color: #64748b;">
                    Isi apabila banner atau event mengarah ke tautan pendaftaran maupun dokumen eksternal.
                </small>
            </div>
        </div>

        <div class="ev-grid-2">
            <div class="form-grup">
                <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                <input
                    type="date"
                    id="tanggal_mulai"
                    name="tanggal_mulai"
                    class="form-kontrol"
                    value="<?= esc(old('tanggal_mulai', $item['tanggal_mulai'] ?? '')) ?>"
                >
            </div>

            <div class="form-grup">
                <label for="tanggal_selesai" class="form-label">Tanggal Selesai</label>
                <input
                    type="date"
                    id="tanggal_selesai"
                    name="tanggal_selesai"
                    class="form-kontrol"
                    value="<?= esc(old('tanggal_selesai', $item['tanggal_selesai'] ?? '')) ?>"
                >
            </div>
        </div>

        <div class="ev-grid-3">
            <div class="form-grup">
                <label for="waktu_mulai" class="form-label">Waktu Mulai</label>
                <input
                    type="time"
                    id="waktu_mulai"
                    name="waktu_mulai"
                    class="form-kontrol"
                    value="<?= esc(old('waktu_mulai', ! empty($item['waktu_mulai']) ? substr((string) $item['waktu_mulai'], 0, 5) : '')) ?>"
                >
            </div>

            <div class="form-grup">
                <label for="waktu_selesai" class="form-label">Waktu Selesai</label>
                <input
                    type="time"
                    id="waktu_selesai"
                    name="waktu_selesai"
                    class="form-kontrol"
                    value="<?= esc(old('waktu_selesai', ! empty($item['waktu_selesai']) ? substr((string) $item['waktu_selesai'], 0, 5) : '')) ?>"
                >
            </div>

            <div class="form-grup">
                <label for="teks_tombol" class="form-label">Label Tombol Tautan</label>
                <input
                    type="text"
                    id="teks_tombol"
                    name="teks_tombol"
                    class="form-kontrol"
                    maxlength="60"
                    value="<?= esc(old('teks_tombol', $item['teks_tombol'] ?? 'Selengkapnya')) ?>"
                    placeholder="Selengkapnya"
                >
            </div>
        </div>

        <div class="ev-grid-3">
            <div class="form-grup">
                <label for="urutan" class="form-label">Urutan Tampil</label>
                <input
                    type="number"
                    id="urutan"
                    name="urutan"
                    class="form-kontrol"
                    value="<?= esc(old('urutan', (string) ($item['urutan'] ?? 1))) ?>"
                    min="0"
                >
                <small style="display: block; margin-top: 4px; font-size: 0.77rem; color: #64748b;">
                    Angka lebih kecil tampil lebih awal.
                </small>
            </div>

            <div class="form-grup">
                <label for="status" class="form-label">Status Publikasi <span style="color: #dc2626;">*</span></label>
                <?php $statusVal = old('status', $item['status'] ?? 'aktif'); ?>
                <select id="status" name="status" class="form-kontrol" required>
                    <option value="aktif" <?= $statusVal === 'aktif' ? 'selected' : '' ?>>Aktif (Tayang di Portal)</option>
                    <option value="draft" <?= $statusVal === 'draft' ? 'selected' : '' ?>>Draft (Disembunyikan)</option>
                    <option value="selesai" <?= $statusVal === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label">Penempatan Beranda</label>
                <?php $heroVal = old('tampil_banner_utama', $item['tampil_banner_utama'] ?? 1); ?>
                <label for="tampil_banner_utama" style="display: flex; align-items: center; gap: 9px; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: #f8fafc; cursor: pointer; font-size: 0.85rem; font-weight: 600; color: #1e293b;">
                    <input
                        type="checkbox"
                        id="tampil_banner_utama"
                        name="tampil_banner_utama"
                        value="1"
                        <?= (int) $heroVal === 1 ? 'checked' : '' ?>
                    >
                    <span>Tampilkan di Slider Banner Utama</span>
                </label>
            </div>
        </div>

        <!-- Komponen Unggah Gambar Standar dengan Drag & Drop dan Pratinjau -->
        <div class="form-grup">
            <label for="gambar" class="form-label">
                Gambar Poster / Banner <?= $isUbah ? '(Opsional jika tidak mengganti gambar)' : '<span style="color: #dc2626;">*</span>' ?>
            </label>

            <input
                type="file"
                id="gambar"
                name="gambar"
                accept="image/jpeg,image/png,image/webp"
                style="display: none;"
                <?= $isUbah ? '' : 'required' ?>
            >

            <div id="zonaUploadEvent" class="ev-upload-zona" tabindex="0" role="button" aria-label="Pilih atau seret file gambar">
                <div class="ev-upload-ikon">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/>
                        <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                </div>
                <div style="font-size: 0.88rem; font-weight: 700; color: #0f172a; margin-bottom: 4px;">
                    Klik untuk memilih gambar atau seret file ke area ini
                </div>
                <div style="font-size: 0.78rem; color: #64748b; margin-bottom: 10px;">
                    Format JPG, PNG, atau WebP (maksimal 10 MB). Rekomendasi rasio 16:9 &mdash; otomatis dikompresi ringan oleh sistem.
                </div>
                <span class="tombol tombol-kecil tombol-sekunder" style="pointer-events: none;">
                    Pilih File Gambar
                </span>
            </div>

            <div id="wadahPreviewGambar" class="ev-preview-kartu" style="<?= $adaGambarLama ? '' : 'display: none;' ?>">
                <img
                    id="imgPreviewBanner"
                    src="<?= $adaGambarLama ? base_url('uploads/event/' . $namaGambarLama) : '' ?>"
                    alt="Pratinjau Gambar"
                >
                <div style="flex: 1; min-width: 180px;">
                    <div id="labelPreviewGambar" style="font-size: 0.82rem; font-weight: 700; color: #0f172a; margin-bottom: 3px;">
                        <?= $adaGambarLama ? 'Gambar terpasang saat ini' : 'Pratinjau gambar terpilih' ?>
                    </div>
                    <div id="infoFileGambar" style="font-size: 0.78rem; color: #64748b; margin-bottom: 8px;">
                        <?= $adaGambarLama ? esc($namaGambarLama) : '' ?>
                    </div>
                    <button type="button" id="btnGantiGambar" class="tombol tombol-kecil tombol-sekunder">
                        Ganti Gambar
                    </button>
                </div>
            </div>
        </div>

        <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end; gap: 10px;">
            <a href="<?= site_url('admin/event') ?>" class="tombol tombol-sekunder">Batal</a>
            <button type="submit" class="tombol tombol-utama">
                <span data-ikon="centang" class="ikon-kecil"></span>
                <span><?= $isUbah ? 'Simpan Perubahan' : 'Simpan Event / Banner' ?></span>
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    const inputGambar  = document.getElementById('gambar');
    const zonaUpload   = document.getElementById('zonaUploadEvent');
    const wadahPreview = document.getElementById('wadahPreviewGambar');
    const imgPreview   = document.getElementById('imgPreviewBanner');
    const labelPreview = document.getElementById('labelPreviewGambar');
    const infoFile     = document.getElementById('infoFileGambar');
    const btnGanti     = document.getElementById('btnGantiGambar');

    if (!inputGambar || !zonaUpload || !wadahPreview || !imgPreview) return;

    function formatUkuranByte(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function tampilkanPratinjau(file) {
        if (!file) return;
        const tipeValid = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (!tipeValid.includes(file.type)) {
            if (typeof window.tampilkanToast === 'function') {
                window.tampilkanToast('Format file harus berupa JPG, PNG, atau WebP.', 'peringatan');
            }
            inputGambar.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            imgPreview.src = e.target.result;
            if (labelPreview) labelPreview.textContent = 'Siap diunggah (akan dikompresi otomatis):';
            if (infoFile) infoFile.textContent = file.name + ' (' + formatUkuranByte(file.size) + ')';
            wadahPreview.style.display = 'flex';
        };
        reader.readAsDataURL(file);
    }

    zonaUpload.addEventListener('click', function () {
        inputGambar.click();
    });

    zonaUpload.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            inputGambar.click();
        }
    });

    if (btnGanti) {
        btnGanti.addEventListener('click', function () {
            inputGambar.click();
        });
    }

    inputGambar.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            tampilkanPratinjau(this.files[0]);
        }
    });

    ['dragenter', 'dragover'].forEach(function (namaEvent) {
        zonaUpload.addEventListener(namaEvent, function (e) {
            e.preventDefault();
            e.stopPropagation();
            zonaUpload.classList.add('dragover');
        });
    });

    ['dragleave', 'drop'].forEach(function (namaEvent) {
        zonaUpload.addEventListener(namaEvent, function (e) {
            e.preventDefault();
            e.stopPropagation();
            zonaUpload.classList.remove('dragover');
        });
    });

    zonaUpload.addEventListener('drop', function (e) {
        const files = e.dataTransfer && e.dataTransfer.files;
        if (files && files[0]) {
            try {
                const dt = new DataTransfer();
                dt.items.add(files[0]);
                inputGambar.files = dt.files;
            } catch (err) {}
            tampilkanPratinjau(files[0]);
        }
    });
})();
</script>
<?= $this->endSection() ?>
