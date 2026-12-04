<?php

namespace App\Models;

use CodeIgniter\Model;

class BansosProgramModel extends Model
{
    protected $table            = 'bansos_program';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'kode_program',
        'nama_program',
        'sumber_dana',
        'jenis_bantuan',
        'sasaran_target',
        'nominal_bantuan',
        'periode_salur',
        'tahun_anggaran',
        'kuota',
        'kriteria',
        'status',
    ];

    public function getDaftarDenganRingkasan(array $filter = [], ?int $dusunId = null): array
    {
        $builder = $this->builder();
        $builder->select('bansos_program.*');

        $subQueryPenerima = "SELECT COUNT(*) FROM bansos_penerima bp WHERE bp.id_program = bansos_program.id AND bp.status_penerima = 'aktif'";
        $subQueryUsulan   = "SELECT COUNT(*) FROM bansos_penerima bp WHERE bp.id_program = bansos_program.id AND bp.status_penerima = 'usulan'";

        if ($dusunId !== null && $dusunId > 0) {
            $subQueryPenerima .= ' AND bp.id_dusun = ' . (int) $dusunId;
            $subQueryUsulan   .= ' AND bp.id_dusun = ' . (int) $dusunId;
        }

        $builder->select("({$subQueryPenerima}) AS total_penerima_aktif", false);
        $builder->select("({$subQueryUsulan}) AS total_usulan", false);

        if (! empty($filter['tahun'])) {
            $builder->where('bansos_program.tahun_anggaran', (int) $filter['tahun']);
        }
        if (! empty($filter['status'])) {
            $builder->where('bansos_program.status', $filter['status']);
        }
        if (! empty($filter['sumber_dana'])) {
            $builder->where('bansos_program.sumber_dana', $filter['sumber_dana']);
        }
        if (! empty($filter['q'])) {
            $builder->groupStart()
                ->like('bansos_program.nama_program', $filter['q'])
                ->orLike('bansos_program.kode_program', $filter['q'])
                ->orLike('bansos_program.jenis_bantuan', $filter['q'])
                ->groupEnd();
        }

        return $builder
            ->orderBy('bansos_program.tahun_anggaran', 'DESC')
            ->orderBy('bansos_program.id', 'DESC')
            ->get()
            ->getResultArray();
    }
}
