<?php

namespace App\Traits;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;

/**
 * Trait reutilizable de ordenamiento seguro en servidor (SQL) para tablas Livewire paginadas.
 *
 * - Protege $ordenColumna y $ordenDireccion con #[Locked].
 * - Valida estrictamente cada columna contra una lista blanca ($this->columnasOrdenables()) para prevenir inyección SQL.
 * - Reinicia automáticamente la paginación al cambiar el criterio de orden.
 */
trait ConOrdenamientoTabla
{
    #[Locked]
    public string $ordenColumna = '';

    #[Locked]
    public string $ordenDireccion = 'desc';

    public function ordenarPor(string $columna, ?string $nombrePagina = null): void
    {
        $mapa = $this->columnasOrdenables();
        if (! array_key_exists($columna, $mapa)) {
            return;
        }

        if ($this->ordenColumna === $columna) {
            $this->ordenDireccion = $this->ordenDireccion === 'asc' ? 'desc' : 'asc';
        } else {
            $this->ordenColumna = $columna;
            $this->ordenDireccion = 'asc';
        }

        if (method_exists($this, 'resetPage')) {
            if ($nombrePagina !== null && $nombrePagina !== '') {
                $this->resetPage($nombrePagina);
            } else {
                $this->resetPage();
            }
        }
    }

    /**
     * Aplica el ordenamiento validado por lista blanca sobre una consulta Eloquent.
     *
     * @param  array<string, string|callable>|null  $mapaPersonalizado
     */
    protected function aplicarOrdenamiento(
        Builder $query,
        string $columnaDefecto,
        string $direccionDefecto = 'desc',
        ?array $mapaPersonalizado = null
    ): Builder {
        $mapa = $mapaPersonalizado ?? $this->columnasOrdenables();
        $direccion = strtolower($this->ordenDireccion) === 'asc' ? 'asc' : 'desc';

        if ($this->ordenColumna !== '' && array_key_exists($this->ordenColumna, $mapa)) {
            $destino = $mapa[$this->ordenColumna];
            if ($destino instanceof Closure) {
                $destino($query, $direccion);

                return $query;
            }

            return $query->orderBy($destino, $direccion);
        }

        $dirDefecto = strtolower($direccionDefecto) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($columnaDefecto, $dirDefecto);
    }

    /**
     * Mapa de claves permitidas => columna SQL o closure(Builder $q, string $dir).
     *
     * @return array<string, string|callable>
     */
    protected function columnasOrdenables(): array
    {
        return [];
    }
}
