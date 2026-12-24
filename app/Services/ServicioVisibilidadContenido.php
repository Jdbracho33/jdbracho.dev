<?php

namespace App\Services;

use App\Enums\VisibilidadContenidoEnum;
use App\Models\Usuario;

class ServicioVisibilidadContenido
{
    public function puedeAcceder(VisibilidadContenidoEnum $visibilidad, ?Usuario $usuario): bool
    {
        return match ($visibilidad) {
            VisibilidadContenidoEnum::PUBLICA => true,
            VisibilidadContenidoEnum::SOLO_REGISTRADOS => $usuario !== null && $usuario->activo,
            VisibilidadContenidoEnum::PREMIUM_CLIENTE => $usuario !== null
                && $usuario->activo
                && (
                    $usuario->esEquipoEditorialActivo()
                    || $usuario->tieneCualquierPermiso(['programas.descargar_premium', 'cursos.acceder_premium'])
                ),
            VisibilidadContenidoEnum::PRIVADA => $usuario !== null
                && $usuario->esEquipoEditorialActivo(),
        };
    }

    public function requiereAutenticacion(VisibilidadContenidoEnum $visibilidad): bool
    {
        return $visibilidad !== VisibilidadContenidoEnum::PUBLICA;
    }

    /**
     * Devuelve los valores enteros de visibilidad accesibles por el usuario dado (para filtrado SQL exacto).
     *
     * @return list<int>
     */
    public function visibilidadesPermitidas(?Usuario $usuario): array
    {
        $permitidas = [VisibilidadContenidoEnum::PUBLICA->value];

        if ($usuario === null || ! $usuario->activo) {
            return $permitidas;
        }

        $permitidas[] = VisibilidadContenidoEnum::SOLO_REGISTRADOS->value;

        if ($this->puedeAcceder(VisibilidadContenidoEnum::PREMIUM_CLIENTE, $usuario)) {
            $permitidas[] = VisibilidadContenidoEnum::PREMIUM_CLIENTE->value;
        }

        if ($this->puedeAcceder(VisibilidadContenidoEnum::PRIVADA, $usuario)) {
            $permitidas[] = VisibilidadContenidoEnum::PRIVADA->value;
        }

        return $permitidas;
    }
}
