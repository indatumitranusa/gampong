<?php
$pengaturan     = is_array($pengaturan ?? null) ? $pengaturan : [];
$sebutanDesa    = trim((string) ($sebutanDesa ?? ($pengaturan['sebutan_desa'] ?? 'Gampong'))) ?: 'Gampong';
$namaDesa       = trim((string) ($namaDesa ?? ($pengaturan['nama_desa'] ?? '')));
$desaLengkap    = trim((string) ($desaLengkap ?? trim($sebutanDesa . ' ' . $namaDesa)));
$logoDesaUrl    = trim((string) ($logoDesaUrl ?? ''));
$metadataRaw    = trim((string) ($metadataSistem ?? ''));

$set = static function (string $kunci, string $default = '') use ($pengaturan): string {
    if (! array_key_exists($kunci, $pengaturan) || $pengaturan[$kunci] === null) {
        return $default;
    }
    return (string) $pengaturan[$kunci];
};

$formatTautanLuar = static function (?string $url): string {
    $bersih = trim((string) $url);
    if ($bersih === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $bersih)) {
        return $bersih;
    }
    return 'https://' . ltrim($bersih, '/');
};

$metadataFooter = static function () use ($metadataRaw, $pengaturan, $sebutanDesa, $namaDesa): string {
    if ($metadataRaw !== '') {
        return $metadataRaw;
    }
    if (function_exists('metadata_pembuatan_desa')) {
        return metadata_pembuatan_desa($pengaturan);
    }
    return trim($sebutanDesa . ' ' . $namaDesa) . ' , ' . date('Y');
};

$inputPetaUtama = trim($set('peta_embed_url')) !== '' ? $set('peta_embed_url') : $set('peta_share_url');
$petaInfo       = is_array($petaData ?? null)
    ? $petaData
    : (function_exists('konversi_url_google_maps')
        ? konversi_url_google_maps($inputPetaUtama, $set('peta_koordinat'))
        : ['embed_url' => '', 'share_url' => '', 'koordinat' => '']);

$petaEmbedFinal = trim((string) ($petaInfo['embed_url'] ?? ''));
$petaShareFinal = trim((string) ($petaInfo['share_url'] ?? ''));
if ($petaShareFinal === '') {
    $petaShareFinal = trim($set('peta_share_url'));
}
$petaKoordinat = trim((string) ($petaInfo['koordinat'] ?? $set('peta_koordinat')));

$waBersih = preg_replace('/[^0-9]/', '', $set('kontak_whatsapp_publik'));
if ($waBersih !== '' && str_starts_with($waBersih, '0')) {
    $waBersih = '62' . substr($waBersih, 1);
}

$fbUrl = $formatTautanLuar($set('sosmed_facebook'));
$igUrl = $formatTautanLuar($set('sosmed_instagram'));
$ytUrl = $formatTautanLuar($set('sosmed_youtube'));
$ttUrl = $formatTautanLuar($set('sosmed_tiktok'));

$jsFile = FCPATH . 'assets/js/publik/beranda.js';
$jsVer  = is_file($jsFile) ? (string) filemtime($jsFile) : '7';
?>
</main>

<!-- Footer Portal Publik -->
<footer class="pb-footer">
    <div class="pb-container">
        <div class="pb-footer-grid">
            <div>
                <div class="pb-footer-brand">
                    <?php if ($logoDesaUrl !== ''): ?>
                        <img src="<?= esc($logoDesaUrl) ?>" alt="Logo <?= esc($desaLengkap) ?>" class="pb-footer-logo">
                    <?php endif; ?>
                    <h3 class="pb-footer-title" style="margin:0;"><?= esc($desaLengkap) ?></h3>
                </div>
                <p style="font-size:0.86rem;line-height:1.65;margin:0 0 0.85rem;">
                    <?= esc($set('footer_deskripsi')) ?>
                </p>
                <?php if (trim($set('kontak_alamat_publik')) !== ''): ?>
                    <div style="font-size:0.84rem;color:#e2e8f0;">📍 <?= esc($set('kontak_alamat_publik')) ?></div>
                <?php endif; ?>

                <div class="pb-sosmed-list">
                    <?php if ($fbUrl !== ''): ?>
                        <a href="<?= esc($fbUrl) ?>" target="_blank" rel="noopener" class="pb-sosmed-pill">Facebook</a>
                    <?php endif; ?>
                    <?php if ($igUrl !== ''): ?>
                        <a href="<?= esc($igUrl) ?>" target="_blank" rel="noopener" class="pb-sosmed-pill">Instagram</a>
                    <?php endif; ?>
                    <?php if ($ytUrl !== ''): ?>
                        <a href="<?= esc($ytUrl) ?>" target="_blank" rel="noopener" class="pb-sosmed-pill">YouTube</a>
                    <?php endif; ?>
                    <?php if ($ttUrl !== ''): ?>
                        <a href="<?= esc($ttUrl) ?>" target="_blank" rel="noopener" class="pb-sosmed-pill">TikTok</a>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <h4 class="pb-footer-title">Kontak Pelayanan</h4>
                <div class="pb-footer-contact">
                    <?php if (trim($set('kontak_telepon_publik')) !== ''): ?>
                        <span>📞 Telepon: <?= esc($set('kontak_telepon_publik')) ?></span>
                    <?php endif; ?>
                    <?php if ($waBersih !== ''): ?>
                        <a href="https://wa.me/<?= esc($waBersih) ?>" target="_blank" rel="noopener" style="color:#5eead4;font-weight:600;">
                            💬 WhatsApp: <?= esc($set('kontak_whatsapp_publik')) ?>
                        </a>
                    <?php endif; ?>
                    <?php if (trim($set('kontak_email_publik')) !== ''): ?>
                        <a href="mailto:<?= esc($set('kontak_email_publik')) ?>">
                            ✉️ Email: <?= esc($set('kontak_email_publik')) ?>
                        </a>
                    <?php endif; ?>
                    <?php if (trim($set('jam_pelayanan_publik')) !== ''): ?>
                        <span style="font-size:0.8rem;color:#94a3b8;">🕒 <?= esc($set('jam_pelayanan_publik')) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <h4 class="pb-footer-title">Lokasi Kantor</h4>
                <?php if ($petaEmbedFinal !== ''): ?>
                    <iframe src="<?= esc($petaEmbedFinal) ?>" class="pb-footer-map" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi <?= esc($desaLengkap) ?>"></iframe>
                    <?php if ($petaShareFinal !== ''): ?>
                        <a href="<?= esc($petaShareFinal) ?>" target="_blank" rel="noopener" class="pb-map-external">
                            <span>🗺️ Buka di Google Maps</span>
                            <?php if ($petaKoordinat !== ''): ?>
                                <span style="opacity:0.85;font-weight:500;">(<?= esc($petaKoordinat) ?>)</span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                <?php elseif ($petaShareFinal !== ''): ?>
                    <p style="font-size:0.83rem;color:#cbd5e1;margin:0 0 0.6rem;">Lihat lokasi kantor <?= esc($desaLengkap) ?> langsung melalui Google Maps:</p>
                    <a href="<?= esc($petaShareFinal) ?>" target="_blank" rel="noopener" class="pb-map-external">🗺️ Buka Lokasi di Google Maps</a>
                <?php else: ?>
                    <p style="font-size:0.83rem;color:#94a3b8;margin:0;">Peta lokasi kantor belum disematkan pada pengaturan publik.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="pb-footer-bottom">
            <span>&copy; <?= esc($metadataFooter()) ?>. Hak Cipta Dilindungi.</span>
            <span>Sistem Informasi &amp; Portal Publik <?= esc($desaLengkap) ?></span>
        </div>
    </div>
</footer>

<button type="button" class="pb-backtop" id="pbBackTop" aria-label="Kembali ke atas">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="18 15 12 9 6 15"></polyline>
    </svg>
</button>

<script src="<?= base_url('assets/js/publik.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/publik.js') ?: '1' ?>" defer></script>
</body>
</html>
