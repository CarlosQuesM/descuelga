<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class DocumentosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    /** Un PDF con todos los bytes posibles, para asegurar que PostgreSQL no los altera. */
    private function pdf(): string
    {
        return "%PDF-1.4\n".implode('', array_map('chr', range(0, 255)))."\n%%EOF";
    }

    private function word(): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;
        $zip->open($ruta, ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<w:document/>');
        $zip->close();

        return tap(file_get_contents($ruta), fn () => unlink($ruta));
    }

    private function subir(string $ruta, string $nombre, string $contenido, array $datos = [])
    {
        return $this->post($ruta, ['archivo' => UploadedFile::fake()->createWithContent($nombre, $contenido), 'categoria' => 'notificacion', ...$datos]);
    }

    public function test_se_sube_a_un_expediente_y_se_abre_exactamente_igual(): void
    {
        $expediente = Expediente::factory()->create();

        $this->subir("/expedientes/{$expediente->id}/archivos", 'Citación a juicio.pdf', $this->pdf())
            ->assertRedirect("/expedientes/{$expediente->id}?ver=archivos")->assertSessionHas('aviso', 'Archivo guardado. ¿Quieres que la IA lo lea ahora?');

        $documento = Documento::sole();
        $this->assertSame($expediente->id, $documento->expediente_id);
        $this->assertSame($expediente->cliente_id, $documento->cliente_id);

        $respuesta = $this->get("/archivos/{$documento->id}")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame($this->pdf(), $respuesta->getContent());
        $this->assertStringStartsWith('inline;', $respuesta->headers->get('Content-Disposition'));

        // Se ve tanto en el expediente como en la ficha del cliente.
        $this->get("/expedientes/{$expediente->id}?ver=archivos")->assertSee('Citación a juicio.pdf');
        $this->get("/clientes/{$expediente->cliente_id}")->assertSee('Citación a juicio.pdf');
    }

    public function test_se_sube_a_un_cliente_sin_expediente_y_con_otro_nombre(): void
    {
        $cliente = Cliente::factory()->create();

        $this->subir("/clientes/{$cliente->id}/archivos", 'scan0001.pdf', $this->pdf(), ['nombre' => 'DNI', 'categoria' => 'identificacion'])
            ->assertRedirect("/clientes/{$cliente->id}");

        $documento = Documento::sole();
        $this->assertNull($documento->expediente_id);
        $this->assertStringContainsString('DNI.pdf', $this->get("/archivos/{$documento->id}")->headers->get('Content-Disposition'));
    }

    public function test_un_word_se_descarga(): void
    {
        $cliente = Cliente::factory()->create();
        $this->subir("/clientes/{$cliente->id}/archivos", 'Contrato/raro 100%.docx', $this->word())->assertSessionHasNoErrors();

        $respuesta = $this->get('/archivos/'.Documento::sole()->id)->assertOk();
        $this->assertStringStartsWith('attachment;', $respuesta->headers->get('Content-Disposition'));
    }

    public function test_se_rechaza_lo_que_no_es_un_documento_aunque_lo_parezca(): void
    {
        $cliente = Cliente::factory()->create();

        foreach (['programa.pdf' => 'MZ esto es un programa', 'pagina.pdf' => '<html><script>alert(1)</script></html>', 'cosas.docx' => "PK\x03\x04 un zip cualquiera", 'vacio.pdf' => ''] as $nombre => $contenido) {
            $this->subir("/clientes/{$cliente->id}/archivos", $nombre, $contenido)->assertSessionHasErrors('archivo');
        }

        $this->assertSame(0, Documento::count());
    }

    public function test_se_rechaza_un_archivo_de_mas_de_cuatro_megas(): void
    {
        $cliente = Cliente::factory()->create();

        $this->subir("/clientes/{$cliente->id}/archivos", 'grande.pdf', '%PDF-1.4'.str_repeat('x', 4 * 1024 * 1024))
            ->assertSessionHasErrors(['archivo' => 'El archivo pesa demasiado. El máximo son 4 MB.']);
    }

    public function test_sin_archivo_se_explica_que_falta(): void
    {
        $cliente = Cliente::factory()->create();

        $this->post("/clientes/{$cliente->id}/archivos", [])
            ->assertSessionHasErrors(['archivo' => 'Elige un archivo.', 'categoria' => 'Falta el tipo de documento.']);
    }

    public function test_se_encuentra_por_nombre_cliente_o_expediente(): void
    {
        $expediente = Expediente::factory()->for(Cliente::factory()->create(['nombre' => 'Marta Rueda']))->create(['titulo' => 'Despido']);
        $this->subir("/expedientes/{$expediente->id}/archivos", 'Citación_a_juicio.pdf', $this->pdf());
        $this->subir('/clientes/'.Cliente::factory()->create(['nombre' => 'Otra Persona'])->id.'/archivos', 'Factura.pdf', $this->pdf());

        foreach (['citacion', 'marta', 'despido', 'juicio marta'] as $q) {
            $this->get('/archivos?'.http_build_query(['q' => $q]))->assertOk()->assertSee('Citación_a_juicio.pdf')->assertDontSee('Factura.pdf');
        }
    }

    public function test_se_elimina_con_su_contenido(): void
    {
        $cliente = Cliente::factory()->create();
        $this->subir("/clientes/{$cliente->id}/archivos", 'DNI.pdf', $this->pdf());

        $this->from("/clientes/{$cliente->id}")->delete('/archivos/'.Documento::sole()->id)->assertRedirect("/clientes/{$cliente->id}");

        $this->assertSame(0, Documento::count());
        $this->assertSame(0, DB::table('documento_contenidos')->count());
    }

    public function test_sin_entrar_no_se_ve_nada(): void
    {
        $expediente = Expediente::factory()->create();
        $this->subir("/expedientes/{$expediente->id}/archivos", 'Secreto.pdf', $this->pdf());
        $documento = Documento::sole();
        $this->post('/salir');

        foreach (['/', '/clientes', "/clientes/{$expediente->cliente_id}", '/expedientes', "/expedientes/{$expediente->id}", '/archivos', "/archivos/{$documento->id}"] as $ruta) {
            $this->get($ruta)->assertRedirect('/entrar');
        }
        $this->delete("/archivos/{$documento->id}")->assertRedirect('/entrar');
        $this->assertSame(1, Documento::count());
    }
}
