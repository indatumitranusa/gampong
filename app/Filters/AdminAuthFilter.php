<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('admin_logged_in')) {
            return redirect()->to('/admin/login')->with('error', 'Silakan masuk menggunakan akun perangkat desa terlebih dahulu.');
        }

        // Pemeriksaan hak akses modul & aksi jika parameter rute disertakan
        if (! empty($arguments)) {
            $modul = $arguments[0] ?? '';
            $aksi  = $arguments[1] ?? 'lihat';

            if ($modul !== '' && ! punya_akses($modul, $aksi)) {
                if ($request->isAJAX()) {
                    return service('response')->setStatusCode(403)->setJSON([
                        'status' => false,
                        'pesan'  => 'Otoritas akun Anda tidak memiliki izin untuk aksi ini.',
                    ]);
                }
                return redirect()->to('/admin/dashboard')->with('error', 'Otoritas akun Anda tidak memiliki izin untuk mengakses tindakan tersebut.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
