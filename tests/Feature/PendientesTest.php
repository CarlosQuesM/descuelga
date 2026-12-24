<?php

namespace Tests\Feature;

use App\Models\Expediente;
use App\Models\Pendiente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PendientesTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    private Expediente $expediente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = User::factory()->create();
        $this->expediente = Expediente::factory()->create();
        $this->actingAs($this->usuario);
    }

    public function test_se_apunta_una_promesa_y_sale_en_la_ficha(): void
    {
        $this->apuntar(['tipo' => 'promesa', 'pendiente' => 'Llamarla', 'fecha' => '2026-12-28'])
            ->assertRedirect("/expedientes/{$this->expediente->id}")
            ->assertSessionHasNoErrors();

        $this->get("/expedientes/{$this->expediente->id}")
            ->assertSeeInOrder(['Vence pronto', 'Llamarla', 'lunes 28 dic. 2026', 'Falta por pedir']);
    }

    public function test_una_vista_ensena_su_hora(): void
    {
        $this->apuntar(['tipo' => 'vista', 'pendiente' => 'Juicio', 'fecha' => '2027-02-18', 'hora' => '10:15']);

        $this->get("/expedientes/{$this->expediente->id}")->assertSee('a las 10:15');
    }

    public function test_solo_lo_que_hay_que_pedir_puede_ir_sin_fecha(): void
    {
        $this->apuntar(['tipo' => 'pedir', 'pendiente' => 'Copia del contrato'])->assertSessionHasNoErrors();

        foreach (['plazo', 'vista', 'tarea', 'promesa'] as $tipo) {
            $this->apuntar(['tipo' => $tipo, 'pendiente' => 'Algo'])
                ->assertSessionHasErrors(['fecha' => 'Falta la fecha.']);
        }

        $this->assertSame(1, Pendiente::count());
    }

    public function test_no_se_puede_elegir_el_expediente_el_autor_ni_darlo_por_hecho(): void
    {
        $otro = Expediente::factory()->create();

        $this->apuntar([
            'tipo' => 'pedir', 'pendiente' => 'Copia del contrato',
            'expediente_id' => $otro->id, 'autor_id' => null, 'hecho_el' => '2026-01-01',
        ]);

        $pendiente = Pendiente::sole();
        $this->assertSame($this->expediente->id, $pendiente->expediente_id);
        $this->assertSame($this->usuario->id, $pendiente->autor_id);
        $this->assertNull($pendiente->hecho_el);
    }

    public function test_los_errores_se_explican_en_espanol(): void
    {
        $this->apuntar(['tipo' => 'regalo', 'pendiente' => '', 'fecha' => '2026-02-31', 'hora' => '25:00'])
            ->assertSessionHasErrors([
                'tipo' => 'Elige una opción para el tipo de pendiente.',
                'pendiente' => 'Falta lo que hay que hacer.',
                'fecha' => 'Revisa la fecha: no es válida.',
                'hora' => 'Revisa la hora: no es válida.',
            ]);

        $this->assertSame(0, Pendiente::count());
    }

    public function test_el_inicio_avisa_de_lo_atrasado_y_de_los_proximos_siete_dias(): void
    {
        $this->travelTo('2026-12-24 10:00');
        $this->apuntar(['tipo' => 'plazo', 'pendiente' => 'Dentro de ocho', 'fecha' => '2027-01-01']);
        $this->apuntar(['tipo' => 'plazo', 'pendiente' => 'Dentro de siete', 'fecha' => '2026-12-31']);
        $this->apuntar(['tipo' => 'tarea', 'pendiente' => 'Lo de hoy', 'fecha' => '2026-12-24']);
        $this->apuntar(['tipo' => 'tarea', 'pendiente' => 'Lo atrasado', 'fecha' => '2026-12-20']);
        $this->apuntar(['tipo' => 'tarea', 'pendiente' => 'Lo terminado', 'fecha' => '2026-12-24']);
        Pendiente::where('texto', 'Lo terminado')->update(['hecho_el' => now()]);

        $this->get('/')
            ->assertSeeInOrder([
                'Vence pronto',
                'Lo atrasado', $this->expediente->cliente->nombre, 'Se ha pasado la fecha',
                'Lo de hoy', 'Es hoy',
                'Dentro de siete',
            ])
            ->assertDontSee('Dentro de ocho')
            ->assertDontSee('Lo terminado');
    }

    /** @param array<string, mixed> $datos */
    private function apuntar(array $datos): TestResponse
    {
        return $this->post("/expedientes/{$this->expediente->id}/pendientes", $datos);
    }
}
