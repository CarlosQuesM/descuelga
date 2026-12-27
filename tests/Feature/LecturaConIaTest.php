<?php

namespace Tests\Feature;

use App\Enums\TipoArchivo;
use App\Lectura\Fechas;
use App\Lectura\LectorConIa;
use App\Lectura\Lectura;
use App\Lectura\TextoOriginal;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LecturaConIaTest extends TestCase
{
    use RefreshDatabase;

    private const JUICIO = [
        'tipo' => 'vista', 'texto' => 'Juicio por despido', 'fecha' => '2027-02-18', 'hora' => '10:15',
        'cita' => 'se celebrará el día 18 de febrero de 2027 a las 10:15 horas',
    ];

    private const FRASE = 'Se cita a las partes al acto del juicio, que se celebrará el día 18 de febrero de 2027 a las 10:15 horas en la sala 2 de este tribunal.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-27 12:00');
        config(['services.groq.key' => 'clave-de-prueba']);
    }

    private function citacion(): Documento
    {
        $expediente = Expediente::factory()
            ->for(Cliente::factory()->create(['nombre' => 'Marta Rueda', 'nif' => '00000014Z', 'telefono' => '600 000 014']))
            ->create(['contrario' => 'Talleres Lomar, S. L.']);

        $documento = new Documento(['nombre' => 'Citación', 'categoria' => 'notificacion']);
        $documento->tipo = TipoArchivo::Pdf;
        $documento->cliente()->associate($expediente->cliente);
        $documento->expediente()->associate($expediente);
        $documento->guardarConContenido(file_get_contents(database_path('seeders/documentos/citacion-juicio.pdf')));

        return $documento;
    }

    private function leer(array $respuesta = []): Lectura
    {
        Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode([
            'resumen' => 'El tribunal cita a [CLIENTE_1] a juicio.',
            'fechas' => [self::JUICIO],
            'contar' => 'El juicio es el 18 de febrero de 2027 a las 10:15.',
            'pedir' => [],
            ...$respuesta,
        ])]]]])]);

        return app(LectorConIa::class)->leer($this->citacion());
    }

    public function test_lee_la_citacion_y_devuelve_los_nombres_a_su_sitio(): void
    {
        $lectura = $this->leer(['pedir' => [['texto' => 'El DNI original', 'cita' => 'acudir con su documento de identidad original']]]);

        $this->assertTrue($lectura->conIa);
        $this->assertSame('El tribunal cita a Marta Rueda a juicio.', $lectura->resumen);
        $this->assertSame('El juicio es el 18 de febrero de 2027 a las 10:15.', $lectura->contar);
        $this->assertSame([[...self::JUICIO, 'cita' => self::FRASE, 'antes' => false]], $lectura->fechas);
        $this->assertSame('El DNI original', $lectura->pedir[0]['texto']);
        $this->assertSame([], $lectura->avisos);
    }

    public function test_a_la_ia_no_le_llega_ningun_dato_personal(): void
    {
        $this->leer();

        Http::assertSent(function (Request $peticion) {
            foreach (['Marta', 'Rueda', '00000014Z', '600 000 014', 'Lomar', 'Soto'] as $dato) {
                $this->assertStringNotContainsString($dato, $peticion->body());
            }

            return $peticion->hasHeader('Authorization', 'Bearer clave-de-prueba') && str_contains($peticion->body(), '[CLIENTE_1]');
        });
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function fechasInventadas(): array
    {
        return [
            'la frase no está' => [['cita' => 'El juicio será el 18 de febrero de 2027 en Madrid']],
            'la fecha no es la de la frase' => [['fecha' => '2027-02-28']],
            'la fecha no existe' => [['fecha' => '2027-02-31']],
            'la fecha ya ha pasado' => [['fecha' => '2026-12-22', 'cita' => 'Valdemar, 22 de diciembre de 2026']],
            'la frase está vacía' => [['cita' => '']],
        ];
    }

    #[DataProvider('fechasInventadas')]
    public function test_descarta_las_fechas_que_no_puede_comprobar(array $cambio): void
    {
        $this->assertSame([], $this->leer(['fechas' => [[...self::JUICIO, ...$cambio]]])->fechas);
    }

    public function test_avisa_de_lo_que_descarta(): void
    {
        $lectura = $this->leer(['fechas' => [self::JUICIO, [...self::JUICIO, 'fecha' => '2027-03-01']]]);

        $this->assertCount(1, $lectura->fechas);
        $this->assertStringContainsString('descartado', implode(' ', $lectura->avisos));
    }

    public function test_quita_la_hora_si_no_esta_en_la_frase(): void
    {
        $this->assertNull($this->leer(['fechas' => [[...self::JUICIO, 'hora' => '12:00']]])->fechas[0]['hora']);
    }

    public function test_ensena_la_frase_entera_y_como_esta_en_el_documento(): void
    {
        $lectura = $this->leer(['fechas' => [[...self::JUICIO, 'texto' => 'juicio por despido', 'cita' => 'EL DIA 18 de febrero de 2027']]]);

        $this->assertSame(self::FRASE, $lectura->fechas[0]['cita']);
        $this->assertSame('10:15', $lectura->fechas[0]['hora']); // Está en la misma frase, aunque la IA no la copiara.
        $this->assertSame('Juicio por despido', $lectura->fechas[0]['texto']);
    }

    #[TestWith(['El juicio es el 28 de febrero.'])]
    #[TestWith(['El juicio es el 28/02/2027.'])]
    #[TestWith(['El juicio es el 18 de febrero a las 11:30.'])]
    public function test_no_propone_contar_una_fecha_que_no_esta_en_el_documento(string $contar): void
    {
        $lectura = $this->leer(['contar' => $contar]);

        $this->assertNull($lectura->contar);
        $this->assertNotEmpty($lectura->avisos);
    }

    public function test_si_no_hay_nada_que_contar_no_es_un_descarte(): void
    {
        $lectura = $this->leer(['contar' => null]);

        $this->assertNull($lectura->contar);
        $this->assertSame([], $lectura->avisos);
    }

    public function test_solo_propone_pedir_lo_que_dice_el_documento(): void
    {
        $this->assertSame([], $this->leer(['pedir' => [['texto' => 'El pasaporte', 'cita' => 'debe traer el pasaporte en vigor']]])->pedir);
    }

    /** @return array<string, array{callable}> */
    public static function averias(): array
    {
        return [
            'cupo agotado' => [fn () => Http::response(['error' => ['message' => 'Rate limit']], 429)],
            'clave mala' => [fn () => Http::response(['error' => ['message' => 'Invalid API Key']], 401)],
            'sin conexión' => [fn () => throw new ConnectionException('timeout')],
            'respuesta rota' => [fn () => Http::response(['choices' => [['message' => ['content' => '{"resumen":']]]])],
            'respuesta incompleta' => [fn () => Http::response(['choices' => [['message' => ['content' => '{"resumen":"Hola"}']]]])],
        ];
    }

    #[DataProvider('averias')]
    public function test_si_la_ia_falla_busca_las_fechas_sin_ella(callable $respuesta): void
    {
        Http::fake(['api.groq.com/*' => $respuesta]);

        $this->comprobarLecturaSinIa(app(LectorConIa::class)->leer($this->citacion()));
    }

    public function test_sin_clave_no_llama_a_nadie(): void
    {
        config(['services.groq.key' => null]);
        Http::fake();

        $this->comprobarLecturaSinIa(app(LectorConIa::class)->leer($this->citacion()));
        Http::assertNothingSent();
    }

    private function comprobarLecturaSinIa(Lectura $lectura): void
    {
        $this->assertFalse($lectura->conIa);
        $this->assertNull($lectura->resumen);
        $this->assertNull($lectura->contar);
        $this->assertStringContainsString('sin IA', $lectura->avisos[0]);
        // El juicio y el plazo para pedir testigos. La fecha de la carta ya ha pasado y no sale.
        $this->assertSame([['vista', '2027-02-18', '10:15'], ['plazo', '2027-02-05', null]],
            array_map(fn ($fecha) => [$fecha['tipo'], $fecha['fecha'], $fecha['hora']], $lectura->fechas));
        $this->assertSame(self::FRASE, $lectura->fechas[0]['cita']);
    }

    public function test_reconoce_las_formas_de_escribir_una_fecha_y_una_hora(): void
    {
        foreach (['18 de febrero de 2027', '18 DE FEBRERO DEL 2027', '18/02/2027', '18-2-2027', '18.02.2027', '2027-02-18'] as $texto) {
            $this->assertSame(['2027-02-18'], Fechas::completas("El {$texto}."), $texto);
        }
        $this->assertSame([], Fechas::completas('El 31 de febrero de 2027 y los autos 412/2026.'));

        foreach (['a las 10:15 horas', 'a las 10.15 h', 'a las 10,15 horas'] as $texto) {
            $this->assertSame(['10:15'], Fechas::horas($texto), $texto);
        }
        $this->assertSame(['10:00'], Fechas::horas('a las 10 horas'));
        $this->assertSame(['17:30'], Fechas::horas('a las 5:30 de la tarde'));
        $this->assertSame([], Fechas::horas('El 18.02.2027, 1.250,50 euros, artículo 10.15, en 48 horas.'));
    }

    public function test_antes_del_dia_5_no_incluye_el_dia_5(): void
    {
        $this->assertTrue(Fechas::diceAntesDe('Debe solicitarlo antes del 5 de febrero de 2027.', '2027-02-05'));
        $this->assertTrue(Fechas::diceAntesDe('Conteste antes del próximo día 05/02/2027.', '2027-02-05'));
        $this->assertFalse(Fechas::diceAntesDe('Hasta el 5 de febrero de 2027, y antes del juicio.', '2027-02-05'));
        $this->assertFalse(Fechas::diceAntesDe('Antes del 5 de febrero de 2027 y el 18 de febrero de 2027.', '2027-02-18'));
    }

    public function test_encuentra_una_frase_con_una_marca_al_final(): void
    {
        $original = new TextoOriginal("Demandante: Doña [CLIENTE_1],\ncon NIF [NIF_1].");

        $this->assertSame('Doña [CLIENTE_1], con NIF [NIF_1]', $original->buscar('Doña [CLIENTE_1] con NIF [NIF_1]'));
        $this->assertNull($original->buscar('Doña [CLIENTE_2] con NIF [NIF_1]'));
    }

    public function test_una_frase_larguisima_no_se_ensena_entera(): void
    {
        $original = new TextoOriginal('El juicio es el 18 de febrero de 2027 '.str_repeat('y además consta lo siguiente ', 30).'.');

        $this->assertSame('El juicio es el 18 de febrero de 2027', $original->fraseDe('El juicio es el 18 de febrero de 2027'));
    }
}
