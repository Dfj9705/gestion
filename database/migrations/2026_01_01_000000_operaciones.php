<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $t) {
            $t->id();
            $t->timestamps();
            $t->string('nombre');
            $t->string('nit')->unique();
            $t->string('direccion');
        });
        Schema::create('productos', function (Blueprint $t) {
            $t->id();
            $t->timestamps();
            $t->string('nombre');
            $t->string('sku')->unique();
            $t->bigInteger('precio')->default(0);
            $t->bigInteger('stock')->default(0);
            $t->bigInteger('valor')->default(0);
        });
        Schema::create('cuentas', function (Blueprint $t) {
            $t->id();
            $t->timestamps();
            $t->string('codigo')->unique();
            $t->string('nombre');
            $t->string('tipo');
        });
        Schema::create('ventas', function (Blueprint $t) {
            $t->id();
            $t->timestamps();
            $t->foreignId('cliente_id')->constrained();
            $t->bigInteger('total')->default(0);
            $t->bigInteger('saldo')->default(0);
            $t->bigInteger('iva')->default(0);
            $t->string('estado');
            $t->string('uuid')->nullable()->unique();
            $t->longText('xml')->nullable();
            $t->json('receptor');
        });
        Schema::create('detalles', function (Blueprint $t) {
            $t->id();
            $t->timestamps();
            $t->foreignId('venta_id')->constrained();
            $t->foreignId('producto_id')->constrained();
            $t->string('descripcion');
            $t->bigInteger('cantidad')->default(0);
            $t->bigInteger('precio')->default(0);
            $t->bigInteger('importe')->default(0);
        });
        Schema::create('movimientos', function (Blueprint $t) {
            $t->id();
            $t->timestamps();
            $t->foreignId('producto_id')->constrained();
            $t->string('motivo');
            $t->bigInteger('unidades')->default(0);
            $t->bigInteger('importe')->default(0);
        });
        Schema::create('pagos', function (Blueprint $t) {
            $t->id();
            $t->timestamps();
            $t->foreignId('venta_id')->constrained();
            $t->foreignId('cuenta_id')->constrained();
            $t->bigInteger('importe')->default(0);
            $t->string('referencia');
        });
        Schema::create('partidas', function (Blueprint $t) {
            $t->id();
            $t->timestamps();
            $t->string('concepto');
            $t->string('fecha');
            $t->bigInteger('usuario')->default(0);
        });
        Schema::create('apuntes', function (Blueprint $t) {
            $t->id();
            $t->timestamps();
            $t->foreignId('partida_id')->constrained();
            $t->foreignId('cuenta_id')->constrained();
            $t->bigInteger('debe')->default(0);
            $t->bigInteger('haber')->default(0);
        });

        DB::table('cuentas')->insert(['codigo' => '100', 'nombre' => 'Caja', 'tipo' => 'Activo']);
        DB::table('cuentas')->insert(['codigo' => '110', 'nombre' => 'Clientes', 'tipo' => 'Activo']);
        DB::table('cuentas')->insert(['codigo' => '120', 'nombre' => 'Inventario', 'tipo' => 'Activo']);
        DB::table('cuentas')->insert(['codigo' => '200', 'nombre' => 'Proveedores', 'tipo' => 'Pasivo']);
        DB::table('cuentas')->insert(['codigo' => '210', 'nombre' => 'IVA', 'tipo' => 'Pasivo']);
        DB::table('cuentas')->insert(['codigo' => '300', 'nombre' => 'Capital', 'tipo' => 'Patrimonio']);
        DB::table('cuentas')->insert(['codigo' => '400', 'nombre' => 'Ventas', 'tipo' => 'Ingreso']);
        DB::table('cuentas')->insert(['codigo' => '410', 'nombre' => 'Sobrantes', 'tipo' => 'Ingreso']);
        DB::table('cuentas')->insert(['codigo' => '500', 'nombre' => 'Costo de ventas', 'tipo' => 'Gasto']);
        DB::table('cuentas')->insert(['codigo' => '510', 'nombre' => 'Faltantes', 'tipo' => 'Gasto']);
        DB::table('cuentas')->insert(['codigo' => '520', 'nombre' => 'Gastos', 'tipo' => 'Gasto']);
    }

    public function down(): void
    {
        Schema::dropIfExists('apuntes');
        Schema::dropIfExists('partidas');
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('movimientos');
        Schema::dropIfExists('detalles');
        Schema::dropIfExists('ventas');
        Schema::dropIfExists('cuentas');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('clientes');
    }
};
