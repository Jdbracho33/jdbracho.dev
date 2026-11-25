<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Caja;
use App\Models\ConfiguracionSistema;
use App\Models\Deposito;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

#[Layout('components.layouts.app')]
class GestionUsuarios extends Component
{
    // Búsqueda
    public string $busqueda = '';

    // Modal de Creación / Edición
    public bool $mostrarModal = false;
    #[Locked]
    public ?int $usuarioIdEdicion = null;

    #[Rule('required|min:3|max:100', message: 'El nombre debe tener al menos 3 caracteres.')]
    public string $nombre = '';

    public string $cedula = '';
    public string $telefono = '';
    public string $direccion = '';

    #[Rule('required|email|max:150', message: 'Ingrese un correo electrónico válido.')]
    public string $email = '';

    public string $password = '';

    #[Rule('required|exists:roles,id', message: 'Debe seleccionar un rol válido.')]
    public int $rol_id = 2;

    public bool $activo = true;

    // PIN de Autorización de Supervisor (4 - 6 dígitos)
    public string $pin_autorizacion = '';

    // Modal de Permisos Granulares y Excepciones Individuales
    public bool $mostrarModalPermisos = false;
    #[Locked]
    public ?int $usuarioPermisosId = null;
    public ?Usuario $usuarioPermisos = null;
    public array $permisosExcepciones = [];

    // Vinculación Comercial: Vendedor
    public bool $registrarComoVendedor = true;
    public string $vendedorCodigo = '';
    public float $vendedorComision = 0.00;

    // Vinculación Comercial: Caja
    public bool $asignarCaja = true;
    public string $modoCaja = 'existente'; // 'existente' o 'nueva'
    public ?int $cajaIdAsignada = null;
    public string $nuevaCajaCodigo = '';
    public string $nuevaCajaNombre = '';
    public ?int $nuevaCajaDepositoId = null;

    public function mount(): void
    {
        // Solo el Administrador o usuarios con permiso pueden entrar
        if (!Auth::user()->tieneRol('Administrador') && !Auth::user()->tienePermiso('usuarios.revisar')) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        $primerRol = Rol::first();
        if ($primerRol) {
            $this->rol_id = $primerRol->id;
        }

        try {
            Usuario::asegurarColumnaDesactivadoEn();
            Caja::asegurarTablaExiste();
            Vendedor::asegurarTablaExiste();
        } catch (\Throwable $e) {
            // Tolerante
        }
    }

    public function abrirModalCrear(): void
    {
        $this->reset([
            'nombre',
            'cedula',
            'email',
            'telefono',
            'direccion',
            'password',
            'usuarioIdEdicion',
        ]);
        $this->activo = true;
        $this->pin_autorizacion = '';
        $this->rol_id = Rol::where('nombre', '!=', 'Administrador')->first()?->id ?? 1;

        // Auto-generación de código de Vendedor sugerido
        $this->registrarComoVendedor = true;
        $this->vendedorComision = 0.00;
        try {
            Vendedor::asegurarTablaExiste();
            $conteoVnd = (Vendedor::max('id') ?? 0) + 1;
            $this->vendedorCodigo = 'VEN-' . str_pad((string) $conteoVnd, 3, '0', STR_PAD_LEFT);
            while (Vendedor::where('codigo', $this->vendedorCodigo)->exists()) {
                $conteoVnd++;
                $this->vendedorCodigo = 'VEN-' . str_pad((string) $conteoVnd, 3, '0', STR_PAD_LEFT);
            }
        } catch (\Throwable $e) {
            $this->vendedorCodigo = 'VEN-001';
        }

        // Configuración de Caja
        $this->asignarCaja = true;
        $this->modoCaja = 'existente';
        try {
            Caja::asegurarTablaExiste();
            $cajaDef = Caja::where('activa', true)->first();
            $this->cajaIdAsignada = $cajaDef?->id;

            $conteoCja = (Caja::max('id') ?? 0) + 1;
            $this->nuevaCajaCodigo = 'CAJA-' . str_pad((string) $conteoCja, 2, '0', STR_PAD_LEFT);
            while (Caja::where('codigo', $this->nuevaCajaCodigo)->exists()) {
                $conteoCja++;
                $this->nuevaCajaCodigo = 'CAJA-' . str_pad((string) $conteoCja, 2, '0', STR_PAD_LEFT);
            }
            $this->nuevaCajaNombre = 'Caja ' . str_pad((string) $conteoCja, 2, '0', STR_PAD_LEFT);
            $this->nuevaCajaDepositoId = Deposito::where('es_principal', true)->value('id') ?? Deposito::first()?->id;
        } catch (\Throwable $e) {
            $this->nuevaCajaCodigo = 'CAJA-01';
            $this->nuevaCajaNombre = 'Caja 01';
            $this->nuevaCajaDepositoId = null;
        }

        $this->mostrarModal = true;
    }

    public function buscarPorCedula(): void
    {
        $cedulaLimpia = trim($this->cedula);
        if ($cedulaLimpia === '') return;

        $existente = Usuario::where('cedula', $cedulaLimpia)->first();
        if ($existente && (!$this->usuarioIdEdicion || $this->usuarioIdEdicion !== $existente->id)) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => "Atención: Ya existe un usuario con la cédula {$cedulaLimpia}: {$existente->nombre} ({$existente->email})",
            ]);
        }
    }

    public function abrirModalEditar(int $id): void
    {
        $usuario = Usuario::with('roles')->findOrFail($id);

        $this->usuarioIdEdicion = $usuario->id;
        $this->nombre = $usuario->nombre;
        $this->cedula = $usuario->cedula ?? '';
        $this->email = $usuario->email;
        $this->telefono = $usuario->telefono ?? '';
        $this->direccion = $usuario->direccion ?? '';
        $this->password = ''; // Vacía para no sobreescribir a menos que se ingrese una nueva
        $this->pin_autorizacion = ''; // Vacío para no sobreescribir a menos que se ingrese uno nuevo
        $this->activo = (bool) $usuario->activo;
        $this->rol_id = $usuario->roles->first()?->id ?? 1;

        // Comprobar si ya tiene perfil de vendedor
        try {
            Vendedor::asegurarTablaExiste();
            $vnd = Vendedor::where('usuario_id', $usuario->id)->first();
            if ($vnd) {
                $this->registrarComoVendedor = true;
                $this->vendedorCodigo = $vnd->codigo;
                $this->vendedorComision = (float) $vnd->comision_porcentaje;
            } else {
                $this->registrarComoVendedor = false;
                $conteoVnd = (Vendedor::max('id') ?? 0) + 1;
                $this->vendedorCodigo = 'VEN-' . str_pad((string) $conteoVnd, 3, '0', STR_PAD_LEFT);
                $this->vendedorComision = 0.00;
            }
        } catch (\Throwable $e) {
            $this->registrarComoVendedor = false;
            $this->vendedorCodigo = 'VEN-001';
            $this->vendedorComision = 0.00;
        }

        // Comprobar si tiene caja asignada
        try {
            Caja::asegurarTablaExiste();
            $cja = Caja::where('usuario_id', $usuario->id)->first();
            if ($cja) {
                $this->asignarCaja = true;
                $this->modoCaja = 'existente';
                $this->cajaIdAsignada = $cja->id;
            } else {
                $this->asignarCaja = false;
                $this->modoCaja = 'existente';
                $this->cajaIdAsignada = Caja::where('activa', true)->first()?->id;
            }

            $conteoCja = (Caja::max('id') ?? 0) + 1;
            $this->nuevaCajaCodigo = 'CAJA-' . str_pad((string) $conteoCja, 2, '0', STR_PAD_LEFT);
            $this->nuevaCajaNombre = 'Caja ' . str_pad((string) $conteoCja, 2, '0', STR_PAD_LEFT);
            $this->nuevaCajaDepositoId = Deposito::where('es_principal', true)->value('id') ?? Deposito::first()?->id;
        } catch (\Throwable $e) {
            $this->asignarCaja = false;
            $this->cajaIdAsignada = null;
        }

        $this->mostrarModal = true;
    }

    public function guardarUsuario(): void
    {
        $operador = Auth::user();
        if (!$operador || (!$operador->esSuperAdmin() && !$operador->tieneRol('Administrador') && !$operador->tienePermiso('usuarios.modificar') && !$operador->tienePermiso('usuarios.crear'))) {
            abort(403, 'No posee permisos para crear o modificar usuarios.');
        }

        $rolDestino = Rol::find($this->rol_id);
        if ($rolDestino && $rolDestino->nombre === 'Super Administrador' && !$operador->esSuperAdmin()) {
            abort(403, 'Escalada de privilegios rechazada: Únicamente el Super Administrador puede asignar el rol de Super Administrador.');
        }

        // Validar unicidad del email y cédula
        if ($this->usuarioIdEdicion) {
            $this->validate([
                'nombre' => 'required|min:3|max:100',
                'cedula' => 'nullable|min:4|max:30|unique:usuarios,cedula,' . $this->usuarioIdEdicion,
                'email' => 'required|email|max:150|unique:usuarios,email,' . $this->usuarioIdEdicion,
                'telefono' => 'nullable|max:50',
                'direccion' => 'nullable|max:255',
                'rol_id' => 'required|exists:roles,id',
            ]);
        } else {
            // Validación estricta del límite de usuarios activos asignado por el distribuidor/SuperAdmin
            if ($this->activo && !ConfiguracionSistema::puedeCrearMasUsuarios()) {
                $limite = ConfiguracionSistema::limiteUsuarios();
                $config = ConfiguracionSistema::obtener();
                $tel = $config->distribuidor_telefono ?: ($config->telefono_soporte_licencia ?? 'Soporte Técnico');
                $this->dispatch('alerta', [
                    'tipo' => 'error',
                    'mensaje' => "Ha alcanzado el cupo máximo de {$limite} usuarios activos permitidos por su licencia. Contacte a su distribuidor ({$config->distribuidor_nombre} - Tel: {$tel}) para ampliar su plan.",
                ]);
                return;
            }

            $this->validate([
                'nombre' => 'required|min:3|max:100',
                'cedula' => 'nullable|min:4|max:30|unique:usuarios,cedula',
                'email' => 'required|email|max:150|unique:usuarios,email',
                'telefono' => 'nullable|max:50',
                'direccion' => 'nullable|max:255',
                'password' => 'required|min:6',
                'rol_id' => 'required|exists:roles,id',
            ]);
        }

        if ($this->usuarioIdEdicion) {
            // Edición de usuario existente
            $usuario = Usuario::findOrFail($this->usuarioIdEdicion);
            
            // Protección del Administrador Maestro
            if ($usuario->email === 'Usuario0@usuario0.com' && !$this->activo) {
                $this->dispatch('alerta', [
                    'tipo' => 'error',
                    'mensaje' => 'El Usuario Maestro no puede ser desactivado.',
                ]);
                return;
            }

            // Reglas de negocio de cambio de estado (Activo <-> Inactivo)
            if (!$usuario->activo && $this->activo) {
                // Intento de reactivación: validar enfriamiento obligatorio de 10 días
                if ($usuario->estaEnPeriodoDeEnfriamiento()) {
                    $dias = $usuario->diasRestantesParaReactivar();
                    $fecha = $usuario->fechaDisponibleReactivacion()?->format('d/m/Y h:i A');
                    $this->dispatch('alerta', [
                        'tipo' => 'error',
                        'mensaje' => "Protección de Licencia: Este usuario fue desactivado recientemente y no puede reactivarse hasta cumplir 10 días continuos de enfriamiento ({$dias} días restantes, disponible el {$fecha}).",
                    ]);
                    return;
                }

                // Validar cupo de usuarios activos
                if (!ConfiguracionSistema::puedeCrearMasUsuarios()) {
                    $limite = ConfiguracionSistema::limiteUsuarios();
                    $config = ConfiguracionSistema::obtener();
                    $tel = $config->distribuidor_telefono ?: ($config->telefono_soporte_licencia ?? 'Soporte Técnico');
                    $this->dispatch('alerta', [
                        'tipo' => 'error',
                        'mensaje' => "Ha alcanzado el cupo máximo de {$limite} usuarios activos permitidos por su licencia. Contacte a su distribuidor ({$config->distribuidor_nombre} - Tel: {$tel}) para ampliar su plan.",
                    ]);
                    return;
                }
            }
        }

        $mensajeAccion = '';
        DB::transaction(function () use (&$mensajeAccion) {
            if ($this->usuarioIdEdicion) {
                $usuario = Usuario::lockForUpdate()->findOrFail($this->usuarioIdEdicion);
                $datosAnteriores = $usuario->only(['nombre', 'cedula', 'email', 'telefono', 'direccion', 'activo']);

                if (!$usuario->activo && $this->activo) {
                    $usuario->desactivado_en = null;
                } elseif ($usuario->activo && !$this->activo) {
                    $usuario->desactivado_en = now();
                }

                $usuario->nombre = $this->nombre;
                $usuario->cedula = trim($this->cedula) ?: null;
                $usuario->email = $this->email;
                $usuario->telefono = trim($this->telefono) ?: null;
                $usuario->direccion = trim($this->direccion) ?: null;
                $usuario->activo = $this->activo;

                if (trim($this->password) !== '') {
                    $usuario->password = Hash::make($this->password);
                }

                if (trim($this->pin_autorizacion) !== '') {
                    $usuario->asignarPinAutorizacion(trim($this->pin_autorizacion));
                }

                $usuario->save();

                // Sincronizar Rol
                $usuario->roles()->sync([$this->rol_id]);

                // Auditoría
                BitacoraAuditoria::create([
                    'usuario_id' => Auth::id(),
                    'modulo' => 'USUARIOS',
                    'accion' => 'EDITAR',
                    'tabla' => 'usuarios',
                    'registro_id' => $usuario->id,
                    'datos_anteriores' => $datosAnteriores,
                    'datos_nuevos' => $usuario->only(['nombre', 'cedula', 'email', 'telefono', 'direccion', 'activo']),
                    'direccion_ip' => request()->ip(),
                    'agente_usuario' => request()->userAgent(),
                ]);

                $mensajeAccion = "Usuario '{$usuario->nombre}' actualizado con éxito.";
            } else {
                // Creación de nuevo usuario
                $usuario = Usuario::create([
                    'nombre' => $this->nombre,
                    'cedula' => trim($this->cedula) ?: null,
                    'email' => $this->email,
                    'telefono' => trim($this->telefono) ?: null,
                    'direccion' => trim($this->direccion) ?: null,
                    'password' => Hash::make($this->password),
                    'activo' => $this->activo,
                    'desactivado_en' => $this->activo ? null : now(),
                    'email_verificado_en' => now(),
                ]);

                if (trim($this->pin_autorizacion) !== '') {
                    $usuario->asignarPinAutorizacion(trim($this->pin_autorizacion));
                }

                $usuario->roles()->syncWithoutDetaching([$this->rol_id]);

                // Auditoría
                BitacoraAuditoria::create([
                    'usuario_id' => Auth::id(),
                    'modulo' => 'USUARIOS',
                    'accion' => 'CREAR',
                    'tabla' => 'usuarios',
                    'registro_id' => $usuario->id,
                    'datos_nuevos' => [
                        'nombre' => $usuario->nombre,
                        'cedula' => $usuario->cedula,
                        'email' => $usuario->email,
                        'telefono' => $usuario->telefono,
                        'rol_id' => $this->rol_id,
                    ],
                    'direccion_ip' => request()->ip(),
                    'agente_usuario' => request()->userAgent(),
                ]);

                $mensajeAccion = "Nuevo usuario '{$usuario->nombre}' creado con éxito.";
            }

            // 1. Procesar Registro / Actualización de Vendedor
            try {
                if ($this->registrarComoVendedor) {
                    $codigoVen = strtoupper(trim($this->vendedorCodigo)) ?: ('VEN-' . str_pad((string) $usuario->id, 3, '0', STR_PAD_LEFT));
                    $vendedor = Vendedor::where('usuario_id', $usuario->id)->first();
                    if ($vendedor) {
                        $vendedor->update([
                            'codigo' => $codigoVen,
                            'nombre' => $usuario->nombre,
                            'cedula' => $usuario->cedula,
                            'telefono' => $usuario->telefono,
                            'email' => $usuario->email,
                            'comision_porcentaje' => $this->vendedorComision,
                            'activo' => $usuario->activo,
                        ]);
                    } else {
                        $codigoVenFinal = $codigoVen;
                        $c = 1;
                        while (Vendedor::where('codigo', $codigoVenFinal)->exists()) {
                            $codigoVenFinal = $codigoVen . '-' . $c;
                            $c++;
                        }
                        Vendedor::create([
                            'codigo' => $codigoVenFinal,
                            'nombre' => $usuario->nombre,
                            'cedula' => $usuario->cedula,
                            'telefono' => $usuario->telefono,
                            'email' => $usuario->email,
                            'comision_porcentaje' => $this->vendedorComision,
                            'activo' => $usuario->activo,
                            'usuario_id' => $usuario->id,
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Error asignando vendedor a usuario: ' . $e->getMessage());
            }

            // 2. Procesar Asignación / Creación de Caja
            try {
                if ($this->asignarCaja) {
                    if ($this->modoCaja === 'existente' && $this->cajaIdAsignada) {
                        // Desvincular cajas anteriores de este usuario
                        Caja::where('usuario_id', $usuario->id)->where('id', '!=', $this->cajaIdAsignada)->update(['usuario_id' => null]);
                        // Asignar la caja seleccionada
                        Caja::where('id', $this->cajaIdAsignada)->update(['usuario_id' => $usuario->id]);
                    } elseif ($this->modoCaja === 'nueva') {
                        $codigoCja = strtoupper(trim($this->nuevaCajaCodigo)) ?: ('CAJA-' . str_pad((string) $usuario->id, 2, '0', STR_PAD_LEFT));
                        $codigoCjaFinal = $codigoCja;
                        $c = 1;
                        while (Caja::where('codigo', $codigoCjaFinal)->exists()) {
                            $codigoCjaFinal = $codigoCja . '-' . $c;
                            $c++;
                        }
                        // Desvincular anteriores
                        Caja::where('usuario_id', $usuario->id)->update(['usuario_id' => null]);
                        Caja::create([
                            'codigo' => $codigoCjaFinal,
                            'nombre' => trim($this->nuevaCajaNombre) ?: "Caja de {$usuario->nombre}",
                            'deposito_id' => $this->nuevaCajaDepositoId,
                            'usuario_id' => $usuario->id,
                            'activa' => true,
                        ]);
                    }
                } else {
                    // Si no se asignó caja, desvincular cajas de este usuario
                    Caja::where('usuario_id', $usuario->id)->update(['usuario_id' => null]);
                }
            } catch (\Throwable $e) {
                Log::warning('Error asignando caja a usuario: ' . $e->getMessage());
            }
        });

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => $mensajeAccion,
        ]);

        $this->mostrarModal = false;
    }

    public function alternarEstado(int $id): void
    {
        $operador = Auth::user();
        if (!$operador || (!$operador->esSuperAdmin() && !$operador->tieneRol('Administrador') && !$operador->tienePermiso('usuarios.modificar'))) {
            abort(403, 'No posee permisos para activar o desactivar usuarios.');
        }

        $usuario = Usuario::findOrFail($id);

        if ($usuario->email === 'Usuario0@usuario0.com') {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'El Usuario Maestro de Seguridad no puede ser desactivado.',
            ]);
            return;
        }

        if (!$usuario->activo) {
            // Intenta reactivar: Comprobar primero enfriamiento obligatorio de 10 días
            if ($usuario->estaEnPeriodoDeEnfriamiento()) {
                $dias = $usuario->diasRestantesParaReactivar();
                $fecha = $usuario->fechaDisponibleReactivacion()?->format('d/m/Y h:i A');
                $this->dispatch('alerta', [
                    'tipo' => 'error',
                    'mensaje' => "Protección Anti-Fraude: El usuario '{$usuario->nombre}' no puede reactivarse. Debe cumplir el período obligatorio de 10 días continuos de enfriamiento ({$dias} días restantes, disponible el {$fecha}).",
                ]);
                return;
            }

            // Comprobar si hay cupo disponible de usuarios activos
            if (!ConfiguracionSistema::puedeCrearMasUsuarios()) {
                $limite = ConfiguracionSistema::limiteUsuarios();
                $config = ConfiguracionSistema::obtener();
                $tel = $config->distribuidor_telefono ?: ($config->telefono_soporte_licencia ?? 'Soporte Técnico');
                $this->dispatch('alerta', [
                    'tipo' => 'error',
                    'mensaje' => "No se puede reactivar a '{$usuario->nombre}'. Ha alcanzado el cupo máximo de {$limite} usuarios activos de su plan. Contacte al distribuidor ({$config->distribuidor_nombre} - Tel: {$tel}) para ampliar el plan.",
                ]);
                return;
            }
        }

        $mensajeAlerta = '';
        DB::transaction(function () use ($usuario, &$mensajeAlerta) {
            if (!$usuario->activo) {
                $usuario->activo = true;
                $usuario->desactivado_en = null;
                $usuario->save();

                $mensajeAlerta = "Usuario '{$usuario->nombre}' REACTIVADO exitosamente. Cupo activo asignado.";
            } else {
                // Desactivar: se inicia el conteo estricto de 10 días de enfriamiento
                $usuario->activo = false;
                $usuario->desactivado_en = now();
                $usuario->save();

                $fechaDisponible = $usuario->fechaDisponibleReactivacion()?->format('d/m/Y');
                $mensajeAlerta = "Usuario '{$usuario->nombre}' DESACTIVADO. Por política de seguridad y licenciamiento, no podrá ser reactivado durante los próximos 10 días continuos (disponible el {$fechaDisponible}).";
            }

            BitacoraAuditoria::create([
                'usuario_id' => Auth::id(),
                'modulo' => 'USUARIOS',
                'accion' => $usuario->activo ? 'ACTIVAR' : 'DESACTIVAR',
                'tabla' => 'usuarios',
                'registro_id' => $usuario->id,
                'datos_nuevos' => [
                    'activo' => $usuario->activo,
                    'desactivado_en' => $usuario->desactivado_en?->toDateTimeString(),
                ],
                'direccion_ip' => request()->ip(),
                'agente_usuario' => request()->userAgent(),
            ]);
        });

        $this->dispatch('alerta', [
            'tipo' => $usuario->activo ? 'success' : 'warning',
            'mensaje' => $mensajeAlerta,
        ]);
    }

    /**
     * Abre el modal de Permisos Granulares y Excepciones Individuales
     */
    public function abrirModalPermisos(int $usuarioId): void
    {
        $this->usuarioPermisosId = $usuarioId;
        $this->usuarioPermisos = Usuario::with(['roles.permisos', 'permisosDirectos'])->findOrFail($usuarioId);
        $this->cargarEstadoPermisos();
        $this->mostrarModalPermisos = true;
    }

    public function cerrarModalPermisos(): void
    {
        $this->mostrarModalPermisos = false;
        $this->usuarioPermisosId = null;
        $this->usuarioPermisos = null;
        $this->permisosExcepciones = [];
    }

    public function cargarEstadoPermisos(): void
    {
        if (!$this->usuarioPermisos) {
            return;
        }

        $directos = [];
        foreach ($this->usuarioPermisos->permisosDirectos as $p) {
            $directos[$p->id] = (bool) $p->pivot->concedido;
        }

        $permisosRol = [];
        foreach ($this->usuarioPermisos->roles as $r) {
            foreach ($r->permisos as $p) {
                $permisosRol[$p->id] = true;
            }
        }

        $todosPermisos = \App\Models\Permiso::orderBy('modulo')->orderBy('nombre')->get();
        $this->permisosExcepciones = [];

        foreach ($todosPermisos as $p) {
            $tieneRol = isset($permisosRol[$p->id]);
            $tieneExcepcion = array_key_exists($p->id, $directos);

            if ($tieneExcepcion) {
                $estado = $directos[$p->id] ? 'concedido' : 'revocado';
            } else {
                $estado = $tieneRol ? 'heredado_activo' : 'heredado_inactivo';
            }

            $this->permisosExcepciones[$p->id] = $estado;
        }
    }

    /**
     * Modifica el estado de excepción de un permiso para el usuario
     * Estados: 'conceder' (fuerza activo), 'revocar' (fuerza inactivo), 'heredado' (vuelve al rol)
     */
    public function cambiarExcepcionPermiso(int $permisoId, string $nuevoEstado): void
    {
        $operador = Auth::user();
        if (!$operador || (!$operador->esSuperAdmin() && !$operador->tieneRol('Administrador') && !$operador->tienePermiso('usuarios.modificar'))) {
            abort(403, 'No posee permisos para modificar permisos de usuarios.');
        }

        if (!$this->usuarioPermisos) {
            return;
        }

        $permiso = \App\Models\Permiso::findOrFail($permisoId);

        $permisosExclusivos = ['periodos.reabrir', 'sistema.arquitectura', 'sistema.respaldos_tecnicos', 'auditoria.purgar'];
        if (in_array($permiso->clave, $permisosExclusivos, true) && !$operador->esSuperAdmin()) {
            abort(403, 'Permiso exclusivo reservado para el Super Administrador.');
        }

        if ($nuevoEstado === 'heredado') {
            $this->usuarioPermisos->permisosDirectos()->detach($permisoId);
        } elseif ($nuevoEstado === 'conceder') {
            $this->usuarioPermisos->permisosDirectos()->syncWithoutDetaching([$permisoId => ['concedido' => true]]);
        } elseif ($nuevoEstado === 'revocar') {
            $this->usuarioPermisos->permisosDirectos()->syncWithoutDetaching([$permisoId => ['concedido' => false]]);
        }

        $this->usuarioPermisos->limpiarCachePermisos();
        $this->usuarioPermisos->load(['roles.permisos', 'permisosDirectos']);
        $this->cargarEstadoPermisos();

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Permiso '{$permiso->nombre}' actualizado para {$this->usuarioPermisos->nombre}.",
        ]);
    }

    /**
     * Restablece todos los permisos al rol asignado eliminando excepciones individuales
     */
    public function restablecerPermisosARol(): void
    {
        $operador = Auth::user();
        if (!$operador || (!$operador->esSuperAdmin() && !$operador->tieneRol('Administrador') && !$operador->tienePermiso('usuarios.modificar'))) {
            abort(403, 'No posee permisos para modificar permisos de usuarios.');
        }

        if (!$this->usuarioPermisos) {
            return;
        }

        $this->usuarioPermisos->permisosDirectos()->detach();
        $this->usuarioPermisos->limpiarCachePermisos();
        $this->usuarioPermisos->load(['roles.permisos', 'permisosDirectos']);
        $this->cargarEstadoPermisos();

        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => "Se eliminaron todas las excepciones individuales. Los permisos ahora se rigen 100% por el rol asignado.",
        ]);
    }

    public function render()
    {
        $relaciones = ['roles'];
        try {
            if (Schema::hasTable('vendedores')) {
                $relaciones[] = 'vendedor';
            }
            if (Schema::hasTable('cajas') && Schema::hasColumn('cajas', 'usuario_id')) {
                $relaciones[] = 'caja';
                $relaciones[] = 'cajas';
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        $query = Usuario::with($relaciones);

        if (trim($this->busqueda) !== '') {
            $query->where(function ($q) {
                $q->whereLike('nombre', '%' . $this->busqueda . '%', caseSensitive: false)
                  ->orWhereLike('cedula', '%' . $this->busqueda . '%', caseSensitive: false)
                  ->orWhereLike('email', '%' . $this->busqueda . '%', caseSensitive: false);
            });
        }

        $cajasDisponibles = collect();
        $depositos = collect();
        try {
            if (Schema::hasTable('cajas')) {
                $cajasDisponibles = Caja::with('usuario')->where('activa', true)->orderBy('nombre')->get();
            }
            if (Schema::hasTable('depositos')) {
                $depositos = Deposito::where('activo', true)->get();
            }
        } catch (\Throwable $e) {
            // Tolerante
        }

        return view('livewire.admin.gestion-usuarios', [
            'usuarios' => $query->orderBy('id', 'desc')->paginate(10),
            'roles' => Rol::orderBy('id')->get(),
            'permisosAgrupados' => \App\Models\Permiso::orderBy('modulo')->orderBy('nombre')->get()->groupBy('modulo'),
            'cajasDisponibles' => $cajasDisponibles,
            'depositos' => $depositos,
            'limiteUsuarios' => ConfiguracionSistema::limiteUsuarios(),
            'totalUsuariosActivos' => ConfiguracionSistema::totalUsuariosActivos(),
            'totalUsuariosInactivos' => ConfiguracionSistema::totalUsuariosInactivos(),
            'totalUsuariosEnfriamiento' => ConfiguracionSistema::totalUsuariosEnEnfriamiento(),
            'totalUsuarios' => ConfiguracionSistema::totalUsuariosRegistrados(),
            'porcentajeUso' => ConfiguracionSistema::porcentajeUsoUsuarios(),
            'puedeCrearMas' => ConfiguracionSistema::puedeCrearMasUsuarios(),
            'configLicencia' => ConfiguracionSistema::obtener(),
        ]);
    }
}
