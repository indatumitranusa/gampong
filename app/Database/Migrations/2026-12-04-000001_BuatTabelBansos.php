<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelBansos extends Migration
{
    public function up()
    {
        // 1. Tabel Master Program Bansos
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'kode_program' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'nama_program' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'sumber_dana' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'default'    => 'APBN',
            ],
            'jenis_bantuan' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'default'    => 'Uang Tunai',
            ],
            'sasaran_target' => [
                'type'       => 'ENUM',
                'constraint' => ['INDIVIDU', 'KK'],
                'default'    => 'KK',
            ],
            'nominal_bantuan' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0,
            ],
            'periode_salur' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'Bulanan',
            ],
            'tahun_anggaran' => [
                'type'       => 'YEAR',
                'constraint' => 4,
            ],
            'kuota' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'kriteria' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['aktif', 'nonaktif'],
                'default'    => 'aktif',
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
        $this->forge->addKey('tahun_anggaran');
        $this->forge->addKey('status');
        $this->forge->createTable('bansos_program', true);

        // 2. Tabel Penerima Bansos Warga
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_program' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'id_penduduk' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'id_keluarga' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'id_dusun' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'tahun_penerima' => [
                'type'       => 'YEAR',
                'constraint' => 4,
            ],
            'tahap_penyaluran' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'nomor_rekening_kks' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'null'       => true,
            ],
            'status_penerima' => [
                'type'       => 'ENUM',
                'constraint' => ['aktif', 'usulan', 'graduasi', 'ditolak'],
                'default'    => 'aktif',
            ],
            'tanggal_penetapan' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'keterangan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'dibuat_oleh' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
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
        $this->forge->addKey('id_program');
        $this->forge->addKey('id_penduduk');
        $this->forge->addKey('id_keluarga');
        $this->forge->addKey('id_dusun');
        $this->forge->addKey(['tahun_penerima', 'status_penerima']);
        $this->forge->createTable('bansos_penerima', true);
    }

    public function down()
    {
        $this->forge->dropTable('bansos_penerima', true);
        $this->forge->dropTable('bansos_program', true);
    }
}
