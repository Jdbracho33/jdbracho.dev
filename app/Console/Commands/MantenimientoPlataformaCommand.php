<?php

namespace App\Console\Commands;

use App\Models\VersionPrograma;
use App\Services\ServicioAuditoria;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MantenimientoPlataformaCommand extends Command
{
    protected $signature = 'plataforma:mantenimiento
        {--horas=24 : Antigüedad mínima en horas para depurar archivos temporales de Livewire}
        {--estricto : Retorna código de error si se detectan paquetes faltantes o con SHA-256 corrupto}';

    protected $description = 'Limpia temporales de subida Livewire, purga sesiones expiradas y verifica integridad SHA-256 de paquetes locales.';

    public function handle(): int
    {
        $horas = max(1, (int) $this->option('horas'));
        $corteTemporal = now()->subHours($horas)->timestamp;

        // 1. Depurar temporales antiguos de Livewire
        $discoTemp = (string) (config('livewire.temporary_file_upload.disk') ?: config('filesystems.default', 'local'));
        $dirTemp = (string) (config('livewire.temporary_file_upload.directory') ?: 'livewire-tmp');
        $temporalesEliminados = 0;

        try {
            $storageTemp = Storage::disk($discoTemp);
            if ($storageTemp->exists($dirTemp)) {
                foreach ($storageTemp->allFiles($dirTemp) as $archivo) {
                    try {
                        if ($storageTemp->lastModified($archivo) < $corteTemporal) {
                            $storageTemp->delete($archivo);
                            $temporalesEliminados++;
                        }
                    } catch (\Throwable) {
                        // Archivo eliminado concurrentemente por Livewire
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->warn('No se pudo revisar el directorio temporal de Livewire: '.$e->getMessage());
        }

        // 2. Purgar sesiones expiradas en BD (solo si el driver activo es database)
        $sesionesPurgadas = 0;
        if (config('session.driver') === 'database') {
            $tablaSesiones = (string) config('session.table', 'sessions');
            if (Schema::hasTable($tablaSesiones)) {
                $expiraEn = now()->subMinutes((int) config('session.lifetime', 120))->timestamp;
                $sesionesPurgadas = DB::table($tablaSesiones)
                    ->where('last_activity', '<', $expiraEn)
                    ->delete();
            }
        }

        // 3. Verificar integridad SHA-256 de paquetes de software almacenados (programas y releases)
        $discoProgramas = (string) config('plataforma.disco_programas', 'local');
        $verificados = 0;
        $sinHashORemotos = 0;
        $faltantes = 0;
        $corruptos = 0;

        $versiones = VersionPrograma::query()
            ->whereNotNull('ruta_archivo_local')
            ->where('ruta_archivo_local', '!=', '')
            ->get(['id', 'programa_id', 'numero_version', 'ruta_archivo_local', 'hash_sha256']);

        foreach ($versiones as $version) {
            $rutaCruda = ltrim(str_replace('\\', '/', trim((string) $version->ruta_archivo_local)), '/');
            if ($rutaCruda === '' || str_contains($rutaCruda, "\0") || preg_match('#(^|/)\.\.(/|$)#', $rutaCruda) === 1) {
                $corruptos++;
                $this->error("Ruta inválida detectada: versión #{$version->id} ({$version->numero_version})");

                continue;
            }

            if (! Storage::disk($discoProgramas)->exists($rutaCruda)) {
                $faltantes++;
                $this->warn("Archivo faltante: versión #{$version->id} ({$version->numero_version}) -> {$rutaCruda}");

                continue;
            }

            $discoEncontrado = $discoProgramas;

            $driverEncontrado = (string) config("filesystems.disks.{$discoEncontrado}.driver", 'local');
            $hashEsperado = strtolower(trim((string) ($version->hash_sha256 ?? '')));

            if ($hashEsperado !== '' && $driverEncontrado === 'local') {
                $raizReal = realpath(Storage::disk($discoEncontrado)->path(''));
                $rutaAbsoluta = realpath(Storage::disk($discoEncontrado)->path($rutaCruda));
                if ($raizReal === false || $rutaAbsoluta === false || ! is_file($rutaAbsoluta) || ! str_starts_with($rutaAbsoluta, $raizReal.DIRECTORY_SEPARATOR)) {
                    $corruptos++;
                    $this->error("Ruta fuera del disco permitido: versión #{$version->id} ({$version->numero_version})");

                    continue;
                }

                $hashReal = hash_file('sha256', $rutaAbsoluta);
                if (! is_string($hashReal) || ! hash_equals($hashEsperado, strtolower($hashReal))) {
                    $corruptos++;
                    $this->error("Hash SHA-256 alterado: versión #{$version->id} ({$version->numero_version})");

                    continue;
                }

                $verificados++;

                continue;
            }

            $sinHashORemotos++;
        }

        $resumen = [
            'temporales_eliminados' => $temporalesEliminados,
            'sesiones_purgadas' => $sesionesPurgadas,
            'paquetes_verificados' => $verificados,
            'paquetes_sin_hash_o_remotos' => $sinHashORemotos,
            'paquetes_faltantes' => $faltantes,
            'paquetes_corruptos' => $corruptos,
        ];

        ServicioAuditoria::registrar(
            'mantenimiento.ejecutado',
            "Mantenimiento automático: {$temporalesEliminados} temp, {$sesionesPurgadas} sesiones, {$verificados} SHA-256 OK, {$sinHashORemotos} sin hash/remotos, {$faltantes} faltantes, {$corruptos} corruptos.",
            null,
            null,
            $resumen
        );

        $this->info('Mantenimiento de plataforma completado:');
        $this->line(" - Temporales Livewire purgados: {$temporalesEliminados}");
        $this->line(" - Sesiones expiradas eliminadas: {$sesionesPurgadas}");
        $this->line(" - Paquetes SHA-256 íntegros: {$verificados} | Sin hash/remotos: {$sinHashORemotos} | Faltantes: {$faltantes} | Corruptos: {$corruptos}");

        if ($this->option('estricto') && ($faltantes > 0 || $corruptos > 0)) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
