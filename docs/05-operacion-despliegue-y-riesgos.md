# 05. Operación, Despliegue en Producción, Zonas Sensibles y Ficha Comercial

---

## 1. Variables de Entorno Críticas y Despliegue en Servidores

### 1.1. Configuración Obligatoria para Producción (`.env`)
Para garantizar la estabilidad y seguridad en un entorno de producción real, deben aplicarse estrictamente los siguientes valores en el archivo `.env`:

```ini
APP_NAME="Software Administrativo ERP"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://erp.tuempresa.com

# Clave criptográfica única de 32 bytes (Generar con php artisan key:generate)
APP_KEY=base64:...

# Base de Datos (Se recomienda encarecidamente MySQL 8.0+ o MariaDB 10.6+)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=erp_produccion
DB_USERNAME=usuario_erp
DB_PASSWORD="PasswordFuerte123!#"

# Sesiones, Cache y Colas en Base de Datos para Alta Concurrencia
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
CACHE_STORE=database
QUEUE_CONNECTION=database

# Almacenamiento Local de Documentos y Logotipos
FILESYSTEM_DISK=public

# Manejo de Logs en Producción (Rotación diaria para no saturar disco)
LOG_CHANNEL=daily
LOG_LEVEL=warning
```

> [!CRITICAL]
> **Nunca active `APP_DEBUG=true` en producción.** Livewire y Laravel expondrían trazas de error con variables de entorno, credenciales de base de datos y llaves de cifrado en pantalla ante cualquier excepción.

---

### 1.2. Paso a Paso de Despliegue en Servidor Linux (Ubuntu / Debian)
Ejecute la siguiente secuencia canónica en la terminal del servidor:

```bash
# 1. Clonar o subir el repositorio al directorio web
cd /var/www/erp-multimoneda

# 2. Instalar dependencias PHP de producción (omitiendo dev)
composer install --no-dev --optimize-autoloader --no-interaction

# 3. Instalar paquetes de Node y compilar assets estáticos (Vite)
npm install
npm run build

# 4. Asegurar permisos de directorios de almacenamiento y caché
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# 5. Generar enlace simbólico público
php artisan storage:link

# 6. Ejecutar migraciones y seeder estructural de producción (Limpio: 2 usuarios maestros, sin productos ni datos demo)
php artisan migrate --force
php artisan db:seed --class=ProduccionSeeder --force

# 7. Optimizar y compilar cachés de producción (usar --clear para limpiar cachés)
php artisan erp:optimizar
# Para limpiar cachés en tareas de mantenimiento:
# php artisan erp:optimizar --clear
```

---

### 1.3. Programación de Tareas Automáticas (Cron Job del Sistema)
El ERP requiere el despachador de Laravel para ejecutar la actualización de la tasa BCV a las 17:30 y la compactación de base de datos los domingos a las 02:00 am.
Edite el crontab del usuario web (`crontab -e -u www-data`):

```cron
* * * * * cd /var/www/erp-multimoneda && php artisan schedule:run >> /dev/null 2>&1
```

---

### 1.4. Estrategia de Respaldos (Backups)
Debido a la inmutabilidad fiscal y contable, se debe respaldar diariamente la base de datos y la carpeta de subidas:
```bash
# Respaldar Base de Datos MySQL
mysqldump -u usuario_erp -p'PasswordFuerte123!#' erp_produccion | gzip > /backups/db_erp_$(date +\%Y\%m\%d_\%H\%M).sql.gz

# Respaldar Archivos de Clientes y Logos
tar -czf /backups/storage_$(date +\%Y\%m\%d).tar.gz /var/www/erp-multimoneda/storage/app/public
```

---

### 1.5. Comandos Exactos para Pruebas Automatizadas

| Motor de Base de Datos | Comando de Ejecución de Pruebas |
| :--- | :--- |
| **SQLite en Memoria (Por defecto)** | `php artisan test` (Ejecuta los 168 tests unitarios en ~4.2 segundos). |
| **MySQL / MariaDB** | `php artisan test --env=testing_mysql` (Configurando la conexión en `phpunit.xml`). |
| **PostgreSQL** | `php artisan test --env=testing_pgsql` |
| **Auditoría Forense de Integridad** | `php artisan erp:verificar-integridad` (Inspecciona la partida doble, existencias negativas y licencias). |
| **Prueba de Sincronización BCV** | `php artisan tasa:actualizar-bcv --force` |

---

## 2. Mapa de Zonas Sensibles y Críticas del Código

A continuación se identifican los archivos más extensos y críticos del sistema, donde una modificación descuidada puede desencadenar descuadres financieros, corrupción de stock o fallas de concurrencia:

```
app/
├── Livewire/
│   ├── PuntoVenta.php               [2,336 líneas] -> MÁXIMO RIESGO: Carrito, split payment, stock, arqueo
│   ├── Restaurante/
│   │   └── PosRestaurante.php       [1,454 líneas] -> RIESGO ALTO: Mesas, comandas y split payment
│   ├── Admin/
│   │   ├── GestionProductos.php     [1,022 líneas] -> Catálogo, presentaciones, combos e imágenes
│   │   ├── GestionFacturas.php      [  816 líneas] -> Anulación con NC, retenciones y boletos aéreos
│   │   └── ConsolaSuperAdmin.php    [  403 líneas] -> Kill Switch, licencias y límites
├── Services/
│   ├── ServicioFacturacion.php      [  458 líneas] -> ACID: Orquestador transaccional de venta
│   ├── KardexInventarioService.php  [  432 líneas] -> Bloqueos pesimistas lockForUpdate y CPP
│   ├── CalculadoraBimonedaService.php[ 340 líneas] -> Aritmética 4 decimales, IGTF quirúrgico 3%
│   ├── ContabilidadAutomaticaService.php [ 240 líneas] -> Validación estricta partida doble
│   └── ServicioRecetas.php          [  531 líneas] -> Deducción proporcional de insumos y mermas
└── Http/Middleware/
    └── VerificarSistemaActivo.php   [  120 líneas] -> Interceptor global HTTP 503
```

### Análisis Forense de Riesgo por Archivo Crítico:
1. **`app/Livewire/PuntoVenta.php` (2,336 líneas) & `resources/views/livewire/punto-venta.blade.php` (3,417 líneas):**
   - **Por qué es crítico:** Es el núcleo operativo de la empresa. Gestiona simultáneamente el escaneo de códigos de barra, cálculo dinámico de vuelto cruzado, atajos de teclado (`F2`..`F12`), aparcado de carritos, pesables y el disparo del cobro.
   - **Riesgo de modificación:** Tocar la reactividad de `$pagosRegistrados` o `$montoPagoIngresado` puede permitir cobros incompletos o ventas con total neto en cero.
2. **`app/Services/ServicioFacturacion.php`:**
   - **Por qué es crítico:** Orquesta dentro de `DB::transaction()` la asignación del correlativo fiscal, el descuento en depósito, el asiento en el libro diario y el guardado de la factura.
   - **Riesgo de modificación:** Si se altera el orden de las operaciones o se retira el `lockForUpdate()`, se generarán condiciones de carrera (*race conditions*) con correlativos duplicados o stock negativo bajo alta concurrencia.
3. **`app/Services/CalculadoraBimonedaService.php`:**
   - **Por qué es crítico:** Concentra las fórmulas de redondeo (`round(..., 4)` en línea y `round(..., 2)` en total) y la matriz del IGTF quirúrgico (3% solo a divisas en efectivo).
   - **Riesgo de modificación:** Cambiar un tipo de dato a `float` nativo sin redondear provocará descuadres de céntimos en los asientos contables de partida doble, abortando las ventas.
4. **`app/Services/ContabilidadAutomaticaService.php`:**
   - **Por qué es crítico:** Aplica `validarPartidaDoble()` con tolerancia estricta `0.0001`.
   - **Riesgo de modificación:** Si se manipula para relajar la validación, el sistema permitirá registrar asientos contables descuadrados, corrompiendo los balances de comprobación y el Libro Mayor.
5. **`app/Http/Middleware/VerificarSistemaActivo.php`:**
   - **Por qué es crítico:** Es el guardián de la licencia comercial del software.
   - **Riesgo de modificación:** Un error de sintaxis en el parsing de peticiones Livewire (`esPeticionLivewirePermitida`) puede dejar al Super Administrador fuera del sistema durante un bloqueo o permitir el acceso indebido a usuarios morosos.

---

## 3. Deuda Técnica y Mapa de Evolución

Para escalar el ERP a cientos de clientes con total tranquilidad comercial y operativa, se recomienda abordar la siguiente hoja de ruta técnica:

### 3.1. Acciones Inmediatas (P0 - Próximas 48 Horas)
1. **Sembrar los 22 Permisos Faltantes:**
   - Insertar en `PermisosCarpetasSeeder.php` las 22 claves detectadas (`sistema.configurar`, `ventas.modificar`, `categorias.revisar`, `productos.revisar`, `monedas.revisar`, `periodos.cerrar`, etc.) para que los roles distintos de Administrador no queden bloqueados.
2. **Conectar el Modal Global de Supervisor:**
   - Reemplazar las validaciones locales de PIN en `PuntoVenta` y `GestionFacturas` por el despacho del evento reactivo `solicitar-autorizacion-supervisor` hacia `AutorizacionSupervisorModal.php`, logrando una experiencia fluida de supervisor en caliente.
3. **Unificar las Bitácoras en el Visor Forense:**
   - Agregar una pestaña en `/admin/auditoria` que permita visualizar la tabla `bitacoras_auditoria` (eventos de negocio del sistema), complementando la tabla actual `audit_logs` (cambios a nivel de modelo).

### 3.2. Acciones a Mediano Plazo (P1 - Próximo Sprint)
1. **Construir la Interfaz de Tomas de Inventario Físico:**
   - Crear el componente `GestionTomasInventario.php` conectándolo a las tablas existentes `tomas_inventario` y `detalles_toma_inventario` para conteos cíclicos por escáner de código de barras.
2. **Construir la Interfaz de Traslados entre Sucursales:**
   - Crear la pantalla para emitir y recibir guías de despacho conectada a `traslados_mercancia` y `detalles_traslado_mercancia`.
3. **Desacoplar `PuntoVenta.php`:**
   - Refactorizar las 2,336 líneas del componente POS extrayendo la gestión de arqueos a `ArqueoCajaModal` y el consultador de precios a un componente auxiliar o Traits específicos (`ManejaCobro`, `ManejaVitrina`).

---

## 4. Ficha Comercial y Resumen de Valor (10 Puntos Clave)

Esta ficha resume con exactitud qué problemas resuelve hoy el producto ante un cliente PyME y qué capacidades residen listas en el backend para monetizar en planes prémium futuros:

```
========================================================================================
   FICHA TÉCNICO-COMERCIAL: SISTEMA ADMINISTRATIVO ERP MULTIMONEDA
========================================================================================
```

### 1. Doble Moneda Nativa en Tiempo Real (VES / USD)
Resuelve el caos inflacionario venezolano. Permite fijar precios en Dólares para no descapitalizarse, cobrando en Bolívares a la tasa oficial del BCV del día con sincronización automática vía API o ingreso manual sin internet.

### 2. Facturación Fiscal SENIAT y Cero Descuadres de Céntimos
Cumplimiento estricto de la Providencia **SNAT/2026/00093**. Emisión de Facturas y Notas de Crédito con correlativos garantizados sin saltos, sellado digital SHA-256, código QR oficial y soporte de modo contingencia offline.

### 3. IGTF Quirúrgico del 3% Automatizado
Calcula de forma exacta y transparente el 3% de IGTF **únicamente** sobre la porción pagada en divisas en efectivo o transferencias internacionales, eximiendo automáticamente los pagos en Bolívares (Pago Móvil, Punto de Venta o Biopago).

### 4. Punto de Venta de Alta Velocidad (POS) con Vuelto Cruzado
Diseñado para mostrador y retail rápido. Permite pagos divididos (*Split Payment* combinando efectivo USD + Pago Móvil Bs), cálculo de cambio mixto (parte en USD y parte en Bs), parking de carritos (`F7`/`F9`), vitrina visual (`F6`) y productos pesables.

### 5. Control de Caja y Arqueo Ciego (Cortes X y Z)
Apertura de turno con fondos en Bs y USD, control de sangrías o retiros para gastos menores con alerta forense al dueño y arqueo ciego final comparando el dinero contado en gaveta contra el sistema para detectar faltantes o sobrantes al instante.

### 6. Módulo Gastronómico Completo (Salón, Mesas, KDS y Recetas)
Permite vender a restaurantes, cafeterías y bares con solo encender el switch `MODO_RESTAURANTE`. Incluye mapa de mesas, comandas a cocina, Monitor de Despacho en Vivo (**KDS**), cobro con propina opcional del 10% y descuento automático de ingredientes crudos por receta con factor de merma.

### 7. Inventario y Costeo Promedio Ponderado (CPP) Nivel Saint / A2
Control de stock por almacén/tienda, Kárdex continuo de entradas y salidas, soporte de paquetes/combos, presentaciones por bulto/detal y recálculo automático de CPP con cada factura de compra a proveedores.

### 8. Contabilidad Automática y Partida Doble (VEN-NIF)
Cada venta, compra, nota de crédito o nómina genera su asiento balanceado en el Libro Diario sin intervención manual. Proporciona en pantalla y exportable a CSV el Balance de Comprobación, Estado de Resultados (P&L) y Balance General, junto con bloqueo duro de fechas por Períodos Fiscales.

### 9. Libros Fiscales y Nómina Venezolana
Generación de Libros de Ventas y Compras para el SENIAT, exportación directa de retenciones de IVA en formato TXT y retenciones de ISLR en XML. Módulo de nómina con cálculo de deducciones de ley (IVSS, FAOV, RPE) y emisión de recibos térmicos.

### 10. Consola Master del Distribuidor y Protección Anti-Tampering
Herramienta de control comercial para el dueño del software:
- Generación de llaves de licencia por cliente.
- Límites duros de usuarios activos, cajas y sucursales.
- **Kill Switch Maestro:** Bloqueo remoto del sistema con pantalla HTTP 503 personalizada ante mora.
- **Enfriamiento de 10 Días:** Bloqueo algorítmico que prohíbe reactivar usuarios desactivados antes de 10 días para evitar el fraude de licencias.

---

### Separación Estratégica de Capacidades para Venta:

| Capacidades Listas para Vender HOY | Capacidades Listas en Backend para Planes Prémium Futuros |
| :--- | :--- |
| ✔ Punto de Venta Retail y Fast Food con Split Payment | 🚀 **Auditorías de Inventario Físico:** Tomas de inventario y conteos ciegos (`tomas_inventario`). |
| ✔ Facturación Fiscal SENIAT, Notas de Crédito e Imprenta Digital | 🚀 **Logística Multisucursal:** Traslados de mercancía entre depósitos con guías (`traslados_mercancia`). |
| ✔ IGTF quirúrgico del 3% y multimoneda BCV | 🚀 **Módulo Farmacéutico:** Selección de Lotes y control de vencimiento FEFO en mostrador (`producto_lotes`). |
| ✔ Salón de Restaurante, Mesas y Monitor KDS de Cocina | 🚀 **Módulo de Tecnología y Seriales:** Trazabilidad de seriales e IMEI individuales (`producto_seriales`). |
| ✔ Escandallos, recetas gastronómicas y control de mermas | 🚀 **Módulo Aerolíneas y Turismo:** Emisión de boletos de transporte aéreo SENIAT con numeración de 14 dígitos (`boletos_aereos`). |
| ✔ Compras, Kárdex continuo y Costo Promedio Ponderado (CPP) | 🚀 **Conciliación Bancaria Avanzada:** Conciliación automatizada de cuentas bancarias y tesorería (`cuentas_bancarias`). |
| ✔ Cotizaciones a clientes y cobranzas CxC por antigüedad | |
| ✔ Contabilidad automática VEN-NIF, Libros Diarios y Balances | |
| ✔ Libros Fiscales SENIAT (Ventas, Compras, TXT IVA, XML ISLR) | |
| ✔ Nómina venezolana quincenal y mensual con retenciones de ley | |
| ✔ Consola Master del distribuidor, licencias y Kill Switch | |
