<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * De qué documento sale un pendiente y con qué frase. Los que se apuntan a mano no llevan nada de esto.
     */
    public function up(): void
    {
        Schema::table('pendientes', function (Blueprint $table) {
            // Si se borra el documento, el pendiente se queda: un plazo no puede desaparecer con un archivo.
            $table->foreignId('documento_id')->nullable()->constrained('documentos')->nullOnDelete();
            $table->text('cita')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pendientes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('documento_id');
            $table->dropColumn('cita');
        });
    }
};
