<?php

namespace Database\Seeders;

use App\Models\Caja;
use App\Models\Cargo;
use App\Models\ConceptoNomina;
use App\Models\ConfiguracionSistema;
use App\Models\CorrelativoFiscal;
use App\Models\Departamento;
use App\Models\Deposito;
use App\Models\Empresa;
use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Models\PeriodoFiscal;
use App\Models\Rol;
use App\Models\TasaCambio;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder de Producción Limpio y Estructural para Clientes Reales.
 * 
 * Siembra estrictamente la infraestructura inicial sin datos ficticios de prueba:
 * - 0 productos demo
 * - 0 clientes o proveedores falsos
 * - 0 ventas, comandas o mesas demo
 * - Únicamente 2 usuarios maestros: Usuario0 (SuperAdmin) y admin (Administrador)
 */
class ProduccionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles y Permisos Granulares Completos
        $this->call(PermisosCarpetasSeeder::class);

        // 2. Usuarios Maestros Iniciales (Únicamente 2 usuarios)
        $rolSuperAdmin = Rol::where('nombre', 'Super Administrador')->first();
        $rolAdmin = Rol::where('nombre', 'Administrador')->first();

        // 2.1. Usuario0 (Super Administrador Técnico)
        $usuarioSuperAdmin = Usuario::firstOrNew(['email' => 'Usuario0@usuario0.com']);
        $usuarioSuperAdmin->nombre = 'Usuario0 (Super Administrador)';
        $usuarioSuperAdmin->cedula = 'V-00000000';
        $usuarioSuperAdmin->telefono = '0412-0000000';
        $usuarioSuperAdmin->direccion = 'Centro de Datos Principal';
        $usuarioSuperAdmin->password = Hash::make('Usuario0');
        $usuarioSuperAdmin->pin_autorizacion = Hash::make('1234');
        $usuarioSuperAdmin->activo = true;
        $usuarioSuperAdmin->email_verificado_en = now();
        $usuarioSuperAdmin->save();

        if ($rolSuperAdmin) {
            $usuarioSuperAdmin->roles()->syncWithoutDetaching([$rolSuperAdmin->id]);
        }

        // 2.2. Administrador General del Negocio
        $usuarioAdmin = Usuario::firstOrNew(['email' => 'admin@admin.com']);
        $usuarioAdmin->nombre = 'Administrador General';
        $usuarioAdmin->cedula = 'V-10000000';
        $usuarioAdmin->telefono = '0414-0000000';
        $usuarioAdmin->direccion = 'Sede Principal';
        $usuarioAdmin->password = Hash::make('admin123');
        $usuarioAdmin->pin_autorizacion = Hash::make('1234');
        $usuarioAdmin->activo = true;
        $usuarioAdmin->email_verificado_en = now();
        $usuarioAdmin->save();

        if ($rolAdmin) {
            $usuarioAdmin->roles()->syncWithoutDetaching([$rolAdmin->id]);
        }

        // 3. Monedas Oficiales y Tasas Base
        $monedaBase = Moneda::firstOrCreate(
            ['codigo' => 'VES'],
            [
                'nombre' => 'Bolívar Digital',
                'simbolo' => 'Bs.',
                'es_moneda_base' => true,
                'es_referencia' => false,
                'activo' => true,
            ]
        );

        $monedaRef = Moneda::firstOrCreate(
            ['codigo' => 'USD'],
            [
                'nombre' => 'Dólar Estadounidense',
                'simbolo' => '$',
                'es_moneda_base' => false,
                'es_referencia' => true,
                'activo' => true,
            ]
        );

        $monedaEur = Moneda::firstOrCreate(
            ['codigo' => 'EUR'],
            [
                'nombre' => 'Euro',
                'simbolo' => '€',
                'es_moneda_base' => false,
                'es_referencia' => false,
                'activo' => true,
            ]
        );

        // Tasas de cambio iniciales referenciales
        TasaCambio::firstOrCreate(
            ['moneda_origen_id' => $monedaRef->id, 'moneda_destino_id' => $monedaBase->id, 'fecha' => now()->toDateString()],
            ['tasa' => 45.0000, 'fuente' => 'Banco Central de Venezuela (Inicial Producción)']
        );

        TasaCambio::firstOrCreate(
            ['moneda_origen_id' => $monedaEur->id, 'moneda_destino_id' => $monedaBase->id, 'fecha' => now()->toDateString()],
            ['tasa' => 48.0000, 'fuente' => 'Banco Central de Venezuela (Inicial Producción)']
        );

        // 4. Métodos de Pago Estándar Venezolanos (Sin cuentas bancarias ficticias)
        $metodos = [
            [
                'codigo' => 'EFECTIVO_LOCAL',
                'nombre' => 'Efectivo Bolívares',
                'moneda_id' => $monedaBase->id,
                'requiere_referencia' => false,
                'permite_cambio' => true,
                'cuenta_contable_codigo' => '1.1.01.01.001',
                'activo' => true,
            ],
            [
                'codigo' => 'EFECTIVO_DIVISA',
                'nombre' => 'Efectivo Dólares ($)',
                'moneda_id' => $monedaRef->id,
                'requiere_referencia' => false,
                'permite_cambio' => true,
                'cuenta_contable_codigo' => '1.1.01.01.002',
                'activo' => true,
            ],
            [
                'codigo' => 'PAGO_MOVIL',
                'nombre' => 'Pago Móvil Interbancario',
                'moneda_id' => $monedaBase->id,
                'requiere_referencia' => true,
                'permite_cambio' => false,
                'cuenta_contable_codigo' => '1.1.01.03.001',
                'activo' => true,
            ],
            [
                'codigo' => 'PUNTO_VENTA',
                'nombre' => 'Punto de Venta / Débito',
                'moneda_id' => $monedaBase->id,
                'requiere_referencia' => true,
                'permite_cambio' => false,
                'cuenta_contable_codigo' => '1.1.01.03.001',
                'activo' => true,
            ],
            [
                'codigo' => 'TRANSFERENCIA_BS',
                'nombre' => 'Transferencia Bancaria Nacional',
                'moneda_id' => $monedaBase->id,
                'requiere_referencia' => true,
                'permite_cambio' => false,
                'cuenta_contable_codigo' => '1.1.01.03.001',
                'activo' => true,
            ],
            [
                'codigo' => 'ZELLE',
                'nombre' => 'Zelle / Custodia Internacional',
                'moneda_id' => $monedaRef->id,
                'requiere_referencia' => true,
                'permite_cambio' => false,
                'cuenta_contable_codigo' => '1.1.01.04.001',
                'activo' => true,
            ],
            [
                'codigo' => 'BIOPAGO',
                'nombre' => 'Biopago BDV',
                'moneda_id' => $monedaBase->id,
                'requiere_referencia' => true,
                'permite_cambio' => false,
                'cuenta_contable_codigo' => '1.1.01.03.001',
                'activo' => true,
            ],
            [
                'codigo' => 'CREDITO',
                'nombre' => 'Crédito Comercial (CxC)',
                'moneda_id' => $monedaBase->id,
                'requiere_referencia' => false,
                'permite_cambio' => false,
                'cuenta_contable_codigo' => '1.1.02.01.001',
                'activo' => true,
            ],
        ];

        foreach ($metodos as $metodo) {
            MetodoPago::updateOrCreate(
                ['codigo' => $metodo['codigo']],
                $metodo
            );
        }

        // 5. Catálogo de Cuentas Contables Comercial VEN-NIF
        $this->call(ContabilidadSeeder::class);

        // 6. Período Fiscal del Mes en Curso (Abierto para Operar)
        $ahora = Carbon::now();
        PeriodoFiscal::firstOrCreate(
            ['mes' => $ahora->month, 'anio' => $ahora->year],
            [
                'estado' => PeriodoFiscal::ESTADO_ABIERTO,
                'cerrado_por_id' => null,
                'fecha_cierre' => null,
                'observaciones' => 'Período fiscal inicial de producción',
            ]
        );

        // 7. Unidades de Medida Estándar
        $unidades = [
            ['abreviatura' => 'UND', 'nombre' => 'Unidad', 'factor_conversion_base' => 1.0000, 'es_unidad_base' => true, 'es_pesable' => false],
            ['abreviatura' => 'KG', 'nombre' => 'Kilogramo', 'factor_conversion_base' => 1.0000, 'es_unidad_base' => true, 'es_pesable' => true],
            ['abreviatura' => 'GR', 'nombre' => 'Gramo', 'factor_conversion_base' => 0.0010, 'es_unidad_base' => false, 'es_pesable' => true],
            ['abreviatura' => 'LT', 'nombre' => 'Litro', 'factor_conversion_base' => 1.0000, 'es_unidad_base' => true, 'es_pesable' => false],
            ['abreviatura' => 'ML', 'nombre' => 'Mililitro', 'factor_conversion_base' => 0.0010, 'es_unidad_base' => false, 'es_pesable' => false],
            ['abreviatura' => 'M', 'nombre' => 'Metro', 'factor_conversion_base' => 1.0000, 'es_unidad_base' => true, 'es_pesable' => false],
            ['abreviatura' => 'BLT', 'nombre' => 'Bulto', 'factor_conversion_base' => 24.0000, 'es_unidad_base' => false, 'es_pesable' => false],
            ['abreviatura' => 'CJA', 'nombre' => 'Caja', 'factor_conversion_base' => 12.0000, 'es_unidad_base' => false, 'es_pesable' => false],
        ];

        foreach ($unidades as $u) {
            UnidadMedida::firstOrCreate(
                ['abreviatura' => $u['abreviatura']],
                $u
            );
        }

        // 8. Departamentos, Cargos y Conceptos Base de Nómina
        $depAdmin = Departamento::firstOrCreate(
            ['nombre' => 'Administración y Finanzas'],
            ['descripcion' => 'Gerencia, contabilidad y tesorería', 'activo' => true]
        );
        $depVentas = Departamento::firstOrCreate(
            ['nombre' => 'Ventas y Atención al Cliente'],
            ['descripcion' => 'Cajeros y asesores de venta', 'activo' => true]
        );
        $depAlmacen = Departamento::firstOrCreate(
            ['nombre' => 'Almacén y Logística'],
            ['descripcion' => 'Control de inventario y despacho', 'activo' => true]
        );

        Cargo::firstOrCreate(
            ['nombre' => 'Gerente General', 'departamento_id' => $depAdmin->id],
            ['salario_base_mensual' => 800.00, 'activo' => true]
        );
        Cargo::firstOrCreate(
            ['nombre' => 'Cajero Principal', 'departamento_id' => $depVentas->id],
            ['salario_base_mensual' => 350.00, 'activo' => true]
        );
        Cargo::firstOrCreate(
            ['nombre' => 'Almacenista', 'departamento_id' => $depAlmacen->id],
            ['salario_base_mensual' => 350.00, 'activo' => true]
        );

        $conceptosNomina = [
            ['codigo' => 'ASIG-01', 'descripcion' => 'Sueldo Básico Quincenal', 'tipo' => 'ASIGNACION', 'tipo_calculo' => 'PORCENTAJE', 'porcentaje' => 50.00, 'monto_fijo' => 0, 'aplica_a_todos' => true, 'cuenta_contable_codigo' => '6.1.01.01.001'],
            ['codigo' => 'ASIG-02', 'descripcion' => 'Bono de Alimentación (Cesta Ticket)', 'tipo' => 'ASIGNACION', 'tipo_calculo' => 'FIJO', 'porcentaje' => 0, 'monto_fijo' => 40.00, 'aplica_a_todos' => true, 'cuenta_contable_codigo' => '6.1.01.01.002'],
            ['codigo' => 'DEDUC-01', 'descripcion' => 'Seguro Social Obligatorio (SSO - 4%)', 'tipo' => 'DEDUCCION', 'tipo_calculo' => 'PORCENTAJE', 'porcentaje' => 4.00, 'monto_fijo' => 0, 'aplica_a_todos' => true, 'cuenta_contable_codigo' => '2.1.03.02.001'],
            ['codigo' => 'DEDUC-02', 'descripcion' => 'Régimen Prestacional de Empleo (RPE - 0.5%)', 'tipo' => 'DEDUCCION', 'tipo_calculo' => 'PORCENTAJE', 'porcentaje' => 0.50, 'monto_fijo' => 0, 'aplica_a_todos' => true, 'cuenta_contable_codigo' => '2.1.03.02.001'],
            ['codigo' => 'DEDUC-03', 'descripcion' => 'Fondo de Ahorro Habitacional (FAOV - 1%)', 'tipo' => 'DEDUCCION', 'tipo_calculo' => 'PORCENTAJE', 'porcentaje' => 1.00, 'monto_fijo' => 0, 'aplica_a_todos' => true, 'cuenta_contable_codigo' => '2.1.03.02.001'],
        ];

        foreach ($conceptosNomina as $cn) {
            ConceptoNomina::firstOrCreate(['codigo' => $cn['codigo']], $cn);
        }

        // 9. Parámetros de Empresa y Sistema
        Empresa::obtenerDatos();
        ConfiguracionSistema::obtener();

        // 10. Sucursal (Depósito) y Caja Principal
        $deposito = Deposito::firstOrCreate(
            ['codigo' => 'DEP-01'],
            [
                'nombre' => 'Sede Principal',
                'direccion' => 'Sede Central',
                'telefono' => '0212-0000000',
                'es_sucursal' => true,
                'activo' => true,
            ]
        );

        $usuarioAdmin->deposito_id = $deposito->id;
        $usuarioAdmin->save();

        $caja = Caja::firstOrCreate(
            ['codigo' => 'CAJA-01'],
            [
                'nombre' => 'Caja Principal 01',
                'deposito_id' => $deposito->id,
                'usuario_id' => $usuarioAdmin->id,
                'activa' => true,
            ]
        );

        // 11. Correlativos Fiscales Iniciales
        CorrelativoFiscal::firstOrCreate(
            ['tipo_documento' => 'FACTURA', 'caja_id' => $caja->id],
            [
                'serie' => 'FAC',
                'ultimo_numero' => 0,
                'ultimo_numero_control' => 0,
                'prefijo_control' => '00-',
                'descripcion' => 'Facturación Fiscal Caja Principal',
                'activo' => true,
            ]
        );

        CorrelativoFiscal::firstOrCreate(
            ['tipo_documento' => 'NOTA_CREDITO', 'caja_id' => $caja->id],
            [
                'serie' => 'NC',
                'ultimo_numero' => 0,
                'ultimo_numero_control' => 0,
                'prefijo_control' => '00-',
                'descripcion' => 'Notas de Crédito Caja Principal',
                'activo' => true,
            ]
        );

        CorrelativoFiscal::firstOrCreate(
            ['tipo_documento' => 'MOVIMIENTO_INVENTARIO'],
            [
                'caja_id' => null,
                'serie' => 'MOV',
                'ultimo_numero' => 0,
                'ultimo_numero_control' => 0,
                'prefijo_control' => 'MOV-',
                'descripcion' => 'Movimientos de Inventario Kárdex',
                'activo' => true,
            ]
        );
    }
}
