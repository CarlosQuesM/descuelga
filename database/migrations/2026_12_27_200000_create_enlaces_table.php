<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El enlace con el que un cliente ve el resumen de su asunto. Uno por expediente.
     */
    public function up(): void
    {
        Schema::create('enlaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expediente_id')->unique()->constrained('expedientes')->cascadeOnDelete();
            $table->string('clave', 40)->unique();
            $table->dateTime('caduca_el');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enlaces');
    }
};
