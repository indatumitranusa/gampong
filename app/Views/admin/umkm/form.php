<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan   = esc($sebutanDesa ?? 'Gampong');
$isEdit    = ! empty($berita);
$actionUrl = $isEdit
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
    .ed-color-wrap {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        height: 31px;
        padding: 0 5px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        cursor: pointer;
        font-size: 11px;
        font-weight: 700;
        color: #334155;
    }
    .ed-color-wrap input[type="color"] {
        width: 18px;
        height: 18px;
        padding: 0;
        border: none;
        background: transparent;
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
    .html-editor-visual h2 {
        font-size: 1.35rem;
        font-weight: 700;
        margin: 16px 0 8px;
        color: #0f172a;
    }
    .html-editor-visual h3 {
        font-size: 1.15rem;
        font-weight: 700;
        margin: 14px 0 6px;
        color: #0f172a;
    }
    .html-editor-visual h4 {
        font-size: 1rem;
        font-weight: 700;
        margin: 12px 0 6px;
        color: #1e293b;
    }
    .html-editor-visual ul,
    .html-editor-visual ol {
        padding-left: 24px;
        margin: 10px 0;
    }
    .html-editor-visual a {
        color: #0f766e;
        text-decoration: underline;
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
    .html-editor-visual hr {
        border: none;
        border-top: 2px solid #e2e8f0;
        margin: 18px 0;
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
    .html-editor-visual table th {
        background: #f1f5f9;
        font-weight: 700;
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

    /* Dialog Box Standar Mengikuti Seluruh Modul Admin */
    .berita-dialog-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10120;
        background: rgba(15, 23, 42, 0.56);
        backdrop-filter: blur(2px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        overflow-y: auto;
    }
    .berita-dialog-backdrop.terbuka {
        display: flex;
    }
    .berita-dialog-box {
        width: 100%;
        max-width: 500px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 20px 38px -10px rgba(15, 23, 42, 0.28);
        overflow: hidden;
        margin: auto;
        animation: beritaModalMasuk 0.16s ease-out;
    }
    .berita-dialog-box.lebar {
        max-width: 860px;
    }
    @keyframes beritaModalMasuk {
        from { opacity: 0; transform: translateY(8px) scale(0.98); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    .berita-dialog-header {
        padding: 14px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .berita-dialog-judul {
        margin: 0;
        font-size: 0.98rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
    }
    .berita-dialog-sub {
        font-size: 12px;
        color: #64748b;
        margin-top: 2px;
    }
    .berita-dialog-body {
        padding: 16px 18px;
    }
    .berita-dialog-footer {
        padding: 12px 18px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        flex-wrap: wrap;
    }

    /* Area Stage Cropper */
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
        max-height: 400px;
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
                                <button type="button" class="ed-btn" id="btnEditorUndo" title="Urungkan (Undo)">&#8630;</button>
                                <button type="button" class="ed-btn" id="btnEditorRedo" title="Ulangi (Redo)">&#8631;</button>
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
                                <button type="button" class="ed-btn" data-cmd="bold" data-tag="strong" title="Tebal (Bold)"><strong>B</strong></button>
                                <button type="button" class="ed-btn" data-cmd="italic" data-tag="em" title="Miring (Italic)"><em>I</em></button>
                                <button type="button" class="ed-btn" data-cmd="underline" data-tag="u" title="Garis Bawah (Underline)"><u>U</u></button>
                                <button type="button" class="ed-btn" data-cmd="strikeThrough" data-tag="s" title="Coret"><s>S</s></button>
                                <label class="ed-color-wrap" title="Warna Teks">
                                    <span>A</span>
                                    <input type="color" id="inputWarnaTeks" value="#0f172a">
                                </label>
                                <label class="ed-color-wrap" title="Warna Stabilo / Latar Teks">
                                    <span style="background: #fef08a; padding: 0 3px; border-radius: 3px;">ab</span>
                                    <input type="color" id="inputWarnaStabilo" value="#fef08a">
                                </label>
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
                                <button type="button" class="ed-btn" data-cmd="outdent" title="Kurangi Indentasi">&#8676;|</button>
                                <button type="button" class="ed-btn" data-cmd="indent" title="Tambah Indentasi">|&#8677;</button>
                            </div>

                            <div class="ed-grup">
                                <button type="button" class="ed-btn" id="btnSisipkanTautan" title="Sisipkan Link URL">&#128279; Link</button>
                                <button type="button" class="ed-btn" id="btnSisipkanTabel" title="Sisipkan Tabel HTML">&#9638; Tabel</button>
                                <button type="button" class="ed-btn" id="btnSisipkanVideo" title="Sisipkan Video YouTube / Embed">&#9654; Video</button>
                                <button type="button" class="ed-btn" id="btnSisipkanCallout" title="Sisipkan Kotak Info Penting">&#9432; Info Box</button>
                                <button type="button" class="ed-btn" id="btnSisipkanGaris" title="Sisipkan Garis Pemisah">&mdash; Garis</button>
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
                                <button type="button" class="ed-btn" id="btnBersihkanFormat" title="Bersihkan Format Teks Terpilih">&#10006; Bersih</button>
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
                                class="form-kontrol input-url-otomatis"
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
                                class="form-kontrol input-url-otomatis"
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

<!-- ==========================================================================
     1. DIALOG SISIPKAN TAUTAN / LINK
     ========================================================================== -->
<div id="dialogSisipkanLink" class="berita-dialog-backdrop" role="dialog" aria-modal="true" aria-labelledby="judulDialogLink">
    <div class="berita-dialog-box">
        <div class="berita-dialog-header">
            <div>
                <h3 id="judulDialogLink" class="berita-dialog-judul">Sisipkan Tautan (Link URL)</h3>
                <div class="berita-dialog-sub">Tambahkan tautan rujukan dokumen, situs resmi, atau halaman terkait ke dalam artikel</div>
            </div>
            <button type="button" class="tombol tombol-netral tombol-kecil" data-tutup-dialog="dialogSisipkanLink">&times;</button>
        </div>
        <div class="berita-dialog-body">
            <div class="form-grup">
                <label for="dlgLinkTeks" class="form-label">Teks yang Ditampilkan</label>
                <input type="text" id="dlgLinkTeks" class="form-kontrol" placeholder="Contoh: Unduh Lampiran Pengumuman di Sini" data-no-format>
            </div>
            <div class="form-grup">
                <label for="dlgLinkUrl" class="form-label">Alamat URL Tujuan <span style="color: var(--warna-bahaya);">*</span></label>
                <input type="url" id="dlgLinkUrl" class="form-kontrol" placeholder="https://contoh.go.id/dokumen" data-no-format>
            </div>
            <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: #334155; cursor: pointer;">
                <input type="checkbox" id="dlgLinkTabBaru" checked>
                <span>Buka tautan di tab browser baru</span>
            </label>
        </div>
        <div class="berita-dialog-footer">
            <button type="button" class="tombol tombol-netral" data-tutup-dialog="dialogSisipkanLink">Batal</button>
            <button type="button" id="btnKonfirmasiLink" class="tombol tombol-utama">Sisipkan Tautan</button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     2. DIALOG SISIPKAN TABEL HTML
     ========================================================================== -->
<div id="dialogSisipkanTabel" class="berita-dialog-backdrop" role="dialog" aria-modal="true" aria-labelledby="judulDialogTabel">
    <div class="berita-dialog-box">
        <div class="berita-dialog-header">
            <div>
                <h3 id="judulDialogTabel" class="berita-dialog-judul">Sisipkan Tabel Data HTML</h3>
                <div class="berita-dialog-sub">Tentukan dimensi baris dan kolom untuk jadwal, rekap anggaran, atau daftar penerima</div>
            </div>
            <button type="button" class="tombol tombol-netral tombol-kecil" data-tutup-dialog="dialogSisipkanTabel">&times;</button>
        </div>
        <div class="berita-dialog-body">
            <div class="grid-2">
                <div class="form-grup">
                    <label for="dlgTabelBaris" class="form-label">Jumlah Baris (1 – 30)</label>
                    <input type="number" id="dlgTabelBaris" class="form-kontrol" min="1" max="30" value="4">
                </div>
                <div class="form-grup">
                    <label for="dlgTabelKolom" class="form-label">Jumlah Kolom (1 – 12)</label>
                    <input type="number" id="dlgTabelKolom" class="form-kontrol" min="1" max="12" value="3">
                </div>
            </div>
            <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: #334155; cursor: pointer;">
                <input type="checkbox" id="dlgTabelHeader" checked>
                <span>Gunakan baris pertama sebagai Kepala Kolom (Header)</span>
            </label>
        </div>
        <div class="berita-dialog-footer">
            <button type="button" class="tombol tombol-netral" data-tutup-dialog="dialogSisipkanTabel">Batal</button>
            <button type="button" id="btnKonfirmasiTabel" class="tombol tombol-utama">Sisipkan Tabel</button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     3. DIALOG SISIPKAN VIDEO / EMBED
     ========================================================================== -->
<div id="dialogSisipkanVideo" class="berita-dialog-backdrop" role="dialog" aria-modal="true" aria-labelledby="judulDialogVideo">
    <div class="berita-dialog-box">
        <div class="berita-dialog-header">
            <div>
                <h3 id="judulDialogVideo" class="berita-dialog-judul">Sisipkan Video YouTube / Embed</h3>
                <div class="berita-dialog-sub">Tempel tautan video YouTube, YouTube Shorts, atau URL embed responsif</div>
            </div>
            <button type="button" class="tombol tombol-netral tombol-kecil" data-tutup-dialog="dialogSisipkanVideo">&times;</button>
        </div>
        <div class="berita-dialog-body">
            <div class="form-grup">
                <label for="dlgVideoUrl" class="form-label">Tautan Video (YouTube / URL Embed) <span style="color: var(--warna-bahaya);">*</span></label>
                <input type="url" id="dlgVideoUrl" class="form-kontrol" placeholder="https://www.youtube.com/watch?v=..." data-no-format>
            </div>
            <div class="form-grup" style="margin-bottom: 0;">
                <label for="dlgVideoCaption" class="form-label">Keterangan Video (Opsional)</label>
                <input type="text" id="dlgVideoCaption" class="form-kontrol" placeholder="Contoh: Dokumentasi kegiatan gotong royong gampong" data-no-format>
            </div>
        </div>
        <div class="berita-dialog-footer">
            <button type="button" class="tombol tombol-netral" data-tutup-dialog="dialogSisipkanVideo">Batal</button>
            <button type="button" id="btnKonfirmasiVideo" class="tombol tombol-utama">Sisipkan Video</button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     4. DIALOG SISIPKAN KOTAK INFORMASI / CALLOUT BOX
     ========================================================================== -->
<div id="dialogSisipkanCallout" class="berita-dialog-backdrop" role="dialog" aria-modal="true" aria-labelledby="judulDialogCallout">
    <div class="berita-dialog-box">
        <div class="berita-dialog-header">
            <div>
                <h3 id="judulDialogCallout" class="berita-dialog-judul">Sisipkan Kotak Informasi Penting</h3>
                <div class="berita-dialog-sub">Sorot jadwal pelayanan, syarat administrasi, atau catatan penting di dalam artikel</div>
            </div>
            <button type="button" class="tombol tombol-netral tombol-kecil" data-tutup-dialog="dialogSisipkanCallout">&times;</button>
        </div>
        <div class="berita-dialog-body">
            <div class="grid-2">
                <div class="form-grup">
                    <label for="dlgCalloutTema" class="form-label">Tema Warna Kotak</label>
                    <select id="dlgCalloutTema" class="form-kontrol">
                        <option value="hijau">Hijau Resmi Pemerintahan</option>
                        <option value="biru">Biru Informasi / Jadwal</option>
                        <option value="kuning">Kuning Perhatian / Catatan</option>
                        <option value="merah">Merah Pengumuman Penting</option>
                    </select>
                </div>
                <div class="form-grup">
                    <label for="dlgCalloutJudul" class="form-label">Judul Kotak Informasi</label>
                    <input type="text" id="dlgCalloutJudul" class="form-kontrol" value="Informasi Penting" data-no-format>
                </div>
            </div>
            <div class="form-grup" style="margin-bottom: 0;">
                <label for="dlgCalloutIsi" class="form-label">Isi Pesan / Rincian <span style="color: var(--warna-bahaya);">*</span></label>
                <textarea id="dlgCalloutIsi" rows="3" class="form-kontrol" placeholder="Tulis isi pengumuman, jadwal, atau persyaratan..." data-no-format></textarea>
            </div>
        </div>
        <div class="berita-dialog-footer">
            <button type="button" class="tombol tombol-netral" data-tutup-dialog="dialogSisipkanCallout">Batal</button>
            <button type="button" id="btnKonfirmasiCallout" class="tombol tombol-utama">Sisipkan Kotak Info</button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     5. MODAL CROPPER INTERAKTIF UNIVERSAL (SEMUA UPLOAD GAMBAR / BANNER / IKLAN)
     ========================================================================== -->
<div id="modalCropperBerita" class="berita-dialog-backdrop" role="dialog" aria-modal="true" aria-labelledby="judulModalCropper">
    <div class="berita-dialog-box lebar">
        <div class="berita-dialog-header">
            <div>
                <h3 id="judulModalCropper" class="berita-dialog-judul">
                    Potong &amp; Sesuaikan Gambar (Crop)
                </h3>
                <div id="subJudulModalCropper" class="berita-dialog-sub">
                    Geser kotak seleksi atau tarik 4 titik sudut untuk menentukan area gambar yang akan ditampilkan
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

            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                <label style="display: inline-flex; align-items: center; gap: 5px; font-size: 12px; color: #334155; font-weight: 600;">
                    <span>Zoom</span>
                    <input type="range" id="rangeZoomCropper" min="0.5" max="2.5" step="0.05" value="1" style="width: 85px;">
                </label>
                <button type="button" class="ed-btn" id="btnCropPutarKiri" title="Putar Kiri 90°">&#8634;</button>
                <button type="button" class="ed-btn" id="btnCropPutarKanan" title="Putar Kanan 90°">&#8635;</button>
                <button type="button" class="ed-btn" id="btnCropBalikH" title="Balik Horizontal">&#8644;</button>
                <button type="button" class="ed-btn" id="btnCropReset" title="Reset Area Potong">Reset</button>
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

        <div class="berita-dialog-footer" style="justify-content: space-between;">
            <div id="infoDimensiCrop" style="font-size: 12px; font-weight: 600; color: #475569;">
                Dimensi Output: -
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

        const csrfTokenName  = <?= json_encode(csrf_token()) ?>;
        const urlUploadMedia = <?= json_encode(site_url('admin/berita/upload-media')) ?>;

        const inputJudul    = document.getElementById('inputJudulBerita');
        const inputSlug     = document.getElementById('inputSlugBerita');
        const editorVisual  = document.getElementById('editorVisualKonten');
        const textareaHtml  = document.getElementById('textareaKontenHtml');
        const btnToggleHtml = document.getElementById('btnToggleModeHtml');
        const statusMode    = document.getElementById('statusModeEditor');
        const infoKata      = document.getElementById('infoJumlahKataEditor');
        const selectBlok    = document.getElementById('selectFormatBlok');

        let modeHtmlAktif = false;
        let savedRange    = null;

        // Riwayat Undo/Redo internal sebagai cadangan andal
        const riwayatHtml = [editorVisual.innerHTML];
        let indeksRiwayat = 0;
        let timerRiwayat  = null;

        function catatRiwayatHtml() {
            const kontenSaatIni = modeHtmlAktif ? textareaHtml.value : editorVisual.innerHTML;
            if (riwayatHtml[indeksRiwayat] === kontenSaatIni) return;
            riwayatHtml.splice(indeksRiwayat + 1);
            riwayatHtml.push(kontenSaatIni);
            if (riwayatHtml.length > 50) {
                riwayatHtml.shift();
            } else {
                indeksRiwayat++;
            }
        }

        function jadwalkanCatatRiwayat() {
            clearTimeout(timerRiwayat);
            timerRiwayat = setTimeout(catatRiwayatHtml, 450);
        }

        // Helper notifikasi toast mengikuti sistem global admin.php
        function notifToast(pesan, jenis) {
            if (typeof window.tampilkanToast === 'function') {
                window.tampilkanToast(pesan, jenis || 'info');
            }
        }

        // Helper normalisasi URL agar input[type=url] tidak gagal validasi browser jika lupa mengetik https://
        function lengkapiProtokolUrl(urlMentah) {
            const bersih = String(urlMentah || '').trim();
            if (bersih === '' || bersih.startsWith('/') || bersih.startsWith('#')) return bersih;
            if (!/^[a-zA-Z][a-zA-Z0-9+.-]*:/.test(bersih)) {
                return 'https://' + bersih;
            }
            return bersih;
        }

        document.querySelectorAll('.input-url-otomatis').forEach(function (inpUrl) {
            inpUrl.addEventListener('blur', function () {
                if (this.value.trim() !== '') {
                    this.value = lengkapiProtokolUrl(this.value);
                }
            });
        });

        // 1. Auto-slug dari judul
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

        // 2. Sinkronisasi Visual <-> Source HTML & Statistik Kata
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
            jadwalkanCatatRiwayat();
        }

        function sinkronKeVisual() {
            editorVisual.innerHTML = textareaHtml.value;
            perbaruiStatistikKata();
        }

        editorVisual.addEventListener('input', sinkronKeTextarea);
        textareaHtml.addEventListener('input', function () {
            perbaruiStatistikKata();
            jadwalkanCatatRiwayat();
        });
        perbaruiStatistikKata();

        // 3. Manajemen Posisi Kursor & Status Aktif Tombol Toolbar
        function simpanPosisiKursor() {
            const sel = window.getSelection();
            if (sel && sel.rangeCount > 0) {
                const range = sel.getRangeAt(0);
                if (editorVisual.contains(range.commonAncestorContainer)) {
                    savedRange = range.cloneRange();
                }
            }
            perbaruiStatusToolbar();
        }

        function pulihkanPosisiKursor() {
            editorVisual.focus();
            if (savedRange) {
                const sel = window.getSelection();
                if (sel) {
                    sel.removeAllRanges();
                    sel.addRange(savedRange);
                }
            }
        }

        function perbaruiStatusToolbar() {
            if (modeHtmlAktif) return;
            const daftarCmdState = [
                'bold', 'italic', 'underline', 'strikeThrough',
                'justifyLeft', 'justifyCenter', 'justifyRight', 'justifyFull',
                'insertUnorderedList', 'insertOrderedList'
            ];
            daftarCmdState.forEach(function (cmd) {
                const btn = document.querySelector('#headMenuEditor [data-cmd="' + cmd + '"]');
                if (!btn) return;
                try {
                    btn.classList.toggle('aktif', document.queryCommandState(cmd));
                } catch (e) {}
            });

            if (selectBlok) {
                try {
                    const nilaiBlok = (document.queryCommandValue('formatBlock') || '').replace(/[<>]/g, '').toUpperCase();
                    if (['P', 'H2', 'H3', 'H4', 'BLOCKQUOTE'].includes(nilaiBlok)) {
                        selectBlok.value = nilaiBlok;
                    } else {
                        selectBlok.value = 'P';
                    }
                } catch (e) {}
            }
        }

        editorVisual.addEventListener('keyup', simpanPosisiKursor);
        editorVisual.addEventListener('mouseup', simpanPosisiKursor);
        editorVisual.addEventListener('focus', simpanPosisiKursor);

        function sisipkanHtmlKeEditor(htmlBaru) {
            if (modeHtmlAktif) {
                const start = typeof textareaHtml.selectionStart === 'number' ? textareaHtml.selectionStart : textareaHtml.value.length;
                const end   = typeof textareaHtml.selectionEnd === 'number' ? textareaHtml.selectionEnd : start;
                const awal  = textareaHtml.value.slice(0, start);
                const akhir = textareaHtml.value.slice(end);
                textareaHtml.value = awal + '\n' + htmlBaru + '\n' + akhir;
                textareaHtml.focus();
                perbaruiStatistikKata();
                catatRiwayatHtml();
                return;
            }

            pulihkanPosisiKursor();
            let berhasil = false;
            try {
                berhasil = document.execCommand('insertHTML', false, htmlBaru);
            } catch (e) {
                berhasil = false;
            }
            if (!berhasil) {
                editorVisual.insertAdjacentHTML('beforeend', htmlBaru);
            }
            sinkronKeTextarea();
            catatRiwayatHtml();
            simpanPosisiKursor();
        }

        // 4. Tombol Undo & Redo
        document.getElementById('btnEditorUndo').addEventListener('mousedown', function (e) {
            e.preventDefault();
            if (indeksRiwayat > 0) {
                indeksRiwayat--;
                const isi = riwayatHtml[indeksRiwayat];
                if (modeHtmlAktif) {
                    textareaHtml.value = isi;
                } else {
                    editorVisual.innerHTML = isi;
                    textareaHtml.value = isi;
                }
                perbaruiStatistikKata();
                perbaruiStatusToolbar();
            } else if (!modeHtmlAktif) {
                editorVisual.focus();
                document.execCommand('undo', false, null);
                sinkronKeTextarea();
            }
        });

        document.getElementById('btnEditorRedo').addEventListener('mousedown', function (e) {
            e.preventDefault();
            if (indeksRiwayat < riwayatHtml.length - 1) {
                indeksRiwayat++;
                const isi = riwayatHtml[indeksRiwayat];
                if (modeHtmlAktif) {
                    textareaHtml.value = isi;
                } else {
                    editorVisual.innerHTML = isi;
                    textareaHtml.value = isi;
                }
                perbaruiStatistikKata();
                perbaruiStatusToolbar();
            } else if (!modeHtmlAktif) {
                editorVisual.focus();
                document.execCommand('redo', false, null);
                sinkronKeTextarea();
            }
        });

        // 5. Tombol Formatting Teks (Berfungsi di Visual Mode MAUPUN Source HTML Mode)
        document.querySelectorAll('#headMenuEditor [data-cmd]').forEach(function (btn) {
            btn.addEventListener('mousedown', function (e) {
                e.preventDefault();
                const cmd = this.getAttribute('data-cmd');
                const tag = this.getAttribute('data-tag');

                if (modeHtmlAktif) {
                    if (tag) {
                        const s = textareaHtml.selectionStart || 0;
                        const end = textareaHtml.selectionEnd || 0;
                        const terpilih = textareaHtml.value.slice(s, end) || 'teks';
                        const sisip = '<' + tag + '>' + terpilih + '</' + tag + '>';
                        textareaHtml.setRangeText(sisip, s, end, 'select');
                        textareaHtml.focus();
                        perbaruiStatistikKata();
                        catatRiwayatHtml();
                    } else {
                        notifToast('Tombol perataan/daftar digunakan pada Mode Visual.', 'info');
                    }
                    return;
                }

                pulihkanPosisiKursor();
                document.execCommand(cmd, false, null);
                sinkronKeTextarea();
                catatRiwayatHtml();
                simpanPosisiKursor();
            });
        });

        // Dropdown Format Blok (Paragraf, H2, H3, H4, Blockquote)
        if (selectBlok) {
            selectBlok.addEventListener('change', function () {
                const tagTujuan = this.value;
                if (modeHtmlAktif) {
                    const s = textareaHtml.selectionStart || 0;
                    const end = textareaHtml.selectionEnd || 0;
                    const terpilih = textareaHtml.value.slice(s, end) || 'Judul / Kutipan';
                    const tagLower = tagTujuan.toLowerCase();
                    textareaHtml.setRangeText('<' + tagLower + '>' + terpilih + '</' + tagLower + '>', s, end, 'select');
                    textareaHtml.focus();
                    perbaruiStatistikKata();
                    catatRiwayatHtml();
                    return;
                }

                pulihkanPosisiKursor();
                const blokSekarang = (document.queryCommandValue('formatBlock') || '').replace(/[<>]/g, '').toUpperCase();
                if (tagTujuan === 'BLOCKQUOTE' && blokSekarang === 'BLOCKQUOTE') {
                    document.execCommand('formatBlock', false, 'P');
                } else {
                    document.execCommand('formatBlock', false, tagTujuan);
                }
                sinkronKeTextarea();
                catatRiwayatHtml();
                simpanPosisiKursor();
            });
        }

        // Warna Teks & Warna Stabilo
        const inputWarnaTeks = document.getElementById('inputWarnaTeks');
        if (inputWarnaTeks) {
            inputWarnaTeks.addEventListener('input', function () {
                if (modeHtmlAktif) return;
                pulihkanPosisiKursor();
                document.execCommand('styleWithCSS', false, true);
                document.execCommand('foreColor', false, this.value);
                sinkronKeTextarea();
            });
        }

        const inputWarnaStabilo = document.getElementById('inputWarnaStabilo');
        if (inputWarnaStabilo) {
            inputWarnaStabilo.addEventListener('input', function () {
                if (modeHtmlAktif) return;
                pulihkanPosisiKursor();
                document.execCommand('styleWithCSS', false, true);
                const ok = document.execCommand('hiliteColor', false, this.value);
                if (!ok) {
                    document.execCommand('backColor', false, this.value);
                }
                sinkronKeTextarea();
            });
        }

        // Garis Pemisah (<hr>)
        document.getElementById('btnSisipkanGaris').addEventListener('mousedown', function (e) {
            e.preventDefault();
            sisipkanHtmlKeEditor('<hr><p><br></p>');
        });

        // Bersihkan Format
        document.getElementById('btnBersihkanFormat').addEventListener('mousedown', function (e) {
            e.preventDefault();
            if (modeHtmlAktif) return;
            pulihkanPosisiKursor();
            document.execCommand('removeFormat', false, null);
            sinkronKeTextarea();
            catatRiwayatHtml();
            simpanPosisiKursor();
            notifToast('Format teks terpilih dibersihkan.', 'info');
        });

        // ======================================================================
        // 6. MANAJEMEN MODAL DIALOG SERAGAM (LINK, TABEL, VIDEO, INFO BOX)
        // ======================================================================
        function bukaDialogBerita(idDialog) {
            simpanPosisiKursor();
            const el = document.getElementById(idDialog);
            if (!el) return;
            el.classList.add('terbuka');
            const fokusPertama = el.querySelector('input:not([type="hidden"]), textarea, select');
            if (fokusPertama) {
                setTimeout(function () { fokusPertama.focus(); }, 30);
            }
        }

        function tutupDialogBerita(idDialog) {
            const el = document.getElementById(idDialog);
            if (el) el.classList.remove('terbuka');
        }

        document.querySelectorAll('[data-tutup-dialog]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                tutupDialogBerita(this.getAttribute('data-tutup-dialog'));
            });
        });

        document.querySelectorAll('.berita-dialog-backdrop').forEach(function (backdrop) {
            backdrop.addEventListener('click', function (e) {
                if (e.target === backdrop) {
                    backdrop.classList.remove('terbuka');
                }
            });
        });

        if (!window._beritaDialogEscTerpasang) {
            window._beritaDialogEscTerpasang = true;
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    document.querySelectorAll('.berita-dialog-backdrop.terbuka').forEach(function (el) {
                        el.classList.remove('terbuka');
                    });
                }
            });
        }

        // A. Dialog Sisipkan Link
        document.getElementById('btnSisipkanTautan').addEventListener('click', function () {
            simpanPosisiKursor();
            let teksTerpilih = '';
            if (modeHtmlAktif) {
                const s = textareaHtml.selectionStart || 0;
                const end = textareaHtml.selectionEnd || 0;
                teksTerpilih = textareaHtml.value.slice(s, end);
            } else if (savedRange) {
                teksTerpilih = savedRange.toString();
            }
            document.getElementById('dlgLinkTeks').value = teksTerpilih;
            document.getElementById('dlgLinkUrl').value  = '';
            document.getElementById('dlgLinkTabBaru').checked = true;
            bukaDialogBerita('dialogSisipkanLink');
        });

        document.getElementById('btnKonfirmasiLink').addEventListener('click', function () {
            const urlRaw  = document.getElementById('dlgLinkUrl').value.trim();
            if (!urlRaw) {
                notifToast('Alamat URL tujuan wajib diisi.', 'peringatan');
                document.getElementById('dlgLinkUrl').focus();
                return;
            }
            const urlFinal = lengkapiProtokolUrl(urlRaw);
            const teksLink = document.getElementById('dlgLinkTeks').value.trim() || urlFinal;
            const tabBaru  = document.getElementById('dlgLinkTabBaru').checked;
            const attrTarget = tabBaru ? ' target="_blank" rel="noopener"' : '';

            const htmlLink = '<a href="' + urlFinal.replace(/"/g, '&quot;') + '"' + attrTarget + '>' +
                teksLink.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</a>';

            tutupDialogBerita('dialogSisipkanLink');
            sisipkanHtmlKeEditor(htmlLink);
            notifToast('Tautan berhasil disisipkan ke artikel.', 'sukses');
        });

        // B. Dialog Sisipkan Tabel HTML
        document.getElementById('btnSisipkanTabel').addEventListener('click', function () {
            document.getElementById('dlgTabelBaris').value = '4';
            document.getElementById('dlgTabelKolom').value = '3';
            document.getElementById('dlgTabelHeader').checked = true;
            bukaDialogBerita('dialogSisipkanTabel');
        });

        document.getElementById('btnKonfirmasiTabel').addEventListener('click', function () {
            const baris  = Math.min(30, Math.max(1, parseInt(document.getElementById('dlgTabelBaris').value || '3', 10)));
            const kolom  = Math.min(12, Math.max(1, parseInt(document.getElementById('dlgTabelKolom').value || '3', 10)));
            const header = document.getElementById('dlgTabelHeader').checked;

            let html = '<table>';
            let mulaiBarisBody = 0;

            if (header) {
                html += '<thead><tr>';
                for (let c = 1; c <= kolom; c++) {
                    html += '<th>Judul Kolom ' + c + '</th>';
                }
                html += '</tr></thead>';
                mulaiBarisBody = 1;
            }

            html += '<tbody>';
            const totalBody = Math.max(1, baris - mulaiBarisBody);
            for (let r = 0; r < totalBody; r++) {
                html += '<tr>';
                for (let c = 1; c <= kolom; c++) {
                    html += '<td>Isi data</td>';
                }
                html += '</tr>';
            }
            html += '</tbody></table><p><br></p>';

            tutupDialogBerita('dialogSisipkanTabel');
            sisipkanHtmlKeEditor(html);
            notifToast('Tabel ' + baris + '×' + kolom + ' berhasil disisipkan.', 'sukses');
        });

        // C. Dialog Sisipkan Video YouTube / Embed
        document.getElementById('btnSisipkanVideo').addEventListener('click', function () {
            document.getElementById('dlgVideoUrl').value = '';
            document.getElementById('dlgVideoCaption').value = '';
            bukaDialogBerita('dialogSisipkanVideo');
        });

        document.getElementById('btnKonfirmasiVideo').addEventListener('click', function () {
            const urlRaw = document.getElementById('dlgVideoUrl').value.trim();
            if (!urlRaw) {
                notifToast('Tautan video YouTube atau URL embed wajib diisi.', 'peringatan');
                document.getElementById('dlgVideoUrl').focus();
                return;
            }

            let embedUrl = lengkapiProtokolUrl(urlRaw);
            const capVideo = document.getElementById('dlgVideoCaption').value.trim();

            const ytMatch = embedUrl.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/|youtube\.com\/embed\/)([A-Za-z0-9_-]{6,})/);
            if (ytMatch) {
                embedUrl = 'https://www.youtube.com/embed/' + ytMatch[1];
            }

            const html =
                '<figure class="berita-media-figure" style="margin:18px 0;padding:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">' +
                    '<div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:8px;background:#0f172a;">' +
                        '<iframe src="' + embedUrl.replace(/"/g, '&quot;') + '" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allowfullscreen loading="lazy"></iframe>' +
                    '</div>' +
                    (capVideo ? '<figcaption>' + capVideo.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</figcaption>' : '') +
                '</figure><p><br></p>';

            tutupDialogBerita('dialogSisipkanVideo');
            sisipkanHtmlKeEditor(html);
            notifToast('Video berhasil disisipkan ke artikel.', 'sukses');
        });

        // D. Dialog Sisipkan Kotak Informasi / Callout Box
        document.getElementById('btnSisipkanCallout').addEventListener('click', function () {
            document.getElementById('dlgCalloutTema').value = 'hijau';
            document.getElementById('dlgCalloutJudul').value = 'Informasi Penting';
            document.getElementById('dlgCalloutIsi').value = '';
            bukaDialogBerita('dialogSisipkanCallout');
        });

        document.getElementById('btnKonfirmasiCallout').addEventListener('click', function () {
            const tema  = document.getElementById('dlgCalloutTema').value || 'hijau';
            const judul = document.getElementById('dlgCalloutJudul').value.trim() || 'Informasi Penting';
            const isi   = document.getElementById('dlgCalloutIsi').value.trim();

            if (!isi) {
                notifToast('Isi pesan kotak informasi tidak boleh kosong.', 'peringatan');
                document.getElementById('dlgCalloutIsi').focus();
                return;
            }

            const palet = {
                hijau:  { bg: '#f0fdfa', border: '#99f6e4', aksen: '#0f766e' },
                biru:   { bg: '#eff6ff', border: '#bfdbfe', aksen: '#1d4ed8' },
                kuning: { bg: '#fffbeb', border: '#fde68a', aksen: '#b45309' },
                merah:  { bg: '#fef2f2', border: '#fecaca', aksen: '#dc2626' }
            }[tema] || { bg: '#f0fdfa', border: '#99f6e4', aksen: '#0f766e' };

            const isiAman = isi.replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\n/g, '<br>');
            const judulAman = judul.replace(/</g, '&lt;').replace(/>/g, '&gt;');

            const html =
                '<div class="berita-callout-box" style="margin:16px 0;padding:14px 16px;background:' + palet.bg + ';border:1px solid ' + palet.border + ';border-left:4px solid ' + palet.aksen + ';border-radius:8px;">' +
                    '<strong style="display:block;color:' + palet.aksen + ';margin-bottom:5px;font-size:14.5px;">' + judulAman + '</strong>' +
                    '<div style="color:#1e293b;font-size:14px;line-height:1.6;">' + isiAman + '</div>' +
                '</div><p><br></p>';

            tutupDialogBerita('dialogSisipkanCallout');
            sisipkanHtmlKeEditor(html);
            notifToast('Kotak informasi berhasil disisipkan.', 'sukses');
        });

        // 7. Toggle Mode Visual <-> Kode Sumber HTML
        if (btnToggleHtml) {
            btnToggleHtml.addEventListener('click', function () {
                modeHtmlAktif = !modeHtmlAktif;
                if (modeHtmlAktif) {
                    textareaHtml.value = editorVisual.innerHTML;
                    editorVisual.style.display = 'none';
                    textareaHtml.style.display = 'block';
                    this.classList.add('aktif');
                    if (statusMode) {
                        statusMode.textContent = 'Mode Kode HTML Aktif • Edit struktur HTML, banner, atau kode iklan secara langsung';
                    }
                    textareaHtml.focus();
                } else {
                    sinkronKeVisual();
                    textareaHtml.style.display = 'none';
                    editorVisual.style.display = 'block';
                    this.classList.remove('aktif');
                    if (statusMode) {
                        statusMode.textContent = 'Mode Visual Aktif • Mendukung elemen HTML penuh, gambar, banner, & blok iklan';
                    }
                    editorVisual.focus();
                }
            });
        }

        formBerita.addEventListener('submit', function () {
            if (!modeHtmlAktif) {
                textareaHtml.value = editorVisual.innerHTML;
            }
        });

        // ======================================================================
        // 8. SISTEM CROPPER INTERAKTIF UNIVERSAL (UNTUK SEMUA UPLOAD GAMBAR)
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
            target: '',
            img: null,
            zoom: 1,
            rotate: 0,
            flipH: 1,
            aspectRatio: null,
            box: { x: 80, y: 40, w: 600, h: 320 },
            dragMode: null,
            startMouse: { x: 0, y: 0 },
            startBox: { x: 0, y: 0, w: 0, h: 0 },
            drawRect: { x: 0, y: 0, w: 0, h: 0, scale: 1, srcW: 1, srcH: 1 }
        };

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

        function hitungDrawRect(off) {
            const skalaDasar = Math.min((canvas.width - 36) / off.width, (canvas.height - 36) / off.height);
            const skalaTotal = skalaDasar * cropState.zoom;
            const drawW      = off.width * skalaTotal;
            const drawH      = off.height * skalaTotal;
            const drawX      = (canvas.width - drawW) / 2;
            const drawY      = (canvas.height - drawH) / 2;
            return { x: drawX, y: drawY, w: drawW, h: drawH, scale: skalaTotal, srcW: off.width, srcH: off.height };
        }

        function inisialisasiKotakCropSesuaiGambar() {
            const off = buatKanvasGambarTertransformasi();
            if (!off) return;
            const dr = hitungDrawRect(off);
            cropState.drawRect = dr;

            // Batas area gambar aktif di dalam kanvas
            const imgLeft   = Math.max(8, dr.x);
            const imgTop    = Math.max(8, dr.y);
            const imgRight  = Math.min(canvas.width - 8, dr.x + dr.w);
            const imgBottom = Math.min(canvas.height - 8, dr.y + dr.h);
            const availW    = Math.max(60, imgRight - imgLeft);
            const availH    = Math.max(60, imgBottom - imgTop);

            let w = Math.round(availW * 0.88);
            let h = Math.round(availH * 0.88);

            if (cropState.aspectRatio) {
                h = Math.round(w / cropState.aspectRatio);
                if (h > availH * 0.92) {
                    h = Math.round(availH * 0.92);
                    w = Math.round(h * cropState.aspectRatio);
                }
            }

            cropState.box = {
                x: Math.round(imgLeft + (availW - w) / 2),
                y: Math.round(imgTop + (availH - h) / 2),
                w: Math.max(40, w),
                h: Math.max(40, h)
            };
        }

        function setRasioAktif(ratioStr) {
            document.querySelectorAll('.crop-ratio-btn').forEach(function (b) {
                b.classList.toggle('aktif', b.getAttribute('data-ratio') === ratioStr);
            });
            cropState.aspectRatio = ratioStr === 'free' ? null : parseFloat(ratioStr);
            inisialisasiKotakCropSesuaiGambar();
            gambarCanvasCropper();
        }

        document.querySelectorAll('.crop-ratio-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setRasioAktif(this.getAttribute('data-ratio'));
            });
        });

        function gambarCanvasCropper() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            const off = buatKanvasGambarTertransformasi();
            if (!off) return;

            const dr = hitungDrawRect(off);
            cropState.drawRect = dr;

            ctx.drawImage(off, dr.x, dr.y, dr.w, dr.h);

            const b = cropState.box;
            ctx.fillStyle = 'rgba(15, 23, 42, 0.62)';
            ctx.fillRect(0, 0, canvas.width, b.y);
            ctx.fillRect(0, b.y + b.h, canvas.width, canvas.height - (b.y + b.h));
            ctx.fillRect(0, b.y, b.x, b.h);
            ctx.fillRect(b.x + b.w, b.y, canvas.width - (b.x + b.w), b.h);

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

            const outW = Math.max(1, Math.round(b.w / dr.scale));
            const outH = Math.max(1, Math.round(b.h / dr.scale));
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
            const tol = 15;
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
            if (!document.body.contains(canvas)) return;
            if (!cropState.dragMode) {
                if (!e.touches && e.target === canvas) {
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
                gambarCanvasCropper();
                return;
            }

            let nx = sb.x, ny = sb.y, nw = sb.w, nh = sb.h;
            const r = cropState.aspectRatio;

            if (cropState.dragMode === 'se') {
                nw = Math.max(minSize, Math.min(canvas.width - sb.x, sb.w + dx));
                nh = r ? Math.round(nw / r) : Math.max(minSize, Math.min(canvas.height - sb.y, sb.h + dy));
                if (r && sb.y + nh > canvas.height) {
                    nh = canvas.height - sb.y;
                    nw = Math.round(nh * r);
                }
            } else if (cropState.dragMode === 'sw') {
                const maxW = sb.x + sb.w;
                nw = Math.max(minSize, Math.min(maxW, sb.w - dx));
                nh = r ? Math.round(nw / r) : Math.max(minSize, Math.min(canvas.height - sb.y, sb.h + dy));
                if (r && sb.y + nh > canvas.height) {
                    nh = canvas.height - sb.y;
                    nw = Math.round(nh * r);
                }
                nx = sb.x + sb.w - nw;
            } else if (cropState.dragMode === 'ne') {
                const maxH = sb.y + sb.h;
                nw = Math.max(minSize, Math.min(canvas.width - sb.x, sb.w + dx));
                nh = r ? Math.round(nw / r) : Math.max(minSize, Math.min(maxH, sb.h - dy));
                if (r && nh > maxH) {
                    nh = maxH;
                    nw = Math.round(nh * r);
                }
                ny = sb.y + sb.h - nh;
            } else if (cropState.dragMode === 'nw') {
                const maxW = sb.x + sb.w;
                const maxH = sb.y + sb.h;
                nw = Math.max(minSize, Math.min(maxW, sb.w - dx));
                nh = r ? Math.round(nw / r) : Math.max(minSize, Math.min(maxH, sb.h - dy));
                if (r && nh > maxH) {
                    nh = maxH;
                    nw = Math.round(nh * r);
                }
                nx = sb.x + sb.w - nw;
                ny = sb.y + sb.h - nh;
            }

            if (nw >= minSize && nh >= minSize) {
                cropState.box = { x: nx, y: ny, w: nw, h: nh };
                gambarCanvasCropper();
            }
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
            inisialisasiKotakCropSesuaiGambar();
            gambarCanvasCropper();
        });
        document.getElementById('btnCropPutarKanan').addEventListener('click', function () {
            cropState.rotate += 90;
            inisialisasiKotakCropSesuaiGambar();
            gambarCanvasCropper();
        });
        document.getElementById('btnCropBalikH').addEventListener('click', function () {
            cropState.flipH *= -1;
            gambarCanvasCropper();
        });
        document.getElementById('btnCropReset').addEventListener('click', function () {
            cropState.zoom = 1;
            cropState.rotate = 0;
            cropState.flipH = 1;
            if (rangeZoom) rangeZoom.value = '1';
            inisialisasiKotakCropSesuaiGambar();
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
                notifToast('Pilih berkas gambar yang valid (JPG, PNG, WEBP, GIF).', 'peringatan');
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
                        document.getElementById('inputCaptionMediaEditor').value = '';
                        panelOpsiEditor.style.display = 'block';
                        opsiGambarEd.style.display    = 'block';
                        setRasioAktif('free');
                    } else if (targetMode === 'editor_banner') {
                        judulModalCrop.textContent = 'Crop & Sisipkan Banner ke Dalam Berita';
                        document.getElementById('inputJudulBannerEditor').value = '';
                        document.getElementById('inputLinkBannerEditor').value = '';
                        panelOpsiEditor.style.display = 'block';
                        opsiBannerEd.style.display    = 'block';
                        setRasioAktif('3');
                    } else if (targetMode === 'editor_iklan') {
                        judulModalCrop.textContent = 'Crop & Sisipkan Blok Iklan / Promo ke Dalam Berita';
                        document.getElementById('inputJudulIklanEditor').value = '';
                        document.getElementById('inputLinkIklanEditor').value = '';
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

        // Intersepsi Paste Gambar langsung ke dalam editor agar tetap melalui fitur Crop
        editorVisual.addEventListener('paste', function (e) {
            const items = (e.clipboardData || window.clipboardData)?.items;
            if (!items) return;
            for (let i = 0; i < items.length; i++) {
                if (items[i].type && items[i].type.startsWith('image/')) {
                    const file = items[i].getAsFile();
                    if (file) {
                        e.preventDefault();
                        simpanPosisiKursor();
                        bukaModalCropperDenganFile(file, 'editor_gambar');
                        return;
                    }
                }
            }
        });

        // Ekspor hasil crop dan terapkan ke form atau unggah langsung ke editor
        btnTerapkanCrop.addEventListener('click', async function () {
            const off = buatKanvasGambarTertransformasi();
            if (!off) return;

            const dr = cropState.drawRect;
            const b  = cropState.box;

            // Pastikan area potong terkunci di dalam batas piksel gambar asli
            const rawX = (b.x - dr.x) / dr.scale;
            const rawY = (b.y - dr.y) / dr.scale;
            const rawW = b.w / dr.scale;
            const rawH = b.h / dr.scale;

            const srcX = Math.max(0, Math.min(off.width - 10, rawX));
            const srcY = Math.max(0, Math.min(off.height - 10, rawY));
            const srcW = Math.max(10, Math.min(off.width - srcX, rawW - Math.max(0, -rawX)));
            const srcH = Math.max(10, Math.min(off.height - srcY, rawH - Math.max(0, -rawY)));

            const maxLebar   = 1600;
            const rasioSkala = srcW > maxLebar ? maxLebar / srcW : 1;
            const outW       = Math.max(10, Math.round(srcW * rasioSkala));
            const outH       = Math.max(10, Math.round(srcH * rasioSkala));

            const outCanvas  = document.createElement('canvas');
            outCanvas.width  = outW;
            outCanvas.height = outH;
            const octx = outCanvas.getContext('2d');
            octx.drawImage(off, srcX, srcY, srcW, srcH, 0, 0, outW, outH);

            const mime    = selectFormat ? selectFormat.value : 'image/webp';
            const dataUrl = outCanvas.toDataURL(mime, 0.90);

            // Target 1: Gambar Sampul / Banner Atas / Banner Bawah
            if (['cover', 'banner_atas', 'banner_bawah'].includes(cropState.target)) {
                const mapTarget = {
                    cover: { prev: 'previewGambarUtama', hid: 'croppedGambarUtama', inp: 'inputGambarUtama' },
                    banner_atas: { prev: 'previewBannerAtas', hid: 'croppedBannerAtas', inp: 'inputBannerAtas' },
                    banner_bawah: { prev: 'previewBannerBawah', hid: 'croppedBannerBawah', inp: 'inputBannerBawah' }
                }[cropState.target];

                const prevEl = document.getElementById(mapTarget.prev);
                const hidEl  = document.getElementById(mapTarget.hid);
                const inpEl  = document.getElementById(mapTarget.inp);

                if (prevEl) {
                    prevEl.src = dataUrl;
                    prevEl.style.display = 'block';
                }
                if (hidEl) hidEl.value = dataUrl;
                // Kosongkan input file mentah agar tidak mengirim file asli berukuran besar ganda saat submit
                if (inpEl) inpEl.value = '';

                tutupModalCropper();
                notifToast('Gambar berhasil dipotong dan siap disimpan.', 'sukses');
                return;
            }

            // Target 2: Upload Media ke Dalam Editor (Gambar / Banner / Iklan)
            btnTerapkanCrop.disabled = true;
            btnTerapkanCrop.textContent = 'Mengunggah ke Artikel...';

            try {
                const csrfInput = formBerita.querySelector('input[name="' + csrfTokenName + '"]');
                const formData  = new FormData();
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
                    const cap   = (document.getElementById('inputCaptionMediaEditor').value || '').trim();
                    const lebar = document.getElementById('selectLebarMediaEditor').value || '100%';
                    blokHtml =
                        '<figure class="berita-media-figure" style="max-width:' + lebar + ';margin:18px auto;">' +
                            '<img src="' + res.url + '" alt="' + cap.replace(/"/g, '&quot;') + '" style="width:100%;height:auto;border-radius:8px;display:block;">' +
                            (cap ? '<figcaption>' + cap.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</figcaption>' : '') +
                        '</figure><p><br></p>';
                } else if (cropState.target === 'editor_banner') {
                    const judulB = (document.getElementById('inputJudulBannerEditor').value || '').trim();
                    const linkB  = lengkapiProtokolUrl(document.getElementById('inputLinkBannerEditor').value || '');
                    const isiGambar =
                        '<img src="' + res.url + '" alt="' + judulB.replace(/"/g, '&quot;') + '" style="width:100%;height:auto;display:block;">' +
                        (judulB ? '<div style="padding:10px 14px;background:#0f766e;color:#ffffff;font-weight:700;font-size:14px;">' + judulB.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</div>' : '');

                    blokHtml =
                        '<div class="berita-banner-embed" style="margin:20px 0;border-radius:10px;overflow:hidden;border:1px solid #cbd5e1;box-shadow:0 4px 12px rgba(15,23,42,0.06);">' +
                            (linkB ? '<a href="' + linkB.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener" style="text-decoration:none;display:block;">' + isiGambar + '</a>' : isiGambar) +
                        '</div><p><br></p>';
                } else if (cropState.target === 'editor_iklan') {
                    const labelI = (document.getElementById('inputLabelIklanEditor').value || 'INFORMASI SPONSOR / IKLAN').trim();
                    const judulI = (document.getElementById('inputJudulIklanEditor').value || '').trim();
                    const linkI  = lengkapiProtokolUrl(document.getElementById('inputLinkIklanEditor').value || '');
                    const ctaI   = (document.getElementById('inputCtaIklanEditor').value || 'Selengkapnya').trim();

                    blokHtml =
                        '<aside class="berita-iklan-embed" style="margin:22px 0;padding:12px;background:#fffbeb;border:1px solid #fde68a;border-radius:12px;">' +
                            '<div style="font-size:10.5px;font-weight:700;letter-spacing:0.06em;color:#b45309;text-transform:uppercase;margin-bottom:6px;">' + labelI.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</div>' +
                            (linkI
                                ? '<a href="' + linkI.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener sponsored" style="display:block;text-decoration:none;">' +
                                      '<img src="' + res.url + '" alt="Iklan" style="width:100%;height:auto;border-radius:8px;display:block;">' +
                                  '</a>'
                                : '<img src="' + res.url + '" alt="Iklan" style="width:100%;height:auto;border-radius:8px;display:block;">') +
                            ((judulI || linkI)
                                ? '<div style="margin-top:10px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">' +
                                      '<div style="font-weight:700;font-size:14px;color:#0f172a;">' + judulI.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</div>' +
                                      (linkI ? '<a href="' + linkI.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener sponsored" style="display:inline-block;padding:6px 14px;background:#d97706;color:#ffffff;font-size:12.5px;font-weight:700;border-radius:7px;text-decoration:none;">' + ctaI.replace(/</g, '&lt;').replace(/>/g, '&gt;') + ' &rarr;</a>' : '') +
                                  '</div>'
                                : '') +
                        '</aside><p><br></p>';
                }

                tutupModalCropper();
                sisipkanHtmlKeEditor(blokHtml);
                notifToast('Media hasil crop berhasil disisipkan ke dalam isi berita.', 'sukses');
            } catch (err) {
                notifToast(err.message || 'Terjadi kesalahan saat mengunggah media.', 'error');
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
