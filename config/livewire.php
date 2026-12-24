<?php

return [

    'class_namespace' => 'App\\Livewire',

    'view_path' => resource_path('views/livewire'),

    'layout' => 'components.layouts.publico',

    'lazy_placeholder' => null,

    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_UPLOAD_DISK', 'local'),
        // Alineado con el límite máximo de paquetes distribuibles (100 MB en GestionProgramas)
        // y videos de academia (50 MB en GestionCursos). Cada componente aplica sus reglas específicas.
        'rules' => ['required', 'file', 'max:102400'],
        'directory' => null,
        'middleware' => 'throttle:20,1',
        // SVG excluido deliberadamente de vistas previas temporales para mitigar XSS
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 15,
        'cleanup' => true,
    ],

    'render_on_redirect' => false,

    'legacy_model_binding' => false,

    'inject_assets' => true,

    'navigate' => [
        'show_progress_bar' => true,
        'progress_bar_color' => '#4f46e5',
    ],

    'inject_morph_markers' => true,

    'smart_wire_keys' => false,

    'pagination_theme' => 'tailwind',

    'release_token' => 'a',

];
