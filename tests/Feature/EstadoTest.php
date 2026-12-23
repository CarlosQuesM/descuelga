<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class EstadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_responde_sin_abrir_sesion(): void
    {
        $this->get('/estado')
            ->assertOk()
            ->assertJson(['base_de_datos' => true])
            ->assertJsonStructure(['base_de_datos', 'ms_base_de_datos'])
            ->assertCookieMissing(config('session.cookie'));
    }

    public function test_si_falla_la_base_de_datos_avisa_sin_dar_detalles(): void
    {
        DB::shouldReceive('select')->andThrow(new RuntimeException('host secreto'));

        $this->get('/estado')
            ->assertStatus(503)
            ->assertJson(['base_de_datos' => false])
            ->assertDontSee('host secreto');
    }
}
