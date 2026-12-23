<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['movimientos', 'partidas'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $t) => $t->foreignId('venta_id')->nullable()->constrained('ventas')->restrictOnDelete());
        }
        foreach (['pagos', 'partidas', 'movimientos'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $t) => $t->unsignedBigInteger('reversa_de')->nullable()->unique());
        }
        Schema::create('anulaciones_fel', function (Blueprint $t) {
            $t->id();
            $t->foreignId('venta_id')->constrained('ventas')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('motivo', 255);
            $t->string('estado', 32);
            $t->string('estado_anterior');
            $t->longText('solicitud');
            $t->longText('respuesta')->nullable();
            $t->timestamp('confirmada_at')->nullable();
            $t->timestamp('aplicada_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anulaciones_fel');
        foreach (['pagos', 'partidas', 'movimientos'] as $tabla) {
            Schema::table($tabla, function (Blueprint $t) use ($tabla) {
                $t->dropUnique(['reversa_de']);
                $t->dropColumn('reversa_de');
                if ($tabla !== 'pagos') {
                    $t->dropConstrainedForeignId('venta_id');
                }
            });
        }
    }
};
