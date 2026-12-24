<?php

namespace App\Livewire\Admin;

use App\Mail\BienvenidaUsuarioMail;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioAuditoria;
use App\Services\ServicioCorreoPlataforma;
use App\Traits\ConOrdenamientoTabla;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin', ['titulo' => 'Usuarios y Roles (RBAC)', 'moduloActivo' => 'usuarios'])]
class GestionUsuarios extends Component
{
    use ConOrdenamientoTabla;
    use WithPagination;

    public string $pestana = 'usuarios';

    public string $busqueda = '';

    public string $filtroRol = '';

    public string $filtroEstado = '';

    // Modal de creación / edición de usuario
    public bool $mostrarModalUsuario = false;

    #[Locked]
    public ?int $usuarioIdEdicion = null;

    public string $nombre = '';

    public string $email = '';

    public string $telefono = '';

    public string $titulo_profesional = '';

    public string $password = '';

    public int $rol_id = 0;

    public bool $activo = true;

    public bool $enviar_bienvenida = true;

    // Gestión de matriz de permisos por rol
    #[Locked]
    public ?int $rolSeleccionadoId = null;

    /** @var array<int> */
    public array $permisosRolSeleccionado = [];

    public function mount(): void
    {
        $rolEditor = Rol::query()->where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->first()
            ?? Rol::query()->orderBy('id')->first();

        if ($rolEditor) {
            $this->seleccionarRol($rolEditor->id);
        }
    }

    protected function columnasOrdenables(): array
    {
        return [
            'nombre' => 'usuarios.nombre',
            'email' => 'usuarios.email',
            'activo' => 'usuarios.activo',
            'created_at' => 'usuarios.created_at',
        ];
    }

    public function updatedBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroRol(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroEstado(): void
    {
        $this->resetPage();
    }

    public function cambiarPestana(string $pestana): void
    {
        if (in_array($pestana, ['usuarios', 'roles'], true)) {
            $this->pestana = $pestana;
        }
    }

    public function abrirModalCrear(): void
    {
        $this->autorizar('usuarios.gestionar');

        $this->resetValidation();
        $this->usuarioIdEdicion = null;
        $this->nombre = '';
        $this->email = '';
        $this->telefono = '';
        $this->titulo_profesional = '';
        $this->password = '';
        $this->activo = true;
        $this->enviar_bienvenida = true;
        $this->rol_id = (int) (Rol::query()->where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->value('id') ?? Rol::query()->value('id') ?? 0);
        $this->mostrarModalUsuario = true;
    }

    public function abrirModalEditar(int $usuarioId): void
    {
        $this->autorizar('usuarios.gestionar');

        $usuario = Usuario::query()->with(['roles.permisos', 'permisosDirectos'])->findOrFail($usuarioId);

        /** @var Usuario $actor */
        $actor = Auth::user();
        $this->verificarAutorizacionSobreUsuarioObjetivo($actor, $usuario);

        $this->resetValidation();
        $this->usuarioIdEdicion = $usuario->id;
        $this->nombre = $usuario->nombre;
        $this->email = $usuario->email;
        $this->telefono = (string) ($usuario->telefono ?? '');
        $this->titulo_profesional = (string) ($usuario->titulo_profesional ?? '');
        $this->password = '';
        $this->activo = (bool) $usuario->activo;
        $this->rol_id = (int) ($usuario->roles->first()?->id ?? 0);
        $this->mostrarModalUsuario = true;
    }

    public function guardarUsuario(): void
    {
        $this->autorizar('usuarios.gestionar');

        $esEdicion = $this->usuarioIdEdicion !== null;
        $this->email = Str::lower(trim($this->email));

        $reglas = [
            'nombre' => ['required', 'string', 'min:3', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('usuarios', 'email')->ignore($this->usuarioIdEdicion),
            ],
            'telefono' => ['nullable', 'string', 'max:30'],
            'titulo_profesional' => ['nullable', 'string', 'max:120'],
            'rol_id' => ['required', 'integer', 'exists:roles,id'],
            'activo' => ['boolean'],
            'password' => $esEdicion
                ? ['nullable', 'string', 'min:8', 'max:128']
                : ['required', 'string', 'min:8', 'max:128'],
        ];

        $datos = $this->validate($reglas, [
            'nombre.required' => 'El nombre es obligatorio.',
            'email.unique' => 'Ya existe otro usuario con este correo electrónico.',
            'rol_id.exists' => 'Debes seleccionar un rol válido.',
            'password.required' => 'Debes asignar una contraseña inicial de al menos 8 caracteres.',
            'password.min' => 'La contraseña debe contener al menos 8 caracteres.',
        ]);

        /** @var Usuario $actor */
        $actor = Auth::user();
        $rolDestinoPrevio = Rol::query()->with('permisos')->findOrFail((int) $datos['rol_id']);

        // Impedir escalada de privilegios: solo un Super Administrador puede asignar el rol Super Administrador
        if ($rolDestinoPrevio->clave === Rol::CLAVE_SUPER_ADMIN && ! $actor->esSuperAdmin()) {
            abort(403, 'Solo un Super Administrador puede asignar el rol Super Administrador.');
        }

        if (! $actor->esSuperAdmin()) {
            if ($esEdicion && $this->usuarioIdEdicion === $actor->id) {
                $rolActualActorId = (int) ($actor->roles()->value('roles.id') ?? 0);
                if ($rolDestinoPrevio->id !== $rolActualActorId) {
                    abort(403, 'No puedes cambiar tu propio rol.');
                }
            }

            foreach ($rolDestinoPrevio->permisos as $permisoDestino) {
                if (! $actor->tienePermiso($permisoDestino->clave)) {
                    abort(403, 'No puedes asignar un rol con permisos superiores a los tuyos.');
                }
            }
        }

        // Evitar auto-desactivación del usuario en sesión
        if ($esEdicion && $this->usuarioIdEdicion === Auth::id() && ! $datos['activo']) {
            $this->addError('activo', 'No puedes desactivar tu propia cuenta en sesión.');

            return;
        }

        $errorSuperAdmin = false;
        $prohibidoPorRol = false;
        $usuarioGuardado = null;

        DB::transaction(function () use ($datos, $esEdicion, $actor, &$errorSuperAdmin, &$prohibidoPorRol, &$usuarioGuardado): void {
            $usuarioActual = null;
            // Proteger atómicamente con lockForUpdate que siempre exista al menos un Super Administrador activo
            if ($esEdicion) {
                $usuarioActual = Usuario::query()
                    ->with(['roles.permisos', 'permisosDirectos'])
                    ->lockForUpdate()
                    ->findOrFail($this->usuarioIdEdicion);

                if (! $this->puedeGestionarUsuarioObjetivo($actor, $usuarioActual)) {
                    $prohibidoPorRol = true;

                    return;
                }

                $rolDestino = Rol::query()->findOrFail((int) $datos['rol_id']);
                if ($usuarioActual->activo && $usuarioActual->esSuperAdmin() && ($rolDestino->clave !== Rol::CLAVE_SUPER_ADMIN || ! $datos['activo'])) {
                    $superAdminsActivos = Usuario::query()
                        ->where('activo', true)
                        ->whereHas('roles', fn ($q) => $q->where('clave', Rol::CLAVE_SUPER_ADMIN))
                        ->lockForUpdate()
                        ->count();

                    if ($superAdminsActivos <= 1) {
                        $errorSuperAdmin = true;

                        return;
                    }
                }
            }

            $atributos = [
                'nombre' => trim($datos['nombre']),
                'email' => Str::lower(trim($datos['email'])),
                'telefono' => trim((string) ($datos['telefono'] ?? '')) !== '' ? trim((string) $datos['telefono']) : null,
                'titulo_profesional' => trim((string) ($datos['titulo_profesional'] ?? '')) !== '' ? trim((string) $datos['titulo_profesional']) : null,
                'activo' => (bool) $datos['activo'],
            ];

            $passwordCambiado = ! empty($datos['password']);
            if ($passwordCambiado) {
                $atributos['password'] = Hash::make($datos['password']);
            }

            if ($esEdicion && $usuarioActual instanceof Usuario) {
                $usuario = $usuarioActual;
                $usuario->update($atributos);
                if ($passwordCambiado || ! $datos['activo']) {
                    $usuario->forceFill(['remember_token' => Str::random(60)])->save();
                    if ($usuario->id !== $actor->id) {
                        $usuario->invalidarSesiones();
                    }
                }
            } else {
                $atributos['email_verificado_en'] = now();
                $usuario = Usuario::query()->create($atributos);
            }

            $usuario->roles()->sync([(int) $datos['rol_id']]);
            $usuarioGuardado = $usuario;
        });

        if ($prohibidoPorRol) {
            abort(403, 'Solo un Super Administrador puede editar cuentas con rol Super Administrador.');
        }

        if ($errorSuperAdmin) {
            $this->addError('rol_id', 'Debe permanecer al menos un Super Administrador activo en la plataforma.');

            return;
        }

        if ($usuarioGuardado instanceof Usuario) {
            if (! $esEdicion && $this->enviar_bienvenida && filter_var($usuarioGuardado->email, FILTER_VALIDATE_EMAIL)) {
                ServicioCorreoPlataforma::despachar(
                    $usuarioGuardado->email,
                    new BienvenidaUsuarioMail($usuarioGuardado, $rolDestinoPrevio->nombre)
                );
            }

            ServicioAuditoria::registrar(
                $esEdicion ? 'usuario.actualizado' : 'usuario.creado',
                ($esEdicion ? 'Actualizó' : 'Creó')." la cuenta {$usuarioGuardado->email} con rol {$rolDestinoPrevio->nombre}.",
                Usuario::class,
                $usuarioGuardado->id,
                ['rol' => $rolDestinoPrevio->clave, 'activo' => (bool) $usuarioGuardado->activo]
            );
        }

        $this->mostrarModalUsuario = false;
        $this->usuarioIdEdicion = null;
        $this->dispatch('alerta', mensaje: $esEdicion ? 'Usuario actualizado correctamente.' : 'Usuario creado correctamente.', tipo: 'success');
    }

    public function alternarEstadoUsuario(int $usuarioId): void
    {
        $this->autorizar('usuarios.gestionar');

        if ($usuarioId === Auth::id()) {
            $this->dispatch('alerta', mensaje: 'No puedes desactivar tu propia cuenta activa.', tipo: 'error');

            return;
        }

        $bloqueadoUltimoSuperAdmin = false;
        $prohibidoPorRol = false;
        $nuevoEstado = false;
        $emailAfectado = null;

        /** @var Usuario $actor */
        $actor = Auth::user();

        DB::transaction(function () use ($usuarioId, $actor, &$bloqueadoUltimoSuperAdmin, &$prohibidoPorRol, &$nuevoEstado, &$emailAfectado): void {
            $usuario = Usuario::query()->with(['roles.permisos', 'permisosDirectos'])->lockForUpdate()->findOrFail($usuarioId);
            $emailAfectado = $usuario->email;

            if (! $this->puedeGestionarUsuarioObjetivo($actor, $usuario)) {
                $prohibidoPorRol = true;

                return;
            }

            if ($usuario->activo && $usuario->esSuperAdmin()) {
                $superAdminsActivos = Usuario::query()
                    ->where('activo', true)
                    ->whereHas('roles', fn ($q) => $q->where('clave', Rol::CLAVE_SUPER_ADMIN))
                    ->lockForUpdate()
                    ->count();

                if ($superAdminsActivos <= 1) {
                    $bloqueadoUltimoSuperAdmin = true;

                    return;
                }
            }

            $nuevoEstado = ! $usuario->activo;
            $usuario->update(['activo' => $nuevoEstado]);
            if (! $nuevoEstado) {
                $usuario->forceFill(['remember_token' => Str::random(60)])->save();
                $usuario->invalidarSesiones();
            }
        });

        if ($prohibidoPorRol) {
            abort(403, 'Solo un Super Administrador puede activar o suspender cuentas Super Administrador.');
        }

        if ($bloqueadoUltimoSuperAdmin) {
            $this->dispatch('alerta', mensaje: 'Debe existir al menos un Super Administrador activo.', tipo: 'error');

            return;
        }

        ServicioAuditoria::registrar(
            $nuevoEstado ? 'usuario.activado' : 'usuario.suspendido',
            ($nuevoEstado ? 'Reactivó' : 'Suspendió')." la cuenta {$emailAfectado}.",
            Usuario::class,
            $usuarioId,
            ['activo' => $nuevoEstado]
        );

        $this->dispatch('alerta', mensaje: $nuevoEstado ? 'Usuario activado.' : 'Usuario suspendido.', tipo: 'info');
    }

    public function seleccionarRol(int $rolId): void
    {
        $this->autorizar('usuarios.ver');
        $this->resetValidation();

        $rol = Rol::query()->with('permisos')->findOrFail($rolId);
        $this->rolSeleccionadoId = $rol->id;
        $this->permisosRolSeleccionado = $rol->permisos->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function guardarPermisosRol(): void
    {
        $this->autorizar('roles.gestionar');

        if (! $this->rolSeleccionadoId) {
            return;
        }

        $rol = Rol::query()->with('permisos')->findOrFail($this->rolSeleccionadoId);
        if ($rol->clave === Rol::CLAVE_SUPER_ADMIN) {
            $this->dispatch('alerta', mensaje: 'El Super Administrador mantiene acceso total de forma automática.', tipo: 'warning');

            return;
        }

        /** @var Usuario $actor */
        $actor = Auth::user();
        if (! $actor->esSuperAdmin()) {
            $actor->loadMissing('roles');
            if ($actor->roles->contains('id', $rol->id)) {
                abort(403, 'No puedes modificar los permisos de tu propio rol.');
            }
        }

        $idsCrudos = array_values(array_unique(array_filter(
            array_map(static fn ($v) => is_scalar($v) && is_numeric($v) ? (int) $v : null, $this->permisosRolSeleccionado),
            static fn (?int $id) => $id !== null && $id > 0
        )));

        $permisosSolicitados = $idsCrudos !== []
            ? Permiso::query()->whereIn('id', $idsCrudos)->get(['id', 'clave'])
            : collect();

        if (! $actor->esSuperAdmin()) {
            foreach ($permisosSolicitados as $permisoSol) {
                if (! $actor->tienePermiso($permisoSol->clave)) {
                    abort(403, 'No puedes asignar permisos que tu cuenta no posee.');
                }
            }

            $idsSolicitados = $permisosSolicitados->pluck('id')->all();
            foreach ($rol->permisos as $permisoActual) {
                if (! in_array($permisoActual->id, $idsSolicitados, true) && ! $actor->tienePermiso($permisoActual->clave)) {
                    abort(403, 'No puedes revocar permisos que tu cuenta no posee.');
                }
            }
        }

        $idsValidos = $permisosSolicitados->pluck('id')->all();

        DB::transaction(function () use ($rol, $idsValidos): void {
            $rol->permisos()->sync($idsValidos);
        });

        ServicioAuditoria::registrar(
            'rol.permisos_actualizados',
            "Actualizó matriz de permisos del rol {$rol->nombre} (".count($idsValidos).' permisos).',
            Rol::class,
            $rol->id,
            ['permisos_count' => count($idsValidos)]
        );

        $this->dispatch('alerta', mensaje: "Permisos actualizados para el rol {$rol->nombre}.", tipo: 'success');
    }

    private function autorizar(string $permiso): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso($permiso)) {
            abort(403, 'No tienes permisos suficientes para ejecutar esta acción.');
        }
    }

    private function verificarAutorizacionSobreUsuarioObjetivo(Usuario $actor, Usuario $objetivo): void
    {
        if (! $this->puedeGestionarUsuarioObjetivo($actor, $objetivo)) {
            abort(403, 'No puedes modificar una cuenta con permisos superiores a los tuyos.');
        }
    }

    private function puedeGestionarUsuarioObjetivo(Usuario $actor, Usuario $objetivo): bool
    {
        if ($actor->esSuperAdminActivo()) {
            return true;
        }

        if ($objetivo->esSuperAdmin()) {
            return false;
        }

        if ($objetivo->id === $actor->id) {
            return true;
        }

        $objetivo->loadMissing(['roles.permisos', 'permisosDirectos']);

        foreach ($objetivo->roles as $rolObj) {
            foreach ($rolObj->permisos as $permisoObj) {
                if (! $actor->tienePermiso($permisoObj->clave)) {
                    return false;
                }
            }
        }

        foreach ($objetivo->permisosDirectos as $permisoDirecto) {
            if ((bool) ($permisoDirecto->pivot->concedido ?? true) && ! $actor->tienePermiso($permisoDirecto->clave)) {
                return false;
            }
        }

        return true;
    }

    public function render()
    {
        $this->autorizar('usuarios.ver');

        $consulta = Usuario::query()->with('roles');

        $termino = trim($this->busqueda);
        if ($termino !== '') {
            $terminoSeguro = addcslashes($termino, '%_\\');
            $consulta->where(function ($q) use ($terminoSeguro) {
                $q->whereLike('nombre', "%{$terminoSeguro}%")
                    ->orWhereLike('email', "%{$terminoSeguro}%")
                    ->orWhereLike('titulo_profesional', "%{$terminoSeguro}%");
            });
        }

        if ($this->filtroRol !== '') {
            $rolId = (int) $this->filtroRol;
            $consulta->whereHas('roles', fn ($q) => $q->where('roles.id', $rolId));
        }

        if ($this->filtroEstado === 'activos') {
            $consulta->where('activo', true);
        } elseif ($this->filtroEstado === 'inactivos') {
            $consulta->where('activo', false);
        }

        $this->aplicarOrdenamiento($consulta, 'usuarios.id', 'desc');

        $roles = Rol::query()->withCount(['usuarios', 'permisos'])->orderBy('id')->get();
        $permisosAgrupados = Permiso::query()->orderBy('modulo')->orderBy('clave')->get()->groupBy('modulo');

        return view('livewire.admin.gestion-usuarios', [
            'usuarios' => $consulta->paginate(10),
            'roles' => $roles,
            'permisosAgrupados' => $permisosAgrupados,
            'rolActivo' => $roles->firstWhere('id', $this->rolSeleccionadoId),
            'puedeGestionarUsuarios' => (bool) Auth::user()?->tienePermiso('usuarios.gestionar'),
            'puedeGestionarRoles' => (bool) Auth::user()?->tienePermiso('roles.gestionar'),
        ]);
    }
}
