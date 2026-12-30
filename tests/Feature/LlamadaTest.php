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
use PHPUnit\Framework\Attributes\TestWith;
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
        $this->travelTo('2026-12-24 10:00');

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

    public function test_al_descolgar_se_ve_el_juicio_la_ultima_llamada_y_lo_prometido(): void
    {
        $this->expediente->pendientes()->createMany([
            ['tipo' => TipoPendiente::Vista, 'texto' => 'Conciliación', 'fecha' => '2026-11-10', 'hora' => '13:00'],
            ['tipo' => TipoPendiente::Vista, 'texto' => 'Juicio', 'fecha' => '2027-02-18', 'hora' => '10:15'],
            ['tipo' => TipoPendiente::Promesa, 'texto' => 'Enviarle la demanda', 'fecha' => '2026-12-28'],
            ['tipo' => TipoPendiente::Tarea, 'texto' => 'Hablar con el perito', 'fecha' => '2026-12-28'],
        ]);
        $cumplida = $this->expediente->pendientes()->create(['tipo' => TipoPendiente::Promesa, 'texto' => 'Llamarla el lunes', 'fecha' => '2026-12-21']);
        $cumplida->hecho_el = now();
        $cumplida->save();
        $this->expediente->anotaciones()->createMany([
            ['tipo' => TipoAnotacion::Llamada, 'texto' => 'Pregunta por la conciliación.', 'fecha' => '2026-11-02 10:00'],
            ['tipo' => TipoAnotacion::Llamada, 'texto' => 'Pregunta si hay fecha.', 'fecha' => '2026-12-10 17:20'],
            ['tipo' => TipoAnotacion::Nota, 'texto' => 'Nota posterior', 'fecha' => '2026-12-12 10:00'],
        ]);

        $this->get($this->ruta())
            ->assertSeeInOrder(['Puedes contarle', 'jueves 18 de febrero de 2027', 'a las 10:15', 'Le prometiste', 'Enviarle la demanda', 'lunes 28 dic. 2026', 'Solo para ti', 'Última llamada', '10 dic. 2026', 'Pregunta si hay fecha.'])
            ->assertDontSee('noviembre')->assertDontSee('Hablar con el perito')->assertDontSee('Llamarla el lunes')
            ->assertDontSee('Pregunta por la conciliación.')->assertDontSee('Nota posterior');
    }

    #[TestWith(['abc'])]
    #[TestWith(['9999999999999999999999999999'])]
    #[TestWith(["'; DROP TABLE clientes; --"])]
    #[TestWith(['1.5'])]
    public function test_un_expediente_que_no_es_un_numero_se_rechaza_sin_error(string $expediente): void
    {
        $this->post($this->ruta(), ['expediente_id' => $expediente, 'texto' => 'Hola'])->assertSessionHasErrors('expediente_id');
        $this->post($this->ruta(), ['expediente_id' => [$expediente], 'texto' => 'Hola'])->assertSessionHasErrors('expediente_id');
    }

    public function test_si_no_hay_llamadas_ni_promesas_no_salen_apartados_vacios(): void
    {
        $this->get($this->ruta())->assertDontSee('Última llamada')->assertDontSee('Le prometiste')->assertDontSee('Juicio o vista');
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
