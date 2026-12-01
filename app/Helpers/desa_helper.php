<?php

if (! function_exists('pengaturan_desa')) {
    function pengaturan_desa(string $kunci, $default = '')
    {
        static $cachePengaturan = null;

        if ($cachePengaturan === null) {
            try {
                $db = \Config\Database::connect();
                if ($db->tableExists('pengaturan_desa')) {
                    $row = $db->table('pengaturan_desa')->get()->getRowArray();
                    $cachePengaturan = $row ?? [];
                } else {
                    $cachePengaturan = [];
                }
            } catch (\Throwable $e) {
                $cachePengaturan = [];
            }
        }

        return $cachePengaturan[$kunci] ?? $default;
    }
}

if (! function_exists('format_teks_penduduk')) {
    /**
     * Memastikan seluruh teks data penduduk tersimpan rapi dengan
     * huruf besar di awal setiap kata dan spasi ganda dibersihkan.
     */
    function format_teks_penduduk(?string $teks): string
    {
        if ($teks === null || trim($teks) === '') {
            return '';
        }

        $bersih = trim(preg_replace('/\s+/', ' ', $teks));
        return mb_convert_case($bersih, MB_CASE_TITLE, 'UTF-8');
    }
}

if (! function_exists('sensor_nik')) {
    /**
     * Menyensor sebagian digit NIK saat ditampilkan di halaman publik
     * sesuai standar perlindungan data pribadi.
     */
    function sensor_nik(?string $nik): string
    {
        if (! $nik || strlen($nik) < 16) {
            return '****************';
        }

        return substr($nik, 0, 6) . '******' . substr($nik, -4);
    }
}
