<?php

namespace Tests\Feature;

use App\Enums\EstadoExpediente;
use App\Enums\TipoAnotacion;
use App\Enums\TipoPendiente;
use App\Models\Anotacion;
use App\Models\Cliente;
use App\Models\Expediente;
use App\Models\Pendiente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class LlamadaTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $cliente;

    private Expediente $expediente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cliente = Cliente::factory()->create();
        $this->expediente = Expediente::factory()->for($this->cliente)->create([
            'titulo' => 'Despido', 'punto' => 'La demanda está presentada.', 'notas_internas' => 'El testigo no ha confirmado.',
        ]);
        $this->actingAs(User::factory()->create());
    }

    public function test_al_descolgar_se_ve_que_contarle_y_que_pedirle(): void
    {
        $this->expediente->pendientes()->create(['tipo' => TipoPendiente::Pedir, 'texto' => 'Copia del contrato']);
        $entregado = $this->expediente->pendientes()->create(['tipo' => TipoPendiente::Pedir, 'texto' => 'Nómina de mayo']);
        $entregado->hecho_el = now();
        $entregado->save();

        $this->get($this->ruta())
            ->assertOk()
            ->assertSeeInOrder(['Puedes contarle', 'La demanda está presentada.', 'Pídele', 'Copia del contrato', 'Solo para ti', 'El testigo no ha confirmado.'])
            ->assertDontSee('Nómina de mayo');
    }

    public function test_los_asuntos_cerrados_van_al_final(): void
    {
        Expediente::factory()->for($this->cliente)->create(['titulo' => 'Fianza', 'estado' => EstadoExpediente::Cerrado]);

        $this->get($this->ruta())->assertSeeInOrder(['Despido', 'Fianza']);
    }

    public function test_sin_expedientes_no_hay_llamada(): void
    {
        $nuevo = Cliente::factory()->create();

        $this->get("/clientes/{$nuevo->id}")->assertDontSee('Descolgar');
        $this->get("/clientes/{$nuevo->id}/llamada")->assertRedirect("/clientes/{$nuevo->id}");
    }

    public function test_al_colgar_se_guardan_la_nota_y_la_promesa(): void
    {
        $this->post($this->ruta(), [
            'expediente_id' => $this->expediente->id, 'texto' => 'Pregunta por el juicio.', 'duracion' => 185,
            'promesa' => 'Enviarle copia de la demanda', 'fecha' => '2026-12-28',
        ])->assertRedirect("/expedientes/{$this->expediente->id}");

        $nota = Anotacion::sole();
        $this->assertSame(TipoAnotacion::Llamada, $nota->tipo);
        $this->assertSame(185, $nota->duracion);
        $this->assertFalse($nota->fresh()->para_cliente);

        $promesa = Pendiente::sole();
        $this->assertSame(TipoPendiente::Promesa, $promesa->tipo);
        $this->assertSame('2026-12-28', $promesa->fecha->toDateString());

        $this->get("/expedientes/{$this->expediente->id}")->assertSee('Enviarle copia de la demanda');
        $this->get("/expedientes/{$this->expediente->id}?ver=historial")->assertSeeInOrder(['Pregunta por el juicio.', 'Duró 3 min.']);
    }

    public function test_sin_escribir_nada_tambien_queda_constancia(): void
    {
        $this->post($this->ruta(), ['expediente_id' => $this->expediente->id, 'texto' => '', 'promesa' => '', 'fecha' => '2026-12-28']);

        $this->assertSame('Llamada sin nota.', Anotacion::sole()->texto);
        $this->assertSame(0, Pendiente::count());
    }

    public function test_una_promesa_necesita_fecha(): void
    {
        $this->post($this->ruta(), ['expediente_id' => $this->expediente->id, 'promesa' => 'Llamarla', 'fecha' => ''])
            ->assertSessionHasErrors(['fecha' => 'Falta la fecha.']);

        $this->assertSame(0, Anotacion::count());
    }

    public function test_si_falla_la_promesa_tampoco_se_guarda_la_nota(): void
    {
        Pendiente::creating(fn () => throw new RuntimeException('Fallo de prueba'));

        $this->post($this->ruta(), ['expediente_id' => $this->expediente->id, 'texto' => 'Nota', 'promesa' => 'Llamarla', 'fecha' => '2026-12-28'])
            ->assertServerError();

        $this->assertSame(0, Anotacion::count());
    }

    public function test_no_se_puede_guardar_en_el_asunto_de_otro_cliente(): void
    {
        $ajeno = Expediente::factory()->create();

        $this->post($this->ruta(), ['expediente_id' => $ajeno->id, 'texto' => 'Nota'])->assertSessionHasErrors('expediente_id');

        $this->assertSame(0, Anotacion::count());
    }

    private function ruta(): string
    {
        return "/clientes/{$this->cliente->id}/llamada";
    }
}
