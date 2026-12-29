<?php

namespace Tests\Feature;

use App\Enums\TipoArchivo;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\Pendiente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PreguntasTest extends TestCase
{
    use RefreshDatabase;

    private const CITA = 'se celebrará el día 18 de febrero de 2027 a las 10:15 horas';

    private const FRASE = '«Se cita a las partes al acto del juicio, que se celebrará el día 18 de febrero de 2027 a las 10:15 horas en la sala 2 de este tribunal.»';

    private Documento $documento;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-27 12:00');
        config(['services.groq.key' => 'clave-de-prueba']);
        $this->actingAs(User::factory()->create());

        $expediente = Expediente::factory()
            ->for(Cliente::factory()->create(['nombre' => 'Marta Rueda', 'telefono' => '600 000 014']))
            ->create(['contrario' => 'Talleres Lomar, S. L.']);

        $this->documento = new Documento(['nombre' => 'Citación a juicio', 'categoria' => 'notificacion']);
        $this->documento->tipo = TipoArchivo::Pdf;
        $this->documento->cliente()->associate($expediente->cliente);
        $this->documento->expediente()->associate($expediente);
        $this->documento->guardarConContenido(file_get_contents(database_path('seeders/documentos/citacion-juicio.pdf')));
    }

    private function preguntar(?string $respuesta, array $citas = [self::CITA], string $pregunta = '¿Cuándo es el juicio?'): TestResponse
    {
        Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode(compact('respuesta', 'citas'))]]]])]);

        return $this->post("/archivos/{$this->documento->id}/preguntas", ['pregunta' => $pregunta], ['X-Requested-With' => 'XMLHttpRequest']);
    }

    public function test_responde_con_la_frase_entera_del_documento_y_no_guarda_nada(): void
    {
        $this->preguntar('[CLIENTE_1] tiene el juicio el 18 de febrero de 2027 a las 10:15.')->assertOk()
            ->assertSeeInOrder(['¿Cuándo es el juicio?', 'Marta Rueda tiene el juicio el 18 de febrero de 2027 a las 10:15.', self::FRASE])
            ->assertDontSee('<html', false)->assertDontSee('Página'); // Solo tiene una.

        $this->assertSame(0, Pendiente::count());
        $this->assertTrue($this->documento->fresh()->estaSinRevisar());
    }

    public function test_si_el_documento_no_lo_dice_no_se_inventa_nada(): void
    {
        $this->preguntar(null, [])->assertSee('No lo he encontrado en el documento.')->assertDontSee('blockquote', false);
    }

    public function test_sin_una_frase_que_lo_demuestre_la_respuesta_se_descarta(): void
    {
        $this->preguntar('Puede recurrir en el plazo de cinco días.', ['Contra esta resolución cabe recurso de reposición en cinco días'])
            ->assertSee('Respuesta descartada')->assertDontSee('Puede recurrir');
    }

    #[DataProvider('respuestasConDatosInventados')]
    public function test_si_un_dato_no_esta_en_el_documento_solo_se_ensena_la_frase(string $respuesta): void
    {
        $this->preguntar($respuesta)->assertDontSee($respuesta)->assertSeeInOrder(['Esto es lo que pone en el documento:', self::FRASE]);
    }

    public static function respuestasConDatosInventados(): array
    {
        return [
            'otra fecha' => ['El juicio es el 19 de febrero de 2027.'],
            'otra hora' => ['El juicio es el 18 de febrero de 2027 a las 11:15.'],
            'un cálculo' => ['Faltan 53 días para el juicio.'],
            'un importe' => ['Si no va, la multa es de 1.250,00 euros.'],
        ];
    }

    /**
     * El contrato de ejemplo tiene cuatro páginas. Respuestas buenas, escritas como las escribiría la IA.
     */
    #[DataProvider('preguntasAlContrato')]
    public function test_una_respuesta_buena_no_se_descarta(string $respuesta, string $cita, int $pagina): void
    {
        $this->documento->expediente->cliente->update(['nombre' => 'Martín Olmedo']);
        $this->documento->expediente->update(['contrario' => 'Reformas Brisa, S. L.']);
        DB::table('documento_contenidos')->where('documento_id', $this->documento->id)->delete();
        $this->documento->guardarConContenido(file_get_contents(database_path('seeders/documentos/contrato-reforma.pdf')));

        $this->preguntar($respuesta, [$cita])->assertSee("Página {$pagina}</a>", false)->assertSee(strtr($respuesta, ['[CONTRARIO_1]' => 'Reformas Brisa']))->assertSee('blockquote', false)
            ->assertDontSee('Esto es lo que pone en el documento:')->assertDontSee('descartada');
    }

    public static function preguntasAlContrato(): array
    {
        return [
            'importe sin decimales' => ['El precio total es de 7.400 euros, IVA incluido.', 'El precio total es de 7.400,00 euros, IVA incluido.', 1],
            'pagos' => ['Paga 2.960 euros a la firma, 2.590 euros con las tuberías probadas y 1.480 euros al terminar.', '2.590,00 euros cuando estén terminadas y probadas las tuberías', 1],
            'retraso' => ['Se descuentan 45 euros por cada día natural, hasta un máximo de 740 euros.', 'Por cada día natural de retraso, la empresa descontará 45,00 euros del precio.', 2],
            'fecha límite' => ['Tiene que comunicarlos por escrito antes del 26 de febrero de 2027.', 'el cliente tiene que comunicar los defectos por escrito antes del 26 de febrero de 2027', 3],
            'horario' => ['De lunes a viernes, de 8:30 a 18:00 horas.', 'Se trabajará de lunes a viernes, de 8:30 a 18:00 horas.', 2],
            'porcentaje' => ['Una compensación del 10 % de lo que falte por hacer.', 'una compensación del 10 % de lo que falte por hacer', 4],
            'entre dos páginas' => ['Tiene que hacer fotografías y guardar las facturas.', 'Antes tiene que hacer fotografías del defecto y guardar las facturas.', 3],
        ];
    }

    public function test_los_datos_personales_de_la_pregunta_tambien_se_tapan(): void
    {
        $this->preguntar(null, [], '¿Marta Rueda, con teléfono 600 000 014, tiene que ir con Soto contra lomar o Talleres Lomar?')
            ->assertSee('¿Marta Rueda, con teléfono 600 000 014')
            ->assertSee('A la IA le ha llegado:');

        Http::assertSent(function (Request $peticion) {
            $mensaje = $peticion['messages'][1]['content'];

            foreach (['Marta', 'Rueda', '600 000 014', 'Soto', 'Lomar'] as $dato) {
                $this->assertStringNotContainsString($dato, $mensaje);
            }

            return str_contains($mensaje, '¿[CLIENTE_1], con teléfono [TELEFONO_') && str_contains($mensaje, 'ir con [PERSONA_');
        });
    }

    public function test_un_nombre_a_medias_recibe_la_misma_marca_que_en_el_documento(): void
    {
        $this->preguntar(null, [], '¿Qué pasa si Talleres Lomar no va y Marta sí?')->assertSee('¿Qué pasa si [CONTRARIO_1] no va y [CLIENTE_1] sí?');
    }

    public function test_las_preguntas_quedan_en_la_pantalla_de_lectura_la_ultima_primero(): void
    {
        $this->withSession(["lecturas.{$this->documento->id}" => ['conIa' => true]]);
        $this->get("/archivos/{$this->documento->id}/lectura")->assertSee('¿Se puede recurrir?');

        $this->preguntar(null, [], 'Primera pregunta');
        $this->preguntar(null, [], 'Segunda pregunta');

        $this->get("/archivos/{$this->documento->id}/lectura")
            ->assertSeeInOrder(['Pregunta al documento', 'Segunda pregunta', 'Primera pregunta'])
            ->assertDontSee('¿Se puede recurrir?');
    }

    public function test_sin_javascript_vuelve_a_la_pantalla_de_lectura(): void
    {
        Http::fake(['api.groq.com/*' => Http::response(status: 500)]);

        $this->post("/archivos/{$this->documento->id}/preguntas", ['pregunta' => '¿Qué plazo hay?'])
            ->assertRedirect("/archivos/{$this->documento->id}/lectura");
    }

    public function test_si_la_ia_falla_lo_dice(): void
    {
        Http::fake(['api.groq.com/*' => Http::response(status: 429)]);

        $this->post("/archivos/{$this->documento->id}/preguntas", ['pregunta' => '¿Qué plazo hay?'], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Ahora no se puede preguntar: la IA ha llegado a su límite gratuito.');
    }

    public function test_una_pregunta_vacia_o_larguisima_no_llega_a_la_ia(): void
    {
        Http::fake();
        $ruta = "/archivos/{$this->documento->id}/preguntas";

        $this->post($ruta, ['pregunta' => ''])->assertSessionHasErrorsIn('pregunta', 'pregunta');
        $this->post($ruta, ['pregunta' => str_repeat('a', 301)])->assertSessionHasErrorsIn('pregunta', 'pregunta');
        Http::assertNothingSent();
    }

    public function test_sin_entrar_no_se_puede_preguntar(): void
    {
        $this->post('/salir');

        $this->post("/archivos/{$this->documento->id}/preguntas", ['pregunta' => '¿Qué dice?'])->assertRedirect('/entrar');
    }
}
