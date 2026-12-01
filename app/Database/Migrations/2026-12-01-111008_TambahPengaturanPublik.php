<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class TambahPengaturanPublik extends Migration
{
    public function up()
    {
        $fields = [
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

        $this->forge->addColumn('pengaturan_desa', $fields);

        $this->db->table('pengaturan_desa')->where('id', 1)->update([
            'nama_kepala_desa' => 'Syarifuddin',
            'telepon_kantor'   => '085189818188',
            'email_kantor'     => 'bantayanbarat.id@gmail.com',
            'jam_layanan'      => 'Senin - Jumat, Pukul 08.00 - 16.00 WIB',
            'judul_sambutan'   => 'Mewujudkan Tata Kelola Pemerintahan yang Transparan dan Melayani',
            'isi_sambutan'     => 'Portal digital ini hadir sebagai wujud keterbukaan informasi publik dan percepatan pelayanan administrasi kependudukan bagi seluruh masyarakat secara mandiri, akuntabel, dan terpadu.',
            'visi_desa'        => 'Terwujudnya masyarakat yang mandiri, sejahtera, berdaya saing, dan berlandaskan nilai keagamaan serta kearifan lokal.',
            'misi_desa'        => "1. Meningkatkan kualitas pelayanan publik yang cepat, transparan, dan berbasis teknologi.\n2. Memperkuat tata kelola pemerintahan yang bersih dan akuntabel.\n3. Mendorong pemberdayaan ekonomi masyarakat dan ketahanan sosial warga.",
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('pengaturan_desa', [
            'nama_kepala_desa',
            'telepon_kantor',
            'email_kantor',
            'jam_layanan',
            'judul_sambutan',
            'isi_sambutan',
            'visi_desa',
            'misi_desa',
        ]);
    }
}
