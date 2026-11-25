<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Empresa;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class GestionEmpresa extends Component
{
    use WithFileUploads;

    #[Rule('required|min:3|max:150', message: 'La razón social o nombre de la empresa es obligatorio (mínimo 3 caracteres).')]
    public string $nombreRazonSocial = '';

    public string $nombreComercial = '';

    #[Rule('required|min:5|max:30', message: 'El RIF o documento de identificación fiscal es obligatorio.')]
    public string $identificacionFiscal = '';

    // Parámetros Fiscales SENIAT
    public string $condicionSeniat = 'Contribuyente Ordinario';
    public bool $aplicaIgtfDivisas = false;
    public float $porcentajeIgtf = 3.00;
    public string $numeroProvidenciaSeniat = 'SNAT/2011/00071';
    public string $datosImprentaAutorizada = '';
    public string $rangoControlAsignado = '';

    // Modo de Operación y Parámetros Gastronómicos
    public string $modoOperacion = 'COMERCIO'; // COMERCIO, RESTAURANTE, HIBRIDO
    public float $porcentajeServicio = 10.00;
    public bool $cobrarServicioPorDefecto = false;
    public bool $imprimirComandaCocina = true;

    // Datos de Contacto y Representación
    public string $propietarioRepresentante = '';
    public string $direccion = '';
    public string $ciudad = '';
    public string $telefonoPrincipal = '';
    public string $telefonoSecundario = '';
    public string $email = '';
    public string $slogan = '';
    public string $pieFactura = '';

    // Archivo de Logo subido por el usuario
    #[Rule('nullable|image|max:2048', message: 'El logo debe ser una imagen válida (JPG, PNG, WEBP) de máximo 2 MB.')]
    public $logo;

    public ?string $logoActualUrl = null;

    public function mount(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('sistema.configurar'))) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        $this->cargarDatosEmpresa();
    }

    private function cargarDatosEmpresa(): void
    {
        $empresa = Empresa::obtenerDatos();

        $this->nombreRazonSocial = $empresa->nombre_razon_social ?? '';
        $this->nombreComercial = $empresa->nombre_comercial ?? '';
        $this->identificacionFiscal = $empresa->identificacion_fiscal ?? '';
        $this->condicionSeniat = $empresa->condicion_seniat ?? 'Contribuyente Ordinario';
        $this->aplicaIgtfDivisas = (bool) ($empresa->aplica_igtf_divisas ?? false);
        $this->porcentajeIgtf = (float) ($empresa->porcentaje_igtf ?? 3.00);
        $this->numeroProvidenciaSeniat = $empresa->numero_providencia_seniat ?? 'SNAT/2011/00071';
        $this->datosImprentaAutorizada = $empresa->datos_imprenta_autorizada ?? '';
        $this->rangoControlAsignado = $empresa->rango_control_asignado ?? '';
        $this->propietarioRepresentante = $empresa->propietario_representante ?? '';
        $this->direccion = $empresa->direccion ?? '';
        $this->ciudad = $empresa->ciudad ?? '';
        $this->telefonoPrincipal = $empresa->telefono_principal ?? '';
        $this->telefonoSecundario = $empresa->telefono_secundario ?? '';
        $this->email = $empresa->email ?? '';
        $this->slogan = $empresa->slogan ?? '';
        $this->pieFactura = $empresa->pie_factura ?? '';
        $this->logoActualUrl = $empresa->logo_url;

        // Cargar configuración de rubro y gastronomía
        $config = \App\Models\ConfiguracionSistema::obtener();
        $this->modoOperacion = $config->modo_operacion ?? 'COMERCIO';
        $this->porcentajeServicio = (float) ($config->porcentaje_servicio ?? 10.00);
        $this->cobrarServicioPorDefecto = (bool) ($config->cobrar_servicio_por_defecto ?? false);
        $this->imprimirComandaCocina = (bool) ($config->imprimir_comanda_cocina ?? true);
    }

    public function guardar(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('sistema.configurar'))) {
            abort(403, 'Acción denegada: no posee permisos para modificar los datos de la empresa.');
        }

        $this->validate();

        $empresa = Empresa::obtenerDatos();

        // Procesar nuevo logo si fue cargado
        if ($this->logo) {
            if ($empresa->logo_path && Storage::disk('public')->exists($empresa->logo_path)) {
                Storage::disk('public')->delete($empresa->logo_path);
            }

            $path = $this->logo->store('logos', 'public');
            $empresa->logo_path = $path;
            $this->logo = null;
        }

        DB::transaction(function () use ($empresa) {
            $empresa->nombre_razon_social = trim($this->nombreRazonSocial);
            $empresa->nombre_comercial = trim($this->nombreComercial) ?: null;
            $empresa->identificacion_fiscal = strtoupper(trim($this->identificacionFiscal));
            $empresa->condicion_seniat = $this->condicionSeniat;
            $empresa->aplica_igtf_divisas = $this->aplicaIgtfDivisas;
            $empresa->porcentaje_igtf = $this->porcentajeIgtf;
            $empresa->numero_providencia_seniat = trim($this->numeroProvidenciaSeniat) ?: 'SNAT/2011/00071';
            $empresa->datos_imprenta_autorizada = trim($this->datosImprentaAutorizada) ?: null;
            $empresa->rango_control_asignado = trim($this->rangoControlAsignado) ?: null;
            $empresa->propietario_representante = trim($this->propietarioRepresentante) ?: null;
            $empresa->direccion = trim($this->direccion) ?: null;
            $empresa->ciudad = trim($this->ciudad) ?: null;
            $empresa->telefono_principal = trim($this->telefonoPrincipal) ?: null;
            $empresa->telefono_secundario = trim($this->telefonoSecundario) ?: null;
            $empresa->email = trim($this->email) ?: null;
            $empresa->slogan = trim($this->slogan) ?: null;
            $empresa->pie_factura = trim($this->pieFactura) ?: null;
            $empresa->save();

            $this->logoActualUrl = $empresa->logo_url;

            // Actualizar parámetros globales de rubro y gastronomía
            $config = \App\Models\ConfiguracionSistema::obtener();
            $config->update([
                'modo_operacion' => $this->modoOperacion,
                'porcentaje_servicio' => $this->porcentajeServicio,
                'cobrar_servicio_por_defecto' => $this->cobrarServicioPorDefecto,
                'imprimir_comanda_cocina' => $this->imprimirComandaCocina,
            ]);

            // Registrar en bitácora de auditoría
            BitacoraAuditoria::create([
                'usuario_id' => Auth::id(),
                'modulo' => 'CONFIGURACION',
                'accion' => 'ACTUALIZAR_DATOS_EMPRESA',
                'tabla' => 'empresa',
                'registro_id' => $empresa->id,
                'datos_nuevos' => [
                    'nombre' => $empresa->nombre_razon_social,
                    'rif' => $empresa->identificacion_fiscal,
                    'condicion_seniat' => $empresa->condicion_seniat,
                    'igtf' => $empresa->aplica_igtf_divisas,
                ],
                'direccion_ip' => request()->ip(),
                'agente_usuario' => request()->userAgent(),
            ]);
        });

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => 'Datos de la empresa y parámetros fiscales SENIAT actualizados exitosamente.',
        ]);
    }

    public function eliminarLogo(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('sistema.configurar'))) {
            abort(403, 'Acción denegada: no posee permisos para modificar los datos de la empresa.');
        }

        $empresa = Empresa::obtenerDatos();

        if ($empresa->logo_path && Storage::disk('public')->exists($empresa->logo_path)) {
            Storage::disk('public')->delete($empresa->logo_path);
        }

        $empresa->logo_path = null;
        $empresa->save();

        $this->logoActualUrl = null;
        $this->logo = null;

        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => 'El logo de la empresa ha sido eliminado.',
        ]);
    }

    public function render()
    {
        return view('livewire.admin.gestion-empresa', [
            'empresa' => Empresa::obtenerDatos(),
        ]);
    }
}
