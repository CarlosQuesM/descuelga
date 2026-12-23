<?php

namespace Database\Factories;

use App\Enums\EstadoExpediente;
use App\Enums\Jurisdiccion;
use App\Models\Cliente;
use App\Models\Expediente;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Expediente> */
class ExpedienteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cliente_id' => Cliente::factory(),
            'numero' => fake()->unique()->numerify('2020/####'),
            'titulo' => 'Reclamación de cantidad',
            'jurisdiccion' => Jurisdiccion::Civil,
            'estado' => EstadoExpediente::Preparacion,
        ];
    }
}
