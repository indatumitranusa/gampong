<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatPengaturanDesa extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('pengaturan_desa')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'kode_wilayah_kemendagri' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'nama_desa' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'default'    => '',
                ],
                'nama_kecamatan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'default'    => '',
                ],
                'nama_kabupaten' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'default'    => '',
                ],
                'nama_provinsi' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'default'    => '',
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
                'sebutan_desa' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'default'    => 'Desa',
                ],
                'sebutan_kepala_desa' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'default'    => 'Kepala Desa',
                ],
                'sebutan_sekretaris_desa' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'default'    => 'Sekretaris Desa',
                ],
                'sebutan_dusun' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'default'    => 'Dusun',
                ],
                'sebutan_kepala_dusun' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'default'    => 'Kepala Dusun',
                ],
                'mode_pemeliharaan' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'pesan_pemeliharaan' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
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

        if (! $this->db->tableExists('dusun')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'nama_dusun' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                ],
                'keterangan' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'aktif' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);

            $this->forge->addKey('id', true);
            $this->forge->createTable('dusun');
        }
    }

    public function down()
    {
        $this->db->disableForeignKeyChecks();
        $this->forge->dropTable('dusun', true);
        $this->forge->dropTable('pengaturan_desa', true);
        $this->db->enableForeignKeyChecks();
    }
}
