<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Programación de actualización automática de la tasa BCV (ejecuta a las 17:30 cuando el BCV publica la tasa del día siguiente)
Schedule::command('tasa:actualizar-bcv')
    ->dailyAt('17:30')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/tasa-bcv.log'));

// Mantenimiento y compactación física de base de datos (semanal los domingos a las 02:00 am)
Schedule::command('erp:compactar-bd --dias-auditoria=90 --dias-sesiones=7')
    ->weeklyOn(0, '02:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/compactar-bd.log'));

