<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    protected $fillable = ['name', 'guard_name'];

    protected $casts = ['administrador' => 'boolean'];

    public const ADMIN = ['usuarios.ver', 'usuarios.crear', 'usuarios.editar', 'roles.ver', 'roles.crear', 'roles.editar'];

    public static function efectivos(array $permisos): array
    {
        $validos = array_intersect($permisos, array_keys(self::PERMISOS));
        foreach ($validos as $clave) {
            $consulta = explode('.', $clave)[0].'.ver';
            if (isset(self::PERMISOS[$consulta])) {
                $validos[] = $consulta;
            }
        }

        return array_values(array_unique($validos));
    }

    public static function guardarRol(array $datos, ?self $rol = null): self
    {
        return DB::transaction(function () use ($datos, $rol) {
            if ($rol) {
                $rol = self::lockForUpdate()->findOrFail($rol->id);
                abort_if($rol->administrador, 403);
                $rol->update(['name' => $datos['name']]);
            } else {
                $rol = self::create(['name' => $datos['name'], 'guard_name' => 'web']);
            }
            $rol->syncPermissions(self::efectivos($datos['permisos']));

            return $rol;
        });
    }

    public const PERMISOS = [
        'productos.ver' => 'Consultar productos y kardex', 'productos.crear' => 'Crear productos', 'productos.editar' => 'Editar productos', 'productos.mover' => 'Registrar entradas y salidas',
        'clientes.ver' => 'Consultar clientes', 'clientes.crear' => 'Crear clientes y consultar NIT', 'clientes.editar' => 'Editar clientes y consultar NIT',
        'ventas.ver' => 'Consultar ventas, pagos, tickets y XML', 'ventas.crear' => 'Vender desde el POS', 'ventas.cobrar' => 'Registrar abonos y cobros', 'ventas.fel' => 'Generar FEL', 'ventas.anular' => 'Anular facturas y revertir ventas',
        'cuentas.ver' => 'Consultar cuentas y movimientos', 'cuentas.crear' => 'Crear cuentas', 'cuentas.transferir' => 'Transferir fondos',
        'cuentas.movimientos' => 'Registrar movimientos, cheques y comprobantes bancarios',
        'cuentas.conciliar' => 'Conciliar estados de cuenta bancarios',
        'partidas.ver' => 'Consultar partidas', 'partidas.crear' => 'Registrar partidas manuales', 'reportes.ver' => 'Consultar todos los reportes',
    ];
}
