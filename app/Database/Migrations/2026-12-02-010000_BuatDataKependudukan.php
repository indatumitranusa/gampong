<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatDataKependudukan extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('kartu_keluarga')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'nomor_kk' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                ],
                'kepala_keluarga_nik' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                    'null'       => true,
                ],
                'kepala_keluarga_nama' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                ],
                'id_dusun' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'alamat' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'rt' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 5,
                    'default'    => '000',
                ],
                'rw' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 5,
                    'default'    => '000',
                ],
                'kode_pos' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                    'default'    => '24455',
                ],
                'tanggal_diterbitkan' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'status_kk' => [
                    'type'       => 'ENUM',
                    'constraint' => ['AKTIF', 'PINDAH', 'TIDAK AKTIF'],
                    'default'    => 'AKTIF',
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
            $this->forge->addUniqueKey('nomor_kk');
            $this->forge->addKey('id_dusun');
            $this->forge->createTable('kartu_keluarga');
        }

        if (! $this->db->tableExists('penduduk')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'id_kk' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'nomor_kk' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                ],
                'nik' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                ],
                'nama_lengkap' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                ],
                'jenis_kelamin' => [
                    'type'       => 'ENUM',
                    'constraint' => ['LAKI-LAKI', 'PEREMPUAN'],
                ],
                'tempat_lahir' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                ],
                'tanggal_lahir' => [
                    'type' => 'DATE',
                ],
                'agama' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'ISLAM',
                ],
                'pendidikan_kk' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                ],
                'jenis_pekerjaan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                ],
                'golongan_darah' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 15,
                    'default'    => 'TIDAK TAHU',
                ],
                'status_perkawinan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                ],
                'tanggal_perkawinan' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'status_hubungan_keluarga' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                ],
                'kewarganegaraan' => [
                    'type'       => 'ENUM',
                    'constraint' => ['WNI', 'WNA'],
                    'default'    => 'WNI',
                ],
                'no_paspor' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'no_kitap' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'nik_ayah' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                    'null'       => true,
                ],
                'nama_ayah' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                ],
                'nik_ibu' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                    'null'       => true,
                ],
                'nama_ibu' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                ],
                'id_dusun' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'alamat_sekarang' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'no_telepon' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 25,
                    'null'       => true,
                ],
                'status_dasar' => [
                    'type'       => 'ENUM',
                    'constraint' => ['HIDUP', 'MATI', 'PINDAH', 'HILANG'],
                    'default'    => 'HIDUP',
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
            $this->forge->addUniqueKey('nik');
            $this->forge->addKey('nomor_kk');
            $this->forge->addKey('id_kk');
            $this->forge->addKey('id_dusun');
            $this->forge->createTable('penduduk');
        }
    }

    public function down()
    {
        $this->db->disableForeignKeyChecks();
        $this->forge->dropTable('penduduk', true);
        $this->forge->dropTable('kartu_keluarga', true);
        $this->db->enableForeignKeyChecks();
    }
}
