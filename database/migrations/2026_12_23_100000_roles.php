<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 80)->unique();
            $t->json('permisos');
            $t->boolean('administrador')->default(false);
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('role_id')->nullable()->constrained('roles')->restrictOnDelete();
            $t->boolean('activo')->default(true);
        });
        foreach ([
            'Administrador' => [],
            'Ventas' => ['clientes.ver', 'clientes.crear', 'ventas.ver', 'ventas.crear', 'ventas.cobrar'],
            'Bodega' => ['productos.ver', 'productos.crear', 'productos.editar', 'productos.mover'],
            'Contabilidad' => ['ventas.ver', 'cuentas.ver', 'cuentas.crear', 'cuentas.transferir', 'partidas.ver', 'partidas.crear', 'reportes.ver'],
        ] as $nombre => $permisos) {
            $id = DB::table('roles')->insertGetId(['nombre' => $nombre, 'permisos' => json_encode($permisos), 'administrador' => $nombre === 'Administrador', 'created_at' => now(), 'updated_at' => now()]);
            if ($nombre === 'Administrador') {
                DB::table('users')->where('email', 'admin@gestion.test')->update(['role_id' => $id]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('role_id');
            $t->dropColumn('activo');
        });
        Schema::dropIfExists('roles');
    }
};
