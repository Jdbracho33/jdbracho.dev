<?php

namespace App\Console\Commands;

use App\Services\ServicioTasaBcv;
use Illuminate\Console\Command;

class ActualizarTasaBcvCommand extends Command
{
    protected $signature = 'plataforma:actualizar-tasa-bcv {--forzar : Ignora el intervalo configurado y consulta la API ahora mismo}';

    protected $description = 'Actualiza la tasa referencial USD/Bs. desde la API BCV configurada en el panel administrativo.';

    public function handle(ServicioTasaBcv $servicio): int
    {
        $resultado = $servicio->sincronizar(forzar: (bool) $this->option('forzar'));

        if (! empty($resultado['omitida'])) {
            $this->line($resultado['mensaje']);

            return self::SUCCESS;
        }

        if ($resultado['ok']) {
            $this->info($resultado['mensaje']);

            return self::SUCCESS;
        }

        $this->error($resultado['mensaje']);

        return self::FAILURE;
    }
}
