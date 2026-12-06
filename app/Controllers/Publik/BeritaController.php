<?php

namespace App\Controllers\Publik;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;

class BeritaController extends BaseController
{
    public function __construct()
    {
        helper(['text', 'url']);
        if (is_file(APPPATH . 'Helpers/portal_publik_helper.php')) {
            helper('portal_publik');
        }
    }

    private function resolveAssetUrl(?string $nilai, string $defaultFolder = 'uploads/berita/'): string
    {
        $val = trim((string) $nilai);
        if ($val === '') {
            return '';
        }
        if (preg_match('~^(https?:)?//~i', $val) || str_starts_with($val, 'data:')) {
            return $val;
        }
        $bersih = ltrim($val, '/');
        if (strpos($bersih, '/') !== false) {
            return base_url($bersih);
        }
        return base_url(rtrim($defaultFolder, '/') . '/' . $bersih);
    }

    /**
     * Ambil identitas, pengaturan, menu dinamis, logo & favicon identik dengan Beranda
     */
    private function getDataUmumPublik($db): array
    {
        $identitasDesa = function_exists('ambil_identitas_pengaturan_desa')
            ? ambil_identitas_pengaturan_desa()
            : [];
        if (! is_array($identitasDesa)) {
            $identitasDesa = [];
        }

        $pengaturan = function_exists('semua_pengaturan_publik')
            ? semua_pengaturan_publik()
            : [];
        if (! is_array($pengaturan)) {
            $pengaturan = [];
        }

        $sebutanDesa = trim((string) ($pengaturan['sebutan_desa'] ?? ($identitasDesa['sebutan_desa'] ?? 'Gampong'))) ?: 'Gampong';
        $namaDesa    = trim((string) ($pengaturan['nama_desa'] ?? ($identitasDesa['nama_desa'] ?? '')));
        $desaLengkap = trim($sebutanDesa . ' ' . $namaDesa);
        if ($desaLengkap === '' || strcasecmp($desaLengkap, $sebutanDesa) === 0) {
            $desaLengkap = 'Gampong Bantayan Barat';
        }

        $menuData = function_exists('menu_publik_terstruktur')
            ? menu_publik_terstruktur($sebutanDesa)
            : ['induk' => [], 'submenu_map' => [], 'status_modul' => []];
        if (! is_array($menuData)) {
            $menuData = ['induk' => [], 'submenu_map' => [], 'status_modul' => []];
        }

        $logoDesaUrl = trim((string) (
            $pengaturan['logo_desa_url']
            ?? $identitasDesa['resolved_logo_url']
            ?? $this->resolveAssetUrl((string) ($pengaturan['logo_desa'] ?? ($identitasDesa['logo_desa'] ?? '')), 'uploads/profil/')
        ));

        $faviconDesaUrl = trim((string) (
            $pengaturan['favicon_desa_url']
            ?? $identitasDesa['resolved_favicon_url']
            ?? $this->resolveAssetUrl((string) ($pengaturan['favicon'] ?? ($identitasDesa['favicon'] ?? '')), 'uploads/profil/')
            ?: $logoDesaUrl
        ));

        return [
            'identitasDesa'  => $identitasDesa,
            'pengaturan'     => $pengaturan,
            'sebutanDesa'    => $sebutanDesa,
            'namaDesa'       => $namaDesa,
            'desaLengkap'    => $desaLengkap,
            'logoDesaUrl'    => $logoDesaUrl,
            'faviconDesaUrl' => $faviconDesaUrl,
            'menuData'       => $menuData,
        ];
    }

    private function formatMediaBerita(array $row): array
    {
        $row['cover_url']        = $this->resolveAssetUrl($row['gambar_utama'] ?? '', 'uploads/berita/');
        $row['banner_atas_url']  = $this->resolveAssetUrl($row['banner_atas'] ?? '', 'uploads/berita/');
        $row['banner_bawah_url'] = $this->resolveAssetUrl($row['banner_bawah'] ?? '', 'uploads/berita/');

        return $row;
    }

    private function susunJudulHalaman(string $judulKonten, string $desaLengkap, string $kategori = ''): string
    {
        $judulBersih = trim(strip_tags($judulKonten));
        $desaBersih  = trim(strip_tags($desaLengkap));
        $katBersih   = trim(strip_tags($kategori));

        if ($judulBersih === '') {
            $judulBersih = 'Berita & Informasi';
        }
        if (stripos($judulBersih, $desaBersih) !== false) {
            return $judulBersih;
        }
        if ($katBersih !== '' && stripos($judulBersih, $katBersih) === false) {
            return $judulBersih . ' — ' . $katBersih . ' | ' . $desaBersih;
        }
        return $judulBersih . ' | ' . $desaBersih;
    }

    public function index()
    {
        $db   = Database::connect();
        $umum = $this->getDataUmumPublik($db);

        $keyword      = trim((string) ($this->request->getGet('q') ?? ''));
        $kategori     = trim((string) ($this->request->getGet('kategori') ?? ''));
        $daftar       = [];
        $kategoriList = [];

        if ($db->tableExists('berita')) {
            $builder = $db->table('berita')->where('status', 'terbit');

            if ($kategori !== '' && $kategori !== 'semua') {
                $builder->where('kategori', $kategori);
            }

            if ($keyword !== '') {
                $builder->groupStart()
                    ->like('judul', $keyword)
                    ->orLike('ringkasan', $keyword)
                    ->orLike('konten_html', $keyword)
                    ->orLike('penulis', $keyword)
                    ->orLike('tag', $keyword)
                    ->groupEnd();
            }

            $rows = $builder
                ->orderBy('unggulan', 'DESC')
                ->orderBy('tanggal_terbit', 'DESC')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($rows as $r) {
                $daftar[] = $this->formatMediaBerita($r);
            }

            $katRows = $db->table('berita')
                ->select('kategori')
                ->where('status', 'terbit')
                ->groupBy('kategori')
                ->orderBy('kategori', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($katRows as $kr) {
                if (! empty($kr['kategori'])) {
                    $kategoriList[] = $kr['kategori'];
                }
            }
        }

        $judulUtama = $kategori !== '' && $kategori !== 'semua'
            ? 'Berita ' . $kategori
            : ($keyword !== '' ? 'Pencarian Berita: "' . $keyword . '"' : 'Berita & Kegiatan');

        $judulLengkap = $this->susunJudulHalaman($judulUtama, $umum['desaLengkap']);

        return view('publik/berita', array_merge($umum, [
            'pageTitle'      => $judulLengkap,
            'title'          => $judulLengkap,
            'judul_halaman'  => $judulLengkap,
            'beritaList'     => $daftar,
            'berita'         => $daftar,
            'daftarKategori' => $kategoriList,
            'keyword'        => $keyword,
            'kategoriAktif'  => $kategori,
        ]));
    }

    public function detail(string $slug)
    {
        $slug = trim($slug);
        if ($slug === '') {
            throw PageNotFoundException::forPageNotFound('Halaman berita tidak ditemukan.');
        }

        $db = Database::connect();
        if (! $db->tableExists('berita')) {
            throw PageNotFoundException::forPageNotFound('Data berita belum tersedia.');
        }

        $berita = $db->table('berita')
            ->where('slug', $slug)
            ->where('status', 'terbit')
            ->get()
            ->getRowArray();

        if (! $berita) {
            throw PageNotFoundException::forPageNotFound('Berita tidak ditemukan atau belum diterbitkan.');
        }

        $dibacaBaru = (int) ($berita['dibaca'] ?? 0) + 1;
        $db->table('berita')
            ->where('id', $berita['id'])
            ->update(['dibaca' => $dibacaBaru]);
        $berita['dibaca'] = $dibacaBaru;

        $berita = $this->formatMediaBerita($berita);

        $relatedRows = $db->table('berita')
            ->where('status', 'terbit')
            ->where('id !=', $berita['id'])
            ->orderBy('unggulan', 'DESC')
            ->orderBy('tanggal_terbit', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $beritaTerkait = [];
        foreach ($relatedRows as $rel) {
            $beritaTerkait[] = $this->formatMediaBerita($rel);
        }

        $umum         = $this->getDataUmumPublik($db);
        $judulLengkap = $this->susunJudulHalaman(
            (string) ($berita['judul'] ?? 'Detail Berita'),
            $umum['desaLengkap'],
            (string) ($berita['kategori'] ?? '')
        );

        return view('publik/berita_detail', array_merge($umum, [
            'pageTitle'     => $judulLengkap,
            'title'         => $judulLengkap,
            'judul_halaman' => $judulLengkap,
            'berita'        => $berita,
            'beritaTerkait' => $beritaTerkait,
            'beritaTerbaru' => $beritaTerkait,
        ]));
    }
}
