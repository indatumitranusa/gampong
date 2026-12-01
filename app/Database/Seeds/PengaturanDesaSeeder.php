<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class PengaturanDesaSeeder extends Seeder
{
    public function run()
    {
        $data = [
            'kode_wilayah_kemendagri' => '11.03.14.2020',
            'nama_desa'               => 'Bantayan Barat',
            'nama_kecamatan'          => 'Idi Tunong',
            'nama_kabupaten'          => 'Aceh Timur',
            'nama_provinsi'           => 'Aceh',
            'alamat_kantor'           => 'Jln. Idi-Keude Gerubak,Gampong Bantayan Barat, Kecamatan Idi Tunong',
            'kode_pos'                => '24454',
            'sebutan_desa'            => 'Gampong',
            'sebutan_kepala_desa'     => 'Keuchik',
            'sebutan_sekretaris_desa' => 'Sekretaris Desa',
            'sebutan_dusun'           => 'Dusun',
            'sebutan_kepala_dusun'    => 'Kepala Dusun',
            'mode_pemeliharaan'       => 0,
            'pesan_pemeliharaan'      => 'Sistem pelayanan sedang dalam pemeliharaan berkala. Silakan kembali beberapa saat lagi.',
            'updated_at'              => date('Y-m-d H:i:s'),
        ];

        $this->db->table('pengaturan_desa')->insert($data);
    }
}
