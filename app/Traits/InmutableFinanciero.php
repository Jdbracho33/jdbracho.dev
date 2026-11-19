<?php

namespace App\Traits;

use DomainException;

/**
 * Trait InmutableFinanciero:
 * Bloquea de manera dura e inquebrantable cualquier intento de eliminación física (DELETE)
 * sobre documentos y registros financieros por normativa contable VEN-NIF y SENIAT.
 * Toda reversión debe realizarse vía anulación formal o contra-asiento compensatorio.
 */
trait InmutableFinanciero
{
    /**
     * Boot del Trait InmutableFinanciero
     */
    public static function bootInmutableFinanciero(): void
    {
        static::deleting(function ($model) {
            $nombreModelo = class_basename($model);
            $id = $model->getKey() ?? 'NUEVO';

            throw new DomainException(
                "El registro financiero [{$nombreModelo} #{$id}] es estrictamente inmutable por normativa contable y SENIAT. Los borrados físicos están prohibidos."
            );
        });
    }
}
