<?= view('publik/_header') ?>

<?php
$b = is_array($berita ?? null) ? $berita : [];

$judul        = trim((string) ($b['judul'] ?? 'Detail Berita'));
if ($judul === '') {
    $judul = 'Detail Berita';
}
$slug         = (string) ($b['slug'] ?? '');
$kategori     = trim((string) ($b['kategori'] ?? 'Berita Gampong'));
$ringkasan    = trim((string) ($b['ringkasan'] ?? ''));
$kontenHtml   = (string) ($b['konten_html'] ?? '');
$penulis      = trim((string) ($b['penulis'] ?? 'Redaksi Gampong'));
$captionFoto  = trim((string) ($b['keterangan_gambar'] ?? ''));
$unggulan     = (int) ($b['unggulan'] ?? 0) === 1;
$dibaca       = (int) ($b['dibaca'] ?? 0);
$desaNama     = trim((string) ($desaLengkap ?? 'Gampong Bantayan Barat'));
$lambangUrl   = trim((string) ($logoUrl ?? $faviconUrl ?? ''));

$resolveUploadUrl = static function (?string $val): string {
    $v = trim((string) $val);
    if ($v === '') {
        return '';
    }
    if (preg_match('~^(https?:)?//~i', $v) || str_starts_with($v, 'data:')) {
        return $v;
    }
    $bersih = ltrim($v, '/');
    if (strpos($bersih, '/') !== false) {
        return base_url($bersih);
    }
    return base_url('uploads/berita/' . $bersih);
};

$gambarUrl       = (string) ($b['cover_url'] ?? $resolveUploadUrl($b['gambar_utama'] ?? ''));
$bannerAtasUrl   = (string) ($b['banner_atas_url'] ?? $resolveUploadUrl($b['banner_atas'] ?? ''));
$linkBannerAtas  = trim((string) ($b['link_banner_atas'] ?? ''));
$bannerBawahUrl  = (string) ($b['banner_bawah_url'] ?? $resolveUploadUrl($b['banner_bawah'] ?? ''));
$linkBannerBawah = trim((string) ($b['link_banner_bawah'] ?? ''));

$formatTanggalId = static function (?string $tgl): string {
    if ($tgl === null || trim($tgl) === '') {
        return '-';
    }
    $ts = strtotime($tgl);
    if ($ts === false) {
        return $tgl;
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    return date('d', $ts) . ' ' . ($bulan[(int) date('n', $ts)] ?? '') . ' ' . date('Y', $ts) . ' • ' . date('H:i', $ts) . ' WIB';
};

$tanggalTampil = $formatTanggalId($b['tanggal_terbit'] ?? $b['created_at'] ?? null);

$tagRaw  = trim((string) ($b['tag'] ?? ''));
$tagList = $tagRaw !== '' ? array_filter(array_map('trim', explode(',', $tagRaw))) : [];

$shareUrl     = $slug !== '' ? site_url('berita/' . $slug) : current_url();
$shareTextEnc = rawurlencode($judul . ' — ' . $shareUrl);
$shareUrlEnc  = rawurlencode($shareUrl);

$daftarTerkait = is_array($beritaTerkait ?? null) ? $beritaTerkait : [];

$judulTabOtomatis = $judul . ($kategori !== '' ? ' — ' . $kategori : '') . ' | ' . $desaNama;
?>

<!-- Header Sub-Halaman -->
<section class="pb-subhero bd-subhero">
    <div class="pb-container">
        <div class="pb-subhero-inner bd-subhero-inner">
            <nav class="pb-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>">Beranda</a>
                <span>/</span>
                <a href="<?= site_url('berita') ?>">Berita &amp; Kegiatan</a>
                <span>/</span>
                <span><?= esc($kategori) ?></span>
            </nav>

            <div class="bd-hero-badge-row">
                <span class="bd-cat-pill"><?= esc($kategori) ?></span>
                <?php if ($unggulan): ?>
                    <span class="bd-cat-pill" style="background: var(--pb-aksen); border-color: var(--pb-aksen);">★ Headline Utama</span>
                <?php endif; ?>
            </div>

            <h1><?= esc($judul) ?></h1>

            <div class="bd-hero-meta">
                <span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <?= esc($tanggalTampil) ?>
                </span>
                <span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <?= esc($penulis) ?>
                </span>
                <span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    Dibaca <?= number_format($dibaca, 0, ',', '.') ?> kali
                </span>
            </div>
        </div>
    </div>
</section>

<!-- Tab Navigasi Cepat Layanan Publik -->
<div class="pb-container pb-service-tabs-wrap">
    <div class="pb-service-tabs" role="navigation" aria-label="Navigasi Layanan Publik">
        <a href="<?= site_url('cek-penduduk') ?>" class="pb-service-tab">
            <span>🪪</span>
            <span>Cek Identitas</span>
        </a>
        <a href="<?= site_url('cek-bansos') ?>" class="pb-service-tab">
            <span>🤝</span>
            <span>Cek Bansos</span>
        </a>
        <a href="<?= site_url('verifikasi-surat') ?>" class="pb-service-tab">
            <span>🛡️</span>
            <span>Cek Keaslian Surat</span>
        </a>
    </div>
</div>

<!-- Konten Utama & Sidebar -->
<section class="bd-section">
    <div class="pb-container">
        <?php if ($bannerAtasUrl !== ''): ?>
            <div style="margin-bottom: 1.35rem;">
                <?php if ($linkBannerAtas !== ''): ?>
                    <a href="<?= esc($linkBannerAtas) ?>" target="_blank" rel="noopener noreferrer" style="display: block; border-radius: var(--pb-radius-lg); overflow: hidden; border: 1px solid var(--pb-border); box-shadow: var(--pb-shadow-xs);">
                        <img src="<?= esc($bannerAtasUrl) ?>" alt="Banner Informasi" style="width: 100%; max-height: 220px; object-fit: cover;">
                    </a>
                <?php else: ?>
                    <div style="border-radius: var(--pb-radius-lg); overflow: hidden; border: 1px solid var(--pb-border); box-shadow: var(--pb-shadow-xs);">
                        <img src="<?= esc($bannerAtasUrl) ?>" alt="Banner Informasi" style="width: 100%; max-height: 220px; object-fit: cover;">
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="bd-layout">
            <article class="bd-article-card">
                <figure class="bd-cover-figure">
                    <div class="bd-cover-frame">
                        <?php if ($gambarUrl !== ''): ?>
                            <img
                                src="<?= esc($gambarUrl) ?>"
                                alt="<?= esc($judul) ?>"
                                class="bd-cover-img"
                                data-has-fallback
                            >
                            <div class="pb-cover-fallback pb-hidden">
                                <?php if ($lambangUrl !== ''): ?>
                                    <img src="<?= esc($lambangUrl) ?>" alt="Lambang <?= esc($desaNama) ?>" style="width: 56px; height: 56px; object-fit: contain; margin-bottom: 0.45rem;">
                                <?php endif; ?>
                                <span><?= esc($desaNama) ?></span>
                            </div>
                        <?php else: ?>
                            <div class="pb-cover-fallback">
                                <?php if ($lambangUrl !== ''): ?>
                                    <img src="<?= esc($lambangUrl) ?>" alt="Lambang <?= esc($desaNama) ?>" style="width: 56px; height: 56px; object-fit: contain; margin-bottom: 0.45rem;">
                                <?php endif; ?>
                                <span><?= esc($desaNama) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if ($captionFoto !== ''): ?>
                        <figcaption class="bd-cover-caption"><?= esc($captionFoto) ?></figcaption>
                    <?php endif; ?>
                </figure>

                <div class="bd-article-body">
                    <div class="bd-toolbar">
                        <div class="bd-toolbar-info">
                            <?php if ($lambangUrl !== ''): ?>
                                <img src="<?= esc($lambangUrl) ?>" alt="Lambang <?= esc($desaNama) ?>" style="width: 22px; height: 22px; object-fit: contain; flex-shrink: 0;">
                            <?php else: ?>
                                <span class="bd-publisher-dot"></span>
                            <?php endif; ?>
                            <span>Publikasi Resmi <strong><?= esc($desaNama) ?></strong></span>
                        </div>
                        <button type="button" class="pb-btn pb-btn-sekunder pb-btn-sm bd-print-btn" onclick="window.print()">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                <rect x="6" y="14" width="12" height="8"></rect>
                            </svg>
                            <span>Cetak Berita</span>
                        </button>
                    </div>

                    <?php if ($ringkasan !== ''): ?>
                        <div class="bd-lead">
                            <?= esc($ringkasan) ?>
                        </div>
                    <?php endif; ?>

                    <div class="pb-prose bd-content">
                        <?php if (trim($kontenHtml) !== ''): ?>
                            <?= $kontenHtml ?>
                        <?php else: ?>
                            <p>Konten berita belum tersedia.</p>
                        <?php endif; ?>
                    </div>

                    <?php if ($bannerBawahUrl !== ''): ?>
                        <div style="margin-top: 1.5rem;">
                            <?php if ($linkBannerBawah !== ''): ?>
                                <a href="<?= esc($linkBannerBawah) ?>" target="_blank" rel="noopener noreferrer" style="display: block; border-radius: var(--pb-radius-md); overflow: hidden; border: 1px solid var(--pb-border);">
                                    <img src="<?= esc($bannerBawahUrl) ?>" alt="Banner Informasi Tambahan" style="width: 100%; max-height: 220px; object-fit: cover;">
                                </a>
                            <?php else: ?>
                                <div style="border-radius: var(--pb-radius-md); overflow: hidden; border: 1px solid var(--pb-border);">
                                    <img src="<?= esc($bannerBawahUrl) ?>" alt="Banner Informasi Tambahan" style="width: 100%; max-height: 220px; object-fit: cover;">
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (! empty($tagList)): ?>
                        <div class="bd-tags-wrap">
                            <span class="bd-tags-lbl">Tag:</span>
                            <div class="bd-tags-list">
                                <?php foreach ($tagList as $t): ?>
                                    <a href="<?= site_url('berita?q=' . rawurlencode($t)) ?>" class="bd-tag-pill">
                                        #<?= esc($t) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="bd-share-bar">
                        <div class="bd-share-label">
                            <strong>Bagikan Berita Ini</strong>
                            <span>Sebarkan informasi resmi gampong kepada warga</span>
                        </div>
                        <div class="bd-share-btns">
                            <a href="https://api.whatsapp.com/send?text=<?= $shareTextEnc ?>" target="_blank" rel="noopener noreferrer" class="bd-share-btn is-wa">
                                <span>WhatsApp</span>
                            </a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrlEnc ?>" target="_blank" rel="noopener noreferrer" class="bd-share-btn is-fb">
                                <span>Facebook</span>
                            </a>
                            <button type="button" class="bd-share-btn is-copy" data-copy-url="<?= esc($shareUrl) ?>">
                                <span>Salin Tautan</span>
                            </button>
                        </div>
                    </div>

                    <div class="bd-back-row">
                        <a href="<?= site_url('berita') ?>" class="pb-btn pb-btn-outline">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                <line x1="19" y1="12" x2="5" y2="12"></line>
                                <polyline points="12 19 5 12 12 5"></polyline>
                            </svg>
                            <span>Kembali ke Daftar Berita</span>
                        </a>
                    </div>
                </div>
            </article>

            <aside class="bd-sidebar" aria-label="Informasi Tambahan">
                <div class="bd-side-card">
                    <h2 class="bd-side-title">Layanan Mandiri Warga</h2>
                    <div class="bd-quick-links">
                        <a href="<?= site_url('cek-penduduk') ?>" class="bd-quick-link">
                            <span class="bd-quick-ico is-id">🪪</span>
                            <span class="bd-quick-text">
                                <strong>Cek Identitas Penduduk</strong>
                                <small>Periksa status NIK / Nomor KK</small>
                            </span>
                        </a>
                        <a href="<?= site_url('cek-bansos') ?>" class="bd-quick-link">
                            <span class="bd-quick-ico is-bansos">🤝</span>
                            <span class="bd-quick-text">
                                <strong>Cek Penerima Bansos</strong>
                                <small>Transparansi bantuan sosial warga</small>
                            </span>
                        </a>
                        <a href="<?= site_url('verifikasi-surat') ?>" class="bd-quick-link">
                            <span class="bd-quick-ico is-surat">🛡️</span>
                            <span class="bd-quick-text">
                                <strong>Verifikasi QR Surat</strong>
                                <small>Cek keaslian dokumen gampong</small>
                            </span>
                        </a>
                    </div>
                </div>

                <?php if (! empty($daftarTerkait)): ?>
                    <div class="bd-side-card">
                        <div class="bd-side-head">
                            <h2 class="bd-side-title">Berita Terbaru Lainnya</h2>
                            <a href="<?= site_url('berita') ?>" class="bd-side-more">Semua</a>
                        </div>
                        <div class="bd-recent-list">
                            <?php foreach (array_slice($daftarTerkait, 0, 5) as $item): ?>
                                <?php
                                $itemJudul  = (string) ($item['judul'] ?? '');
                                $itemSlug   = (string) ($item['slug'] ?? '');
                                $itemUrl    = $itemSlug !== '' ? site_url('berita/' . $itemSlug) : site_url('berita');
                                $itemTgl    = $formatTanggalId($item['tanggal_terbit'] ?? $item['created_at'] ?? null);
                                $itemImgUrl = (string) ($item['cover_url'] ?? $resolveUploadUrl($item['gambar_utama'] ?? ''));
                                ?>
                                <a href="<?= esc($itemUrl) ?>" class="bd-recent-item">
                                    <div class="bd-recent-thumb">
                                        <?php if ($itemImgUrl !== ''): ?>
                                            <img src="<?= esc($itemImgUrl) ?>" alt="<?= esc($itemJudul) ?>" data-has-fallback>
                                            <div class="bd-recent-fallback pb-hidden">📰</div>
                                        <?php else: ?>
                                            <div class="bd-recent-fallback">📰</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="bd-recent-info">
                                        <div class="bd-recent-title"><?= esc($itemJudul) ?></div>
                                        <div class="bd-recent-date"><?= esc($itemTgl) ?></div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </aside>
        </div>

        <?php if (! empty($daftarTerkait)): ?>
            <div class="bd-related-section">
                <div class="pb-sec-head">
                    <div>
                        <h2 class="pb-sec-title">Baca Juga Berita Lainnya</h2>
                        <p class="pb-sec-sub">Informasi kegiatan dan pengumuman terbaru dari <?= esc($desaNama) ?></p>
                    </div>
                    <a href="<?= site_url('berita') ?>" class="pb-btn pb-btn-outline pb-btn-sm">Lihat Semua Berita</a>
                </div>

                <div class="pb-showcase-grid">
                    <?php foreach (array_slice($daftarTerkait, 0, 3) as $rel): ?>
                        <?php
                        $relJudul  = (string) ($rel['judul'] ?? '');
                        $relSlug   = (string) ($rel['slug'] ?? '');
                        $relUrl    = $relSlug !== '' ? site_url('berita/' . $relSlug) : site_url('berita');
                        $relKat    = trim((string) ($rel['kategori'] ?? 'Berita Gampong'));
                        $relRingk  = trim((string) ($rel['ringkasan'] ?? strip_tags((string) ($rel['konten_html'] ?? ''))));
                        $relTgl    = $formatTanggalId($rel['tanggal_terbit'] ?? $rel['created_at'] ?? null);
                        $relImgUrl = (string) ($rel['cover_url'] ?? $resolveUploadUrl($rel['gambar_utama'] ?? ''));
                        ?>
                        <article class="pb-media-card">
                            <a href="<?= esc($relUrl) ?>" class="pb-cover-link">
                                <span class="pb-cover-badge"><?= esc($relKat) ?></span>
                                <?php if ($relImgUrl !== ''): ?>
                                    <img src="<?= esc($relImgUrl) ?>" alt="<?= esc($relJudul) ?>" class="pb-cover-img" data-has-fallback>
                                    <div class="pb-cover-fallback pb-hidden">
                                        <span><?= esc($desaNama) ?></span>
                                    </div>
                                <?php else: ?>
                                    <div class="pb-cover-fallback">
                                        <span><?= esc($desaNama) ?></span>
                                    </div>
                                <?php endif; ?>
                            </a>
                            <div class="pb-media-body">
                                <div class="pb-media-meta">
                                    <span>📅 <?= esc($relTgl) ?></span>
                                </div>
                                <h3 class="pb-media-title">
                                    <a href="<?= esc($relUrl) ?>"><?= esc($relJudul) ?></a>
                                </h3>
                                <p class="pb-media-excerpt"><?= esc($relRingk) ?></p>
                                <div class="pb-media-foot">
                                    <a href="<?= esc($relUrl) ?>" class="pb-media-link">
                                        <span>Baca Selengkapnya</span>
                                        <span aria-hidden="true">→</span>
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
(function () {
    const judulOtomatis = <?= json_encode($judulTabOtomatis, JSON_UNESCAPED_UNICODE) ?>;
    if (judulOtomatis && document.title !== judulOtomatis) {
        document.title = judulOtomatis;
    }
})();
</script>

<?= view('publik/_footer') ?>
