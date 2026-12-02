<?php
$urlFavicon = favicon_desa();
$pathBersih = strtolower(strtok($urlFavicon, '?') ?: '');
$tipeMime   = match (true) {
    str_ends_with($pathBersih, '.svg')  => 'image/svg+xml',
    str_ends_with($pathBersih, '.ico')  => 'image/x-icon',
    str_ends_with($pathBersih, '.jpg'),
    str_ends_with($pathBersih, '.jpeg') => 'image/jpeg',
    str_ends_with($pathBersih, '.webp') => 'image/webp',
    default                             => 'image/png',
};
?>
<link rel="icon" type="<?= esc($tipeMime) ?>" href="<?= esc($urlFavicon) ?>">
<link rel="shortcut icon" type="<?= esc($tipeMime) ?>" href="<?= esc($urlFavicon) ?>">
<link rel="apple-touch-icon" href="<?= esc($urlFavicon) ?>">
