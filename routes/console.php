<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Muestra una frase inspiradora en consola');

Schedule::command('plataforma:mantenimiento --estricto')
    ->dailyAt('03:30')
    ->withoutOverlapping(60)
    ->onOneServer();

Schedule::command('plataforma:actualizar-tasa-bcv')
    ->everyFifteenMinutes()
    ->withoutOverlapping(10)
    ->onOneServer();
