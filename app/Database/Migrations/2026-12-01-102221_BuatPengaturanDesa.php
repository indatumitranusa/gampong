<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatPengaturanDesa extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 5,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'kode_wilayah_kemendagri' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => '11.03.16.2001',
            ],
            'nama_desa' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'nama_kecamatan' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'nama_kabupaten' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'nama_provinsi' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'alamat_kantor' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'kode_pos' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
            ],
            'logo_desa' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'default'    => 'default-logo.png',
            ],
            // Kamus Nomenklatur Fleksibel Antar Daerah
            'sebutan_desa' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'Gampong',
            ],
            'sebutan_kepala_desa' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'Keuchik',
            ],
            'sebutan_sekretaris_desa' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'Sekretaris Gampong',
            ],
            'sebutan_dusun' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'Dusun',
            ],
            'sebutan_kepala_dusun' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'Kepala Dusun',
            ],
            // Pengaturan Sistem & Keamanan
            'mode_pemeliharaan' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'pesan_pemeliharaan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->createTable('pengaturan_desa');
    }

    public function down()
    {
        $this->forge->dropTable('pengaturan_desa');
    }
}
