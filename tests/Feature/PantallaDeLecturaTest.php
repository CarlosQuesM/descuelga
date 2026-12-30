<?php

namespace Tests\Feature;

use App\Enums\TipoArchivo;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\Pendiente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PantallaDeLecturaTest extends TestCase
{
    use RefreshDatabase;

    private Expediente $expediente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-27 12:00');
        $this->actingAs(User::factory()->create());
        $this->expediente = Expediente::factory()->for(Cliente::factory()->create(['nombre' => 'Marta Rueda']))->create();
    }

    private function documento(TipoArchivo $tipo = TipoArchivo::Pdf, ?Expediente $expediente = null, ?string $contenido = null): Documento
    {
        $documento = new Documento(['nombre' => 'Citación a juicio', 'categoria' => 'notificacion']);
        $documento->tipo = $tipo;
        $documento->cliente()->associate($this->expediente->cliente);
        $documento->expediente()->associate($expediente);
        $documento->guardarConContenido($contenido ?? file_get_contents(database_path('seeders/documentos/citacion-juicio.pdf')));

        return $documento;
    }

    private function responderCon(array $respuesta): void
    {
        config(['services.groq.key' => 'clave-de-prueba']);
        Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode($respuesta)]]]])]);
    }

    public function test_lee_el_documento_y_ensena_la_propuesta_sin_guardar_nada(): void
    {
        $this->responderCon([
            'resumen' => 'El tribunal cita a [CLIENTE_1].',
            'fechas' => [
                ['tipo' => 'vista', 'texto' => 'Juicio por despido', 'fecha' => '2027-02-18', 'hora' => '10:15', 'cita' => 'el día 18 de febrero de 2027 a las 10:15 horas'],
                ['tipo' => 'plazo', 'texto' => 'Pedir testigos', 'fecha' => '2027-02-05', 'hora' => null, 'cita' => 'debe solicitarlo antes del 5 de febrero de 2027'],
            ],
            'contar' => 'Tiene un juicio el 18 de febrero.',
            'pedir' => [['texto' => 'DNI original', 'cita' => 'acudir con su documento de identidad original']],
        ]);
        $documento = $this->documento(expediente: $this->expediente);

        $this->post("/archivos/{$documento->id}/lectura")->assertRedirect("/archivos/{$documento->id}/lectura");

        $this->get("/archivos/{$documento->id}/lectura")->assertOk()->assertSeeInOrder([
            'todavía no se ha guardado nada',
            'El tribunal cita a Marta Rueda.',
            'Juicio por despido', 'jueves 18 de febrero de 2027', '10:15', 'Se cita a las partes al acto del juicio',
            'Pedir testigos', 'antes del viernes 5 de febrero de 2027', 'ese día ya es tarde',
            'Tiene un juicio el 18 de febrero.',
            'DNI original',
            'Lo que se ha enviado a la IA', 'Demandante: Doña [CLIENTE_1]',
        ]);
        $this->assertSame(0, Pendiente::count());
        Http::assertSentCount(1); // Recargar la pantalla no vuelve a preguntar a la IA.
    }

    public function test_sin_ia_lo_dice_y_no_ensena_apartados_vacios(): void
    {
        $documento = $this->documento(expediente: $this->expediente);
        $this->post("/archivos/{$documento->id}/lectura");

        $this->get("/archivos/{$documento->id}/lectura")->assertOk()
            ->assertSee('Lectura sin IA')->assertSee('jueves 18 de febrero de 2027')
            ->assertDontSee('Propuesta de la IA')->assertDontSee('Puedes contarle')->assertDontSee('Lo que se ha enviado a la IA');
    }

    public function test_en_un_documento_largo_dice_la_pagina_de_cada_dato_y_lo_abre_por_ahi(): void
    {
        $this->expediente->update(['contrario' => 'Reformas Brisa, S. L.']);
        $this->responderCon([
            'resumen' => 'Es un contrato de reforma.',
            'fechas' => [['tipo' => 'plazo', 'texto' => 'Comunicar los defectos', 'fecha' => '2027-02-26', 'hora' => null, 'cita' => 'defectos por escrito antes del 26 de febrero de 2027']],
            'contar' => null,
            // La frase lleva un nombre tapado: se busca con el nombre ya en su sitio.
            'pedir' => [['texto' => 'Datos de la empresa', 'cita' => 'De otra parte, [CONTRARIO_1], con NIF']],
        ]);
        $documento = $this->documento(expediente: $this->expediente, contenido: file_get_contents(database_path('seeders/documentos/contrato-reforma.pdf')));
        $this->post("/archivos/{$documento->id}/lectura");

        $this->get("/archivos/{$documento->id}/lectura")->assertOk()->assertSeeInOrder([
            'antes del 26 de febrero de 2027.»', "/archivos/{$documento->id}?pagina=3#page=3", 'Página 3',
            'De otra parte, Reformas Brisa, S. L., con NIF', "/archivos/{$documento->id}?pagina=1#page=1", 'Página 1',
        ], false);
    }

    public function test_sin_ia_tambien_dice_la_pagina(): void
    {
        $documento = $this->documento(expediente: $this->expediente, contenido: file_get_contents(database_path('seeders/documentos/contrato-reforma.pdf')));
        $this->post("/archivos/{$documento->id}/lectura");

        $this->get("/archivos/{$documento->id}/lectura")->assertSeeInOrder(['Lectura sin IA', 'antes del 26 de febrero de 2027.»', 'Página 3']);
    }

    public function test_si_no_se_puede_leer_vuelve_y_explica_por_que(): void
    {
        $documento = $this->documento(expediente: $this->expediente, contenido: '%PDF-1.4 roto');
        $ficha = "/expedientes/{$this->expediente->id}";

        $this->from($ficha)->post("/archivos/{$documento->id}/lectura")->assertRedirect($ficha);
        $this->get($ficha)->assertSee('No se ha podido sacar el texto de este PDF.');
    }

    public function test_el_boton_solo_sale_donde_sirve(): void
    {
        $legible = $this->documento(expediente: $this->expediente);
        $foto = $this->documento(TipoArchivo::Jpg, $this->expediente);
        $sinExpediente = $this->documento();

        $this->get("/clientes/{$this->expediente->cliente_id}")
            ->assertSee("/archivos/{$legible->id}/lectura")
            ->assertDontSee("/archivos/{$foto->id}/lectura")
            ->assertDontSee("/archivos/{$sinExpediente->id}/lectura");
        $this->get("/expedientes/{$this->expediente->id}")->assertSee('Leer con IA');
    }

    public function test_sin_lectura_hecha_vuelve_al_expediente(): void
    {
        $documento = $this->documento(expediente: $this->expediente);

        $this->get("/archivos/{$documento->id}/lectura")->assertRedirect("/expedientes/{$this->expediente->id}");
    }

    public function test_sin_entrar_no_se_puede_leer_nada(): void
    {
        $documento = $this->documento(expediente: $this->expediente);
        $this->post('/salir');

        $this->post("/archivos/{$documento->id}/lectura")->assertRedirect('/entrar');
        $this->get("/archivos/{$documento->id}/lectura")->assertRedirect('/entrar');
    }

    public function test_con_una_notificacion_nueva_el_texto_para_el_cliente_viene_marcado_y_con_una_revisada_no(): void
    {
        $this->responderCon(['resumen' => 'Una citación.', 'fechas' => [], 'contar' => 'Tiene un juicio.', 'pedir' => []]);
        $this->expediente->update(['punto' => 'Falta la fecha.']);
        $documento = $this->documento(expediente: $this->expediente);
        $this->post("/archivos/{$documento->id}/lectura");
        $marcada = '/name="cambiar_punto"[^>]*\schecked/';

        $this->assertMatchesRegularExpression($marcada, $this->get("/archivos/{$documento->id}/lectura")->getContent());
        $documento->marcarRevisado();
        $this->assertDoesNotMatchRegularExpression($marcada, $this->get("/archivos/{$documento->id}/lectura")->getContent());
    }
}
