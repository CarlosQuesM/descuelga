<?php

namespace Tests\Feature;

use App\Models\Anotacion;
use App\Models\Expediente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistorialTest extends TestCase
{
    use RefreshDatabase;

    public function test_una_nota_es_privada_si_no_se_dice_lo_contrario(): void
    {
        $usuario = User::factory()->create();
        $expediente = Expediente::factory()->create();

        $this->actingAs($usuario)
            ->post("/expedientes/{$expediente->id}/anotaciones", ['texto' => 'Llamar al testigo'])
            ->assertRedirect("/expedientes/{$expediente->id}?ver=historial");

        $nota = Anotacion::sole();
        $this->assertFalse($nota->para_cliente);
        $this->assertTrue($nota->autor->is($usuario));
    }
}
