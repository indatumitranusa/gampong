<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class AkunWargaController extends BaseController
{
    /**
     * Memeriksa izin akses modul Akun Warga.
     */
    private function bolehAkses(string $aksi = 'lihat'): bool
    {
        if (punya_akses('akun_warga', $aksi)) {
            return true;
        }
        if ($aksi === 'lihat' && punya_akses_modul('akun_warga')) {
            return true;
        }
        return false;
    }

    /**
     * Memastikan tabel akun_warga beserta seluruh kolomnya tersedia.
     */
    private function pastikanTabelAkunWarga($db): void
    {
        if (! $db->tableExists('akun_warga')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `akun_warga` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `nik` VARCHAR(16) NOT NULL,
                    `nomor_kk` VARCHAR(16) NULL,
                    `nama_lengkap` VARCHAR(150) NOT NULL,
                    `no_hp` VARCHAR(25) NULL,
                    `password_hash` VARCHAR(255) NOT NULL,
                    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
                    `terakhir_login` DATETIME NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_akun_warga_nik` (`nik`),
                    KEY `idx_akun_warga_kk` (`nomor_kk`),
                    KEY `idx_akun_warga_status` (`status_aktif`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            return;
        }

        $kolomAda = $db->getFieldNames('akun_warga');
        $kolomWajib = [
            'nomor_kk'       => 'VARCHAR(16) NULL AFTER `nik`',
            'no_hp'          => 'VARCHAR(25) NULL AFTER `nama_lengkap`',
            'status_aktif'   => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER `password_hash`',
            'terakhir_login' => 'DATETIME NULL AFTER `status_aktif`',
            'created_at'     => 'DATETIME NULL',
            'updated_at'     => 'DATETIME NULL',
        ];

        foreach ($kolomWajib as $kol => $definisi) {
            if (! in_array($kol, $kolomAda, true)) {
                $db->query("ALTER TABLE `akun_warga` ADD COLUMN `{$kol}` {$definisi}");
            }
        }
    }

    /**
     * Membaca field penduduk dengan dukungan berbagai nama kolom dan dekripsi otomatis.
     */
    private function bacaFieldPenduduk(array $row, array $kandidatKolom): string
    {
        foreach ($kandidatKolom as $kol) {
            if (array_key_exists($kol, $row) && $row[$kol] !== null && trim((string) $row[$kol]) !== '') {
                $val = trim((string) $row[$kol]);
                if (function_exists('dekripsi_data')) {
                    $dec = trim((string) dekripsi_data($val));
                    if ($dec !== '') {
                        return $dec;
                    }
                }
                return $val;
            }
        }
        return '';
    }

    /**
     * Menarik satu biodata penduduk berdasarkan NIK 16 digit (dengan filter dusun aktif jika akun Kepala Dusun).
     */
    private function cariPendudukByNik($db, string $nik, ?int $filterDusun = null): ?array
    {
        $nikBersih = (string) preg_replace('/\D/', '', $nik);
        if (strlen($nikBersih) !== 16 || ! $db->tableExists('penduduk')) {
            return null;
        }

        $kolPenduduk = $db->getFieldNames('penduduk');
        $builder     = $db->table('penduduk p');

        if ($db->tableExists('dusun') && in_array('id_dusun', $kolPenduduk, true)) {
            $builder->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
        } else {
            $builder->select('p.*, NULL AS nama_dusun');
        }

        if ($filterDusun !== null && in_array('id_dusun', $kolPenduduk, true)) {
            $builder->where('p.id_dusun', $filterDusun);
        }

        $row = $builder->where('p.nik', $nikBersih)->get()->getRowArray();

        if (! $row) {
            $bCadangan = $db->table('penduduk p');
            if ($db->tableExists('dusun') && in_array('id_dusun', $kolPenduduk, true)) {
                $bCadangan->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
            } else {
                $bCadangan->select('p.*, NULL AS nama_dusun');
            }
            if ($filterDusun !== null && in_array('id_dusun', $kolPenduduk, true)) {
                $bCadangan->where('p.id_dusun', $filterDusun);
            }

            foreach ($bCadangan->get()->getResultArray() as $item) {
                $rawNik = (string) ($item['nik'] ?? '');
                $nikDec = function_exists('dekripsi_data')
                    ? (string) preg_replace('/\D/', '', (string) dekripsi_data($rawNik))
                    : (string) preg_replace('/\D/', '', $rawNik);

                if ($nikDec === $nikBersih) {
                    $row = $item;
                    break;
                }
            }
        }

        if (! $row) {
            return null;
        }

        $akunAda = $db->table('akun_warga')->where('nik', $nikBersih)->get()->getRowArray();

        return [
            'nik'             => $nikBersih,
            'nomor_kk'        => (string) preg_replace('/\D/', '', $this->bacaFieldPenduduk($row, ['nomor_kk', 'no_kk'])),
            'nama_lengkap'    => $this->bacaFieldPenduduk($row, ['nama_lengkap', 'nama']),
            'no_hp'           => $this->bacaFieldPenduduk($row, ['no_hp', 'telepon', 'no_telepon', 'hp']),
            'id_dusun'        => (int) ($row['id_dusun'] ?? 0),
            'nama_dusun'      => trim((string) ($row['nama_dusun'] ?? '')),
            'sudah_punya_akun' => (bool) $akunAda,
            'akun_id'         => $akunAda ? (int) $akunAda['id'] : 0,
        ];
    }

    /**
     * Endpoint AJAX pencarian penduduk untuk aktivasi akun warga.
     */
    public function cariWarga()
    {
        if (! $this->bolehAkses('lihat')) {
            return $this->response->setStatusCode(403)->setJSON(['hasil' => []]);
        }

        $db          = Database::connect();
        $this->pastikanTabelAkunWarga($db);

        $filterDusun = filter_dusun_aktif();
        $q           = trim((string) ($this->request->getGet('q') ?? ''));
        $nikExact    = (string) preg_replace('/\D/', '', (string) ($this->request->getGet('nik') ?? ''));

        if ($nikExact !== '') {
            $warga = $this->cariPendudukByNik($db, $nikExact, $filterDusun);
            return $this->response->setJSON(['hasil' => $warga ? [$warga] : []]);
        }

        if (mb_strlen($q, 'UTF-8') < 2 || ! $db->tableExists('penduduk')) {
            return $this->response->setJSON(['hasil' => []]);
        }

        $kolPenduduk = $db->getFieldNames('penduduk');
        $builder     = $db->table('penduduk p');

        if ($db->tableExists('dusun') && in_array('id_dusun', $kolPenduduk, true)) {
            $builder->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
        } else {
            $builder->select('p.*, NULL AS nama_dusun');
        }

        if ($filterDusun !== null && in_array('id_dusun', $kolPenduduk, true)) {
            $builder->where('p.id_dusun', $filterDusun);
        }
        if (in_array('status_dasar', $kolPenduduk, true)) {
            $builder->whereNotIn('p.status_dasar', ['MENINGGAL', 'Meninggal', 'PINDAH', 'Pindah', 'HILANG', 'Hilang']);
        }
        if (in_array('aktif', $kolPenduduk, true)) {
            $builder->where('p.aktif', 1);
        }

        $rows = $builder->groupStart()
            ->like('p.nik', $q)
            ->orLike('p.nama_lengkap', $q)
            ->groupEnd()
            ->orderBy('p.nama_lengkap', 'ASC')
            ->limit(15)
            ->get()
            ->getResultArray();

        if (empty($rows) && function_exists('dekripsi_data')) {
            $bCadangan = $db->table('penduduk p');
            if ($db->tableExists('dusun') && in_array('id_dusun', $kolPenduduk, true)) {
                $bCadangan->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
            } else {
                $bCadangan->select('p.*, NULL AS nama_dusun');
            }
            if ($filterDusun !== null && in_array('id_dusun', $kolPenduduk, true)) {
                $bCadangan->where('p.id_dusun', $filterDusun);
            }
            if (in_array('status_dasar', $kolPenduduk, true)) {
                $bCadangan->whereNotIn('p.status_dasar', ['MENINGGAL', 'Meninggal', 'PINDAH', 'Pindah', 'HILANG', 'Hilang']);
            }
            if (in_array('aktif', $kolPenduduk, true)) {
                $bCadangan->where('p.aktif', 1);
            }

            $needle = mb_strtolower($q, 'UTF-8');
            foreach ($bCadangan->get()->getResultArray() as $item) {
                $nikDec  = (string) preg_replace('/\D/', '', (string) dekripsi_data((string) ($item['nik'] ?? '')));
                $namaDec = (string) dekripsi_data((string) ($item['nama_lengkap'] ?? ''));

                if (str_contains($nikDec, $needle) || str_contains(mb_strtolower($namaDec, 'UTF-8'), $needle)) {
                    $rows[] = $item;
                    if (count($rows) >= 15) {
                        break;
                    }
                }
            }
        }

        $nikList = [];
        $mapped  = [];
        foreach ($rows as $r) {
            $nikVal = (string) preg_replace('/\D/', '', $this->bacaFieldPenduduk($r, ['nik']));
            if ($nikVal !== '') {
                $nikList[] = $nikVal;
            }
            $mapped[] = [
                'nik'          => $nikVal,
                'nomor_kk'     => (string) preg_replace('/\D/', '', $this->bacaFieldPenduduk($r, ['nomor_kk', 'no_kk'])),
                'nama_lengkap' => $this->bacaFieldPenduduk($r, ['nama_lengkap', 'nama']),
                'no_hp'        => $this->bacaFieldPenduduk($r, ['no_hp', 'telepon', 'no_telepon', 'hp']),
                'nama_dusun'   => trim((string) ($r['nama_dusun'] ?? '')),
            ];
        }

        $akunMap = [];
        if (! empty($nikList)) {
            foreach ($db->table('akun_warga')->whereIn('nik', $nikList)->get()->getResultArray() as $aw) {
                $akunMap[(string) $aw['nik']] = (int) $aw['id'];
            }
        }

        foreach ($mapped as &$m) {
            $m['sudah_punya_akun'] = isset($akunMap[$m['nik']]);
            $m['akun_id']          = $akunMap[$m['nik']] ?? 0;
        }
        unset($m);

        return $this->response->setJSON(['hasil' => $mapped]);
    }

    /**
     * Halaman utama Manajemen Akun Warga (/warga).
     */
    public function index()
    {
        if (! $this->bolehAkses('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Akun Warga.');
        }

        $db          = Database::connect();
        $this->pastikanTabelAkunWarga($db);

        $filterDusun  = filter_dusun_aktif();
        $filterStatus = trim((string) ($this->request->getGet('status') ?? 'semua'));
        $kataKunci    = trim((string) ($this->request->getGet('q') ?? ''));

        $adaPenduduk  = $db->tableExists('penduduk');
        $adaDusun     = $db->tableExists('dusun');

        $builder = $db->table('akun_warga w');
        if ($adaPenduduk) {
            if ($adaDusun) {
                $builder->select('w.*, p.id_dusun, d.nama_dusun')
                    ->join('penduduk p', 'p.nik = w.nik', 'left')
                    ->join('dusun d', 'd.id = p.id_dusun', 'left');
            } else {
                $builder->select('w.*, p.id_dusun, NULL AS nama_dusun')
                    ->join('penduduk p', 'p.nik = w.nik', 'left');
            }

            if ($filterDusun !== null) {
                $builder->where('p.id_dusun', $filterDusun);
            }
        } else {
            $builder->select('w.*, NULL AS id_dusun, NULL AS nama_dusun');
        }

        if ($filterStatus === 'aktif') {
            $builder->where('w.status_aktif', 1);
        } elseif ($filterStatus === 'nonaktif') {
            $builder->where('w.status_aktif', 0);
        }

        if ($kataKunci !== '') {
            $builder->groupStart()
                ->like('w.nama_lengkap', $kataKunci)
                ->orLike('w.nik', $kataKunci)
                ->orLike('w.nomor_kk', $kataKunci)
                ->groupEnd();
        }

        $daftarAkun = $builder
            ->orderBy('w.status_aktif', 'DESC')
            ->orderBy('w.id', 'DESC')
            ->get()
            ->getResultArray();

        $bStat = $db->table('akun_warga w');
        if ($adaPenduduk && $filterDusun !== null) {
            $bStat->join('penduduk p', 'p.nik = w.nik', 'inner')->where('p.id_dusun', $filterDusun);
        }
        $semuaAkun = $bStat->select('w.*')->get()->getResultArray();

        $totalAkun    = count($semuaAkun);
        $akunAktif    = 0;
        $akunNonaktif = 0;
        $pernahLogin  = 0;

        foreach ($semuaAkun as $ak) {
            if ((int) ($ak['status_aktif'] ?? 0) === 1) {
                $akunAktif++;
            } else {
                $akunNonaktif++;
            }
            if (! empty($ak['terakhir_login'])) {
                $pernahLogin++;
            }
        }

        $idUbah   = (int) ($this->request->getGet('ubah') ?? 0);
        $akunEdit = null;
        if ($idUbah > 0) {
            $qEdit = $db->table('akun_warga w')->where('w.id', $idUbah);
            if ($adaPenduduk && $filterDusun !== null) {
                $qEdit->join('penduduk p', 'p.nik = w.nik', 'inner')->where('p.id_dusun', $filterDusun);
            }
            $akunEdit = $qEdit->select('w.*')->get()->getRowArray();
        }

        return view('admin/akun/warga', [
            'judul_halaman' => 'Manajemen Akun Portal Warga',
            'sebutanDesa'   => pengaturan_desa('sebutan_desa', 'Gampong'),
            'daftarAkun'    => $daftarAkun,
            'akunEdit'      => $akunEdit,
            'filterStatus'  => $filterStatus,
            'kataKunci'     => $kataKunci,
            'ringkasan'     => [
                'total_akun'    => $totalAkun,
                'akun_aktif'    => $akunAktif,
                'akun_nonaktif' => $akunNonaktif,
                'pernah_login'  => $pernahLogin,
            ],
            'bolehTambah'   => $this->bolehAkses('tambah'),
            'bolehUbah'     => $this->bolehAkses('ubah'),
            'bolehHapus'    => $this->bolehAkses('hapus'),
        ]);
    }

    /**
     * Mengaktifkan akun warga baru atau mereset kata sandi & status akun warga.
     */
    public function simpan()
    {
        $idEdit = (int) ($this->request->getPost('id') ?? 0);
        if ($idEdit > 0 && ! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/akun-warga'))->with('error', 'Anda tidak memiliki hak akses mengubah akun warga.');
        }
        if ($idEdit === 0 && ! $this->bolehAkses('tambah')) {
            return redirect()->to(site_url('admin/akun-warga'))->with('error', 'Anda tidak memiliki hak akses mengaktifkan akun warga.');
        }

        $db          = Database::connect();
        $this->pastikanTabelAkunWarga($db);

        $filterDusun = filter_dusun_aktif();
        $nik         = (string) preg_replace('/\D/', '', (string) ($this->request->getPost('nik') ?? ''));
        $nomorKk     = (string) preg_replace('/\D/', '', (string) ($this->request->getPost('nomor_kk') ?? ''));
        $namaLengkap = trim((string) ($this->request->getPost('nama_lengkap') ?? ''));
        $noHp        = (string) preg_replace('/[^0-9+\-\s]/', '', trim((string) ($this->request->getPost('no_hp') ?? '')));
        $password    = (string) ($this->request->getPost('password') ?? '');
        $statusAktif = (int) ($this->request->getPost('status_aktif') ?? 1) === 1 ? 1 : 0;

        if (strlen($nik) !== 16) {
            return redirect()->back()->withInput()->with('error', 'NIK warga wajib diisi lengkap 16 digit angka.');
        }

        $wargaPenduduk = $this->cariPendudukByNik($db, $nik, $filterDusun);
        if ($filterDusun !== null && ! $wargaPenduduk) {
            return redirect()->back()->withInput()->with('error', 'NIK warga tersebut tidak terdaftar pada wilayah dusun Anda.');
        }

        if ($namaLengkap === '' && $wargaPenduduk) {
            $namaLengkap = $wargaPenduduk['nama_lengkap'];
        }
        if ($nomorKk === '' && $wargaPenduduk) {
            $nomorKk = $wargaPenduduk['nomor_kk'];
        }
        if ($noHp === '' && $wargaPenduduk) {
            $noHp = $wargaPenduduk['no_hp'];
        }

        if ($namaLengkap === '') {
            return redirect()->back()->withInput()->with('error', 'Nama lengkap warga wajib diisi.');
        }

        $cekNikDuplikat = $db->table('akun_warga')
            ->where('nik', $nik)
            ->where('id !=', $idEdit)
            ->countAllResults() > 0;

        if ($cekNikDuplikat) {
            return redirect()->back()->withInput()->with('error', 'Akun portal untuk NIK ' . $nik . ' sudah terdaftar. Gunakan tombol Ubah / Reset Sandi pada daftar.');
        }

        if ($idEdit === 0 && strlen($password) < 6) {
            return redirect()->back()->withInput()->with('error', 'Kata sandi awal minimal 6 karakter.');
        }
        if ($idEdit > 0 && $password !== '' && strlen($password) < 6) {
            return redirect()->back()->withInput()->with('error', 'Kata sandi baru minimal 6 karakter.');
        }

        $sekarang = date('Y-m-d H:i:s');
        $payload  = [
            'nik'          => $nik,
            'nomor_kk'     => $nomorKk !== '' ? $nomorKk : null,
            'nama_lengkap' => $namaLengkap,
            'no_hp'        => $noHp !== '' ? $noHp : null,
            'status_aktif' => $statusAktif,
            'updated_at'   => $sekarang,
        ];

        if ($password !== '') {
            $payload['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if ($idEdit > 0) {
            $db->table('akun_warga')->where('id', $idEdit)->update($payload);
            return redirect()->to(site_url('admin/akun-warga'))
                ->with('sukses', 'Akun portal warga atas nama ' . $namaLengkap . ' berhasil diperbarui.');
        }

        $payload['created_at'] = $sekarang;
        $db->table('akun_warga')->insert($payload);

        return redirect()->to(site_url('admin/akun-warga'))
            ->with('sukses', 'Akun portal warga untuk ' . $namaLengkap . ' (NIK: ' . $nik . ') berhasil diaktifkan.');
    }

    /**
     * Mengubah status aktif / blokir akun warga secara cepat.
     */
    public function toggleStatus(int $id)
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/akun-warga'))->with('error', 'Anda tidak memiliki hak akses mengubah status akun warga.');
        }

        $db          = Database::connect();
        $this->pastikanTabelAkunWarga($db);

        $akun = $db->table('akun_warga')->where('id', $id)->get()->getRowArray();
        if (! $akun) {
            return redirect()->to(site_url('admin/akun-warga'))->with('error', 'Data akun warga tidak ditemukan.');
        }

        $filterDusun = filter_dusun_aktif();
        if ($filterDusun !== null && ! $this->cariPendudukByNik($db, (string) $akun['nik'], $filterDusun)) {
            return redirect()->to(site_url('admin/akun-warga'))->with('error', 'Warga tersebut berada di luar wilayah dusun Anda.');
        }

        $statusBaru = (int) ($akun['status_aktif'] ?? 0) === 1 ? 0 : 1;
        $db->table('akun_warga')->where('id', $id)->update([
            'status_aktif' => $statusBaru,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/akun-warga'))
            ->with('sukses', 'Status akun warga ' . $akun['nama_lengkap'] . ' diubah menjadi ' . ($statusBaru === 1 ? 'Aktif' : 'Nonaktif') . '.');
    }

    /**
     * Menghapus akun portal warga.
     */
    public function hapus(int $id)
    {
        if (! $this->bolehAkses('hapus')) {
            return redirect()->to(site_url('admin/akun-warga'))->with('error', 'Anda tidak memiliki hak akses menghapus akun warga.');
        }

        $db          = Database::connect();
        $this->pastikanTabelAkunWarga($db);

        $akun = $db->table('akun_warga')->where('id', $id)->get()->getRowArray();
        if (! $akun) {
            return redirect()->to(site_url('admin/akun-warga'))->with('error', 'Data akun warga tidak ditemukan.');
        }

        $filterDusun = filter_dusun_aktif();
        if ($filterDusun !== null && ! $this->cariPendudukByNik($db, (string) $akun['nik'], $filterDusun)) {
            return redirect()->to(site_url('admin/akun-warga'))->with('error', 'Warga tersebut berada di luar wilayah dusun Anda.');
        }

        $db->table('akun_warga')->where('id', $id)->delete();

        return redirect()->to(site_url('admin/akun-warga'))
            ->with('sukses', 'Akun portal warga ' . $akun['nama_lengkap'] . ' berhasil dihapus.');
    }
}
