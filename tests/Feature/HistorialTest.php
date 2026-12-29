<?php

namespace Tests\Feature;

use App\Models\Anotacion;
use App\Models\Expediente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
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

    public function test_una_nota_se_puede_marcar_para_contarsela_al_cliente(): void
    {
        $expediente = Expediente::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post("/expedientes/{$expediente->id}/anotaciones", ['texto' => 'El juzgado admite la demanda', 'para_cliente' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Anotacion::sole()->para_cliente);
        $this->get("/expedientes/{$expediente->id}?ver=historial")
            ->assertSeeInOrder(['El juzgado admite la demanda', 'Se le puede contar'])
            ->assertDontSee('Solo para ti');
    }

    #[TestWith([''])]
    #[TestWith(['   '])]
    public function test_una_nota_vacia_no_se_guarda(string $texto): void
    {
        $expediente = Expediente::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post("/expedientes/{$expediente->id}/anotaciones", ['texto' => $texto])
            ->assertSessionHasErrors('texto');

        $this->assertSame(0, Anotacion::count());
    }
}
