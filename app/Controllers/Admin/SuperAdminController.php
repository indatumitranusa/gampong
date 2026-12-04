<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class SuperAdminController extends BaseController
{
    /**
     * Memastikan pengguna yang mengakses adalah Super Administrator aktif.
     */
    private function cekSuperAdmin(): ?array
    {
        $adminLogin = perangkat_login() ?? [];
        if ((int) ($adminLogin['super_admin'] ?? 0) !== 1) {
            return null;
        }
        return $adminLogin;
    }

    /**
     * Halaman pengelolaan kredensial Super Administrator.
     */
    public function index()
    {
        $adminLogin = $this->cekSuperAdmin();
        if (! $adminLogin) {
            return redirect()->to(site_url('admin/dashboard'))
                ->with('error', 'Halaman ini hanya dapat diakses oleh Super Administrator.');
        }

        $db         = Database::connect();
        $daftarAkun = $db->table('akun_perangkat')
            ->where('super_admin', 1)
            ->orderBy('status_aktif', 'DESC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $totalAkun    = count($daftarAkun);
        $akunAktif    = 0;
        $akunNonaktif = 0;
        foreach ($daftarAkun as $ak) {
            if ((int) ($ak['status_aktif'] ?? 0) === 1) {
                $akunAktif++;
            } else {
                $akunNonaktif++;
            }
        }

        $idUbah   = (int) ($this->request->getGet('ubah') ?? 0);
        $akunEdit = null;
        if ($idUbah > 0) {
            $akunEdit = $db->table('akun_perangkat')
                ->where('id', $idUbah)
                ->where('super_admin', 1)
                ->get()
                ->getRowArray();
        }

        return view('admin/akun/super_admin', [
            'judul_halaman'   => 'Akun Super Administrator',
            'sebutanDesa'     => pengaturan_desa('sebutan_desa', 'Gampong'),
            'daftarAkun'      => $daftarAkun,
            'akunEdit'        => $akunEdit,
            'idLoginSekarang' => (int) ($adminLogin['id'] ?? 0),
            'ringkasan'       => [
                'total_akun'    => $totalAkun,
                'akun_aktif'    => $akunAktif,
                'akun_nonaktif' => $akunNonaktif,
            ],
        ]);
    }

    /**
     * Membuat akun Super Admin baru atau memperbarui kredensial Super Admin yang ada.
     */
    public function simpan()
    {
        $adminLogin = $this->cekSuperAdmin();
        if (! $adminLogin) {
            return redirect()->to(site_url('admin/dashboard'))
                ->with('error', 'Anda tidak memiliki otoritas mengelola Akun Super Admin.');
        }

        $db      = Database::connect();
        $idLogin = (int) ($adminLogin['id'] ?? 0);
        $idEdit  = (int) ($this->request->getPost('id') ?? 0);

        $akunLama = null;
        if ($idEdit > 0) {
            $akunLama = $db->table('akun_perangkat')
                ->where('id', $idEdit)
                ->where('super_admin', 1)
                ->get()
                ->getRowArray();

            if (! $akunLama) {
                return redirect()->to(site_url('admin/super-admin'))
                    ->with('error', 'Data akun Super Admin tidak ditemukan.');
            }
        }

        $nik         = (string) preg_replace('/\D/', '', (string) ($this->request->getPost('nik') ?? ''));
        $namaLengkap = trim((string) ($this->request->getPost('nama_lengkap') ?? ''));
        $jabatan     = trim((string) ($this->request->getPost('jabatan') ?? 'Super Administrator'));
        $username    = strtolower(trim((string) ($this->request->getPost('username') ?? '')));
        $password    = (string) ($this->request->getPost('password') ?? '');
        $statusAktif = (int) ($this->request->getPost('status_aktif') ?? 1) === 1 ? 1 : 0;

        if ($jabatan === '') {
            $jabatan = 'Super Administrator';
        }

        if ($nik !== '' && strlen($nik) !== 16) {
            return redirect()->back()->withInput()->with('error', 'NIK harus terdiri dari 16 digit angka atau dikosongkan.');
        }

        if ($namaLengkap === '') {
            return redirect()->back()->withInput()->with('error', 'Nama lengkap pemegang akun Super Admin wajib diisi.');
        }

        if (! preg_match('/^[a-z0-9._]{4,40}$/', $username)) {
            return redirect()->back()->withInput()->with('error', 'Username harus 4–40 karakter huruf kecil, angka, titik, atau garis bawah tanpa spasi.');
        }

        $cekUsername = $db->table('akun_perangkat')
            ->where('LOWER(username)', $username)
            ->where('id !=', $idEdit)
            ->countAllResults() > 0;

        if ($cekUsername) {
            return redirect()->back()->withInput()->with('error', 'Username "' . $username . '" sudah digunakan oleh akun lain.');
        }

        if ($idEdit === 0 && strlen($password) < 6) {
            return redirect()->back()->withInput()->with('error', 'Kata sandi awal minimal 6 karakter.');
        }

        if ($idEdit > 0 && $password !== '' && strlen($password) < 6) {
            return redirect()->back()->withInput()->with('error', 'Kata sandi baru minimal 6 karakter.');
        }

        if ($idEdit > 0 && $idEdit === $idLogin && $statusAktif === 0) {
            return redirect()->back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan akun Super Admin Anda sendiri.');
        }

        // Pastikan minimal tersisa satu Super Admin aktif
        if ($idEdit > 0 && $statusAktif === 0) {
            $jumlahAktifLain = $db->table('akun_perangkat')
                ->where('super_admin', 1)
                ->where('status_aktif', 1)
                ->where('id !=', $idEdit)
                ->countAllResults();

            if ($jumlahAktifLain < 1) {
                return redirect()->back()->withInput()->with('error', 'Sistem wajib memiliki minimal satu akun Super Admin aktif.');
            }
        }

        $sekarang = date('Y-m-d H:i:s');
        $payload  = [
            'nik'          => $nik !== '' ? $nik : null,
            'nama_lengkap' => $namaLengkap,
            'username'     => $username,
            'jabatan'      => $jabatan,
            'id_dusun'     => null,
            'super_admin'  => 1,
            'status_aktif' => $statusAktif,
            'updated_at'   => $sekarang,
        ];

        if ($password !== '') {
            $payload['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if ($idEdit > 0) {
            $db->table('akun_perangkat')->where('id', $idEdit)->update($payload);

            if ($idEdit === $idLogin) {
                $sesiBaru                 = $adminLogin;
                $sesiBaru['nama_lengkap'] = $namaLengkap;
                $sesiBaru['username']     = $username;
                $sesiBaru['jabatan']      = $jabatan;
                session()->set('admin_data', $sesiBaru);
            }

            return redirect()->to(site_url('admin/super-admin'))
                ->with('sukses', 'Akun Super Admin ' . $namaLengkap . ' berhasil diperbarui.');
        }

        $payload['hak_akses']  = null;
        $payload['created_at'] = $sekarang;
        $db->table('akun_perangkat')->insert($payload);

        return redirect()->to(site_url('admin/super-admin'))
            ->with('sukses', 'Akun Super Admin baru (' . $username . ') berhasil ditambahkan.');
    }

    /**
     * Mengubah status aktif Super Admin lain dengan proteksi minimal 1 akun aktif.
     */
    public function toggleStatus(int $id)
    {
        $adminLogin = $this->cekSuperAdmin();
        if (! $adminLogin) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Akses ditolak.');
        }

        $db      = Database::connect();
        $idLogin = (int) ($adminLogin['id'] ?? 0);

        $akun = $db->table('akun_perangkat')->where('id', $id)->where('super_admin', 1)->get()->getRowArray();
        if (! $akun) {
            return redirect()->to(site_url('admin/super-admin'))->with('error', 'Akun Super Admin tidak ditemukan.');
        }

        if ($id === $idLogin) {
            return redirect()->to(site_url('admin/super-admin'))->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang dipakai masuk.');
        }

        $statusBaru = (int) ($akun['status_aktif'] ?? 0) === 1 ? 0 : 1;
        if ($statusBaru === 0) {
            $aktifLain = $db->table('akun_perangkat')
                ->where('super_admin', 1)
                ->where('status_aktif', 1)
                ->where('id !=', $id)
                ->countAllResults();

            if ($aktifLain < 1) {
                return redirect()->to(site_url('admin/super-admin'))->with('error', 'Minimal satu akun Super Admin harus tetap aktif.');
            }
        }

        $db->table('akun_perangkat')->where('id', $id)->update([
            'status_aktif' => $statusBaru,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/super-admin'))
            ->with('sukses', 'Status Super Admin ' . $akun['nama_lengkap'] . ' diubah menjadi ' . ($statusBaru === 1 ? 'Aktif' : 'Nonaktif') . '.');
    }

    /**
     * Menghapus akun Super Admin cadangan (selain akun sendiri dan minimal menyisakan 1 akun).
     */
    public function hapus(int $id)
    {
        $adminLogin = $this->cekSuperAdmin();
        if (! $adminLogin) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Akses ditolak.');
        }

        $db      = Database::connect();
        $idLogin = (int) ($adminLogin['id'] ?? 0);

        $akun = $db->table('akun_perangkat')->where('id', $id)->where('super_admin', 1)->get()->getRowArray();
        if (! $akun) {
            return redirect()->to(site_url('admin/super-admin'))->with('error', 'Akun Super Admin tidak ditemukan.');
        }

        if ($id === $idLogin) {
            return redirect()->to(site_url('admin/super-admin'))->with('error', 'Anda tidak dapat menghapus akun Super Admin Anda sendiri.');
        }

        $totalSuper = $db->table('akun_perangkat')->where('super_admin', 1)->countAllResults();
        if ($totalSuper <= 1) {
            return redirect()->to(site_url('admin/super-admin'))->with('error', 'Tidak dapat menghapus satu-satunya akun Super Admin yang tersisa.');
        }

        $db->table('akun_perangkat')->where('id', $id)->delete();

        return redirect()->to(site_url('admin/super-admin'))
            ->with('sukses', 'Akun Super Admin ' . $akun['nama_lengkap'] . ' berhasil dihapus.');
    }
}
