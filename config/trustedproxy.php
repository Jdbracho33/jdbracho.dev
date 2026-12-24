<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Proxies Confiables (Nginx / Cloudflare / Balanceador)
    |--------------------------------------------------------------------------
    |
    | Define TRUSTED_PROXIES en .env (p. ej. "127.0.0.1,172.16.0.0/12" o "*"
    | solo si la red de entrada está aislada al balanceador/proxy inverso).
    |
    */
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
