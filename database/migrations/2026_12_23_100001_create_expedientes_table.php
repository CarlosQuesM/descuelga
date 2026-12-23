<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expedientes', function (Blueprint $table) {
            $table->id();
            // Un cliente con expedientes no se puede borrar.
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('numero', 12)->unique();
            $table->string('titulo', 150);
            $table->string('jurisdiccion', 20);
            $table->string('estado', 20)->index();
            $table->text('punto')->nullable();
            $table->string('organo', 150)->nullable();
            $table->string('autos', 50)->nullable();
            $table->string('contrario', 150)->nullable();
            $table->text('notas_internas')->nullable();
            $table->text('busqueda');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expedientes');
    }
};
