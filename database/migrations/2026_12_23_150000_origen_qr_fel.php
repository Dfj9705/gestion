<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $t) {
            $t->string('fel_origen', 16)->nullable();
            $t->longText('fel_qr')->nullable();
        });
        DB::table('ventas')->whereNotNull('uuid')->update(['fel_origen' => 'sandbox']);
        Schema::table('anulaciones_fel', fn (Blueprint $t) => $t->longText('pdf_tekra')->nullable());
    }

    public function down(): void
    {
        Schema::table('anulaciones_fel', fn (Blueprint $t) => $t->dropColumn('pdf_tekra'));
        Schema::table('ventas', fn (Blueprint $t) => $t->dropColumn(['fel_origen', 'fel_qr']));
    }
};
