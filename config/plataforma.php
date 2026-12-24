<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Disco de Almacenamiento para Paquetes Distribuibles
    |--------------------------------------------------------------------------
    |
    | Por defecto usa 'local' (storage/app/private) con soporte HTTP Range.
    | En producción escalable puede apuntarse a 's3' (AWS S3 / Cloudflare R2)
    | para emitir URLs firmadas temporales sin saturar PHP-FPM.
    |
    */
    'disco_programas' => env('PROGRAMAS_STORAGE_DISK', 'local'),

    'url_temporal_minutos' => max(1, (int) env('PROGRAMAS_URL_TEMPORAL_MIN', 10)),
];
