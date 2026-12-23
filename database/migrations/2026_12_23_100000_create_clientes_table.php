<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20);
            $table->string('nombre', 150);
            $table->string('nif', 20)->nullable()->unique();
            $table->string('telefono', 30)->nullable();
            $table->string('correo', 150)->nullable();
            $table->string('direccion', 200)->nullable();
            $table->text('notas')->nullable();
            // Copia de los datos sin tildes ni mayúsculas, para buscar.
            $table->text('busqueda');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
