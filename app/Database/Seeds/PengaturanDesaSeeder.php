<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class PengaturanDesaSeeder extends Seeder
{
    public function run()
    {
        $db = $this->db;
        $tabel = $db->table('pengaturan_desa');

        $data = [
            'kode_wilayah_kemendagri' => '11.03.16.2014',
            'nama_desa'               => 'Bantayan Barat',
            'nama_kecamatan'          => 'Idi Tunong',
            'nama_kabupaten'          => 'Aceh Timur',
            'nama_provinsi'           => 'Aceh',
            'alamat_kantor'           => 'Jl. Idi Keude Gerubak',
            'kode_pos'                => '24455',
            'sebutan_desa'            => 'Gampong',
            'sebutan_kepala_desa'     => 'Keuchik',
            'sebutan_sekretaris_desa' => 'Sekretaris Desa',
            'sebutan_dusun'           => 'Dusun',
            'sebutan_kepala_dusun'    => 'Kepala Dusun',
            'mode_pemeliharaan'       => 0,
            'pesan_pemeliharaan'      => 'Sistem sedang dalam proses pemeliharaan berkala.',
            'updated_at'              => date('Y-m-d H:i:s'),
        ];

        // Filter hanya kolom yang benar-benar ada di tabel pengaturan_desa
        $kolomAda = array_flip($db->getFieldNames('pengaturan_desa'));
        $dataBersih = array_intersect_key($data, $kolomAda);

        $cek = $tabel->where('id', 1)->get()->getRowArray();

        if ($cek) {
            $tabel->where('id', 1)->update($dataBersih);
        } else {
            $dataBersih['id'] = 1;
            $tabel->insert($dataBersih);
        }
    }
}
