<?php

namespace App\Models;

use CodeIgniter\Model;

class UmkmModel extends Model
{
    protected $table            = 'umkm';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_penduduk',
        'id_dusun',
        'nama_usaha',
        'kategori_usaha',
        'nama_pemilik',
        'nik_pemilik',
        'no_hp',
        'alamat_usaha',
        'produk_utama',
        'kisaran_harga',
        'izin_usaha',
        'foto_usaha',
        'deskripsi',
        'status',
        'tampil_publik',
        'dibuat_oleh',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public const DAFTAR_KATEGORI = [
        'Kuliner & Makanan',
        'Kerajinan & Kriya',
        'Pertanian & Perkebunan',
        'Perikanan & Peternakan',
        'Perdagangan & Kelontong',
        'Jasa & Bengkel',
        'Fashion & Konveksi',
        'Lainnya',
    ];

    public function buildQueryLengkap(array $filter = [], ?int $terkunciDusun = null)
    {
        $builder = $this->db->table('umkm u')
            ->select('u.*, p.nama_lengkap AS nama_penduduk, p.nik AS nik_penduduk');

        $tabelDusun = $this->db->tableExists('wilayah_dusun')
            ? 'wilayah_dusun'
            : ($this->db->tableExists('dusun') ? 'dusun' : null);

        if ($tabelDusun !== null) {
            $builder->select('d.nama_dusun')
                ->join($tabelDusun . ' d', 'd.id = u.id_dusun', 'left');
        } else {
            $builder->select('NULL AS nama_dusun', false);
        }

        $builder->join('penduduk p', 'p.id = u.id_penduduk', 'left');

        if ($terkunciDusun !== null && $terkunciDusun > 0) {
            $builder->where('u.id_dusun', $terkunciDusun);
        } elseif (! empty($filter['dusun'])) {
            $builder->where('u.id_dusun', (int) $filter['dusun']);
        }

        if (! empty($filter['kategori'])) {
            $builder->where('u.kategori_usaha', $filter['kategori']);
        }

        if (! empty($filter['status'])) {
            $builder->where('u.status', $filter['status']);
        }

        if (isset($filter['publik']) && $filter['publik'] !== '') {
            $builder->where('u.tampil_publik', (int) $filter['publik']);
        }

        if (! empty($filter['q'])) {
            $q = trim((string) $filter['q']);
            $builder->groupStart()
                ->like('u.nama_usaha', $q)
                ->orLike('u.nama_pemilik', $q)
                ->orLike('u.nik_pemilik', $q)
                ->orLike('u.produk_utama', $q)
                ->orLike('u.alamat_usaha', $q)
                ->groupEnd();
        }

        return $builder->orderBy('u.created_at', 'DESC')->orderBy('u.id', 'DESC');
    }

    public function getStatistik(?int $terkunciDusun = null): array
    {
        $base = $this->db->table('umkm');
        if ($terkunciDusun !== null && $terkunciDusun > 0) {
            $base->where('id_dusun', $terkunciDusun);
        }

        $total  = (int) (clone $base)->countAllResults();
        $aktif  = (int) (clone $base)->where('status', 'aktif')->countAllResults();
        $publik = (int) (clone $base)->where('status', 'aktif')->where('tampil_publik', 1)->countAllResults();
        $berizin = (int) (clone $base)
            ->where('izin_usaha IS NOT NULL', null, false)
            ->where('izin_usaha !=', '')
            ->where('izin_usaha !=', 'Belum Ada')
            ->countAllResults();

        return [
            'total'   => $total,
            'aktif'   => $aktif,
            'publik'  => $publik,
            'berizin' => $berizin,
        ];
    }
}
