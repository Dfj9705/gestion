<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operaciones_bancarias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('partida_id')->unique()->constrained();
            $t->foreignId('cuenta_id')->constrained();
            $t->uuid('operacion')->unique();
            $t->string('tipo', 30);
            $t->string('referencia', 100);
            $t->string('cheque', 40)->nullable();
            $t->string('beneficiario', 120)->nullable();
            $t->string('archivo')->nullable();
            $t->timestamps();
            $t->unique(['cuenta_id', 'cheque']);
        });
        Schema::create('conciliaciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cuenta_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->date('corte');
            $t->bigInteger('anterior');
            $t->bigInteger('extracto');
            $t->bigInteger('libros');
            $t->string('referencia', 100);
            $t->timestamps();
            $t->unique(['cuenta_id', 'corte']);
        });
        Schema::table('apuntes', function (Blueprint $t) {
            $t->foreignId('conciliacion_id')->nullable()->constrained('conciliaciones');
        });
    }

    public function down(): void
    {
        Schema::table('apuntes', function (Blueprint $t) {
            $t->dropConstrainedForeignId('conciliacion_id');
        });
        Schema::dropIfExists('conciliaciones');
        Schema::dropIfExists('operaciones_bancarias');
    }
};
