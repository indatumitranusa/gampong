<?php

namespace App\Controllers;

use App\Controllers\Admin\PengaturanPublikController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Psr\Log\LoggerInterface;

class Home extends BaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        helper(['url', 'text']);
        if (is_file(APPPATH . 'Helpers/portal_publik_helper.php')) {
            helper('portal_publik');
        }
    }

    public function index()
    {
        if (function_exists('pengaturan_desa') && (int) pengaturan_desa('mode_pemeliharaan', 0) === 1) {
            return redirect()->to('/pemeliharaan');
        }

        $db = Database::connect();

        if (class_exists(PengaturanPublikController::class)) {
            PengaturanPublikController::pastikanTabelPortalPublik($db);
        }

        $identitasDesa = function_exists('ambil_identitas_pengaturan_desa')
            ? ambil_identitas_pengaturan_desa()
            : [];

        $pengaturan = function_exists('semua_pengaturan_publik')
            ? semua_pengaturan_publik()
            : [];

        $sebutanDesa = trim((string) ($pengaturan['sebutan_desa'] ?? ($identitasDesa['sebutan_desa'] ?? 'Gampong'))) ?: 'Gampong';
        $namaDesa    = trim((string) ($pengaturan['nama_desa'] ?? ($identitasDesa['nama_desa'] ?? '')));

        $pengaturan['sebutan_desa'] = $sebutanDesa;
        $pengaturan['nama_desa']    = $namaDesa;

        $logoDesaUrl    = (string) ($pengaturan['logo_desa_url'] ?? $identitasDesa['resolved_logo_url'] ?? '');
        $faviconDesaUrl = (string) ($pengaturan['favicon_desa_url'] ?? $identitasDesa['resolved_favicon_url'] ?? $logoDesaUrl);

        $petaData = function_exists('konversi_url_google_maps')
            ? konversi_url_google_maps(
                (string) ($pengaturan['peta_embed_url'] ?? ''),
                (string) ($pengaturan['peta_koordinat'] ?? '')
            )
            : ['embed_url' => '', 'share_url' => '', 'koordinat' => '', 'status' => 'empty', 'pesan' => ''];

        $modePemeliharaan = ($pengaturan['portal_aktif'] ?? '1') !== '1';
        $menuData         = function_exists('menu_publik_terstruktur')
            ? menu_publik_terstruktur($sebutanDesa)
            : ['induk' => [], 'submenu_map' => [], 'status_modul' => []];

        $jumlahDusun = $db->tableExists('dusun')
            ? (int) $db->table('dusun')->countAllResults()
            : 0;

        $jumlahPenduduk = 0;
        $jumlahKeluarga = 0;
        $lakiLaki       = 0;
        $perempuan      = 0;

        if ($db->tableExists('penduduk')) {
            $kolomPenduduk = $db->getFieldNames('penduduk');
            $punyaStatus   = in_array('status_dasar', $kolomPenduduk, true);
            $punyaNomorKK  = in_array('nomor_kk', $kolomPenduduk, true);
            $kolomJK       = in_array('jenis_kelamin', $kolomPenduduk, true)
                ? 'jenis_kelamin'
                : (in_array('jk', $kolomPenduduk, true) ? 'jk' : '');

            $builderTotal = $db->table('penduduk');
            if ($punyaStatus) {
                $builderTotal->where('status_dasar', 'HIDUP');
            }
            $jumlahPenduduk = (int) $builderTotal->countAllResults();

            if ($punyaNomorKK) {
                $builderKK = $db->table('penduduk')
                    ->select('COUNT(DISTINCT nomor_kk) as total_kk')
                    ->where('nomor_kk !=', '')
                    ->where('nomor_kk IS NOT NULL', null, false);
                if ($punyaStatus) {
                    $builderKK->where('status_dasar', 'HIDUP');
                }
                $rowKK          = $builderKK->get()->getRowArray();
                $jumlahKeluarga = (int) ($rowKK['total_kk'] ?? 0);
            } elseif ($db->tableExists('kartu_keluarga')) {
                $jumlahKeluarga = (int) $db->table('kartu_keluarga')->countAllResults();
            }

            if ($kolomJK !== '') {
                $builderJK = $db->table('penduduk')
                    ->select($kolomJK . ' as jk, COUNT(*) as jml');
                if ($punyaStatus) {
                    $builderJK->where('status_dasar', 'HIDUP');
                }
                $rowsJK = $builderJK->groupBy($kolomJK)->get()->getResultArray();
                foreach ($rowsJK as $r) {
                    $jk  = strtoupper(trim((string) ($r['jk'] ?? '')));
                    $jml = (int) ($r['jml'] ?? 0);
                    if (in_array($jk, ['L', 'LAKI-LAKI', 'LAKI LAKI'], true)) {
                        $lakiLaki += $jml;
                    } elseif (in_array($jk, ['P', 'PEREMPUAN'], true)) {
                        $perempuan += $jml;
                    }
                }
            }
        }

        $statistik = [
            'total_dusun'    => $jumlahDusun,
            'total_penduduk' => $jumlahPenduduk,
            'total_kk'       => $jumlahKeluarga,
            'laki_laki'      => $lakiLaki,
            'perempuan'      => $perempuan,
        ];

        $limitBerita = max(2, min(12, (int) ($pengaturan['jumlah_berita_beranda'] ?? 6)));
        $limitUmkm   = max(2, min(12, (int) ($pengaturan['jumlah_umkm_beranda'] ?? 4)));
        $limitPpid   = max(3, min(15, (int) ($pengaturan['jumlah_ppid_beranda'] ?? 5)));
        $limitEvent  = max(1, min(12, (int) ($pengaturan['jumlah_event_beranda'] ?? 6)));

        $eventList = ($pengaturan['event_banner_aktif'] ?? '1') === '1' && function_exists('ambil_event_publik_aktif')
            ? ambil_event_publik_aktif($limitEvent, true)
            : [];

        $beritaList = $this->ambilBeritaTerbaru($db, $limitBerita);
        $ppidList   = $this->ambilPpidTerbaru($db, $limitPpid);
        $umkmList   = $this->ambilUmkmTerbaru($db, $limitUmkm);

        $metadataSistem = function_exists('metadata_pembuatan_desa')
            ? metadata_pembuatan_desa($pengaturan)
            : trim($sebutanDesa . ' ' . $namaDesa) . ' , ' . date('Y');

        return view('publik/beranda', [
            'jumlah_dusun'     => $jumlahDusun,
            'jumlah_penduduk'  => $jumlahPenduduk,
            'jumlah_keluarga'  => $jumlahKeluarga,
            'pengaturan'       => $pengaturan,
            'identitasDesa'    => $identitasDesa,
            'logoDesaUrl'      => $logoDesaUrl,
            'faviconDesaUrl'   => $faviconDesaUrl,
            'petaData'         => $petaData,
            'sebutanDesa'      => $sebutanDesa,
            'namaDesa'         => $namaDesa,
            'modePemeliharaan' => $modePemeliharaan,
            'menuData'         => $menuData,
            'eventList'        => $eventList,
            'statistik'        => $statistik,
            'beritaList'       => $beritaList,
            'ppidList'         => $ppidList,
            'umkmList'         => $umkmList,
            'metadataSistem'   => $metadataSistem,
        ]);
    }

    private function ambilBeritaTerbaru($db, int $limit): array
    {
        try {
            if (! $db->tableExists('berita')) {
                return [];
            }

            $kolom   = $db->getFieldNames('berita');
            $builder = $db->table('berita');

            if (in_array('status', $kolom, true)) {
                $builder->whereIn('status', ['publish', 'published', 'terbit', 'aktif', '1', 1]);
            }

            $orderCol = in_array('created_at', $kolom, true) ? 'created_at' : 'id';
            $hasil    = $builder->orderBy($orderCol, 'DESC')->limit($limit)->get()->getResultArray();

            foreach ($hasil as &$row) {
                $urlSampul         = $this->resolveUrlSampulBerita($row);
                $row['url_sampul'] = $urlSampul;

                if (empty($row['gambar_sampul']) && $urlSampul !== '') {
                    $row['gambar_sampul'] = $urlSampul;
                }

                if (empty($row['tanggal_publikasi'])) {
                    $row['tanggal_publikasi'] = $row['tanggal_terbit'] ?? ($row['created_at'] ?? null);
                }
            }
            unset($row);

            return $hasil;
        } catch (\Throwable $e) {
            log_message('error', 'Home::ambilBeritaTerbaru error: ' . $e->getMessage());
            return [];
        }
    }

    private function resolveUrlSampulBerita(array $row): string
    {
        $kandidat = [
            $row['gambar_utama'] ?? '',
            $row['gambar_sampul'] ?? '',
            $row['sampul'] ?? '',
            $row['cover'] ?? '',
            $row['gambar'] ?? '',
            $row['thumbnail'] ?? '',
            $row['foto'] ?? '',
            $row['image'] ?? '',
        ];

        foreach ($kandidat as $nilai) {
            $raw = trim((string) $nilai);
            if ($raw === '') {
                continue;
            }

            if (preg_match('#^(https?://|data:image/)#i', $raw)) {
                return $raw;
            }

            $rel = ltrim(str_replace('\\', '/', $raw), '/');
            if (str_starts_with($rel, 'public/')) {
                $rel = substr($rel, 7);
            }

            if (defined('FCPATH') && is_file(FCPATH . $rel)) {
                $ver = (string) @filemtime(FCPATH . $rel);
                return base_url($rel) . ($ver !== '' ? '?v=' . $ver : '');
            }

            $namaFile = basename($rel);
            if ($namaFile !== '' && $namaFile !== '.' && $namaFile !== '..') {
                $pathStandar = 'uploads/berita/' . $namaFile;
                if (defined('FCPATH') && is_file(FCPATH . $pathStandar)) {
                    $ver = (string) @filemtime(FCPATH . $pathStandar);
                    return base_url($pathStandar) . ($ver !== '' ? '?v=' . $ver : '');
                }

                return str_contains($rel, '/') ? base_url($rel) : base_url($pathStandar);
            }
        }

        // Cadangan: ambil gambar pertama dari konten_html apabila gambar_utama belum diisi
        $konten = (string) ($row['konten_html'] ?? $row['isi'] ?? $row['konten'] ?? '');
        if ($konten !== '' && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $konten, $cocok)) {
            $src = trim($cocok[1]);
            if (preg_match('#^(https?://|data:image/)#i', $src)) {
                return $src;
            }
            $relKonten = ltrim(str_replace('\\', '/', $src), '/');
            if ($relKonten !== '') {
                return base_url($relKonten);
            }
        }

        return '';
    }

    private function ambilPpidTerbaru($db, int $limit): array
    {
        try {
            $namaTabel = $db->tableExists('dokumen_ppid')
                ? 'dokumen_ppid'
                : ($db->tableExists('ppid') ? 'ppid' : '');

            if ($namaTabel === '') {
                return [];
            }

            $kolom   = $db->getFieldNames($namaTabel);
            $builder = $db->table($namaTabel);

            if (in_array('status', $kolom, true)) {
                $builder->whereNotIn('status', ['diganti', 'dihapus', 'arsip_nonaktif', 'nonaktif']);
            }
            if (in_array('status_aturan', $kolom, true)) {
                $builder->where('status_aturan !=', 'aturan di ganti dengan aturan baru');
            }

            $orderCol = in_array('created_at', $kolom, true) ? 'created_at' : 'id';

            return $builder->orderBy($orderCol, 'DESC')->limit($limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Home::ambilPpidTerbaru error: ' . $e->getMessage());
            return [];
        }
    }

    private function ambilUmkmTerbaru($db, int $limit): array
    {
        try {
            if (! $db->tableExists('umkm')) {
                return [];
            }

            $kolom   = $db->getFieldNames('umkm');
            $builder = $db->table('umkm');

            if (in_array('aktif', $kolom, true)) {
                $builder->where('aktif', 1);
            } elseif (in_array('status', $kolom, true)) {
                $builder->whereIn('status', ['aktif', 'Aktif', 'disetujui', '1', 1]);
            }

            $orderCol = in_array('created_at', $kolom, true) ? 'created_at' : 'id';

            return $builder->orderBy($orderCol, 'DESC')->limit($limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Home::ambilUmkmTerbaru error: ' . $e->getMessage());
            return [];
        }
    }
}
