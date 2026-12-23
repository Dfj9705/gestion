<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 100)->unique();
            $t->timestamps();
        });
        Schema::table('productos', fn (Blueprint $t) => $t->foreignId('tipo_id')->nullable()->constrained('tipos')->restrictOnDelete());
        Schema::create('categorias', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 100)->unique();
            $t->timestamps();
        });
        Schema::table('productos', fn (Blueprint $t) => $t->foreignId('categoria_id')->nullable()->constrained('categorias')->restrictOnDelete());
        Schema::create('marcas', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 100)->unique();
            $t->timestamps();
        });
        Schema::table('productos', fn (Blueprint $t) => $t->foreignId('marca_id')->nullable()->constrained('marcas')->restrictOnDelete());
    }

    public function down(): void
    {
        Schema::table('productos', fn (Blueprint $t) => $t->dropConstrainedForeignId('tipo_id'));
        Schema::dropIfExists('tipos');
        Schema::table('productos', fn (Blueprint $t) => $t->dropConstrainedForeignId('categoria_id'));
        Schema::dropIfExists('categorias');
        Schema::table('productos', fn (Blueprint $t) => $t->dropConstrainedForeignId('marca_id'));
        Schema::dropIfExists('marcas');
    }
};
