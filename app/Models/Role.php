<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['nombre', 'permisos'];

    protected $casts = ['permisos' => 'array', 'administrador' => 'boolean'];

    public function usuarios()
    {
        return $this->hasMany(User::class);
    }

    public const PERMISOS = [
        'productos.ver' => 'Consultar productos y kardex', 'productos.crear' => 'Crear productos', 'productos.editar' => 'Editar productos', 'productos.mover' => 'Registrar entradas y salidas',
        'clientes.ver' => 'Consultar clientes', 'clientes.crear' => 'Crear clientes y consultar NIT', 'clientes.editar' => 'Editar clientes y consultar NIT',
        'ventas.ver' => 'Consultar ventas, pagos, tickets y XML', 'ventas.crear' => 'Vender desde el POS', 'ventas.cobrar' => 'Registrar abonos y cobros', 'ventas.fel' => 'Generar FEL', 'ventas.anular' => 'Anular facturas y revertir ventas',
        'cuentas.ver' => 'Consultar cuentas y movimientos', 'cuentas.crear' => 'Crear cuentas', 'cuentas.transferir' => 'Transferir fondos',
        'partidas.ver' => 'Consultar partidas', 'partidas.crear' => 'Registrar partidas manuales', 'reportes.ver' => 'Consultar todos los reportes',
    ];
}
