<?php

namespace App\Console\Commands;

use App\Models\ConfiguracionSistema;
use App\Services\ServicioTasaCambioApi;
use Illuminate\Console\Command;

class ActualizarTasaBcvCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tasa:actualizar-bcv {--force : Forzar la sincronización sin importar el modo o fecha previa}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Consulta y actualiza automáticamente la cotización oficial del dólar BCV vía API';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $forzar = (bool) $this->option('force');

        // Si no se fuerza, revisar si la configuración permite actualización automática
        if (!$forzar) {
            $modo = ConfiguracionSistema::modoTasaCambio();
            $auto = ConfiguracionSistema::debeAutoActualizarTasa();

            if ($modo !== 'api' && !$auto) {
                $this->info('El sistema está configurado en MODO MANUAL de tasa. Use --force si desea forzar la consulta API.');
                return Command::SUCCESS;
            }
        }

        $this->info('Consultando cotización oficial del BCV desde API...');

        $resultado = ServicioTasaCambioApi::sincronizarTasaBcv(null, $forzar);

        if ($resultado['exito']) {
            $this->info('✔ ' . $resultado['mensaje']);
            $this->table(
                ['Moneda Origen', 'Moneda Destino', 'Tasa Anterior', 'Nueva Tasa', 'Fuente'],
                [
                    ['USD', 'VES', ($resultado['tasa_anterior'] ?? '-') . ' Bs.', $resultado['tasa'] . ' Bs.', $resultado['fuente']]
                ]
            );
            return Command::SUCCESS;
        }

        $this->error('✖ Error al sincronizar tasa: ' . $resultado['mensaje']);
        return Command::FAILURE;
    }
}
