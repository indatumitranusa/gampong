<?php

use Config\Database;

if (! function_exists('ambil_identitas_pengaturan_desa')) {
    /**
     * Mengambil data identitas, logo desa, dan favicon dari modul Pengaturan Desa
     * (mendukung format key-value maupun single-row pada tabel pengaturan_desa / profil_desa).
     */
    function ambil_identitas_pengaturan_desa($db = null, bool $resetCache = false): array
    {
        static $cache = null;
        if ($cache !== null && ! $resetCache) {
            return $cache;
        }

        $data = [];

        $kunciKandidat = [
            'sebutan_desa',
            'nama_desa',
            'kode_desa',
            'kecamatan',
            'kabupaten',
            'provinsi',
            'alamat_kantor',
            'alamat_desa',
            'alamat',
            'telepon',
            'no_telepon',
            'email',
            'email_desa',
            'website',
            'nama_kepala_desa',
            'nama_keuchik',
            'jabatan_kepala_desa',
            'tahun_pembuatan',
            'tahun_sistem',
            'logo_desa',
            'logo_gampong',
            'logo_instansi',
            'logo',
            'favicon',
            'pavicon',
            'favicon_desa',
            'ikon_web',
            'ikon_desa',
        ];

        if (function_exists('pengaturan_desa')) {
            foreach ($kunciKandidat as $k) {
                $val = pengaturan_desa($k, null);
                if ($val !== null && trim((string) $val) !== '') {
                    $data[$k] = trim((string) $val);
                }
            }
        }

        try {
            $db = $db ?? Database::connect();
            $tabelKandidat = ['pengaturan_desa', 'identitas_desa', 'profil_desa', 'pengaturan'];

            foreach ($tabelKandidat as $tabel) {
                if (! $db->tableExists($tabel)) {
                    continue;
                }

                $kolom = $db->getFieldNames($tabel);

                // Pola Key-Value (misal: kunci/key & nilai/value)
                $colKey = in_array('kunci', $kolom, true) ? 'kunci'
                    : (in_array('key', $kolom, true) ? 'key'
                    : (in_array('nama_pengaturan', $kolom, true) ? 'nama_pengaturan' : ''));

                $colVal = in_array('nilai', $kolom, true) ? 'nilai'
                    : (in_array('value', $kolom, true) ? 'value'
                    : (in_array('isi', $kolom, true) ? 'isi' : ''));

                if ($colKey !== '' && $colVal !== '') {
                    $rows = $db->table($tabel)->select($colKey . ', ' . $colVal)->get()->getResultArray();
                    foreach ($rows as $row) {
                        $k = trim((string) ($row[$colKey] ?? ''));
                        $v = trim((string) ($row[$colVal] ?? ''));
                        if ($k !== '' && $v !== '' && ! isset($data[$k])) {
                            $data[$k] = $v;
                        }
                    }
                } else {
                    // Pola Single-Row
                    $row = $db->table($tabel)->get(1)->getRowArray();
                    if (is_array($row)) {
                        foreach ($row as $k => $v) {
                            $str = trim((string) ($v ?? ''));
                            if ($str !== '' && ! isset($data[$k])) {
                                $data[$k] = $str;
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'ambil_identitas_pengaturan_desa error: ' . $e->getMessage());
        }

        $logoRaw = '';
        foreach (['logo_desa', 'logo_gampong', 'logo_instansi', 'logo'] as $kLogo) {
            if (! empty($data[$kLogo])) {
                $logoRaw = (string) $data[$kLogo];
                break;
            }
        }

        $faviconRaw = '';
        foreach (['favicon', 'pavicon', 'favicon_desa', 'ikon_web', 'ikon_desa'] as $kFav) {
            if (! empty($data[$kFav])) {
                $faviconRaw = (string) $data[$kFav];
                break;
            }
        }

        $urlLogo    = selesaikan_url_aset_desa($logoRaw);
        $urlFavicon = selesaikan_url_aset_desa($faviconRaw);

        // Jika favicon khusus belum diisi di Pengaturan Desa, gunakan logo desa sebagai favicon otomatis
        if ($urlFavicon === '' && $urlLogo !== '') {
            $urlFavicon = $urlLogo;
        }

        $data['resolved_logo_url']    = $urlLogo;
        $data['resolved_favicon_url'] = $urlFavicon;

        $cache = $data;
        return $cache;
    }
}

if (! function_exists('selesaikan_url_aset_desa')) {
    /**
     * Mencari lokasi fisik file logo / favicon / media di berbagai folder upload secara otomatis.
     */
    function selesaikan_url_aset_desa(?string $pathAtauNama): string
    {
        $raw = trim((string) $pathAtauNama);
        if ($raw === '') {
            return '';
        }

        if (preg_match('#^(https?://|data:image/)#i', $raw)) {
            return $raw;
        }

        $basePath = defined('FCPATH') ? rtrim(str_replace('\\', '/', FCPATH), '/') . '/' : '';
        $relatif  = ltrim(str_replace('\\', '/', $raw), '/');
        if (str_starts_with($relatif, 'public/')) {
            $relatif = substr($relatif, 7);
        }

        if ($basePath !== '' && is_file($basePath . $relatif)) {
            $ver = (string) @filemtime($basePath . $relatif);
            return base_url($relatif) . ($ver !== '' ? '?v=' . $ver : '');
        }

        $namaFile = basename($relatif);
        if ($namaFile === '' || $namaFile === '.' || $namaFile === '..') {
            return '';
        }

        $folderKandidat = [
            'uploads/pengaturan',
            'uploads/desa',
            'uploads/gampong',
            'uploads/logo',
            'uploads/identitas',
            'uploads/portal_publik',
            'uploads',
            'assets/img',
            'assets/images',
        ];

        foreach ($folderKandidat as $folder) {
            $cekRelatif = $folder . '/' . $namaFile;
            if ($basePath !== '' && is_file($basePath . $cekRelatif)) {
                $ver = (string) @filemtime($basePath . $cekRelatif);
                return base_url($cekRelatif) . ($ver !== '' ? '?v=' . $ver : '');
            }
        }

        return '';
    }
}

if (! function_exists('portal_media_url')) {
    /**
     * Mengembalikan URL publik penuh untuk berkas media pada folder uploads/portal_publik.
     */
    function portal_media_url(?string $namaFile): string
    {
        $bersih = basename(trim((string) $namaFile));
        if ($bersih === '' || $bersih === '.' || $bersih === '..') {
            return '';
        }

        return selesaikan_url_aset_desa('uploads/portal_publik/' . $bersih);
    }
}

if (! function_exists('semua_pengaturan_publik')) {
    /**
     * Menggabungkan pengaturan portal publik dengan fallback otomatis dari Pengaturan Desa.
     */
    function semua_pengaturan_publik($db = null): array
    {
        $db        = $db ?? Database::connect();
        $identitas = ambil_identitas_pengaturan_desa($db);

        $sebutan     = trim((string) ($identitas['sebutan_desa'] ?? 'Gampong')) ?: 'Gampong';
        $nama        = trim((string) ($identitas['nama_desa'] ?? ''));
        $namaLengkap = trim($sebutan . ' ' . $nama);
        $alamat      = trim((string) ($identitas['alamat_kantor'] ?? $identitas['alamat_desa'] ?? $identitas['alamat'] ?? ''));
        $telp        = trim((string) ($identitas['telepon'] ?? $identitas['no_telepon'] ?? ''));
        $email       = trim((string) ($identitas['email_desa'] ?? $identitas['email'] ?? ''));
        $pimpinan    = trim((string) ($identitas['nama_keuchik'] ?? $identitas['nama_kepala_desa'] ?? ''));
        $jabatan     = trim((string) ($identitas['jabatan_kepala_desa'] ?? ($sebutan === 'Gampong' ? 'Keuchik ' . $namaLengkap : 'Kepala ' . $namaLengkap)));

        $hasil = [
            'portal_aktif'              => '1',
            'pesan_pemeliharaan_publik' => 'Portal informasi publik sedang dalam pemeliharaan berkala. Silakan kunjungi kembali beberapa saat lagi.',
            'sebutan_desa'              => $sebutan,
            'nama_desa'                 => $nama,
            'logo_desa_url'             => $identitas['resolved_logo_url'] ?? '',
            'favicon_desa_url'          => $identitas['resolved_favicon_url'] ?? '',
            'warna_utama_publik'        => '#0f766e',
            'warna_aksen_publik'        => '#d97706',
            'running_text_aktif'        => '1',
            'running_text_isi'          => 'Selamat datang di Portal Resmi ' . $namaLengkap . '. Gunakan fitur Cek Bansos, Cek Identitas Penduduk, dan Verifikasi QR Surat secara mandiri dan gratis.',
            'hero_badge'                => 'Portal Resmi Pemerintah ' . $namaLengkap,
            'hero_judul'                => 'Transparansi, Pelayanan Cepat & Informasi Terpadu ' . $namaLengkap,
            'hero_subjudul'             => 'Akses layanan administrasi warga, cek bansos, cek identitas penduduk, verifikasi QR surat, keterbukaan informasi publik, dan potensi UMKM secara daring.',
            'hero_tombol_utama_teks'    => 'Layanan Mandiri Warga',
            'hero_tombol_utama_url'     => 'warga/login',
            'hero_tombol_kedua_teks'    => 'Verifikasi QR Surat',
            'hero_tombol_kedua_url'     => 'verifikasi-surat',
            'hero_gambar'               => '',
            'event_banner_aktif'        => '1',
            'sambutan_aktif'            => '1',
            'sambutan_jabatan_pimpinan' => $jabatan,
            'sambutan_nama_pimpinan'    => $pimpinan,
            'sambutan_judul'            => 'Sambutan Pimpinan ' . $namaLengkap,
            'sambutan_foto'             => '',
            'sambutan_isi'              => '',
            'profil_ringkas_publik'     => '',
            'visi_publik'               => 'Mewujudkan tata kelola pemerintahan yang bersih, transparan, partisipatif, dan berorientasi pada kesejahteraan masyarakat.',
            'misi_publik'               => "1. Meningkatkan kualitas pelayanan administrasi kependudukan yang cepat dan tepat.\n2. Mendorong keterbukaan informasi publik dan transparansi pengelolaan anggaran.\n3. Mengembangkan potensi ekonomi lokal serta pemberdayaan masyarakat berkelanjutan.",
            'jam_pelayanan_publik'      => 'Senin – Kamis: 08.00 – 16.00 WIB | Jumat: 08.00 – 11.30 WIB',
            'stat_tampil_penduduk'      => '1',
            'stat_tampil_kk'            => '1',
            'stat_tampil_gender'        => '1',
            'stat_tampil_dusun'         => '1',
            'stat_tampil_pendidikan'    => '1',
            'stat_tampil_pekerjaan'     => '1',
            'jumlah_berita_beranda'     => '6',
            'jumlah_umkm_beranda'       => '4',
            'jumlah_ppid_beranda'       => '5',
            'jumlah_event_beranda'      => '6',
            'kontak_alamat_publik'      => $alamat,
            'kontak_telepon_publik'     => $telp,
            'kontak_whatsapp_publik'    => $telp,
            'kontak_email_publik'       => $email,
            'peta_embed_url'            => '',
            'peta_share_url'            => '',
            'peta_koordinat'            => '',
            'sosmed_facebook'           => '',
            'sosmed_instagram'          => '',
            'sosmed_youtube'            => '',
            'sosmed_tiktok'             => '',
            'og_image'                  => '',
            'footer_deskripsi'          => 'Portal resmi keterbukaan informasi publik dan layanan digital terpadu Pemerintah ' . $namaLengkap . '.',
            'seo_meta_deskripsi'        => 'Website dan Portal Informasi Publik Resmi ' . $namaLengkap . '. Cek Bansos, Cek Identitas Penduduk, Verifikasi QR Surat, PPID, Berita, dan Layanan Warga.',
            'seo_kata_kunci'            => $namaLengkap . ', Cek Bansos, Cek NIK, Verifikasi QR Surat, PPID, Berita ' . $sebutan,
        ];

        try {
            if ($db->tableExists('pengaturan_portal_publik')) {
                $rows = $db->table('pengaturan_portal_publik')->get()->getResultArray();
                foreach ($rows as $row) {
                    $k = trim((string) ($row['kunci'] ?? ''));
                    if ($k === '') {
                        continue;
                    }
                    $v = (string) ($row['nilai'] ?? '');
                    if ($v !== '' || ! isset($hasil[$k])) {
                        $hasil[$k] = $v;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'semua_pengaturan_publik error: ' . $e->getMessage());
        }

        // Pastikan identitas utama selalu mengikuti Pengaturan Desa bila di pengaturan publik kosong
        if (trim((string) ($hasil['sebutan_desa'] ?? '')) === '') {
            $hasil['sebutan_desa'] = $sebutan;
        }
        if (trim((string) ($hasil['nama_desa'] ?? '')) === '') {
            $hasil['nama_desa'] = $nama;
        }
        $hasil['logo_desa_url']    = $identitas['resolved_logo_url'] ?? '';
        $hasil['favicon_desa_url'] = $identitas['resolved_favicon_url'] ?? '';

        return $hasil;
    }
}

if (! function_exists('pengaturan_publik')) {
    function pengaturan_publik(string $kunci, $default = ''): string
    {
        $semua = semua_pengaturan_publik();
        if (! array_key_exists($kunci, $semua)) {
            return (string) ($default ?? '');
        }

        $val = (string) $semua[$kunci];
        if ($val === '' && $default !== '' && $default !== null) {
            return (string) $default;
        }

        return $val;
    }
}

if (! function_exists('konversi_url_google_maps')) {
    /**
     * Mengonversi berbagai format input lokasi menjadi URL embed Google Maps yang valid:
     * - Koordinat langsung: "4.956789, 97.765432" atau DMS
     * - Short link share Google Maps: "https://maps.app.goo.gl/..." atau "https://goo.gl/maps/..."
     * - URL lengkap Google Maps: "https://www.google.com/maps/place/.../@lat,lng,17z"
     * - Potongan kode HTML <iframe src="...">
     * - URL embed yang sudah valid
     *
     * @return array{embed_url: string, share_url: string, koordinat: string, status: string, pesan: string}
     */
    function konversi_url_google_maps(?string $inputUrl, ?string $inputKoordinat = ''): array
    {
        $rawUrl  = trim((string) $inputUrl);
        $rawKoor = trim((string) $inputKoordinat);

        // 1. Jika input berupa potongan kode <iframe ... src="...">
        if ($rawUrl !== '' && stripos($rawUrl, '<iframe') !== false) {
            if (preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $rawUrl, $mSrc)) {
                $rawUrl = html_entity_decode(trim($mSrc[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        // 2. Jika user menempelkan koordinat langsung ke kolom link maps
        if ($rawUrl !== '' && ! preg_match('#^https?://#i', $rawUrl)) {
            $koorDariUrl = ekstrak_koordinat_maps($rawUrl);
            if ($koorDariUrl !== '') {
                $rawKoor = $koorDariUrl;
                $rawUrl  = '';
            }
        }

        // 3. Cek apakah koordinat terisi valid
        $koorValid = ekstrak_koordinat_maps($rawKoor);

        // 4. Jika URL sudah merupakan URL embed Google Maps yang valid
        if ($rawUrl !== '' && (stripos($rawUrl, '/maps/embed') !== false || stripos($rawUrl, 'output=embed') !== false)) {
            $koorTerekstrak = $koorValid !== '' ? $koorValid : ekstrak_koordinat_maps($rawUrl);
            $shareFallback  = $koorTerekstrak !== ''
                ? 'https://www.google.com/maps?q=' . rawurlencode($koorTerekstrak)
                : str_replace(['&output=embed', '?output=embed', 'output=embed'], '', $rawUrl);

            return [
                'embed_url' => $rawUrl,
                'share_url' => $shareFallback,
                'koordinat' => $koorTerekstrak,
                'status'    => 'ok',
                'pesan'     => 'URL embed Google Maps valid.',
            ];
        }

        // 5. Jika URL adalah short link share (maps.app.goo.gl atau goo.gl/maps)
        $shareAsli = '';
        $targetUrl = $rawUrl;

        if ($rawUrl !== '' && preg_match('#^https?://(maps\.app\.goo\.gl|goo\.gl/maps|g\.co/kgs)/#i', $rawUrl)) {
            $shareAsli = $rawUrl;
            $resolved  = telusuri_redirect_google_maps($rawUrl);
            if ($resolved['final_url'] !== '') {
                $targetUrl = $resolved['final_url'];
            }
            if ($koorValid === '' && $resolved['koordinat'] !== '') {
                $koorValid = $resolved['koordinat'];
            }
            if ($koorValid === '' && $resolved['nama_tempat'] !== '' && $targetUrl === $rawUrl) {
                $queryTempat = rawurlencode($resolved['nama_tempat']);
                return [
                    'embed_url' => 'https://www.google.com/maps?q=' . $queryTempat . '&hl=id&z=16&output=embed',
                    'share_url' => $shareAsli,
                    'koordinat' => '',
                    'status'    => 'ok',
                    'pesan'     => 'Tautan singkat Google Maps berhasil dibaca (' . $resolved['nama_tempat'] . ').',
                ];
            }
        }

        // 6. Coba ekstrak koordinat dari targetUrl lengkap
        if ($targetUrl !== '' && $koorValid === '') {
            $koorValid = ekstrak_koordinat_maps($targetUrl);
        }

        // 7. Jika koordinat ditemukan (baik dari input koordinat maupun ekstraksi URL)
        if ($koorValid !== '') {
            $embed = 'https://www.google.com/maps?q=' . rawurlencode($koorValid) . '&hl=id&z=16&output=embed';
            $share = $shareAsli !== ''
                ? $shareAsli
                : ($targetUrl !== '' ? $targetUrl : 'https://www.google.com/maps?q=' . rawurlencode($koorValid));

            return [
                'embed_url' => $embed,
                'share_url' => $share,
                'koordinat' => $koorValid,
                'status'    => 'ok',
                'pesan'     => 'Koordinat lokasi terbaca: ' . $koorValid,
            ];
        }

        // 8. Jika targetUrl adalah URL Google Maps berisi nama tempat (/maps/place/Nama+Tempat/ atau ?q=...)
        if ($targetUrl !== '') {
            if (preg_match('#/maps/place/([^/@?&\#]+)#i', $targetUrl, $mPlace)) {
                $namaTempat = urldecode(str_replace('+', ' ', $mPlace[1]));
                return [
                    'embed_url' => 'https://www.google.com/maps?q=' . rawurlencode($namaTempat) . '&hl=id&z=16&output=embed',
                    'share_url' => $shareAsli !== '' ? $shareAsli : $targetUrl,
                    'koordinat' => '',
                    'status'    => 'ok',
                    'pesan'     => 'Lokasi tempat terbaca: ' . $namaTempat,
                ];
            }

            $parts = parse_url($targetUrl);
            if (! empty($parts['query'])) {
                parse_str($parts['query'], $qs);
                $qVal = trim((string) ($qs['q'] ?? $qs['query'] ?? ''));
                if ($qVal !== '') {
                    return [
                        'embed_url' => 'https://www.google.com/maps?q=' . rawurlencode($qVal) . '&hl=id&z=16&output=embed',
                        'share_url' => $shareAsli !== '' ? $shareAsli : $targetUrl,
                        'koordinat' => ekstrak_koordinat_maps($qVal),
                        'status'    => 'ok',
                        'pesan'     => 'Query lokasi Google Maps terbaca.',
                    ];
                }
            }
        }

        return [
            'embed_url' => '',
            'share_url' => $shareAsli !== '' ? $shareAsli : $rawUrl,
            'koordinat' => $koorValid,
            'status'    => $rawUrl === '' && $rawKoor === '' ? 'empty' : 'warning',
            'pesan'     => $rawUrl === '' && $rawKoor === ''
                ? 'Belum ada lokasi peta diisi.'
                : 'Tautan belum memuat koordinat. Pastikan koneksi internet aktif saat menempel short link atau isi kolom koordinat (contoh: 4.956789, 97.765432).',
        ];
    }
}

if (! function_exists('ekstrak_koordinat_maps')) {
    /**
     * Mengekstrak pasangan "latitude, longitude" dari teks, koordinat DMS, atau URL Google Maps.
     */
    function ekstrak_koordinat_maps(?string $teks): string
    {
        $str = rawurldecode(trim((string) $teks));
        if ($str === '') {
            return '';
        }

        // Format pin presisi !8m2!3dLAT!4dLNG
        if (preg_match('/!8m2!3d(-?\d{1,2}(?:\.\d+)?)!4d(-?\d{1,3}(?:\.\d+)?)/', $str, $m)) {
            return format_pasangan_koordinat((float) $m[1], (float) $m[2]);
        }

        // Format !3dLAT!4dLNG
        if (preg_match('/!3d(-?\d{1,2}(?:\.\d+)?)!4d(-?\d{1,3}(?:\.\d+)?)/', $str, $m)) {
            return format_pasangan_koordinat((float) $m[1], (float) $m[2]);
        }

        // Format @LAT,LNG
        if (preg_match('/@(-?\d{1,2}(?:\.\d+)?),\s*(-?\d{1,3}(?:\.\d+)?)/', $str, $m)) {
            return format_pasangan_koordinat((float) $m[1], (float) $m[2]);
        }

        // Format ?q=LAT,LNG, query=LAT,LNG, ll=LAT,LNG, center=LAT,LNG, destination=LAT,LNG
        if (preg_match('/(?:[?&](?:q|query|ll|center|sll|destination)=)(-?\d{1,2}(?:\.\d+)?)[,\s]+(-?\d{1,3}(?:\.\d+)?)/i', $str, $m)) {
            return format_pasangan_koordinat((float) $m[1], (float) $m[2]);
        }

        // Format koordinat desimal langsung: "4.956789, 97.765432"
        if (preg_match('/^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', $str, $m)) {
            return format_pasangan_koordinat((float) $m[1], (float) $m[2]);
        }

        // Format DMS: 4°57'24.4"N 97°45'55.6"E
        if (preg_match('/(\d{1,2})[°\s]+(\d{1,2})[\'\s]+(\d{1,2}(?:\.\d+)?)["\s]*([NS])\s*[,;\s]*(\d{1,3})[°\s]+(\d{1,2})[\'\s]+(\d{1,2}(?:\.\d+)?)["\s]*([EW])/i', $str, $m)) {
            $lat = (float) $m[1] + ((float) $m[2] / 60) + ((float) $m[3] / 3600);
            if (strtoupper($m[4]) === 'S') {
                $lat = -$lat;
            }
            $lng = (float) $m[5] + ((float) $m[6] / 60) + ((float) $m[7] / 3600);
            if (strtoupper($m[8]) === 'W') {
                $lng = -$lng;
            }
            return format_pasangan_koordinat($lat, $lng);
        }

        return '';
    }
}

if (! function_exists('format_pasangan_koordinat')) {
    function format_pasangan_koordinat(float $lat, float $lng): string
    {
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return '';
        }
        return rtrim(rtrim(sprintf('%.7f', $lat), '0'), '.') . ', ' . rtrim(rtrim(sprintf('%.7f', $lng), '0'), '.');
    }
}

if (! function_exists('telusuri_redirect_google_maps')) {
    /**
     * Mengikuti redirect short link maps.app.goo.gl secara aman (bebas peringatan open_basedir).
     */
    function telusuri_redirect_google_maps(string $shortUrl): array
    {
        $hasil = [
            'final_url'   => '',
            'koordinat'   => '',
            'nama_tempat' => '',
        ];

        $currentUrl = trim($shortUrl);
        if ($currentUrl === '' || ! preg_match('#^https?://#i', $currentUrl)) {
            return $hasil;
        }

        if (function_exists('curl_init')) {
            $body      = '';
            $visited   = [];
            $maxHops   = 8;

            for ($hop = 0; $hop < $maxHops; $hop++) {
                if (isset($visited[$currentUrl])) {
                    break;
                }
                $visited[$currentUrl] = true;

                $ch = curl_init($currentUrl);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HEADER         => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT        => 8,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => 0,
                    CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                ]);

                $response = curl_exec($ch);
                if ($response === false) {
                    curl_close($ch);
                    break;
                }

                $httpCode   = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
                curl_close($ch);

                $rawHeaders = substr((string) $response, 0, $headerSize);
                $body       = substr((string) $response, $headerSize);

                if (in_array($httpCode, [301, 302, 303, 307, 308], true) && preg_match('/^Location:\s*(.+)$/mi', $rawHeaders, $mLoc)) {
                    $nextUrl = trim($mLoc[1]);
                    if (str_starts_with($nextUrl, '/')) {
                        $parsed = parse_url($currentUrl);
                        $scheme = $parsed['scheme'] ?? 'https';
                        $host   = $parsed['host'] ?? '';
                        if ($host !== '') {
                            $nextUrl = $scheme . '://' . $host . $nextUrl;
                        }
                    }
                    if (preg_match('#^https?://#i', $nextUrl)) {
                        $currentUrl = $nextUrl;
                        continue;
                    }
                }

                break;
            }

            $hasil['final_url'] = $currentUrl;
            $hasil['koordinat'] = ekstrak_koordinat_maps($currentUrl);

            if ($hasil['koordinat'] === '' && $body !== '') {
                $hasil['koordinat'] = ekstrak_koordinat_maps($body);
            }

            if ($hasil['koordinat'] === '' && $body !== '' && preg_match('#https://(?:www\.|maps\.)?google\.[a-z.]+/maps/[^\s"\'<>]+#i', $body, $mMapUrl)) {
                $urlDalamHtml = html_entity_decode($mMapUrl[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $hasil['final_url'] = $urlDalamHtml;
                $hasil['koordinat'] = ekstrak_koordinat_maps($urlDalamHtml);
            }

            if ($body !== '' && preg_match('/<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $mTitle)) {
                $judul = html_entity_decode(trim($mTitle[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $judul = preg_replace('/\s*-\s*Google Maps$/i', '', $judul);
                if ($judul !== '' && stripos($judul, 'Google Maps') === false) {
                    $hasil['nama_tempat'] = $judul;
                }
            }

            return $hasil;
        }

        // Fallback jika ekstensi cURL tidak aktif
        $headers = @get_headers($currentUrl, true);
        if (is_array($headers) && isset($headers['Location'])) {
            $loc = is_array($headers['Location']) ? end($headers['Location']) : $headers['Location'];
            $hasil['final_url'] = (string) $loc;
            $hasil['koordinat'] = ekstrak_koordinat_maps((string) $loc);
        }

        return $hasil;
    }
}

if (! function_exists('menu_publik_terstruktur')) {
    function menu_publik_terstruktur(string $sebutanDesa = 'Gampong'): array
    {
        $menuDefault = [
            ['kode_modul' => 'beranda', 'label_menu' => 'Beranda', 'label_tampil' => 'Beranda', 'induk_kode' => '', 'url_tujuan' => '/', 'urutan' => 1, 'aktif' => 1, 'tampil_beranda' => 1, 'buka_tab_baru' => 0],
            ['kode_modul' => 'profil', 'label_menu' => 'Profil ' . $sebutanDesa, 'label_tampil' => 'Profil ' . $sebutanDesa, 'induk_kode' => '', 'url_tujuan' => 'profil', 'urutan' => 2, 'aktif' => 1, 'tampil_beranda' => 1, 'buka_tab_baru' => 0],
            ['kode_modul' => 'statistik', 'label_menu' => 'Statistik', 'label_tampil' => 'Statistik', 'induk_kode' => '', 'url_tujuan' => 'statistik', 'urutan' => 3, 'aktif' => 1, 'tampil_beranda' => 1, 'buka_tab_baru' => 0],
            ['kode_modul' => 'berita', 'label_menu' => 'Berita', 'label_tampil' => 'Berita', 'induk_kode' => '', 'url_tujuan' => 'berita', 'urutan' => 4, 'aktif' => 1, 'tampil_beranda' => 1, 'buka_tab_baru' => 0],
            ['kode_modul' => 'ppid', 'label_menu' => 'PPID', 'label_tampil' => 'PPID', 'induk_kode' => '', 'url_tujuan' => 'ppid', 'urutan' => 5, 'aktif' => 1, 'tampil_beranda' => 1, 'buka_tab_baru' => 0],
            ['kode_modul' => 'umkm', 'label_menu' => 'UMKM', 'label_tampil' => 'UMKM', 'induk_kode' => '', 'url_tujuan' => 'umkm', 'urutan' => 6, 'aktif' => 1, 'tampil_beranda' => 1, 'buka_tab_baru' => 0],
            ['kode_modul' => 'layanan', 'label_menu' => 'Layanan Publik', 'label_tampil' => 'Layanan Publik', 'induk_kode' => '', 'url_tujuan' => '#', 'urutan' => 7, 'aktif' => 1, 'tampil_beranda' => 1, 'buka_tab_baru' => 0],
            ['kode_modul' => 'cek_bansos', 'label_menu' => 'Cek Bansos', 'label_tampil' => 'Cek Bansos', 'induk_kode' => 'layanan', 'url_tujuan' => 'cek-bansos', 'urutan' => 8, 'aktif' => 1, 'tampil_beranda' => 1, 'buka_tab_baru' => 0],
            ['kode_modul' => 'cek_penduduk', 'label_menu' => 'Cek Penduduk', 'label_tampil' => 'Cek Penduduk', 'induk_kode' => 'layanan', 'url_tujuan' => 'cek-penduduk', 'urutan' => 9, 'aktif' => 1, 'tampil_beranda' => 1, 'buka_tab_baru' => 0],
            ['kode_modul' => 'verifikasi_surat', 'label_menu' => 'Verifikasi Surat', 'label_tampil' => 'Verifikasi Surat', 'induk_kode' => 'layanan', 'url_tujuan' => 'verifikasi-surat', 'urutan' => 10, 'aktif' => 1, 'tampil_beranda' => 1, 'buka_tab_baru' => 0],
        ];

        $rows = $menuDefault;

        try {
            $db = Database::connect();
            if ($db->tableExists('menu_portal_publik')) {
                $dbRows = $db->table('menu_portal_publik')
                    ->orderBy('urutan', 'ASC')
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();
                if (! empty($dbRows)) {
                    $rows = $dbRows;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'menu_publik_terstruktur error: ' . $e->getMessage());
        }

        $induk       = [];
        $submenuMap  = [];
        $statusModul = [];

        foreach ($rows as $r) {
            $kode          = trim((string) ($r['kode_modul'] ?? ''));
            $aktif         = (int) ($r['aktif'] ?? 1) === 1;
            $tampilBeranda = (int) ($r['tampil_beranda'] ?? 1) === 1;
            $labelTampil   = str_replace('{sebutan_desa}', $sebutanDesa, (string) ($r['label_menu'] ?? ''));

            $r['label_menu']   = $labelTampil;
            $r['label_tampil'] = $labelTampil;

            if ($kode !== '') {
                $statusModul[$kode] = [
                    'aktif'          => $aktif,
                    'tampil_beranda' => $aktif && $tampilBeranda,
                ];
            }

            if (! $aktif) {
                continue;
            }

            $parent = trim((string) ($r['induk_kode'] ?? ''));
            if ($parent === '') {
                $induk[] = $r;
            } else {
                $submenuMap[$parent][] = $r;
            }
        }

        return [
            'induk'        => $induk,
            'submenu_map'  => $submenuMap,
            'status_modul' => $statusModul,
        ];
    }
}

if (! function_exists('ambil_event_publik_aktif')) {
    function ambil_event_publik_aktif(int $limit = 6, bool $hanyaBeranda = true): array
    {
        try {
            $db = Database::connect();
            if (! $db->tableExists('event_publik')) {
                return [];
            }

            $kolom   = $db->getFieldNames('event_publik');
            $builder = $db->table('event_publik');

            if (in_array('aktif', $kolom, true)) {
                $builder->where('aktif', 1);
            } elseif (in_array('status', $kolom, true)) {
                $builder->groupStart()
                    ->where('status', 'aktif')
                    ->orWhere('status', 'Aktif')
                    ->orWhere('status', 1)
                ->groupEnd();
            }

            if ($hanyaBeranda && in_array('tampil_beranda', $kolom, true)) {
                $builder->where('tampil_beranda', 1);
            }

            $orderCol = in_array('urutan', $kolom, true) ? 'urutan' : 'id';
            return $builder->orderBy($orderCol, 'ASC')->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (! function_exists('format_tanggal_ddmmyyyy')) {
    function format_tanggal_ddmmyyyy(?string $tanggal, string $fallback = '-'): string
    {
        $tgl = trim((string) $tanggal);
        if ($tgl === '' || $tgl === '0000-00-00' || $tgl === '0000-00-00 00:00:00') {
            return $fallback;
        }

        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $tgl, $m)) {
            return $m[1] . '/' . $m[2] . '/' . $m[3];
        }

        $ts = strtotime($tgl);
        return $ts !== false ? date('d/m/Y', $ts) : $tgl;
    }
}

if (! function_exists('metadata_pembuatan_desa')) {
    function metadata_pembuatan_desa(array $pengaturan = []): string
    {
        $identitas = ambil_identitas_pengaturan_desa();
        $sebutan   = trim((string) ($pengaturan['sebutan_desa'] ?? $identitas['sebutan_desa'] ?? 'Gampong')) ?: 'Gampong';
        $nama      = trim((string) ($pengaturan['nama_desa'] ?? $identitas['nama_desa'] ?? ''));
        $tahun     = trim((string) ($pengaturan['tahun_pembuatan'] ?? $identitas['tahun_pembuatan'] ?? $identitas['tahun_sistem'] ?? date('Y')));

        return trim($sebutan . ' ' . $nama) . ' , ' . ($tahun !== '' ? $tahun : date('Y'));
    }
}
