# 02. Inventario Forense de Funciones Ocultas, Inactivas y Dormidas

Este documento recoge la auditoría forense integral de todas aquellas capacidades, interruptores, pantallas, rutas y fragmentos lógicos presentes en el repositorio que no se encuentran a simple vista para un usuario estándar o que permanecen en un estado desactivado, dormido o desconectado.

---

## 1. Tabla Maestra Consolidada de Hallazgos

| Categoría | Nombre / Función | Ubicación Exacta | Estado Real | Qué Hace | Cómo Activarla o Qué Falta | Recomendación |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **1. Feature Flags** | Kill Switch Maestro (`sistema_activo`) | `app/Models/ConfiguracionSistema.php` (Línea 23)<br>`app/Http/Middleware/VerificarSistemaActivo.php` | Desactivable | Suspende el acceso a todo el ERP con pantalla HTTP 503 (`sistema-bloqueado.blade.php`), reservando acceso exclusivo al SuperAdmin (`Usuario0`). | Interruptor en `/admin/super-root` (método `guardarEstadoSistema`). Por defecto: `true`. | **Mantener**: Es el mecanismo de protección comercial ante mora o contingencia. |
| **1. Feature Flags** | Modo de Operación (`modo_operacion`) | `app/Models/ConfiguracionSistema.php` (Línea 36) | Configurable | Conmuta la operación del sistema entre `COMERCIO`, `RESTAURANTE` o `HIBRIDO`. Oculta o muestra Salón/Mesas, KDS y Producción en la barra lateral. | Columna `modo_operacion` en `configuracion_sistema`. Opciones: `COMERCIO` (default), `RESTAURANTE`, `HIBRIDO`. | **Mantener**: Permite vender la misma base de código para tiendas o restaurantes. |
| **1. Feature Flags** | Banderas Modulares de Licencia | `app/Models/ConfiguracionSistema.php` (Líneas 57-65)<br>`app/Livewire/Admin/ConsolaSuperAdmin.php` (Líneas 47-54) | Activas por defecto | Banderas booleanas: `modulo_pos_activo`, `modulo_facturacion_fiscal_activo`, `modulo_inventario_activo`, `modulo_contabilidad_activo`, `modulo_nomina_activo`, `modulo_bancos_activo`, `modulo_credito_activo`, `modulo_boletos_activo`. | Gestionadas desde `/admin/super-root` en la tarjeta "Módulos Habilitados en la Licencia". | **Mantener y Vincular**: Conectar `modulo_bancos_activo` y `modulo_boletos_activo` como Guards duros en sus respectivas rutas. |
| **1. Feature Flags** | Parámetros de Propina y Comanda | `app/Models/ConfiguracionSistema.php` (Líneas 37-39) | Oculto en UI de Empresa | `porcentaje_servicio` (default: 10.00), `cobrar_servicio_por_defecto` (default: false), `imprimir_comanda_cocina` (default: true). | Se modifican por BD o seeder gastronómico. Falta formulario en `/admin/empresa` para el gerente de restaurante. | **Completar**: Añadir campos visuales en `GestionEmpresa` si `modo_operacion !== COMERCIO`. |
| **1. Feature Flags** | Sincronización Automática de Tasa BCV | `app/Models/ConfiguracionSistema.php` (Línea 33)<br>`app/Console/Commands/ActualizarTasaBcvCommand.php` | Configurable | Conmuta entre tasa manual o consulta programada al BCV a las 17:30. | Se activa en `/admin/monedas` o `/admin/super-root` con la bandera `auto_actualizar_tasa`. | **Mantener**: Muy útil para no depender de ingreso manual diario. |
| **2. Rutas Ocultas** | Puerta Secreta Maestro (`/root0`) | `routes/web.php` (Línea 55)<br>`app/Livewire/Auth/LoginSecretoSuperAdmin.php` | Oculta | Login exclusivo para `Usuario0` con protección de Rate Limiter (5 intentos/min) y sin enlace en menús. | Acceso por URL directa: `http://servidor:8000/root0`. | **Mantener**: Acceso de emergencia para soporte técnico y distribuidor. |
| **2. Rutas Ocultas** | Acceso Secreto Dinámico (`/sec/{codigo}`) | `routes/web.php` (Línea 56 y 163)<br>`app/Livewire/Auth/LoginSecretoSuperAdmin.php` | Oculta | Redirección dinámica basada en el valor de `codigo_secreto_acceso` de la tabla `configuracion_sistema`. | Acceso por URL directa: `http://servidor:8000/sec/{codigo}` o `http://servidor:8000/{codigo}`. | **Mantener**: Permite cambiar el slug secreto si el cliente descubre `/root0`. |
| **2. Rutas Ocultas** | Consola Master SuperAdmin (`/admin/super-root`) | `routes/web.php` (Línea 147)<br>`app/Livewire/Admin/ConsolaSuperAdmin.php` | Semi-oculta | Consola del distribuidor de software: límites de usuarios, cajas, sucursales, facturas, generador de llaves y kill switch. | Solo visible en el pie de la barra lateral para usuarios con `esSuperAdmin() === true`. | **Mantener**: Blindada por middleware y chequeo en método `boot()`. |
| **2. Rutas Ocultas** | Endpoint POST Ajuste Hosting | `routes/web.php` (Línea 150) | Sin interfaz dedicada | Endpoint `POST /admin/ajustar-almacenamiento` para sobreescribir la cuota máxima en MB de la BD. | Se invoca vía modal emergente en la barra lateral por el SuperAdmin. | **Mantener**: Operativo para control de hosting. |
| **3. Backend Activado** | Tomas Físicas de Inventario | `app/Models/TomaInventario.php`<br>`app/Models/DetalleTomaInventario.php`<br>`app/Livewire/Admin/GestionTomasInventario.php`<br>`resources/views/livewire/admin/gestion-tomas-inventario.blade.php` | **Activo y Operativo** | Módulo de auditoría física cíclica con conteo a ciegas, cálculo reactivo de diferencias y calibración con Kárdex en `/admin/tomas-inventario`. | Acceso directo en barra lateral bajo Inventario (Ruta: `admin.tomas_inventario`). | **Completado y Operativo**. |
| **3. Backend Activado** | Traslados de Mercancía entre Depósitos | `app/Models/TrasladoMercancia.php`<br>`app/Models/DetalleTrasladoMercancia.php`<br>`app/Livewire/Admin/GestionTraslados.php`<br>`resources/views/livewire/admin/gestion-traslados.blade.php` | **Activo y Operativo** | Despacho con `lockForUpdate`, guía en tránsito, recepción atómica con Kárdex y reversión por anulación en `/admin/traslados`. | Acceso directo en barra lateral bajo Inventario (Ruta: `admin.traslados`). | **Completado y Operativo**. |
| **3. Backend Activado** | Control de Lotes y Vencimiento FEFO | `app/Models/ProductoLote.php`<br>Tabla: `producto_lotes`<br>`KardexInventarioService::procesarSalidaLoteFEFO` | **Activo y Operativo** | Lógica FEFO integrada en Punto de Venta y Compras. Insumos con vencimiento próximo sugeridos automáticamente. | Integrado en `PuntoVenta.php`, `GestionCompras.php` y `KardexInventarioService.php`. | **Completado y Operativo**. |
| **3. Backend Activado** | Trazabilidad de Seriales / IMEI | `app/Models/ProductoSerial.php`<br>Tabla: `producto_seriales`<br>`KardexInventarioService::marcarSerialFacturado` | **Activo y Operativo** | Registro de seriales/IMEI al comprar y marcación de salida a `FACTURADO` al vender. | Integrado en `PuntoVenta.php`, `GestionCompras.php` y `KardexInventarioService.php`. | **Completado y Operativo**. |
| **3. Backend Dormido** | Modelo Huérfano AsientoContable | `app/Models/AsientoContable.php` | Huérfana | Clase que hereda de `ComprobanteDiario` con el trait `InmutableFinanciero`. | El sistema usa directamente `ComprobanteDiario` y `AsientoDetalle`. | **Alias Documentado**: Mantiene compatibilidad con módulos externos. |
| **3. Backend Dormido** | Tabla Legada producto_combos | `database/migrations/*_000021_...`<br>`app/Models/ProductoCombo.php` | Legada / Redundante | Primera implementación de combos, sustituida en la migración 32 por `producto_combo_items`. | `Producto.php` mantiene un getter de compatibilidad. | **Conservar por retrocompatibilidad** con migraciones antiguas. |
| **3. Backend Activado** | Bitácoras de Auditoría Unificadas | `app/Models/BitacoraAuditoria.php`<br>`app/Livewire/Admin/VisorAuditoria.php`<br>`resources/views/livewire/admin/visor-auditoria.blade.php` | **Activo y Operativo** | Visor forense unificado en `/admin/auditoria` con 2 pestañas: Diffs de Modelos (`audit_logs`) y Eventos del Sistema (`bitacoras_auditoria`). | Selector interactivo de pestañas con filtros reactivos y modales diferenciales. | **Completado y Operativo**. |
| **4. Componentes Conectados** | Modal de Autorización en Caliente (Supervisor) | `app/Livewire/Componentes/AutorizacionSupervisorModal.php`<br>`resources/views/components/layouts/app.blade.php:412` | **Activo y Conectado** | Modal global con validación de PIN/contraseña de supervisor conectado a POS y Facturas. | Invocado vía evento `solicitar-autorizacion-supervisor` para anulaciones, vaciado de tickets y descuentos. | **Completado y Operativo**. |
| **4. Componentes Conectados** | Emisión de Boletos de Transporte Aéreo | `app/Livewire/Admin/GestionFacturas.php`<br>`app/Models/BoletoAereo.php` | **Enlace Directo en Menú** | Emite documentos especiales SENIAT de 14 caracteres con datos de vuelo, pasajero y tarifas bimonetarias. | Enlace directo en barra lateral bajo "Boletos Aéreos" (`/admin/facturas?tab=boletos`) con control de licencia. | **Completado y Operativo**. |
| **4. Componentes Conectados** | CRUD de Cuentas Bancarias de 20 Dígitos | `app/Livewire/Admin/GestionMonedas.php`<br>`app/Models/CuentaBancaria.php` | **Enlace Directo en Menú** | Control de bancos, tipo de cuenta (corriente/ahorro) y números de 20 dígitos de Venezuela. | Enlace directo en barra lateral bajo "Tesorería & Bancos" (`/admin/monedas?tab=bancos`) con control de licencia. | **Completado y Operativo**. |
| **5. Permisos Corregidos** | 22 Permisos Requeridos Sembrados en BD | `database/seeders/PermisosCarpetasSeeder.php` | **Resuelto y Sembrado** | Los 22 permisos requeridos por el código fueron incorporados formalmente de forma idempotente y asignados a roles operativos. | Ejecutado y verificado en `PermisosCarpetasSeeder.php`. | **Completado y Operativo**. |
| **5. Permisos Desconectados** | 95 Permisos Creados pero Nunca Verificados | `database/seeders/UsuarioSeeder.php` | Dormidos | Permisos granulares (`caja.abrir`, `inventario.trasladar`, `contabilidad.plan_cuentas`, `.ver`, `.editar`) generados en BD pero ignorados. | Implementar la verificación en los componentes correspondientes o podar permisos redundantes. | **Revisar / Conectar**: Implementar el chequeo para lograr control granular fino. |
| **6. Comandos Ocultos** | Compactador Físico de Base de Datos | `app/Console/Commands/CompactarBaseDatos.php` (`erp:compactar-bd`) | Solo CLI / Cron | Purga auditoría antigua (>90d), sesiones expiradas (>7d) y ejecuta `OPTIMIZE TABLE` (MySQL) o `VACUUM` (SQLite/PostgreSQL). | Se ejecuta vía terminal o automáticamente en cron los domingos a las 02:00 am. | **Mantener**: Mantiene el hosting y la base de datos ligera. |
| **6. Comandos Ocultos** | Auditor Forense de Integridad | `app/Console/Commands/VerificarIntegridadErp.php` (`erp:verificar-integridad`) | Solo CLI | Audita la partida doble, existencias negativas, usuarios, cuota de hosting y correlativos fiscales. | Ejecutar: `php artisan erp:verificar-integridad`. No tiene botón en la interfaz web. | **Mantener y Exponer**: Podría agregarse un botón "Auditar Sistema" en `/admin/super-root`. |
| **6. Comandos Ocultos** | Optimizador de Caché de Producción | `app/Console/Commands/OptimizarProduccion.php` (`erp:optimizar`) | Solo CLI | Limpia y recompila las cachés de configuración, rutas y vistas Blade. | Ejecutar: `php artisan erp:optimizar`. | **Mantener**: Vital tras cada despliegue en servidor. |
| **7. Automatismos** | Enfriamiento Obligatorio de 10 Días de Usuarios | `app/Models/Usuario.php` (Línea 54)<br>`app/Models/ConfiguracionSistema.php` (Línea 327) | Silencioso | Si un usuario es desactivado, no puede ser reactivado antes de 10 días para evitar burlar el límite de usuarios de la licencia. | Regla embebida en el modelo `Usuario`. Bloquea la reactivación informando los días restantes. | **Mantener**: Blindaje comercial de primer nivel contra manipulación de licencias. |
| **7. Automatismos** | Inmutabilidad Financiera Dura | `app/Traits/InmutableFinanciero.php` | Silencioso / Defensivo | Intercepta el evento `deleting` de Eloquent y arroja `DomainException` si se intenta borrar facturas, compras, kárdex o asientos. | Regla a nivel de ORM. Cualquier reversión debe ser por Nota de Crédito o anulación formal. | **Mantener**: Garantía obligatoria para cumplir con SENIAT y VEN-NIF. |
| **7. Automatismos** | Atajos de Teclado del POS (F2 a F12) | `resources/views/livewire/punto-venta.blade.php` (Líneas 21-30) | Teclado | F2=Buscar, F3=Consultar Precio, F4/F12=Cobrar, F6=Vitrina, F7=Aparcar, F8=Arqueo, F9=Tickets Espera, F10=Movimiento Caja, ESC=Cerrar modales. | Funciona nativamente en el navegador sin aviso ruidoso. | **Mantener y Difundir**: Documentar en manual de usuario para cajeros. |
| **8. Seeders** | 10 Seeders Orquestados | `database/seeders/DatabaseSeeder.php` | Operativo | Los 10 seeders del sistema son llamados en orden en `DatabaseSeeder.php`. | Se ejecutan mediante `php artisan migrate --seed`. | **Mantener**: El seeder `HistorialCincoDiasSeeder` es extraordinario para demostraciones comerciales. |

---

## 2. Detalle de las 8 Categorías Forenses

### Categoría 1: Módulos y Funciones Apagados por Configuración o Feature Flags
El modelo `app/Models/ConfiguracionSistema.php` y la tabla `configuracion_sistema` concentran las banderas maestras:
- **`sistema_activo` (boolean, default: `true`):** Controla el Kill Switch. Si se establece en `false`, el middleware `VerificarSistemaActivo` intercepta todas las peticiones (salvo las del SuperAdmin) y responde con código HTTP 503 (`sistema-bloqueado.blade.php`).
- **`modo_operacion` (string, default: `'COMERCIO'`):** Puede ser `'COMERCIO'`, `'RESTAURANTE'` o `'HIBRIDO'`. Condiciona las opciones de menú en `resources/views/components/barra-lateral.blade.php`:
  ```php
  $soportaRestaurante = $configSistema ? $configSistema->soportaRestaurante() : false;
  ```
- **Banderas de Módulos de Licencia:**
  - `modulo_pos_activo`
  - `modulo_facturacion_fiscal_activo`
  - `modulo_inventario_activo`
  - `modulo_contabilidad_activo`
  - `modulo_nomina_activo`
  - `modulo_bancos_activo`
  - `modulo_credito_activo`
  - `modulo_boletos_activo`
- **Límites Físicos de la Licencia:** `limite_usuarios`, `limite_cajas`, `limite_sucursales`, `limite_facturas_mes`, `almacenamiento_maximo_mb`.

---

### Categoría 2: Rutas Ocultas, Secretas o Sin Enlace en el Menú
1. **`/root0` (`LoginSecretoSuperAdmin`):**
   - URL de rescate para el distribuidor. Si el sistema está completamente bloqueado por falta de pago o licencia vencida, permite iniciar sesión como `Usuario0@usuario0.com`.
2. **`/sec/{codigo}` y `/{codigo_secreto}`:**
   - Redirección dinámica programada en `routes/web.php` (Líneas 163-171): cualquier solicitud que coincida con el campo `codigo_secreto_acceso` en BD redirige a la consola secreta.
3. **`/admin/super-root` (`ConsolaSuperAdmin`):**
   - Oculta para cajeros, contadores y administradores normales. Solo se renderiza en la barra lateral si el usuario logueado responde afirmativamente a `esSuperAdmin()`.
4. **`/admin/ajustar-almacenamiento` (POST):**
   - Ruta que procesa la ampliación o reducción manual de almacenamiento del servidor en megabytes.

---

### Categoría 3: Lógica de Backend Lista pero Sin Interfaz (Funciones Dormidas)
1. **Tomas de Inventario Físico (`tomas_inventario` y `detalles_toma_inventario`):**
   - Los modelos [TomaInventario.php](file:///home/central/Escritorio/Prueba/app/Models/TomaInventario.php) y [DetalleTomaInventario.php](file:///home/central/Escritorio/Prueba/app/Models/DetalleTomaInventario.php) poseen relaciones con depósitos, usuarios, códigos de conteo y fechas de apertura y cierre. No existe ninguna vista Blade ni componente Livewire enlazado a esta tabla.
2. **Traslados de Mercancía (`traslados_mercancia` y `detalles_traslado_mercancia`):**
   - Los modelos [TrasladoMercancia.php](file:///home/central/Escritorio/Prueba/app/Models/TrasladoMercancia.php) y [DetalleTrasladoMercancia.php](file:///home/central/Escritorio/Prueba/app/Models/DetalleTrasladoMercancia.php) contienen campos para número de guía, depósito de origen, depósito de destino, fecha de despacho, fecha de recepción y estados. Falta la interfaz para despachar y confirmar la recepción del traslado.
3. **Lotes y Seriales:**
   - La tabla `producto_lotes` y el método `KardexInventarioService::procesarSalidaLoteFEFO` descuentan existencias ordenadas por fecha de expiración, pero en el punto de venta la venta se procesa como producto general a menos que se le pase el parámetro `$numeroLote`. No hay modal que obligue al cajero a seleccionar el lote específico.
   - De igual forma, `producto_seriales` permite registrar IMEIs y marcarlos como vendidos (`marcarSerialFacturado`), pero no existe un input en la vista de cobro del POS para escanear el serial individual de un equipo celular o electrodoméstico.
4. **Doble Bitácora Forense:**
   - `AuditLog` (modelo que registra diffs antes/después en JSON) sí tiene visor en `/admin/auditoria`.
   - `BitacoraAuditoria` (tabla `bitacoras_auditoria`), utilizada intensamente para registrar eventos del sistema (login secreto, cierres contables, etc.), no tiene interfaz de consulta en el visor actual.

---

### Categoría 4: Componentes Livewire, Vistas, Pestañas y Modales Ocultos
1. **`AutorizacionSupervisorModal` (`app/Livewire/Componentes/AutorizacionSupervisorModal.php`):**
   - Componente completamente terminado y montado en `resources/views/components/layouts/app.blade.php:412` mediante `<livewire:componentes.autorizacion-supervisor-modal />`.
   - Escucha el evento `#[On('solicitar-autorizacion-supervisor')]`.
   - Permite ingresar usuario y contraseña/PIN de un administrador para autorizar descuentos, anulaciones o aperturas de gaveta sin cerrar la sesión del cajero.
   - **Hallazgo:** Ningún componente activo (POS, Facturas, Compras) emite este evento; cada componente implementó temporalmente su propia validación local de PIN.
2. **Pestaña de Boletos Aéreos en `GestionFacturas`:**
   - Ubicada dentro de la pantalla de Facturas (`/admin/facturas`) bajo la variable `$pestanaActiva = 'boletos'`. Cuenta con modal para emitir boletos de transporte aéreo bajo normativa SENIAT SNAT/2011/00071, pero permanece invisibilizada salvo que el usuario cambie de pestaña.
3. **Pestaña de Cuentas Bancarias en `GestionMonedas`:**
   - CRUD completo de cuentas bancarias de 20 dígitos y saldos contables ubicado dentro de la vista de Monedas y Tasas de Cambio.

---

### Categoría 5: Permisos y Roles Desconectados

#### A. Permisos Verificados en Código pero NO Creados en los Seeders (22 Permisos Críticos):
Si un usuario con un rol operativo ordinario intenta acceder a estas funciones, el método `tienePermiso(...)` devolverá `false` porque la clave no existe en la tabla `permisos`:
1. `sistema.configurar` (usado en barra lateral para Datos de Empresa y Sucursales)
2. `ventas.modificar` (usado en punto de venta y cotizaciones)
3. `categorias.revisar` (usado en barra lateral)
4. `categorias.modificar` (usado en CRUD de categorías)
5. `categorias.crear` (usado en modal de creación)
6. `compras.modificar` (usado en compras y cuentas por pagar)
7. `contabilidad.modificar` (usado en comprobantes contables)
8. `ventas.auditar` (usado en consultas de ventas)
9. `inventario.modificar` (usado en ajustes de stock)
10. `monedas.revisar` (usado en barra lateral)
11. `monedas.modificar` (usado en actualización de tasas)
12. `nomina.modificar` (usado en liquidación de nómina)
13. `precios.revisar` (usado en barra lateral)
14. `precios.modificar` (usado en edición de precios y márgenes)
15. `precios.auditar` (usado en visor de costos)
16. `productos.revisar` (usado en barra lateral)
17. `productos.modificar` (usado en catálogo)
18. `productos.crear` (usado en nuevo producto)
19. `usuarios.modificar` (usado en gestión de usuarios)
20. `caja.supervisar` (usado en aperturas y arqueos)
21. `restaurante.modificar` (usado en salón de mesas)
22. `periodos.cerrar` (usado en barra lateral para Períodos Fiscales)

> [!WARNING]
> Los usuarios con rol `Administrador` o `Super Administrador` no notan este problema porque su rol tiene un bypass global en `tienePermiso()`. Sin embargo, cualquier rol personalizado (ej. Gerente, Jefe de Compras) no podrá acceder a estas pantallas hasta que estos 22 permisos sean insertados en la base de datos.

#### B. Permisos Creados en Seeders pero NUNCA Verificados en el Código (95 Permisos):
Permisos creados en `database/seeders/UsuarioSeeder.php` que no son consultados por ningún componente ni vista:
- Acciones específicas de caja: `caja.abrir`, `caja.sangria`.
- Operaciones de venta: `ventas.cobrar`, `ventas.descuento_especial`, `clientes.crear`.
- Almacén y logística: `inventario.trasladar`, `inventario.conteo`, `productos.gestionar`.
- Contabilidad avanzada: `contabilidad.plan_cuentas`, `contabilidad.libros_seniat`, `contabilidad.estados_financieros`.
- Gastronomía: `restaurante.dividir_cuenta`.
- Auditoría técnica: `periodos.reabrir`, `sistema.arquitectura`, `sistema.respaldos_tecnicos`, `auditoria.purgar`.
- Acciones CRUD genéricas generadas automáticamente: todas las terminaciones `.ver`, `.editar`, `.eliminar`, `.anular`, `.imprimir`, `.exportar` de los 10 módulos principales.

---

### Categoría 6: Comandos Artisan y Scripts Ocultos
1. **`php artisan tasa:actualizar-bcv [--force]` (`app/Console/Commands/ActualizarTasaBcvCommand.php`):**
   - Consulta las APIs del BCV, obtiene el tipo de cambio oficial y actualiza la tabla `tasas_cambio` y `monedas`.
2. **`php artisan erp:compactar-bd [--dias-auditoria=90] [--dias-sesiones=7]` (`app/Console/Commands/CompactarBaseDatos.php`):**
   - Purga registros de auditoría que superen los 90 días de antigüedad.
   - Elimina sesiones inactivas de más de 7 días.
   - Ejecuta comandos nativos de bajo nivel para desfragmentar el disco: `OPTIMIZE TABLE` en MySQL / MariaDB, y `VACUUM` en SQLite / PostgreSQL.
3. **`php artisan erp:verificar-integridad` (`app/Console/Commands/VerificarIntegridadErp.php`):**
   - Verifica la consistencia contable: comprueba que ningún asiento tenga descuadre entre Debe y Haber.
   - Inspecciona que no existan existencias negativas en depósitos.
   - Valida la integridad de los correlativos fiscales y el estado de la licencia.
4. **`php artisan erp:optimizar` (`app/Console/Commands/OptimizarProduccion.php`):**
   - Ejecuta secuencialmente `config:clear`, `route:clear` y `view:clear`.
5. **Scripts Automatizados de Despliegue:**
   - `instalar_linux_mac.sh` / `instalar_windows.bat`: Instaladores completos interactivos.
   - `iniciar_linux_mac.sh` / `iniciar_windows.bat`: Lanzadores locales que abren el navegador en el puerto 8000 y arrancan `php artisan serve`.

---

### Categoría 7: Atajos, Comportamientos Silenciosos y Automatismos en Segundo Plano
1. **Atajos Globales de Teclado en el POS (`resources/views/livewire/punto-venta.blade.php`):**
   - `F2`: Enfoca de inmediato el cursor en la barra de escaneo/búsqueda.
   - `F3`: Abre el modal de consulta rápida de precios y stock.
   - `F4` o `F12`: Dispara la pasarela de cobro multimoneda.
   - `F6`: Abre la vitrina visual de productos por categorías.
   - `F7`: Aparca la venta actual y limpia la pantalla para atender al siguiente cliente.
   - `F8`: Abre el modal de arqueo de caja / corte X-Z.
   - `F9`: Muestra la lista de tickets aparcados para recuperarlos.
   - `F10`: Abre el formulario de movimiento de caja (ingresos o retiros).
   - `ESC`: Cierra cualquier modal activo y limpia el buscador.
2. **Tareas Programadas en Segundo Plano (`routes/console.php`):**
   - Sincronización diaria del BCV a las **17:30** (hora en que el BCV publica la cotización oficial del día siguiente).
   - Compactación y optimización de base de datos semanal los **domingos a las 02:00 AM**.
3. **Regla de Enfriamiento de Usuarios Desactivados (10 Días):**
   - Definida en `Usuario::DIAS_ENFRIAMIENTO_DESACTIVACION = 10`.
   - Cuando un operador comercial es desactivado en el sistema, el campo `desactivado_en` se estampa con la fecha actual. La aplicación prohíbe taxativamente reactivar al usuario antes de transcurrir 10 días continuos.
   - Esto evita que una empresa con licencia de 5 usuarios desactive un empleado por la mañana para activar otro por la tarde y volverlo a alternar al día siguiente.

---

### Categoría 8: Código Comentado y Seeders No Ejecutados
1. **Auditoría de Seeders:**
   - Se verificó que **todos** los seeders existentes en `database/seeders/` son llamados ordenadamente desde `DatabaseSeeder.php`:
     1. `UsuarioSeeder`
     2. `PermisosCarpetasSeeder`
     3. `MonedaSeeder`
     4. `ContabilidadSeeder`
     5. `InventarioSeeder`
     6. `TerceroSeeder`
     7. `NominaSeeder`
     8. `ModuloErpCompletoSeeder`
     9. `RestauranteSeeder`
     10. `HistorialCincoDiasSeeder`
   - No existen seeders huérfanos o sin ejecutar en el directorio.
2. **Código Comentado Relevante:**
   - La aplicación no presenta bloques muertos o "basura" de código antiguo en Blade o PHP.
   - La tabla `producto_combos` (migración 21) se conserva con un método de compatibilidad en `Producto.php`, pero toda la nueva lógica utiliza `producto_combo_items`.
