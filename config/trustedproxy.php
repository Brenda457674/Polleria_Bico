<?php

$proxies = trim((string) env('TRUSTED_PROXIES', ''));

return [
    /*
    |--------------------------------------------------------------------------
    | Proxies de confianza
    |--------------------------------------------------------------------------
    |
    | Define las direcciones IP o subredes CIDR de proxies inversos confiables
    | (ej. Nginx en Docker). Si está vacío (null), no se confía en cabeceras
    | X-Forwarded-* de clientes directos.
    |
    */
    'proxies' => $proxies === '' ? null : $proxies,
];
