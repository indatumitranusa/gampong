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

$resolveMedia = static function (?string $rawValue, array|string $folderUpload): string {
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

    $folders = is_array($folderUpload) ? $folderUpload : [$folderUpload];
    foreach ($folders as $folder) {
        $folderBersih = trim((string) $folder, '/');
        $cekRelatif   = ($folderBersih !== '' ? $folderBersih . '/' : '') . $namaFile;
        if ($basePath !== '' && is_file($basePath . $cekRelatif)) {
            $ver = (string) @filemtime($basePath . $cekRelatif);
            return base_url($cekRelatif) . ($ver !== '' ? '?v=' . $ver : '');
        }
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

$hexKeRgb = static function (string $hexColor): string {
    $hex = ltrim(trim($hexColor), '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return '15, 118, 110';
    }
    return hexdec(substr($hex, 0, 2)) . ', ' . hexdec(substr($hex, 2, 2)) . ', ' . hexdec(substr($hex, 4, 2));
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

$warnaUtamaRgb    = $hexKeRgb($warnaUtama);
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
    $urlGbr = $resolveMedia($rawGbr, ['uploads/event', 'uploads/event_publik']);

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
    $dbDuka        = \Config\Database::connect();
    $batas7Hari    = date('Y-m-d H:i:s', strtotime('-7 days'));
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

/* Sinkronisasi daftar program bansos & jumlah penerima setiap program */
$daftarProgramBansos = [];
$totalPenerimaBansos = 0;
try {
    $dbBansos = \Config\Database::connect();

    $tabelMasterBansos = null;
    foreach (['program_bansos', 'bansos_program', 'jenis_bansos', 'master_bansos', 'kategori_bansos'] as $calonMaster) {
        if ($dbBansos->tableExists($calonMaster)) {
            $tabelMasterBansos = $calonMaster;
            break;
        }
    }

    $tabelPenerimaBansos = null;
    foreach (['penerima_bansos', 'bansos_penerima', 'bantuan_sosial', 'bansos', 'data_bansos', 'peserta_bansos'] as $calonPenerima) {
        if ($dbBansos->tableExists($calonPenerima)) {
            $tabelPenerimaBansos = $calonPenerima;
            break;
        }
    }

    if ($tabelMasterBansos !== null) {
        $kolomMaster = $dbBansos->getFieldNames($tabelMasterBansos);
        $kolomNamaProg = null;
        foreach (['nama_program', 'nama_bansos', 'program', 'jenis_bansos', 'nama_bantuan', 'judul', 'nama'] as $cProg) {
            if (in_array($cProg, $kolomMaster, true)) {
                $kolomNamaProg = $cProg;
                break;
            }
        }

        $kolomKodeProg = null;
        foreach (['kode_program', 'singkatan', 'kode', 'akronim'] as $cKode) {
            if (in_array($cKode, $kolomMaster, true)) {
                $kolomKodeProg = $cKode;
                break;
            }
        }

        if ($kolomNamaProg !== null) {
            $builderProg = $dbBansos->table($tabelMasterBansos . ' prog');
            $selProg     = ["prog.id AS id_program", "prog.{$kolomNamaProg} AS nama_program"];
            if ($kolomKodeProg !== null) {
                $selProg[] = "prog.{$kolomKodeProg} AS kode_program";
            }

            if (in_array('aktif', $kolomMaster, true)) {
                $builderProg->where('prog.aktif', 1);
            } elseif (in_array('status', $kolomMaster, true)) {
                $builderProg->whereNotIn('LOWER(prog.status)', ['nonaktif', 'tidak_aktif', 'dihapus', 'arsip', '0']);
            }

            $fkProgPenerima = null;
            $kolomPenerima  = [];
            if ($tabelPenerimaBansos !== null) {
                $kolomPenerima = $dbBansos->getFieldNames($tabelPenerimaBansos);
                foreach (['id_program', 'program_id', 'id_program_bansos', 'program_bansos_id', 'id_jenis_bansos', 'jenis_bansos_id', 'id_bansos', 'bansos_id'] as $cFkProg) {
                    if (in_array($cFkProg, $kolomPenerima, true)) {
                        $fkProgPenerima = $cFkProg;
                        break;
                    }
                }
            }

            if ($tabelPenerimaBansos !== null && $fkProgPenerima !== null) {
                $kondisiJoin = "pen.{$fkProgPenerima} = prog.id";
                if (in_array('aktif', $kolomPenerima, true)) {
                    $kondisiJoin .= ' AND pen.aktif = 1';
                } elseif (in_array('status', $kolomPenerima, true)) {
                    $kondisiJoin .= " AND LOWER(COALESCE(pen.status, 'aktif')) NOT IN ('nonaktif', 'tidak_aktif', 'ditolak', 'batal', 'dihapus', '0')";
                } elseif (in_array('status_penerima', $kolomPenerima, true)) {
                    $kondisiJoin .= " AND LOWER(COALESCE(pen.status_penerima, 'aktif')) NOT IN ('nonaktif', 'tidak_aktif', 'ditolak', 'batal', 'dihapus', '0')";
                }

                $builderProg->join($tabelPenerimaBansos . ' pen', $kondisiJoin, 'left');
                $selProg[] = in_array('nik', $kolomPenerima, true)
                    ? "COUNT(DISTINCT NULLIF(pen.nik, '')) + SUM(CASE WHEN pen.id IS NOT NULL AND (pen.nik IS NULL OR pen.nik = '') THEN 1 ELSE 0 END) AS jumlah_penerima"
                    : 'COUNT(pen.id) AS jumlah_penerima';
                $builderProg->groupBy('prog.id');
                $builderProg->orderBy('jumlah_penerima', 'DESC');
            } else {
                $selProg[] = '0 AS jumlah_penerima';
            }

            $builderProg->select(implode(', ', $selProg), false);
            $builderProg->orderBy("prog.{$kolomNamaProg}", 'ASC');

            foreach ($builderProg->limit(12)->get()->getResultArray() as $rProg) {
                $namaP = trim((string) ($rProg['nama_program'] ?? ''));
                if ($namaP === '') {
                    continue;
                }
                $jmlP = max(0, (int) ($rProg['jumlah_penerima'] ?? 0));
                $daftarProgramBansos[] = [
                    'nama'   => $namaP,
                    'kode'   => trim((string) ($rProg['kode_program'] ?? '')),
                    'jumlah' => $jmlP,
                ];
                $totalPenerimaBansos += $jmlP;
            }
        }
    }

    /* Cadangan: hitung langsung dari tabel penerima jika belum ada master program atau hasil masih kosong */
    if (empty($daftarProgramBansos) && $tabelPenerimaBansos !== null) {
        $kolomPenerima  = $dbBansos->getFieldNames($tabelPenerimaBansos);
        $kolomGroupProg = null;
        foreach (['nama_program', 'program_bansos', 'program', 'jenis_bansos', 'jenis_bantuan', 'nama_bantuan', 'kategori'] as $cGrp) {
            if (in_array($cGrp, $kolomPenerima, true)) {
                $kolomGroupProg = $cGrp;
                break;
            }
        }

        if ($kolomGroupProg !== null) {
            $builderGrp = $dbBansos->table($tabelPenerimaBansos)
                ->select("{$kolomGroupProg} AS nama_program, COUNT(*) AS jumlah_penerima", false)
                ->where("{$kolomGroupProg} !=", '')
                ->where("{$kolomGroupProg} IS NOT NULL", null, false);

            if (in_array('aktif', $kolomPenerima, true)) {
                $builderGrp->where('aktif', 1);
            } elseif (in_array('status', $kolomPenerima, true)) {
                $builderGrp->whereNotIn('LOWER(status)', ['nonaktif', 'tidak_aktif', 'ditolak', 'batal', 'dihapus', '0']);
            } elseif (in_array('status_penerima', $kolomPenerima, true)) {
                $builderGrp->whereNotIn('LOWER(status_penerima)', ['nonaktif', 'tidak_aktif', 'ditolak', 'batal', 'dihapus', '0']);
            }

            $rowsGrp = $builderGrp
                ->groupBy($kolomGroupProg)
                ->orderBy('jumlah_penerima', 'DESC')
                ->limit(12)
                ->get()
                ->getResultArray();

            foreach ($rowsGrp as $rGrp) {
                $namaP = trim((string) ($rGrp['nama_program'] ?? ''));
                if ($namaP === '') {
                    continue;
                }
                $jmlP = max(0, (int) ($rGrp['jumlah_penerima'] ?? 0));
                $daftarProgramBansos[] = [
                    'nama'   => $namaP,
                    'kode'   => '',
                    'jumlah' => $jmlP,
                ];
                $totalPenerimaBansos += $jmlP;
            }
        }
    }
} catch (\Throwable $e) {
    // Aman jika tabel bansos belum dibuat
}

$maxPenerimaBansos = 1;
foreach ($daftarProgramBansos as $pbItem) {
    if ($pbItem['jumlah'] > $maxPenerimaBansos) {
        $maxPenerimaBansos = $pbItem['jumlah'];
    }
}

$urlHero = $resolveMedia($set('hero_gambar'), ['uploads/portal_publik', 'uploads']);
$urlOg   = $resolveMedia($set('og_image'), ['uploads/portal_publik', 'uploads']);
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
$cssVer  = is_file($cssFile) ? (string) filemtime($cssFile) : '6';
$jsVer   = is_file($jsFile) ? (string) filemtime($jsFile) : '6';

$waBersih = preg_replace('/[^0-9]/', '', $set('kontak_whatsapp_publik'));
if ($waBersih !== '' && str_starts_with($waBersih, '0')) {
    $waBersih = '62' . substr($waBersih, 1);
}

$fbUrl = $formatTautanLuar($set('sosmed_facebook'));
$igUrl = $formatTautanLuar($set('sosmed_instagram'));
$ytUrl = $formatTautanLuar($set('sosmed_youtube'));
$ttUrl = $formatTautanLuar($set('sosmed_tiktok'));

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
        /* Pengaman Umum, Kontras Warna & Optimasi Lintas Perangkat (PC, Laptop, Tablet, Android, iOS) */
        html {
            -webkit-text-size-adjust: 100%;
            scroll-behavior: smooth;
        }
        .pb-body {
            overflow-x: hidden;
            background-color: #f8fafc;
            color: #0f172a;
            padding-left: env(safe-area-inset-left);
            padding-right: env(safe-area-inset-right);
        }
        .pb-body .pb-btn-utama,
        .pb-body a.pb-btn-utama {
            background-color: var(--pb-utama, <?= esc($warnaUtama) ?>) !important;
            border-color: var(--pb-utama, <?= esc($warnaUtama) ?>) !important;
            color: var(--pb-utama-teks, <?= esc($teksUtamaKontras) ?>) !important;
            font-weight: 700;
            text-decoration: none;
            transition: transform 0.18s ease, filter 0.18s ease, box-shadow 0.18s ease;
        }
        .pb-body .pb-btn-utama:hover,
        .pb-body a.pb-btn-utama:hover {
            filter: brightness(0.93);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.14);
            color: var(--pb-utama-teks, <?= esc($teksUtamaKontras) ?>) !important;
        }
        .pb-body .pb-btn-aksen,
        .pb-body a.pb-btn-aksen {
            background-color: var(--pb-aksen, <?= esc($warnaAksen) ?>) !important;
            border-color: var(--pb-aksen, <?= esc($warnaAksen) ?>) !important;
            color: var(--pb-aksen-teks, <?= esc($teksAksenKontras) ?>) !important;
            font-weight: 700;
            text-decoration: none;
            transition: transform 0.18s ease, filter 0.18s ease, box-shadow 0.18s ease;
        }
        .pb-body .pb-btn-aksen:hover,
        .pb-body a.pb-btn-aksen:hover {
            filter: brightness(0.94);
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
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

        /* =========================================================
           HERO BANNER FULL-BLEED DENGAN OVERLAY TEAL-SLATE & TEKS RATA KIRI
           (SERAGAM DI PC, LAPTOP, TABLET, ANDROID & iOS)
           ========================================================= */
        .pb-body .pb-hero {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, var(--pb-utama, <?= esc($warnaUtama) ?>) 0%, #0f172a 100%);
            color: #ffffff;
            min-height: 470px;
            display: flex;
            align-items: center;
            padding: 4.25rem 0 5.5rem;
        }
        .pb-body .pb-hero-bg {
            position: absolute !important;
            inset: 0 !important;
            width: 100% !important;
            height: 100% !important;
            max-height: none !important;
            object-fit: cover !important;
            object-position: center center !important;
            opacity: 1 !important;
            display: block;
            z-index: 0;
        }
        .pb-body .pb-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 1;
            display: block !important;
            background: linear-gradient(
                135deg,
                rgba(var(--pb-utama-rgb, <?= esc($warnaUtamaRgb) ?>), 0.78) 0%,
                rgba(15, 23, 42, 0.74) 100%
            );
            pointer-events: none;
        }
        .pb-body .pb-hero::after {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 1;
            background: radial-gradient(circle at 85% 18%, rgba(255, 255, 255, 0.08), transparent 52%);
            pointer-events: none;
        }
        .pb-body .pb-hero-container {
            position: relative;
            z-index: 2;
            width: 100%;
        }
        .pb-body .pb-hero-inner {
            position: relative;
            z-index: 2;
            max-width: 720px;
            margin: 0;
            text-align: left;
        }
        .pb-body .pb-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.28);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.01em;
            color: #f8fafc;
            margin-bottom: 1.05rem;
        }
        .pb-body .pb-hero-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
            flex-shrink: 0;
        }
        .pb-body .pb-hero-inner h1 {
            margin: 0 0 0.85rem;
            font-size: clamp(1.55rem, 3.6vw, 2.65rem);
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.02em;
            color: #ffffff;
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.18);
        }
        .pb-body .pb-hero-desc {
            margin: 0;
            max-width: 62ch;
            font-size: clamp(0.92rem, 1.45vw, 1.05rem);
            line-height: 1.62;
            color: rgba(255, 255, 255, 0.92);
        }
        .pb-body .pb-hero-btns {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-start;
            gap: 0.75rem;
            margin-top: 1.45rem;
        }
        .pb-body .pb-hero-btns .pb-btn {
            padding: 0.72rem 1.35rem;
            font-size: 0.9rem;
            border-radius: 10px;
        }
        .pb-body .pb-hero-btns .pb-btn-glass {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.36);
            color: #ffffff !important;
            font-weight: 700;
            text-decoration: none;
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            transition: background-color 0.18s ease, transform 0.18s ease;
        }
        .pb-body .pb-hero-btns .pb-btn-glass:hover {
            background: rgba(255, 255, 255, 0.22);
            transform: translateY(-1px);
        }
        @media (max-width: 991.98px) {
            .pb-body .pb-hero {
                min-height: 390px;
                padding: 3.15rem 0 4.35rem;
            }
        }
        @media (max-width: 575.98px) {
            .pb-body .pb-hero {
                min-height: 340px;
                padding: 2.35rem 0 3.65rem;
            }
            .pb-body .pb-hero-badge {
                font-size: 0.74rem;
                padding: 5px 12px;
                margin-bottom: 0.85rem;
            }
            .pb-body .pb-hero-inner h1 {
                font-size: clamp(1.35rem, 6.2vw, 1.75rem);
                margin-bottom: 0.65rem;
            }
            .pb-body .pb-hero-desc {
                font-size: 0.86rem;
                line-height: 1.55;
            }
            .pb-body .pb-hero-btns {
                gap: 0.55rem;
                margin-top: 1.15rem;
            }
            .pb-body .pb-hero-btns .pb-btn {
                padding: 0.6rem 0.95rem;
                font-size: 0.82rem;
            }
        }

        /* =========================================================
           MENU CEPAT SEJAJAR & RINGKAS (CEK IDENTITAS, BANSOS, SURAT)
           SELALU 1 BARIS BERDERET DI PC, TABLET, ANDROID & iOS
           ========================================================= */
        .pb-quickbar-wrap {
            position: relative;
            z-index: 10;
            margin-top: -2rem;
            padding-bottom: 0.5rem;
        }
        .pb-quickbar-grid {
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: minmax(0, 1fr);
            gap: 0.85rem;
            align-items: stretch;
        }
        .pb-quickbar-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.78rem 1rem;
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.08);
            text-decoration: none;
            color: #0f172a;
            min-width: 0;
            touch-action: manipulation;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .pb-quickbar-item:hover {
            transform: translateY(-3px);
            border-color: var(--pb-utama, <?= esc($warnaUtama) ?>);
            box-shadow: 0 16px 32px rgba(15, 23, 42, 0.12);
        }
        .pb-quickbar-ico {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: transform 0.2s ease;
        }
        .pb-quickbar-item:hover .pb-quickbar-ico {
            transform: scale(1.06);
        }
        .pb-quickbar-ico.is-id {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .pb-quickbar-ico.is-bansos {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .pb-quickbar-ico.is-surat {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .pb-quickbar-info {
            min-width: 0;
            flex: 1;
        }
        .pb-quickbar-title {
            font-size: 0.88rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pb-quickbar-sub {
            font-size: 0.74rem;
            color: #64748b;
            line-height: 1.3;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pb-quickbar-arrow {
            width: 24px;
            height: 24px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.78rem;
            flex-shrink: 0;
            transition: background-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
        }
        .pb-quickbar-item:hover .pb-quickbar-arrow {
            background: var(--pb-utama, <?= esc($warnaUtama) ?>);
            color: var(--pb-utama-teks, <?= esc($teksUtamaKontras) ?>);
            transform: translateX(2px);
        }

        /* Penyesuaian Mobile (Android & iOS < 768px): Tetap 1 Baris Sejajar, Ringkas & Mudah Diketuk */
        @media (max-width: 767.98px) {
            .pb-quickbar-wrap {
                margin-top: -1.45rem;
            }
            .pb-quickbar-grid {
                gap: 0.45rem;
            }
            .pb-quickbar-item {
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-align: center;
                padding: 0.62rem 0.35rem;
                gap: 0.38rem;
                border-radius: 12px;
            }
            .pb-quickbar-ico {
                width: 32px;
                height: 32px;
                border-radius: 9px;
            }
            .pb-quickbar-ico svg {
                width: 17px;
                height: 17px;
            }
            .pb-quickbar-info {
                width: 100%;
            }
            .pb-quickbar-title {
                font-size: 0.73rem;
                line-height: 1.2;
                white-space: normal;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
            }
            .pb-quickbar-sub,
            .pb-quickbar-arrow {
                display: none;
            }
        }

        /* =========================================================
           UCAPAN BERITA DUKA CITA (RINGKAS, TENANG & ELEGAN)
           ========================================================= */
        .pb-duka-banner-wrap {
            padding: 1rem 0 0;
        }
        .pb-duka-banner-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #334155;
            border-radius: 14px;
            padding: 0.95rem 1.15rem;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }
        .pb-duka-banner-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 6px 12px;
            margin-bottom: 0.65rem;
        }
        .pb-duka-head-left {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .pb-duka-banner-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #1e293b;
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            padding: 3px 10px;
            border-radius: 999px;
        }
        .pb-duka-subtext {
            font-size: 0.82rem;
            color: #475569;
            font-weight: 500;
        }
        .pb-duka-arab {
            font-size: 0.76rem;
            color: #64748b;
            font-style: italic;
        }
        .pb-duka-banner-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 0.55rem;
        }
        .pb-duka-item-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.55rem 0.8rem;
        }
        .pb-duka-item-info {
            min-width: 0;
        }
        .pb-duka-item-nama {
            font-weight: 700;
            font-size: 0.88rem;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pb-duka-item-alamat {
            font-size: 0.76rem;
            color: #64748b;
            margin-top: 1px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pb-duka-item-tgl {
            font-size: 0.73rem;
            font-weight: 700;
            color: #334155;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 3px 8px;
            border-radius: 7px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* =========================================================
           STATISTIK KEPENDUDUKAN 4 KOLOM (TOTAL KK, TOTAL JIWA, L, P)
           ========================================================= */
        .pb-stat-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }
        @media (max-width: 991.98px) {
            .pb-stat-grid-4 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.8rem;
            }
        }
        .pb-stat-box {
            position: relative;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 1.2rem 1.15rem;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
            display: flex;
            align-items: center;
            gap: 0.9rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .pb-stat-box:hover {
            transform: translateY(-3px);
            border-color: var(--pb-utama, <?= esc($warnaUtama) ?>);
            box-shadow: 0 14px 28px rgba(15, 23, 42, 0.08);
        }
        .pb-stat-ico {
            width: 48px;
            height: 48px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        @media (max-width: 480px) {
            .pb-stat-box {
                padding: 0.95rem 0.85rem;
                gap: 0.65rem;
            }
            .pb-stat-ico {
                width: 40px;
                height: 40px;
                border-radius: 11px;
            }
            .pb-stat-ico svg {
                width: 20px;
                height: 20px;
            }
        }
        .pb-stat-ico.c-kk {
            background: #f0fdfa;
            color: #0f766e;
            border: 1px solid #ccfbf1;
        }
        .pb-stat-ico.c-jiwa {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #dbeafe;
        }
        .pb-stat-ico.c-lk {
            background: #ecfeff;
            color: #0e7490;
            border: 1px solid #cffafe;
        }
        .pb-stat-ico.c-pr {
            background: #fdf2f8;
            color: #be185d;
            border: 1px solid #fce7f3;
        }
        .pb-stat-content {
            min-width: 0;
        }
        .pb-stat-box .pb-stat-num {
            font-size: clamp(1.35rem, 2.5vw, 1.85rem);
            font-weight: 800;
            line-height: 1.15;
            color: #0f172a;
            letter-spacing: -0.02em;
        }
        .pb-stat-box .pb-stat-lbl {
            font-size: 0.82rem;
            font-weight: 600;
            color: #64748b;
            margin-top: 0.2rem;
        }

        /* =========================================================
           PROGRAM BANSOS & JUMLAH PENERIMA (DI BAWAH KARTU STATISTIK)
           ========================================================= */
        .pb-bansos-stat-wrap {
            margin-top: 1.35rem;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 1.25rem;
            box-shadow: 0 6px 22px rgba(15, 23, 42, 0.04);
        }
        .pb-bansos-stat-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            padding-bottom: 0.9rem;
            margin-bottom: 1rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .pb-bansos-stat-title-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.55rem;
        }
        .pb-bansos-stat-title {
            margin: 0;
            font-size: 1.02rem;
            font-weight: 800;
            color: #0f172a;
        }
        .pb-bansos-total-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #b45309;
            font-size: 0.76rem;
            font-weight: 700;
        }
        .pb-bansos-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.85rem;
        }
        @media (max-width: 1099.98px) {
            .pb-bansos-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        @media (max-width: 767.98px) {
            .pb-bansos-stat-wrap {
                padding: 1rem;
            }
            .pb-bansos-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.65rem;
            }
        }
        .pb-bansos-item-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 13px;
            padding: 0.9rem 0.95rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.55rem;
            transition: transform 0.18s ease, border-color 0.18s ease, background-color 0.18s ease;
        }
        .pb-bansos-item-card:hover {
            transform: translateY(-2px);
            background: #ffffff;
            border-color: var(--pb-utama, <?= esc($warnaUtama) ?>);
        }
        .pb-bansos-prog-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .pb-bansos-prog-name {
            font-size: 0.84rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.35;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .pb-bansos-prog-kode {
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            padding: 2px 7px;
            border-radius: 6px;
            background: #e2e8f0;
            color: #334155;
            flex-shrink: 0;
        }
        .pb-bansos-prog-count-row {
            display: flex;
            align-items: baseline;
            gap: 0.35rem;
        }
        .pb-bansos-prog-num {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--pb-utama, <?= esc($warnaUtama) ?>);
            line-height: 1.1;
        }
        .pb-bansos-prog-unit {
            font-size: 0.76rem;
            font-weight: 600;
            color: #64748b;
        }
        .pb-bansos-bar-track {
            width: 100%;
            height: 5px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
        }
        .pb-bansos-bar-fill {
            height: 100%;
            border-radius: 999px;
            background: var(--pb-utama, <?= esc($warnaUtama) ?>);
        }

        /* =========================================================
           KARTU BERITA & UMKM MODERN DENGAN GAMBAR SAMPUL
           ========================================================= */
        .pb-showcase-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.35rem;
        }
        @media (max-width: 991.98px) {
            .pb-showcase-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 1rem;
            }
        }
        @media (max-width: 639.98px) {
            .pb-showcase-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }
        .pb-media-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
            transition: transform 0.24s ease, box-shadow 0.24s ease, border-color 0.24s ease;
        }
        .pb-media-card:hover {
            transform: translateY(-5px);
            border-color: rgba(15, 118, 110, 0.45);
            box-shadow: 0 20px 38px rgba(15, 23, 42, 0.11);
        }
        .pb-cover-link {
            position: relative;
            display: block;
            width: 100%;
            aspect-ratio: 16 / 10;
            background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%);
            overflow: hidden;
            text-decoration: none;
        }
        .pb-cover-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            display: block;
            transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .pb-media-card:hover .pb-cover-img {
            transform: scale(1.06);
        }
        .pb-cover-fallback {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            background: linear-gradient(135deg, #0f172a 0%, var(--pb-utama, <?= esc($warnaUtama) ?>) 100%);
            color: #ffffff;
            padding: 1rem;
            text-align: center;
        }
        .pb-cover-fallback span {
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            opacity: 0.9;
        }
        .pb-cover-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            z-index: 2;
            padding: 5px 11px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.78);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            max-width: calc(100% - 24px);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pb-cover-badge.is-umkm {
            background: var(--pb-utama, <?= esc($warnaUtama) ?>);
            color: var(--pb-utama-teks, <?= esc($teksUtamaKontras) ?>);
        }
        .pb-media-body {
            padding: 1.2rem 1.25rem 1.3rem;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        .pb-media-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 0.55rem;
        }
        .pb-media-title {
            margin: 0 0 0.55rem;
            font-size: 1.06rem;
            font-weight: 800;
            line-height: 1.38;
            color: #0f172a;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .pb-media-title a {
            color: inherit;
            text-decoration: none;
            transition: color 0.18s ease;
        }
        .pb-media-title a:hover {
            color: var(--pb-utama, <?= esc($warnaUtama) ?>);
        }
        .pb-media-excerpt {
            margin: 0 0 1.1rem;
            font-size: 0.86rem;
            line-height: 1.6;
            color: #475569;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            flex: 1;
        }
        .pb-media-foot {
            padding-top: 0.85rem;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .pb-media-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.84rem;
            font-weight: 700;
            color: var(--pb-utama, <?= esc($warnaUtama) ?>);
            text-decoration: none;
            transition: gap 0.18s ease, filter 0.18s ease;
        }
        .pb-media-link:hover {
            gap: 10px;
            filter: brightness(0.85);
        }
        .pb-umkm-owner {
            font-size: 0.76rem;
            font-weight: 600;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 52%;
        }

        /* =========================================================
           MODAL POPUP BANNER SAMBUTAN PORTAL PUBLIK
           ========================================================= */
        .pb-welcome-overlay {
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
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
<body class="pb-body" style="--pb-utama: <?= esc($warnaUtama) ?>; --pb-utama-rgb: <?= esc($warnaUtamaRgb) ?>; --pb-aksen: <?= esc($warnaAksen) ?>; --pb-utama-teks: <?= esc($teksUtamaKontras) ?>; --pb-aksen-teks: <?= esc($teksAksenKontras) ?>;">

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

<!-- Hero Banner (Latar Penuh di Balik Teks pada PC & Mobile) -->
<section class="pb-hero <?= $urlHero !== '' ? 'has-banner-img' : '' ?>">
    <?php if ($urlHero !== ''): ?>
        <img src="<?= esc($urlHero) ?>" alt="Banner <?= esc($desaLengkap) ?>" class="pb-hero-bg">
    <?php endif; ?>

    <div class="pb-container pb-hero-container">
        <div class="pb-hero-inner">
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
    </div>
</section>

<!-- Baris Menu Akses Cepat Sejajar: Cek Identitas, Cek Bansos & Cek Keaslian Surat -->
<section class="pb-quickbar-wrap" aria-label="Menu Layanan Publik">
    <div class="pb-container">
        <div class="pb-quickbar-grid">
            <?php if ($modulAktif('cek_penduduk')): ?>
                <a href="<?= site_url('cek-penduduk') ?>" class="pb-quickbar-item">
                    <div class="pb-quickbar-ico is-id" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                            <circle cx="8" cy="12" r="2.2"></circle>
                            <path d="M14 10h4"></path>
                            <path d="M14 14h4"></path>
                        </svg>
                    </div>
                    <div class="pb-quickbar-info">
                        <div class="pb-quickbar-title">Cek Identitas</div>
                        <div class="pb-quickbar-sub">Periksa status data penduduk via NIK</div>
                    </div>
                    <span class="pb-quickbar-arrow" aria-hidden="true">→</span>
                </a>
            <?php endif; ?>

            <?php if ($modulAktif('cek_bansos')): ?>
                <a href="<?= site_url('cek-bansos') ?>" class="pb-quickbar-item">
                    <div class="pb-quickbar-ico is-bansos" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                        </svg>
                    </div>
                    <div class="pb-quickbar-info">
                        <div class="pb-quickbar-title">Cek Bansos</div>
                        <div class="pb-quickbar-sub">Cek penerima bantuan sosial warga</div>
                    </div>
                    <span class="pb-quickbar-arrow" aria-hidden="true">→</span>
                </a>
            <?php endif; ?>

            <?php if ($modulAktif('verifikasi_surat')): ?>
                <a href="<?= site_url('verifikasi-surat') ?>" class="pb-quickbar-item">
                    <div class="pb-quickbar-ico is-surat" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <polyline points="9 12 11 14 15 10"></polyline>
                        </svg>
                    </div>
                    <div class="pb-quickbar-info">
                        <div class="pb-quickbar-title">Cek Keaslian Surat</div>
                        <div class="pb-quickbar-sub">Validasi QR / kode surat resmi</div>
                    </div>
                    <span class="pb-quickbar-arrow" aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Ucapan Berita Duka Cita Warga (Tampilan Simpel & Ringkas) -->
<?php if (! empty($daftarDuka7Hari)): ?>
    <section class="pb-duka-banner-wrap" aria-label="Ucapan Berita Duka Cita">
        <div class="pb-container">
            <div class="pb-duka-banner-card">
                <div class="pb-duka-banner-head">
                    <div class="pb-duka-head-left">
                        <span class="pb-duka-banner-badge">🕊️ Berita Duka Cita</span>
                        <span class="pb-duka-subtext">Turut berdukacita atas berpulangnya warga <?= esc($desaLengkap) ?>:</span>
                    </div>
                    <span class="pb-duka-arab">Innalillahi wa inna ilaihi raji'un</span>
                </div>

                <div class="pb-duka-banner-list">
                    <?php foreach ($daftarDuka7Hari as $duka): ?>
                        <div class="pb-duka-item-box">
                            <div class="pb-duka-item-info">
                                <div class="pb-duka-item-nama"><?= esc($duka['nama']) ?></div>
                                <div class="pb-duka-item-alamat"><?= esc($duka['alamat']) ?></div>
                            </div>
                            <span class="pb-duka-item-tgl"><?= esc($duka['tanggal']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Statistik Kependudukan & Program Bansos -->
<?php if ($modulAktif('statistik', true) && ! empty($statistik)): ?>
    <section class="pb-sec">
        <div class="pb-container">
            <div class="pb-sec-head">
                <div>
                    <h2 class="pb-sec-title">Data Kependudukan <?= esc($desaLengkap) ?></h2>
                    <p class="pb-sec-sub">Rekapitulasi jumlah Kepala Keluarga, penduduk aktif, dan program bantuan sosial.</p>
                </div>
                <a href="<?= site_url('statistik') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Detail Statistik →</a>
            </div>

            <div class="pb-stat-grid-4">
                <div class="pb-stat-box">
                    <div class="pb-stat-ico c-kk" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                    </div>
                    <div class="pb-stat-content">
                        <div class="pb-stat-num" data-target="<?= (int) ($statistik['total_kk'] ?? 0) ?>">
                            <?= number_format((int) ($statistik['total_kk'] ?? 0), 0, ',', '.') ?>
                        </div>
                        <div class="pb-stat-lbl">Total KK</div>
                    </div>
                </div>

                <div class="pb-stat-box">
                    <div class="pb-stat-ico c-jiwa" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                    <div class="pb-stat-content">
                        <div class="pb-stat-num" data-target="<?= (int) ($statistik['total_penduduk'] ?? 0) ?>">
                            <?= number_format((int) ($statistik['total_penduduk'] ?? 0), 0, ',', '.') ?>
                        </div>
                        <div class="pb-stat-lbl">Total Jiwa</div>
                    </div>
                </div>

                <div class="pb-stat-box">
                    <div class="pb-stat-ico c-lk" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="10" cy="14" r="5"></circle>
                            <line x1="19" y1="5" x2="13.6" y2="10.4"></line>
                            <polyline points="15 5 19 5 19 9"></polyline>
                        </svg>
                    </div>
                    <div class="pb-stat-content">
                        <div class="pb-stat-num" data-target="<?= (int) ($statistik['laki_laki'] ?? 0) ?>">
                            <?= number_format((int) ($statistik['laki_laki'] ?? 0), 0, ',', '.') ?>
                        </div>
                        <div class="pb-stat-lbl">Laki-Laki</div>
                    </div>
                </div>

                <div class="pb-stat-box">
                    <div class="pb-stat-ico c-pr" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="9" r="5"></circle>
                            <line x1="12" y1="14" x2="12" y2="21"></line>
                            <line x1="9" y1="18" x2="15" y2="18"></line>
                        </svg>
                    </div>
                    <div class="pb-stat-content">
                        <div class="pb-stat-num" data-target="<?= (int) ($statistik['perempuan'] ?? 0) ?>">
                            <?= number_format((int) ($statistik['perempuan'] ?? 0), 0, ',', '.') ?>
                        </div>
                        <div class="pb-stat-lbl">Perempuan</div>
                    </div>
                </div>
            </div>

            <!-- Program Bansos & Jumlah Penerima Setiap Program -->
            <?php if (! empty($daftarProgramBansos)): ?>
                <div class="pb-bansos-stat-wrap">
                    <div class="pb-bansos-stat-head">
                        <div class="pb-bansos-stat-title-group">
                            <h3 class="pb-bansos-stat-title">Program Bantuan Sosial (Bansos)</h3>
                            <span class="pb-bansos-total-pill">
                                Total <?= number_format($totalPenerimaBansos, 0, ',', '.') ?> Penerima
                            </span>
                        </div>
                        <?php if ($modulAktif('cek_bansos')): ?>
                            <a href="<?= site_url('cek-bansos') ?>" class="pb-media-link" style="font-size:0.82rem;">
                                <span>Cek Penerima Bansos</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="pb-bansos-grid">
                        <?php foreach ($daftarProgramBansos as $pbItem): ?>
                            <?php
                            $persenBar = $maxPenerimaBansos > 0
                                ? max(8, min(100, (int) round(($pbItem['jumlah'] / $maxPenerimaBansos) * 100)))
                                : 0;
                            if ($pbItem['jumlah'] === 0) {
                                $persenBar = 0;
                            }
                            ?>
                            <div class="pb-bansos-item-card">
                                <div class="pb-bansos-prog-top">
                                    <div class="pb-bansos-prog-name" title="<?= esc($pbItem['nama']) ?>">
                                        <?= esc($pbItem['nama']) ?>
                                    </div>
                                    <?php if ($pbItem['kode'] !== ''): ?>
                                        <span class="pb-bansos-prog-kode"><?= esc($pbItem['kode']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <div class="pb-bansos-prog-count-row">
                                        <span class="pb-bansos-prog-num"><?= number_format($pbItem['jumlah'], 0, ',', '.') ?></span>
                                        <span class="pb-bansos-prog-unit">Penerima</span>
                                    </div>
                                    <div class="pb-bansos-bar-track" style="margin-top:6px;">
                                        <div class="pb-bansos-bar-fill" style="width: <?= $persenBar ?>%;"></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<!-- Ringkasan Berita & Pengumuman Terbaru (Dengan Gambar Sampul) -->
<?php if ($modulAktif('berita', true) && ! empty($beritaBeranda)): ?>
    <section class="pb-sec pb-sec-alt">
        <div class="pb-container">
            <div class="pb-sec-head">
                <div>
                    <h2 class="pb-sec-title">Berita &amp; Pengumuman Terbaru</h2>
                    <p class="pb-sec-sub">Informasi kegiatan pemerintahan, pembangunan, dan kabar terkini <?= esc($desaLengkap) ?>.</p>
                </div>
                <a href="<?= site_url('berita') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Semua Berita →</a>
            </div>

            <div class="pb-showcase-grid">
                <?php foreach ($beritaBeranda as $br): ?>
                    <?php
                    $urlBrImg = trim((string) ($br['url_sampul'] ?? ''));
                    if ($urlBrImg === '') {
                        $rawBrImg = (string) ($br['gambar_utama'] ?? $br['gambar_sampul'] ?? $br['sampul'] ?? $br['cover'] ?? $br['gambar'] ?? $br['thumbnail'] ?? $br['foto'] ?? $br['image'] ?? '');
                        $urlBrImg = $resolveMedia($rawBrImg, ['uploads/berita', 'uploads/berita/sampul', 'uploads']);
                    }
                    $slugBr = trim((string) ($br['slug'] ?? ''));
                    $linkBr = $slugBr !== ''
                        ? site_url('berita/' . $slugBr)
                        : (! empty($br['id']) ? site_url('berita/' . (int) $br['id']) : site_url('berita'));
                    $katBr  = trim((string) ($br['kategori'] ?? 'Berita ' . $sebutanDesa));
                    ?>
                    <article class="pb-media-card">
                        <a href="<?= esc($linkBr) ?>" class="pb-cover-link">
                            <span class="pb-cover-badge"><?= esc($katBr) ?></span>
                            <?php if ($urlBrImg !== ''): ?>
                                <img
                                    src="<?= esc($urlBrImg) ?>"
                                    alt="Sampul <?= esc((string) ($br['judul'] ?? 'Berita')) ?>"
                                    class="pb-cover-img"
                                    loading="lazy"
                                    onerror="this.style.display='none';if(this.nextElementSibling)this.nextElementSibling.style.display='flex';"
                                >
                                <div class="pb-cover-fallback" style="display:none;">
                                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"></path>
                                        <path d="M18 14h-8"></path>
                                        <path d="M15 18h-5"></path>
                                        <path d="M10 6h8v4h-8V6Z"></path>
                                    </svg>
                                    <span><?= esc($desaLengkap) ?></span>
                                </div>
                            <?php else: ?>
                                <div class="pb-cover-fallback">
                                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"></path>
                                        <path d="M18 14h-8"></path>
                                        <path d="M15 18h-5"></path>
                                        <path d="M10 6h8v4h-8V6Z"></path>
                                    </svg>
                                    <span><?= esc($desaLengkap) ?></span>
                                </div>
                            <?php endif; ?>
                        </a>

                        <div class="pb-media-body">
                            <div class="pb-media-meta">
                                <span>📅 <?= esc($fmtTanggal((string) ($br['tanggal_publikasi'] ?? $br['tanggal_terbit'] ?? $br['created_at'] ?? $br['tanggal'] ?? ''))) ?></span>
                                <?php if (! empty($br['penulis'])): ?>
                                    <span>&bull; <?= esc((string) $br['penulis']) ?></span>
                                <?php endif; ?>
                            </div>
                            <h3 class="pb-media-title">
                                <a href="<?= esc($linkBr) ?>"><?= esc((string) ($br['judul'] ?? 'Berita')) ?></a>
                            </h3>
                            <p class="pb-media-excerpt">
                                <?= esc($potongTeks((string) ($br['ringkasan'] ?? $br['konten_html'] ?? $br['isi'] ?? $br['konten'] ?? ''), 135)) ?>
                            </p>
                            <div class="pb-media-foot">
                                <a href="<?= esc($linkBr) ?>" class="pb-media-link">
                                    <span>Baca Selengkapnya</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Katalog UMKM & Potensi Lokal (Dengan Gambar Sampul) -->
<?php if ($modulAktif('umkm', true) && ! empty($umkmBeranda)): ?>
    <section class="pb-sec">
        <div class="pb-container">
            <div class="pb-sec-head">
                <div>
                    <h2 class="pb-sec-title">UMKM &amp; Potensi <?= esc($sebutanDesa) ?></h2>
                    <p class="pb-sec-sub">Produk unggulan dan usaha mikro kreatif masyarakat <?= esc($desaLengkap) ?>.</p>
                </div>
                <a href="<?= site_url('umkm') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Semua UMKM →</a>
            </div>

            <div class="pb-showcase-grid">
                <?php foreach ($umkmBeranda as $u): ?>
                    <?php
                    $rawUmkmImg = (string) ($u['gambar_sampul'] ?? $u['sampul'] ?? $u['foto_usaha'] ?? $u['foto_produk'] ?? $u['foto'] ?? $u['gambar'] ?? $u['thumbnail'] ?? $u['image'] ?? '');
                    $urlUmkmImg = $resolveMedia($rawUmkmImg, ['uploads/umkm', 'uploads/umkm/sampul', 'uploads']);
                    $slugUmkm   = trim((string) ($u['slug'] ?? ''));
                    $linkUmkm   = $slugUmkm !== ''
                        ? site_url('umkm/' . $slugUmkm)
                        : (! empty($u['id']) ? site_url('umkm/' . (int) $u['id']) : site_url('umkm'));
                    $katUmkm    = trim((string) ($u['kategori_usaha'] ?? $u['kategori'] ?? 'UMKM Lokal'));
                    $pemilik    = trim((string) ($u['nama_pemilik'] ?? $u['pemilik'] ?? ''));
                    ?>
                    <article class="pb-media-card">
                        <a href="<?= esc($linkUmkm) ?>" class="pb-cover-link">
                            <span class="pb-cover-badge is-umkm"><?= esc($katUmkm) ?></span>
                            <?php if ($urlUmkmImg !== ''): ?>
                                <img
                                    src="<?= esc($urlUmkmImg) ?>"
                                    alt="Sampul <?= esc((string) ($u['nama_usaha'] ?? $u['judul'] ?? 'UMKM')) ?>"
                                    class="pb-cover-img"
                                    loading="lazy"
                                    onerror="this.style.display='none';if(this.nextElementSibling)this.nextElementSibling.style.display='flex';"
                                >
                                <div class="pb-cover-fallback" style="display:none;">
                                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M3 9l2-5h14l2 5"></path>
                                        <path d="M3 9h18v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9z"></path>
                                        <path d="M9 21V13h6v8"></path>
                                    </svg>
                                    <span>Produk <?= esc($desaLengkap) ?></span>
                                </div>
                            <?php else: ?>
                                <div class="pb-cover-fallback">
                                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M3 9l2-5h14l2 5"></path>
                                        <path d="M3 9h18v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9z"></path>
                                        <path d="M9 21V13h6v8"></path>
                                    </svg>
                                    <span>Produk <?= esc($desaLengkap) ?></span>
                                </div>
                            <?php endif; ?>
                        </a>

                        <div class="pb-media-body">
                            <?php if (! empty($u['alamat_usaha']) || ! empty($u['dusun'])): ?>
                                <div class="pb-media-meta">
                                    <span>📍 <?= esc((string) ($u['alamat_usaha'] ?? $u['dusun'])) ?></span>
                                </div>
                            <?php endif; ?>
                            <h3 class="pb-media-title">
                                <a href="<?= esc($linkUmkm) ?>"><?= esc((string) ($u['nama_usaha'] ?? $u['judul'] ?? 'Produk UMKM')) ?></a>
                            </h3>
                            <p class="pb-media-excerpt">
                                <?= esc($potongTeks((string) ($u['deskripsi'] ?? $u['keterangan'] ?? ''), 130)) ?>
                            </p>
                            <div class="pb-media-foot">
                                <a href="<?= esc($linkUmkm) ?>" class="pb-media-link">
                                    <span>Lihat Profil Usaha</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                                <?php if ($pemilik !== ''): ?>
                                    <span class="pb-umkm-owner" title="<?= esc($pemilik) ?>">👤 <?= esc($pemilik) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Dokumen PPID Terbaru -->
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
</body>
</html>
