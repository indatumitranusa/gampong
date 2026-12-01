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

    public function daftarLengkap(array $filter = [])
    {
        $builder = $this->select('penduduk.*, dusun.nama_dusun, TIMESTAMPDIFF(YEAR, penduduk.tanggal_lahir, CURDATE()) AS umur')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left');

        $statusDasar = strtoupper(trim((string) ($filter['status'] ?? 'HIDUP')));
        if ($statusDasar !== '' && $statusDasar !== 'SEMUA') {
            $builder->where('UPPER(penduduk.status_dasar)', $statusDasar);
        }

        $idDusun = (int) ($filter['dusun'] ?? 0);
        if ($idDusun > 0) {
            $builder->where('penduduk.id_dusun', $idDusun);
        }

        $jenisKelamin = strtoupper(trim((string) ($filter['jenis_kelamin'] ?? '')));
        if ($jenisKelamin !== '') {
            $builder->where('UPPER(penduduk.jenis_kelamin)', $jenisKelamin);
        }

        $hubungan = mb_strtoupper(trim((string) ($filter['hubungan'] ?? '')), 'UTF-8');
        if ($hubungan !== '') {
            $builder->where('UPPER(penduduk.status_hubungan_keluarga)', $hubungan);
        }

        $perkawinan = mb_strtoupper(trim((string) ($filter['perkawinan'] ?? '')), 'UTF-8');
        if ($perkawinan !== '') {
            $builder->where('UPPER(penduduk.status_perkawinan)', $perkawinan);
        }

        $umurMin = $filter['umur_min'] ?? '';
        if ($umurMin !== '' && is_numeric($umurMin)) {
            $builder->where('TIMESTAMPDIFF(YEAR, penduduk.tanggal_lahir, CURDATE()) >=', (int) $umurMin);
        }

        $umurMax = $filter['umur_max'] ?? '';
        if ($umurMax !== '' && is_numeric($umurMax)) {
            $builder->where('TIMESTAMPDIFF(YEAR, penduduk.tanggal_lahir, CURDATE()) <=', (int) $umurMax);
        }

        $kataKunci = trim((string) ($filter['q'] ?? ''));
        if ($kataKunci !== '') {
            $builder->groupStart()
                ->like('penduduk.nik', $kataKunci)
                ->orLike('penduduk.nomor_kk', $kataKunci)
                ->orLike('penduduk.nama_lengkap', $kataKunci)
                ->orLike('penduduk.nama_ayah', $kataKunci)
                ->orLike('penduduk.nama_ibu', $kataKunci)
                ->groupEnd();
        }

        return $builder->orderBy('penduduk.nomor_kk', 'ASC')
            ->orderBy('penduduk.tanggal_lahir', 'ASC');
    }

    public function rekapStatistik(?int $idDusun = null): array
    {
        $builder = $this->db->table('penduduk')->where('UPPER(status_dasar)', 'HIDUP');

        if (! empty($idDusun)) {
            $builder->where('id_dusun', $idDusun);
        }

        $totalHidup = (clone $builder)->countAllResults();
        $lakiLaki   = (clone $builder)->where('UPPER(jenis_kelamin)', 'LAKI-LAKI')->countAllResults();
        $perempuan  = (clone $builder)->where('UPPER(jenis_kelamin)', 'PEREMPUAN')->countAllResults();
        $kepalaKk   = (clone $builder)->where('UPPER(status_hubungan_keluarga)', 'KEPALA KELUARGA')->countAllResults();

        return [
            'total_hidup' => $totalHidup,
            'laki_laki'   => $lakiLaki,
            'perempuan'   => $perempuan,
            'kepala_kk'   => $kepalaKk,
        ];
    }
}
