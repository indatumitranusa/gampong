<?php

namespace App\Controllers;

use Config\Database;
use Config\Services;

class AuthController extends BaseController
{
    public function loginWarga()
    {
        if ((int) pengaturan_desa('mode_pemeliharaan', 0) === 1) {
            return redirect()->to('/pemeliharaan');
        }

        if (session()->get('warga_logged_in')) {
            return redirect()->to('/warga/beranda');
        }

        return view('auth/login_warga');
    }

    public function prosesLoginWarga()
    {
        if ((int) pengaturan_desa('mode_pemeliharaan', 0) === 1) {
            return redirect()->to('/pemeliharaan');
        }

        $throttler = Services::throttler();
        $ipAman    = str_replace([':', '.'], '_', $this->request->getIPAddress());

        if ($throttler->check('login_warga_' . $ipAman, 5, MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan masuk. Silakan tunggu 1 menit sebelum mencoba kembali.');
        }

        $nik      = preg_replace('/\D/', '', (string) $this->request->getPost('nik'));
        $password = (string) $this->request->getPost('password');

        if (strlen($nik) !== 16 || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Masukkan 16 digit NIK dan kata sandi dengan benar.');
        }

        $db    = Database::connect();
        $warga = $db->table('akun_warga')->where('nik', $nik)->get()->getRowArray();

        if (! $warga || ! password_verify($password, $warga['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'NIK atau kata sandi tidak sesuai.');
        }

        if ((int) $warga['status_aktif'] !== 1) {
            return redirect()->back()->withInput()->with('error', 'Akun Anda belum aktif atau sedang dinonaktifkan. Silakan hubungi kantor ' . strtolower(pengaturan_desa('sebutan_desa', 'Desa')) . '.');
        }

        $db->table('akun_warga')->where('id', $warga['id'])->update([
            'terakhir_login' => date('Y-m-d H:i:s'),
        ]);

        session()->regenerate(true);
        session()->set([
            'warga_logged_in' => true,
            'warga_data'      => [
                'id'           => $warga['id'],
                'nik'          => $warga['nik'],
                'nomor_kk'     => $warga['nomor_kk'],
                'nama_lengkap' => $warga['nama_lengkap'],
            ],
        ]);

        return redirect()->to('/warga/beranda');
    }

    public function loginAdmin()
    {
        if (session()->get('admin_logged_in')) {
            return redirect()->to('/admin/dashboard');
        }

        return view('auth/login_admin');
    }

    public function prosesLoginAdmin()
    {
        $throttler = Services::throttler();
        $ipAman    = str_replace([':', '.'], '_', $this->request->getIPAddress());

        if ($throttler->check('login_admin_' . $ipAman, 5, MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan masuk. Silakan tunggu 1 menit sebelum mencoba kembali.');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if ($username === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Username dan kata sandi wajib diisi.');
        }

        $db    = Database::connect();
        $admin = $db->table('akun_perangkat')
            ->select('akun_perangkat.*, dusun.nama_dusun')
            ->join('dusun', 'dusun.id = akun_perangkat.id_dusun', 'left')
            ->where('akun_perangkat.username', $username)
            ->get()
            ->getRowArray();

        if (! $admin || ! password_verify($password, $admin['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Username atau kata sandi tidak sesuai.');
        }

        if ((int) $admin['status_aktif'] !== 1) {
            return redirect()->back()->withInput()->with('error', 'Akun perangkat ini berstatus nonaktif.');
        }

        $db->table('akun_perangkat')->where('id', $admin['id'])->update([
            'terakhir_login' => date('Y-m-d H:i:s'),
        ]);

        $hakAkses = json_decode((string) $admin['hak_akses'], true);

        session()->regenerate(true);
        session()->set([
            'admin_logged_in' => true,
            'admin_data'      => [
                'id'           => $admin['id'],
                'nama_lengkap' => $admin['nama_lengkap'],
                'username'     => $admin['username'],
                'jabatan'      => $admin['jabatan'],
                'super_admin'  => (int) $admin['super_admin'],
                'id_dusun'     => $admin['id_dusun'],
                'nama_dusun'   => $admin['nama_dusun'],
                'hak_akses'    => is_array($hakAkses) ? $hakAkses : [],
            ],
        ]);

        return redirect()->to('/admin/dashboard');
    }

    public function logoutWarga()
    {
        session()->remove(['warga_logged_in', 'warga_data']);
        session()->regenerate(true);
        return redirect()->to('/login')->with('sukses', 'Anda telah keluar dari portal layanan warga.');
    }

    public function logoutAdmin()
    {
        session()->remove(['admin_logged_in', 'admin_data']);
        session()->regenerate(true);
        return redirect()->to('/admin/login')->with('sukses', 'Anda telah keluar dari sistem administrasi.');
    }

    public function pemeliharaan()
    {
        return view('pemeliharaan');
    }
}
