<?php

namespace App\Models;

use CodeIgniter\Model;

class PendudukModel extends Model
{
    protected $table            = 'penduduk';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;

    protected $allowedFields = [
        'id_kk',
        'nomor_kk',
        'nik',
        'nama_lengkap',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'pendidikan_kk',
        'jenis_pekerjaan',
        'golongan_darah',
        'status_perkawinan',
        'tanggal_perkawinan',
        'status_hubungan_keluarga',
        'kewarganegaraan',
        'no_paspor',
        'no_kitap',
        'nik_ayah',
        'nama_ayah',
        'nik_ibu',
        'nama_ibu',
        'id_dusun',
        'alamat_sekarang',
        'no_telepon',
        'status_dasar',
    ];

    public function daftarLengkap(?string $kataKunci = null, ?int $idDusun = null, ?string $statusDasar = 'HIDUP')
    {
        $builder = $this->select('penduduk.*, dusun.nama_dusun')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left');

        if (! empty($statusDasar) && $statusDasar !== 'SEMUA') {
            $builder->where('penduduk.status_dasar', $statusDasar);
        }

        if (! empty($idDusun)) {
            $builder->where('penduduk.id_dusun', $idDusun);
        }

        if (! empty($kataKunci)) {
            $builder->groupStart()
                ->like('penduduk.nik', $kataKunci)
                ->orLike('penduduk.nomor_kk', $kataKunci)
                ->orLike('penduduk.nama_lengkap', $kataKunci)
                ->groupEnd();
        }

        return $builder->orderBy('penduduk.nomor_kk', 'ASC')
            ->orderBy('penduduk.tanggal_lahir', 'ASC');
    }

    public function rekapStatistik(?int $idDusun = null): array
    {
        $db = $this->db;
        $builder = $db->table('penduduk')->where('status_dasar', 'HIDUP');

        if (! empty($idDusun)) {
            $builder->where('id_dusun', $idDusun);
        }

        $totalHidup = (clone $builder)->countAllResults();
        $lakiLaki   = (clone $builder)->where('jenis_kelamin', 'LAKI-LAKI')->countAllResults();
        $perempuan  = (clone $builder)->where('jenis_kelamin', 'PEREMPUAN')->countAllResults();
        $kepalaKk   = (clone $builder)->where('status_hubungan_keluarga', 'KEPALA KELUARGA')->countAllResults();

        return [
            'total_hidup' => $totalHidup,
            'laki_laki'   => $lakiLaki,
            'perempuan'   => $perempuan,
            'kepala_kk'   => $kepalaKk,
        ];
    }
}
