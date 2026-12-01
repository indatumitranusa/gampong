<?php

namespace App\Controllers\Warga;

use App\Controllers\BaseController;

class BerandaController extends BaseController
{
    public function index()
    {
        return view('warga/beranda');
    }
}
