<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use DateTimeInterface;

class Cookie extends BaseConfig
{
    public string $prefix = 'desa_';

    public $expires = 3600;

    public string $path = '/';

    public string $domain = '';

    public bool $secure = true;

    public bool $httponly = true;

    public string $samesite = 'Lax';

    public bool $raw = false;
}
