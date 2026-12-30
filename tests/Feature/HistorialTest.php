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

    public function test_cambiar_la_fase_desde_el_formulario_queda_en_el_historial(): void
    {
        $usuario = User::factory()->create();
        $expediente = Expediente::factory()->create(['estado' => 'preparacion']);
        $datos = ['titulo' => 'Despido', 'jurisdiccion' => 'laboral'];

        // Editar otra cosa no apunta nada.
        $this->actingAs($usuario)->put("/expedientes/{$expediente->id}", [...$datos, 'estado' => 'preparacion']);
        $this->assertSame(0, Anotacion::count());

        $this->put("/expedientes/{$expediente->id}", [...$datos, 'estado' => 'presentado']);

        $apunte = Anotacion::sole();
        $this->assertSame('Cambio de fase: de «En preparación» a «Presentado».', $apunte->texto);
        $this->assertFalse($apunte->para_cliente);
        $this->assertTrue($apunte->autor->is($usuario));
    }
}
