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
        $this->travelTo('2026-12-24 10:00');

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

    public function test_el_formulario_solo_sale_abierto_si_hay_un_error(): void
    {
        $ficha = "/expedientes/{$this->expediente->id}";
        $this->get($ficha)->assertOk()->assertSee('Apuntar pendiente')->assertDontSee('<details open', false);

        $this->from($ficha)->followingRedirects()->post("{$ficha}/pendientes", ['tipo' => 'plazo'])
            ->assertOk()->assertSee('<details open', false)->assertSee('Falta la fecha.');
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
        $this->apuntar(['tipo' => 'plazo', 'pendiente' => 'Dentro de ocho', 'fecha' => '2027-01-01']);
        $this->apuntar(['tipo' => 'plazo', 'pendiente' => 'Dentro de siete', 'fecha' => '2026-12-31']);
        $this->apuntar(['tipo' => 'tarea', 'pendiente' => 'Lo de hoy', 'fecha' => '2026-12-24']);
        $this->apuntar(['tipo' => 'tarea', 'pendiente' => 'Lo atrasado', 'fecha' => '2026-12-24']);
        Pendiente::where('texto', 'Lo atrasado')->update(['fecha' => '2026-12-20']);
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

    public function test_lo_hecho_sale_de_las_listas_pero_no_se_borra(): void
    {
        $this->apuntar(['tipo' => 'tarea', 'pendiente' => 'Llamar al testigo', 'fecha' => today()->toDateString()]);
        $pendiente = Pendiente::sole();

        $this->from('/')->post("/pendientes/{$pendiente->id}/hecho")->assertRedirect('/');

        $this->assertNotNull($pendiente->fresh()->hecho_el);
        $this->get('/')->assertSee('No vence nada');
        $this->get("/expedientes/{$this->expediente->id}")
            ->assertSeeInOrder(['No hay nada con fecha', 'Ver lo que ya está hecho (1)', 'Llamar al testigo', 'Volver a poner']);
    }

    public function test_marcarlo_dos_veces_conserva_la_primera_fecha(): void
    {
        $this->apuntar(['tipo' => 'pedir', 'pendiente' => 'Copia del contrato']);
        $pendiente = Pendiente::sole();

        $this->travelTo('2026-12-24 10:00');
        $this->post("/pendientes/{$pendiente->id}/hecho");
        $this->travelTo('2026-12-26 10:00');
        $this->post("/pendientes/{$pendiente->id}/hecho");

        $this->assertSame('2026-12-24 10:00', $pendiente->fresh()->hecho_el->format('Y-m-d H:i'));
    }

    public function test_si_se_marca_por_error_se_puede_volver_a_poner(): void
    {
        $this->apuntar(['tipo' => 'plazo', 'pendiente' => 'Presentar el recurso', 'fecha' => today()->toDateString()]);
        $pendiente = Pendiente::sole();

        $this->post("/pendientes/{$pendiente->id}/hecho");
        $this->delete("/pendientes/{$pendiente->id}/hecho");

        $this->assertNull($pendiente->fresh()->hecho_el);
        $this->get('/')->assertSeeInOrder(['Vence pronto', 'Presentar el recurso', 'Últimos expedientes']);
    }

    public function test_sin_entrar_no_se_puede_marcar_nada(): void
    {
        $this->apuntar(['tipo' => 'pedir', 'pendiente' => 'Copia del contrato']);
        $pendiente = Pendiente::sole();
        auth()->logout();

        $this->post("/pendientes/{$pendiente->id}/hecho")->assertRedirect('/entrar');

        $this->assertNull($pendiente->fresh()->hecho_el);
    }

    /** @param array<string, mixed> $datos */
    private function apuntar(array $datos): TestResponse
    {
        return $this->post("/expedientes/{$this->expediente->id}/pendientes", $datos);
    }

    public function test_no_se_apunta_nada_para_un_dia_que_ya_ha_pasado(): void
    {
        $this->apuntar(['tipo' => 'plazo', 'pendiente' => 'Recurso', 'fecha' => '2020-01-01'])->assertSessionHasErrors(['fecha' => 'Revisa la fecha: ya ha pasado.']);
        $this->apuntar(['tipo' => 'plazo', 'pendiente' => 'Recurso', 'fecha' => '2026-12-24'])->assertSessionHasNoErrors();
    }

    public function test_un_pendiente_se_puede_corregir(): void
    {
        $this->apuntar(['tipo' => 'vista', 'pendiente' => 'Juicio', 'fecha' => '2027-02-18', 'hora' => '10:15']);
        $pendiente = Pendiente::sole();

        $this->get("/expedientes/{$this->expediente->id}")->assertSee("/pendientes/{$pendiente->id}/editar");
        $this->get("/pendientes/{$pendiente->id}/editar")->assertOk()->assertSee('value="2027-02-18"', false)->assertSee('value="10:15"', false);
        $this->put("/pendientes/{$pendiente->id}", ['tipo' => 'vista', 'pendiente' => 'Juicio por despido', 'fecha' => '2027-02-19', 'hora' => ''])
            ->assertRedirect("/expedientes/{$this->expediente->id}")->assertSessionHasNoErrors();

        $this->assertSame(['Juicio por despido', '2027-02-19', null], [$pendiente->fresh()->texto, $pendiente->fresh()->fecha->toDateString(), $pendiente->fresh()->hora]);
    }

    public function test_al_corregir_uno_atrasado_puede_conservar_su_fecha_pero_no_poner_otra_pasada(): void
    {
        $this->apuntar(['tipo' => 'tarea', 'pendiente' => 'Llamar al perito', 'fecha' => '2026-12-24']);
        $ruta = '/pendientes/'.Pendiente::sole()->id;
        $this->travelTo('2026-12-30 10:00');

        $this->put($ruta, ['tipo' => 'tarea', 'pendiente' => 'Escribir al perito', 'fecha' => '2026-12-24'])->assertSessionHasNoErrors();
        $this->put($ruta, ['tipo' => 'tarea', 'pendiente' => 'Escribir al perito', 'fecha' => '2026-12-26'])->assertSessionHasErrors('fecha');
    }

    public function test_un_pendiente_por_error_se_elimina_y_queda_en_el_historial(): void
    {
        $this->apuntar(['tipo' => 'plazo', 'pendiente' => 'Recurso', 'fecha' => '2027-01-08']);

        $this->delete('/pendientes/'.Pendiente::sole()->id)->assertRedirect("/expedientes/{$this->expediente->id}");

        $this->assertSame(0, Pendiente::count());
        $nota = $this->expediente->anotaciones()->sole();
        $this->assertSame('Pendiente eliminado: «Recurso», para el 8 ene. 2027', $nota->texto);
        $this->assertTrue($nota->autor->is($this->usuario));
    }

    public function test_sin_entrar_no_se_corrige_ni_se_elimina_nada(): void
    {
        $this->apuntar(['tipo' => 'pedir', 'pendiente' => 'Copia del contrato']);
        $ruta = '/pendientes/'.Pendiente::sole()->id;
        auth()->logout();

        $this->get("{$ruta}/editar")->assertRedirect('/entrar');
        $this->put($ruta, ['tipo' => 'pedir', 'pendiente' => 'Otra cosa'])->assertRedirect('/entrar');
        $this->delete($ruta)->assertRedirect('/entrar');

        $this->assertSame('Copia del contrato', Pendiente::sole()->texto);
    }
}
