# 04. Base de Datos, Compatibilidad Multi-Motor y Seguridad RBAC

---

## 1. Listado Completo de Tablas por Módulo del Sistema

La base de datos cuenta con un total de **76 tablas**, estructuradas y normalizadas a través de 37 migraciones evolutivas. A continuación se agrupan por módulo, detallando su presencia en la interfaz de usuario:

### 1.1. Seguridad, Usuarios y Licenciamiento
| Tabla | Migración de Origen | Estado en UI | Propósito y Relaciones Clave |
| :--- | :--- | :--- | :--- |
| `usuarios` | `000001` / `000012` / `000026` / `000028` | **Activa en UI** | Operadores del sistema, roles, PIN de supervisor, `desactivado_en`, `deposito_id`. |
| `roles` | `000001_crear_modulo_seguridad...` | **Activa en UI** | Catálogo de roles (SuperAdmin, Admin, Cajero, Almacenista, Contador, etc.). |
| `permisos` | `000001_crear_modulo_seguridad...` | **Activa en UI** | Permisos atómicos del sistema. |
| `rol_usuario` | `000001_crear_modulo_seguridad...` | **Activa en UI** | Tabla pivote N:M entre `usuarios` y `roles`. |
| `permiso_rol` | `000001_crear_modulo_seguridad...` | **Activa en UI** | Tabla pivote N:M entre `roles` y `permisos`. |
| `permiso_usuario` | `000033_crear_rbac_auditoria...` | **Activa en UI** | Sobrescritura directa de permisos por usuario (excepciones granulares). |
| `configuracion_sistema` | `000011` / `000018` / `000024` / `000034` | **Activa en UI** | Registro único de Kill Switch, licencias, modo de operación, cuota hosting. |
| `sessions` | `000001_crear_modulo_seguridad...` | **Gestionable** | Sesiones HTTP activas (purgables desde Consola SuperAdmin). |
| `password_reset_tokens` | `000001_crear_modulo_seguridad...` | Solo Backend | Tokens de recuperación de contraseña. |

### 1.2. Auditoría y Trazabilidad Forense
| Tabla | Migración de Origen | Estado en UI | Propósito y Relaciones Clave |
| :--- | :--- | :--- | :--- |
| `audit_logs` | `000033_crear_rbac_auditoria...` | **Activa en UI** | Diffs JSON (`valores_anteriores`, `valores_nuevos`) capturados por el trait `Auditable`. Consultable en `/admin/auditoria`. |
| `bitacoras_auditoria` | `000001` / `000025` / `000031` / `000036` | **Solo BD / Escritura** | Bitácora de eventos del sistema (login secreto, cierres contables). Sin pantalla dedicada. |

### 1.3. Multimoneda y Bancos
| Tabla | Migración de Origen | Estado en UI | Propósito y Relaciones Clave |
| :--- | :--- | :--- | :--- |
| `monedas` | `000002_crear_modulo_multimoneda...` | **Activa en UI** | Divisas soportadas (VES, USD, EUR, COP). Define moneda base y de referencia. |
| `tasas_cambio` | `000002` / `000015` | **Activa en UI** | Historial cronológico de cotizaciones oficiales. |
| `metodos_pago` | `000002_crear_modulo_multimoneda...` | **Activa en UI** | Formas de pago (Efectivo Bs, Divisa, Pago Móvil, Punto, Zelle, Biopago). |
| `cuentas_bancarias` | `000022_crear_modulo_cajas_avanzadas...` | **Activa en UI** | Cuentas bancarias de 20 dígitos en `/admin/monedas`. Relacionada con métodos de pago. |

### 1.4. Inventario, Depósitos y Catálogo
| Tabla | Migración de Origen | Estado en UI | Propósito y Relaciones Clave |
| :--- | :--- | :--- | :--- |
| `categorias` | `000004_crear_modulo_inventario...` | **Activa en UI** | Familias y agrupaciones de productos. |
| `unidades_medida` | `000004_crear_modulo_inventario...` | **Activa en UI** | Unidades físicas (Unidad, Kg, Litro, Metro, Bulto). |
| `depositos` | `000004` / `000027` | **Activa en UI** | Almacenes y sucursales físicas. |
| `productos` | `000004` / `000019` / `000032` / `000034` | **Activa en UI** | Catálogo maestro de artículos, precios, costos CPP, alícuotas IVA y pesables. |
| `inventario_depositos` | `000004_crear_modulo_inventario...` | **Activa en UI** | Stock físico por depósito y producto (`cantidad_disponible`). |
| `movimientos_inventario` | `000004` / `000031` / `000036` | **Activa en UI** | Cabecera de Kárdex continuo (Entrada, Salida, Venta, Anulación, Ajuste). |
| `detalles_movimiento_inventario`| `000004_crear_modulo_inventario...` | **Activa en UI** | Renglones individuales de cada movimiento de inventario con costo unitario. |
| `producto_presentaciones` | `000032_crear_combos_y_presentaciones...` | **Activa en UI** | Escalas mayor/detal (Bulto, Caja) con factor de conversión multiplicador. |
| `producto_combo_items` | `000032_crear_combos_y_presentaciones...` | **Activa en UI** | Componentes activos de un combo o paquete promocional. |
| `producto_combos` | `000021_crear_modulo_inventario...` | **Solo BD / Legada** | Tabla de combos de primera generación (mantenida por retrocompatibilidad). |
| `producto_lotes` | `000021_crear_modulo_inventario...` | **Solo Backend** | Lotes con fecha de vencimiento y algoritmo FEFO. Sin selector en POS. |
| `producto_seriales` | `000021_crear_modulo_inventario...` | **Solo Backend** | Seriales/IMEI para tecnología y telefonía. Sin selector en POS. |
| `tomas_inventario` | `000021_crear_modulo_inventario...` | **Solo BD / Dormida** | Cabecera de conteos físicos y auditorías cíclicas de almacén. |
| `detalles_toma_inventario` | `000021_crear_modulo_inventario...` | **Solo BD / Dormida** | Renglones de conteo físico vs existencias teóricas. |
| `traslados_mercancia` | `000021_crear_modulo_inventario...` | **Solo BD / Dormida** | Guías de despacho y transferencias entre sucursales. |
| `detalles_traslado_mercancia` | `000021_crear_modulo_inventario...` | **Solo BD / Dormida** | Ítems y cantidades despachadas en una guía de traslado. |

### 1.5. Ventas, Facturación Fiscal y Cajas
| Tabla | Migración de Origen | Estado en UI | Propósito y Relaciones Clave |
| :--- | :--- | :--- | :--- |
| `clientes` | `000005_crear_modulo_terceros...` | **Activa en UI** | Directorio de clientes, RIF/Cédula, dirección, teléfono, crédito. |
| `vendedores` | `000013_crear_tablas_cajas_vendedores...` | **Activa en UI** | Vendedores comerciales y porcentajes de comisión. |
| `cajas` | `000013` / `000014` / `000029` | **Activa en UI** | Terminales físicas de venta vinculadas a depósitos y usuarios. |
| `arqueos_caja` | `000017_agregar_campos_vuelto...` | **Activa en UI** | Turnos de caja, fondo inicial, ventas por método y arqueo ciego final. |
| `movimientos_caja` | `000022_crear_modulo_cajas_avanzadas...` | **Activa en UI** | Ingresos y sangrías/retiros de efectivo durante la jornada. |
| `tickets_en_espera` | `000022_crear_modulo_cajas_avanzadas...` | **Activa en UI** | Carritos aparcados temporalmente en el POS (`F7`/`F9`). |
| `correlativos_fiscales` | `000023_optimizar_indices...` | **Activa en UI** | Numeración atómica garantizada sin colisiones por tipo de documento y caja. |
| `facturas` | `000006` / `000020` / `000031` / `000036` | **Activa en UI** | Documentos fiscales (Facturas, Notas de Crédito, Notas de Débito, Contingencia). |
| `detalles_factura` | `000006` / `000020` / `000031` | **Activa en UI** | Renglones facturados con alícuotas de IVA congeladas y subtotales. |
| `pagos_factura` | `000006_crear_modulo_ventas...` | **Activa en UI** | Desglose de cobro bimonetario por instrumento y cálculo de IGTF. |
| `cuentas_por_cobrar` | `000006` / `000030` / `000031` | **Activa en UI** | Cartera de crédito comercial a clientes con fechas de vencimiento. |
| `abonos_cuentas_por_cobrar` | `000006_crear_modulo_ventas...` | **Activa en UI** | Pagos y amortizaciones parciales de clientes. |
| `cotizaciones` | `000030_crear_modulo_cotizaciones...` | **Activa en UI** | Presupuestos comerciales convertibles a venta. |
| `detalles_cotizacion` | `000030_crear_modulo_cotizaciones...` | **Activa en UI** | Renglones de presupuestos. |
| `boletos_aereos` | `000016_crear_modulo_documentos...` | **Activa en UI** | Boletos de pasajeros bajo normativa SENIAT (pestaña en GestiónFacturas). |
| `comprobantes_retencion` | `000016_crear_modulo_documentos...` | **Activa en UI** | Comprobantes de retención de IVA emitidos a proveedores o recibidos. |
| `comprobantes_retencion_islr` | `000022_crear_modulo_cajas_avanzadas...` | **Solo BD / Libros** | Comprobantes de retención de ISLR (exportables a XML en LibrosFiscales). |

### 1.6. Compras y Proveedores
| Tabla | Migración de Origen | Estado en UI | Propósito y Relaciones Clave |
| :--- | :--- | :--- | :--- |
| `proveedores` | `000005_crear_modulo_terceros...` | **Activa en UI** | Suplidores, RIF, agente de retención, porcentaje de retención y días de crédito. |
| `compras` | `000007_crear_modulo_compras...` | **Activa en UI** | Facturas de compra de mercancía o gastos. |
| `detalles_compra` | `000007_crear_modulo_compras...` | **Activa en UI** | Ítems adquiridos, costo unitario y alícuota de crédito fiscal. |
| `cuentas_por_pagar` | `000007` / `000031` | **Activa en UI** | Deudas con proveedores por compras a crédito. |
| `abonos_cuentas_por_pagar` | `000007_crear_modulo_compras...` | **Activa en UI** | Pagos y amortizaciones a suplidores. |

### 1.7. Contabilidad (VEN-NIF)
| Tabla | Migración de Origen | Estado en UI | Propósito y Relaciones Clave |
| :--- | :--- | :--- | :--- |
| `cuentas_contables` | `000003_crear_modulo_contabilidad...` | **Activa en UI** | Catálogo jerárquico VEN-NIF de 5 niveles (Activo, Pasivo, Patrimonio, etc.). |
| `comprobantes_diario` | `000003_crear_modulo_contabilidad...` | **Activa en UI** | Cabecera de asientos de diario del Libro Mayor. |
| `asientos_detalles` | `000003` / `000031` | **Activa en UI** | Líneas de débito y crédito por cuenta contable. |
| `periodos_fiscales` | `000033_crear_rbac_auditoria...` | **Activa en UI** | Ejercicios contables mensuales/anuales con control de estado ABIERTO/CERRADO. |

### 1.8. Restaurante, Salón y Cocina (Gastronomía)
| Tabla | Migración de Origen | Estado en UI | Propósito y Relaciones Clave |
| :--- | :--- | :--- | :--- |
| `zonas_salon` | `000035_crear_modulo_restaurante...` | **Activa en UI** | Salones, terrazas, barra o áreas VIP. |
| `mesas` | `000035_crear_modulo_restaurante...` | **Activa en UI** | Mesas físicas con estados: DISPONIBLE, OCUPADA, RESERVADA, CUENTA_PEDIDA. |
| `comandas` | `000035_crear_modulo_restaurante...` | **Activa en UI** | Órdenes de mesa con estados: EN_PREPARACION, LISTO_PARA_ENTREGAR, ENTREGADO. |
| `detalle_comandas` | `000035_crear_modulo_restaurante...` | **Activa en UI** | Platillos solicitados por comensal, notas de cocina y estación de preparación. |
| `producto_recetas` | `000034_crear_arquitectura_gastronomica...`| **Activa en UI** | Escandallos e ingredientes crudos asociados a cada platillo. |
| `producciones_cocina` | `000037_crear_modulo_produccion_cocina...` | **Activa en UI** | Reportes de batches de cocina elaborados por el personal. |
| `detalles_produccion_cocina`| `000037_crear_modulo_produccion_cocina...` | **Activa en UI** | Insumos consumidos en cada reporte de producción. |

### 1.9. Nómina y Recursos Humanos
| Tabla | Migración de Origen | Estado en UI | Propósito y Relaciones Clave |
| :--- | :--- | :--- | :--- |
| `departamentos` | `000008_crear_modulo_nomina...` | **Activa en UI** | Áreas organizacionales de la empresa. |
| `cargos` | `000008_crear_modulo_nomina...` | **Activa en UI** | Puestos de trabajo. |
| `empleados` | `000008_crear_modulo_nomina...` | **Activa en UI** | Ficha del trabajador, salario base, tipo de contrato y cargas familiares. |
| `conceptos_nomina` | `000008_crear_modulo_nomina...` | **Activa en UI** | Asignaciones y deducciones de ley (IVSS 4%, FAOV 1%, RPE 0.5%). |
| `nominas` | `000008_crear_modulo_nomina...` | **Activa en UI** | Período quincenal o mensual liquidado. |
| `detalles_nomina` | `000008_crear_modulo_nomina...` | **Activa en UI** | Recibo de pago individual desglosado por trabajador. |

### 1.10. Parámetros de Empresa y Cola de Sistema
| Tabla | Migración de Origen | Estado en UI | Propósito y Relaciones Clave |
| :--- | :--- | :--- | :--- |
| `empresa` | `000009` / `000010` | **Activa en UI** | Razón social, RIF, membrete fiscal, logo, porcentaje de retención e IGTF. |
| `cache` y `cache_locks` | `000001_create_cache_table...` | Sistema | Almacén de caché en BD si `CACHE_STORE=database`. |
| `jobs`, `failed_jobs`, `job_batches`| `000002_create_jobs_table...`| Sistema | Cola de trabajos en segundo plano si `QUEUE_CONNECTION=database`. |

---

## 2. Tipos Decimales, Enums, Índices y Compatibilidad Multi-Motor

### 2.1. Precisión Decimal Financiera
- **Montos Finales y Totales:** `DECIMAL(18, 2)` (Total facturado, subtotales, IVA, saldos de cuentas).
- **Costos Unitarios y Tasas de Cambio:** `DECIMAL(18, 4)` (Tasa oficial BCV, costo unitario de insumos, costo promedio ponderado). Permite microcosteos exactos en ingredientes como gramos de condimento o mililitros de aceite.

### 2.2. Enums Respaldados por Enteros (`BackedEnum: int`)
Para optimizar las consultas y reducir el tamaño físico de los índices en InnoDB, se implementaron enums respaldados por enteros en `app/Enums/`:
- `EstadoFacturaEnum`: `1 = PAGADA`, `2 = ANULADA`, `3 = PENDIENTE`, `4 = CONTINGENCIA`.
- `TipoMovimientoInventarioEnum`: `1 = ENTRADA`, `2 = SALIDA`, `3 = VENTA`, `4 = ANULACION`, `5 = TRASLADO`, `6 = AJUSTE`.
- `CondicionPagoEnum`: `1 = CONTADO`, `2 = CREDITO`.
- `EstadoCuentaEnum`: `1 = PENDIENTE`, `2 = PARCIAL`, `3 = PAGADA`, `4 = VENCIDA`.
- `ModuloSistemaEnum`: `1 = SISTEMA`, `2 = SEGURIDAD`, `3 = VENTAS`, `4 = FACTURACION`, etc.

### 2.3. Índices Compuestos Críticos
Optimizados en las migraciones 31 y 36 para garantizar velocidad sub-milisegundo en millones de filas:
1. `facturas(deposito_id, estado, fecha_emision)`: Consultas de ventas por tienda y rango de fechas.
2. `detalles_factura(factura_id, producto_id)`: Cruce relacional de renglones vendidos.
3. `movimientos_inventario(deposito_origen_id, created_at)`: Filtrado rápido del Kárdex por almacén.
4. `asientos_detalles(cuenta_contable_id, comprobante_diario_id)`: Generación de balances contables.

### 2.4. Comportamiento y Precauciones entre Motores de Base de Datos
El código cuenta con adaptaciones específicas implementadas en `ServicioBaseDatos.php`, `CompactarBaseDatos.php` y `Dashboard.php`:

| Característica | MySQL / MariaDB (Producción Recomendada) | SQLite (Desarrollo y Tests Unitarios) | PostgreSQL (Alternativa Enterprise) |
| :--- | :--- | :--- | :--- |
| **Cálculo de Espacio en Disco** | Consulta `information_schema.TABLES` sumando `data_length + index_length`. | Mide directamente el tamaño del archivo con `filesize($path)`. | Ejecuta `pg_database_size(current_database())`. |
| **Desfragmentación Física** | Ejecuta `OPTIMIZE TABLE \`{tabla}\`` por cada tabla InnoDB. | Ejecuta instrucción nativa `VACUUM`. | Ejecuta instrucción nativa `VACUUM ANALYZE`. |
| **Agrupación por Fechas SQL** | `DATE(created_at)` en consultas agregadas de ventas. | `DATE(created_at)` estándar. | Requiere casteo explícito: `CAST(created_at AS DATE)`. El código lo resuelve condicionalmente. |
| **Concurrencia y Bloqueos** | `lockForUpdate()` aplica bloqueo pesimista a nivel de fila (*row-level lock*). | Bloquea el archivo completo (*file lock*); no apto para múltiples cajas concurrentes. | `lockForUpdate()` aplica bloqueo pesimista de fila estricto. |

---

## 3. Matriz RBAC Completa (Roles vs Módulos y Permisos)

El sistema opera bajo un modelo **RBAC (Role-Based Access Control)** con 7 roles base preconfigurados y una estructura de permisos atómicos sembrados de forma idempotente en `PermisosCarpetasSeeder.php` (incluyendo los 22 permisos granulares auditados: `sistema.configurar`, `ventas.modificar`, `categorias.revisar`, `categorias.modificar`, `categorias.crear`, `compras.modificar`, `contabilidad.modificar`, `ventas.auditar`, `inventario.modificar`, `monedas.revisar`, `monedas.modificar`, `nomina.modificar`, `precios.revisar`, `precios.modificar`, `precios.auditar`, `productos.revisar`, `productos.modificar`, `productos.crear`, `usuarios.modificar`, `caja.supervisar`, `restaurante.modificar`, `periodos.cerrar`):

| Módulo / Capacidad | Super Admin | Administrador | Cajero | Almacenista | Contador | Mesonero | Cocinero |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Consola Master / Kill Switch** | **SÍ** | NO | NO | NO | NO | NO | NO |
| **Panel de Carpetas y Permisos** | **SÍ** | **SÍ** | NO | NO | NO | NO | NO |
| **Punto de Venta (POS) / Cobro** | **SÍ** | **SÍ** | **SÍ** | NO | NO | NO | NO |
| **Salón & Mesas (Restaurante)** | **SÍ** | **SÍ** | **SÍ** | NO | NO | **SÍ** | NO |
| **Monitor de Cocina (KDS)** | **SÍ** | **SÍ** | **SÍ** | NO | NO | **SÍ** | **SÍ** |
| **Producción Cocina & Recetas** | **SÍ** | **SÍ** | NO | **SÍ** | NO | NO | **SÍ** |
| **Presupuestos & Cotizaciones** | **SÍ** | **SÍ** | **SÍ** | NO | NO | NO | NO |
| **Cobranzas & CxC** | **SÍ** | **SÍ** | **SÍ** | NO | **SÍ** | NO | NO |
| **Facturas del Día / Reimpresión**| **SÍ** | **SÍ** | **SÍ** | NO | **SÍ** | NO | NO |
| **Anulación de Facturas (NC)** | **SÍ** | **SÍ** (PIN) | NO | NO | NO | NO | NO |
| **Libros Fiscales SENIAT** | **SÍ** | **SÍ** | NO | NO | **SÍ** | NO | NO |
| **Control de Inventario y Kárdex**| **SÍ** | **SÍ** | NO | **SÍ** | NO | NO | NO |
| **Compras & CxP** | **SÍ** | **SÍ** | NO | **SÍ** | **SÍ** | NO | NO |
| **Proveedores y Suplidores** | **SÍ** | **SÍ** | NO | **SÍ** | **SÍ** | NO | NO |
| **Catálogo de Productos y Precios**| **SÍ** | **SÍ** | NO | **SÍ** (Solo ver) | NO | NO | NO |
| **Monedas y Tasas de Cambio** | **SÍ** | **SÍ** | NO | NO | **SÍ** | NO | NO |
| **Contabilidad y Libro Diario** | **SÍ** | **SÍ** | NO | NO | **SÍ** | NO | NO |
| **Períodos Fiscales y Cierre** | **SÍ** | **SÍ** | NO | NO | **SÍ** | NO | NO |
| **Visor Forense de Auditoría** | **SÍ** | **SÍ** | NO | NO | NO | NO | NO |
| **Nómina y Personal** | **SÍ** | **SÍ** | NO | NO | **SÍ** | NO | NO |
| **Datos de Empresa / Logo** | **SÍ** | **SÍ** | NO | NO | NO | NO | NO |

---

## 4. Credenciales y Datos Iniciales de los Seeders

### 4.1. Cuentas Maestras y Operativas Sembradas
Todas las contraseñas se encuentran hasheadas con algoritmo Bcrypt (`Hash::make(...)`):

| Nombre de Usuario | Correo Electrónico | Contraseña Inicial | PIN Supervisor | Rol Asignado | Propósito Operativo |
| :--- | :--- | :--- | :---: | :--- | :--- |
| **Usuario0** | `Usuario0@usuario0.com` | `Usuario0` | `1234` | **Super Administrador** | Acceso maestro técnico, activación de licencia y kill switch. |
| **Administrador General** | `admin@admin.com` | `admin123` | `1234` | **Administrador** | Dueño o gerente general del negocio con acceso completo. |
| **Cajero Principal** | `cajero@empresa.com` | `12345678` | `1234` | **Cajero** | Operador de terminal POS y facturación diaria. |
| **Almacenista Principal**| `almacen@empresa.com` | `12345678` | `1234` | **Almacenista** | Recepción de compras, stock y despacho. |
| **Contador Principal** | `contador@empresa.com` | `12345678` | `1234` | **Contador** | Libros SENIAT, asientos manuales, balances y períodos. |
| **Mesonero Principal** | `mesonero@empresa.com` | `12345678` | `1234` | **Mesonero** | Apertura de mesas y comandeo táctil de salón. |
| **Chef / Cocinero** | `cocina@empresa.com` | `12345678` | `1234` | **Cocinero** | Despacho en pantalla KDS y reporte de producción. |

> [!NOTE]
> Además de los usuarios principales listados arriba, el seeder crea 4 usuarios adicionales por cada rol operativo (ej. `valeria.cajero@empresa.com`, `jorge.almacen@empresa.com`, etc.) para simular una empresa real de 24 trabajadores.

### 4.2. Empresa, Sucursales y Cajas Sembradas por Defecto
- **Empresa:** `INVERSIONES COMERCIALES Y SERVICIOS C.A.` (RIF: `J-40123456-7`).
- **Sucursal Principal:** `Sede Principal Caracas` (Depósito ID 1).
- **Sucursal Secundaria:** `Sucursal Valencia` (Depósito ID 2).
- **Cajas Sembradas:** `Caja Principal 01` (Caja ID 1, asignada a Sede Caracas) y `Caja Rápida 02` (Caja ID 2, asignada a Sede Valencia).

---

## 5. Instrucciones Obligatorias para Puesta en Producción

> [!CAUTION]
> Acciones Críticas antes de entregar el software a un cliente final:
> 1. **Instalación limpia en Producción (Recomendado):** Ejecute el seeder maestro de producción dedicado, el cual siembra únicamente la estructura inicial, los 2 usuarios maestros (`Usuario0` y `admin`), monedas, métodos de pago y plan contable VEN-NIF, **sin usuarios falsos de prueba, sin productos demo, sin facturas ni comandas históricas**:
>    ```bash
>    php artisan db:seed --class=ProduccionSeeder
>    ```
>    *Nota:* El comando `DatabaseSeeder.php` e `HistorialCincoDiasSeeder.php` quedan reservados exclusivamente para desarrollo y demostraciones comerciales.
> 2. **Cambio Inmediato de Contraseña y PIN de `Usuario0`:**
>    - Ingrese a `/root0` con `Usuario0@usuario0.com` / `Usuario0`.
>    - Vaya a `/admin/super-root` y cambie la contraseña maestra y el correo en la tarjeta "Credenciales Maestras de Usuario0".
>    - Cambie el `codigo_secreto_acceso` (sustituyendo `'root0'` por un identificador privado del distribuidor).
> 3. **Cambio de Contraseña de `admin@admin.com`:**
>    - Cambie la clave por defecto `admin123` por una clave robusta antes de entregar el sistema al cliente.
> 4. **Configuración del Membrete Fiscal:**
>    - Ingrese a `/admin/empresa` y actualice el RIF real del cliente, Razón Social, Dirección Fiscal, Logo corporativo y porcentaje de IGTF aplicable.
