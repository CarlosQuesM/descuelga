<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Crea el usuario de prueba, o lo actualiza si ya existe, y los datos ficticios. Se puede repetir sin duplicar nada.
     */
    public function run(): void
    {
        if (blank(config('demo.email')) || blank(config('demo.password'))) {
            throw new RuntimeException('Faltan DEMO_EMAIL o DEMO_PASSWORD en el archivo .env.');
        }

        User::updateOrCreate(
            ['email' => Str::lower(config('demo.email'))],
            ['name' => config('demo.nombre'), 'password' => config('demo.password')],
        );

        $this->call(ClientesDePruebaSeeder::class);
    }
}
