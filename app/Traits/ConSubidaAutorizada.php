<?php

namespace App\Traits;

use Livewire\Attributes\Renderless;
use Livewire\WithFileUploads;

/**
 * Envuelve WithFileUploads de Livewire 3 para exigir autorización de gestión
 * antes de emitir URLs firmadas de subida temporal (evita DoS de disco con solo permiso .ver).
 */
trait ConSubidaAutorizada
{
    use WithFileUploads {
        _startUpload as private _livewireBaseStartUpload;
    }

    #[Renderless]
    public function _startUpload($name, $fileInfo, $isMultiple): void
    {
        $this->autorizarSubidaArchivos();
        $this->_livewireBaseStartUpload($name, $fileInfo, $isMultiple);
    }

    abstract protected function autorizarSubidaArchivos(): void;
}
