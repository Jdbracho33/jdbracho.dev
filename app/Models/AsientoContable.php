<?php

namespace App\Models;

use App\Traits\InmutableFinanciero;

/**
 * Modelo AsientoContable: Alias semántico y extensión de ComprobanteDiario
 * con blindaje de inmutabilidad financiera.
 */
class AsientoContable extends ComprobanteDiario
{
    use InmutableFinanciero;
}
