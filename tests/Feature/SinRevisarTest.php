<?php

namespace Tests\Feature;

use App\Enums\CategoriaDocumento;
use App\Enums\TipoArchivo;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SinRevisarTest extends TestCase
{
    use RefreshDatabase;

    private Expediente $expediente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-27 12:00');
        $this->actingAs(User::factory()->create());
        $this->expediente = Expediente::factory()->for(Cliente::factory()->create(['nombre' => 'Marta Rueda']))->create(['punto' => 'Falta la fecha.']);
    }

    private function subir(string $nombre = 'Citación a juicio', CategoriaDocumento $categoria = CategoriaDocumento::Notificacion, TipoArchivo $tipo = TipoArchivo::Pdf): Documento
    {
        $documento = new Documento(['nombre' => $nombre, 'categoria' => $categoria]);
        $documento->tipo = $tipo;
        $documento->cliente()->associate($this->expediente->cliente);
        $documento->expediente()->associate($this->expediente);
        $documento->subidoPor()->associate(User::factory()->create(['name' => 'Sara Molina']));
        $documento->guardarConContenido(file_get_contents(database_path('seeders/documentos/citacion-juicio.pdf')));

        return $documento;
    }

    public function test_una_notificacion_sin_revisar_se_ve_en_todas_partes(): void
    {
        $this->subir();
        $ficha = "/expedientes/{$this->expediente->id}";

        foreach (['/', $ficha, "{$ficha}?ver=archivos", "{$ficha}?ver=historial"] as $pantalla) {
            $this->get($pantalla)->assertOk()->assertSeeInOrder(['Citación a juicio', 'está sin revisar', 'por Sara Molina el 27 de diciembre', 'Leer con IA', 'Ya está revisado']);
        }
        $this->get("/clientes/{$this->expediente->cliente_id}/llamada")->assertSeeInOrder(['Falta la fecha.', 'Citación a juicio', 'Puede que esto haya cambiado']);
        $this->get("{$ficha}/como-cliente")->assertDontSee('sin revisar');
    }

    public function test_solo_avisa_de_las_notificaciones(): void
    {
        $this->subir('Factura', CategoriaDocumento::Prueba);

        $this->get('/')->assertDontSee('sin revisar');
        $this->get("/expedientes/{$this->expediente->id}")->assertDontSee('está sin revisar');
    }

    public function test_una_foto_tambien_avisa_pero_no_se_puede_leer_con_ia(): void
    {
        $this->subir('Foto de la citación', tipo: TipoArchivo::Jpg);

        $this->get('/')->assertSee('está sin revisar')->assertDontSee('Leer con IA');
    }

    public function test_se_quita_al_marcarla_y_conserva_la_primera_fecha(): void
    {
        $documento = $this->subir();

        $this->from('/')->post("/archivos/{$documento->id}/revisado")->assertRedirect('/');
        $this->get('/')->assertDontSee('está sin revisar');

        $primera = $documento->fresh()->revisado_el;
        $this->travelTo('2026-12-29 12:00');
        $this->post("/archivos/{$documento->id}/revisado");
        $this->assertTrue($primera->equalTo($documento->fresh()->revisado_el));
    }

    public function test_se_quita_al_guardar_la_lectura(): void
    {
        $documento = $this->subir();
        $this->post("/archivos/{$documento->id}/lectura");
        $this->get("/archivos/{$documento->id}/lectura")->assertSee('No hay nada que apuntar');
        $this->assertNull($documento->fresh()->revisado_el); // Leer no es revisar: falta que alguien lo confirme.

        $this->post("/archivos/{$documento->id}/lectura/confirmar", ['fechas' => [['guardar' => '1', 'texto' => 'Juicio', 'fecha' => '2027-02-18']]]);
        $this->assertNotNull($documento->fresh()->revisado_el);
    }

    public function test_desde_la_lectura_vuelve_a_la_ficha(): void
    {
        $documento = $this->subir();

        $this->post("/archivos/{$documento->id}/revisado", ['volver_a_la_ficha' => '1'])->assertRedirect("/expedientes/{$this->expediente->id}");
    }

    public function test_al_subir_una_factura_no_ofrece_leerla(): void
    {
        $this->post("/expedientes/{$this->expediente->id}/archivos", [
            'archivo' => UploadedFile::fake()->createWithContent('factura.pdf', '%PDF-1.4'), 'categoria' => 'prueba',
        ])->assertSessionHas('aviso', 'Archivo guardado.');
    }

    public function test_una_pestana_que_no_existe_ensena_el_resumen(): void
    {
        $this->get("/expedientes/{$this->expediente->id}?ver=otra")->assertOk()->assertSee('Puedes contarle');
        $this->get("/expedientes/{$this->expediente->id}?ver[]=x")->assertOk()->assertSee('Puedes contarle');
    }

    public function test_sin_entrar_no_se_marca_nada(): void
    {
        $documento = $this->subir();
        $this->post('/salir');

        $this->post("/archivos/{$documento->id}/revisado")->assertRedirect('/entrar');
        $this->assertNull($documento->fresh()->revisado_el);
    }
}
