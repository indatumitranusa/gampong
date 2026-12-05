<?php
$pengaturan  = (array) ($pengaturan ?? []);
$sebutanDesa = (string) ($sebutanDesa ?? 'Gampong');
$namaDesa    = (string) ($namaDesa ?? 'Bantayan Barat');
$desaLengkap = trim($sebutanDesa . ' ' . $namaDesa);
$warnaUtama  = trim((string) ($pengaturan['warna_utama_publik'] ?? '#0f766e')) ?: '#0f766e';
$warnaAksen  = trim((string) ($pengaturan['warna_aksen_publik'] ?? '#d97706')) ?: '#d97706';
$katAktif    = (string) ($kategoriAktif ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event, Hari Peringatan &amp; Berita Duka - <?= esc($desaLengkap) ?></title>
    <style>
        :root { --utama: <?= esc($warnaUtama) ?>; --aksen: <?= esc($warnaAksen) ?>; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Segoe UI', system-ui, sans-serif; background: #f8fafc; color: #0f172a; line-height: 1.6; }
        a { color: inherit; text-decoration: none; }
        .container { max-width: 1160px; margin: 0 auto; padding: 0 1.25rem; }
        .top-bar { background: var(--utama); color: #fff; padding: 2.2rem 0; }
        .top-bar h1 { margin: 0.35rem 0; font-size: 1.75rem; font-weight: 800; }
        .pills { display: flex; flex-wrap: wrap; gap: 0.45rem; margin: 1.25rem 0; }
        .pill { padding: 0.45rem 0.95rem; border-radius: 999px; font-size: 0.84rem; font-weight: 700; background: #fff; border: 1px solid #cbd5e1; color: #334155; }
        .pill.active { background: var(--utama); color: #fff; border-color: var(--utama); }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(330px, 1fr)); gap: 1.25rem; padding-bottom: 3rem; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; }
        .card-media { aspect-ratio: 16 / 9; background: #0f172a; display: flex; align-items: center; justify-content: center; color: #fff; overflow: hidden; }
        .card-media img { width: 100%; height: 100%; object-fit: cover; }
        .card-body { padding: 1.2rem; flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .detail-box { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; margin: 1.5rem 0 2rem; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06); }
    </style>
</head>
<body>

<div class="top-bar">
    <div class="container">
        <a href="<?= site_url('/') ?>" style="font-size:0.85rem;font-weight:700;opacity:0.9;">← Kembali ke Beranda <?= esc($desaLengkap) ?></a>
        <h1>Event, Hari Peringatan &amp; Berita Duka Warga</h1>
        <p style="margin:0;opacity:0.9;font-size:0.92rem;">Informasi resmi peringatan hari besar, pengumuman duka cita warga, dan agenda kegiatan <?= esc($desaLengkap) ?>.</p>
    </div>
</div>

<div class="container">
    <?php if (! empty($eventDetail)): ?>
        <?php
        $dKat = (string) ($eventDetail['kategori'] ?? 'kegiatan');
        $dImg = basename(trim((string) ($eventDetail['banner_gambar'] ?? '')));
        $dUrl = ($dImg !== '' && is_file(FCPATH . 'uploads/event_publik/' . $dImg))
            ? base_url('uploads/event_publik/' . $dImg)
            : '';
        ?>
        <div class="detail-box">
            <?php if ($dUrl !== ''): ?>
                <img src="<?= esc($dUrl) ?>" alt="<?= esc((string) $eventDetail['judul']) ?>" style="width:100%;max-height:440px;object-fit:cover;display:block;">
            <?php endif; ?>
            <div style="padding:1.75rem 2rem;">
                <div style="font-size:0.8rem;font-weight:700;color:var(--utama);margin-bottom:0.4rem;">
                    <?= $dKat === 'duka' ? '🕊️ BERITA DUKA CITA WARGA' : ($dKat === 'peringatan' ? '🎖️ BANNER HARI PERINGATAN' : '📅 AGENDA & KEGIATAN') ?>
                    <?= ! empty($eventDetail['tanggal_acara']) ? ' • ' . format_tanggal_ddmmyyyy((string) $eventDetail['tanggal_acara']) : '' ?>
                </div>
                <h2 style="margin:0 0 0.5rem;font-size:1.55rem;"><?= esc((string) $eventDetail['judul']) ?></h2>
                <?php if (! empty($eventDetail['subjudul'])): ?>
                    <p style="font-weight:600;color:#475569;margin:0 0 1rem;"><?= esc((string) $eventDetail['subjudul']) ?></p>
                <?php endif; ?>

                <?php if ($dKat === 'duka'): ?>
                    <div style="background:#0f172a;color:#fff;padding:1.25rem 1.5rem;border-radius:12px;margin-bottom:1.15rem;border-left:4px solid #eab308;">
                        <div style="color:#facc15;font-weight:800;font-size:0.82rem;">INNALILLAHI WA INNA ILAIHI RAJI'UN</div>
                        <div style="font-size:1.2rem;font-weight:800;margin:0.25rem 0;"><?= esc((string) ($eventDetail['nama_almarhum'] ?: $eventDetail['judul'])) ?></div>
                        <?php if (! empty($eventDetail['bin_binti'])): ?>
                            <div style="font-size:0.88rem;color:#cbd5e1;"><?= esc((string) $eventDetail['bin_binti']) ?></div>
                        <?php endif; ?>
                        <div style="font-size:0.84rem;color:#94a3b8;margin-top:0.45rem;">
                            <?= ! empty($eventDetail['umur_almarhum']) ? 'Usia: ' . esc((string) $eventDetail['umur_almarhum']) . ' | ' : '' ?>
                            <?= ! empty($eventDetail['dusun_almarhum']) ? 'Dusun ' . esc((string) $eventDetail['dusun_almarhum']) . ' | ' : '' ?>
                            <?= ! empty($eventDetail['tanggal_wafat']) ? 'Wafat: ' . format_tanggal_ddmmyyyy((string) $eventDetail['tanggal_wafat']) : '' ?>
                        </div>
                        <?php if (! empty($eventDetail['tempat_pemakaman'])): ?>
                            <div style="font-size:0.85rem;color:#f8fafc;margin-top:0.5rem;">Takziah / Pemakaman: <?= esc((string) $eventDetail['tempat_pemakaman']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div style="font-size:0.96rem;color:#1e293b;white-space:pre-line;">
                    <?= esc((string) ($eventDetail['deskripsi'] ?? '')) ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="pills">
        <a href="<?= site_url('event') ?>" class="pill <?= $katAktif === '' ? 'active' : '' ?>">Semua Banner</a>
        <a href="<?= site_url('event?kategori=peringatan') ?>" class="pill <?= $katAktif === 'peringatan' ? 'active' : '' ?>">🎖️ Hari Peringatan</a>
        <a href="<?= site_url('event?kategori=duka') ?>" class="pill <?= $katAktif === 'duka' ? 'active' : '' ?>">🕊️ Berita Duka Warga</a>
        <a href="<?= site_url('event?kategori=kegiatan') ?>" class="pill <?= $katAktif === 'kegiatan' ? 'active' : '' ?>">📅 Kegiatan Gampong</a>
        <a href="<?= site_url('event?kategori=pengumuman') ?>" class="pill <?= $katAktif === 'pengumuman' ? 'active' : '' ?>">📢 Pengumuman</a>
    </div>

    <div class="grid">
        <?php foreach (($semuaEvent ?? []) as $ev): ?>
            <?php
            $kat     = (string) ($ev['kategori'] ?? 'kegiatan');
            $imgFile = basename(trim((string) ($ev['banner_gambar'] ?? '')));
            $imgUrl  = ($imgFile !== '' && is_file(FCPATH . 'uploads/event_publik/' . $imgFile))
                ? base_url('uploads/event_publik/' . $imgFile)
                : '';
            ?>
            <div class="card">
                <div class="card-media">
                    <?php if ($imgUrl !== ''): ?>
                        <img src="<?= esc($imgUrl) ?>" alt="<?= esc((string) $ev['judul']) ?>">
                    <?php elseif ($kat === 'duka'): ?>
                        <div style="padding:1.25rem;text-align:center;background:#0f172a;width:100%;height:100%;display:flex;flex-direction:column;justify-content:center;">
                            <div style="font-size:0.72rem;color:#facc15;font-weight:800;">INNALILLAHI WA INNA ILAIHI RAJI'UN</div>
                            <div style="font-size:1.1rem;font-weight:800;margin:0.3rem 0;"><?= esc((string) ($ev['nama_almarhum'] ?: $ev['judul'])) ?></div>
                            <div style="font-size:0.78rem;color:#cbd5e1;"><?= esc((string) ($ev['dusun_almarhum'] ?? '')) ?></div>
                        </div>
                    <?php else: ?>
                        <div style="padding:1.25rem;text-align:center;background:<?= esc((string) ($ev['warna_latar'] ?: $warnaUtama)) ?>;width:100%;height:100%;display:flex;flex-direction:column;justify-content:center;">
                            <div style="font-size:1.5rem;"><?= $kat === 'peringatan' ? '🎖️' : '📅' ?></div>
                            <div style="font-weight:800;font-size:1rem;margin-top:0.3rem;"><?= esc((string) $ev['judul']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div>
                        <div style="font-size:0.76rem;font-weight:700;color:var(--utama);">
                            <?= $kat === 'duka' ? '🕊️ Berita Duka' : ($kat === 'peringatan' ? '🎖️ Hari Peringatan' : '📅 Agenda') ?>
                            <?= ! empty($ev['tanggal_acara']) ? ' • ' . format_tanggal_ddmmyyyy((string) $ev['tanggal_acara']) : '' ?>
                        </div>
                        <h3 style="margin:0.35rem 0 0.45rem;font-size:1.05rem;"><?= esc((string) $ev['judul']) ?></h3>
                        <p style="font-size:0.85rem;color:#475569;margin:0 0 0.85rem;"><?= esc(character_limiter((string) ($ev['deskripsi'] ?? ''), 125)) ?></p>
                    </div>
                    <a href="<?= site_url('event/' . esc((string) $ev['slug'])) ?>" style="display:inline-block;padding:0.48rem 0.9rem;border-radius:8px;background:var(--utama);color:#fff;font-size:0.83rem;font-weight:700;text-align:center;">
                        Lihat Banner &amp; Detail
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<footer style="background:#0f172a;color:#94a3b8;padding:1.35rem 0;text-align:center;font-size:0.82rem;">
    &copy; <?= esc($metadataSistem ?? metadata_pembuatan_desa($pengaturan)) ?> • Portal Resmi <?= esc($desaLengkap) ?>
</footer>
</body>
</html>
