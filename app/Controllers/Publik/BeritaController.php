<?php

namespace App\Controllers\Publik;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;

class BeritaController extends BaseController
{
    /**
     * Ambil identitas & pengaturan dasar gampong untuk konsistensi _header & _footer
     */
    private function getDataUmumPublik($db): array
    {
        $profil = [];
        foreach (['profil_desa', 'profil_gampong', 'pengaturan_desa', 'identitas_desa', 'settings'] as $tbl) {
            if ($db->tableExists($tbl)) {
                $row = $db->table($tbl)->get()->getRowArray();
                if (is_array($row)) {
                    $profil = $row;
                    break;
                }
            }
        }

        $sebutanDesa = function_exists('pengaturan_desa')
            ? pengaturan_desa('sebutan_desa', 'Gampong')
            : ($profil['sebutan_desa'] ?? 'Gampong');

        $namaDesa = function_exists('pengaturan_desa')
            ? pengaturan_desa('nama_desa', '')
            : ($profil['nama_desa'] ?? $profil['nama_gampong'] ?? $profil['nama'] ?? '');

        $desaLengkap = trim($sebutanDesa . ' ' . $namaDesa);
        if ($desaLengkap === '' || $desaLengkap === $sebutanDesa) {
            $desaLengkap = 'Gampong Bantayan Barat';
        }

        return [
            'profil'      => $profil,
            'sebutanDesa' => $sebutanDesa,
            'desaLengkap' => $desaLengkap,
        ];
    }

    /**
     * Lengkapi URL file gambar yang disimpan admin di public/uploads/berita/
     */
    private function formatMediaBerita(array $row): array
    {
        $buatUrl = static function (?string $file): string {
            $val = trim((string) $file);
            if ($val === '') {
                return '';
            }
            if (preg_match('~^https?://~i', $val)) {
                return $val;
            }
            if (strpos($val, '/') !== false) {
                return base_url(ltrim($val, '/'));
            }
            return base_url('uploads/berita/' . $val);
        };

        $row['cover_url']        = $buatUrl($row['gambar_utama'] ?? '');
        $row['banner_atas_url']  = $buatUrl($row['banner_atas'] ?? '');
        $row['banner_bawah_url'] = $buatUrl($row['banner_bawah'] ?? '');

        return $row;
    }

    /**
     * Halaman Daftar Berita Publik (/berita)
     */
    public function index()
    {
        $db = Database::connect();
        $umum = $this->getDataUmumPublik($db);

        $keyword  = trim((string) ($this->request->getGet('q') ?? ''));
        $kategori = trim((string) ($this->request->getGet('kategori') ?? ''));
        $daftar   = [];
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

        return view('publik/berita', array_merge($umum, [
            'title'          => 'Berita & Kegiatan - ' . $umum['desaLengkap'],
            'beritaList'     => $daftar,
            'berita'         => $daftar,
            'daftarKategori' => $kategoriList,
            'keyword'        => $keyword,
            'kategoriAktif'  => $kategori,
        ]));
    }

    /**
     * Halaman Detail Berita Publik (/berita/{slug})
     */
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

        // Tambah jumlah dibaca (kolom: dibaca)
        $dibacaBaru = (int) ($berita['dibaca'] ?? 0) + 1;
        $db->table('berita')
            ->where('id', $berita['id'])
            ->update(['dibaca' => $dibacaBaru]);
        $berita['dibaca'] = $dibacaBaru;

        $berita = $this->formatMediaBerita($berita);

        // Ambil berita terbaru lainnya (prioritas kategori yang sama terlebih dahulu)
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

        $umum = $this->getDataUmumPublik($db);

        return view('publik/berita_detail', array_merge($umum, [
            'title'         => $berita['judul'] . ' - ' . $umum['desaLengkap'],
            'berita'        => $berita,
            'beritaTerkait' => $beritaTerkait,
            'beritaTerbaru' => $beritaTerkait,
        ]));
    }
}
