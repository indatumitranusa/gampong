<?php

namespace App\Controllers;

use Config\Database;

class Home extends BaseController
{
    public function index()
    {
        if ((int) pengaturan_desa('mode_pemeliharaan', 0) === 1) {
            return redirect()->to('/pemeliharaan');
        }

        $db = Database::connect();

        $jumlahDusun = $db->tableExists('dusun')
            ? $db->table('dusun')->countAllResults()
            : 0;

        $jumlahPenduduk = 0;
        $jumlahKeluarga = 0;

        if ($db->tableExists('penduduk')) {
            $jumlahPenduduk = $db->table('penduduk')
                ->where('status_dasar', 'HIDUP')
                ->countAllResults();

            $rowKK = $db->table('penduduk')
                ->select('COUNT(DISTINCT nomor_kk) as total_kk')
                ->where('status_dasar', 'HIDUP')
                ->get()
                ->getRowArray();

            $jumlahKeluarga = (int) ($rowKK['total_kk'] ?? 0);
        }

        return view('publik/beranda', [
            'jumlah_dusun'    => $jumlahDusun,
            'jumlah_penduduk' => $jumlahPenduduk,
            'jumlah_keluarga' => $jumlahKeluarga,
        ]);
    }
}
