<?php
if (function_exists('helper')) {
    helper(['text', 'url']);
    if (is_file(APPPATH . 'Helpers/portal_publik_helper.php')) {
        helper('portal_publik');
    }
}

$identitasDesa    = is_array($identitasDesa ?? null) ? $identitasDesa : (function_exists('ambil_identitas_pengaturan_desa') ? ambil_identitas_pengaturan_desa() : []);
$pengaturan       = is_array($pengaturan ?? null) ? $pengaturan : (function_exists('semua_pengaturan_publik') ? semua_pengaturan_publik() : []);
$sebutanDesa      = trim((string) ($sebutanDesa ?? ($pengaturan['sebutan_desa'] ?? ($identitasDesa['sebutan_desa'] ?? 'Gampong')))) ?: 'Gampong';
$namaDesa         = trim((string) ($namaDesa ?? ($pengaturan['nama_desa'] ?? ($identitasDesa['nama_desa'] ?? ''))));
$desaLengkap      = trim($sebutanDesa . ' ' . $namaDesa);
$modePemeliharaan = (bool) ($modePemeliharaan ?? (($pengaturan['portal_aktif'] ?? '1') !== '1'));
$menuData         = is_array($menuData ?? null) ? $menuData : (function_exists('menu_publik_terstruktur') ? menu_publik_terstruktur($sebutanDesa) : ['induk' => [], 'submenu_map' => [], 'status_modul' => []]);
$eventList        = is_array($eventList ?? null) ? $eventList : [];
$statistik        = is_array($statistik ?? null) ? $statistik : [];
$beritaList       = is_array($beritaList ?? null) ? $beritaList : [];
$ppidList         = is_array($ppidList ?? null) ? $ppidList : [];
$umkmList         = is_array($umkmList ?? null) ? $umkmList : [];
$metadataRaw      = trim((string) ($metadataSistem ?? ''));

$logoDesaUrl    = trim((string) ($logoDesaUrl ?? ($pengaturan['logo_desa_url'] ?? $identitasDesa['resolved_logo_url'] ?? '')));
$faviconDesaUrl = trim((string) ($faviconDesaUrl ?? ($pengaturan['favicon_desa_url'] ?? $identitasDesa['resolved_favicon_url'] ?? $logoDesaUrl)));

$set = static function (string $kunci, string $default = '') use ($pengaturan): string {
    if (! array_key_exists($kunci, $pengaturan) || $pengaturan[$kunci] === null) {
        return $default;
    }
    return (string) $pengaturan[$kunci];
};

$fmtTanggal = static function (?string $tanggal, string $fallback = '-'): string {
    if (function_exists('format_tanggal_ddmmyyyy')) {
        return format_tanggal_ddmmyyyy($tanggal, $fallback);
    }
    $tgl = trim((string) $tanggal);
    if ($tgl === '' || $tgl === '0000-00-00' || $tgl === '0000-00-00 00:00:00') {
        return $fallback;
    }
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $tgl, $m)) {
        return $m[1] . '/' . $m[2] . '/' . $m[3];
    }
    $ts = strtotime($tgl);
    return $ts !== false ? date('d/m/Y', $ts) : $tgl;
};

$potongTeks = static function (string $teks, int $batas = 140): string {
    $bersih = html_entity_decode(strip_tags($teks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $bersih = trim(preg_replace('/\s+/u', ' ', $bersih) ?? '');
    if ($bersih === '') {
        return '';
    }
    if (mb_strlen($bersih) <= $batas) {
        return $bersih;
    }
    return rtrim(mb_substr($bersih, 0, $batas)) . '...';
};

$resolveMedia = static function (?string $rawValue, string $folderUpload): string {
    $raw = trim((string) $rawValue);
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

    $folderBersih = trim($folderUpload, '/');
    $cekRelatif   = ($folderBersih !== '' ? $folderBersih . '/' : '') . $namaFile;
    if ($basePath !== '' && is_file($basePath . $cekRelatif)) {
        $ver = (string) @filemtime($basePath . $cekRelatif);
        return base_url($cekRelatif) . ($ver !== '' ? '?v=' . $ver : '');
    }

    return '';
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

$hitungTeksKontras = static function (string $hexColor): string {
    $hex = ltrim(trim($hexColor), '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return '#ffffff';
    }
    $r   = hexdec(substr($hex, 0, 2));
    $g   = hexdec(substr($hex, 2, 2));
    $b   = hexdec(substr($hex, 4, 2));
    $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
    return $yiq >= 165 ? '#0f172a' : '#ffffff';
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

$warnaUtama = trim($set('warna_utama_publik', '#0f766e'));
if (! preg_match('/^#[0-9a-fA-F]{6}$/', $warnaUtama)) {
    $warnaUtama = '#0f766e';
}

$warnaAksen = trim($set('warna_aksen_publik', '#d97706'));
if (! preg_match('/^#[0-9a-fA-F]{6}$/', $warnaAksen)) {
    $warnaAksen = '#d97706';
}

$teksUtamaKontras = $hitungTeksKontras($warnaUtama);
$teksAksenKontras = $hitungTeksKontras($warnaAksen);

$menuInduk   = is_array($menuData['induk'] ?? null) ? $menuData['induk'] : [];
$submenuMap  = is_array($menuData['submenu_map'] ?? null) ? $menuData['submenu_map'] : [];
$statusModul = is_array($menuData['status_modul'] ?? null) ? $menuData['status_modul'] : [];

$modulAktif = static function (string $kode, bool $wajibBeranda = false) use ($statusModul): bool {
    if (! isset($statusModul[$kode])) {
        return true;
    }
    return $wajibBeranda
        ? (bool) ($statusModul[$kode]['tampil_beranda'] ?? true)
        : (bool) ($statusModul[$kode]['aktif'] ?? true);
};

/* Sinkronisasi otomatis data Event & Banner dari tabel `event` untuk Modal Popup */
$bannerPopupList = [];
try {
    $dbEvent = \Config\Database::connect();
    if ($dbEvent->tableExists('event')) {
        $kolomEvent = $dbEvent->getFieldNames('event');
        $builderEv  = $dbEvent->table('event');

        if (in_array('status', $kolomEvent, true)) {
            $builderEv->where('status', 'aktif');
        }
        if (in_array('tampil_banner_utama', $kolomEvent, true)) {
            $builderEv->where('tampil_banner_utama', 1);
        }
        if (in_array('urutan', $kolomEvent, true)) {
            $builderEv->orderBy('urutan', 'ASC');
        }
        if (in_array('tanggal_mulai', $kolomEvent, true)) {
            $builderEv->orderBy('tanggal_mulai', 'DESC');
        }
        $builderEv->orderBy('id', 'DESC');

        $hasilTabelEvent = $builderEv->limit(8)->get()->getResultArray();
        if (! empty($hasilTabelEvent)) {
            $bannerPopupList = $hasilTabelEvent;
        }
    }
} catch (\Throwable $e) {
    // Tetap gunakan $eventList bawaan apabila tabel belum tersedia
}

if (empty($bannerPopupList) && ! empty($eventList)) {
    $bannerPopupList = $eventList;
}

/* Normalisasi daftar banner popup agar mendukung gambar dari uploads/event maupun uploads/event_publik */
$daftarPopupSiap = [];
foreach ($bannerPopupList as $evItem) {
    $rawGbr = trim((string) ($evItem['gambar'] ?? $evItem['banner_gambar'] ?? ''));
    $urlGbr = $resolveMedia($rawGbr, 'uploads/event');
    if ($urlGbr === '') {
        $urlGbr = $resolveMedia($rawGbr, 'uploads/event_publik');
    }

    $tautanLuar = trim((string) ($evItem['tautan_eksternal'] ?? ''));
    $evSlug     = trim((string) ($evItem['slug'] ?? ''));
    if ($tautanLuar !== '') {
        $urlTujuan = $formatTautanLuar($tautanLuar);
        $bukaBaru  = true;
    } elseif ($evSlug !== '') {
        $urlTujuan = site_url('event/' . $evSlug);
        $bukaBaru  = false;
    } elseif (! empty($evItem['id'])) {
        $urlTujuan = site_url('event/' . (int) $evItem['id']);
        $bukaBaru  = false;
    } else {
        $urlTujuan = '';
        $bukaBaru  = false;
    }

    $daftarPopupSiap[] = [
        'judul'           => trim((string) ($evItem['judul'] ?? 'Pengumuman & Event')),
        'jenis'           => trim((string) ($evItem['jenis'] ?? $evItem['kategori'] ?? 'event')),
        'ringkasan'       => trim((string) ($evItem['ringkasan'] ?? $evItem['subjudul'] ?? '')),
        'deskripsi'       => trim((string) ($evItem['deskripsi'] ?? '')),
        'lokasi'          => trim((string) ($evItem['lokasi'] ?? '')),
        'tanggal_mulai'   => (string) ($evItem['tanggal_mulai'] ?? $evItem['tanggal_acara'] ?? ''),
        'tanggal_selesai' => (string) ($evItem['tanggal_selesai'] ?? ''),
        'waktu_mulai'     => (string) ($evItem['waktu_mulai'] ?? $evItem['waktu_acara'] ?? ''),
        'gambar_url'      => $urlGbr,
        'url_tujuan'      => $urlTujuan,
        'buka_tab_baru'   => $bukaBaru,
        'teks_tombol'     => trim((string) ($evItem['teks_tombol'] ?? $evItem['tautan_teks'] ?? 'Selengkapnya')),
    ];
}

/* Sinkronisasi ucapan berita duka cita warga meninggal/mati (7 hari terakhir) dari mutasi penduduk */
$daftarDuka7Hari = [];
try {
    $dbDuka = \Config\Database::connect();
    $batas7Hari = date('Y-m-d H:i:s', strtotime('-7 days'));
    $batasTgl7Hari = date('Y-m-d', strtotime('-7 days'));

    $tabelDusun = $dbDuka->tableExists('wilayah_dusun')
        ? 'wilayah_dusun'
        : ($dbDuka->tableExists('dusun') ? 'dusun' : null);

    $tabelMutasi = null;
    foreach (['mutasi_penduduk', 'mutasi'] as $calonMutasi) {
        if ($dbDuka->tableExists($calonMutasi)) {
            $tabelMutasi = $calonMutasi;
            break;
        }
    }

    if ($tabelMutasi !== null) {
        $kolomMutasi = $dbDuka->getFieldNames($tabelMutasi);
        $adaPenduduk = $dbDuka->tableExists('penduduk');
        $kolomPend   = $adaPenduduk ? $dbDuka->getFieldNames('penduduk') : [];

        $builder = $dbDuka->table('mutasi_penduduk' === $tabelMutasi ? 'mutasi_penduduk m' : 'mutasi m');

        $kolomJenis = null;
        foreach (['jenis_mutasi', 'jenis', 'tipe_mutasi', 'status_mutasi', 'keterangan_mutasi'] as $cJenis) {
            if (in_array($cJenis, $kolomMutasi, true)) {
                $kolomJenis = $cJenis;
                break;
            }
        }

        $kolomTglMati = null;
        foreach (['tanggal_meninggal', 'tanggal_wafat', 'tanggal_mati', 'tgl_meninggal', 'tgl_wafat', 'tanggal_mutasi', 'tanggal', 'created_at'] as $cTgl) {
            if (in_array($cTgl, $kolomMutasi, true)) {
                $kolomTglMati = $cTgl;
                break;
            }
        }

        $fkPenduduk = null;
        foreach (['id_penduduk', 'penduduk_id'] as $cFk) {
            if (in_array($cFk, $kolomMutasi, true)) {
                $fkPenduduk = $cFk;
                break;
            }
        }

        $kolomNamaMutasi = null;
        foreach (['nama_lengkap', 'nama_penduduk', 'nama_almarhum', 'nama'] as $cNm) {
            if (in_array($cNm, $kolomMutasi, true)) {
                $kolomNamaMutasi = $cNm;
                break;
            }
        }

        $kolomDusunMutasi = null;
        foreach (['id_dusun', 'dusun_id'] as $cDsn) {
            if (in_array($cDsn, $kolomMutasi, true)) {
                $kolomDusunMutasi = $cDsn;
                break;
            }
        }

        $kolomAlamatMutasi = null;
        foreach (['alamat_dusun', 'alamat', 'dusun', 'nama_dusun'] as $cAlm) {
            if (in_array($cAlm, $kolomMutasi, true)) {
                $kolomAlamatMutasi = $cAlm;
                break;
            }
        }

        $selectParts = [];
        if ($adaPenduduk && $fkPenduduk !== null && in_array('nama_lengkap', $kolomPend, true)) {
            $builder->join('penduduk p', "p.id = m.{$fkPenduduk}", 'left');
            $selectParts[] = $kolomNamaMutasi !== null
                ? "COALESCE(NULLIF(m.{$kolomNamaMutasi}, ''), p.nama_lengkap) AS nama_warga"
                : "p.nama_lengkap AS nama_warga";

            $fkDusunP = in_array('id_dusun', $kolomPend, true) ? 'id_dusun' : (in_array('dusun_id', $kolomPend, true) ? 'dusun_id' : null);
            $fkDusunM = $kolomDusunMutasi !== null ? "m.{$kolomDusunMutasi}" : ($fkDusunP !== null ? "p.{$fkDusunP}" : null);

            if ($tabelDusun !== null && $fkDusunM !== null) {
                $builder->join($tabelDusun . ' d', "d.id = {$fkDusunM}", 'left');
            }

            $almParts = [];
            if ($kolomAlamatMutasi !== null) {
                $almParts[] = "NULLIF(m.{$kolomAlamatMutasi}, '')";
            }
            if (in_array('alamat', $kolomPend, true)) {
                $almParts[] = "NULLIF(p.alamat, '')";
            }
            if ($tabelDusun !== null && $fkDusunM !== null) {
                $almParts[] = "NULLIF(d.nama_dusun, '')";
            }
            $selectParts[] = ! empty($almParts)
                ? 'COALESCE(' . implode(', ', $almParts) . ") AS alamat_dusun"
                : "'' AS alamat_dusun";
        } else {
            $selectParts[] = $kolomNamaMutasi !== null ? "m.{$kolomNamaMutasi} AS nama_warga" : "'' AS nama_warga";
            if ($tabelDusun !== null && $kolomDusunMutasi !== null) {
                $builder->join($tabelDusun . ' d', "d.id = m.{$kolomDusunMutasi}", 'left');
            }
            $almParts = [];
            if ($kolomAlamatMutasi !== null) {
                $almParts[] = "NULLIF(m.{$kolomAlamatMutasi}, '')";
            }
            if ($tabelDusun !== null && $kolomDusunMutasi !== null) {
                $almParts[] = "NULLIF(d.nama_dusun, '')";
            }
            $selectParts[] = ! empty($almParts)
                ? 'COALESCE(' . implode(', ', $almParts) . ") AS alamat_dusun"
                : "'' AS alamat_dusun";
        }

        $selectParts[] = $kolomTglMati !== null ? "m.{$kolomTglMati} AS tanggal_meninggal" : "m.created_at AS tanggal_meninggal";

        $builder->select(implode(', ', $selectParts), false);

        if ($kolomJenis !== null) {
            $builder->groupStart()
                ->like("LOWER(m.{$kolomJenis})", 'meninggal')
                ->orLike("LOWER(m.{$kolomJenis})", 'mati')
                ->orLike("LOWER(m.{$kolomJenis})", 'wafat')
                ->groupEnd();
        }

        if ($kolomTglMati !== null) {
            $builder->where("m.{$kolomTglMati} >=", $batasTgl7Hari);
            $builder->orderBy("m.{$kolomTglMati}", 'DESC');
        } else {
            $builder->where('m.created_at >=', $batas7Hari);
            $builder->orderBy('m.id', 'DESC');
        }

        foreach ($builder->limit(15)->get()->getResultArray() as $rowM) {
            $namaWarga = trim((string) ($rowM['nama_warga'] ?? ''));
            $tglMati   = trim((string) ($rowM['tanggal_meninggal'] ?? ''));
            $tsMati    = $tglMati !== '' ? strtotime($tglMati) : false;
            if ($namaWarga === '' || $tsMati === false) {
                continue;
            }
            if ($tsMati < strtotime('-7 days')) {
                continue;
            }

            $almDusun = trim((string) ($rowM['alamat_dusun'] ?? ''));
            if ($almDusun !== '' && ! preg_match('/\bdusun\b/i', $almDusun) && $tabelDusun !== null) {
                $almDusun = 'Dusun ' . $almDusun;
            }

            $daftarDuka7Hari[] = [
                'nama'    => $namaWarga,
                'alamat'  => $almDusun !== '' ? $almDusun : $desaLengkap,
                'tanggal' => date('d/m/Y', $tsMati),
            ];
        }
    } elseif ($dbDuka->tableExists('penduduk')) {
        $kolomPend = $dbDuka->getFieldNames('penduduk');
        $kolomTglP = null;
        foreach (['tanggal_meninggal', 'tanggal_wafat', 'tanggal_mati', 'tgl_meninggal', 'updated_at'] as $cTp) {
            if (in_array($cTp, $kolomPend, true)) {
                $kolomTglP = $cTp;
                break;
            }
        }
        $fkDusunP = in_array('id_dusun', $kolomPend, true) ? 'id_dusun' : (in_array('dusun_id', $kolomPend, true) ? 'dusun_id' : null);

        $builderP = $dbDuka->table('penduduk p');
        $selP     = ['p.nama_lengkap AS nama_warga'];
        if ($tabelDusun !== null && $fkDusunP !== null) {
            $builderP->join($tabelDusun . ' d', "d.id = p.{$fkDusunP}", 'left');
            $selP[] = in_array('alamat', $kolomPend, true)
                ? "COALESCE(NULLIF(p.alamat, ''), NULLIF(d.nama_dusun, ''), '') AS alamat_dusun"
                : "COALESCE(NULLIF(d.nama_dusun, ''), '') AS alamat_dusun";
        } else {
            $selP[] = in_array('alamat', $kolomPend, true) ? "COALESCE(NULLIF(p.alamat, ''), '') AS alamat_dusun" : "'' AS alamat_dusun";
        }
        $selP[] = $kolomTglP !== null ? "p.{$kolomTglP} AS tanggal_meninggal" : "p.updated_at AS tanggal_meninggal";
        $builderP->select(implode(', ', $selP), false);

        if (in_array('status_dasar', $kolomPend, true)) {
            $builderP->groupStart()
                ->where('UPPER(p.status_dasar)', 'MENINGGAL')
                ->orWhere('UPPER(p.status_dasar)', 'MATI')
                ->groupEnd();
        } elseif (in_array('status_kependudukan', $kolomPend, true)) {
            $builderP->groupStart()
                ->like('LOWER(p.status_kependudukan)', 'meninggal')
                ->orLike('LOWER(p.status_kependudukan)', 'mati')
                ->groupEnd();
        }

        if ($kolomTglP !== null) {
            $builderP->where("p.{$kolomTglP} >=", $batasTgl7Hari);
            $builderP->orderBy("p.{$kolomTglP}", 'DESC');
        }

        foreach ($builderP->limit(15)->get()->getResultArray() as $rowP) {
            $namaWarga = trim((string) ($rowP['nama_warga'] ?? ''));
            $tglMati   = trim((string) ($rowP['tanggal_meninggal'] ?? ''));
            $tsMati    = $tglMati !== '' ? strtotime($tglMati) : false;
            if ($namaWarga === '' || $tsMati === false || $tsMati < strtotime('-7 days')) {
                continue;
            }
            $almDusun = trim((string) ($rowP['alamat_dusun'] ?? ''));
            if ($almDusun !== '' && ! preg_match('/\bdusun\b/i', $almDusun) && $tabelDusun !== null) {
                $almDusun = 'Dusun ' . $almDusun;
            }
            $daftarDuka7Hari[] = [
                'nama'    => $namaWarga,
                'alamat'  => $almDusun !== '' ? $almDusun : $desaLengkap,
                'tanggal' => date('d/m/Y', $tsMati),
            ];
        }
    }
} catch (\Throwable $e) {
    // Aman jika tabel mutasi belum ada pada lingkungan tertentu
}

$urlHero         = $resolveMedia($set('hero_gambar'), 'uploads/portal_publik');
$urlFotoPimpinan = $resolveMedia($set('sambutan_foto'), 'uploads/portal_publik');
$urlOg           = $resolveMedia($set('og_image'), 'uploads/portal_publik');
if ($urlOg === '') {
    $urlOg = $urlHero !== '' ? $urlHero : $logoDesaUrl;
}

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

$cssFile = FCPATH . 'assets/css/publik/beranda.css';
$jsFile  = FCPATH . 'assets/js/publik/beranda.js';
$cssVer  = is_file($cssFile) ? (string) filemtime($cssFile) : '3';
$jsVer   = is_file($jsFile) ? (string) filemtime($jsFile) : '3';

$waBersih = preg_replace('/[^0-9]/', '', $set('kontak_whatsapp_publik'));
if ($waBersih !== '' && str_starts_with($waBersih, '0')) {
    $waBersih = '62' . substr($waBersih, 1);
}

$fbUrl = $formatTautanLuar($set('sosmed_facebook'));
$igUrl = $formatTautanLuar($set('sosmed_instagram'));
$ytUrl = $formatTautanLuar($set('sosmed_youtube'));
$ttUrl = $formatTautanLuar($set('sosmed_tiktok'));

/* Batasi daftar beranda hanya untuk informasi terbaru & terpenting agar tampilan ringkas */
$beritaBeranda = array_slice($beritaList, 0, 3);
$ppidBeranda   = array_slice($ppidList, 0, 3);
$umkmBeranda   = array_slice($umkmList, 0, 3);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="<?= esc($warnaUtama) ?>">
    <title>Portal Resmi <?= esc($desaLengkap) ?></title>
    <meta name="description" content="<?= esc($set('seo_meta_deskripsi')) ?>">
    <meta name="keywords" content="<?= esc($set('seo_kata_kunci')) ?>">
    <link rel="canonical" href="<?= esc(site_url('/')) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= esc(site_url('/')) ?>">
    <meta property="og:title" content="Portal Resmi <?= esc($desaLengkap) ?>">
    <meta property="og:description" content="<?= esc($set('seo_meta_deskripsi')) ?>">
    <?php if ($urlOg !== ''): ?>
        <meta property="og:image" content="<?= esc($urlOg) ?>">
    <?php endif; ?>

    <?php if ($faviconDesaUrl !== ''): ?>
        <link rel="icon" href="<?= esc($faviconDesaUrl) ?>">
        <link rel="shortcut icon" href="<?= esc($faviconDesaUrl) ?>">
        <link rel="apple-touch-icon" href="<?= esc($faviconDesaUrl) ?>">
    <?php endif; ?>

    <link rel="stylesheet" href="<?= base_url('assets/css/publik/beranda.css?v=' . $cssVer) ?>">

    <style>
        /* Pengaman kontras tombol utama Portal Warga & aksen di seluruh perangkat */
        .pb-body .pb-btn-utama,
        .pb-body a.pb-btn-utama {
            background-color: var(--pb-utama, <?= esc($warnaUtama) ?>) !important;
            border-color: var(--pb-utama, <?= esc($warnaUtama) ?>) !important;
            color: var(--pb-utama-teks, <?= esc($teksUtamaKontras) ?>) !important;
            font-weight: 700;
            text-decoration: none;
        }
        .pb-body .pb-btn-utama:hover,
        .pb-body a.pb-btn-utama:hover {
            filter: brightness(0.92);
            color: var(--pb-utama-teks, <?= esc($teksUtamaKontras) ?>) !important;
        }
        .pb-body .pb-btn-aksen,
        .pb-body a.pb-btn-aksen {
            background-color: var(--pb-aksen, <?= esc($warnaAksen) ?>) !important;
            border-color: var(--pb-aksen, <?= esc($warnaAksen) ?>) !important;
            color: var(--pb-aksen-teks, <?= esc($teksAksenKontras) ?>) !important;
            font-weight: 700;
        }
        .pb-brand-logo-box {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3px;
            flex-shrink: 0;
        }
        .pb-brand-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        /* Layout Hero + Kartu Layanan Cepat */
        .pb-hero-grid {
            align-items: center;
            gap: 2rem;
        }
        @media (min-width: 992px) {
            .pb-hero-grid {
                grid-template-columns: minmax(0, 1.08fr) minmax(390px, 460px);
            }
        }
        .pb-qc-card {
            background: rgba(255, 255, 255, 0.98);
            color: #0f172a;
            border-radius: 18px;
            padding: 20px 20px 18px;
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow: 0 22px 48px rgba(15, 23, 42, 0.24);
        }
        .pb-qc-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding-bottom: 12px;
            margin-bottom: 14px;
            border-bottom: 1px solid #e2e8f0;
        }
        .pb-qc-title {
            margin: 0;
            font-size: 1.08rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.01em;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .pb-qc-pill {
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--pb-utama, <?= esc($warnaUtama) ?>);
            background: #f0fdfa;
            border: 1px solid #ccfbf1;
            padding: 3px 9px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .pb-qc-forms {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .pb-qc-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 10px 12px;
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }
        .pb-qc-item:focus-within {
            background: #ffffff;
            border-color: var(--pb-utama, <?= esc($warnaUtama) ?>);
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
        }
        .pb-qc-label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }
        .pb-qc-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .pb-qc-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            border-radius: 5px;
            background: var(--pb-utama, <?= esc($warnaUtama) ?>);
            color: var(--pb-utama-teks, <?= esc($teksUtamaKontras) ?>);
            font-size: 0.68rem;
            font-weight: 800;
            flex-shrink: 0;
        }
        .pb-qc-badge {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 6px;
            background: #e2e8f0;
            color: #475569;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .pb-qc-badge.is-progress {
            background: #fef3c7;
            color: #92400e;
        }
        .pb-qc-badge.is-ready {
            background: #dcfce7;
            color: #166534;
        }
        .pb-qc-input-group {
            display: flex;
            align-items: stretch;
            gap: 7px;
        }
        .pb-qc-input {
            flex: 1;
            min-width: 0;
            height: 40px;
            padding: 0 11px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: #ffffff;
            color: #0f172a;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 0.02em;
            outline: none;
            transition: border-color 0.15s ease;
        }
        @media (min-width: 768px) {
            .pb-qc-input {
                font-size: 0.88rem;
            }
        }
        .pb-qc-input::placeholder {
            color: #94a3b8;
            font-weight: 400;
            letter-spacing: normal;
        }
        .pb-qc-submit {
            height: 40px;
            padding: 0 14px;
            border: none;
            border-radius: 9px;
            background: var(--pb-utama, <?= esc($warnaUtama) ?>);
            color: var(--pb-utama-teks, <?= esc($teksUtamaKontras) ?>);
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            transition: filter 0.15s ease, transform 0.1s ease;
            flex-shrink: 0;
        }
        .pb-qc-submit:hover {
            filter: brightness(0.92);
        }
        .pb-qc-submit:active {
            transform: scale(0.98);
        }
        .pb-qc-error {
            display: none;
            margin-top: 5px;
            font-size: 0.74rem;
            font-weight: 600;
            color: #dc2626;
        }
        .pb-qc-error.is-visible {
            display: block;
        }

        /* Area Kamera Scan QR (Muncul di atas tombol saat aktif) */
        .pb-qc-cam-box {
            display: none;
            margin-bottom: 12px;
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 14px;
            overflow: hidden;
            color: #f8fafc;
        }
        .pb-qc-cam-box.is-open {
            display: block;
        }
        .pb-qc-cam-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 9px 12px;
            background: #1e293b;
            border-bottom: 1px solid #334155;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .pb-qc-cam-viewport {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 3;
            max-height: 300px;
            background: #020617;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .pb-qc-cam-viewport video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .pb-qc-cam-reticle {
            position: absolute;
            width: 175px;
            height: 175px;
            border: 2px solid rgba(45, 212, 191, 0.85);
            border-radius: 16px;
            box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.42);
            pointer-events: none;
        }
        .pb-qc-cam-reticle::after {
            content: '';
            position: absolute;
            left: 10px;
            right: 10px;
            top: 50%;
            height: 2px;
            background: #2dd4bf;
            box-shadow: 0 0 8px #2dd4bf;
            animation: pbQrScanLine 2s ease-in-out infinite;
        }
        @keyframes pbQrScanLine {
            0%, 100% { transform: translateY(-68px); opacity: 0.65; }
            50% { transform: translateY(68px); opacity: 1; }
        }
        .pb-qc-cam-status {
            padding: 9px 12px;
            font-size: 0.76rem;
            line-height: 1.45;
            color: #cbd5e1;
            background: #0f172a;
            text-align: center;
        }
        .pb-qc-cam-status.is-error {
            background: #450a0a;
            color: #fecaca;
        }
        .pb-qc-cam-status.is-success {
            background: #064e3b;
            color: #a7f3d0;
            font-weight: 700;
        }

        /* 2 Tombol QR Paling Bawah */
        .pb-qc-qr-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 9px;
            margin-top: 13px;
            padding-top: 12px;
            border-top: 1px dashed #cbd5e1;
        }
        .pb-qc-qr-actions.is-scanning {
            margin-top: 0;
            padding-top: 0;
            border-top: none;
        }
        @media (max-width: 400px) {
            .pb-qc-qr-actions {
                grid-template-columns: 1fr;
            }
        }
        .pb-qc-qr-btn {
            height: 42px;
            padding: 0 12px;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            transition: all 0.16s ease;
            border: 1.5px solid transparent;
        }
        .pb-qc-qr-btn-scan {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }
        .pb-qc-qr-btn-scan:hover {
            background: #1e293b;
        }
        .pb-qc-qr-btn-scan.is-active-close {
            background: #dc2626;
            border-color: #dc2626;
            color: #ffffff;
        }
        .pb-qc-qr-btn-scan.is-active-close:hover {
            background: #b91c1c;
        }
        .pb-qc-qr-btn-upload {
            background: #ffffff;
            color: #0f172a;
            border-color: #cbd5e1;
        }
        .pb-qc-qr-btn-upload:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }
        .pb-qc-upload-feedback {
            display: none;
            margin-top: 9px;
            padding: 8px 11px;
            border-radius: 9px;
            font-size: 0.76rem;
            font-weight: 600;
            line-height: 1.4;
        }
        .pb-qc-upload-feedback.is-error {
            display: block;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }
        .pb-qc-upload-feedback.is-success {
            display: block;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #15803d;
        }

        /* Ucapan Berita Duka Cita Warga (Sinkron Mutasi Penduduk 7 Hari) */
        .pb-duka-banner-wrap {
            padding: 20px 0 0;
        }
        .pb-duka-banner-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-left: 5px solid #0f172a;
            border-radius: 14px;
            padding: 16px 20px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        }
        .pb-duka-banner-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 10px;
        }
        .pb-duka-banner-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #0f172a;
            color: #ffffff;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            padding: 4px 10px;
            border-radius: 999px;
        }
        .pb-duka-banner-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 10px;
            margin: 10px 0;
        }
        .pb-duka-item-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 11px 14px;
        }
        .pb-duka-item-nama {
            font-weight: 800;
            font-size: 0.96rem;
            color: #0f172a;
        }
        .pb-duka-item-alamat {
            font-size: 0.83rem;
            color: #334155;
            margin-top: 2px;
            font-weight: 600;
        }
        .pb-duka-item-tgl {
            font-size: 0.76rem;
            color: #64748b;
            margin-top: 3px;
        }

        /* Modal Popup Banner Sambutan Portal Publik */
        .pb-welcome-overlay {
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(2px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.25s ease, visibility 0.25s ease;
            cursor: pointer;
        }
        .pb-welcome-overlay.is-open {
            opacity: 1;
            visibility: visible;
        }
        .pb-welcome-dialog {
            position: relative;
            width: 100%;
            max-width: 820px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.42);
            overflow: hidden;
            cursor: default;
            transform: translateY(10px) scale(0.98);
            transition: transform 0.25s ease;
        }
        .pb-welcome-overlay.is-open .pb-welcome-dialog {
            transform: translateY(0) scale(1);
        }
        .pb-welcome-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 14px;
            background: #ffffff;
            border-bottom: 1px solid #f1f5f9;
        }
        .pb-welcome-topbar-title {
            font-size: 0.78rem;
            font-weight: 700;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            padding-right: 12px;
        }
        .pb-welcome-close {
            width: 30px;
            height: 30px;
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 1.35rem;
            font-weight: 700;
            line-height: 1;
            border-radius: 6px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.15s ease, color 0.15s ease;
            flex-shrink: 0;
        }
        .pb-welcome-close:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .pb-welcome-slide {
            display: none;
        }
        .pb-welcome-slide.is-active {
            display: block;
        }
        .pb-welcome-img-wrap {
            background: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            max-height: 76vh;
            overflow: hidden;
        }
        .pb-welcome-img-wrap img {
            width: 100%;
            height: auto;
            max-height: 76vh;
            object-fit: contain;
            display: block;
        }
        .pb-welcome-poster-fallback {
            padding: 36px 28px;
            text-align: center;
            color: #ffffff;
            background: linear-gradient(135deg, var(--pb-utama, <?= esc($warnaUtama) ?>), #0f172a);
        }
        .pb-welcome-caption {
            padding: 12px 16px;
            background: #ffffff;
            border-top: 1px solid #f1f5f9;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .pb-welcome-nav {
            padding: 8px 14px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 0.78rem;
            color: #475569;
        }
    </style>
</head>
<body class="pb-body" style="--pb-utama: <?= esc($warnaUtama) ?>; --pb-aksen: <?= esc($warnaAksen) ?>; --pb-utama-teks: <?= esc($teksUtamaKontras) ?>; --pb-aksen-teks: <?= esc($teksAksenKontras) ?>;">

<?php if ($modePemeliharaan): ?>
    <div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem;text-align:center;background:#0f172a;color:#fff;">
        <div style="max-width:520px;">
            <?php if ($logoDesaUrl !== ''): ?>
                <img src="<?= esc($logoDesaUrl) ?>" alt="Logo <?= esc($desaLengkap) ?>" style="width:76px;height:76px;object-fit:contain;margin:0 auto 1rem;background:#fff;padding:8px;border-radius:16px;">
            <?php else: ?>
                <div style="font-size:2.75rem;margin-bottom:0.75rem;">🛠️</div>
            <?php endif; ?>
            <h1 style="margin:0 0 0.75rem;font-size:1.55rem;">Portal <?= esc($desaLengkap) ?> Sedang Dalam Pemeliharaan</h1>
            <p style="color:#cbd5e1;margin-bottom:1.6rem;line-height:1.6;"><?= esc($set('pesan_pemeliharaan_publik')) ?></p>
            <a href="<?= site_url('admin/login') ?>" class="pb-btn pb-btn-utama">Login Perangkat <?= esc($sebutanDesa) ?></a>
        </div>
    </div>
</body>
</html>
<?php return; endif; ?>

<!-- Running Text -->
<?php if ($set('running_text_aktif', '1') === '1' && trim($set('running_text_isi')) !== ''): ?>
    <div class="pb-ticker" role="region" aria-label="Informasi Terkini">
        <div class="pb-container pb-ticker-inner">
            <span class="pb-ticker-badge">INFO TERKINI</span>
            <div class="pb-ticker-track">
                <span class="pb-ticker-text"><?= esc($set('running_text_isi')) ?></span>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Header Navigasi Utama -->
<header class="pb-navbar" id="pbNavbar">
    <div class="pb-container pb-navbar-inner">
        <a href="<?= site_url('/') ?>" class="pb-brand">
            <?php if ($logoDesaUrl !== ''): ?>
                <div class="pb-brand-logo-box">
                    <img src="<?= esc($logoDesaUrl) ?>" alt="Logo <?= esc($desaLengkap) ?>">
                </div>
            <?php else: ?>
                <div class="pb-brand-mark"><?= esc(mb_substr($namaDesa !== '' ? $namaDesa : $sebutanDesa, 0, 1)) ?></div>
            <?php endif; ?>
            <div class="pb-brand-text">
                <div class="pb-brand-title"><?= esc($desaLengkap) ?></div>
                <div class="pb-brand-sub">Portal Pelayanan &amp; Informasi Publik</div>
            </div>
        </a>

        <!-- Menu Desktop -->
        <nav class="pb-nav-desktop" aria-label="Navigasi Utama">
            <?php foreach ($menuInduk as $m): ?>
                <?php
                $kode   = (string) ($m['kode_modul'] ?? '');
                $subs   = is_array($submenuMap[$kode] ?? null) ? $submenuMap[$kode] : [];
                $url    = trim((string) ($m['url_tujuan'] ?? '#'));
                $href   = ($url === '#' || preg_match('#^https?://#i', $url)) ? $url : site_url(ltrim($url, '/'));
                $target = ((int) ($m['buka_tab_baru'] ?? 0) === 1) ? ' target="_blank" rel="noopener"' : '';
                ?>
                <div class="pb-nav-item">
                    <a href="<?= esc($href) ?>" class="pb-nav-link"<?= $target ?><?= $url === '#' ? ' onclick="return false;"' : '' ?>>
                        <span><?= esc((string) ($m['label_tampil'] ?? $m['label_menu'] ?? '')) ?></span>
                        <?php if (! empty($subs)): ?>
                            <svg class="pb-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                            </svg>
                        <?php endif; ?>
                    </a>

                    <?php if (! empty($subs)): ?>
                        <div class="pb-dropdown">
                            <?php foreach ($subs as $sub): ?>
                                <?php
                                $sUrl  = trim((string) ($sub['url_tujuan'] ?? '#'));
                                $sHref = preg_match('#^https?://#i', $sUrl) ? $sUrl : site_url(ltrim($sUrl, '/'));
                                $sTgt  = ((int) ($sub['buka_tab_baru'] ?? 0) === 1) ? ' target="_blank" rel="noopener"' : '';
                                ?>
                                <a href="<?= esc($sHref) ?>"<?= $sTgt ?>>
                                    <span><?= esc((string) ($sub['label_tampil'] ?? $sub['label_menu'] ?? '')) ?></span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </nav>

        <!-- Tombol Aksi Desktop -->
        <div class="pb-nav-actions">
            <?php if ($modulAktif('layanan_mandiri')): ?>
                <a href="<?= site_url('warga/login') ?>" class="pb-btn pb-btn-sm pb-btn-utama">Login Warga</a>
            <?php endif; ?>
            <a href="<?= site_url('admin/login') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Login Admin</a>
        </div>

        <!-- Tombol Menu Seluler (Android & iOS) -->
        <button type="button" class="pb-burger" id="pbOpenDrawer" aria-label="Buka Menu Navigasi" aria-expanded="false" aria-controls="pbMobileDrawer">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
    </div>
</header>

<!-- Drawer Navigasi Seluler -->
<div class="pb-drawer-backdrop" id="pbDrawerBackdrop"></div>
<aside class="pb-drawer" id="pbMobileDrawer" aria-label="Menu Navigasi Seluler">
    <div class="pb-drawer-head">
        <div style="display:flex;align-items:center;gap:0.6rem;min-width:0;">
            <?php if ($logoDesaUrl !== ''): ?>
                <img src="<?= esc($logoDesaUrl) ?>" alt="Logo <?= esc($desaLengkap) ?>" style="width:32px;height:32px;object-fit:contain;flex-shrink:0;">
            <?php endif; ?>
            <span style="font-weight:800;font-size:0.95rem;color:var(--pb-teks);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($desaLengkap) ?></span>
        </div>
        <button type="button" class="pb-mob-toggle" id="pbCloseDrawer" aria-label="Tutup Menu">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    </div>

    <div class="pb-drawer-body">
        <?php foreach ($menuInduk as $idxMenu => $m): ?>
            <?php
            $kode   = (string) ($m['kode_modul'] ?? 'menu_' . $idxMenu);
            $subs   = is_array($submenuMap[$kode] ?? null) ? $submenuMap[$kode] : [];
            $url    = trim((string) ($m['url_tujuan'] ?? '#'));
            $href   = ($url === '#' || preg_match('#^https?://#i', $url)) ? $url : site_url(ltrim($url, '/'));
            $target = ((int) ($m['buka_tab_baru'] ?? 0) === 1) ? ' target="_blank" rel="noopener"' : '';
            $subId  = 'pbMobSub_' . preg_replace('/[^a-zA-Z0-9_]/', '', $kode);
            ?>
            <div class="pb-mob-group">
                <div class="pb-mob-row">
                    <?php if ($url === '#' && ! empty($subs)): ?>
                        <button type="button" class="pb-mob-link" style="background:none;border:0;text-align:left;cursor:pointer;" onclick="var btn=this.parentElement.querySelector('.pb-mob-toggle');if(btn)btn.click();">
                            <?= esc((string) ($m['label_tampil'] ?? $m['label_menu'] ?? '')) ?>
                        </button>
                    <?php else: ?>
                        <a href="<?= esc($href) ?>" class="pb-mob-link"<?= $target ?>>
                            <?= esc((string) ($m['label_tampil'] ?? $m['label_menu'] ?? '')) ?>
                        </a>
                    <?php endif; ?>

                    <?php if (! empty($subs)): ?>
                        <button type="button" class="pb-mob-toggle" data-target="<?= esc($subId) ?>" aria-expanded="false" aria-label="Tampilkan Submenu">
                            <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    <?php endif; ?>
                </div>

                <?php if (! empty($subs)): ?>
                    <div class="pb-mob-sublist" id="<?= esc($subId) ?>">
                        <?php foreach ($subs as $sub): ?>
                            <?php
                            $sUrl  = trim((string) ($sub['url_tujuan'] ?? '#'));
                            $sHref = preg_match('#^https?://#i', $sUrl) ? $sUrl : site_url(ltrim($sUrl, '/'));
                            $sTgt  = ((int) ($sub['buka_tab_baru'] ?? 0) === 1) ? ' target="_blank" rel="noopener"' : '';
                            ?>
                            <a href="<?= esc($sHref) ?>"<?= $sTgt ?>><?= esc((string) ($sub['label_tampil'] ?? $sub['label_menu'] ?? '')) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="pb-drawer-foot">
        <?php if ($modulAktif('layanan_mandiri')): ?>
            <a href="<?= site_url('warga/login') ?>" class="pb-btn pb-btn-sm pb-btn-utama">Login Warga</a>
        <?php endif; ?>
        <a href="<?= site_url('admin/login') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Login Admin</a>
    </div>
</aside>

<!-- Hero Banner + Layanan Cepat -->
<section class="pb-hero">
    <?php if ($urlHero !== ''): ?>
        <img src="<?= esc($urlHero) ?>" alt="<?= esc($desaLengkap) ?>" class="pb-hero-bg">
    <?php endif; ?>
    <div class="pb-container pb-hero-grid">
        <div>
            <?php if (trim($set('hero_badge')) !== ''): ?>
                <div class="pb-hero-badge">
                    <span class="pb-hero-dot"></span>
                    <span><?= esc($set('hero_badge')) ?></span>
                </div>
            <?php endif; ?>
            <h1><?= esc($set('hero_judul', 'Selamat Datang di ' . $desaLengkap)) ?></h1>
            <p class="pb-hero-desc"><?= esc($set('hero_subjudul')) ?></p>
            <div class="pb-hero-btns">
                <?php if (trim($set('hero_tombol_utama_teks')) !== ''): ?>
                    <?php $u1 = trim($set('hero_tombol_utama_url', 'warga/login')); ?>
                    <a href="<?= preg_match('#^https?://#i', $u1) ? esc($u1) : site_url(ltrim($u1, '/')) ?>" class="pb-btn pb-btn-aksen">
                        <?= esc($set('hero_tombol_utama_teks')) ?>
                    </a>
                <?php endif; ?>
                <?php if (trim($set('hero_tombol_kedua_teks')) !== ''): ?>
                    <?php $u2 = trim($set('hero_tombol_kedua_url', 'verifikasi-surat')); ?>
                    <a href="<?= preg_match('#^https?://#i', $u2) ? esc($u2) : site_url(ltrim($u2, '/')) ?>" class="pb-btn pb-btn-glass">
                        <?= esc($set('hero_tombol_kedua_teks')) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Layanan Cepat (3 Form + 2 Tombol QR) -->
        <div class="pb-qc-card" id="pbLayananCepatCard">
            <div class="pb-qc-head">
                <h2 class="pb-qc-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" style="color:var(--pb-utama);">
                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                    </svg>
                    <span>Layanan Cepat</span>
                </h2>
                <span class="pb-qc-pill">Verifikasi Mandiri</span>
            </div>

            <!-- 3 Form Layanan Cepat -->
            <div class="pb-qc-forms" id="pbFormWrapperLayanan">
                <!-- 1. Form Cek Identitas Kependudukan -->
                <form action="<?= site_url('cek-penduduk') ?>" method="get" class="pb-qc-item pb-qc-nik-form" novalidate>
                    <div class="pb-qc-label-row">
                        <label for="pbInputCekPenduduk" class="pb-qc-label">
                            <span class="pb-qc-num">1</span>
                            <span>Cek Identitas Kependudukan</span>
                        </label>
                        <span class="pb-qc-badge" id="pbBadgeCekPenduduk">NIK / KK Otomatis</span>
                    </div>
                    <div class="pb-qc-input-group">
                        <input
                            type="text"
                            id="pbInputCekPenduduk"
                            name="nik"
                            class="pb-qc-input pb-qc-auto-nik"
                            data-badge="pbBadgeCekPenduduk"
                            data-error="pbErrCekPenduduk"
                            placeholder="Ketik 16 digit NIK / No. KK"
                            inputmode="numeric"
                            autocomplete="off"
                            maxlength="16"
                            required
                        >
                        <button type="submit" class="pb-qc-submit">Cek</button>
                    </div>
                    <div class="pb-qc-error" id="pbErrCekPenduduk">Masukkan tepat 16 digit angka NIK atau No. KK.</div>
                </form>

                <!-- 2. Form Cek Bansos -->
                <form action="<?= site_url('cek-bansos') ?>" method="get" class="pb-qc-item pb-qc-nik-form" novalidate>
                    <div class="pb-qc-label-row">
                        <label for="pbInputCekBansos" class="pb-qc-label">
                            <span class="pb-qc-num">2</span>
                            <span>Cek Penerima Bansos</span>
                        </label>
                        <span class="pb-qc-badge" id="pbBadgeCekBansos">NIK / KK Otomatis</span>
                    </div>
                    <div class="pb-qc-input-group">
                        <input
                            type="text"
                            id="pbInputCekBansos"
                            name="nik"
                            class="pb-qc-input pb-qc-auto-nik"
                            data-badge="pbBadgeCekBansos"
                            data-error="pbErrCekBansos"
                            placeholder="Ketik 16 digit NIK / No. KK"
                            inputmode="numeric"
                            autocomplete="off"
                            maxlength="16"
                            required
                        >
                        <button type="submit" class="pb-qc-submit">Cek</button>
                    </div>
                    <div class="pb-qc-error" id="pbErrCekBansos">Masukkan tepat 16 digit angka NIK atau No. KK.</div>
                </form>

                <!-- 3. Form Verifikasi Keaslian Surat -->
                <form action="<?= site_url('verifikasi-surat') ?>" method="get" class="pb-qc-item" id="pbFormVerifikasiSurat" novalidate>
                    <div class="pb-qc-label-row">
                        <label for="pbInputKodeSurat" class="pb-qc-label">
                            <span class="pb-qc-num">3</span>
                            <span>Verifikasi Keaslian Surat</span>
                        </label>
                        <span class="pb-qc-badge">Kode Surat</span>
                    </div>
                    <div class="pb-qc-input-group">
                        <input
                            type="text"
                            id="pbInputKodeSurat"
                            name="kode"
                            class="pb-qc-input"
                            placeholder="Masukkan kode verifikasi surat"
                            autocomplete="off"
                            required
                        >
                        <button type="submit" class="pb-qc-submit">Verifikasi</button>
                    </div>
                    <div class="pb-qc-error" id="pbErrKodeSurat">Silakan isi kode verifikasi yang tertera pada surat.</div>
                </form>
            </div>

            <!-- Kamera Scan QR Langsung (Muncul di atas tombol saat aktif) -->
            <div class="pb-qc-cam-box" id="pbQrCameraBox" aria-live="polite">
                <div class="pb-qc-cam-head">
                    <span>📷 Kamera Scan QR Surat</span>
                    <span id="pbQrCamModeLabel" style="font-size:0.7rem;color:#5eead4;">Kamera Aktif</span>
                </div>
                <div class="pb-qc-cam-viewport" id="pbQrCameraViewport">
                    <video id="pbQrVideo" playsinline autoplay muted></video>
                    <div class="pb-qc-cam-reticle" aria-hidden="true"></div>
                </div>
                <div class="pb-qc-cam-status" id="pbQrCamStatus">
                    Arahkan kotak hijau tepat ke kode QR pada dokumen surat resmi.
                </div>
            </div>

            <!-- 2 Tombol Paling Bawah: Scan QR Surat & Upload QR Surat -->
            <div class="pb-qc-qr-actions" id="pbQrActionsRow">
                <button type="button" class="pb-qc-qr-btn pb-qc-qr-btn-scan" id="pbBtnScanQr" aria-expanded="false">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" id="pbIconScanQr">
                        <path d="M3 7V5a2 2 0 0 1 2-2h2"></path>
                        <path d="M17 3h2a2 2 0 0 1 2 2v2"></path>
                        <path d="M21 17v2a2 2 0 0 1-2 2h-2"></path>
                        <path d="M7 21H5a2 2 0 0 1-2-2v-2"></path>
                        <rect x="7" y="7" width="10" height="10" rx="1"></rect>
                    </svg>
                    <span id="pbLabelScanQr">Scan QR Surat</span>
                </button>

                <button type="button" class="pb-qc-qr-btn pb-qc-qr-btn-upload" id="pbBtnUploadQr">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                    <span id="pbLabelUploadQr">Upload QR Surat</span>
                </button>
                <input type="file" id="pbInputUploadQr" accept="image/*" hidden>
            </div>

            <div class="pb-qc-upload-feedback" id="pbUploadQrFeedback" role="alert"></div>
        </div>
    </div>
</section>

<!-- Ucapan Berita Duka Cita Warga (Sinkron Mutasi Penduduk Selama 7 Hari) -->
<?php if (! empty($daftarDuka7Hari)): ?>
    <section class="pb-duka-banner-wrap" aria-label="Ucapan Berita Duka Cita">
        <div class="pb-container">
            <div class="pb-duka-banner-card">
                <div class="pb-duka-banner-head">
                    <span class="pb-duka-banner-badge">🕊️ BERITA DUKA CITA <?= esc(strtoupper($sebutanDesa)) ?></span>
                    <span style="font-size:0.78rem;color:#64748b;font-weight:600;">Innalillahi wa inna ilaihi raji'un</span>
                </div>

                <p style="margin:0;font-size:0.9rem;line-height:1.6;color:#1e293b;">
                    Pemerintah dan segenap masyarakat <strong><?= esc($desaLengkap) ?></strong> turut berbelasungkawa yang sedalam-dalamnya atas berpulangnya warga kami:
                </p>

                <div class="pb-duka-banner-list">
                    <?php foreach ($daftarDuka7Hari as $duka): ?>
                        <div class="pb-duka-item-box">
                            <div class="pb-duka-item-nama"><?= esc($duka['nama']) ?></div>
                            <div class="pb-duka-item-alamat">Alamat: <?= esc($duka['alamat']) ?></div>
                            <div class="pb-duka-item-tgl">Tanggal Meninggal: <?= esc($duka['tanggal']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p style="margin:0;font-size:0.84rem;color:#475569;">
                    Semoga almarhum/almarhumah diampuni segala dosanya, diterima amal ibadahnya, serta keluarga yang ditinggalkan diberikan ketabahan dan kekuatan.
                </p>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Statistik Kependudukan Utama -->
<?php if ($modulAktif('statistik', true) && ! empty($statistik)): ?>
    <section class="pb-sec">
        <div class="pb-container">
            <div class="pb-sec-head">
                <div>
                    <h2 class="pb-sec-title">Data Kependudukan <?= esc($desaLengkap) ?></h2>
                    <p class="pb-sec-sub">Ringkasan data kependudukan utama yang tersinkronisasi dengan sistem administrasi.</p>
                </div>
                <a href="<?= site_url('statistik') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Detail Statistik →</a>
            </div>

            <div class="pb-stat-grid">
                <?php if ($set('stat_tampil_penduduk', '1') === '1'): ?>
                    <div class="pb-stat-card">
                        <div class="pb-stat-num" data-target="<?= (int) ($statistik['total_penduduk'] ?? 0) ?>">
                            <?= number_format((int) ($statistik['total_penduduk'] ?? 0), 0, ',', '.') ?>
                        </div>
                        <div class="pb-stat-lbl">Total Penduduk Aktif</div>
                    </div>
                <?php endif; ?>

                <?php if ($set('stat_tampil_kk', '1') === '1'): ?>
                    <div class="pb-stat-card">
                        <div class="pb-stat-num" data-target="<?= (int) ($statistik['total_kk'] ?? 0) ?>">
                            <?= number_format((int) ($statistik['total_kk'] ?? 0), 0, ',', '.') ?>
                        </div>
                        <div class="pb-stat-lbl">Kepala Keluarga (KK)</div>
                    </div>
                <?php endif; ?>

                <?php if ($set('stat_tampil_gender', '1') === '1'): ?>
                    <div class="pb-stat-card">
                        <div class="pb-stat-num" data-target="<?= (int) ($statistik['laki_laki'] ?? 0) ?>">
                            <?= number_format((int) ($statistik['laki_laki'] ?? 0), 0, ',', '.') ?>
                        </div>
                        <div class="pb-stat-lbl">Penduduk Laki-Laki</div>
                    </div>
                    <div class="pb-stat-card">
                        <div class="pb-stat-num" data-target="<?= (int) ($statistik['perempuan'] ?? 0) ?>">
                            <?= number_format((int) ($statistik['perempuan'] ?? 0), 0, ',', '.') ?>
                        </div>
                        <div class="pb-stat-lbl">Penduduk Perempuan</div>
                    </div>
                <?php endif; ?>

                <?php if ($set('stat_tampil_dusun', '1') === '1' && isset($statistik['total_dusun'])): ?>
                    <div class="pb-stat-card">
                        <div class="pb-stat-num" data-target="<?= (int) ($statistik['total_dusun'] ?? 0) ?>">
                            <?= number_format((int) ($statistik['total_dusun'] ?? 0), 0, ',', '.') ?>
                        </div>
                        <div class="pb-stat-lbl">Wilayah Dusun</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Kata Sambutan Pimpinan & Visi Misi -->
<?php if ($set('sambutan_aktif', '1') === '1'): ?>
    <section class="pb-sec pb-sec-alt">
        <div class="pb-container">
            <div class="pb-sambutan-card">
                <div class="pb-sambutan-photo">
                    <?php if ($urlFotoPimpinan !== ''): ?>
                        <img src="<?= esc($urlFotoPimpinan) ?>" alt="<?= esc($set('sambutan_nama_pimpinan', 'Pimpinan')) ?>" loading="lazy">
                    <?php else: ?>
                        <div style="height:100%;min-height:240px;display:flex;align-items:center;justify-content:center;font-size:3.2rem;color:#64748b;">👤</div>
                    <?php endif; ?>
                </div>

                <div>
                    <span class="pb-sambutan-role">
                        <?= esc($set('sambutan_jabatan_pimpinan', $sebutanDesa === 'Gampong' ? 'Keuchik' : 'Kepala Desa')) ?>
                    </span>
                    <h2 style="margin:0.55rem 0 0.85rem;font-size:clamp(1.28rem,2.2vw,1.6rem);font-weight:800;line-height:1.25;">
                        <?= esc($set('sambutan_judul', 'Kata Sambutan Pimpinan')) ?>
                    </h2>
                    <div class="pb-sambutan-isi"><?= nl2br(esc($set('sambutan_isi'))) ?></div>

                    <div style="font-weight:800;font-size:1.02rem;color:var(--pb-teks);margin-top:0.85rem;">
                        <?= esc(trim($set('sambutan_nama_pimpinan')) !== '' ? $set('sambutan_nama_pimpinan') : 'Pimpinan Pemerintahan ' . $desaLengkap) ?>
                    </div>

                    <?php if (trim($set('jam_pelayanan_publik')) !== ''): ?>
                        <div style="margin-top:0.5rem;font-size:0.84rem;color:var(--pb-muted);">
                            <strong>Jam Pelayanan Kantor:</strong> <?= esc($set('jam_pelayanan_publik')) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (trim($set('profil_ringkas_publik')) !== ''): ?>
                        <div style="margin-top:0.85rem;padding:0.8rem 0.95rem;border-radius:10px;background:#ffffff;border:1px solid var(--pb-border);font-size:0.86rem;line-height:1.6;color:var(--pb-teks-sekunder);">
                            <?= nl2br(esc($set('profil_ringkas_publik'))) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (trim($set('visi_publik')) !== '' || trim($set('misi_publik')) !== ''): ?>
                        <div class="pb-visimisi-grid">
                            <?php if (trim($set('visi_publik')) !== ''): ?>
                                <div class="pb-vm-box">
                                    <h4>Visi Pemerintahan</h4>
                                    <p><?= nl2br(esc($set('visi_publik'))) ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if (trim($set('misi_publik')) !== ''): ?>
                                <div class="pb-vm-box">
                                    <h4>Misi Pembangunan</h4>
                                    <p><?= nl2br(esc($set('misi_publik'))) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Berita & Pengumuman Terbaru (3 Item Penting) -->
<?php if ($modulAktif('berita', true) && ! empty($beritaBeranda)): ?>
    <section class="pb-sec">
        <div class="pb-container">
            <div class="pb-sec-head">
                <div>
                    <h2 class="pb-sec-title">Berita &amp; Pengumuman Terbaru</h2>
                    <p class="pb-sec-sub">Informasi kegiatan pemerintahan dan pengumuman penting <?= esc($desaLengkap) ?>.</p>
                </div>
                <a href="<?= site_url('berita') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Semua Berita →</a>
            </div>

            <div class="pb-cards-grid">
                <?php foreach ($beritaBeranda as $br): ?>
                    <?php
                    $urlBrImg = $resolveMedia((string) ($br['gambar'] ?? $br['thumbnail'] ?? $br['foto'] ?? ''), 'uploads/berita');
                    $slugBr   = trim((string) ($br['slug'] ?? ''));
                    $linkBr   = $slugBr !== ''
                        ? site_url('berita/' . $slugBr)
                        : (! empty($br['id']) ? site_url('berita/' . (int) $br['id']) : site_url('berita'));
                    ?>
                    <article class="pb-card">
                        <a href="<?= esc($linkBr) ?>" class="pb-card-thumb">
                            <?php if ($urlBrImg !== ''): ?>
                                <img src="<?= esc($urlBrImg) ?>" alt="<?= esc((string) ($br['judul'] ?? 'Berita')) ?>" loading="lazy">
                            <?php else: ?>
                                <span>📰</span>
                            <?php endif; ?>
                        </a>
                        <div class="pb-card-body">
                            <div class="pb-card-meta">
                                <?= esc($fmtTanggal((string) ($br['tanggal_publikasi'] ?? $br['created_at'] ?? $br['tanggal'] ?? ''))) ?>
                                <?php if (! empty($br['kategori'])): ?>
                                    &bull; <?= esc((string) $br['kategori']) ?>
                                <?php endif; ?>
                            </div>
                            <h3 class="pb-card-title">
                                <a href="<?= esc($linkBr) ?>"><?= esc((string) ($br['judul'] ?? 'Berita')) ?></a>
                            </h3>
                            <p class="pb-card-excerpt">
                                <?= esc($potongTeks((string) ($br['ringkasan'] ?? $br['isi'] ?? $br['konten'] ?? ''), 125)) ?>
                            </p>
                            <a href="<?= esc($linkBr) ?>" style="font-size:0.83rem;font-weight:700;color:var(--pb-utama);">
                                Baca Selengkapnya →
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Dokumen PPID Terbaru (3 Dokumen Utama) -->
<?php if ($modulAktif('ppid', true) && ! empty($ppidBeranda)): ?>
    <section class="pb-sec pb-sec-alt">
        <div class="pb-container">
            <div class="pb-sec-head">
                <div>
                    <h2 class="pb-sec-title">Informasi Publik (PPID)</h2>
                    <p class="pb-sec-sub">Dokumen transparansi anggaran, peraturan, dan informasi publik terbaru.</p>
                </div>
                <a href="<?= site_url('ppid') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Direktori PPID →</a>
            </div>

            <div class="pb-ppid-list">
                <?php foreach ($ppidBeranda as $doc): ?>
                    <div class="pb-ppid-row">
                        <div style="min-width:0;flex:1;">
                            <div style="font-weight:800;font-size:0.95rem;color:var(--pb-teks);margin-bottom:0.2rem;">
                                <?= esc((string) ($doc['judul'] ?? $doc['nama_dokumen'] ?? 'Dokumen PPID')) ?>
                            </div>
                            <div style="font-size:0.8rem;color:var(--pb-muted);">
                                Kategori: <strong><?= esc((string) ($doc['kategori'] ?? 'Informasi Publik')) ?></strong>
                                &bull; Tanggal: <?= esc($fmtTanggal((string) ($doc['tanggal_penetapan'] ?? $doc['created_at'] ?? ''))) ?>
                            </div>
                        </div>
                        <a href="<?= site_url('ppid') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Lihat Dokumen</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Katalog UMKM Unggulan (3 Item Utama) -->
<?php if ($modulAktif('umkm', true) && ! empty($umkmBeranda)): ?>
    <section class="pb-sec">
        <div class="pb-container">
            <div class="pb-sec-head">
                <div>
                    <h2 class="pb-sec-title">UMKM &amp; Potensi <?= esc($sebutanDesa) ?></h2>
                    <p class="pb-sec-sub">Produk unggulan dan usaha mikro masyarakat <?= esc($desaLengkap) ?>.</p>
                </div>
                <a href="<?= site_url('umkm') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Semua UMKM →</a>
            </div>

            <div class="pb-cards-grid">
                <?php foreach ($umkmBeranda as $u): ?>
                    <?php $urlUmkmImg = $resolveMedia((string) ($u['foto_usaha'] ?? $u['foto'] ?? $u['gambar'] ?? ''), 'uploads/umkm'); ?>
                    <article class="pb-card">
                        <a href="<?= site_url('umkm') ?>" class="pb-card-thumb">
                            <?php if ($urlUmkmImg !== ''): ?>
                                <img src="<?= esc($urlUmkmImg) ?>" alt="<?= esc((string) ($u['nama_usaha'] ?? 'UMKM')) ?>" loading="lazy">
                            <?php else: ?>
                                <span>🏪</span>
                            <?php endif; ?>
                        </a>
                        <div class="pb-card-body">
                            <div class="pb-card-meta" style="color:var(--pb-utama);">
                                <?= esc((string) ($u['kategori_usaha'] ?? $u['kategori'] ?? 'UMKM Lokal')) ?>
                            </div>
                            <h3 class="pb-card-title">
                                <a href="<?= site_url('umkm') ?>"><?= esc((string) ($u['nama_usaha'] ?? $u['judul'] ?? 'Produk UMKM')) ?></a>
                            </h3>
                            <p class="pb-card-excerpt">
                                <?= esc($potongTeks((string) ($u['deskripsi'] ?? $u['keterangan'] ?? ''), 120)) ?>
                            </p>
                            <a href="<?= site_url('umkm') ?>" style="font-size:0.83rem;font-weight:700;color:var(--pb-utama);">
                                Lihat Profil Usaha →
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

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

<!-- Modal Popup Banner Sambutan Portal Publik -->
<?php if ($set('event_banner_aktif', '1') === '1' && ! empty($daftarPopupSiap)): ?>
    <div class="pb-welcome-overlay is-open" id="pbWelcomeModal" role="dialog" aria-modal="true" aria-label="Banner Informasi & Event">
        <div class="pb-welcome-dialog" id="pbWelcomeDialog">
            <div class="pb-welcome-topbar">
                <div class="pb-welcome-topbar-title" id="pbWelcomeTopTitle">
                    <?= esc($daftarPopupSiap[0]['judul']) ?>
                </div>
                <button type="button" class="pb-welcome-close" id="pbWelcomeClose" aria-label="Tutup Banner">&times;</button>
            </div>

            <?php foreach ($daftarPopupSiap as $idxPop => $pop): ?>
                <div class="pb-welcome-slide <?= $idxPop === 0 ? 'is-active' : '' ?>" data-popup-idx="<?= $idxPop ?>" data-popup-title="<?= esc($pop['judul']) ?>">
                    <?php if ($pop['gambar_url'] !== ''): ?>
                        <div class="pb-welcome-img-wrap">
                            <?php if ($pop['url_tujuan'] !== ''): ?>
                                <a href="<?= esc($pop['url_tujuan']) ?>"<?= $pop['buka_tab_baru'] ? ' target="_blank" rel="noopener"' : '' ?> style="display:block;width:100%;">
                                    <img src="<?= esc($pop['gambar_url']) ?>" alt="<?= esc($pop['judul']) ?>">
                                </a>
                            <?php else: ?>
                                <img src="<?= esc($pop['gambar_url']) ?>" alt="<?= esc($pop['judul']) ?>">
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="pb-welcome-poster-fallback">
                            <div style="font-size:0.78rem;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;opacity:0.9;margin-bottom:8px;">
                                <?= $pop['jenis'] === 'banner' ? 'Pengumuman Penting' : 'Agenda & Event ' . esc($desaLengkap) ?>
                            </div>
                            <h3 style="margin:0 0 10px;font-size:clamp(1.25rem,2.4vw,1.75rem);font-weight:800;line-height:1.3;">
                                <?= esc($pop['judul']) ?>
                            </h3>
                            <?php if ($pop['ringkasan'] !== ''): ?>
                                <p style="margin:0 auto 12px;max-width:620px;font-size:0.95rem;line-height:1.55;opacity:0.95;">
                                    <?= esc($pop['ringkasan']) ?>
                                </p>
                            <?php endif; ?>
                            <?php if ($pop['tanggal_mulai'] !== '' || $pop['lokasi'] !== ''): ?>
                                <div style="font-size:0.84rem;opacity:0.9;">
                                    <?= $pop['tanggal_mulai'] !== '' ? '📅 ' . esc($fmtTanggal($pop['tanggal_mulai'])) : '' ?>
                                    <?= ($pop['tanggal_mulai'] !== '' && $pop['lokasi'] !== '') ? ' &bull; ' : '' ?>
                                    <?= $pop['lokasi'] !== '' ? '📍 ' . esc($pop['lokasi']) : '' ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($pop['url_tujuan'] !== '' || $pop['ringkasan'] !== ''): ?>
                        <div class="pb-welcome-caption">
                            <div style="flex:1;min-width:200px;">
                                <div style="font-weight:700;font-size:0.9rem;color:#0f172a;"><?= esc($pop['judul']) ?></div>
                                <?php if ($pop['ringkasan'] !== ''): ?>
                                    <div style="font-size:0.8rem;color:#64748b;margin-top:2px;"><?= esc($potongTeks($pop['ringkasan'], 140)) ?></div>
                                <?php endif; ?>
                            </div>
                            <?php if ($pop['url_tujuan'] !== ''): ?>
                                <a href="<?= esc($pop['url_tujuan']) ?>"<?= $pop['buka_tab_baru'] ? ' target="_blank" rel="noopener"' : '' ?> class="pb-btn pb-btn-sm pb-btn-utama">
                                    <?= esc($pop['teks_tombol'] !== '' ? $pop['teks_tombol'] : 'Selengkapnya') ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if (count($daftarPopupSiap) > 1): ?>
                <div class="pb-welcome-nav">
                    <span id="pbWelcomeCounter">1 / <?= count($daftarPopupSiap) ?></span>
                    <div style="display:flex;gap:6px;">
                        <button type="button" class="pb-btn pb-btn-sm pb-btn-outline" id="pbWelcomePrev">‹ Sebelumnya</button>
                        <button type="button" class="pb-btn pb-btn-sm pb-btn-outline" id="pbWelcomeNext">Berikutnya ›</button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<script src="<?= base_url('assets/js/publik/beranda.js?v=' . $jsVer) ?>" defer></script>
<script>
(function () {
    const overlay  = document.getElementById('pbWelcomeModal');
    const dialog   = document.getElementById('pbWelcomeDialog');
    const btnTutup = document.getElementById('pbWelcomeClose');

    if (!overlay || !dialog) return;

    function tutupBannerSambutan() {
        overlay.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    document.body.style.overflow = 'hidden';

    overlay.addEventListener('click', function (e) {
        if (!dialog.contains(e.target)) {
            tutupBannerSambutan();
        }
    });

    if (btnTutup) {
        btnTutup.addEventListener('click', tutupBannerSambutan);
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
            tutupBannerSambutan();
        }
    });

    const slides   = overlay.querySelectorAll('.pb-welcome-slide');
    const topTitle = document.getElementById('pbWelcomeTopTitle');
    const counter  = document.getElementById('pbWelcomeCounter');
    const btnPrev  = document.getElementById('pbWelcomePrev');
    const btnNext  = document.getElementById('pbWelcomeNext');

    if (slides.length > 1) {
        let idxAktif = 0;

        function tampilkanSlidePopup(indexBaru) {
            idxAktif = (indexBaru + slides.length) % slides.length;
            slides.forEach(function (el, i) {
                el.classList.toggle('is-active', i === idxAktif);
            });
            if (topTitle) {
                topTitle.textContent = slides[idxAktif].getAttribute('data-popup-title') || '';
            }
            if (counter) {
                counter.textContent = (idxAktif + 1) + ' / ' + slides.length;
            }
        }

        if (btnPrev) {
            btnPrev.addEventListener('click', function () {
                tampilkanSlidePopup(idxAktif - 1);
            });
        }
        if (btnNext) {
            btnNext.addEventListener('click', function () {
                tampilkanSlidePopup(idxAktif + 1);
            });
        }
    }
})();
</script>

<!-- Script Layanan Cepat: Validasi NIK/KK Otomatis, Scan QR Kamera Langsung & Upload QR -->
<script>
(function () {
    const URL_VERIFIKASI_SURAT = <?= json_encode(site_url('verifikasi-surat')) ?>;

    /* 1. Format & Validasi Otomatis 16 Digit NIK / No. KK */
    document.querySelectorAll('.pb-qc-auto-nik').forEach(function (input) {
        const badgeEl = document.getElementById(input.dataset.badge || '');
        const errorEl = document.getElementById(input.dataset.error || '');

        function perbaruiStatusNik() {
            const bersih = input.value.replace(/\D+/g, '').slice(0, 16);
            if (input.value !== bersih) {
                input.value = bersih;
            }
            if (errorEl) {
                errorEl.classList.remove('is-visible');
            }
            if (!badgeEl) return;

            badgeEl.classList.remove('is-progress', 'is-ready');
            if (bersih.length === 0) {
                badgeEl.textContent = 'NIK / KK Otomatis';
            } else if (bersih.length < 16) {
                badgeEl.textContent = bersih.length + ' / 16 digit';
                badgeEl.classList.add('is-progress');
            } else {
                badgeEl.textContent = '✓ 16 Digit Siap';
                badgeEl.classList.add('is-ready');
            }
        }

        input.addEventListener('input', perbaruiStatusNik);
        input.addEventListener('paste', function () {
            setTimeout(perbaruiStatusNik, 0);
        });
    });

    document.querySelectorAll('.pb-qc-nik-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const input   = form.querySelector('.pb-qc-auto-nik');
            const errorEl = document.getElementById(input.dataset.error || '');
            const nilai   = (input.value || '').replace(/\D+/g, '');
            if (nilai.length !== 16) {
                e.preventDefault();
                if (errorEl) errorEl.classList.add('is-visible');
                input.focus();
            }
        });
    });

    /* 2. Form Verifikasi Kode Surat */
    const formKodeSurat  = document.getElementById('pbFormVerifikasiSurat');
    const inputKodeSurat = document.getElementById('pbInputKodeSurat');
    const errKodeSurat   = document.getElementById('pbErrKodeSurat');

    if (inputKodeSurat) {
        inputKodeSurat.addEventListener('input', function () {
            inputKodeSurat.value = inputKodeSurat.value.replace(/^\s+/, '').toUpperCase();
            if (errKodeSurat) errKodeSurat.classList.remove('is-visible');
        });
    }

    if (formKodeSurat && inputKodeSurat) {
        formKodeSurat.addEventListener('submit', function (e) {
            const kode = inputKodeSurat.value.trim();
            if (kode === '') {
                e.preventDefault();
                if (errKodeSurat) errKodeSurat.classList.add('is-visible');
                inputKodeSurat.focus();
            } else {
                inputKodeSurat.value = kode;
            }
        });
    }

    /* 3. Scan QR Kamera Langsung & Upload QR Surat */
    const formWrapper    = document.getElementById('pbFormWrapperLayanan');
    const cameraBox      = document.getElementById('pbQrCameraBox');
    const cameraViewport = document.getElementById('pbQrCameraViewport');
    const videoEl        = document.getElementById('pbQrVideo');
    const camStatusEl    = document.getElementById('pbQrCamStatus');
    const qrActionsRow   = document.getElementById('pbQrActionsRow');
    const btnScanQr      = document.getElementById('pbBtnScanQr');
    const labelScanQr    = document.getElementById('pbLabelScanQr');
    const iconScanQr     = document.getElementById('pbIconScanQr');
    const btnUploadQr    = document.getElementById('pbBtnUploadQr');
    const labelUploadQr  = document.getElementById('pbLabelUploadQr');
    const inputUploadQr  = document.getElementById('pbInputUploadQr');
    const uploadFeedback = document.getElementById('pbUploadQrFeedback');

    let sedangScan    = false;
    let mediaStream   = null;
    let scanTimer     = null;
    let jsQrMemuat    = null;
    const scanCanvas  = document.createElement('canvas');
    const scanCtx     = scanCanvas.getContext('2d', { willReadFrequently: true });

    const IKON_SCAN = '<path d="M3 7V5a2 2 0 0 1 2-2h2"></path><path d="M17 3h2a2 2 0 0 1 2 2v2"></path><path d="M21 17v2a2 2 0 0 1-2 2h-2"></path><path d="M7 21H5a2 2 0 0 1-2-2v-2"></path><rect x="7" y="7" width="10" height="10" rx="1"></rect>';
    const IKON_TUTUP = '<line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line>';

    function tampilkanFeedbackUpload(pesan, tipe) {
        if (!uploadFeedback) return;
        uploadFeedback.className = 'pb-qc-upload-feedback ' + (tipe === 'success' ? 'is-success' : 'is-error');
        uploadFeedback.textContent = pesan;
    }

    function sembunyikanFeedbackUpload() {
        if (!uploadFeedback) return;
        uploadFeedback.className = 'pb-qc-upload-feedback';
        uploadFeedback.textContent = '';
    }

    function arahkanKeTengahKamera() {
        const target = (cameraViewport && cameraViewport.offsetParent !== null) ? cameraViewport : cameraBox;
        if (!target) return;
        target.scrollIntoView({
            behavior: 'smooth',
            block: 'center',
            inline: 'nearest'
        });
    }

    function muatJsQrFallback() {
        if (typeof window.jsQR === 'function') {
            return Promise.resolve(window.jsQR);
        }
        if (jsQrMemuat) {
            return jsQrMemuat;
        }
        jsQrMemuat = new Promise(function (resolve) {
            const sc = document.createElement('script');
            sc.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js';
            sc.async = true;
            sc.onload = function () {
                resolve(typeof window.jsQR === 'function' ? window.jsQR : null);
            };
            sc.onerror = function () {
                resolve(null);
            };
            document.head.appendChild(sc);
        });
        return jsQrMemuat;
    }

    async function bacaQrDariSumber(sourceEl, width, height) {
        if (!width || !height) return '';

        if ('BarcodeDetector' in window) {
            try {
                const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                const codes = await detector.detect(sourceEl);
                if (codes && codes.length > 0 && codes[0].rawValue) {
                    return String(codes[0].rawValue).trim();
                }
            } catch (err) {
                // Lanjut ke fallback jsQR
            }
        }

        const jsQrFn = await muatJsQrFallback();
        if (jsQrFn && scanCtx) {
            const maxDim = 900;
            const skala = Math.min(1, maxDim / Math.max(width, height));
            const w = Math.max(1, Math.round(width * skala));
            const h = Math.max(1, Math.round(height * skala));
            scanCanvas.width = w;
            scanCanvas.height = h;
            scanCtx.drawImage(sourceEl, 0, 0, w, h);
            const imgData = scanCtx.getImageData(0, 0, w, h);
            const hasil = jsQrFn(imgData.data, w, h, { inversionAttempts: 'dontInvert' });
            if (hasil && hasil.data) {
                return String(hasil.data).trim();
            }
        }

        return '';
    }

    function prosesHasilQr(rawQr) {
        const nilai = String(rawQr || '').trim();
        if (!nilai) return;

        hentikanKamera(false);

        if (camStatusEl) {
            camStatusEl.className = 'pb-qc-cam-status is-success';
            camStatusEl.textContent = '✓ QR Surat terbaca! Membuka halaman verifikasi...';
        }
        tampilkanFeedbackUpload('✓ QR Surat berhasil dibaca. Mengalihkan ke verifikasi surat...', 'success');

        setTimeout(function () {
            if (/^https?:\/\//i.test(nilai)) {
                window.location.href = nilai;
                return;
            }
            const sep = URL_VERIFIKASI_SURAT.indexOf('?') === -1 ? '?' : '&';
            window.location.href = URL_VERIFIKASI_SURAT + sep + 'kode=' + encodeURIComponent(nilai);
        }, 350);
    }

    function jalankanLoopScan() {
        if (!sedangScan) return;

        scanTimer = setTimeout(async function () {
            if (!sedangScan || !videoEl) return;
            if (videoEl.readyState >= 2 && videoEl.videoWidth > 0) {
                const teksQr = await bacaQrDariSumber(videoEl, videoEl.videoWidth, videoEl.videoHeight);
                if (teksQr !== '') {
                    prosesHasilQr(teksQr);
                    return;
                }
            }
            jalankanLoopScan();
        }, 220);
    }

    function hentikanKamera(kembalikanForm) {
        sedangScan = false;
        if (scanTimer) {
            clearTimeout(scanTimer);
            scanTimer = null;
        }
        if (mediaStream) {
            mediaStream.getTracks().forEach(function (track) {
                track.stop();
            });
            mediaStream = null;
        }
        if (videoEl) {
            videoEl.srcObject = null;
        }

        if (kembalikanForm) {
            if (cameraBox) cameraBox.classList.remove('is-open');
            if (cameraViewport) cameraViewport.style.display = '';
            if (formWrapper) formWrapper.style.display = '';
            if (qrActionsRow) qrActionsRow.classList.remove('is-scanning');
            if (btnScanQr) {
                btnScanQr.classList.remove('is-active-close');
                btnScanQr.setAttribute('aria-expanded', 'false');
            }
            if (labelScanQr) labelScanQr.textContent = 'Scan QR Surat';
            if (iconScanQr) iconScanQr.innerHTML = IKON_SCAN;
        }
    }

    async function mulaiScanKamera() {
        sembunyikanFeedbackUpload();
        sedangScan = true;

        /* Sembunyikan seluruh 3 form layanan, tampilkan kamera di atas tombol, ubah tombol menjadi Tutup Scan */
        if (formWrapper) formWrapper.style.display = 'none';
        if (cameraBox) cameraBox.classList.add('is-open');
        if (cameraViewport) cameraViewport.style.display = '';
        if (qrActionsRow) qrActionsRow.classList.add('is-scanning');
        if (btnScanQr) {
            btnScanQr.classList.add('is-active-close');
            btnScanQr.setAttribute('aria-expanded', 'true');
        }
        if (labelScanQr) labelScanQr.textContent = 'Tutup Scan';
        if (iconScanQr) iconScanQr.innerHTML = IKON_TUTUP;

        if (camStatusEl) {
            camStatusEl.className = 'pb-qc-cam-status';
            camStatusEl.textContent = 'Meminta izin akses kamera perangkat...';
        }

        /* Otomatis berpindah tepat ke tengah-tengah kamera */
        requestAnimationFrame(function () {
            arahKeTengahKamera();
        });

        const isKonteksAman = window.isSecureContext
            || location.hostname === 'localhost'
            || location.hostname === '127.0.0.1';

        if (!isKonteksAman || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (cameraViewport) cameraViewport.style.display = 'none';
            if (camStatusEl) {
                camStatusEl.className = 'pb-qc-cam-status is-error';
                camStatusEl.innerHTML = '';

                const infoPesan = document.createElement('div');
                infoPesan.style.marginBottom = '10px';
                infoPesan.textContent = !isKonteksAman
                    ? 'Kamera live mewajibkan koneksi HTTPS (saat ini dibuka lewat HTTP).'
                    : 'Kamera live tidak diizinkan oleh browser ini.';

                const btnKameraHp = document.createElement('button');
                btnKameraHp.type = 'button';
                btnKameraHp.className = 'pb-btn pb-btn-sm pb-btn-utama';
                btnKameraHp.textContent = '📸 Buka Kamera HP (Foto QR)';

                const inputFotoKamera = document.createElement('input');
                inputFotoKamera.type = 'file';
                inputFotoKamera.accept = 'image/*';
                inputFotoKamera.setAttribute('capture', 'environment');
                inputFotoKamera.hidden = true;

                btnKameraHp.addEventListener('click', function () {
                    inputFotoKamera.value = '';
                    inputFotoKamera.click();
                });

                inputFotoKamera.addEventListener('change', function () {
                    const file = inputFotoKamera.files && inputFotoKamera.files[0];
                    if (!file) return;
                    btnKameraHp.disabled = true;
                    btnKameraHp.textContent = 'Membaca QR...';

                    const reader = new FileReader();
                    reader.onload = function (ev) {
                        const img = new Image();
                        img.onload = async function () {
                            const teksQr = await bacaQrDariSumber(img, img.naturalWidth, img.naturalHeight);
                            btnKameraHp.disabled = false;
                            btnKameraHp.textContent = '📸 Buka Kamera HP (Foto QR)';
                            if (teksQr !== '') {
                                prosesHasilQr(teksQr);
                            } else {
                                infoPesan.textContent = 'QR tidak terbaca. Pastikan foto QR fokus dan tidak buram.';
                            }
                        };
                        img.onerror = function () {
                            btnKameraHp.disabled = false;
                            btnKameraHp.textContent = '📸 Buka Kamera HP (Foto QR)';
                            infoPesan.textContent = 'Foto tidak dapat diproses. Silakan coba ambil foto ulang.';
                        };
                        img.src = ev.target.result;
                    };
                    reader.readAsDataURL(file);
                });

                camStatusEl.appendChild(infoPesan);
                camStatusEl.appendChild(btnKameraHp);
                camStatusEl.appendChild(inputFotoKamera);
            }
            requestAnimationFrame(function () {
                arahKeTengahKamera();
            });
            return;
        }

        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: { ideal: 'environment' },
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                },
                audio: false
            });

            if (!sedangScan) {
                mediaStream.getTracks().forEach(function (t) { t.stop(); });
                return;
            }

            if (videoEl) {
                videoEl.srcObject = mediaStream;
                videoEl.onloadedmetadata = function () {
                    videoEl.play().catch(function () {});
                    setTimeout(arahKeTengahKamera, 80);
                };
            }

            if (camStatusEl) {
                camStatusEl.className = 'pb-qc-cam-status';
                camStatusEl.textContent = 'Arahkan kotak hijau tepat ke kode QR pada dokumen surat resmi.';
            }

            muatJsQrFallback();
            jalankanLoopScan();
        } catch (err) {
            if (cameraViewport) cameraViewport.style.display = 'none';
            if (camStatusEl) {
                camStatusEl.className = 'pb-qc-cam-status is-error';
                camStatusEl.textContent = 'Akses kamera ditolak atau kamera tidak tersedia. Gunakan Upload QR Surat atau klik Tutup Scan.';
            }
            setTimeout(arahKeTengahKamera, 60);
        }
    }

    if (btnScanQr) {
        btnScanQr.addEventListener('click', function () {
            if (sedangScan) {
                hentikanKamera(true);
            } else {
                mulaiScanKamera();
            }
        });
    }

    /* Upload Gambar QR Surat untuk Verifikasi Cepat */
    if (btnUploadQr && inputUploadQr) {
        btnUploadQr.addEventListener('click', function () {
            sembunyikanFeedbackUpload();
            inputUploadQr.value = '';
            inputUploadQr.click();
        });

        inputUploadQr.addEventListener('change', function () {
            const file = inputUploadQr.files && inputUploadQr.files[0];
            if (!file) return;

            if (sedangScan) {
                hentikanKamera(true);
            }

            if (labelUploadQr) labelUploadQr.textContent = 'Membaca QR...';
            btnUploadQr.disabled = true;

            const reader = new FileReader();
            reader.onload = function (ev) {
                const img = new Image();
                img.onload = async function () {
                    const teksQr = await bacaQrDariSumber(img, img.naturalWidth, img.naturalHeight);
                    btnUploadQr.disabled = false;
                    if (labelUploadQr) labelUploadQr.textContent = 'Upload QR Surat';

                    if (teksQr !== '') {
                        prosesHasilQr(teksQr);
                    } else {
                        tampilkanFeedbackUpload('Kode QR tidak terbaca pada gambar tersebut. Pastikan foto QR jelas dan tidak terpotong.', 'error');
                    }
                };
                img.onerror = function () {
                    btnUploadQr.disabled = false;
                    if (labelUploadQr) labelUploadQr.textContent = 'Upload QR Surat';
                    tampilkanFeedbackUpload('File gambar tidak dapat diproses. Pilih file JPG, PNG, atau WEBP.', 'error');
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    window.addEventListener('beforeunload', function () {
        hentikanKamera(false);
    });
})();
</script>
</body>
</html>
