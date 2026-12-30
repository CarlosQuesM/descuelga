<?php

namespace Tests\Feature;

use App\Asistente\ClienteEnTexto;
use App\Enums\CategoriaDocumento;
use App\Enums\EstadoExpediente;
use App\Enums\Jurisdiccion;
use App\Enums\TipoAnotacion;
use App\Enums\TipoArchivo;
use App\Enums\TipoPendiente;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\Pendiente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AsistenteTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $marta;

    private Expediente $despido;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 12:00');
        $this->actingAs(User::factory()->create());
        Http::preventStrayRequests();

        $this->marta = Cliente::factory()->create(['nombre' => 'Marta Rueda', 'nif' => '00000014Z', 'telefono' => '600 000 014']);
        Expediente::factory()->for($this->marta)->create(['titulo' => 'Devolución de la fianza', 'estado' => EstadoExpediente::Cerrado, 'punto' => 'Asunto cerrado.']);
        $this->despido = Expediente::factory()->for($this->marta)->create([
            'numero' => '2026/0005', 'titulo' => 'Despido', 'jurisdiccion' => Jurisdiccion::Laboral, 'estado' => EstadoExpediente::Presentado,
            'punto' => 'La demanda está presentada.', 'notas_internas' => "El testigo, Julián Soto, no ha confirmado.\n\nQueda por cobrar la segunda provisión de fondos.",
        ]);
    }

    private function escribir(string $mensaje, array $otros = []): TestResponse
    {
        return $this->post('/asistente', ['mensaje' => $mensaje, ...$otros], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
    }

    private function laIaElige(string $consulta, array $palabras = [], string $estado = 'todos'): void
    {
        config(['services.groq.key' => 'clave-de-prueba']);
        Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode(compact('consulta', 'estado', 'palabras'))]]]])]);
    }

    private function apuntar(TipoPendiente $tipo, string $texto, ?string $fecha = null, ?string $hora = null): void
    {
        $pendiente = new Pendiente(compact('tipo', 'texto', 'fecha', 'hora'));
        $pendiente->expediente()->associate($this->despido);
        $pendiente->save();
    }

    private function subirCitacion(): void
    {
        $documento = new Documento(['nombre' => 'Citación a juicio', 'categoria' => CategoriaDocumento::Notificacion]);
        $documento->tipo = TipoArchivo::Pdf;
        $documento->cliente()->associate($this->marta);
        $documento->expediente()->associate($this->despido);
        $documento->guardarConContenido('%PDF-1.4');
    }

    #[TestWith(['Marta Rueda'])]
    #[TestWith(['marta'])]
    #[TestWith(['Los expedientes de la señora Rueda'])]
    #[TestWith(['600000014'])]
    #[TestWith(['600 000 014'])]
    #[TestWith(['00000014-Z'])]
    #[TestWith(['mart'])]
    public function test_con_un_nombre_ensena_sus_expedientes_sin_usar_la_ia(string $escrito): void
    {
        $this->escribir($escrito)
            ->assertSee('Marta Rueda tiene 2 expedientes: 1 abierto y 1 cerrado.')
            ->assertSeeInOrder(['Despido', 'Abierto', 'Laboral 2026/0005. Presentado', 'Devolución de la fianza', 'Cerrado', 'Descolgar'])
            ->assertDontSee('<html', false);

        Http::assertNothingSent();
    }

    public function test_si_hay_varios_pregunta_cual_y_contesta_lo_que_se_habia_preguntado(): void
    {
        $otra = Cliente::factory()->create(['nombre' => 'Marta Gil']);
        Expediente::factory()->for($otra)->create(['punto' => 'Falta la firma.']);
        $this->laIaElige('contar');

        $this->escribir('¿Cómo va lo de Marta?')->assertSee('¿Cuál de ellos?')->assertSee('Marta Gil')->assertSee('Marta Rueda');
        Http::assertNothingSent();

        $this->escribir('', ['cliente' => $otra->id])->assertSee('Falta la firma.');
    }

    public function test_recuerda_de_que_cliente_se_habla(): void
    {
        $this->apuntar(TipoPendiente::Vista, 'Juicio por despido', '2027-02-18', '10:15');
        $this->laIaElige('fechas');

        $this->escribir('Marta Rueda');
        $this->escribir('¿Y para cuándo tiene el juicio?')->assertSeeInOrder(['Juicio por despido', 'jueves 18 feb. 2027 a las 10:15']);
    }

    public function test_si_falta_el_cliente_lo_pide_y_despues_contesta(): void
    {
        $this->laIaElige('contar');

        $this->escribir('¿Qué le digo?')->assertSee('¿De qué cliente?');
        $this->escribir('Rueda')->assertSee('La demanda está presentada.')->assertDontSee('1 abierto y 1 cerrado');
    }

    public function test_a_la_ia_solo_le_llega_la_pregunta_con_los_nombres_tapados(): void
    {
        $this->laIaElige('buscar', ['[NOMBRE_1]', 'testigo']);

        $this->escribir('¿Ha confirmado Soto que va al juicio de marta rueda? Su móvil es 611 222 333')
            ->assertSee('El testigo, Julián Soto, no ha confirmado.')->assertSee('Solo para ti');

        Http::assertSent(function (Request $peticion) {
            foreach (['Soto', 'marta', 'rueda', 'Marta', '611', 'demanda está presentada', 'Lomar'] as $dato) {
                $this->assertStringNotContainsString($dato, $peticion->body());
            }

            return str_contains($peticion['messages'][1]['content'], 'que va al juicio de [CLIENTE_1]?');
        });
    }

    public function test_busca_en_las_notas_con_las_palabras_que_propone_la_ia(): void
    {
        $this->laIaElige('buscar', ['cobrar', 'pagar', 'provisión']);

        $this->escribir('¿Me debe dinero Marta?')->assertSee('Queda por cobrar la segunda provisión de fondos.')->assertDontSee('Julián Soto');
    }

    public function test_si_no_hay_nada_escrito_lo_dice(): void
    {
        $this->laIaElige('buscar', ['perito']);

        $this->escribir('¿Ha venido el perito de Marta?')->assertSee('No hay nada escrito sobre eso en las fichas de Marta Rueda.');
    }

    public function test_no_da_opiniones(): void
    {
        $this->laIaElige('ninguna');

        $this->escribir('¿Va a ganar Marta?')->assertSee('Eso no te lo puedo decir.');
    }

    #[DataProvider('preguntasSinIa')]
    public function test_sin_ia_se_apana_con_las_palabras_clave(string $pregunta, string $respuesta): void
    {
        $this->apuntar(TipoPendiente::Vista, 'Juicio por despido', '2027-02-18');
        $this->apuntar(TipoPendiente::Pedir, 'Las nóminas');
        $this->apuntar(TipoPendiente::Plazo, 'Proponer prueba', '2027-01-20');
        config(['services.groq.key' => 'clave-de-prueba']);
        Http::fake(['api.groq.com/*' => Http::response(status: 429)]);

        $this->escribir($pregunta)->assertSee($respuesta);
    }

    public static function preguntasSinIa(): array
    {
        return [
            ['¿Cuándo es la vista de Marta?', 'Juicio por despido'],
            ['¿Qué papeles tiene que traer Marta?', 'Las nóminas'],
            ['¿Qué plazos tiene Marta?', 'Proponer prueba'],
            ['¿Cuál es el teléfono de Marta?', '600 000 014'],
            ['¿Cómo va lo de Marta?', 'La demanda está presentada.'],
            ['¿Marta tiene algo cerrado?', 'Marta Rueda tiene un expediente cerrado.'],
            ['¿Sabes algo de la provisión de Marta?', 'Queda por cobrar la segunda provisión'],
        ];
    }

    public function test_los_botones_contestan_sin_usar_la_ia(): void
    {
        $this->escribir('Marta');
        $this->escribir('', ['opcion' => '¿Qué puedo contarle?'])->assertSee('La demanda está presentada.');
        $this->escribir('', ['opcion' => '¿Cuándo es el juicio?'])->assertSee('No hay ningún juicio ni vista con fecha en las fichas de Marta Rueda.');
        Http::assertNothingSent();
    }

    public function test_avisa_si_hay_una_notificacion_sin_revisar(): void
    {
        $this->subirCitacion();

        $this->escribir('Marta')->assertSee('Citación a juicio está sin revisar. Puede que esto haya cambiado.');
        $this->escribir('', ['opcion' => '¿Qué hay sin revisar?'])->assertSee('Nadie ha revisado todavía:');
    }

    public function test_dice_lo_que_vence_pronto_en_todo_el_despacho(): void
    {
        $this->apuntar(TipoPendiente::Plazo, 'Contestar al recurso', '2026-12-30');
        $this->apuntar(TipoPendiente::Plazo, 'Muy lejos', '2027-03-01');

        $this->escribir('', ['opcion' => '¿Qué vence pronto?'])->assertSeeInOrder(['Contestar al recurso', 'miércoles 30 dic. 2026', 'Marta Rueda'])->assertDontSee('Muy lejos');
    }

    public function test_cuenta_los_expedientes_del_despacho(): void
    {
        $this->laIaElige('expedientes', estado: 'abiertos');

        $this->escribir('¿Cuántos expedientes abiertos tenemos?')->assertSee('Hay un expediente abierto.')->assertSee('Marta Rueda: Despido');
    }

    #[TestWith(['¿Cuántos expedientes abiertos tenemos?', []])]
    #[TestWith(['¿Cuántos despidos llevamos?', ['despido']])]
    #[TestWith(['¿Qué expedientes hay abiertos?', []])]
    public function test_si_no_sabe_si_es_de_un_cliente_o_de_todos_lo_pregunta(string $pregunta, array $palabras): void
    {
        $otro = Cliente::factory()->create(['nombre' => 'Andrés Palomo']);
        Expediente::factory()->for($otro)->create(['titulo' => 'Otro despido', 'estado' => EstadoExpediente::Preparacion]);
        $this->laIaElige('expedientes', $palabras, 'abiertos');

        foreach (['En total' => 'Hay 2 expedientes abiertos.', 'De Marta Rueda' => 'Marta Rueda tiene un expediente abierto.'] as $boton => $respuesta) {
            $this->delete('/asistente');
            $this->escribir('Marta');
            $this->escribir($pregunta)->assertSee('¿Solo de Marta Rueda o en total?')->assertSee('value="De Marta Rueda"', false)->assertSee('value="En total"', false);
            $this->escribir('', ['opcion' => $boton])->assertSee($respuesta);
        }

        // Una vez por pregunta: al pulsar el botón ya se sabe lo que se quería.
        Http::assertSentCount(2);
    }

    #[TestWith(['¿Cuántos expedientes abiertos hay en el despacho?', 'Hay 2 expedientes abiertos.'])]
    #[TestWith(['¿Cuántos expedientes abiertos tenemos en total?', 'Hay 2 expedientes abiertos.'])]
    #[TestWith(['¿Cuántos expedientes abiertos tiene en total?', 'Marta Rueda tiene un expediente abierto.'])]
    public function test_si_esta_claro_no_lo_pregunta(string $pregunta, string $respuesta): void
    {
        Expediente::factory()->for(Cliente::factory()->create(['nombre' => 'Andrés Palomo']))->create(['estado' => EstadoExpediente::Preparacion]);
        $this->laIaElige('expedientes', [], 'abiertos');

        $this->escribir('Marta');
        $this->escribir($pregunta)->assertSee($respuesta)->assertDontSee('o en total?');
    }

    /**
     * Lo vio Carlos: después de elegir a Marta, "¿y en total?" volvía a preguntar de quién.
     */
    #[TestWith(['¿y en total?'])]
    #[TestWith(['En total'])]
    #[TestWith(['¿Y cuántos hay en total?'])]
    #[TestWith(['y en todo el despacho'])]
    public function test_despues_de_contestar_de_uno_se_puede_pedir_el_total_y_al_reves(string $total): void
    {
        $otro = Cliente::factory()->create(['nombre' => 'Andrés Palomo']);
        Expediente::factory()->for($otro)->create(['estado' => EstadoExpediente::Preparacion]);
        Expediente::factory()->for($otro)->create(['estado' => EstadoExpediente::Cerrado]);
        $this->laIaElige('expedientes', [], 'abiertos');
        $this->escribir('Marta');
        $this->escribir('¿Cuántos expedientes abiertos tenemos?')->assertSee('o en total?');
        $this->escribir('', ['opcion' => 'De Marta Rueda'])->assertSee('Marta Rueda tiene un expediente abierto.');

        // Sigue hablando de los abiertos.
        $this->escribir($total)->assertSee('Hay 2 expedientes abiertos.');
        $this->escribir('¿y de Marta?')->assertSeeInOrder(['¿y de Marta?', 'Marta Rueda tiene un expediente abierto.']);
        $this->escribir('¿Y Andrés?')->assertSee('Andrés Palomo tiene un expediente abierto.');

        Http::assertSentCount(1);
    }

    #[TestWith(['Marta Rueda'])]
    #[TestWith(['Bar Tres Olmos, S. L.'])]
    public function test_el_boton_acierta_aunque_haya_otro_con_el_mismo_nombre(string $nombre): void
    {
        $this->laIaElige('expedientes', [], 'cerrados');
        Cliente::factory()->create(['nombre' => $nombre, 'telefono' => '600 000 099']);
        $cliente = Cliente::factory()->create(['nombre' => $nombre, 'telefono' => '600 000 098']);
        Expediente::factory()->for($cliente)->count(2)->sequence(['estado' => EstadoExpediente::Cerrado, 'titulo' => 'El bueno'], ['estado' => EstadoExpediente::Preparacion, 'titulo' => 'Otro'])->create();

        $this->escribir('', ['cliente' => $cliente->id]);
        $this->escribir('¿Cuántos expedientes cerrados tenemos?');
        $this->escribir('', ['opcion' => "De {$nombre}"])->assertSee("{$nombre} tiene un expediente cerrado.")->assertSee('El bueno');
    }

    public function test_el_total_tambien_sirve_si_no_hubo_duda(): void
    {
        Expediente::factory()->for(Cliente::factory()->create(['nombre' => 'Andrés Palomo']))->create(['estado' => EstadoExpediente::Preparacion]);
        $this->laIaElige('expedientes', [], 'abiertos');
        $this->escribir('Marta');
        $this->escribir('¿Cuántos expedientes abiertos tiene?')->assertSee('Marta Rueda tiene un expediente abierto.');

        $this->escribir('¿y en total?')->assertSee('Hay 2 expedientes abiertos.')->assertDontSee('o en total?');
        // Su nombre a secas vuelve a enseñarlo todo.
        $this->escribir('Marta')->assertSee('Marta Rueda tiene 2 expedientes: 1 abierto y 1 cerrado.');
    }

    public function test_si_no_contesta_a_la_duda_se_olvida(): void
    {
        $this->laIaElige('expedientes', [], 'abiertos');
        $this->escribir('Marta');
        $this->escribir('¿Cuántos expedientes abiertos tenemos?');

        $this->escribir('¿Qué puedo contarle?')->assertSee('La demanda está presentada.');
        $this->assertNull(session('charla.duda'));
    }

    public function test_lo_pendiente_de_un_expediente_no_crea_dudas(): void
    {
        $this->laIaElige('pendientes');
        $this->apuntar(TipoPendiente::Tarea, 'Llamar al testigo', '2027-01-08');
        $this->escribir('Marta');

        $this->escribir('¿Qué tenemos pendiente en el despido?')->assertSee('Llamar al testigo')->assertDontSee('o en total?');
    }

    public function test_encuentra_un_expediente_por_su_numero(): void
    {
        $this->escribir('2026/0005')->assertSee('La demanda está presentada.');
    }

    #[TestWith(['Sobre Despido'])]
    #[TestWith(['despido'])]
    #[TestWith(['Háblame del despido'])]
    #[TestWith(['¿En qué fase está el despido?'])]
    #[TestWith(['¿Qué puedo contarle del despido?'])]
    #[TestWith(['¿Cómo va lo de Talleres Lomar?'])]
    #[TestWith(['El laboral'])]
    #[TestWith(['Despido 2026/0005'])]
    public function test_si_se_nombra_un_expediente_habla_de_ese_sin_usar_la_ia(string $escrito): void
    {
        $this->despido->update(['contrario' => 'Talleres Lomar, S. L.']);
        $this->apuntar(TipoPendiente::Promesa, 'Llamarla con la fecha', '2026-12-29');
        $this->apuntar(TipoPendiente::Pedir, 'Las nóminas');
        $this->subirCitacion();
        $this->escribir('Marta');

        $this->escribir($escrito)
            ->assertSeeInOrder(['«Despido» está en la fase «Presentado», la 2 de 5.', 'Puedes contarle:', 'La demanda está presentada.', 'Lo próximo: Llamarla con la fecha', 'martes 29 dic. 2026', 'Falta por pedirle:', 'Las nóminas', 'Abrir el expediente', 'Citación a juicio está sin revisar'])
            ->assertDontSee('Asunto cerrado.')->assertDontSee('Julián Soto');

        Http::assertNothingSent();
    }

    public function test_el_expediente_se_puede_nombrar_junto_al_cliente(): void
    {
        $this->escribir('La fianza de Marta')->assertSee('«Devolución de la fianza» está en la fase «Cerrado», la 5 de 5.')->assertSee('Asunto cerrado.');
        Http::assertNothingSent();
    }

    public function test_despues_se_sigue_hablando_de_ese_expediente_hasta_que_se_pide_la_lista(): void
    {
        $fianza = Expediente::where('titulo', 'Devolución de la fianza')->first();
        $fianza->anotaciones()->create(['tipo' => TipoAnotacion::Nota, 'texto' => 'Devuelven la fianza.', 'fecha' => now(), 'para_cliente' => true]);
        $this->apuntar(TipoPendiente::Plazo, 'Proponer prueba', '2027-01-20');

        $this->escribir('Marta');
        $this->escribir('la fianza');
        $this->escribir('', ['opcion' => '¿Qué hay pendiente?'])->assertSee('No queda nada pendiente en «Devolución de la fianza».')->assertDontSee('Proponer prueba');
        $this->escribir('', ['opcion' => '¿Qué vence pronto?']);
        $this->escribir('', ['opcion' => '¿Qué es lo último?'])->assertSeeInOrder(['Lo último de «Devolución de la fianza»:', 'Devuelven la fianza.']);

        $this->escribir('', ['opcion' => '¿Qué expedientes tiene?'])->assertSee('Marta Rueda tiene 2 expedientes');
        $this->escribir('', ['opcion' => '¿Qué hay pendiente?'])->assertSee('Proponer prueba');
    }

    public function test_si_se_vuelve_a_nombrar_al_cliente_se_mira_todo_lo_suyo(): void
    {
        $this->apuntar(TipoPendiente::Plazo, 'Proponer prueba', '2027-01-20');
        $this->laIaElige('pendientes');

        $this->escribir('La fianza de Marta');
        $this->escribir('¿Y qué queda por hacer?')->assertSee('No queda nada pendiente en «Devolución de la fianza».');
        $this->escribir('¿Qué queda por hacer con Marta?')->assertSee('Proponer prueba');
    }

    public function test_al_cambiar_de_cliente_se_olvida_el_expediente(): void
    {
        $otro = Cliente::factory()->create(['nombre' => 'Andrés Palomo']);
        Expediente::factory()->for($otro)->create(['titulo' => 'Herencia', 'punto' => 'Falta inscribir la casa.']);
        $this->laIaElige('contar');

        $this->escribir('El despido de Marta');
        $this->escribir('¿Qué le digo hoy a Andrés Palomo?')->assertSee('Falta inscribir la casa.');
    }

    public function test_una_pregunta_concreta_se_contesta_solo_con_el_expediente_nombrado(): void
    {
        $this->apuntar(TipoPendiente::Plazo, 'Proponer prueba', '2027-01-20');
        $this->laIaElige('pendientes');

        $this->escribir('¿Qué queda por hacer en la fianza de Marta?')->assertSee('No queda nada pendiente en «Devolución de la fianza».')->assertDontSee('Proponer prueba');
    }

    public function test_si_dos_expedientes_se_llaman_igual_pregunta_cual(): void
    {
        Expediente::factory()->for($this->marta)->create(['numero' => '2026/0009', 'titulo' => 'Despido', 'punto' => 'Es el segundo.']);

        $this->escribir('Marta');
        $this->escribir('Sobre el despido')->assertSee('¿Cuál de ellos?')->assertSee('Despido 2026/0005')->assertSee('Despido 2026/0009');
        $this->escribir('', ['opcion' => 'Despido 2026/0009'])->assertSee('Es el segundo.')->assertDontSee('La demanda está presentada.');
        Http::assertNothingSent();
    }

    public function test_buscar_algo_suelto_mira_en_todos_los_expedientes_del_cliente(): void
    {
        $this->laIaElige('buscar', ['cobrar']);

        $this->escribir('La fianza de Marta');
        $this->escribir('¿Me debe dinero?')->assertSee('Queda por cobrar la segunda provisión de fondos.');
    }

    public function test_ensena_el_historial_y_marca_lo_que_es_solo_para_el_abogado(): void
    {
        $this->despido->anotaciones()->create(['tipo' => TipoAnotacion::Llamada, 'texto' => 'Está nerviosa.', 'fecha' => now(), 'para_cliente' => false]);

        $this->escribir('Marta');
        $this->escribir('', ['opcion' => '¿Qué es lo último?'])->assertSeeInOrder(['Lo último:', 'Está nerviosa.', 'Llamada del 28 dic. 2026', 'Solo para ti']);
    }

    #[TestWith(['¿Faltan tres días?', 0])]
    #[TestWith(['¿Qué plazo tiene Tres Olmos?', 1])]
    #[TestWith(['¿Y el bar Olmos?', 1])]
    #[TestWith(['Bar', 1])]
    #[TestWith(['Marte Ruedas', 0])]
    public function test_una_palabra_corriente_no_senala_a_un_cliente(string $texto, int $cuantos): void
    {
        Cliente::factory()->create(['nombre' => 'Bar Tres Olmos, S. L.']);

        $this->assertCount($cuantos, ClienteEnTexto::de($texto)->clientes);
    }

    public function test_un_nombre_desconocido_no_llega_a_la_ia(): void
    {
        config(['services.groq.key' => 'clave-de-prueba']);
        Http::fake();

        $this->escribir('Pepito Pérez')->assertSee('No encuentro a ningún cliente con ese nombre.');
        Http::assertNothingSent();
    }

    public function test_la_conversacion_sigue_al_volver_y_se_puede_empezar_de_nuevo(): void
    {
        $this->escribir('Marta');
        $this->get('/asistente')->assertOk()->assertSee('<html', false)->assertSee('1 abierto y 1 cerrado');

        $this->delete('/asistente')->assertRedirect('/asistente');
        $this->get('/asistente')->assertDontSee('1 abierto y 1 cerrado')->assertSee('Escribe el nombre de un cliente');
    }

    public function test_sin_javascript_tambien_funciona(): void
    {
        $this->post('/asistente', ['mensaje' => 'Marta'])->assertRedirect('/asistente#ultimo');
        $this->post('/asistente', ['mensaje' => ''])->assertRedirect('/asistente#ultimo');
        $this->assertCount(1, session('charla.mensajes'));
        $this->get('/asistente')->assertSee('id="ultimo"', false); // Vuelve a lo último, no al principio.
    }

    public function test_el_icono_sale_en_todas_las_pantallas_y_sin_entrar_no_se_puede_usar(): void
    {
        $this->get('/')->assertSee('Abrir el asistente');
        $this->get("/expedientes/{$this->despido->id}")->assertSee('Abrir el asistente');

        $this->post('/salir');
        $this->get('/entrar')->assertDontSee('Abrir el asistente');
        $this->post('/asistente', ['mensaje' => 'Marta'])->assertRedirect('/entrar');
        $this->post('/asistente', ['mensaje' => 'Marta'], ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => '*/*'])->assertUnauthorized();
    }

    #[TestWith(['¿Le queda algo por pagar a Marta?', 'pendientes'])]
    #[TestWith(['¿Marta ha pagado todo?', 'historial'])]
    public function test_si_la_ia_confunde_el_dinero_con_las_tareas_se_corrige(string $pregunta, string $consulta): void
    {
        $this->apuntar(TipoPendiente::Tarea, 'Confirmar si declara el testigo', '2027-01-08');
        $this->laIaElige($consulta);

        $this->escribir($pregunta)->assertSee('Queda por cobrar la segunda provisión de fondos.')->assertDontSee('Confirmar si declara el testigo');
    }

    public function test_el_plazo_para_pagar_sigue_siendo_un_plazo(): void
    {
        $this->apuntar(TipoPendiente::Plazo, 'Pagar la tasa', '2027-01-08');
        $this->laIaElige('pendientes');

        $this->escribir('¿Qué plazo tiene Marta para pagar la tasa?')->assertSee('Pagar la tasa')->assertDontSee('provisión de fondos');
    }

    #[TestWith(['600 000 000'])]
    #[TestWith(['600 000 0145'])]
    public function test_un_telefono_que_no_es_de_nadie_no_encuentra_a_nadie(string $telefono): void
    {
        $this->escribir($telefono)->assertSee('No encuentro a ningún cliente')->assertDontSee('Marta Rueda');
    }

    public function test_encuentra_a_un_cliente_por_su_telefono_con_prefijo(): void
    {
        $this->escribir('+34 600 000 014')->assertSee('Marta Rueda tiene');
    }
}
