<?php

namespace App\Enums;

/**
 * Enum respaldado por enteros para normalizar los módulos en bitácoras de auditoría forense.
 * Reduce drásticamente el espacio en disco sustituyendo cadenas largas por TINYINT UNSIGNED (1 byte).
 */
enum ModuloAuditoriaEnum: int
{
    case SISTEMA = 1;
    case SEGURIDAD = 2;
    case VENTAS = 3;
    case FACTURACION = 4;
    case COMPRAS = 5;
    case INVENTARIO = 6;
    case CONTABILIDAD = 7;
    case NOMINA = 8;
    case CAJAS = 9;
    case PRECIOS = 10;
    case CLIENTES = 11;
    case PROVEEDORES = 12;
    case SUCURSALES = 13;
    case COTIZACIONES = 14;

    public static function desdeTexto(mixed $texto): self
    {
        if ($texto instanceof self) {
            return $texto;
        }
        if (is_numeric($texto)) {
            return self::tryFrom((int)$texto) ?? self::SISTEMA;
        }
        $t = strtoupper(trim((string)$texto));
        return match ($t) {
            'SEGURIDAD', 'AUTH', 'USUARIOS', 'ROLES' => self::SEGURIDAD,
            'VENTAS', 'POS' => self::VENTAS,
            'FACTURACION', 'FACTURAS' => self::FACTURACION,
            'COMPRAS' => self::COMPRAS,
            'INVENTARIO', 'PRODUCTOS', 'KARDEX' => self::INVENTARIO,
            'CONTABILIDAD', 'LIBROS_FISCALES' => self::CONTABILIDAD,
            'NOMINA' => self::NOMINA,
            'CAJAS', 'TESORERIA', 'VENDEDORES' => self::CAJAS,
            'PRECIOS', 'COSTOS' => self::PRECIOS,
            'CLIENTES' => self::CLIENTES,
            'PROVEEDORES' => self::PROVEEDORES,
            'SUCURSALES', 'DEPOSITOS' => self::SUCURSALES,
            'COTIZACIONES', 'PRESUPUESTOS' => self::COTIZACIONES,
            default => self::SISTEMA,
        };
    }

    public function nombre(): string
    {
        return $this->name;
    }

    public function label(): string
    {
        return match ($this) {
            self::SISTEMA => 'Sistema General',
            self::SEGURIDAD => 'Seguridad y Usuarios',
            self::VENTAS => 'Ventas y POS',
            self::FACTURACION => 'Facturación Fiscal',
            self::COMPRAS => 'Compras y Proveedores',
            self::INVENTARIO => 'Inventario y Kárdex',
            self::CONTABILIDAD => 'Contabilidad y Finanzas',
            self::NOMINA => 'Nómina y Personal',
            self::CAJAS => 'Cajas y Tesorería',
            self::PRECIOS => 'Precios y Tarifas',
            self::CLIENTES => 'Clientes',
            self::PROVEEDORES => 'Proveedores',
            self::SUCURSALES => 'Sucursales y Depósitos',
            self::COTIZACIONES => 'Cotizaciones y Presupuestos',
        };
    }
}
