<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('expediente_id')->nullable()->constrained('expedientes')->restrictOnDelete();
            $table->foreignId('subido_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nombre', 150);
            $table->string('categoria', 20);
            $table->string('tipo', 10);
            $table->unsignedInteger('tamano');
            $table->text('busqueda');
            $table->timestamps();
        });

        // El contenido va aparte: así las listas no cargan los archivos enteros.
        Schema::create('documento_contenidos', function (Blueprint $table) {
            $table->foreignId('documento_id')->primary()->constrained('documentos')->cascadeOnDelete();
            $table->binary('contenido');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documento_contenidos');
        Schema::dropIfExists('documentos');
    }
};
