# 03. Reglas de Negocio Críticas y Flujos Punta a Punta

Este documento expone en profundidad las reglas matemáticas, financieras, tributarias y operativas del sistema, así como la traza exacta paso a paso (desde la interfaz hasta la base de datos) de los 5 flujos troncales del negocio.

---

## 1. Cerebro Financiero, Multimoneda y Cumplimiento Fiscal SENIAT

### 1.1. Arquitectura Bimonetaria (VES / USD) y Tasas Históricas
La aplicación opera bajo un estándar de **doble expresión monetaria simultánea**:
- **Moneda Base del Sistema:** Bolívares (**VES**). Todos los libros fiscales (SENIAT) y los asientos contables de partida doble (**VEN-NIF**) se registran obligatoriamente en Bolívares.
- **Moneda de Referencia Comercial:** Dólar Estadounidense (**USD**). Los precios de venta del catálogo, cotizaciones y listas de precios se definen preferentemente en USD para blindar el negocio contra la inflación.
- **Tasa Histórica Inmutable:** Cada documento generado (Factura, Nota de Crédito, Compra, Movimiento de Kárdex o Asiento de Diario) estampa y congela en su propia fila el campo `tasa_cambio` vigente al segundo exacto de la transacción. Si la cotización oficial del BCV cambia minutos u horas después, los registros pasados **no sufren ninguna alteración**.

### 1.2. Alícuotas de Impuesto al Valor Agregado (IVA)
Definidas en [CalculadoraBimonedaService.php](file:///home/central/Escritorio/Prueba/app/Services/CalculadoraBimonedaService.php):
- **General (16.00%):** Alícuota estándar para la mayoría de bienes y servicios.
- **Reducida (8.00%):** Bienes de consumo masivo regulados (ciertos alimentos o insumos médicos).
- **Adicional Suntuario (15.00%):** Aplicable sobre artículos de lujo (vehículos de alta gama, licores prémium, etc.). Se suma a la alícuota general, generando una carga efectiva combinada del **31.00%**.
- **Exento / Exonerado (0.00%):** Artículos de la canasta básica exentos de IVA.

### 1.3. Cálculo Quirúrgico del 3% de IGTF (Ley y Providencia SENIAT)
El sistema implementa el cálculo automatizado del **Impuesto a las Grandes Transacciones Financieras (IGTF)** con estricta discriminación de los medios de pago:
- **Alícuota:** `3.00%` (`CalculadoraBimonedaService::PORCENTAJE_IGTF`).
- **Condición de Disparo:** Se aplica **exclusivamente** sobre la fracción del total cancelada mediante divisas en efectivo, transferencias internacionales (Zelle, Swift) o criptomonedas:
  - Códigos alcanzados: `'EFECTIVO_DIVISA'`, `'EFECTIVO_USD'`, `'ZELLE'`, `'TRANSFERENCIA_INTERNACIONAL'`, `'CRIPTO'`, `'USDT'`, `'COP'`.
- **Exención:** Toda porción pagada en Bolívares o mediante instrumentos de débito bancario nacional genera **0% de IGTF**:
  - Códigos exentos: `'EFECTIVO_LOCAL'`, `'EFECTIVO_BS'`, `'PAGO_MOVIL'`, `'PUNTO_VENTA'`, `'BIOPAGO'`, `'TRANSFERENCIA_BS'`, `'CREDITO'`.
- **Fórmula Matemática:**
  $$\text{Base IGTF (VES)} = \sum \text{Monto}_{\text{Divisa}} \times \text{Tasa BCV}$$
  $$\text{Monto IGTF (VES)} = \text{round}\left(\text{Base IGTF} \times 0.03, 2\right)$$

### 1.4. Aritmética de Alta Precisión y Tolerancia al Redondeo
Para erradicar descuadres de céntimos causados por la aritmética de coma flotante en PHP:
1. **Precisión en Línea:** Cada renglón de compra o venta calcula su subtotal base a **4 decimales exactos** (`round(..., 4, PHP_ROUND_HALF_UP)`).
2. **Consolidación Financiera:** Al sumarizar las líneas, se aplican los porcentajes de IVA e IGTF y el resultado final se redondea a **2 decimales** para su cobro.
3. **Tolerancia Contable:** En `ContabilidadAutomaticaService::TOLERANCIA_CERO`, se admite una microtolerancia de `0.0001` para prevenir excepciones por microfracciones residuales entre débitos y créditos.

### 1.5. Vueltos Cruzados Híbridos (USD y Bs)
Cuando un cliente paga con un billete de denominación superior en divisa (ej. billete de \$50 para una cuenta de \$35):
- El sistema calcula el cambio total: $\text{Vuelto Total} = \text{Total Pagado} - \text{Total Cuenta}$.
- Permite al cajero entregar **vuelto mixto**: una porción en efectivo divisa (ej. \$10) y la diferencia restante convertida automáticamente a la tasa oficial del día en Bolívares en efectivo o Pago Móvil (ej. Bs. equivalente a \$5).

### 1.6. Correlativos Fiscales Atómicos e Inmutabilidad
- **Asignación sin Colisiones:** Mediante el método `CorrelativoFiscal::obtenerSiguienteCorrelativo($tipoDocumento, $cajaId)`, el sistema ejecuta una transacción atómica con bloqueo de fila (`lockForUpdate()`), garantizando numeración correlativa estricta (`FACT-00000001`, `CTRL-00000001`) sin huecos ni saltos, incluso en cajas concurrentes.
- **Blindaje de Inmutabilidad:** El trait `InmutableFinanciero` intercepta el evento de ciclo de vida `deleting` de Eloquent en los modelos `Factura`, `DetalleFactura`, `Compra`, `DetalleCompra`, `ComprobanteDiario`, `AsientoDetalle` y `MovimientoInventario`. Si un desarrollador o script ejecuta `$factura->delete()`, el sistema arroja una excepción fatal `DomainException` impidiendo el borrado físico de la fila en base de datos.
- **Firma Digital SENIAT:** Cada factura genera una cadena canónica canónica (`RIF|NUM|CTRL|FECHA|BASE|IVA|TOTAL|CLIENTE`), calcula su hash criptográfico **SHA-256** y genera el enlace del código QR oficial para validación fiscal en el portal del SENIAT.

---

## 2. Contabilidad Automática y Partida Doble (VEN-NIF)

### 2.1. Regla Inquebrantable de Partida Doble
El servicio [ContabilidadAutomaticaService.php](file:///home/central/Escritorio/Prueba/app/Services/ContabilidadAutomaticaService.php) valida de manera obligatoria que:
$$\sum \text{Débitos} = \sum \text{Créditos}$$
Cualquier descuadre aborta inmediatamente la transacción (`DB::rollBack()`), evitando que se generen asientos desbalanceados en el Libro Diario.

### 2.2. Eventos Operativos que Generan Asientos Automáticos
1. **Facturación en POS / Ventas:**
   - **Débito:** Cuentas de Caja/Bancos asociadas a cada método de cobro (o Cuentas por Cobrar si es a crédito).
   - **Crédito:** Venta de Mercancías (`4.1.01.01.001`), Débito Fiscal IVA (`2.1.03.01.001`), IGTF por Pagar (`2.1.03.01.002`).
2. **Emisión de Nota de Crédito / Devolución:**
   - Genera un contra-asiento compensatorio exacto invirtiendo los débitos y créditos del asiento original.
3. **Recepción de Factura de Compra:**
   - **Débito:** Inventario de Mercancías (`1.1.03.01.001`), Crédito Fiscal IVA (`1.1.04.01.001`).
   - **Crédito:** Cuentas por Pagar Proveedores (`2.1.01.01.001`) o Caja/Banco si fue de contado.
4. **Liquidación de Nómina:**
   - **Débito:** Gasto de Sueldos y Salarios (`5.1.01.01.001`).
   - **Crédito:** Retenciones por Pagar (IVSS, FAOV, RPE) y Sueldos por Pagar / Banco.

### 2.3. Bloqueo Duro de Períodos Fiscales
El servicio [ServicioPeriodoFiscal.php](file:///home/central/Escritorio/Prueba/app/Services/ServicioPeriodoFiscal.php) inspecciona la tabla `periodos_fiscales`. Si un período contable (mensual o anual) ha sido cerrado formalmente (`estado = 'CERRADO'`):
- **El sistema bloquea de manera dura la inserción de nuevas ventas, compras, notas de crédito o ajustes de kárdex con fecha perteneciente al período cerrado.**
- Para registrar una transacción extemporánea, un usuario con rol de Administrador o Contador debe realizar la **Reapertura Formal** mediante el modal de `GestionPeriodosFiscales`, suministrando su PIN de autorización, lo cual queda asentado en la bitácora de auditoría forense.

---

## 3. Inventario, Costeo y Arquitectura Gastronómica

### 3.1. Costeo Promedio Ponderado (CPP)
El método `KardexInventarioService::recalcularCostoPromedio` actualiza el costo oficial de un producto con cada nueva entrada de mercancía según la fórmula:
$$CPP_{\text{nuevo}} = \frac{(Stock_{\text{actual}} \times Costo_{\text{actual}}) + (Cantidad_{\text{nueva}} \times Costo_{\text{nuevo}})}{Stock_{\text{actual}} + Cantidad_{\text{nueva}}}$$
Si el stock físico previo es $\le 0$, el nuevo costo promedio asume directamente el costo de la última compra.

### 3.2. Venta Normal y Prevención de Existencias Negativas
Al facturar en POS:
- Se aplica bloqueo pesimista `InventarioDeposito::where(...)->lockForUpdate()`.
- Si `cantidad_disponible < cantidad_solicitada`, el sistema interrumpe la venta arrojando una excepción y notificando al cajero el faltante físico en la tienda activa.
- Toda salida descuenta `cantidad_disponible` y crea un registro en `movimientos_inventario` y `detalles_movimiento_inventario` con correlativo fiscal propio.

### 3.3. Combos y Presentaciones Mayor / Detal
- **Combos:** Al vender un combo (ej. "Combo Familiar"), el sistema ordena los ingredientes por ID para evitar interbloqueos en base de datos (`sortBy('producto_componente_id')`), descuenta las unidades de cada componente individual en el depósito y registra los movimientos de salida en el Kárdex.
- **Presentaciones Mayor/Detal:** La tabla `producto_presentaciones` permite vender por "Bulto", "Caja" o "Display", multiplicando la cantidad facturada por el `factor_conversion` (ej. 1 bulto = 24 unidades base) para descontar con exactitud del stock maestro.

### 3.4. Recetas, Escandallos y Mermas (Restaurante)
Implementado en [ServicioRecetas.php](file:///home/central/Escritorio/Prueba/app/Services/ServicioRecetas.php):
- Cada platillo gastronómico (ej. "Pizza Margarita") se relaciona en `producto_recetas` con sus insumos base (harina, queso, salsa).
- **Factor de Merma:** Cada insumo posee un porcentaje de merma técnica (`porcentaje_merma`), descontando del almacén la cantidad neta más el desperdicio propio de la preparación:
  $$Cantidad_{\text{descontar}} = \left(\frac{Cantidad_{\text{vendida}}}{Rendimiento_{\text{porciones}}}\right) \times \left(Cantidad_{\text{insumo}} \times \left(1 + \frac{Merma}{100}\right)\right)$$
- **Reporte Directo de Cocina:** Los cocineros pueden reportar porciones producidas en `ProduccionCocina`, descontando los insumos crudos y cargando porciones listas para el servicio.

---

## 4. Licenciamiento, Restricciones y Auditoría Forense

### 4.1. Reglas de Licenciamiento y Planes del Distribuidor
En `ConsolaSuperAdmin.php` y `ConfiguracionSistema.php`, el distribuidor define:
- **Planes Comerciales:** `MONO` (5 usuarios), `BASICO` (10 usuarios), `PYME` (20 usuarios), `COMERCIAL` (30 usuarios), `CORPORATIVO` (50 usuarios) e `ILIMITADO` (0).
- **Límites Duros:** Si la empresa alcanza el límite de usuarios activos o cajas autorizadas, el sistema bloquea la creación de nuevos registros con mensaje de alerta.
- **Llave Criptográfica:** Calculada mediante algoritmo SHA-256 concatenando RIF, fecha de expiración y límite de usuarios.

### 4.2. Regla Anti-Tampering: Enfriamiento de Usuarios (10 Días)
- **Constante:** `Usuario::DIAS_ENFRIAMIENTO_DESACTIVACION = 10`.
- Cuando un empleado es desactivado, el sistema marca `desactivado_en = now()`.
- Si el administrador intenta reactivarlo antes de 10 días continuos, el método `estaEnPeriodoDeEnfriamiento()` arroja error y muestra la cantidad de días y horas restantes para poder reactivarlo. Esto impide la rotación fraudulenta de operadores bajo planes de pocos usuarios.

---

## 5. Traza Paso a Paso de los 5 Flujos Clave

```mermaid
sequenceDiagram
    autonumber
    actor Cajero as Cajero en POS
    participant UI as PuntoVenta.php
    participant SF as ServicioFacturacion
    participant SK as KardexInventarioService
    participant SC as ContabilidadAutomaticaService
    participant DB as Base de Datos

    Cajero->>UI: Agregar productos y presionar F4 (Cobrar)
    UI->>UI: Ingresar pagos (Split Payment: USD Efectivo + Bs Pago Móvil)
    UI->>SF: procesarVenta(datosVenta)
    SF->>SF: Verificar Período Fiscal Abierto
    SF->>DB: Lock For Update sobre Correlativo y Stock
    SF->>SK: descontarStockVenta()
    SK->>DB: UPDATE inventario_depositos (Descuento físico)
    SK->>DB: INSERT movimientos_inventario & detalles
    SF->>DB: INSERT facturas, detalles_factura & pagos_factura
    SF->>SC: registrarAsientoVenta(factura)
    SC->>SC: Validar Partida Doble (Debe === Haber)
    SC->>DB: INSERT comprobantes_diario & asientos_detalles
    SF-->>UI: Retorna Factura Confirmada
    UI-->>Cajero: Disparar Apertura Gaveta (RJ11) e Impresión Ticket
```

### Flujo 1: Facturación en Punto de Venta (POS)
1. **UI:** El cajero escanea productos o usa el modal de Vitrina (`F6`), presiona `F4` e ingresa los métodos de pago (Split Payment).
2. **Código:** Se invoca `PuntoVenta::procesarVenta()`, que delega en `ServicioFacturacion::procesarVenta()`.
3. **Tablas Afectadas:**
   - `correlativos_fiscales`: Incrementa correlativo y número de control.
   - `inventario_depositos`: Descuenta existencias bajo `lockForUpdate()`.
   - `movimientos_inventario` y `detalles_movimiento_inventario`: Inserta salida por venta.
   - `facturas`: Inserta cabecera con subtotales, IVA, IGTF y firma SHA-256.
   - `detalles_factura`: Inserta renglones con alícuotas y precios congelados.
   - `pagos_factura`: Registra cada instrumento de pago con su equivalencia bimonetaria.
   - `comprobantes_diario` y `asientos_detalles`: Genera asiento balanceado en Libro Diario.
   - `audit_logs` / `bitacoras_auditoria`: Registra el evento de venta.
4. **Efectos Secundarios:** Emisión de comando ESC/POS de apertura de gaveta y corte de ticket.

---

### Flujo 2: Anulación o Nota de Crédito Fiscal
1. **UI:** El usuario autorizado localiza la factura en `/admin/facturas` y hace clic en "Anular / Emitir Nota de Crédito", ingresando motivo y PIN.
2. **Código:** Se ejecuta `GestionFacturas::anularFactura()` -> `FacturacionFiscalService::emitirNotaCredito()`.
3. **Tablas Afectadas:**
   - `facturas`: Crea un nuevo registro con `tipo_documento = 'NOTA_CREDITO'`, enlazado a `factura_origen_id`. La factura original actualiza `motivo_anulacion` sin borrarse físicamente.
   - `detalles_factura`: Duplica los renglones bajo la Nota de Crédito.
   - `inventario_depositos`: `KardexInventarioService::reingresarStockDevolucion` incrementa el stock devuelto.
   - `movimientos_inventario`: Inserta movimiento de tipo `ENTRADA` por devolución.
   - `comprobantes_diario` y `asientos_detalles`: Genera contra-asiento de diario reversando ingresos y débito fiscal.
4. **Efectos Secundarios:** Disparo de notificación forense inmediata al propietario (`ServicioAlertaForense::alertarAnulacionFactura`).

---

### Flujo 3: Compra a Proveedor y Recálculo de CPP
1. **UI:** El almacenista/administrador carga la factura del proveedor en `/admin/compras` con renglones, costos e impuestos.
2. **Código:** Se invoca `GestionCompras::procesarCompra()` -> `ServicioCompras::procesarFacturaCompra()`.
3. **Tablas Afectadas:**
   - `compras` y `detalles_compra`: Inserta cabecera y renglones.
   - `inventario_depositos`: Incrementa existencias en el depósito seleccionado.
   - `productos`: Recalcula el `costo_promedio` (CPP) y actualiza `ultimo_costo`.
   - `cuentas_por_pagar`: Si la compra es a crédito, crea la cuenta por pagar con fecha de vencimiento.
   - `comprobantes_diario` y `asientos_detalles`: Asienta Inventario (Debe), Crédito Fiscal IVA (Debe) y Cuentas por Pagar (Haber).

---

### Flujo 4: Restaurante (Mesa -> Comanda -> KDS -> Cobro)
1. **Mesa:** El mesonero entra en `/restaurante/mesas`, hace clic en una mesa `DISPONIBLE`, asigna número de comensales y la mesa pasa a `OCUPADA`.
2. **Comanda:** Agrega platillos a la comanda y presiona "Enviar a Cocina". Se crea `comandas` y `detalle_comandas` con estado `EN_PREPARACION`.
3. **KDS:** En el Monitor de Cocina (`/restaurante/kds`), la comanda aparece automáticamente. El cocinero cambia el estado a `LISTO_PARA_ENTREGAR`.
4. **Cobro:** El mesonero solicita la pre-cuenta (imprime ticket con propina opcional del 10%). En el POS de Restaurante se cobra la cuenta con split payment.
5. **Efectos Secundarios:** Al confirmarse el pago, se invoca `ServicioRecetas::descontarInsumosPorVenta`, deduciendo los ingredientes crudos del almacén, se genera la factura fiscal y la mesa vuelve a estado `DISPONIBLE`.

---

### Flujo 5: Apertura, Movimientos y Arqueo / Cierre de Caja
1. **Apertura:** El cajero inicia turno en el POS indicando fondo inicial en Bolívares y Dólares. Se crea un registro en `arqueos_caja` con estado `ABIERTA`.
2. **Movimientos:** Durante la jornada, si se realiza un retiro para gastos menores o remesa, presiona `F10` ("Movimiento de Caja"). Se registra el movimiento y `ServicioAlertaForense` audita la sangría.
3. **Arqueo (Corte X / Z):** Al finalizar la jornada, presiona `F8`, ingresa el conteo ciego del dinero físico en gaveta (desglosado por denominaciones). El sistema calcula la diferencia entre lo esperado según sistema y lo contado físicamente, cierra el arqueo (`estado = 'CERRADA'`), bloquea nuevas ventas en esa caja hasta una nueva apertura y emite el ticket formal de arqueo con totales fiscales desglosados.
