# 01. Radiografía General, Stack Técnico y Arquitectura de Módulos

## 1. Propósito del Sistema y Stack Tecnológico Real

### 1.1. Propósito General del Sistema
La aplicación es un **ERP Administrativo, Contable, Gastronómico y Punto de Venta (POS) Bimonetario (VES / USD)** de alta concurrencia, diseñado específicamente bajo el marco legal y tributario venezolano (**SENIAT**, Providencia Administrativa **SNAT/2026/00093 - G.O. 43.484**, Ley de Impuesto a las Grandes Transacciones Financieras **IGTF** y normativas contables **VEN-NIF**). 

Combina operaciones de comercio minorista (*retail*), cadenas multisucursal, facturación fiscal con imprenta digital y contingencia, restaurante con comandas táctiles y monitor de cocina (**KDS**), escandallos/rendimiento de recetas, nómina venezolana y contabilidad automática con partida doble estricta.

---

### 1.2. Stack Tecnológico Exacto y Versiones Reales
La información ha sido extraída directamente de [composer.json](file:///home/central/Escritorio/Prueba/composer.json) y [package.json](file:///home/central/Escritorio/Prueba/package.json):

| Componente | Versión Declarada / Paquete | Rol en la Aplicación |
| :--- | :--- | :--- |
| **Framework PHP** | `laravel/framework: ^12.0` | Núcleo de la aplicación web, ORM Eloquent, routing y CLI |
| **Entorno PHP Requerido** | `php: ^8.2` (Probado en PHP 8.2+) | Lenguaje de ejecución backend |
| **Pila Reactiva (Full-Stack)** | `livewire/livewire: ^3.5` | Reactividad SPA sin frontend desacoplado ni APIs intermedias |
| **Consola Interactiva** | `laravel/tinker: ^2.10.1` | REPL de administración y depuración |
| **Motor de Estilos CSS** | `tailwindcss: ^4.0.0` con `@tailwindcss/vite: ^4.0.0` | Framework de diseño utilitario (Tailwind v4) |
| **Empaquetador de Assets** | `vite: ^7.0.7` con `laravel-vite-plugin: ^2.0.0` | Compilador y *hot reloading* de assets |
| **Concurrencia de Procesos** | `concurrently: ^9.0.1` | Orquestación local (servidor, cola, logs y vite) |
| **Cliente HTTP Frontend** | `axios: ^1.11.0` | Peticiones asíncronas auxiliares |
| **Testing Backend** | `phpunit/phpunit: ^11.5.50` | Suite de pruebas unitarias y de integración (168 tests unitarios pasando) |
| **Pruebas y Mocks Dev** | `mockery/mockery: ^1.6`, `fakerphp/faker: ^1.23` | Generación de mocks y datos de prueba |
| **Logger en Tiempo Real** | `laravel/pail: ^1.2.2` | Visor de logs en consola |
| **Linter / Formateador** | `laravel/pint: ^1.24` | Estandarización de estilo de código PHP |
| **Entorno Docker Dev** | `laravel/sail: ^1.41` | Contenedores opcionales para desarrollo |

### 1.3. Extensiones de PHP Requeridas y Recomendadas
- **Obligatorias:** `ext-bcmath` (precisión matemática de decimales financieros), `ext-ctype`, `ext-curl` (consumo de APIs de cotizaciones BCV), `ext-dom`, `ext-fileinfo`, `ext-filter`, `ext-hash` (firmas criptográficas SHA-256 SENIAT), `ext-json`, `ext-mbstring` (manipulación segura de caracteres UTF-8), `ext-openssl`, `ext-pcre`, `ext-pdo`, `ext-pdo_mysql` o `ext-pdo_sqlite` o `ext-pdo_pgsql`, `ext-session`, `ext-tokenizer`, `ext-xml`.
- **Recomendadas para Producción:** `ext-intl` (formato de divisas y fechas), `ext-opcache` (precompilación JIT de scripts PHP), `ext-gd` o `ext-imagick` (para logos de empresa y fotos de catálogo).

---

## 2. Mapa de la Arquitectura del Sistema

El flujo de ejecución del sistema sigue una arquitectura por capas estrictamente tipada y transaccional:

```mermaid
flowchart TD
    A["Cliente HTTP / Navegador (Livewire 3 + Alpine.js)"] --> B["Kernel HTTP: bootstrap/app.php"]
    B --> C["Middleware: VerificarSistemaActivo"]
    C -->|Sistema Bloqueado / No SuperAdmin| D["HTTP 503: resources/views/sistema-bloqueado.blade.php"]
    C -->|Sistema Activo o SuperAdmin| E["Enrutador: routes/web.php"]
    E --> F["Componentes Livewire: app/Livewire/*"]
    F --> G["Capa de Servicios de Negocio: app/Services/*"]
    G --> H["Modelos Eloquent & Traits: app/Models/* & app/Traits/*"]
    H --> I["Capa de Persistencia (MySQL / SQLite / PostgreSQL)"]
    
    subgraph ServiciosEspecializados ["Servicios Especializados (app/Services/)"]
        S1["CalculadoraBimonedaService (Aritmética VES/USD/IGTF)"]
        S2["FacturacionFiscalService (Correlativos & Firma Digital SENIAT)"]
        S3["KardexInventarioService (CPP, FEFO, Combos)"]
        S4["ContabilidadAutomaticaService (Partida Doble VEN-NIF)"]
        S5["ServicioRecetas (Escandallos y Mermas)"]
        S6["ServicioPeriodoFiscal (Bloqueo Duro de Período)"]
        S7["ServicioTasaCambioApi (Sincronización BCV)"]
        S8["ServicioAlertaForense & ServicioBaseDatos"]
    end
    
    G -.-> ServiciosEspecializados
```

### 2.1. Desglose del Flujo:
1. **Rutas (`routes/web.php`):** Mapean URIs a componentes Livewire de página completa (`Volt`/Componentes de clase única) bajo layout base `components.layouts.app`.
2. **Middlewares:** 
   - `auth`: Exige sesión iniciada en usuarios comerciales.
   - `VerificarSistemaActivo` (`app/Http/Middleware/VerificarSistemaActivo.php`): Registrado globalmente en el grupo `web` en `bootstrap/app.php`. Evalúa `ConfiguracionSistema::estaActivo()` y la fecha de expiración de la licencia. Si el sistema está inactivo o vencido, bloquea cualquier petición comercial arrojando `HTTP 503` con la vista `sistema-bloqueado.blade.php`, permitiendo únicamente peticiones de `Usuario0` o rutas maestras (`/root0`, `/sec/{codigo}`).
3. **Capa Livewire (`app/Livewire/*`):** Maneja el estado reactivo, la validación de formularios y la captura de atajos de teclado (F2..F12). No ejecuta lógica SQL pesada directamente; delega en los Servicios.
4. **Capa de Servicios (`app/Services/*`):** Orquestadores transaccionales (`DB::transaction(...)`) con bloqueos pesimistas (`lockForUpdate()`). Garantizan atomicidad ACID entre inventario, facturación fiscal, kárdex y contabilidad de partida doble.
5. **Capa de Modelos y Traits (`app/Models/*`, `app/Traits/*`):**
   - Trait `InmutableFinanciero`: Intercepta el evento Eloquent `deleting` y arroja `DomainException` prohibiendo el borrado físico de facturas, compras, kárdex y asientos contables.
   - Trait `Auditable`: Registra diferenciales JSON (`array_diff_assoc`) en la tabla `audit_logs` omitiendo hashes de contraseñas y PINs.
6. **Base de Datos:** Estructurada en 76 tablas normalizadas por identificadores enteros (`BackedEnum: int`), precisión decimal de 4 dígitos para costos y tipos de cambio, e índices compuestos para reportes masivos.

---

## 3. Integraciones Externas y Comportamiento Fuera de Línea (*Offline*)

### 3.1. APIs de Tasas de Cambio (`app/Services/ServicioTasaCambioApi.php`)
El sistema integra múltiples pasarelas en cascada (*fallback*) para obtener automáticamente el tipo de cambio oficial del **Banco Central de Venezuela (BCV)** y del Euro:
1. **Endpoint Primario:** DolarApi Oficial (`https://ve.dolarapi.com/v1/dolares/oficial`).
2. **Endpoint Secundario:** DolarApi Listado (`https://ve.dolarapi.com/v1/dolares`).
3. **Endpoint Terciario:** PyDolarVE (`https://pydolarve.org/api/v1/dollar?page=bcv`).
4. **APIs Auxiliares registradas en el Directorio:** EnParaleloVzla, CriptoDolar, BCV Directo, ExchangeRate-API, DolarToday, API personalizada de libre configuración.

#### Comportamiento Sin Internet (Resiliencia Offline):
- Todas las consultas HTTP cuentan con un tiempo de espera estricto de 6 segundos (`Http::timeout(6)`).
- Si no hay conexión o los servidores remotos están caídos, el servicio atrapa la excepción (`catch (\Throwable $e)`), registra una advertencia en el log de Laravel (`Log::warning(...)`) y devuelve un arreglo seguro: `['exito' => false, 'tasa' => null, 'mensaje' => '...']`.
- **Bajo ninguna circunstancia se detiene el sistema ni se cae el punto de venta.**
- La aplicación continúa operando con la última tasa histórica registrada en la tabla `tasas_cambio` y congelada en la tabla `monedas`. Adicionalmente, el administrador o cajero autorizado puede sobrescribir o ingresar la tasa manualmente en `/admin/monedas`.

### 3.2. Formatos e Impresión Fiscal / Térmica (`app/Services/ServicioImpresionFiscal.php`)
- **Modo Térmico Directo ESC/POS:** Genera tramas de bytes sin requerir drivers de terceros ni internet:
  - Apertura de Gaveta de Dinero (Puerto RJ11): Secuencia estándar `\x1b\x70\x00\x19\xfa` (Pin 2) y `\x1b\x70\x01\x19\xfa` (Pin 5).
  - Corte Total de Papel: Secuencia `\x1d\x56\x41\x00`.
  - Formatos adaptables a bobinas de **58mm (32 columnas)** y **80mm (42-48 columnas)**.
- **Imprenta Digital Fiscal (SENIAT):**
  - Generación de Código QR reglamentario con enlace canónico oficial: `https://contribuyente.seniat.gob.ve/verificar-factura?emisor={RIF}&doc={FACTURA}&ctrl={CONTROL}&total={TOTAL}&hash={HASH}`.
  - Firma digital criptográfica **SHA-256** calculada localmente sin requerir acceso a servidores externos.
- **Modo de Contingencia Fiscal (Offline):**
  - Si no hay conexión o no se puede transmitir, el sistema permite marcar la factura con la bandera `es_contingencia = true` y correlativo de contingencia.
  - El método `sincronizarFacturasContingencia()` en `FacturacionFiscalService.php` permite validar y consolidar en lote las facturas emitidas una vez restablecido el servicio.

---

## 4. Catálogo Completo de Módulos Activos (Visibles en Interfaz)

A continuación se detalla la radiografía de cada uno de los módulos operativos presentes en el código:

| Módulo Visible | Ruta URL / Nombre | Componente Livewire | Vista Blade Principal | Servicios Involucrados | Modelos Principales | Estado Real en Código |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Tablero / Dashboard** | `/admin/dashboard`<br>`admin.dashboard` | `App\Livewire\Admin\Dashboard` | `resources/views/livewire/admin/dashboard.blade.php` | `ServicioBaseDatos` | `Factura`, `DetalleFactura`, `Producto`, `Cliente` | **Completo y operativo** (Gráficos, KPIs en vivo, proyección mensual, alertas stock bajo) |
| **Panel de Carpetas y Permisos** | `/admin/carpetas`<br>`admin.carpetas` | `App\Livewire\Admin\PanelCarpetas` | `resources/views/livewire/admin/panel-carpetas.blade.php` | N/A | `Rol`, `Permiso`, `Usuario`, `ConfiguracionSistema` | **Completo y operativo** (Matriz de permisos por carpeta, accesos por rol) |
| **Punto de Venta (POS)** | `/pos`<br>`pos` | `App\Livewire\PuntoVenta` | `resources/views/livewire/punto-venta.blade.php` | `CalculadoraBimonedaService`, `ServicioFacturacion`, `FacturacionFiscalService`, `KardexInventarioService`, `ContabilidadAutomaticaService`, `ServicioAlertaForense` | `Factura`, `DetalleFactura`, `Producto`, `Cliente`, `Caja`, `Vendedor`, `ArqueoCaja`, `TicketEnEspera`, `MetodoPago` | **Completo y operativo** (Multi-cajero, split payment USD/VES/IGTF, arqueos X/Z, parking tickets, vitrina modal F6, pesables) |
| **Salón & Mesas (Restaurante)** | `/restaurante/mesas`<br>`pos.restaurante` | `App\Livewire\Restaurante\PosRestaurante` | `resources/views/livewire/restaurante/pos-restaurante.blade.php` | `CalculadoraBimonedaService`, `ServicioFacturacion`, `ServicioRecetas` | `Mesa`, `ZonaSalon`, `Comanda`, `DetalleComanda`, `Producto`, `Cliente`, `Factura` | **Completo y operativo** (Mapa de mesas interactivo, comandas, traslado de mesas, propina 10%, cobro integrado a facturación) |
| **Monitor de Cocina (KDS)** | `/restaurante/kds`<br>`cocina.monitor` | `App\Livewire\Restaurante\MonitorCocina` | `resources/views/livewire/restaurante/monitor-cocina.blade.php` | N/A | `Comanda`, `DetalleComanda`, `Empresa` | **Completo y operativo** (Actualización en tiempo real, filtros Cocina/Barra, cambio de estados: Pendiente -> Preparando -> Listo -> Despachado, ticket comanda 58/80mm) |
| **Producción Cocina & Recetas** | `/restaurante/produccion`<br>`cocina.produccion` | `App\Livewire\Restaurante\ProduccionCocina` | `resources/views/livewire/restaurante/produccion-cocina.blade.php` | `ServicioRecetas` | `ProduccionCocina`, `DetalleProduccionCocina`, `ProductoReceta`, `Producto`, `Deposito`, `InventarioDeposito` | **Completo y operativo** (CRUD de escandallos, rendimiento porciones, % merma, reporte directo de producción con descuento de insumos en Kárdex) |
| **Presupuestos & Cotizaciones** | `/admin/cotizaciones`<br>`admin.cotizaciones` | `App\Livewire\Admin\GestionCotizaciones` | `resources/views/livewire/admin/gestion-cotizaciones.blade.php` | `CalculadoraBimonedaService` | `Cotizacion`, `DetalleCotizacion`, `Cliente`, `Producto`, `Moneda` | **Completo y operativo** (Emisión bimoneda, control de vigencia, impresión y conversión directa a venta en POS) |
| **Cobranzas & CxC** | `/admin/cobranzas`<br>`admin.cobranzas` | `App\Livewire\Admin\GestionCobranzas` | `resources/views/livewire/admin/gestion-cobranzas.blade.php` | `ServicioCobranzas` | `CuentaPorCobrar`, `AbonoCuentaPorCobrar`, `Cliente`, `Factura`, `MetodoPago` | **Completo y operativo** (Antigüedad de saldos por tramos 30-60-90 días, registro de abonos parciales, diferencial cambiario) |
| **Facturas del Día, Boletos y Retenciones** | `/admin/facturas`<br>`admin.facturas` | `App\Livewire\Admin\GestionFacturas` | `resources/views/livewire/admin/gestion-facturas.blade.php` | `ServicioFacturacion`, `FacturacionFiscalService`, `ContabilidadAutomaticaService`, `ServicioAlertaForense` | `Factura`, `DetalleFactura`, `ComprobanteRetencion`, `BoletoAereo`, `PagoFactura`, `Cliente` | **Completo y operativo** (Visor de facturas, reimpresión térmica, anulación con NC, emisión de retenciones IVA y emisión de boletos aéreos de 14 dígitos) |
| **Libros Fiscales SENIAT** | `/admin/libros-fiscales`<br>`admin.libros_fiscales` | `App\Livewire\Admin\LibrosFiscales` | `resources/views/livewire/admin/libros-fiscales.blade.php` | `ServicioFiscalSeniat` | `Factura`, `Compra`, `ComprobanteRetencion`, `ComprobanteRetencionIslr`, `Empresa` | **Completo y operativo** (Libro de Ventas y Compras SENIAT, exportación CSV, generación TXT Retención IVA y XML Retención ISLR) |
| **Vendedores y Cajas** | `/admin/vendedores-cajas`<br>`admin.vendedores_cajas` | `App\Livewire\Admin\GestionVendedoresCajas` | `resources/views/livewire/admin/gestion-vendedores-cajas.blade.php` | N/A | `Vendedor`, `Caja`, `Usuario`, `Deposito` | **Completo y operativo** (CRUD de vendedores con comisiones %, terminales POS físicos y asignación de usuarios) |
| **Gestión de Usuarios y Accesos** | `/admin/usuarios`<br>`admin.usuarios` | `App\Livewire\Admin\GestionUsuarios` | `resources/views/livewire/admin/gestion-usuarios.blade.php` | N/A | `Usuario`, `Rol`, `Permiso`, `Deposito`, `AuditLog` | **Completo y operativo** (Control RBAC, PIN de autorización, enfriamiento obligatorio de 10 días para reactivación) |
| **Control de Inventario y Kárdex** | `/admin/inventario`<br>`admin.inventario` | `App\Livewire\Admin\GestionInventario` | `resources/views/livewire/admin/gestion-inventario.blade.php` | `KardexInventarioService`, `ServicioPeriodoFiscal` | `InventarioDeposito`, `MovimientoInventario`, `DetalleMovimientoInventario`, `Producto`, `Deposito` | **Completo y operativo** (Ajustes de entrada/salida, kárdex continuo por depósito, consulta de existencias) |
| **Traslados de Mercancía** | `/admin/traslados`<br>`admin.traslados` | `App\Livewire\Admin\GestionTraslados` | `resources/views/livewire/admin/gestion-traslados.blade.php` | `KardexInventarioService`, `ServicioPeriodoFiscal` | `TrasladoMercancia`, `DetalleTrasladoMercancia`, `InventarioDeposito`, `Deposito` | **Completo y operativo** (Despacho con `lockForUpdate`, guía en tránsito, recepción atómica, Kárdex entrada/salida y reversión por anulación) |
| **Tomas de Inventario Físico** | `/admin/tomas-inventario`<br>`admin.tomas_inventario` | `App\Livewire\Admin\GestionTomasInventario` | `resources/views/livewire/admin/gestion-tomas-inventario.blade.php` | `KardexInventarioService`, `ServicioPeriodoFiscal` | `TomaInventario`, `DetalleTomaInventario`, `InventarioDeposito`, `Producto` | **Completo y operativo** (Conteo cíclico físico, soporte de conteo a ciegas, cálculo reactivo de diferencias y calibración automática con Kárdex) |
| **Sucursales & Tiendas** | `/admin/sucursales`<br>`admin.sucursales` | `App\Livewire\Admin\GestionSucursales` | `resources/views/livewire/admin/gestion-sucursales.blade.php` | N/A | `Deposito`, `Usuario`, `Caja`, `InventarioDeposito` | **Completo y operativo** (Red multisucursal, depósitos físicos, asignación de tienda activa al cajero) |
| **Compras & CxP** | `/admin/compras`<br>`admin.compras` | `App\Livewire\Admin\GestionCompras` | `resources/views/livewire/admin/gestion-compras.blade.php` | `ServicioCompras`, `KardexInventarioService`, `ServicioContable` | `Compra`, `DetalleCompra`, `CuentaPorPagar`, `AbonoCuentaPorPagar`, `Proveedor`, `Producto` | **Completo y operativo** (Asentamiento de facturas de compra, recálculo de Costo Promedio Ponderado CPP, Kárdex y cuentas por pagar) |
| **Proveedores y Suplidores** | `/admin/proveedores`<br>`admin.proveedores` | `App\Livewire\Admin\GestionProveedores` | `resources/views/livewire/admin/gestion-proveedores.blade.php` | N/A | `Proveedor`, `Compra`, `CuentaPorPagar` | **Completo y operativo** (Ficha completa RIF, retención IVA 75%/100%, días de crédito y límite financiero) |
| **Categorías de Productos** | `/admin/categorias`<br>`admin.categorias` | `App\Livewire\Admin\GestionCategorias` | `resources/views/livewire/admin/gestion-categorias.blade.php` | N/A | `Categoria`, `Producto` | **Completo y operativo** (Familias de artículos, control de slug e iconos) |
| **Catálogo de Productos** | `/admin/productos`<br>`admin.productos` | `App\Livewire\Admin\GestionProductos` | `resources/views/livewire/admin/gestion-productos.blade.php` | `KardexInventarioService` | `Producto`, `Categoria`, `UnidadMedida`, `ProductoPresentacion`, `ProductoComboItem`, `InventarioDeposito` | **Completo y operativo** (Ficha técnica Saint/A2, fotos, códigos de barra, pesables, presentaciones mayor/detal, combos e insumos) |
| **Precios, Costos y Márgenes** | `/admin/precios`<br>`admin.precios` | `App\Livewire\Admin\GestionPrecios` | `resources/views/livewire/admin/gestion-precios.blade.php` | `CalculadoraBimonedaService` | `Producto`, `Categoria`, `Moneda` | **Completo y operativo** (Matriz de precios Nivel Saint: 3 escalas de precio, cálculo automático de margen sobre costo o sobre venta) |
| **Monedas, Tasas y Bancos** | `/admin/monedas`<br>`admin.monedas` | `App\Livewire\Admin\GestionMonedas` | `resources/views/livewire/admin/gestion-monedas.blade.php` | `ServicioTasaCambioApi` | `Moneda`, `TasaCambio`, `CuentaBancaria`, `MetodoPago` | **Completo y operativo** (Sincronización BCV, histórico de cotizaciones, métodos de cobro y cuentas bancarias de 20 dígitos) |
| **Contabilidad Automatizada** | `/admin/contabilidad`<br>`admin.contabilidad` | `App\Livewire\Admin\GestionContabilidad` | `resources/views/livewire/admin/gestion-contabilidad.blade.php` | `ContabilidadAutomaticaService`, `ServicioContable` | `CuentaContable`, `ComprobanteDiario`, `AsientoDetalle`, `PeriodoFiscal` | **Completo y operativo** (Plan de cuentas jerárquico VEN-NIF 5 niveles, validación reactiva de partida doble, Balance de Comprobación, P&L y Balance General con exportación CSV) |
| **Períodos Fiscales** | `/admin/periodos-fiscales`<br>`admin.periodos_fiscales` | `App\Livewire\Admin\GestionPeriodosFiscales` | `resources/views/livewire/admin/gestion-periodos-fiscales.blade.php` | `ServicioPeriodoFiscal` | `PeriodoFiscal`, `AuditLog` | **Completo y operativo** (Cierre contable mensual/anual con bloqueo duro de fechas retroactivas y reapertura con PIN de auditoría) |
| **Visor Forense de Auditoría** | `/admin/auditoria`<br>`admin.auditoria` | `App\Livewire\Admin\VisorAuditoria` | `resources/views/livewire/admin/visor-auditoria.blade.php` | N/A | `AuditLog`, `BitacoraAuditoria`, `Usuario` | **Completo y operativo** (Unificado en 2 pestañas: Diffs de Modelos 'audit_logs' y Bitácora de Eventos de Sistema 'bitacoras_auditoria', con filtros reactivos y modales diferenciales) |
| **Nómina y Personal** | `/admin/nomina`<br>`admin.nomina` | `App\Livewire\Admin\GestionNomina` | `resources/views/livewire/admin/gestion-nomina.blade.php` | `ServicioNomina` | `Nomina`, `DetalleNomina`, `Empleado`, `ConceptoNomina`, `Departamento`, `Cargo` | **Completo y operativo** (Liquidación de nómina quincenal/mensual, deducciones de ley venezolana: IVSS, FAOV, RPE, recibos térmicos) |
| **Configuración de Empresa** | `/admin/empresa`<br>`admin.empresa` | `App\Livewire\Admin\GestionEmpresa` | `resources/views/livewire/admin/gestion-empresa.blade.php` | N/A | `Empresa`, `ConfiguracionSistema` | **Completo y operativo** (Membrete fiscal, RIF, agente de retención, porcentaje IGTF, logo) |
| **Consola Master SuperAdmin** | `/admin/super-root`<br>`admin.super_root` | `App\Livewire\Admin\ConsolaSuperAdmin` | `resources/views/livewire/admin/consola-super-admin.blade.php` | `ServicioBaseDatos` | `ConfiguracionSistema`, `Usuario`, `Caja`, `Deposito`, `Factura` | **Completo y operativo** (Kill switch maestro, generador de llaves de licencia, límites de usuarios/cajas/sucursales, control de cuota de hosting MB y desconexión forzada de sesiones) |
