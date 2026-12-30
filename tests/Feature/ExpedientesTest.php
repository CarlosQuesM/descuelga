<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Expediente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpedientesTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = User::factory()->create();
        $this->actingAs($this->usuario);
    }

    public function test_desde_cualquier_pantalla_se_puede_volver(): void
    {
        $expediente = Expediente::factory()->for(Cliente::factory()->create(['nombre' => 'Marta Rueda']))->create();
        $cliente = "/clientes/{$expediente->cliente_id}";

        foreach ([
            "/expedientes/{$expediente->id}" => [$cliente, 'Volver a Marta Rueda'],
            "/expedientes/{$expediente->id}/editar" => ["/expedientes/{$expediente->id}", 'Volver al expediente'],
            "{$cliente}/expedientes/nuevo" => [$cliente, 'Volver a Marta Rueda'],
            "{$cliente}/editar" => [$cliente, 'Volver a Marta Rueda'],
            $cliente => ['/clientes', 'Volver a clientes'],
            '/clientes/nuevo' => ['/clientes', 'Volver a clientes'],
        ] as $pantalla => [$destino, $texto]) {
            $this->get($pantalla)->assertOk()->assertSee('href="'.url($destino).'"', false)->assertSee($texto);
        }
    }

    public function test_se_abre_un_expediente_desde_la_ficha_del_cliente(): void
    {
        $cliente = Cliente::factory()->create(['nombre' => 'Marta Rueda']);

        $this->get("/clientes/{$cliente->id}/expedientes/nuevo")->assertOk()->assertSee('Marta Rueda');
        $this->followingRedirects()->post("/clientes/{$cliente->id}/expedientes", [
            'titulo' => 'Despido', 'jurisdiccion' => 'laboral', 'estado' => 'presentado',
            'punto' => 'La demanda está presentada.', 'notas_internas' => 'El testigo no ha confirmado.',
        ])->assertOk()->assertSee('Despido')->assertSee('La demanda está presentada.')->assertSee('El testigo no ha confirmado.');

        $expediente = Expediente::sole();
        $this->assertTrue($expediente->cliente->is($cliente));
        $this->assertTrue($expediente->responsable->is($this->usuario));
    }

    public function test_los_numeros_son_correlativos_y_empiezan_de_nuevo_cada_anio(): void
    {
        $cliente = Cliente::factory()->create();
        $abrir = fn () => $this->post("/clientes/{$cliente->id}/expedientes", ['titulo' => 'Asunto', 'jurisdiccion' => 'civil', 'estado' => 'preparacion']);

        $this->travelTo('2026-12-31 12:00');
        $abrir();
        $abrir();
        $this->travelTo('2027-01-02 12:00');
        $abrir();

        $this->assertSame(['2026/0001', '2026/0002', '2027/0001'], Expediente::orderBy('id')->pluck('numero')->all());
    }

    public function test_no_se_puede_elegir_el_numero_ni_el_cliente_desde_el_formulario(): void
    {
        $cliente = Cliente::factory()->create();
        $otro = Cliente::factory()->create();

        $this->post("/clientes/{$cliente->id}/expedientes", [
            'titulo' => 'Asunto', 'jurisdiccion' => 'civil', 'estado' => 'preparacion', 'numero' => 'MIO', 'cliente_id' => $otro->id,
        ]);

        $this->assertSame($cliente->id, Expediente::sole()->cliente_id);
        $this->assertStringStartsWith(now()->year.'/', Expediente::sole()->numero);
    }

    public function test_se_edita_un_expediente(): void
    {
        $expediente = Expediente::factory()->create();

        $this->get("/expedientes/{$expediente->id}/editar")->assertOk();
        $this->put("/expedientes/{$expediente->id}", ['titulo' => 'Otro título', 'jurisdiccion' => 'penal', 'estado' => 'cerrado'])
            ->assertRedirect("/expedientes/{$expediente->id}");

        $this->get("/expedientes/{$expediente->id}")->assertSee('Otro título')->assertSee('Penal');
    }

    public function test_los_errores_se_explican_en_espanol(): void
    {
        $cliente = Cliente::factory()->create();

        $this->post("/clientes/{$cliente->id}/expedientes", ['titulo' => str_repeat('a', 151), 'jurisdiccion' => 'magia'])
            ->assertSessionHasErrors([
                'titulo' => 'Revisa el asunto: no puede pasar de 150 caracteres.',
                'jurisdiccion' => 'Elige una opción para la jurisdicción.',
                'estado' => 'Falta el estado.',
            ]);
    }

    public function test_el_numero_de_un_expediente_no_se_confunde_con_un_telefono(): void
    {
        Expediente::factory()->for(Cliente::factory()->create(['telefono' => '600 000 066']))->create(['titulo' => 'Alquiler', 'numero' => '2026/0004']);
        Expediente::factory()->create(['titulo' => 'Despido', 'numero' => '2026/0006']);

        $this->get('/expedientes?q=2026/0006')->assertSee('Despido')->assertDontSee('Alquiler');
    }

    public function test_se_busca_por_cliente_numero_o_contrario_y_se_filtra_por_estado(): void
    {
        $marta = Cliente::factory()->create(['nombre' => 'Marta Rueda']);
        Expediente::factory()->for($marta)->create(['titulo' => 'Despido', 'numero' => '2026/0014', 'contrario' => 'Talleres Lomar', 'estado' => 'presentado']);
        Expediente::factory()->create(['titulo' => 'Obras mal hechas', 'numero' => '2026/0009', 'estado' => 'cerrado']);

        // "marta despido" mezcla un dato del cliente y otro del expediente.
        foreach (['q=marta', 'q=2026/0014', 'q=LOMAR', 'q=marta+despido', 'estado=presentado'] as $filtro) {
            $this->get("/expedientes?{$filtro}")->assertOk()->assertSee('Despido')->assertDontSee('Obras mal hechas');
        }

        $this->get('/expedientes?estado=inventado')->assertOk()->assertSee('Despido')->assertSee('Obras mal hechas');
    }

    public function test_el_inicio_ensena_los_ultimos_expedientes(): void
    {
        $this->get('/')->assertOk()->assertSee('¿Quién llama?')->assertSee('Todavía no hay expedientes.');

        Expediente::factory()->create(['titulo' => 'Despido']);

        $this->get('/')->assertOk()->assertSee('Despido');
    }
}
