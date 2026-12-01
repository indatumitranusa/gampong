<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AkunAwalSeeder extends Seeder
{
    public function run()
    {
        $waktu = date('Y-m-d H:i:s');

        // 1. Data Wilayah Dusun Awal
        $this->db->table('dusun')->insertBatch([
            [
                'kode_dusun' => 'DSN-01',
                'nama_dusun' => 'Dusun Cot Mesjid',
                'keterangan' => 'Wilayah bagian timur',
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ],
            [
                'kode_dusun' => 'DSN-02',
                'nama_dusun' => 'Dusun Paya Bakong',
                'keterangan' => 'Wilayah bagian barat',
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ],
        ]);

        $dusunPertama = $this->db->table('dusun')->where('kode_dusun', 'DSN-01')->get()->getRowArray();

        // 2. Akun Operator Utama & Akun Kepala Dusun dengan Hak Akses Granular
        $hakAksesKadus = json_encode([
            'penduduk'  => ['lihat', 'tambah', 'ubah'],
            'keluarga'  => ['lihat', 'tambah', 'ubah'],
            'mutasi'    => ['lihat', 'tambah'],
            'surat'     => ['lihat'],
            'pengaduan' => ['lihat', 'ubah'],
        ]);

        $this->db->table('akun_perangkat')->insertBatch([
            [
                'nama_lengkap'  => 'Operator Utama Sistem',
                'nip_niap'      => '199001012020011001',
                'username'      => 'operator',
                'password_hash' => password_hash('AdminDesa@2026', PASSWORD_DEFAULT),
                'jabatan'       => 'Operator Desa',
                'super_admin'   => 1,
                'id_dusun'      => null,
                'hak_akses'     => null,
                'status_aktif'  => 1,
                'created_at'    => $waktu,
                'updated_at'    => $waktu,
            ],
            [
                'nama_lengkap'  => 'Teuku Ahmad',
                'nip_niap'      => '198505122019011002',
                'username'      => 'kadus1',
                'password_hash' => password_hash('KadusDesa@2026', PASSWORD_DEFAULT),
                'jabatan'       => 'Kepala Dusun',
                'super_admin'   => 0,
                'id_dusun'      => $dusunPertama['id'] ?? 1,
                'hak_akses'     => $hakAksesKadus,
                'status_aktif'  => 1,
                'created_at'    => $waktu,
                'updated_at'    => $waktu,
            ],
        ]);

        // 3. Akun Warga Uji Coba
        $this->db->table('akun_warga')->insert([
            'nik'           => '1103160101900001',
            'nomor_kk'      => '1103160101150001',
            'nama_lengkap'  => 'Muhammad Yusuf',
            'password_hash' => password_hash('WargaDesa@2026', PASSWORD_DEFAULT),
            'no_hp'         => '081234567890',
            'status_aktif'  => 1,
            'created_at'    => $waktu,
            'updated_at'    => $waktu,
        ]);
    }
}
