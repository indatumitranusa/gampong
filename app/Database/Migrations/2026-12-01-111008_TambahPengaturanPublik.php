<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class TambahPengaturanPublik extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('pengaturan_desa')) {
            return;
        }

        $definisiKolom = [
            'kode_pos' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
                'after'      => 'alamat_kantor',
            ],
            'nama_kepala_desa' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'default'    => 'Pimpinan Pemerintahan',
                'after'      => 'sebutan_kepala_desa',
            ],
            'telepon_kantor' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
                'after'      => 'kode_pos',
            ],
            'email_kantor' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'telepon_kantor',
            ],
            'jam_layanan' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'Senin - Jumat, 08.00 - 16.00 WIB',
                'after'      => 'email_kantor',
            ],
            'judul_sambutan' => [
                'type'       => 'VARCHAR',
                'constraint' => 200,
                'default'    => 'Selamat Datang di Portal Resmi Pemerintahan',
                'after'      => 'jam_layanan',
            ],
            'isi_sambutan' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'judul_sambutan',
            ],
            'visi_desa' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'isi_sambutan',
            ],
            'misi_desa' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'visi_desa',
            ],
        ];

        foreach ($definisiKolom as $namaKolom => $opsi) {
            if (! $this->db->fieldExists($namaKolom, 'pengaturan_desa')) {
                $this->forge->addColumn('pengaturan_desa', [$namaKolom => $opsi]);
            }
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('pengaturan_desa')) {
            return;
        }

        $kolom = [
            'kode_pos',
            'nama_kepala_desa',
            'telepon_kantor',
            'email_kantor',
            'jam_layanan',
            'judul_sambutan',
            'isi_sambutan',
            'visi_desa',
            'misi_desa',
        ];

        foreach ($kolom as $namaKolom) {
            if ($this->db->fieldExists($namaKolom, 'pengaturan_desa')) {
                $this->forge->dropColumn('pengaturan_desa', $namaKolom);
            }
        }
    }
}
