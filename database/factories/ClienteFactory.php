<?php

namespace Database\Factories;

use App\Enums\TipoCliente;
use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cliente> */
class ClienteFactory extends Factory
{
    public function definition(): array
    {
        // Datos fijos: con nombres o correos al azar, una búsqueda podría coincidir por casualidad y la prueba fallaría a ratos.
        return [
            'tipo' => TipoCliente::Persona,
            'nombre' => 'Cliente de prueba',
            'telefono' => '600 000 000',
        ];
    }
}
