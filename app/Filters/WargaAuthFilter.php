<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class WargaAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if ((int) pengaturan_desa('mode_pemeliharaan', 0) === 1) {
            return redirect()->to('/pemeliharaan');
        }

        if (! session()->get('warga_logged_in')) {
            return redirect()->to('/login')->with('error', 'Silakan masuk menggunakan 16 digit NIK dan kata sandi Anda.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
