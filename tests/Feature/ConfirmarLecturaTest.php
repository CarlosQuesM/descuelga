<?php

namespace Tests\Feature;

use App\Enums\EstadoExpediente;
use App\Enums\TipoArchivo;
use App\Enums\TipoPendiente;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\Pendiente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ConfirmarLecturaTest extends TestCase
{
    use RefreshDatabase;

    private Expediente $expediente;

    private Documento $documento;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-27 12:00');
        $this->actingAs($this->usuario = User::factory()->create());
        $this->expediente = Expediente::factory()->for(Cliente::factory()->create(['nombre' => 'Marta Rueda']))->create(['punto' => 'Falta la fecha del juicio.']);

        $this->documento = new Documento(['nombre' => 'Citación a juicio', 'categoria' => 'notificacion']);
        $this->documento->tipo = TipoArchivo::Pdf;
        $this->documento->cliente()->associate($this->expediente->cliente);
        $this->documento->expediente()->associate($this->expediente);
        $this->documento->guardarConContenido('%PDF-1.4');

        $this->withSession(['lecturas' => [$this->documento->id => [
            'conIa' => true,
            'resumen' => 'El tribunal la cita a juicio.',
            'fechas' => [
                ['tipo' => 'vista', 'texto' => 'Juicio por despido', 'fecha' => '2027-02-18', 'hora' => '10:15', 'cita' => 'El juicio será el 18 de febrero de 2027 a las 10:15.', 'antes' => false],
                ['tipo' => 'plazo', 'texto' => 'Pedir testigos', 'fecha' => '2027-02-05', 'hora' => null, 'cita' => 'Antes del 5 de febrero de 2027.', 'antes' => true],
            ],
            'contar' => 'Tiene un juicio el 18 de febrero.',
            'pedir' => [['texto' => 'DNI original', 'cita' => 'Debe acudir con su DNI original.']],
            'avisos' => [],
            'enviado' => null,
        ]]]);
    }

    private function confirmar(array $datos = [])
    {
        return $this->post("/archivos/{$this->documento->id}/lectura/confirmar", $datos);
    }

    private function todo(): array
    {
        return [
            'fechas' => [
                ['guardar' => '1', 'texto' => 'Juicio por despido', 'fecha' => '2027-02-18', 'hora' => '10:15'],
                ['guardar' => '1', 'texto' => 'Pedir testigos', 'fecha' => '2027-02-04', 'hora' => ''],
            ],
            'pedir' => [['guardar' => '1', 'texto' => 'DNI original']],
            'cambiar_punto' => '1',
            'contar' => 'Tiene un juicio el 18 de febrero.',
        ];
    }

    public function test_guarda_lo_confirmado_con_su_frase_y_su_documento(): void
    {
        $this->confirmar($this->todo())->assertRedirect("/expedientes/{$this->expediente->id}")->assertSessionHasNoErrors();

        [$juicio, $testigos, $dni] = Pendiente::orderBy('id')->get()->all();
        $this->assertSame(TipoPendiente::Vista, $juicio->tipo);
        $this->assertSame('2027-02-18', $juicio->fecha->toDateString());
        $this->assertSame('10:15', substr($juicio->hora, 0, 5));
        $this->assertSame('El juicio será el 18 de febrero de 2027 a las 10:15.', $juicio->cita);
        $this->assertSame($this->documento->id, $juicio->documento_id);
        $this->assertSame($this->usuario->id, $juicio->autor_id);
        $this->assertSame($this->expediente->id, $juicio->expediente_id);

        $this->assertSame([TipoPendiente::Plazo, '2027-02-04'], [$testigos->tipo, $testigos->fecha->toDateString()]);
        $this->assertSame([TipoPendiente::Pedir, null], [$dni->tipo, $dni->fecha]);
        $this->assertSame('Tiene un juicio el 18 de febrero.', $this->expediente->fresh()->punto);
    }

    public function test_sale_en_la_ficha_y_en_la_llamada(): void
    {
        $this->confirmar($this->todo());

        $this->get("/expedientes/{$this->expediente->id}")->assertOk()
            ->assertSeeInOrder(['Tiene un juicio el 18 de febrero.', 'Pedir testigos', 'Juicio por despido', 'El juicio será el 18 de febrero de 2027 a las 10:15.', 'DNI original']);
        $this->get("/clientes/{$this->expediente->cliente_id}/llamada")->assertOk()
            ->assertSeeInOrder(['Puedes contarle', 'Tiene un juicio el 18 de febrero.', 'Pídele', 'DNI original']);

        $this->travelTo('2027-02-12 09:00');
        $this->get('/')->assertOk()->assertSee('Juicio por despido')->assertSee('Pedir testigos');
    }

    public function test_puede_pasar_el_expediente_a_con_fecha_de_juicio(): void
    {
        $solo = fn (int $i) => ['fechas' => [$i => $this->todo()['fechas'][$i]], 'cambiar_estado' => '1'];
        $lectura = session('lecturas');

        // Un plazo no es una fecha de juicio.
        $this->confirmar($solo(1));
        $this->assertSame(EstadoExpediente::Preparacion, $this->expediente->fresh()->estado);

        $this->withSession(['lecturas' => $lectura])->confirmar($solo(0));
        $this->assertSame(EstadoExpediente::Senalado, $this->expediente->fresh()->estado);
        $this->assertSame('Cambio de fase: de «En preparación» a «Con fecha de juicio».', $this->expediente->anotaciones()->sole()->texto);

        // Y nunca hacia atrás.
        $this->expediente->update(['estado' => EstadoExpediente::Resuelto]);
        $this->withSession(['lecturas' => $lectura])->confirmar($solo(0));
        $this->assertSame(EstadoExpediente::Resuelto, $this->expediente->fresh()->estado);
    }

    public function test_solo_guarda_lo_que_se_marca(): void
    {
        $datos = $this->todo();
        unset($datos['fechas'][1]['guardar'], $datos['pedir'][0]['guardar'], $datos['cambiar_punto']);
        $datos['fechas'][1]['fecha'] = ''; // Lo que no se marca no se revisa.

        $this->confirmar($datos)->assertSessionHasNoErrors();

        $this->assertSame('Juicio por despido', Pendiente::sole()->texto);
        $this->assertSame('Falta la fecha del juicio.', $this->expediente->fresh()->punto);
    }

    public function test_el_abogado_puede_corregir(): void
    {
        $this->confirmar(['fechas' => [['guardar' => '1', 'texto' => 'Juicio de Marta', 'fecha' => '2027-02-19', 'hora' => '09:00']]]);

        $pendiente = Pendiente::sole();
        $this->assertSame(['Juicio de Marta', '2027-02-19', '09:00'], [$pendiente->texto, $pendiente->fecha->toDateString(), substr($pendiente->hora, 0, 5)]);
    }

    public function test_la_frase_y_el_tipo_no_se_pueden_falsear(): void
    {
        $this->confirmar(['fechas' => [['guardar' => '1', 'texto' => 'Juicio', 'fecha' => '2027-02-18', 'hora' => '', 'tipo' => 'promesa', 'cita' => 'Inventada', 'documento_id' => 99]]]);

        $pendiente = Pendiente::sole();
        $this->assertSame([TipoPendiente::Vista, 'El juicio será el 18 de febrero de 2027 a las 10:15.', $this->documento->id], [$pendiente->tipo, $pendiente->cita, $pendiente->documento_id]);

        // Un dato que la lectura no propuso no entra.
        $this->withSession(['lecturas' => [$this->documento->id => ['conIa' => true]]]);
        $this->confirmar(['fechas' => [7 => ['guardar' => '1', 'texto' => 'Colado', 'fecha' => '2027-01-01']]])->assertSessionHasErrors();
        $this->assertSame(1, Pendiente::count());
    }

    public function test_sin_marcar_nada_o_con_datos_malos_lo_explica(): void
    {
        $this->confirmar(['cambiar_punto' => null])->assertSessionHasErrors(['nada' => 'Marca al menos una cosa para guardar.']);
        $this->confirmar(['fechas' => [['guardar' => '1', 'texto' => '', 'fecha' => '']]])
            ->assertSessionHasErrors(['fechas.0.texto' => 'Falta lo que hay que hacer.', 'fechas.0.fecha' => 'Falta la fecha.']);

        $this->assertSame(0, Pendiente::count());
    }

    public function test_el_error_sale_en_la_pantalla_sin_perder_lo_escrito(): void
    {
        $this->from("/archivos/{$this->documento->id}/lectura")->followingRedirects()
            ->post("/archivos/{$this->documento->id}/lectura/confirmar", ['fechas' => [['guardar' => '1', 'texto' => 'Juicio de Marta', 'fecha' => '']]])
            ->assertOk()->assertSee('Falta la fecha.')->assertSee('value="Juicio de Marta"', false);
    }

    public function test_si_algo_falla_no_se_guarda_a_medias(): void
    {
        Pendiente::creating(fn (Pendiente $pendiente) => $pendiente->texto === 'DNI original' ? throw new RuntimeException('Fallo de prueba') : null);

        $this->confirmar($this->todo())->assertServerError();

        $this->assertSame(0, Pendiente::count());
        $this->assertSame('Falta la fecha del juicio.', $this->expediente->fresh()->punto);
    }

    public function test_propone_el_dia_anterior_cuando_dice_antes_de(): void
    {
        $this->get("/archivos/{$this->documento->id}/lectura")->assertOk()
            ->assertSee('value="2027-02-04"', false)->assertDontSee('value="2027-02-05"', false)
            ->assertSee('value="2027-02-18"', false);
    }

    public function test_avisa_de_lo_que_ya_esta_apuntado(): void
    {
        $lectura = session('lecturas');
        $this->confirmar(['fechas' => [['guardar' => '1', 'texto' => 'Juicio', 'fecha' => '2027-02-18', 'hora' => '10:15']]]);
        $this->withSession(['lecturas' => $lectura]);

        $pagina = $this->get("/archivos/{$this->documento->id}/lectura")->assertOk()->assertSee('Ya está apuntado');
        $this->assertSame(1, substr_count($pagina->getContent(), 'Ya está apuntado'));
    }

    public function test_una_vez_guardada_no_se_puede_confirmar_otra_vez(): void
    {
        $this->confirmar($this->todo());
        $this->confirmar($this->todo())->assertRedirect("/expedientes/{$this->expediente->id}");

        $this->assertSame(3, Pendiente::count());
    }

    public function test_al_borrar_el_documento_el_pendiente_sigue(): void
    {
        $this->confirmar($this->todo());
        $this->delete("/archivos/{$this->documento->id}");

        $this->assertSame(3, Pendiente::count());
        $this->assertNull(Pendiente::first()->documento_id);
        $this->get("/expedientes/{$this->expediente->id}")->assertOk()->assertSee('El juicio será el 18 de febrero');
    }

    public function test_sin_entrar_no_se_confirma_nada(): void
    {
        $this->post('/salir');
        $this->confirmar($this->todo())->assertRedirect('/entrar');

        $this->assertSame(0, Pendiente::count());
    }
}
