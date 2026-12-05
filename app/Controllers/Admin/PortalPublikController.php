<?php

namespace App\Controllers;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class PortalPublikController extends BaseController
{
    protected BaseConnection $db;

    public function __construct()
    {
        helper(['url', 'text', 'portal_publik']);
        $this->db = Database::connect();
    }

    public function index()
    {
        $pengaturan  = semua_pengaturan_publik();
        $sebutanDesa = $pengaturan['sebutan_desa'] ?? 'Gampong';
        $namaDesa    = $pengaturan['nama_desa'] ?? 'Bantayan Barat';

        // Cek status portal aktif (mode pemeliharaan jika dimatikan oleh admin)
        if (($pengaturan['portal_aktif'] ?? '1') !== '1') {
            $isAdmin = function_exists('perangkat_login') && ! empty(perangkat_login());
            if (! $isAdmin) {
                return view('publik/beranda', [
                    'modePemeliharaan' => true,
                    'pengaturan'       => $pengaturan,
                    'sebutanDesa'      => $sebutanDesa,
                    'namaDesa'         => $namaDesa,
                    'menuData'         => ['induk' => [], 'submenu_map' => [], 'status_modul' => []],
                    'eventList'        => [],
                    'statistik'        => [],
                    'beritaList'       => [],
                    'ppidList'         => [],
                    'umkmList'         => [],
                    'metadataSistem'   => metadata_pembuatan_desa($pengaturan),
                ]);
            }
        }

        $menuData    = menu_publik_terstruktur($sebutanDesa);
        $statusModul = $menuData['status_modul'] ?? [];

        // 1. Banner Event & Berita Duka Warga yang Aktif
        $eventAktif = (($statusModul['event']['tampil_beranda'] ?? true) && ($pengaturan['event_banner_aktif'] ?? '1') === '1');
        $eventList  = $eventAktif
            ? ambil_event_publik_aktif((int) ($pengaturan['jumlah_event_beranda'] ?? 6), true)
            : [];

        // 2. Statistik Kependudukan Real-Time (Menghormati tiap toggle di Pengaturan Statistik)
        $statistik = ($statusModul['statistik']['tampil_beranda'] ?? true)
            ? $this->kumpulkanStatistikPublik($pengaturan)
            : [];

        // 3. Berita Terbaru
        $beritaList = ($statusModul['berita']['tampil_beranda'] ?? true)
            ? $this->ambilBeritaTerbaru((int) ($pengaturan['jumlah_berita_beranda'] ?? 6))
            : [];

        // 4. Dokumen PPID & Regulasi Terbaru
        $ppidList = ($statusModul['ppid']['tampil_beranda'] ?? true)
            ? $this->ambilPpidTerbaru((int) ($pengaturan['jumlah_ppid_beranda'] ?? 5))
            : [];

        // 5. Potensi & UMKM Lokal
        $umkmList = ($statusModul['umkm']['tampil_beranda'] ?? true)
            ? $this->ambilUmkmTerbaru((int) ($pengaturan['jumlah_umkm_beranda'] ?? 4))
            : [];

        return view('publik/beranda', [
            'modePemeliharaan' => false,
            'pengaturan'       => $pengaturan,
            'sebutanDesa'      => $sebutanDesa,
            'namaDesa'         => $namaDesa,
            'menuData'         => $menuData,
            'eventList'        => $eventList,
            'statistik'        => $statistik,
            'beritaList'       => $beritaList,
            'ppidList'         => $ppidList,
            'umkmList'         => $umkmList,
            'metadataSistem'   => metadata_pembuatan_desa($pengaturan),
        ]);
    }

    public function event(?string $slug = null)
    {
        if (! cek_status_modul_publik('event')) {
            return redirect()->to('/')->with('info', 'Modul Event & Banner Publik sedang dinonaktifkan.');
        }

        $pengaturan  = semua_pengaturan_publik();
        $sebutanDesa = $pengaturan['sebutan_desa'] ?? 'Gampong';
        $namaDesa    = $pengaturan['nama_desa'] ?? 'Bantayan Barat';
        $menuData    = menu_publik_terstruktur($sebutanDesa);

        $kategori = trim((string) $this->request->getGet('kategori'));
        $eventDetail = null;

        if ($slug !== null && trim($slug) !== '' && $this->db->tableExists('event_publik')) {
            $eventDetail = $this->db->table('event_publik')
                ->where('slug', trim($slug))
                ->where('aktif', 1)
                ->get()
                ->getRowArray();
        }

        $semuaEvent = [];
        if ($this->db->tableExists('event_publik')) {
            $b = $this->db->table('event_publik')->where('aktif', 1);
            if ($kategori !== '' && in_array($kategori, ['peringatan', 'duka', 'kegiatan', 'pengumuman'], true)) {
                $b->where('kategori', $kategori);
            }
            $semuaEvent = $b->orderBy('prioritas', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
        }

        return view('publik/event', [
            'pengaturan'     => $pengaturan,
            'sebutanDesa'    => $sebutanDesa,
            'namaDesa'       => $namaDesa,
            'menuData'       => $menuData,
            'semuaEvent'     => $semuaEvent,
            'eventDetail'    => $eventDetail,
            'kategoriAktif'  => $kategori,
            'metadataSistem' => metadata_pembuatan_desa($pengaturan),
        ]);
    }

    protected function kumpulkanStatistikPublik(array $pengaturan): array
    {
        $hasil = [
            'total_penduduk' => 0,
            'total_kk'       => 0,
            'laki_laki'      => 0,
            'perempuan'      => 0,
            'per_dusun'      => [],
            'per_pendidikan' => [],
            'per_pekerjaan'  => [],
        ];

        if (! $this->db->tableExists('penduduk')) {
            return $hasil;
        }

        try {
            $fields = $this->db->getFieldNames('penduduk');
            $kolomStatus = '';
            foreach (['status_dasar', 'status_kependudukan', 'status_hidup', 'status'] as $cand) {
                if (in_array($cand, $fields, true)) {
                    $kolomStatus = $cand;
                    break;
                }
            }

            $baseWhere = static function ($builder) use ($kolomStatus) {
                if ($kolomStatus !== '') {
                    $builder->groupStart()
                        ->where("LOWER({$kolomStatus}) NOT LIKE '%meninggal%'", null, false)
                        ->where("LOWER({$kolomStatus}) NOT LIKE '%mati%'", null, false)
                        ->where("LOWER({$kolomStatus}) NOT LIKE '%pindah%'", null, false)
                    ->groupEnd();
                }
                return $builder;
            };

            $hasil['total_penduduk'] = $baseWhere($this->db->table('penduduk'))->countAllResults();

            if ($this->db->tableExists('kartu_keluarga')) {
                $hasil['total_kk'] = $this->db->table('kartu_keluarga')->countAllResults();
            } elseif (in_array('no_kk', $fields, true)) {
                $rowKk = $baseWhere($this->db->table('penduduk')->select('COUNT(DISTINCT no_kk) AS jml', false))->get()->getRowArray();
                $hasil['total_kk'] = (int) ($rowKk['jml'] ?? 0);
            }

            $kolomJk = in_array('jenis_kelamin', $fields, true) ? 'jenis_kelamin' : (in_array('jk', $fields, true) ? 'jk' : '');
            if ($kolomJk !== '') {
                $jkRows = $baseWhere($this->db->table('penduduk')->select("{$kolomJk} AS jk, COUNT(*) AS jml", false))
                    ->groupBy($kolomJk)->get()->getResultArray();
                foreach ($jkRows as $jr) {
                    $val = strtoupper(trim((string) ($jr['jk'] ?? '')));
                    if ($val === 'L' || str_starts_with($val, 'LAKI')) {
                        $hasil['laki_laki'] += (int) $jr['jml'];
                    } elseif ($val === 'P' || str_starts_with($val, 'PEREMPUAN')) {
                        $hasil['perempuan'] += (int) $jr['jml'];
                    }
                }
            }

            $kolomDusun = in_array('dusun', $fields, true) ? 'dusun' : (in_array('nama_dusun', $fields, true) ? 'nama_dusun' : '');
            if ($kolomDusun !== '' && ($pengaturan['stat_tampil_dusun'] ?? '1') === '1') {
                $hasil['per_dusun'] = $baseWhere($this->db->table('penduduk')->select("{$kolomDusun} AS label, COUNT(*) AS jml", false))
                    ->where("{$kolomDusun} !=", '')
                    ->groupBy($kolomDusun)
                    ->orderBy('jml', 'DESC')
                    ->limit(8)
                    ->get()->getResultArray();
            }

            $kolomPend = in_array('pendidikan', $fields, true) ? 'pendidikan' : (in_array('pendidikan_terakhir', $fields, true) ? 'pendidikan_terakhir' : '');
            if ($kolomPend !== '' && ($pengaturan['stat_tampil_pendidikan'] ?? '1') === '1') {
                $hasil['per_pendidikan'] = $baseWhere($this->db->table('penduduk')->select("{$kolomPend} AS label, COUNT(*) AS jml", false))
                    ->where("{$kolomPend} !=", '')
                    ->groupBy($kolomPend)
                    ->orderBy('jml', 'DESC')
                    ->limit(6)
                    ->get()->getResultArray();
            }

            $kolomPek = in_array('pekerjaan', $fields, true) ? 'pekerjaan' : (in_array('jenis_pekerjaan', $fields, true) ? 'jenis_pekerjaan' : '');
            if ($kolomPek !== '' && ($pengaturan['stat_tampil_pekerjaan'] ?? '1') === '1') {
                $hasil['per_pekerjaan'] = $baseWhere($this->db->table('penduduk')->select("{$kolomPek} AS label, COUNT(*) AS jml", false))
                    ->where("{$kolomPek} !=", '')
                    ->groupBy($kolomPek)
                    ->orderBy('jml', 'DESC')
                    ->limit(6)
                    ->get()->getResultArray();
            }
        } catch (\Throwable $e) {
            log_message('error', 'kumpulkanStatistikPublik error: ' . $e->getMessage());
        }

        return $hasil;
    }

    protected function ambilBeritaTerbaru(int $limit): array
    {
        foreach (['berita', 'artikel', 'informasi_berita'] as $tbl) {
            if ($this->db->tableExists($tbl)) {
                try {
                    $fields = $this->db->getFieldNames($tbl);
                    $b = $this->db->table($tbl);
                    if (in_array('status', $fields, true)) {
                        $b->groupStart()->where('status', 'publish')->orWhere('status', 'terbit')->orWhere('status', '1')->groupEnd();
                    }
                    return $b->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
                } catch (\Throwable $e) {
                    return [];
                }
            }
        }
        return [];
    }

    protected function ambilPpidTerbaru(int $limit): array
    {
        foreach (['ppid_dokumen', 'ppid', 'dokumen_ppid'] as $tbl) {
            if ($this->db->tableExists($tbl)) {
                try {
                    $fields = $this->db->getFieldNames($tbl);
                    $b = $this->db->table($tbl);
                    if (in_array('status_dokumen', $fields, true)) {
                        $b->where('status_dokumen !=', 'diganti');
                    }
                    return $b->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
                } catch (\Throwable $e) {
                    return [];
                }
            }
        }
        return [];
    }

    protected function ambilUmkmTerbaru(int $limit): array
    {
        foreach (['umkm', 'produk_umkm', 'umkm_produk'] as $tbl) {
            if ($this->db->tableExists($tbl)) {
                try {
                    return $this->db->table($tbl)->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
                } catch (\Throwable $e) {
                    return [];
                }
            }
        }
        return [];
    }
}
