<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $t) {
            $t->string('imagen')->nullable();
            $t->string('imagen_alt', 150)->nullable();
            $t->string('slug', 150)->nullable()->unique();
            $t->string('resumen', 250)->nullable();
            $t->text('descripcion_web')->nullable();
            $t->unsignedBigInteger('precio_web')->nullable();
            $t->boolean('visible_web')->default(false);
            $t->boolean('destacado')->default(false);
            $t->unsignedInteger('peso_gramos')->nullable();
        });
        Schema::table('ventas', fn (Blueprint $t) => $t->uuid('operacion_pos')->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $t) {
            $t->dropUnique(['operacion_pos']);
            $t->dropColumn('operacion_pos');
        });
        Schema::table('productos', function (Blueprint $t) {
            $t->dropUnique(['slug']);
            $t->dropColumn(['imagen', 'imagen_alt', 'slug', 'resumen', 'descripcion_web', 'precio_web', 'visible_web', 'destacado', 'peso_gramos']);
        });
    }
};
