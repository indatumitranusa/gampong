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

/* Normalisasi daftar banner popup */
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

/* Sinkronisasi ucapan berita duka cita warga meninggal (7 hari terakhir) dari mutasi penduduk */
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

$cssFile = FCPATH . 'assets/css/publik.css';
$jsFile  = FCPATH . 'assets/js/publik.js';
$cssVer  = is_file($cssFile) ? (string) filemtime($cssFile) : '1';
$jsVer   = is_file($jsFile) ? (string) filemtime($jsFile) : '1';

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

    <link rel="stylesheet" href="<?= base_url('assets/css/publik.css?v=' . $cssVer) ?>">
</head>
<body class="pb-body" data-utama="<?= esc($warnaUtama) ?>" data-utama-rgb="<?= esc($warnaUtamaRgb) ?>" data-aksen="<?= esc($warnaAksen) ?>" data-utama-teks="<?= esc($teksUtamaKontras) ?>" data-aksen-teks="<?= esc($teksAksenKontras) ?>">

<?php if ($modePemeliharaan): ?>
    <main class="pb-maintenance">
        <div class="pb-maintenance-box">
            <?php if ($logoDesaUrl !== ''): ?>
                <img src="<?= esc($logoDesaUrl) ?>" alt="Logo <?= esc($desaLengkap) ?>" class="pb-maintenance-logo">
            <?php else: ?>
                <div class="pb-maintenance-icon">🛠️</div>
            <?php endif; ?>
            <h1 class="pb-maintenance-title">Portal <?= esc($desaLengkap) ?> Sedang Dalam Pemeliharaan</h1>
            <p class="pb-maintenance-desc"><?= esc($set('pesan_pemeliharaan_publik')) ?></p>
            <a href="<?= site_url('admin/login') ?>" class="pb-btn pb-btn-utama">Login Perangkat <?= esc($sebutanDesa) ?></a>
        </div>
    </main>
    <script src="<?= base_url('assets/js/publik.js?v=' . $jsVer) ?>" defer></script>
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
                    <a href="<?= esc($href) ?>" class="pb-nav-link"<?= $target ?>>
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

        <!-- Tombol Menu Seluler -->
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
        <div class="pb-drawer-brand">
            <?php if ($logoDesaUrl !== ''): ?>
                <img src="<?= esc($logoDesaUrl) ?>" alt="Logo <?= esc($desaLengkap) ?>" class="pb-drawer-logo">
            <?php endif; ?>
            <span class="pb-drawer-title"><?= esc($desaLengkap) ?></span>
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
                        <button type="button" class="pb-mob-link pb-mob-link-btn">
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

<main class="pb-main">
    <!-- Hero Banner -->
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

    <!-- Baris Menu Akses Cepat Sejajar -->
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

    <!-- Ucapan Berita Duka Cita Warga -->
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
                                <h3 class="pb-bansos-stat-title">Program Bantuan Sosial</h3>
                                <span class="pb-bansos-total-pill">
                                    Total <?= number_format($totalPenerimaBansos, 0, ',', '.') ?> Penerima
                                </span>
                            </div>
                            <?php if ($modulAktif('cek_bansos')): ?>
                                <a href="<?= site_url('cek-bansos') ?>" class="pb-media-link">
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
                                        <div class="pb-bansos-bar-track">
                                            <div class="pb-bansos-bar-fill" data-progress="<?= $persenBar ?>"></div>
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

    <!-- Ringkasan Berita & Pengumuman Terbaru -->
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
                                        data-has-fallback="1"
                                    >
                                    <div class="pb-cover-fallback pb-hidden">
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

    <!-- Katalog UMKM & Potensi Lokal -->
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
                                        data-has-fallback="1"
                                    >
                                    <div class="pb-cover-fallback pb-hidden">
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
                        <h2 class="pb-sec-title">Informasi Publik PPID</h2>
                        <p class="pb-sec-sub">Dokumen transparansi anggaran, peraturan, dan informasi publik terbaru.</p>
                    </div>
                    <a href="<?= site_url('ppid') ?>" class="pb-btn pb-btn-sm pb-btn-outline">Direktori PPID →</a>
                </div>

                <div class="pb-ppid-list">
                    <?php foreach ($ppidBeranda as $doc): ?>
                        <div class="pb-ppid-row">
                            <div class="pb-ppid-info">
                                <div class="pb-ppid-title">
                                    <?= esc((string) ($doc['judul'] ?? $doc['nama_dokumen'] ?? 'Dokumen PPID')) ?>
                                </div>
                                <div class="pb-ppid-meta">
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
                    <h3 class="pb-footer-title"><?= esc($desaLengkap) ?></h3>
                </div>
                <p class="pb-footer-desc">
                    <?= esc($set('footer_deskripsi')) ?>
                </p>
                <?php if (trim($set('kontak_alamat_publik')) !== ''): ?>
                    <div class="pb-footer-address">📍 <?= esc($set('kontak_alamat_publik')) ?></div>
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
                        <a href="https://wa.me/<?= esc($waBersih) ?>" target="_blank" rel="noopener" class="pb-footer-wa">
                            💬 WhatsApp: <?= esc($set('kontak_whatsapp_publik')) ?>
                        </a>
                    <?php endif; ?>
                    <?php if (trim($set('kontak_email_publik')) !== ''): ?>
                        <a href="mailto:<?= esc($set('kontak_email_publik')) ?>">
                            ✉️ Email: <?= esc($set('kontak_email_publik')) ?>
                        </a>
                    <?php endif; ?>
                    <?php if (trim($set('jam_pelayanan_publik')) !== ''): ?>
                        <span class="pb-footer-hours">🕒 <?= esc($set('jam_pelayanan_publik')) ?></span>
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
                                <span class="pb-map-coord">(<?= esc($petaKoordinat) ?>)</span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                <?php elseif ($petaShareFinal !== ''): ?>
                    <p class="pb-map-note">Lihat lokasi kantor <?= esc($desaLengkap) ?> langsung melalui Google Maps:</p>
                    <a href="<?= esc($petaShareFinal) ?>" target="_blank" rel="noopener" class="pb-map-external">🗺️ Buka Lokasi di Google Maps</a>
                <?php else: ?>
                    <p class="pb-map-note is-muted">Peta lokasi kantor belum disematkan pada pengaturan publik.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="pb-footer-bottom">
            <span>&copy; <?= esc($metadataFooter()) ?>. Hak Cipta Dilindungi.</span>
            <span>Sistem Informasi &amp; Portal Publik <?= esc($desaLengkap) ?></span>
        </div>
    </div>
</footer>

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
                                <a href="<?= esc($pop['url_tujuan']) ?>"<?= $pop['buka_tab_baru'] ? ' target="_blank" rel="noopener"' : '' ?> class="pb-welcome-img-link">
                                    <img src="<?= esc($pop['gambar_url']) ?>" alt="<?= esc($pop['judul']) ?>">
                                </a>
                            <?php else: ?>
                                <img src="<?= esc($pop['gambar_url']) ?>" alt="<?= esc($pop['judul']) ?>">
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="pb-welcome-poster-fallback">
                            <div class="pb-welcome-poster-kicker">
                                <?= $pop['jenis'] === 'banner' ? 'Pengumuman Penting' : 'Agenda & Event ' . esc($desaLengkap) ?>
                            </div>
                            <h3 class="pb-welcome-poster-title">
                                <?= esc($pop['judul']) ?>
                            </h3>
                            <?php if ($pop['ringkasan'] !== ''): ?>
                                <p class="pb-welcome-poster-desc">
                                    <?= esc($pop['ringkasan']) ?>
                                </p>
                            <?php endif; ?>
                            <?php if ($pop['tanggal_mulai'] !== '' || $pop['lokasi'] !== ''): ?>
                                <div class="pb-welcome-poster-meta">
                                    <?= $pop['tanggal_mulai'] !== '' ? '📅 ' . esc($fmtTanggal($pop['tanggal_mulai'])) : '' ?>
                                    <?= ($pop['tanggal_mulai'] !== '' && $pop['lokasi'] !== '') ? ' &bull; ' : '' ?>
                                    <?= $pop['lokasi'] !== '' ? '📍 ' . esc($pop['lokasi']) : '' ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($pop['url_tujuan'] !== '' || $pop['ringkasan'] !== ''): ?>
                        <div class="pb-welcome-caption">
                            <div class="pb-welcome-caption-info">
                                <div class="pb-welcome-caption-title"><?= esc($pop['judul']) ?></div>
                                <?php if ($pop['ringkasan'] !== ''): ?>
                                    <div class="pb-welcome-caption-desc"><?= esc($potongTeks($pop['ringkasan'], 140)) ?></div>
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
                    <div class="pb-welcome-nav-btns">
                        <button type="button" class="pb-btn pb-btn-sm pb-btn-outline" id="pbWelcomePrev">‹ Sebelumnya</button>
                        <button type="button" class="pb-btn pb-btn-sm pb-btn-outline" id="pbWelcomeNext">Berikutnya ›</button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<script src="<?= base_url('assets/js/publik.js?v=' . $jsVer) ?>" defer></script>
</body>
</html>
