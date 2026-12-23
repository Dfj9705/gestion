<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $t) {
            $t->string('fel_referencia', 50)->nullable()->unique();
            $t->string('fel_aviso', 255)->nullable();
            $t->boolean('fel_pdf')->default(false);
        });
        Schema::create('fel_archivos', function (Blueprint $t) {
            $t->foreignId('venta_id')->primary()->constrained('ventas')->restrictOnDelete();
            $t->longText('pdf_base64');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fel_archivos');
        Schema::table('ventas', function (Blueprint $t) {
            $t->dropUnique(['fel_referencia']);
            $t->dropColumn(['fel_referencia', 'fel_aviso', 'fel_pdf']);
        });
    }
};
