<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\ConfiguracionSistema;
use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Models\PagoFactura;
use App\Models\TasaCambio;
use App\Services\ServicioTasaCambioApi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Rule;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GestionMonedas extends Component
{
    // Ajuste de Tasa
    #[Rule('required|numeric|min:0.0001', message: 'Debe ingresar un valor de tasa válido.')]
    public float $nuevaTasa = 45.5000;

    public string $fuente = 'Banco Central / Oficial';
    public string $fechaTasa = '';

    // Modo de Gestión de Tasa (Manual vs API Automática)
    public string $modoTasa = 'manual'; // 'manual' | 'api'
    public bool $autoActualizarTasa = false;
    public ?string $ultimaSincronizacion = null;
    public bool $consultandoApi = false;
    public ?float $tasaSugeridaApi = null;
    public ?string $fechaSugeridaApi = null;
    public ?string $fuenteSugeridaApi = null;

    // Modal Crear / Editar Método de Pago
    public bool $mostrarModalMetodo = false;
    #[Locked]
    public ?int $metodoIdEdicion = null;
    public string $nombreMetodo = '';
    public string $codigoMetodo = '';
    public ?int $monedaIdMetodo = null;
    public bool $requiereReferencia = true;
    public bool $permiteCambio = false;
    public string $cuentaContableCodigo = '';
    public bool $activoMetodo = true;

    // Modal Crear Nueva Moneda
    public bool $mostrarModalMoneda = false;
    public string $nuevaMonedaCodigo = '';
    public string $nuevaMonedaNombre = '';
    public string $nuevaMonedaSimbolo = '';
    public float $nuevaMonedaTasaInicial = 1.0;

    public function mount(): void
    {
        if (!Auth::user()->tieneRol('Administrador') && !Auth::user()->tienePermiso('monedas.revisar')) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        $this->fechaTasa = now()->toDateString();
        $this->nuevaTasa = TasaCambio::obtenerTasaOficial('USD', 'VES');

        $tasa = TasaCambio::where('activa', true)->orderByDesc('fecha')->orderByDesc('id')->first();
        if ($tasa) {
            $this->fuente = $tasa->fuente;
        }

        $monedaBase = Moneda::where('es_moneda_base', true)->first();
        if ($monedaBase) {
            $this->monedaIdMetodo = $monedaBase->id;
        }

        // Cargar preferencias de modo de tasa (Manual o API)
        try {
            $this->modoTasa = ConfiguracionSistema::modoTasaCambio();
            $config = ConfiguracionSistema::obtener();
            $this->autoActualizarTasa = (bool) $config->auto_actualizar_tasa;
            $this->ultimaSincronizacion = $config->ultima_sincronizacion_tasa 
                ? $config->ultima_sincronizacion_tasa->format('d/m/Y h:i A') 
                : null;
        } catch (\Throwable $e) {
            $this->modoTasa = 'manual';
            $this->autoActualizarTasa = false;
        }
    }

    private function verificarPermisoModificar(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('monedas.modificar') && !$usuario->tienePermiso('sistema.configurar'))) {
            abort(403, 'Acción denegada: no posee permisos para modificar tasas, métodos de pago o monedas.');
        }
    }

    /**
     * Alternar el modo de actualización de tasa (Manual vs API).
     */
    public function cambiarModoTasa(string $nuevoModo): void
    {
        $this->verificarPermisoModificar();
        $this->modoTasa = in_array($nuevoModo, ['manual', 'api']) ? $nuevoModo : 'manual';

        try {
            ConfiguracionSistema::asegurarColumnasTasa();
            $config = ConfiguracionSistema::obtener();
            $config->modo_tasa_cambio = $this->modoTasa;
            $config->save();

            $mensajeModo = $this->modoTasa === 'api' 
                ? 'Modo cambiado a: Sincronización Automática vía API (BCV).'
                : 'Modo cambiado a: Ingreso Manual de Tasa.';

            $this->dispatch('alerta', [
                'tipo' => 'info',
                'mensaje' => $mensajeModo,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Error en cambiarModoTasa: ' . $e->getMessage());
        }
    }

    /**
     * Alternar la actualización automática diaria al abrir la jornada.
     */
    public function toggleAutoActualizar(): void
    {
        $this->verificarPermisoModificar();
        $this->autoActualizarTasa = !$this->autoActualizarTasa;

        try {
            ConfiguracionSistema::asegurarColumnasTasa();
            $config = ConfiguracionSistema::obtener();
            $config->auto_actualizar_tasa = $this->autoActualizarTasa;
            $config->save();

            $this->dispatch('alerta', [
                'tipo' => $this->autoActualizarTasa ? 'success' : 'warning',
                'mensaje' => $this->autoActualizarTasa 
                    ? 'Actualización automática diaria activada.' 
                    : 'Actualización automática diaria desactivada.',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Error en toggleAutoActualizar: ' . $e->getMessage());
        }
    }

    /**
     * Consultar la tasa oficial del BCV desde la API sin aplicarla de inmediato,
     * permitiendo al usuario previsualizar el valor antes de guardarlo.
     */
    public function consultarApiBcv(): void
    {
        $this->consultandoApi = true;

        $resultado = ServicioTasaCambioApi::consultarTasaBcv();

        $this->consultandoApi = false;

        if ($resultado['exito'] && !empty($resultado['tasa'])) {
            $this->tasaSugeridaApi = $resultado['tasa'];
            $this->fechaSugeridaApi = $resultado['fecha_actualizacion'] ?? $resultado['fecha'];
            $this->fuenteSugeridaApi = $resultado['fuente'];

            // Rellenar automáticamente los campos para facilitar la confirmación
            $this->nuevaTasa = $resultado['tasa'];
            $this->fuente = $resultado['fuente'];
            $this->fechaTasa = $resultado['fecha'];

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Cotización BCV recibida: {$resultado['tasa']} Bs. por 1 USD.",
            ]);
        } else {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => $resultado['mensaje'] ?? 'No se pudo contactar con la API del BCV.',
            ]);
        }
    }

    /**
     * Sincronizar y aplicar directamente la tasa del BCV en un solo clic.
     */
    public function sincronizarDirectoApi(): void
    {
        $this->verificarPermisoModificar();
        $this->consultandoApi = true;

        $resultado = ServicioTasaCambioApi::sincronizarTasaBcv(Auth::id(), true);

        $this->consultandoApi = false;

        if ($resultado['exito']) {
            $this->nuevaTasa = (float) $resultado['tasa'];
            $this->fuente = $resultado['fuente'];
            $this->fechaTasa = $resultado['fecha'];
            $this->ultimaSincronizacion = now()->format('d/m/Y h:i A');

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Tasa oficial actualizada automáticamente a: {$this->nuevaTasa} Bs. por 1 USD.",
            ]);
        } else {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => $resultado['mensaje'] ?? 'Error al sincronizar con la API.',
            ]);
        }
    }

    /**
     * Consultar y aplicar cotización del Euro vía API si la moneda EUR existe.
     */
    public function consultarEuroApi(): void
    {
        $this->verificarPermisoModificar();
        $monedaEur = Moneda::where('codigo', 'EUR')->first();
        if (!$monedaEur) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'La moneda EUR (Euro) no está registrada en el catálogo de monedas.',
            ]);
            return;
        }

        $resultado = ServicioTasaCambioApi::consultarTasaEuro();

        if ($resultado['exito'] && !empty($resultado['tasa'])) {
            $tasaEur = TasaCambio::actualizarTasaOficial(
                (float) $resultado['tasa'],
                $resultado['fuente'],
                $resultado['fecha'],
                'EUR',
                'VES',
                Auth::id()
            );

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Tasa del Euro BCV actualizada a: {$resultado['tasa']} Bs.",
            ]);
        } else {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => $resultado['mensaje'] ?? 'No se pudo obtener la cotización del Euro.',
            ]);
        }
    }

    public function actualizarTasa(): void
    {
        $this->verificarPermisoModificar();
        $this->validate([
            'nuevaTasa' => 'required|numeric|min:0.0001',
            'fuente' => 'required|min:3',
        ]);

        $fechaVigencia = $this->fechaTasa ?: now()->toDateString();

        // Registrar la nueva tasa en el historial continuo
        $tasa = TasaCambio::actualizarTasaOficial(
            (float) $this->nuevaTasa,
            $this->fuente,
            $fechaVigencia,
            'USD',
            'VES',
            Auth::id()
        );

        BitacoraAuditoria::create([
            'usuario_id' => Auth::id(),
            'modulo' => 'MULTIMONEDA',
            'accion' => 'ACTUALIZAR_TASA',
            'tabla' => 'tasas_cambio',
            'registro_id' => $tasa->id,
            'datos_nuevos' => [
                'tasa' => $this->nuevaTasa,
                'fuente' => $this->fuente,
                'fecha' => $this->fechaTasa,
            ],
            'direccion_ip' => request()->ip(),
            'agente_usuario' => request()->userAgent(),
        ]);

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Tasa oficial actualizada a: {$this->nuevaTasa} Bs. por 1 USD.",
        ]);
    }

    // ==========================================
    // GESTIÓN DE MÉTODOS DE PAGO / CUENTAS
    // ==========================================

    public function abrirModalCrearMetodo(): void
    {
        $this->resetErrorBag();
        $this->metodoIdEdicion = null;
        $this->nombreMetodo = '';
        $this->codigoMetodo = '';
        
        $monedaBase = Moneda::where('es_moneda_base', true)->first();
        $this->monedaIdMetodo = $monedaBase ? $monedaBase->id : null;
        $this->requiereReferencia = true;
        $this->permiteCambio = false;
        $this->cuentaContableCodigo = '';
        $this->activoMetodo = true;
        
        $this->mostrarModalMetodo = true;
    }

    public function abrirModalEditarMetodo(int $id): void
    {
        $this->resetErrorBag();
        $metodo = MetodoPago::findOrFail($id);
        
        $this->metodoIdEdicion = $metodo->id;
        $this->nombreMetodo = $metodo->nombre;
        $this->codigoMetodo = $metodo->codigo;
        $this->monedaIdMetodo = $metodo->moneda_id;
        $this->requiereReferencia = (bool) $metodo->requiere_referencia;
        $this->permiteCambio = (bool) $metodo->permite_cambio;
        $this->cuentaContableCodigo = $metodo->cuenta_contable_codigo ?? '';
        $this->activoMetodo = (bool) $metodo->activo;
        
        $this->mostrarModalMetodo = true;
    }

    public function cerrarModalMetodo(): void
    {
        $this->mostrarModalMetodo = false;
        $this->metodoIdEdicion = null;
        $this->resetErrorBag();
    }

    public function guardarMetodoPago(): void
    {
        $this->verificarPermisoModificar();
        $this->validate([
            'nombreMetodo' => 'required|min:3|max:80',
            'monedaIdMetodo' => 'nullable|exists:monedas,id',
            'cuentaContableCodigo' => 'nullable|string|max:40',
        ], [
            'nombreMetodo.required' => 'Debe ingresar el nombre del método o cuenta bancaria.',
            'nombreMetodo.min' => 'El nombre debe tener al menos 3 caracteres.',
            'monedaIdMetodo.exists' => 'La moneda seleccionada no es válida.',
        ]);

        // Generar o sanitizar código único
        if (trim($this->codigoMetodo) !== '') {
            $codigoBase = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', trim($this->codigoMetodo)));
        } else {
            $codigoBase = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', trim($this->nombreMetodo)));
        }
        $codigoBase = trim($codigoBase, '_');
        $codigoBase = substr($codigoBase, 0, 32);
        if (empty($codigoBase)) {
            $codigoBase = 'METODO_' . time();
        }

        $codigoFinal = $codigoBase;
        $contador = 1;
        while (MetodoPago::where('codigo', $codigoFinal)
            ->when($this->metodoIdEdicion, fn($q) => $q->where('id', '!=', $this->metodoIdEdicion))
            ->exists()) {
            $codigoFinal = substr($codigoBase, 0, 28) . '_' . $contador;
            $contador++;
        }

        if ($this->metodoIdEdicion) {
            $metodo = MetodoPago::findOrFail($this->metodoIdEdicion);
            $metodo->update([
                'nombre' => trim($this->nombreMetodo),
                'codigo' => $codigoFinal,
                'moneda_id' => $this->monedaIdMetodo,
                'requiere_referencia' => $this->requiereReferencia,
                'permite_cambio' => $this->permiteCambio,
                'cuenta_contable_codigo' => trim($this->cuentaContableCodigo) ?: null,
                'activo' => $this->activoMetodo,
            ]);
            $mensaje = "Método de pago / cuenta '{$metodo->nombre}' actualizado con éxito.";
        } else {
            $metodo = MetodoPago::create([
                'nombre' => trim($this->nombreMetodo),
                'codigo' => $codigoFinal,
                'moneda_id' => $this->monedaIdMetodo,
                'requiere_referencia' => $this->requiereReferencia,
                'permite_cambio' => $this->permiteCambio,
                'cuenta_contable_codigo' => trim($this->cuentaContableCodigo) ?: null,
                'activo' => $this->activoMetodo,
            ]);
            $mensaje = "Nuevo método / cuenta '{$metodo->nombre}' registrado exitosamente.";
        }

        $this->cerrarModalMetodo();

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => $mensaje,
        ]);
    }

    public function alternarMetodoPago(int $id): void
    {
        $this->verificarPermisoModificar();
        $metodo = MetodoPago::findOrFail($id);
        $metodo->activo = !$metodo->activo;
        $metodo->save();

        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => "Método '{$metodo->nombre}' " . ($metodo->activo ? 'activado' : 'desactivado') . " para facturación.",
        ]);
    }

    public function eliminarMetodoPago(int $id): void
    {
        $this->verificarPermisoModificar();
        $metodo = MetodoPago::findOrFail($id);

        // Verificar si tiene pagos vinculados en facturas o compras
        $tienePagos = PagoFactura::where('metodo_pago_id', $id)->exists() ||
                      (Schema::hasTable('pagos_compra') && DB::table('pagos_compra')->where('metodo_pago_id', $id)->exists());

        if ($tienePagos) {
            $metodo->activo = false;
            $metodo->save();

            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => "El método '{$metodo->nombre}' tiene facturas contables registradas y no puede borrarse físicamente. Ha sido DESACTIVADO para que no aparezca en nuevas ventas.",
            ]);
            return;
        }

        $nombre = $metodo->nombre;
        $metodo->delete();

        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => "Método '{$nombre}' eliminado definitivamente del sistema.",
        ]);
    }

    // ==========================================
    // GESTIÓN DE MONEDAS / DIVISAS ADICIONALES
    // ==========================================

    public function abrirModalCrearMoneda(): void
    {
        $this->resetErrorBag();
        $this->nuevaMonedaCodigo = '';
        $this->nuevaMonedaNombre = '';
        $this->nuevaMonedaSimbolo = '';
        $this->nuevaMonedaTasaInicial = 1.0;
        $this->mostrarModalMoneda = true;
    }

    public function cerrarModalMoneda(): void
    {
        $this->mostrarModalMoneda = false;
        $this->resetErrorBag();
    }

    public function guardarMoneda(): void
    {
        $this->verificarPermisoModificar();
        $this->validate([
            'nuevaMonedaCodigo' => 'required|string|size:3|unique:monedas,codigo',
            'nuevaMonedaNombre' => 'required|string|min:2|max:50',
            'nuevaMonedaSimbolo' => 'required|string|max:10',
            'nuevaMonedaTasaInicial' => 'required|numeric|min:0.0001',
        ], [
            'nuevaMonedaCodigo.required' => 'El código ISO de la moneda es obligatorio (ej. COP, BRL, EUR).',
            'nuevaMonedaCodigo.size' => 'El código debe tener exactamente 3 letras.',
            'nuevaMonedaCodigo.unique' => 'Ya existe una moneda registrada con ese código.',
            'nuevaMonedaNombre.required' => 'El nombre de la moneda es obligatorio.',
            'nuevaMonedaSimbolo.required' => 'El símbolo es obligatorio (ej. $, €, COL$).',
            'nuevaMonedaTasaInicial.required' => 'Debe ingresar la tasa de cambio inicial respecto al Bolívar.',
        ]);

        $codigo = strtoupper(trim($this->nuevaMonedaCodigo));
        try {
            $moneda = Moneda::create([
                'codigo' => $codigo,
                'nombre' => trim($this->nuevaMonedaNombre),
                'simbolo' => trim($this->nuevaMonedaSimbolo),
                'es_moneda_base' => false,
                'es_referencia' => false,
                'activo' => true,
            ]);
        } catch (\Throwable $e) {
            $this->addError('nuevaMonedaCodigo', 'El código de moneda ya se encuentra registrado en el sistema.');
            return;
        }

        $monedaBase = Moneda::where('es_moneda_base', true)->first();
        if ($monedaBase) {
            TasaCambio::actualizarTasaOficial(
                (float) $this->nuevaMonedaTasaInicial,
                'Tasa Inicial de Registro',
                now()->toDateString(),
                $moneda->codigo,
                $monedaBase->codigo
            );
        }

        $this->cerrarModalMoneda();

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Moneda {$moneda->nombre} ({$moneda->codigo}) creada exitosamente con tasa de {$this->nuevaMonedaTasaInicial} Bs.",
        ]);
    }

    public function render()
    {
        return view('livewire.admin.gestion-monedas', [
            'monedas' => Moneda::all(),
            'metodos' => MetodoPago::with('moneda')->orderBy('activo', 'desc')->orderBy('nombre', 'asc')->get(),
            'historicoTasas' => TasaCambio::with(['monedaOrigen', 'monedaDestino', 'usuario'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->take(50)
                ->get(),
            'bitacoraTasas' => BitacoraAuditoria::with('usuario')
                ->where('modulo', 'MULTIMONEDA')
                ->latest('id')
                ->take(50)
                ->get(),
        ]);
    }
}
