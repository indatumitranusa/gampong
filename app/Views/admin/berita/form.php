<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan    = esc($sebutanDesa ?? 'Gampong');
$isEdit     = ! empty($berita);
$actionUrl  = $isEdit
    ? site_url('admin/berita/perbarui/' . (int) $berita['id'])
    : site_url('admin/berita/simpan');

$fileSampul = $isEdit ? basename(trim((string) ($berita['gambar_utama'] ?? ''))) : '';
$urlSampul  = ($fileSampul !== '' && is_file(FCPATH . 'uploads/berita/' . $fileSampul))
    ? base_url('uploads/berita/' . $fileSampul)
    : '';

$fileBannerAtas = $isEdit ? basename(trim((string) ($berita['banner_atas'] ?? ''))) : '';
$urlBannerAtas  = ($fileBannerAtas !== '' && is_file(FCPATH . 'uploads/berita/' . $fileBannerAtas))
    ? base_url('uploads/berita/' . $fileBannerAtas)
    : '';

$fileBannerBawah = $isEdit ? basename(trim((string) ($berita['banner_bawah'] ?? ''))) : '';
$urlBannerBawah  = ($fileBannerBawah !== '' && is_file(FCPATH . 'uploads/berita/' . $fileBannerBawah))
    ? base_url('uploads/berita/' . $fileBannerBawah)
    : '';

$nilaiTanggalDefault = ! empty($berita['tanggal_terbit'])
    ? date('Y-m-d\TH:i', strtotime((string) $berita['tanggal_terbit']))
    : date('Y-m-d\TH:i');

$kontenAwal = (string) old('konten_html', $berita['konten_html'] ?? '<p>Tulis isi berita atau informasi lengkap di sini...</p>');
?>

<style>
    .berita-layout-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 340px;
        gap: 18px;
        align-items: start;
    }
    @media (max-width: 1080px) {
        .berita-layout-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Rich HTML Editor & Sticky Head Menu */
    .html-editor-shell {
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        background: #ffffff;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .html-editor-head {
        position: sticky;
        top: 0;
        z-index: 25;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 8px 10px;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }
    .ed-grup {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding-right: 6px;
        border-right: 1px solid #e2e8f0;
    }
    .ed-grup:last-child {
        border-right: none;
        padding-right: 0;
    }
    .ed-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 31px;
        min-width: 31px;
        padding: 0 8px;
        font-size: 12px;
        font-weight: 600;
        color: #1e293b;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.14s ease;
        user-select: none;
    }
    .ed-btn:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }
    .ed-btn.aktif {
        background: #0f766e;
        color: #ffffff;
        border-color: #0f766e;
    }
    .ed-btn-media {
        background: #f0fdfa;
        color: #0f766e;
        border-color: #99f6e4;
    }
    .ed-btn-media:hover {
        background: #ccfbf1;
        border-color: #5eead4;
    }
    .ed-btn-iklan {
        background: #fffbeb;
        color: #b45309;
        border-color: #fde68a;
    }
    .ed-btn-iklan:hover {
        background: #fef3c7;
        border-color: #fcd34d;
    }
    .ed-select {
        height: 31px;
        font-size: 12px;
        font-weight: 600;
        color: #1e293b;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 0 8px;
        cursor: pointer;
    }
    .html-editor-visual {
        min-height: 440px;
        max-height: 760px;
        overflow-y: auto;
        padding: 18px 20px;
        font-size: 15px;
        line-height: 1.72;
        color: #0f172a;
        outline: none;
    }
    .html-editor-visual:focus {
        background: #ffffff;
    }
    .html-editor-visual img {
        max-width: 100%;
        height: auto;
        border-radius: 8px;
    }
    .html-editor-visual figure.berita-media-figure {
        margin: 16px 0;
        padding: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        text-align: center;
    }
    .html-editor-visual figure.berita-media-figure figcaption {
        margin-top: 8px;
        font-size: 12.5px;
        color: #64748b;
        font-style: italic;
    }
    .html-editor-visual blockquote {
        margin: 14px 0;
        padding: 12px 16px;
        border-left: 4px solid #0f766e;
        background: #f0fdfa;
        border-radius: 0 8px 8px 0;
        color: #1e293b;
    }
    .html-editor-visual table {
        width: 100%;
        border-collapse: collapse;
        margin: 14px 0;
    }
    .html-editor-visual table td,
    .html-editor-visual table th {
        border: 1px solid #cbd5e1;
        padding: 8px 10px;
        min-width: 50px;
    }
    .html-editor-source {
        display: none;
        width: 100%;
        min-height: 440px;
        padding: 16px;
        border: none;
        background: #0f172a;
        color: #e2e8f0;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 13px;
        line-height: 1.6;
        resize: vertical;
        outline: none;
    }
    .html-editor-footer {
        padding: 7px 12px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 11.5px;
        color: #64748b;
        flex-wrap: wrap;
        gap: 8px;
    }

    /* Kotak Upload & Pratinjau Gambar Sidebar */
    .upload-crop-box {
        border: 1.5px dashed #cbd5e1;
        border-radius: 10px;
        padding: 12px;
        background: #f8fafc;
        text-align: center;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .upload-crop-box:hover {
        border-color: #0f766e;
        background: #f0fdfa;
    }
    .upload-crop-preview {
        width: 100%;
        max-height: 170px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        margin-bottom: 10px;
        display: block;
    }

    /* Modal Cropper Interaktif */
    .cropper-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10120;
        background: rgba(15, 23, 42, 0.72);
        backdrop-filter: blur(3px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 14px;
        overflow-y: auto;
    }
    .cropper-modal-backdrop.terbuka {
        display: flex;
    }
    .cropper-modal-dialog {
        width: 100%;
        max-width: 860px;
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.35);
        overflow: hidden;
        margin: auto;
    }
    .cropper-modal-header {
        padding: 14px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .cropper-stage-wrap {
        background: #0f172a;
        padding: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        user-select: none;
        touch-action: none;
    }
    #canvasCropperInteraktif {
        max-width: 100%;
        max-height: 410px;
        display: block;
        cursor: crosshair;
        border-radius: 4px;
    }
    .cropper-toolbar {
        padding: 12px 18px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        gap: 10px 14px;
        align-items: center;
        justify-content: space-between;
    }
    .cropper-extra-fields {
        padding: 14px 18px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        display: none;
    }
    .cropper-modal-footer {
        padding: 12px 18px;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
</style>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);">
            <?= $isEdit ? 'Ubah Berita: ' . esc($berita['judul']) : 'Tulis Berita & Publikasi Baru' ?>
        </h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Mendukung format HTML lengkap, penyisipan gambar, banner, blok iklan/sponsor, serta pemotongan (crop) gambar otomatis
        </p>
    </div>
    <div class="grup-tombol">
        <a href="<?= site_url('admin/berita') ?>" class="tombol tombol-garis tombol-kecil">
            &larr; Kembali ke Daftar Berita
        </a>
    </div>
</div>

<form id="formBeritaUtama" method="post" action="<?= $actionUrl ?>" enctype="multipart/form-data" autocomplete="off">
    <?= csrf_field() ?>

    <div class="berita-layout-grid">
        <!-- KOLOM KIRI: Judul, Ringkasan, Editor HTML Lengkap & Banner Atas/Bawah -->
        <div style="display: flex; flex-direction: column; gap: 18px;">
            <div class="kartu">
                <div class="kartu-header">
                    <div>
                        <div class="kartu-judul">Konten Utama Berita &amp; Editor HTML</div>
                        <div class="kartu-sub">Gunakan menu di bagian atas editor untuk format teks, kode HTML, gambar, banner, maupun sisipan iklan</div>
                    </div>
                </div>

                <div class="form-grup">
                    <label for="inputJudulBerita" class="form-label">Judul Berita <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputJudulBerita"
                        name="judul"
                        value="<?= esc(old('judul', $berita['judul'] ?? '')) ?>"
                        placeholder="Masukkan judul berita atau pengumuman yang jelas..."
                        class="form-kontrol"
                        data-no-format
                        required
                    >
                </div>

                <div class="grid-2">
                    <div class="form-grup">
                        <label for="inputSlugBerita" class="form-label">Slug URL (Otomatis dari Judul)</label>
                        <input
                            type="text"
                            id="inputSlugBerita"
                            name="slug"
                            value="<?= esc(old('slug', $berita['slug'] ?? '')) ?>"
                            placeholder="otomatis-terbuat-dari-judul"
                            class="form-kontrol"
                            data-no-format
                        >
                    </div>
                    <div class="form-grup">
                        <label for="inputTagBerita" class="form-label">Kata Kunci / Tag (Pisahkan dengan koma)</label>
                        <input
                            type="text"
                            id="inputTagBerita"
                            name="tag"
                            value="<?= esc(old('tag', $berita['tag'] ?? '')) ?>"
                            placeholder="Contoh: musyawarah gampong, pembangunan, pengumuman"
                            class="form-kontrol"
                            data-no-format
                        >
                    </div>
                </div>

                <div class="form-grup">
                    <label for="inputRingkasanBerita" class="form-label">Ringkasan / Teras Berita (Lead)</label>
                    <textarea
                        id="inputRingkasanBerita"
                        name="ringkasan"
                        rows="2"
                        placeholder="Ringkasan singkat 1-2 kalimat untuk tampilan kartu berita di halaman depan (jika kosong akan diambil otomatis dari awal isi berita)..."
                        class="form-kontrol"
                        data-no-format
                    ><?= esc(old('ringkasan', $berita['ringkasan'] ?? '')) ?></textarea>
                </div>

                <!-- EDITOR HTML LENGKAP + HEAD MENU UPLOAD GAMBAR / BANNER / IKLAN -->
                <div class="form-grup" style="margin-bottom: 0;">
                    <label class="form-label">Isi Berita (Format Visual &amp; HTML Lengkap) <span style="color: var(--warna-bahaya);">*</span></label>

                    <div class="html-editor-shell" id="wadahEditorBerita">
                        <!-- HEAD MENU EDITOR -->
                        <div class="html-editor-head" id="headMenuEditor">
                            <div class="ed-grup">
                                <button type="button" class="ed-btn" data-cmd="undo" title="Urungkan (Undo)">&#8630;</button>
                                <button type="button" class="ed-btn" data-cmd="redo" title="Ulangi (Redo)">&#8631;</button>
                            </div>

                            <div class="ed-grup">
                                <select id="selectFormatBlok" class="ed-select" title="Format Paragraf & Judul">
                                    <option value="P">Paragraf Normal</option>
                                    <option value="H2">Heading 2 (Subjudul Besar)</option>
                                    <option value="H3">Heading 3 (Subjudul Sedang)</option>
                                    <option value="H4">Heading 4 (Subjudul Kecil)</option>
                                    <option value="BLOCKQUOTE">Kutipan (Blockquote)</option>
                                </select>
                            </div>

                            <div class="ed-grup">
                                <button type="button" class="ed-btn" data-cmd="bold" title="Tebal (Bold)"><strong>B</strong></button>
                                <button type="button" class="ed-btn" data-cmd="italic" title="Miring (Italic)"><em>I</em></button>
                                <button type="button" class="ed-btn" data-cmd="underline" title="Garis Bawah (Underline)"><u>U</u></button>
                                <button type="button" class="ed-btn" data-cmd="strikeThrough" title="Coret"><s>S</s></button>
                                <input type="color" id="inputWarnaTeks" value="#0f172a" title="Warna Teks" style="width: 28px; height: 31px; padding: 2px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; cursor: pointer;">
                                <input type="color" id="inputWarnaStabilo" value="#fef08a" title="Warna Latar / Stabilo" style="width: 28px; height: 31px; padding: 2px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; cursor: pointer;">
                            </div>

                            <div class="ed-grup">
                                <button type="button" class="ed-btn" data-cmd="justifyLeft" title="Rata Kiri">&#8676;</button>
                                <button type="button" class="ed-btn" data-cmd="justifyCenter" title="Rata Tengah">&#8596;</button>
                                <button type="button" class="ed-btn" data-cmd="justifyRight" title="Rata Kanan">&#8677;</button>
                                <button type="button" class="ed-btn" data-cmd="justifyFull" title="Rata Kiri-Kanan">&#9776;</button>
                            </div>

                            <div class="ed-grup">
                                <button type="button" class="ed-btn" data-cmd="insertUnorderedList" title="Daftar Poin">&bull; List</button>
                                <button type="button" class="ed-btn" data-cmd="insertOrderedList" title="Daftar Bernomor">1. List</button>
                            </div>

                            <div class="ed-grup">
                                <button type="button" class="ed-btn" id="btnSisipkanTautan" title="Sisipkan Link URL">&#128279; Link</button>
                                <button type="button" class="ed-btn" id="btnSisipkanTabel" title="Sisipkan Tabel HTML">&#9638; Tabel</button>
                                <button type="button" class="ed-btn" id="btnSisipkanVideo" title="Sisipkan Video YouTube / Embed">&#9654; Video</button>
                                <button type="button" class="ed-btn" id="btnSisipkanCallout" title="Sisipkan Kotak Info Penting">&#9432; Info Box</button>
                            </div>

                            <!-- TOMBOL UTAMA DI HEAD MENU: UPLOAD GAMBAR, BANNER & IKLAN (+ CROP) -->
                            <div class="ed-grup">
                                <button type="button" class="ed-btn ed-btn-media" id="btnHeadUploadGambar" title="Unggah & Crop Gambar ke Dalam Artikel">
                                    &#128247; Upload Gambar
                                </button>
                                <button type="button" class="ed-btn ed-btn-media" id="btnHeadUploadBanner" title="Unggah & Crop Banner ke Dalam Artikel">
                                    &#127912; Sisipkan Banner
                                </button>
                                <button type="button" class="ed-btn ed-btn-iklan" id="btnHeadUploadIklan" title="Unggah & Crop Iklan / Sponsor ke Dalam Artikel">
                                    &#128226; Sisipkan Iklan
                                </button>
                            </div>

                            <div class="ed-grup">
                                <button type="button" class="ed-btn" id="btnToggleModeHtml" title="Beralih antara Tampilan Visual dan Kode Sumber HTML">
                                    &lt;/&gt; Mode HTML
                                </button>
                                <button type="button" class="ed-btn" data-cmd="removeFormat" title="Bersihkan Format Teks">&#10006; Bersih</button>
                            </div>
                        </div>

                        <!-- AREA VISUAL WYSIWYG -->
                        <div
                            id="editorVisualKonten"
                            class="html-editor-visual"
                            contenteditable="true"
                            spellcheck="false"
                        ><?= $kontenAwal ?></div>

                        <!-- AREA KODE SUMBER HTML -->
                        <textarea
                            id="textareaKontenHtml"
                            name="konten_html"
                            class="html-editor-source"
                            data-no-format
                        ><?= esc($kontenAwal) ?></textarea>

                        <div class="html-editor-footer">
                            <span id="statusModeEditor">Mode Visual Aktif &bull; Mendukung elemen HTML penuh, gambar, banner, &amp; blok iklan</span>
                            <span id="infoJumlahKataEditor">0 kata</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SLOT BANNER / IKLAN KHUSUS ATAS & BAWAH BERITA -->
            <div class="kartu">
                <div class="kartu-header">
                    <div>
                        <div class="kartu-judul">Slot Banner &amp; Iklan Khusus di Halaman Berita</div>
                        <div class="kartu-sub">Opsional: pasang banner pengumuman pemerintah atau spanduk iklan sponsor di bagian atas maupun bawah artikel (otomatis melalui fitur crop)</div>
                    </div>
                </div>

                <div class="grid-2">
                    <!-- Banner Atas -->
                    <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; background: #ffffff;">
                        <div style="font-weight: 700; font-size: 13.5px; color: var(--warna-teks); margin-bottom: 8px;">
                            1. Banner Atas Artikel (Header Spanduk)
                        </div>
                        <div class="upload-crop-box">
                            <img
                                id="previewBannerAtas"
                                src="<?= esc($urlBannerAtas) ?>"
                                alt="Pratinjau Banner Atas"
                                class="upload-crop-preview"
                                style="<?= $urlBannerAtas !== '' ? '' : 'display: none;' ?>"
                            >
                            <input type="file" id="inputBannerAtas" name="banner_atas" accept="image/*" style="display: none;">
                            <input type="hidden" id="croppedBannerAtas" name="banner_atas_cropped" value="">
                            <button type="button" class="tombol tombol-garis tombol-kecil" id="btnPilihBannerAtas">
                                Pilih &amp; Crop Banner Atas
                            </button>
                            <div style="font-size: 11.5px; color: var(--warna-redup); margin-top: 6px;">
                                Rekomendasi rasio lebar 3:1 atau bebas
                            </div>
                        </div>
                        <div class="form-grup" style="margin-top: 10px; margin-bottom: 0;">
                            <label for="inputLinkBannerAtas" class="form-label">Tautan Tujuan Klik Banner Atas (Opsional)</label>
                            <input
                                type="url"
                                id="inputLinkBannerAtas"
                                name="link_banner_atas"
                                value="<?= esc(old('link_banner_atas', $berita['link_banner_atas'] ?? '')) ?>"
                                placeholder="https://..."
                                class="form-kontrol"
                                data-no-format
                            >
                        </div>
                        <?php if ($urlBannerAtas !== ''): ?>
                            <label style="display: inline-flex; align-items: center; gap: 6px; margin-top: 8px; font-size: 12px; color: #dc2626; cursor: pointer;">
                                <input type="checkbox" name="hapus_banner_atas" value="1">
                                <span>Hapus banner atas saat ini</span>
                            </label>
                        <?php endif; ?>
                    </div>

                    <!-- Banner Bawah / Iklan -->
                    <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; background: #ffffff;">
                        <div style="font-weight: 700; font-size: 13.5px; color: var(--warna-teks); margin-bottom: 8px;">
                            2. Banner Bawah / Slot Iklan Sponsor
                        </div>
                        <div class="upload-crop-box">
                            <img
                                id="previewBannerBawah"
                                src="<?= esc($urlBannerBawah) ?>"
                                alt="Pratinjau Banner Bawah"
                                class="upload-crop-preview"
                                style="<?= $urlBannerBawah !== '' ? '' : 'display: none;' ?>"
                            >
                            <input type="file" id="inputBannerBawah" name="banner_bawah" accept="image/*" style="display: none;">
                            <input type="hidden" id="croppedBannerBawah" name="banner_bawah_cropped" value="">
                            <button type="button" class="tombol tombol-garis tombol-kecil" id="btnPilihBannerBawah">
                                Pilih &amp; Crop Banner Iklan
                            </button>
                            <div style="font-size: 11.5px; color: var(--warna-redup); margin-top: 6px;">
                                Rekomendasi rasio 4:1, 3:1, atau 16:9
                            </div>
                        </div>
                        <div class="form-grup" style="margin-top: 10px; margin-bottom: 0;">
                            <label for="inputLinkBannerBawah" class="form-label">Tautan Tujuan Klik Iklan / Banner Bawah (Opsional)</label>
                            <input
                                type="url"
                                id="inputLinkBannerBawah"
                                name="link_banner_bawah"
                                value="<?= esc(old('link_banner_bawah', $berita['link_banner_bawah'] ?? '')) ?>"
                                placeholder="https://..."
                                class="form-kontrol"
                                data-no-format
                            >
                        </div>
                        <?php if ($urlBannerBawah !== ''): ?>
                            <label style="display: inline-flex; align-items: center; gap: 6px; margin-top: 8px; font-size: 12px; color: #dc2626; cursor: pointer;">
                                <input type="checkbox" name="hapus_banner_bawah" value="1">
                                <span>Hapus banner bawah saat ini</span>
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: Pengaturan Publikasi & Gambar Utama Sampul -->
        <div style="display: flex; flex-direction: column; gap: 18px;">
            <div class="kartu">
                <div class="kartu-header">
                    <div>
                        <div class="kartu-judul">Pengaturan Publikasi</div>
                        <div class="kartu-sub">Status tayang, kategori, &amp; jadwal</div>
                    </div>
                </div>

                <div class="form-grup">
                    <label for="selectStatusBerita" class="form-label">Status Publikasi</label>
                    <?php $statusVal = (string) old('status', $berita['status'] ?? 'terbit'); ?>
                    <select id="selectStatusBerita" name="status" class="form-kontrol">
                        <option value="terbit" <?= $statusVal === 'terbit' ? 'selected' : '' ?>>Terbit (Tampil di Portal)</option>
                        <option value="draft" <?= $statusVal === 'draft' ? 'selected' : '' ?>>Draft (Konsep Tersimpan)</option>
                        <option value="arsip" <?= $statusVal === 'arsip' ? 'selected' : '' ?>>Arsip (Disembunyikan)</option>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="selectKategoriBerita" class="form-label">Kategori Berita</label>
                    <?php $katVal = (string) old('kategori', $berita['kategori'] ?? 'Berita Gampong'); ?>
                    <select id="selectKategoriBerita" name="kategori" class="form-kontrol">
                        <?php foreach (($daftarKategori ?? []) as $kat): ?>
                            <option value="<?= esc($kat) ?>" <?= $katVal === $kat ? 'selected' : '' ?>><?= esc($kat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="inputTanggalTerbit" class="form-label">Tanggal &amp; Waktu Terbit</label>
                    <input
                        type="datetime-local"
                        id="inputTanggalTerbit"
                        name="tanggal_terbit"
                        value="<?= esc(old('tanggal_terbit', $nilaiTanggalDefault)) ?>"
                        class="form-kontrol"
                        data-no-format
                    >
                </div>

                <div class="form-grup">
                    <label for="inputPenulisBerita" class="form-label">Nama Penulis / Redaksi</label>
                    <input
                        type="text"
                        id="inputPenulisBerita"
                        name="penulis"
                        value="<?= esc(old('penulis', $berita['penulis'] ?? ($adminLogin['nama_lengkap'] ?? 'Admin ' . $sebutan))) ?>"
                        class="form-kontrol input-nama-gelar"
                    >
                </div>

                <div style="display: flex; flex-direction: column; gap: 9px; padding: 10px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 14px;">
                    <?php
                    $cekUnggulan = (int) old('unggulan', (string) ($berita['unggulan'] ?? 0)) === 1;
                    $cekKomentar = (int) old('izinkan_komentar', (string) ($berita['izinkan_komentar'] ?? 1)) === 1;
                    ?>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--warna-teks); cursor: pointer;">
                        <input type="checkbox" name="unggulan" value="1" <?= $cekUnggulan ? 'checked' : '' ?>>
                        <span>Jadikan Berita Headline / Utama</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--warna-teks-sekunder); cursor: pointer;">
                        <input type="checkbox" name="izinkan_komentar" value="1" <?= $cekKomentar ? 'checked' : '' ?>>
                        <span>Izinkan Tanggapan Warga</span>
                    </label>
                </div>

                <div class="grup-tombol" style="display: flex; flex-direction: column; gap: 8px;">
                    <button type="submit" class="tombol tombol-utama" style="width: 100%; justify-content: center;">
                        <?= $isEdit ? 'Simpan Perubahan Berita' : 'Terbitkan & Simpan Berita' ?>
                    </button>
                    <a href="<?= site_url('admin/berita') ?>" class="tombol tombol-netral" style="width: 100%; justify-content: center;">
                        Batal
                    </a>
                </div>
            </div>

            <!-- GAMBAR UTAMA / SAMPUL BERITA (+ CROP) -->
            <div class="kartu">
                <div class="kartu-header">
                    <div>
                        <div class="kartu-judul">Gambar Utama / Sampul</div>
                        <div class="kartu-sub">Thumbnail utama berita (Wajib Crop)</div>
                    </div>
                </div>

                <div class="upload-crop-box">
                    <img
                        id="previewGambarUtama"
                        src="<?= esc($urlSampul) ?>"
                        alt="Pratinjau Gambar Utama"
                        class="upload-crop-preview"
                        style="<?= $urlSampul !== '' ? '' : 'display: none;' ?>"
                    >
                    <input type="file" id="inputGambarUtama" name="gambar_utama" accept="image/*" style="display: none;">
                    <input type="hidden" id="croppedGambarUtama" name="gambar_utama_cropped" value="">

                    <button type="button" class="tombol tombol-utama tombol-kecil" id="btnPilihGambarUtama">
                        Pilih &amp; Crop Gambar Utama
                    </button>
                    <div style="font-size: 11.5px; color: var(--warna-redup); margin-top: 6px;">
                        Format JPG, PNG, atau WEBP &bull; Rasio ideal 16:9
                    </div>
                </div>

                <div class="form-grup" style="margin-top: 12px; margin-bottom: 0;">
                    <label for="inputKetGambar" class="form-label">Keterangan Foto Sampul (Caption)</label>
                    <input
                        type="text"
                        id="inputKetGambar"
                        name="keterangan_gambar"
                        value="<?= esc(old('keterangan_gambar', $berita['keterangan_gambar'] ?? '')) ?>"
                        placeholder="Contoh: Suasana musyawarah di meunasah..."
                        class="form-kontrol"
                        data-no-format
                    >
                </div>

                <?php if ($urlSampul !== ''): ?>
                    <label style="display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; font-size: 12px; color: #dc2626; cursor: pointer;">
                        <input type="checkbox" name="hapus_gambar_utama" value="1">
                        <span>Hapus gambar sampul saat ini</span>
                    </label>
                <?php endif; ?>
            </div>
        </div>
    </div>
</form>

<!-- INPUT FILE TERSEMBUNYI UNTUK MEDIA EDITOR HEAD MENU -->
<input type="file" id="inputFileEditorCrop" accept="image/*" style="display: none;">

<!-- MODAL CROPPER INTERAKTIF UNIVERSAL -->
<div id="modalCropperBerita" class="cropper-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="judulModalCropper">
    <div class="cropper-modal-dialog">
        <div class="cropper-modal-header">
            <div>
                <h3 id="judulModalCropper" style="margin: 0; font-size: 1rem; font-weight: 700; color: #0f172a;">
                    Potong &amp; Sesuaikan Gambar (Crop)
                </h3>
                <div id="subJudulModalCropper" style="font-size: 12px; color: #64748b; margin-top: 2px;">
                    Geser kotak seleksi atau tarik sudut kotak untuk menentukan area gambar yang akan ditampilkan
                </div>
            </div>
            <button type="button" id="btnTutupCropperAtas" class="tombol tombol-netral tombol-kecil">&times; Tutup</button>
        </div>

        <div class="cropper-stage-wrap">
            <canvas id="canvasCropperInteraktif" width="760" height="400"></canvas>
        </div>

        <div class="cropper-toolbar">
            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                <span style="font-size: 12px; font-weight: 700; color: #334155;">Rasio:</span>
                <button type="button" class="ed-btn crop-ratio-btn aktif" data-ratio="free">Bebas</button>
                <button type="button" class="ed-btn crop-ratio-btn" data-ratio="1.7778">16:9 Berita</button>
                <button type="button" class="ed-btn crop-ratio-btn" data-ratio="1.3333">4:3 Foto</button>
                <button type="button" class="ed-btn crop-ratio-btn" data-ratio="1">1:1 Kotak</button>
                <button type="button" class="ed-btn crop-ratio-btn" data-ratio="3">3:1 Banner</button>
                <button type="button" class="ed-btn crop-ratio-btn" data-ratio="4">4:1 Iklan</button>
            </div>

            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <label style="display: inline-flex; align-items: center; gap: 5px; font-size: 12px; color: #334155; font-weight: 600;">
                    <span>Zoom</span>
                    <input type="range" id="rangeZoomCropper" min="0.5" max="2.5" step="0.05" value="1" style="width: 90px;">
                </label>
                <button type="button" class="ed-btn" id="btnCropPutarKiri" title="Putar Kiri 90°">&#8634;</button>
                <button type="button" class="ed-btn" id="btnCropPutarKanan" title="Putar Kanan 90°">&#8635;</button>
                <button type="button" class="ed-btn" id="btnCropBalikH" title="Balik Horizontal">&#8644;</button>
                <select id="selectFormatCrop" class="ed-select" title="Format Hasil">
                    <option value="image/webp">WEBP (Ringan)</option>
                    <option value="image/jpeg">JPG</option>
                    <option value="image/png">PNG (Transparan)</option>
                </select>
            </div>
        </div>

        <!-- OPSI TAMBAHAN KHUSUS SAAT SISIPKAN GAMBAR / BANNER / IKLAN KE EDITOR -->
        <div id="panelOpsiMediaEditor" class="cropper-extra-fields">
            <div id="opsiGambarEditor" style="display: none;">
                <div class="grid-2">
                    <div class="form-grup" style="margin-bottom: 0;">
                        <label for="inputCaptionMediaEditor" class="form-label">Keterangan Gambar / Caption (Opsional)</label>
                        <input type="text" id="inputCaptionMediaEditor" class="form-kontrol" placeholder="Keterangan di bawah gambar..." data-no-format>
                    </div>
                    <div class="form-grup" style="margin-bottom: 0;">
                        <label for="selectLebarMediaEditor" class="form-label">Ukuran Tampilan di Artikel</label>
                        <select id="selectLebarMediaEditor" class="form-kontrol">
                            <option value="100%">Lebar Penuh (100%)</option>
                            <option value="75%">Sedang (75% Tengah)</option>
                            <option value="50%">Setengah Kolom (50% Tengah)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div id="opsiBannerEditor" style="display: none;">
                <div class="grid-2">
                    <div class="form-grup" style="margin-bottom: 0;">
                        <label for="inputJudulBannerEditor" class="form-label">Teks / Judul Banner (Opsional)</label>
                        <input type="text" id="inputJudulBannerEditor" class="form-kontrol" placeholder="Contoh: Pengumuman Musyawarah Gampong" data-no-format>
                    </div>
                    <div class="form-grup" style="margin-bottom: 0;">
                        <label for="inputLinkBannerEditor" class="form-label">Link Tujuan Saat Banner Diklik (Opsional)</label>
                        <input type="url" id="inputLinkBannerEditor" class="form-kontrol" placeholder="https://..." data-no-format>
                    </div>
                </div>
            </div>

            <div id="opsiIklanEditor" style="display: none;">
                <div class="grid-3">
                    <div class="form-grup" style="margin-bottom: 0;">
                        <label for="inputLabelIklanEditor" class="form-label">Label Sponsor / Iklan</label>
                        <input type="text" id="inputLabelIklanEditor" class="form-kontrol" value="INFORMASI SPONSOR / IKLAN" data-no-format>
                    </div>
                    <div class="form-grup" style="margin-bottom: 0;">
                        <label for="inputJudulIklanEditor" class="form-label">Judul Promo / Ajakan (Opsional)</label>
                        <input type="text" id="inputJudulIklanEditor" class="form-kontrol" placeholder="Contoh: Dukung Produk UMKM Lokal" data-no-format>
                    </div>
                    <div class="form-grup" style="margin-bottom: 0;">
                        <label for="inputLinkIklanEditor" class="form-label">URL Tujuan &amp; Teks Tombol</label>
                        <div style="display: flex; gap: 6px;">
                            <input type="url" id="inputLinkIklanEditor" class="form-kontrol" placeholder="https://..." data-no-format>
                            <input type="text" id="inputCtaIklanEditor" class="form-kontrol" value="Selengkapnya" style="max-width: 115px;" data-no-format>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="cropper-modal-footer">
            <div id="infoDimensiCrop" style="font-size: 12px; font-weight: 600; color: #475569;">
                Dimensi Potongan: -
            </div>
            <div class="grup-tombol">
                <button type="button" id="btnBatalCropper" class="tombol tombol-netral">Batal</button>
                <button type="button" id="btnTerapkanCropper" class="tombol tombol-utama">
                    Terapkan Potongan &amp; Gunakan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    function initModulFormBerita() {
        const formBerita = document.getElementById('formBeritaUtama');
        if (!formBerita || formBerita.dataset.terpasang === '1') {
            return;
        }
        formBerita.dataset.terpasang = '1';

        const csrfTokenName = <?= json_encode(csrf_token()) ?>;
        const urlUploadMedia = <?= json_encode(site_url('admin/berita/upload-media')) ?>;

        const inputJudul     = document.getElementById('inputJudulBerita');
        const inputSlug      = document.getElementById('inputSlugBerita');
        const editorVisual   = document.getElementById('editorVisualKonten');
        const textareaHtml   = document.getElementById('textareaKontenHtml');
        const btnToggleHtml  = document.getElementById('btnToggleModeHtml');
        const statusMode     = document.getElementById('statusModeEditor');
        const infoKata       = document.getElementById('infoJumlahKataEditor');

        let modeHtmlAktif = false;
        let savedRange    = null;

        // 1. Auto-slug dari judul (khusus berita baru atau saat slug masih kosong)
        let slugDieditManual = inputSlug && inputSlug.value.trim() !== '';
        if (inputSlug) {
            inputSlug.addEventListener('input', function () {
                slugDieditManual = this.value.trim() !== '';
            });
        }
        if (inputJudul && inputSlug) {
            inputJudul.addEventListener('input', function () {
                if (slugDieditManual) return;
                inputSlug.value = this.value
                    .toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .trim()
                    .replace(/[\s-]+/g, '-')
                    .slice(0, 200);
            });
        }

        // 2. Sinkronisasi Visual <-> Source HTML & Hitung Kata
        function perbaruiStatistikKata() {
            const teks = (modeHtmlAktif ? textareaHtml.value.replace(/<[^>]*>/g, ' ') : editorVisual.innerText) || '';
            const kata = teks.trim().split(/\s+/).filter(Boolean).length;
            if (infoKata) {
                infoKata.textContent = kata + ' kata';
            }
        }

        function sinkronKeTextarea() {
            if (!modeHtmlAktif) {
                textareaHtml.value = editorVisual.innerHTML;
            }
            perbaruiStatistikKata();
        }

        function sinkronKeVisual() {
            editorVisual.innerHTML = textareaHtml.value;
            perbaruiStatistikKata();
        }

        editorVisual.addEventListener('input', sinkronKeTextarea);
        textareaHtml.addEventListener('input', perbaruiStatistikKata);
        perbaruiStatistikKata();

        // Simpan posisi kursor di dalam editor sebelum tombol head menu diklik
        function simpanPosisiKursor() {
            const sel = window.getSelection();
            if (sel && sel.rangeCount > 0) {
                const range = sel.getRangeAt(0);
                if (editorVisual.contains(range.commonAncestorContainer)) {
                    savedRange = range.cloneRange();
                }
            }
        }

        editorVisual.addEventListener('keyup', simpanPosisiKursor);
        editorVisual.addEventListener('mouseup', simpanPosisiKursor);
        editorVisual.addEventListener('focus', simpanPosisiKursor);

        function sisipkanHtmlKeEditor(htmlBaru) {
            if (modeHtmlAktif) {
                const pos = textareaHtml.selectionStart || textareaHtml.value.length;
                const awal = textareaHtml.value.slice(0, pos);
                const akhir = textareaHtml.value.slice(pos);
                textareaHtml.value = awal + '\n' + htmlBaru + '\n' + akhir;
                perbaruiStatistikKata();
                return;
            }

            editorVisual.focus();
            const sel = window.getSelection();
            if (savedRange) {
                sel.removeAllRanges();
                sel.addRange(savedRange);
            }

            const berhasil = document.execCommand('insertHTML', false, htmlBaru);
            if (!berhasil) {
                editorVisual.insertAdjacentHTML('beforeend', htmlBaru);
            }
            sinkronKeTextarea();
            simpanPosisiKursor();
        }

        // 3. Perintah Head Menu Toolbar Formatting
        document.querySelectorAll('#headMenuEditor [data-cmd]').forEach(function (btn) {
            btn.addEventListener('mousedown', function (e) {
                e.preventDefault();
                if (modeHtmlAktif) return;
                const cmd = this.getAttribute('data-cmd');
                editorVisual.focus();
                document.execCommand(cmd, false, null);
                sinkronKeTextarea();
            });
        });

        const selectBlok = document.getElementById('selectFormatBlok');
        if (selectBlok) {
            selectBlok.addEventListener('change', function () {
                if (modeHtmlAktif) return;
                editorVisual.focus();
                document.execCommand('formatBlock', false, '<' + this.value + '>');
                sinkronKeTextarea();
            });
        }

        const inputWarnaTeks = document.getElementById('inputWarnaTeks');
        if (inputWarnaTeks) {
            inputWarnaTeks.addEventListener('input', function () {
                if (modeHtmlAktif) return;
                editorVisual.focus();
                document.execCommand('foreColor', false, this.value);
                sinkronKeTextarea();
            });
        }

        const inputWarnaStabilo = document.getElementById('inputWarnaStabilo');
        if (inputWarnaStabilo) {
            inputWarnaStabilo.addEventListener('input', function () {
                if (modeHtmlAktif) return;
                editorVisual.focus();
                document.execCommand('hiliteColor', false, this.value);
                sinkronKeTextarea();
            });
        }

        // Sisipkan Link
        const btnLink = document.getElementById('btnSisipkanTautan');
        if (btnLink) {
            btnLink.addEventListener('click', function () {
                simpanPosisiKursor();
                const url = window.prompt('Masukkan alamat URL tautan (contoh: https://...):', 'https://');
                if (!url || url === 'https://') return;
                if (modeHtmlAktif) {
                    sisipkanHtmlKeEditor('<a href="' + url.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener">' + url + '</a>');
                } else {
                    editorVisual.focus();
                    if (savedRange) {
                        const sel = window.getSelection();
                        sel.removeAllRanges();
                        sel.addRange(savedRange);
                    }
                    document.execCommand('createLink', false, url);
                    sinkronKeTextarea();
                }
            });
        }

        // Sisipkan Tabel
        const btnTabel = document.getElementById('btnSisipkanTabel');
        if (btnTabel) {
            btnTabel.addEventListener('click', function () {
                simpanPosisiKursor();
                const baris = Math.min(20, Math.max(1, parseInt(window.prompt('Jumlah baris tabel:', '3') || '0', 10)));
                const kolom = Math.min(10, Math.max(1, parseInt(window.prompt('Jumlah kolom tabel:', '3') || '0', 10)));
                if (!baris || !kolom) return;

                let html = '<table><thead><tr>';
                for (let c = 1; c <= kolom; c++) {
                    html += '<th>Judul Kolom ' + c + '</th>';
                }
                html += '</tr></thead><tbody>';
                for (let r = 1; r < baris; r++) {
                    html += '<tr>';
                    for (let c = 1; c <= kolom; c++) {
                        html += '<td>Isi data</td>';
                    }
                    html += '</tr>';
                }
                html += '</tbody></table><p><br></p>';
                sisipkanHtmlKeEditor(html);
            });
        }

        // Sisipkan Video YouTube / Embed
        const btnVideo = document.getElementById('btnSisipkanVideo');
        if (btnVideo) {
            btnVideo.addEventListener('click', function () {
                simpanPosisiKursor();
                const url = window.prompt('Tempel tautan YouTube atau URL video embed:');
                if (!url) return;

                let embedUrl = url.trim();
                const ytMatch = embedUrl.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([A-Za-z0-9_-]{6,})/);
                if (ytMatch) {
                    embedUrl = 'https://www.youtube.com/embed/' + ytMatch[1];
                }

                const html =
                    '<div class="berita-video-embed" style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:10px;margin:16px 0;background:#0f172a;">' +
                        '<iframe src="' + embedUrl.replace(/"/g, '&quot;') + '" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allowfullscreen loading="lazy"></iframe>' +
                    '</div><p><br></p>';
                sisipkanHtmlKeEditor(html);
            });
        }

        // Sisipkan Kotak Info / Callout
        const btnCallout = document.getElementById('btnSisipkanCallout');
        if (btnCallout) {
            btnCallout.addEventListener('click', function () {
                simpanPosisiKursor();
                const html =
                    '<div class="berita-callout-box" style="margin:16px 0;padding:14px 16px;background:#f0fdfa;border:1px solid #99f6e4;border-left:4px solid #0f766e;border-radius:8px;">' +
                        '<strong style="display:block;color:#0f766e;margin-bottom:4px;">Informasi Penting</strong>' +
                        '<span>Tulis ringkasan pengumuman, jadwal, atau catatan penting di dalam kotak ini...</span>' +
                    '</div><p><br></p>';
                sisipkanHtmlKeEditor(html);
            });
        }

        // Toggle Mode Visual <-> Kode HTML
        if (btnToggleHtml) {
            btnToggleHtml.addEventListener('click', function () {
                modeHtmlAktif = !modeHtmlAktif;
                if (modeHtmlAktif) {
                    textareaHtml.value = editorVisual.innerHTML;
                    editorVisual.style.display = 'none';
                    textareaHtml.style.display = 'block';
                    this.classList.add('aktif');
                    if (statusMode) {
                        statusMode.textContent = 'Mode Kode HTML Aktif • Anda dapat mengedit tag HTML, CSS inline, banner, atau skrip iklan secara langsung';
                    }
                } else {
                    sinkronKeVisual();
                    textareaHtml.style.display = 'none';
                    editorVisual.style.display = 'block';
                    this.classList.remove('aktif');
                    if (statusMode) {
                        statusMode.textContent = 'Mode Visual Aktif • Mendukung elemen HTML penuh, gambar, banner, & blok iklan';
                    }
                }
            });
        }

        formBerita.addEventListener('submit', function () {
            if (!modeHtmlAktif) {
                textareaHtml.value = editorVisual.innerHTML;
            }
        });

        // ======================================================================
        // 4. SISTEM CROPPER INTERAKTIF UNIVERSAL (UNTUK SEMUA UPLOAD GAMBAR)
        // ======================================================================
        const modalCrop       = document.getElementById('modalCropperBerita');
        const judulModalCrop  = document.getElementById('judulModalCropper');
        const canvas          = document.getElementById('canvasCropperInteraktif');
        const ctx             = canvas.getContext('2d');
        const rangeZoom       = document.getElementById('rangeZoomCropper');
        const selectFormat    = document.getElementById('selectFormatCrop');
        const infoDimensi     = document.getElementById('infoDimensiCrop');
        const btnTerapkanCrop = document.getElementById('btnTerapkanCropper');
        const btnBatalCrop    = document.getElementById('btnBatalCropper');
        const btnTutupAtas    = document.getElementById('btnTutupCropperAtas');

        const panelOpsiEditor = document.getElementById('panelOpsiMediaEditor');
        const opsiGambarEd    = document.getElementById('opsiGambarEditor');
        const opsiBannerEd    = document.getElementById('opsiBannerEditor');
        const opsiIklanEd     = document.getElementById('opsiIklanEditor');

        let cropState = {
            target: '', // cover | banner_atas | banner_bawah | editor_gambar | editor_banner | editor_iklan
            img: null,
            zoom: 1,
            rotate: 0,
            flipH: 1,
            aspectRatio: null, // null = free
            box: { x: 80, y: 40, w: 600, h: 320 },
            dragMode: null, // 'move' | 'nw' | 'ne' | 'sw' | 'se'
            startMouse: { x: 0, y: 0 },
            startBox: { x: 0, y: 0, w: 0, h: 0 },
            drawRect: { x: 0, y: 0, w: 0, h: 0 }
        };

        function setRasioAktif(ratioStr) {
            document.querySelectorAll('.crop-ratio-btn').forEach(function (b) {
                b.classList.toggle('aktif', b.getAttribute('data-ratio') === ratioStr);
            });
            cropState.aspectRatio = ratioStr === 'free' ? null : parseFloat(ratioStr);
            if (cropState.aspectRatio) {
                let w = Math.min(canvas.width - 80, 560);
                let h = Math.round(w / cropState.aspectRatio);
                if (h > canvas.height - 60) {
                    h = canvas.height - 60;
                    w = Math.round(h * cropState.aspectRatio);
                }
                cropState.box = {
                    x: Math.round((canvas.width - w) / 2),
                    y: Math.round((canvas.height - h) / 2),
                    w: w,
                    h: h
                };
            }
            gambarCanvasCropper();
        }

        document.querySelectorAll('.crop-ratio-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setRasioAktif(this.getAttribute('data-ratio'));
            });
        });

        function buatKanvasGambarTertransformasi() {
            const img = cropState.img;
            if (!img) return null;

            const sudut = ((cropState.rotate % 360) + 360) % 360;
            const tukar = sudut === 90 || sudut === 270;
            const off   = document.createElement('canvas');
            off.width   = tukar ? img.naturalHeight : img.naturalWidth;
            off.height  = tukar ? img.naturalWidth : img.naturalHeight;

            const octx = off.getContext('2d');
            octx.translate(off.width / 2, off.height / 2);
            octx.rotate((sudut * Math.PI) / 180);
            octx.scale(cropState.flipH, 1);
            octx.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2);
            return off;
        }

        function gambarCanvasCropper() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            const off = buatKanvasGambarTertransformasi();
            if (!off) return;

            const skalaDasar = Math.min((canvas.width - 40) / off.width, (canvas.height - 40) / off.height);
            const skalaTotal = skalaDasar * cropState.zoom;
            const drawW      = off.width * skalaTotal;
            const drawH      = off.height * skalaTotal;
            const drawX      = (canvas.width - drawW) / 2;
            const drawY      = (canvas.height - drawH) / 2;

            cropState.drawRect = { x: drawX, y: drawY, w: drawW, h: drawH, scale: skalaTotal, srcW: off.width, srcH: off.height };

            ctx.drawImage(off, drawX, drawY, drawW, drawH);

            // Overlay gelap di luar kotak seleksi
            const b = cropState.box;
            ctx.fillStyle = 'rgba(15, 23, 42, 0.62)';
            ctx.fillRect(0, 0, canvas.width, b.y);
            ctx.fillRect(0, b.y + b.h, canvas.width, canvas.height - (b.y + b.h));
            ctx.fillRect(0, b.y, b.x, b.h);
            ctx.fillRect(b.x + b.w, b.y, canvas.width - (b.x + b.w), b.h);

            // Garis batas seleksi & grid 3x3
            ctx.strokeStyle = '#14b8a6';
            ctx.lineWidth = 2;
            ctx.strokeRect(b.x, b.y, b.w, b.h);

            ctx.strokeStyle = 'rgba(255, 255, 255, 0.35)';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(b.x + b.w / 3, b.y);
            ctx.lineTo(b.x + b.w / 3, b.y + b.h);
            ctx.moveTo(b.x + (2 * b.w) / 3, b.y);
            ctx.lineTo(b.x + (2 * b.w) / 3, b.y + b.h);
            ctx.moveTo(b.x, b.y + b.h / 3);
            ctx.lineTo(b.x + b.w, b.y + b.h / 3);
            ctx.moveTo(b.x, b.y + (2 * b.h) / 3);
            ctx.lineTo(b.x + b.w, b.y + (2 * b.h) / 3);
            ctx.stroke();

            // 4 Titik Sudut Handle
            const sudutList = [
                [b.x, b.y],
                [b.x + b.w, b.y],
                [b.x, b.y + b.h],
                [b.x + b.w, b.y + b.h]
            ];
            ctx.fillStyle = '#ffffff';
            ctx.strokeStyle = '#0f766e';
            ctx.lineWidth = 2;
            sudutList.forEach(function (pt) {
                ctx.fillRect(pt[0] - 5, pt[1] - 5, 10, 10);
                ctx.strokeRect(pt[0] - 5, pt[1] - 5, 10, 10);
            });

            // Hitung dimensi piksel asli hasil potongan
            const outW = Math.max(1, Math.round(b.w / skalaTotal));
            const outH = Math.max(1, Math.round(b.h / skalaTotal));
            if (infoDimensi) {
                infoDimensi.textContent = 'Dimensi Output: ' + outW + ' × ' + outH + ' px';
            }
        }

        function posisiPointerCanvas(e) {
            const rect = canvas.getBoundingClientRect();
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;
            return {
                x: ((clientX - rect.left) / rect.width) * canvas.width,
                y: ((clientY - rect.top) / rect.height) * canvas.height
            };
        }

        function deteksiHandle(pt) {
            const b = cropState.box;
            const tol = 14;
            if (Math.abs(pt.x - b.x) <= tol && Math.abs(pt.y - b.y) <= tol) return 'nw';
            if (Math.abs(pt.x - (b.x + b.w)) <= tol && Math.abs(pt.y - b.y) <= tol) return 'ne';
            if (Math.abs(pt.x - b.x) <= tol && Math.abs(pt.y - (b.y + b.h)) <= tol) return 'sw';
            if (Math.abs(pt.x - (b.x + b.w)) <= tol && Math.abs(pt.y - (b.y + b.h)) <= tol) return 'se';
            if (pt.x >= b.x && pt.x <= b.x + b.w && pt.y >= b.y && pt.y <= b.y + b.h) return 'move';
            return null;
        }

        function mulaiDragCrop(e) {
            const pt = posisiPointerCanvas(e);
            const mode = deteksiHandle(pt);
            if (!mode) return;
            e.preventDefault();
            cropState.dragMode = mode;
            cropState.startMouse = pt;
            cropState.startBox = Object.assign({}, cropState.box);
        }

        function gerakDragCrop(e) {
            if (!cropState.dragMode) {
                if (!e.touches) {
                    const hover = deteksiHandle(posisiPointerCanvas(e));
                    canvas.style.cursor = hover === 'move' ? 'move' : (hover ? 'nwse-resize' : 'crosshair');
                }
                return;
            }
            e.preventDefault();
            const pt = posisiPointerCanvas(e);
            const dx = pt.x - cropState.startMouse.x;
            const dy = pt.y - cropState.startMouse.y;
            const sb = cropState.startBox;
            const minSize = 40;

            if (cropState.dragMode === 'move') {
                cropState.box.x = Math.max(0, Math.min(canvas.width - sb.w, sb.x + dx));
                cropState.box.y = Math.max(0, Math.min(canvas.height - sb.h, sb.y + dy));
            } else {
                let nx = sb.x, ny = sb.y, nw = sb.w, nh = sb.h;
                if (cropState.dragMode === 'se') {
                    nw = Math.max(minSize, Math.min(canvas.width - sb.x, sb.w + dx));
                    nh = cropState.aspectRatio ? Math.round(nw / cropState.aspectRatio) : Math.max(minSize, Math.min(canvas.height - sb.y, sb.h + dy));
                } else if (cropState.dragMode === 'sw') {
                    nw = Math.max(minSize, sb.w - dx);
                    nx = sb.x + (sb.w - nw);
                    nh = cropState.aspectRatio ? Math.round(nw / cropState.aspectRatio) : Math.max(minSize, sb.h + dy);
                } else if (cropState.dragMode === 'ne') {
                    nw = Math.max(minSize, sb.w + dx);
                    nh = cropState.aspectRatio ? Math.round(nw / cropState.aspectRatio) : Math.max(minSize, sb.h - dy);
                    ny = sb.y + (sb.h - nh);
                } else if (cropState.dragMode === 'nw') {
                    nw = Math.max(minSize, sb.w - dx);
                    nx = sb.x + (sb.w - nw);
                    nh = cropState.aspectRatio ? Math.round(nw / cropState.aspectRatio) : Math.max(minSize, sb.h - dy);
                    ny = sb.y + (sb.h - nh);
                }
                if (nx >= 0 && ny >= 0 && nx + nw <= canvas.width && ny + nh <= canvas.height && nw >= minSize && nh >= minSize) {
                    cropState.box = { x: nx, y: ny, w: nw, h: nh };
                }
            }
            gambarCanvasCropper();
        }

        function selesaiDragCrop() {
            cropState.dragMode = null;
        }

        canvas.addEventListener('mousedown', mulaiDragCrop);
        window.addEventListener('mousemove', gerakDragCrop);
        window.addEventListener('mouseup', selesaiDragCrop);
        canvas.addEventListener('touchstart', mulaiDragCrop, { passive: false });
        window.addEventListener('touchmove', gerakDragCrop, { passive: false });
        window.addEventListener('touchend', selesaiDragCrop);

        if (rangeZoom) {
            rangeZoom.addEventListener('input', function () {
                cropState.zoom = parseFloat(this.value) || 1;
                gambarCanvasCropper();
            });
        }
        document.getElementById('btnCropPutarKiri').addEventListener('click', function () {
            cropState.rotate -= 90;
            gambarCanvasCropper();
        });
        document.getElementById('btnCropPutarKanan').addEventListener('click', function () {
            cropState.rotate += 90;
            gambarCanvasCropper();
        });
        document.getElementById('btnCropBalikH').addEventListener('click', function () {
            cropState.flipH *= -1;
            gambarCanvasCropper();
        });

        function tutupModalCropper() {
            modalCrop.classList.remove('terbuka');
            cropState.img = null;
        }
        btnBatalCrop.addEventListener('click', tutupModalCropper);
        btnTutupAtas.addEventListener('click', tutupModalCropper);

        function bukaModalCropperDenganFile(file, targetMode) {
            if (!file || !file.type.startsWith('image/')) {
                if (typeof window.tampilkanToast === 'function') {
                    window.tampilkanToast('Pilih berkas gambar yang valid (JPG, PNG, WEBP, GIF).', 'peringatan');
                }
                return;
            }

            const reader = new FileReader();
            reader.onload = function (ev) {
                const img = new Image();
                img.onload = function () {
                    cropState.target = targetMode;
                    cropState.img    = img;
                    cropState.zoom   = 1;
                    cropState.rotate = 0;
                    cropState.flipH  = 1;
                    if (rangeZoom) rangeZoom.value = '1';

                    // Atur rasio bawaan dan judul modal sesuai target upload
                    panelOpsiEditor.style.display = 'none';
                    opsiGambarEd.style.display    = 'none';
                    opsiBannerEd.style.display    = 'none';
                    opsiIklanEd.style.display     = 'none';

                    if (targetMode === 'cover') {
                        judulModalCrop.textContent = 'Crop Gambar Utama / Sampul Berita';
                        setRasioAktif('1.7778');
                    } else if (targetMode === 'banner_atas') {
                        judulModalCrop.textContent = 'Crop Banner Atas Artikel';
                        setRasioAktif('3');
                    } else if (targetMode === 'banner_bawah') {
                        judulModalCrop.textContent = 'Crop Banner Bawah / Iklan Sponsor';
                        setRasioAktif('3');
                    } else if (targetMode === 'editor_gambar') {
                        judulModalCrop.textContent = 'Crop & Sisipkan Gambar ke Dalam Berita';
                        panelOpsiEditor.style.display = 'block';
                        opsiGambarEd.style.display    = 'block';
                        setRasioAktif('free');
                    } else if (targetMode === 'editor_banner') {
                        judulModalCrop.textContent = 'Crop & Sisipkan Banner ke Dalam Berita';
                        panelOpsiEditor.style.display = 'block';
                        opsiBannerEd.style.display    = 'block';
                        setRasioAktif('3');
                    } else if (targetMode === 'editor_iklan') {
                        judulModalCrop.textContent = 'Crop & Sisipkan Blok Iklan / Promo ke Dalam Berita';
                        panelOpsiEditor.style.display = 'block';
                        opsiIklanEd.style.display     = 'block';
                        setRasioAktif('4');
                    }

                    modalCrop.classList.add('terbuka');
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        }

        // Hubungkan 3 tombol upload sidebar (Sampul, Banner Atas, Banner Bawah)
        function kaitkanInputCropSidebar(idTombol, idInputFile, targetMode) {
            const btn = document.getElementById(idTombol);
            const inp = document.getElementById(idInputFile);
            if (!btn || !inp) return;

            btn.addEventListener('click', function () {
                inp.value = '';
                inp.click();
            });
            inp.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    bukaModalCropperDenganFile(this.files[0], targetMode);
                }
            });
        }

        kaitkanInputCropSidebar('btnPilihGambarUtama', 'inputGambarUtama', 'cover');
        kaitkanInputCropSidebar('btnPilihBannerAtas', 'inputBannerAtas', 'banner_atas');
        kaitkanInputCropSidebar('btnPilihBannerBawah', 'inputBannerBawah', 'banner_bawah');

        // Hubungkan 3 tombol di Head Menu Editor (Upload Gambar, Sisipkan Banner, Sisipkan Iklan)
        const inputFileEditor = document.getElementById('inputFileEditorCrop');
        let targetEditorSaatIni = 'editor_gambar';

        function picuUploadHeadMenu(targetMode) {
            simpanPosisiKursor();
            targetEditorSaatIni = targetMode;
            inputFileEditor.value = '';
            inputFileEditor.click();
        }

        document.getElementById('btnHeadUploadGambar').addEventListener('click', function () {
            picuUploadHeadMenu('editor_gambar');
        });
        document.getElementById('btnHeadUploadBanner').addEventListener('click', function () {
            picuUploadHeadMenu('editor_banner');
        });
        document.getElementById('btnHeadUploadIklan').addEventListener('click', function () {
            picuUploadHeadMenu('editor_iklan');
        });

        inputFileEditor.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                bukaModalCropperDenganFile(this.files[0], targetEditorSaatIni);
            }
        });

        // Ekspor hasil crop dan terapkan ke form atau unggah langsung ke editor
        btnTerapkanCrop.addEventListener('click', async function () {
            const off = buatKanvasGambarTertransformasi();
            if (!off) return;

            const dr = cropState.drawRect;
            const b  = cropState.box;

            const srcX = Math.max(0, (b.x - dr.x) / dr.scale);
            const srcY = Math.max(0, (b.y - dr.y) / dr.scale);
            const srcW = Math.max(10, Math.min(off.width - srcX, b.w / dr.scale));
            const srcH = Math.max(10, Math.min(off.height - srcY, b.h / dr.scale));

            const maxLebar = 1600;
            const rasioSkala = srcW > maxLebar ? maxLebar / srcW : 1;
            const outW = Math.round(srcW * rasioSkala);
            const outH = Math.round(srcH * rasioSkala);

            const outCanvas = document.createElement('canvas');
            outCanvas.width = outW;
            outCanvas.height = outH;
            const octx = outCanvas.getContext('2d');
            octx.drawImage(off, srcX, srcY, srcW, srcH, 0, 0, outW, outH);

            const mime = selectFormat ? selectFormat.value : 'image/webp';
            const dataUrl = outCanvas.toDataURL(mime, 0.90);

            // Jika target adalah Sampul / Banner Atas / Banner Bawah
            if (['cover', 'banner_atas', 'banner_bawah'].includes(cropState.target)) {
                const mapTarget = {
                    cover: { prev: 'previewGambarUtama', hid: 'croppedGambarUtama' },
                    banner_atas: { prev: 'previewBannerAtas', hid: 'croppedBannerAtas' },
                    banner_bawah: { prev: 'previewBannerBawah', hid: 'croppedBannerBawah' }
                }[cropState.target];

                const prevEl = document.getElementById(mapTarget.prev);
                const hidEl  = document.getElementById(mapTarget.hid);
                if (prevEl) {
                    prevEl.src = dataUrl;
                    prevEl.style.display = 'block';
                }
                if (hidEl) {
                    hidEl.value = dataUrl;
                }
                tutupModalCropper();
                if (typeof window.tampilkanToast === 'function') {
                    window.tampilkanToast('Gambar berhasil dipotong dan siap disimpan.', 'sukses');
                }
                return;
            }

            // Jika target adalah Editor Head Menu (Gambar / Banner / Iklan) -> upload AJAX lalu sisipkan HTML
            btnTerapkanCrop.disabled = true;
            btnTerapkanCrop.textContent = 'Mengunggah ke Artikel...';

            try {
                const csrfInput = formBerita.querySelector('input[name="' + csrfTokenName + '"]');
                const formData = new FormData();
                formData.append('image_base64', dataUrl);
                formData.append('jenis_media', cropState.target.replace('editor_', ''));
                if (csrfInput) {
                    formData.append(csrfTokenName, csrfInput.value);
                }

                const resp = await fetch(urlUploadMedia, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                });
                const res = await resp.json();

                // Perbarui token CSRF di seluruh form agar submit berikutnya tetap valid
                if (res.csrf_token && res.csrf_hash) {
                    document.querySelectorAll('input[name="' + res.csrf_token + '"]').forEach(function (inp) {
                        inp.value = res.csrf_hash;
                    });
                }

                if (!res.sukses || !res.url) {
                    throw new Error(res.pesan || 'Gagal mengunggah media.');
                }

                let blokHtml = '';
                if (cropState.target === 'editor_gambar') {
                    const cap = (document.getElementById('inputCaptionMediaEditor').value || '').trim();
                    const lebar = document.getElementById('selectLebarMediaEditor').value || '100%';
                    blokHtml =
                        '<figure class="berita-media-figure" style="max-width:' + lebar + ';margin:18px auto;">' +
                            '<img src="' + res.url + '" alt="' + cap.replace(/"/g, '&quot;') + '" style="width:100%;height:auto;border-radius:8px;display:block;">' +
                            (cap ? '<figcaption>' + cap.replace(/</g, '&lt;') + '</figcaption>' : '') +
                        '</figure><p><br></p>';
                } else if (cropState.target === 'editor_banner') {
                    const judulB = (document.getElementById('inputJudulBannerEditor').value || '').trim();
                    const linkB  = (document.getElementById('inputLinkBannerEditor').value || '').trim();
                    const isiGambar =
                        '<img src="' + res.url + '" alt="' + judulB.replace(/"/g, '&quot;') + '" style="width:100%;height:auto;display:block;border-radius:10px;">' +
                        (judulB ? '<div style="padding:10px 14px;background:#0f766e;color:#ffffff;font-weight:700;font-size:14px;">' + judulB.replace(/</g, '&lt;') + '</div>' : '');

                    blokHtml =
                        '<div class="berita-banner-embed" style="margin:20px 0;border-radius:10px;overflow:hidden;border:1px solid #cbd5e1;box-shadow:0 4px 12px rgba(15,23,42,0.06);">' +
                            (linkB ? '<a href="' + linkB.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener" style="text-decoration:none;display:block;">' + isiGambar + '</a>' : isiGambar) +
                        '</div><p><br></p>';
                } else if (cropState.target === 'editor_iklan') {
                    const labelI = (document.getElementById('inputLabelIklanEditor').value || 'INFORMASI SPONSOR / IKLAN').trim();
                    const judulI = (document.getElementById('inputJudulIklanEditor').value || '').trim();
                    const linkI  = (document.getElementById('inputLinkIklanEditor').value || '').trim();
                    const ctaI   = (document.getElementById('inputCtaIklanEditor').value || 'Selengkapnya').trim();

                    blokHtml =
                        '<aside class="berita-iklan-embed" style="margin:22px 0;padding:12px;background:#fffbeb;border:1px solid #fde68a;border-radius:12px;">' +
                            '<div style="font-size:10.5px;font-weight:700;letter-spacing:0.06em;color:#b45309;text-transform:uppercase;margin-bottom:6px;">' + labelI.replace(/</g, '&lt;') + '</div>' +
                            (linkI
                                ? '<a href="' + linkI.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener sponsored" style="display:block;text-decoration:none;">' +
                                      '<img src="' + res.url + '" alt="Iklan" style="width:100%;height:auto;border-radius:8px;display:block;">' +
                                  '</a>'
                                : '<img src="' + res.url + '" alt="Iklan" style="width:100%;height:auto;border-radius:8px;display:block;">') +
                            ((judulI || linkI)
                                ? '<div style="margin-top:10px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">' +
                                      '<div style="font-weight:700;font-size:14px;color:#0f172a;">' + judulI.replace(/</g, '&lt;') + '</div>' +
                                      (linkI ? '<a href="' + linkI.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener sponsored" style="display:inline-block;padding:6px 14px;background:#d97706;color:#ffffff;font-size:12.5px;font-weight:700;border-radius:7px;text-decoration:none;">' + ctaI.replace(/</g, '&lt;') + ' &rarr;</a>' : '') +
                                  '</div>'
                                : '') +
                        '</aside><p><br></p>';
                }

                sisipkanHtmlKeEditor(blokHtml);
                tutupModalCropper();

                if (typeof window.tampilkanToast === 'function') {
                    window.tampilkanToast('Media hasil crop berhasil disisipkan ke dalam isi berita.', 'sukses');
                }
            } catch (err) {
                if (typeof window.tampilkanToast === 'function') {
                    window.tampilkanToast(err.message || 'Terjadi kesalahan saat mengunggah media.', 'error');
                }
            } finally {
                btnTerapkanCrop.disabled = false;
                btnTerapkanCrop.textContent = 'Terapkan Potongan & Gunakan';
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initModulFormBerita);
    } else {
        initModulFormBerita();
    }
    document.addEventListener('pjax:complete', initModulFormBerita);
})();
</script>
<?= $this->endSection() ?>
