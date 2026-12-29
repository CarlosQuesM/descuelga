<?php

namespace Tests\Feature;

use App\Asistente\ClienteDictado;
use App\Enums\EstadoExpediente;
use App\Enums\TipoAnotacion;
use App\Enums\TipoCliente;
use App\Models\Anotacion;
use App\Models\Cliente;
use App\Models\Expediente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Lo que el asistente puede cambiar: siempre en dos pasos y sin que ningún dato llegue a la IA.
 */
class EncargosTest extends TestCase
{
    use RefreshDatabase;

    private User $abogado;

    private Cliente $marta;

    private Expediente $despido;

    protected function setUp(): void
    {
        parent::setUp();
        $this->abogado = User::factory()->create();
        $this->actingAs($this->abogado);
        // Con la IA disponible: si algún dato saliera, estas pruebas lo verían.
        config(['services.groq.key' => 'clave-de-prueba']);
        Http::fake();

        $this->marta = Cliente::factory()->create(['nombre' => 'Marta Rueda', 'nif' => '00000014Z']);
        Expediente::factory()->for($this->marta)->create(['numero' => '2025/0002', 'titulo' => 'Devolución de la fianza', 'estado' => EstadoExpediente::Cerrado]);
        $this->despido = Expediente::factory()->for($this->marta)->create(['numero' => '2026/0005', 'titulo' => 'Despido', 'estado' => EstadoExpediente::Presentado]);
    }

    protected function tearDown(): void
    {
        try {
            Http::assertNothingSent();
        } finally {
            parent::tearDown();
        }
    }

    private function escribir(string $mensaje, array $otros = []): TestResponse
    {
        return $this->post('/asistente', ['mensaje' => $mensaje, ...$otros], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
    }

    private function confirmar(string $decision = 'si', ?string $clave = null): TestResponse
    {
        return $this->post('/asistente/confirmar', ['decision' => $decision, 'clave' => $clave ?? session('charla.propuesta.clave', 'ninguna')], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
    }

    #[DataProvider('frases')]
    public function test_entiende_los_datos_de_un_cliente(string $frase, array $esperado): void
    {
        $this->assertEquals(
            ['tipo' => 'persona', 'nif' => null, 'telefono' => null, 'correo' => null, 'direccion' => null, ...$esperado],
            ClienteDictado::de($frase),
        );
    }

    public static function frases(): array
    {
        $ana = ['nombre' => 'Ana Ruiz', 'nif' => '00000099X', 'correo' => 'ana@ejemplo.test'];

        return [
            ['Crea un cliente, Ana Ruiz, DNI 00000099X, correo ana@ejemplo.test', $ana],
            ['crea un usuario con nombre Ana Ruiz, dni 00000099x, correo ana@ejemplo.test', $ana],
            ['¿Puedes crear una clienta que se llama Ana Ruiz con DNI 00.000.099-X y correo ana@ejemplo.test?', $ana],
            ['da de alta a ana ruiz 00000099X ana@ejemplo.test', $ana],
            ['Nuevo cliente: Ana Ruiz, correo electrónico: Ana@ejemplo.test. DNI: 00000099 X', $ana],
            ['Crea un cliente Ana Ruiz con teléfono 600 000 099 y vive en Calle Inventada, 9, Valdemar', ['nombre' => 'Ana Ruiz', 'telefono' => '600 000 099', 'direccion' => 'Calle Inventada, 9, Valdemar']],
            ['Añade un cliente ana ruiz de la torre, móvil 600000099', ['nombre' => 'Ana Ruiz de la Torre', 'telefono' => '600000099']],
            ['Crea un cliente, Rótulos Marea, S. L., CIF B00000099', ['nombre' => 'Rótulos Marea, S. L.', 'nif' => 'B00000099', 'tipo' => 'empresa']],
            ['crea la empresa rótulos marea sl', ['nombre' => 'Rótulos Marea, S. L.', 'tipo' => 'empresa']],
            ['Quiero crear un cliente nuevo que se llame Ana Ruiz', ['nombre' => 'Ana Ruiz']],
            ['Crea a Ana Ruiz como cliente, DNI 00000099X y correo ana@ejemplo.test', $ana],
            ['Crea un cliente con DNI 00000099X', ['nombre' => null, 'nif' => '00000099X']],
        ];
    }

    #[TestWith(['Marta Rueda'])]
    #[TestWith(['¿Qué clientes nuevos hay?'])]
    #[TestWith(['Crea un expediente para Marta'])]
    public function test_lo_que_no_pide_crear_un_cliente_no_se_toma_por_uno(string $frase): void
    {
        $this->assertNull(ClienteDictado::de($frase));
    }

    public function test_crea_un_cliente_solo_cuando_se_confirma(): void
    {
        $this->escribir('Crea un cliente, Ana Ruiz, DNI 00000099X, correo ana@ejemplo.test')
            ->assertSeeInOrder(['¿Está bien?', 'Ana Ruiz', '00000099X', 'ana@ejemplo.test', 'Crear cliente', 'Corregir', 'Cancelar', 'Todavía no se ha guardado nada.']);
        $this->assertDatabaseMissing('clientes', ['nif' => '00000099X']);

        $this->confirmar()->assertSee('Ana Ruiz ya está en clientes.')->assertDontSee('Todavía no se ha guardado nada.');
        $this->assertDatabaseHas('clientes', ['nombre' => 'Ana Ruiz', 'nif' => '00000099X', 'correo' => 'ana@ejemplo.test', 'tipo' => TipoCliente::Persona->value]);
    }

    public function test_un_segundo_clic_no_lo_crea_dos_veces(): void
    {
        $this->escribir('Crea un cliente, Ana Ruiz');
        $clave = session('charla.propuesta.clave');

        $this->confirmar(clave: $clave);
        $this->confirmar(clave: $clave)->assertSee('Eso ya no se puede confirmar.');
        $this->assertSame(1, Cliente::where('nombre', 'Ana Ruiz')->count());
    }

    public function test_cancelar_no_guarda_nada(): void
    {
        $this->escribir('Crea un cliente, Ana Ruiz');
        $this->confirmar('no')->assertSee('No he guardado nada.');
        $this->confirmar()->assertSee('Eso ya no se puede confirmar.');
        $this->assertDatabaseMissing('clientes', ['nombre' => 'Ana Ruiz']);
    }

    public function test_una_clave_que_no_es_la_ultima_no_vale(): void
    {
        $this->escribir('Crea un cliente, Ana Ruiz');
        $vieja = session('charla.propuesta.clave');
        $this->escribir('Pasa el despido de Marta a cerrado');

        $this->confirmar(clave: $vieja)->assertSee('Eso ya no se puede confirmar.');
        $this->assertDatabaseMissing('clientes', ['nombre' => 'Ana Ruiz']);
        $this->assertSame(EstadoExpediente::Presentado, $this->despido->fresh()->estado);
    }

    public function test_no_repite_un_nif_y_avisa_si_el_nombre_ya_esta(): void
    {
        $this->escribir('Crea un cliente, Ana Ruiz, DNI 00000014-z')->assertSee('Ya hay un cliente con ese NIF: Marta Rueda.')->assertDontSee('Crear cliente');
        $this->escribir('Crea un cliente, marta rueda')->assertSee('Ya hay un cliente que se llama Marta Rueda.')->assertSee('Crear cliente');
    }

    public function test_si_otra_persona_lo_crea_antes_de_confirmar_no_se_repite(): void
    {
        $this->escribir('Crea un cliente, Ana Ruiz, DNI 00000099X');
        Cliente::factory()->create(['nombre' => 'Ana R.', 'nif' => '00000099X']);

        $this->confirmar()->assertSee('Ya hay un cliente con ese NIF: Ana R.');
        $this->assertSame(1, Cliente::where('nif', '00000099X')->count());
    }

    public function test_un_dato_mal_escrito_hay_que_corregirlo_en_el_formulario_que_sale_relleno(): void
    {
        $this->escribir('Crea un cliente, Ana Ruiz, correo ana@ejemplo..test')->assertSee('Hay algo que corregir.')->assertSee('Corregir')->assertDontSee('Crear cliente');
        $this->confirmar()->assertSee('No he guardado nada.');

        $this->escribir('Crea un cliente, Ana Ruiz, DNI 00000099X');
        $this->get('/clientes/nuevo?dictado=1')->assertSee('value="Ana Ruiz"', false)->assertSee('value="00000099X"', false);
        $this->get('/clientes/nuevo')->assertDontSee('Ana Ruiz"', false);
    }

    public function test_si_se_guarda_desde_el_formulario_el_asistente_no_lo_repite(): void
    {
        $this->escribir('Crea un cliente, Ana Ruiz');
        $clave = session('charla.propuesta.clave');
        $this->post('/clientes', ['tipo' => 'persona', 'nombre' => 'Ana Ruiz'])->assertRedirect();

        $this->confirmar(clave: $clave)->assertSee('Eso ya no se puede confirmar.');
        $this->assertSame(1, Cliente::where('nombre', 'Ana Ruiz')->count());
    }

    #[TestWith(['Pasa el despido de Marta a con fecha de juicio', 'senalado'])]
    #[TestWith(['¿Puedes cambiar la fase del despido de Marta a resuelto?', 'resuelto'])]
    #[TestWith(['Pon el despido de Marta Rueda en preparación', 'preparacion'])]
    #[TestWith(['Cierra el despido de Marta', 'cerrado'])]
    #[TestWith(['Cambia el despido de Marta de presentado a cerrado', 'cerrado'])]
    #[TestWith(['Pasa 2026/0005 a resuelto', 'resuelto'])]
    #[TestWith(['Pasa a Marta a resuelto', 'resuelto'])]
    public function test_cambia_la_fase_solo_cuando_se_confirma(string $orden, string $fase): void
    {
        $this->escribir($orden)->assertSeeInOrder(['«Despido», de Marta Rueda', 'Presentado', 'Fase de ahora', EstadoExpediente::from($fase)->etiqueta(), 'Fase nueva', 'Cambiar la fase', 'Cancelar']);
        $this->assertSame(EstadoExpediente::Presentado, $this->despido->fresh()->estado);

        $this->confirmar()->assertSee('«Despido» está ahora en la fase')->assertSee('puede que ya no sea verdad');
        $this->assertSame($fase, $this->despido->fresh()->estado->value);
    }

    public function test_el_cambio_de_fase_queda_en_el_historial_con_su_autor(): void
    {
        $this->escribir('Pasa el despido de Marta a con fecha de juicio');
        $this->confirmar()->assertSee('Falta apuntar la fecha del juicio');

        $apunte = Anotacion::sole();
        $this->assertSame('Cambio de fase: de «Presentado» a «Con fecha de juicio».', $apunte->texto);
        $this->assertSame([TipoAnotacion::Nota, false, $this->abogado->id, $this->despido->id], [$apunte->tipo, $apunte->para_cliente, $apunte->autor_id, $apunte->expediente_id]);
    }

    public function test_usa_el_expediente_del_que_se_venia_hablando(): void
    {
        $this->escribir('La fianza de Marta');
        $this->escribir('Pásalo a resuelto')->assertSee('«Devolución de la fianza», de Marta Rueda')->assertSee('Es volver a una fase anterior.');
    }

    public function test_si_alguien_lo_ha_cambiado_mientras_tanto_no_toca_nada(): void
    {
        $this->escribir('Pasa el despido de Marta a cerrado');
        $this->despido->update(['estado' => EstadoExpediente::Senalado]);

        $this->confirmar()->assertSee('No he cambiado nada');
        $this->assertSame(EstadoExpediente::Senalado, $this->despido->fresh()->estado);
        $this->assertSame(0, Anotacion::count());
    }

    public function test_si_no_esta_claro_pregunta_en_lugar_de_adivinar(): void
    {
        $this->escribir('Pasa el divorcio de Marta a resuelto')->assertSee('¿Qué expediente?')->assertSee('Pasar Despido 2026/0005 a Resuelto');
        $this->escribir('', ['opcion' => 'Pasar Despido 2026/0005 a Resuelto'])->assertSee('Voy a cambiar la fase de «Despido»');

        $this->escribir('Cambia la fase del despido de Marta')->assertSee('¿A cuál lo paso?')->assertSee('Pasar Despido 2026/0005 a Con fecha de juicio');
        $this->escribir('Pasa el despido de Marta a presentado')->assertSee('ya está en la fase «Presentado»')->assertDontSee('Cambiar la fase');
        $this->assertSame(EstadoExpediente::Presentado, $this->despido->fresh()->estado);
    }

    public function test_si_falta_el_cliente_o_hay_dos_lo_pregunta_y_sigue_con_la_orden(): void
    {
        $this->escribir('Pasa el despido a resuelto')->assertSee('¿De qué cliente?');
        $this->escribir('Rueda')->assertSee('Voy a cambiar la fase de «Despido», de Marta Rueda.');

        $otra = Cliente::factory()->create(['nombre' => 'Marta Gil']);
        Expediente::factory()->for($otra)->create(['titulo' => 'Herencia', 'estado' => EstadoExpediente::Presentado]);
        $this->delete('/asistente');
        $this->escribir('Cierra lo de Marta')->assertSee('¿De quién?');
        $this->escribir('', ['cliente' => $otra->id])->assertSee('«Herencia», de Marta Gil');
    }

    #[TestWith(['Borra a Marta'])]
    #[TestWith(['Cambia el teléfono de Marta a 600 000 015'])]
    #[TestWith(['Crea un expediente para Marta'])]
    #[TestWith(['Cambia la fecha de juicio de Marta al 20 de febrero'])]
    public function test_lo_demas_no_lo_hace_y_dice_donde(string $orden): void
    {
        $this->escribir($orden)->assertSee('Eso no lo hago desde aquí.')->assertSee('Abrir la ficha de Marta Rueda')->assertDontSee('Cancelar');
        $this->assertSame(1, Cliente::count());
    }

    public function test_sin_entrar_no_se_puede_confirmar_nada(): void
    {
        $this->post('/salir');
        $this->post('/asistente/confirmar', ['clave' => 'x', 'decision' => 'si'])->assertRedirect('/entrar');
    }

    public function test_el_nombre_de_una_empresa_no_deja_dos_puntos_seguidos(): void
    {
        $empresa = Cliente::factory()->create(['nombre' => 'Rótulos Marea, S. L.']);
        Expediente::factory()->for($empresa)->create(['titulo' => 'Factura impagada', 'estado' => 'preparacion']);

        $this->post('/asistente', ['mensaje' => 'pasa la factura impagada de Rótulos Marea a presentado']);

        $this->get('/asistente')->assertSee('de Rótulos Marea, S. L. ¿Está bien?')->assertDontSee('S. L..');
    }
}
