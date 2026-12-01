<?php

namespace App\Models;

use CodeIgniter\Model;

class KartuKeluargaModel extends Model
{
    protected $table            = 'kartu_keluarga';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;

    protected $allowedFields = [
        'nomor_kk',
        'kepala_keluarga_nik',
        'kepala_keluarga_nama',
        'id_dusun',
        'alamat',
        'rt',
        'rw',
        'kode_pos',
        'tanggal_diterbitkan',
        'status_kk',
    ];

    public function daftarLengkap(?string $kataKunci = null, ?int $idDusun = null)
    {
        $builder = $this->select('kartu_keluarga.*, dusun.nama_dusun, (SELECT COUNT(*) FROM penduduk WHERE penduduk.nomor_kk = kartu_keluarga.nomor_kk AND penduduk.status_dasar = "HIDUP") AS jumlah_anggota')
            ->join('dusun', 'dusun.id = kartu_keluarga.id_dusun', 'left');

        if (! empty($idDusun)) {
            $builder->where('kartu_keluarga.id_dusun', $idDusun);
        }

        if (! empty($kataKunci)) {
            $builder->groupStart()
                ->like('kartu_keluarga.nomor_kk', $kataKunci)
                ->orLike('kartu_keluarga.kepala_keluarga_nama', $kataKunci)
                ->orLike('kartu_keluarga.alamat', $kataKunci)
                ->groupEnd();
        }

        return $builder->orderBy('kartu_keluarga.kepala_keluarga_nama', 'ASC');
    }
}
