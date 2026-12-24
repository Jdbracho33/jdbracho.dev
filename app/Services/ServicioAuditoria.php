<?php

namespace App\Services;

use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;

/**
 * Bitácora inmutable de eventos administrativos y de seguridad.
 */
class ServicioAuditoria
{
    /**
     * @param  array<string, mixed>|null  $cambios
     */
    public static function registrar(
        string $accion,
        string $descripcion,
        ?string $entidadTipo = null,
        ?int $entidadId = null,
        ?array $cambios = null,
        ?Usuario $actor = null
    ): RegistroAuditoria {
        $usuario = $actor ?? (Auth::user() instanceof Usuario ? Auth::user() : null);
        $req = app()->bound('request') ? request() : null;

        return RegistroAuditoria::query()->create([
            'usuario_id' => $usuario?->id,
            'accion' => mb_substr(trim($accion), 0, 80),
            'entidad_tipo' => $entidadTipo !== null ? mb_substr($entidadTipo, 0, 120) : null,
            'entidad_id' => $entidadId,
            'descripcion' => mb_substr(trim($descripcion), 0, 255),
            'cambios_json' => $cambios,
            'direccion_ip' => $req?->ip(),
            'agente_usuario' => $req ? mb_substr((string) $req->userAgent(), 0, 290) : 'cli',
            'created_at' => now(),
        ]);
    }
}
