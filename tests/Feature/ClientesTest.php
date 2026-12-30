<?php

namespace Tests\Feature;

use App\Enums\CategoriaDocumento;
use App\Enums\TipoArchivo;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ClientesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_se_crea_un_cliente_y_se_ve_su_ficha(): void
    {
        $this->followingRedirects()->post('/clientes', [
            'tipo' => 'persona', 'nombre' => 'Marta Rueda', 'nif' => '00000014-z', 'telefono' => '600 000 014',
        ])->assertOk()->assertSee('Cliente guardado.')->assertSee('Marta Rueda')->assertSee('00000014Z');
    }

    public function test_se_edita_un_cliente_y_la_busqueda_usa_el_nombre_nuevo(): void
    {
        $cliente = Cliente::factory()->create(['nombre' => 'Marta Rueda', 'nif' => '00000014Z', 'correo' => null]);

        $this->get("/clientes/{$cliente->id}/editar")->assertOk()->assertSee('Marta Rueda');
        $this->put("/clientes/{$cliente->id}", ['tipo' => 'persona', 'nombre' => 'Marta Soler', 'nif' => '00000014Z'])
            ->assertRedirect("/clientes/{$cliente->id}");

        $this->get('/clientes?q=soler')->assertSee('Marta Soler');
        $this->get('/clientes?q=rueda')->assertDontSee('Marta Soler');
    }

    public function test_faltan_datos_o_se_repite_el_nif(): void
    {
        Cliente::factory()->create(['nif' => '00000014Z']);

        $this->post('/clientes', ['tipo' => 'otra-cosa', 'nif' => '00000014 z', 'correo' => 'no-es-un-correo'])
            ->assertSessionHasErrors([
                'tipo' => 'Elige una opción para el tipo de cliente.',
                'nombre' => 'Falta el nombre.',
                'nif' => 'Ya hay un cliente con ese NIF.',
                'correo' => 'Revisa el correo electrónico: no parece una dirección válida.',
            ]);

        $this->assertSame(1, Cliente::count());
    }

    public function test_varios_clientes_pueden_no_tener_nif(): void
    {
        $this->post('/clientes', ['tipo' => 'persona', 'nombre' => 'Uno', 'nif' => '']);
        $this->post('/clientes', ['tipo' => 'persona', 'nombre' => 'Dos', 'nif' => ' - ']);

        $this->assertSame(2, Cliente::whereNull('nif')->count());
    }

    #[DataProvider('busquedasDeMartin')]
    public function test_se_encuentra_sin_importar_tildes_mayusculas_ni_espacios(string $texto): void
    {
        Cliente::factory()->create(['nombre' => 'Martín Peñalver Olmedo', 'telefono' => '600 000 027', 'nif' => '00000027G', 'correo' => 'martin@ejemplo.test']);
        Cliente::factory()->create(['nombre' => 'Marta Rueda', 'telefono' => '600 000 014', 'correo' => 'marta@ejemplo.test']);

        $this->get('/clientes?'.http_build_query(['q' => $texto]))
            ->assertOk()->assertSee('Martín Peñalver Olmedo')->assertDontSee('Marta Rueda');
    }

    public static function busquedasDeMartin(): array
    {
        return [
            'sin tilde' => ['martin'],
            'mayusculas y tilde' => ['MARTÍN'],
            'con enie' => ['peñalver'],
            'sin enie' => ['penalver'],
            'palabras en otro orden' => ['olmedo martin'],
            'telefono junto' => ['600000027'],
            'telefono separado' => ['600 000 027'],
            'nif con guion' => ['00000027-s'],
            'correo' => ['martin@ejemplo.test'],
        ];
    }

    public function test_los_comodines_y_las_busquedas_raras_no_rompen_nada(): void
    {
        Cliente::factory()->create(['nombre' => 'Marta Rueda']);

        $this->get('/clientes?q=%25')->assertOk();
        $this->get('/clientes?q[]=marta')->assertOk()->assertSee('Marta Rueda');
        $this->get('/clientes?q=nadie')->assertOk()->assertSee('No hay ningún cliente que coincida con «nadie»', false);
    }

    public function test_una_busqueda_con_codigo_sql_se_trata_como_texto(): void
    {
        Cliente::factory()->create(['nombre' => 'Marta Rueda']);

        foreach (["' or 1=1--", "rueda' or '1'='1", "'; drop table clientes; --"] as $q) {
            $this->get('/clientes?'.http_build_query(['q' => $q]))->assertOk()->assertDontSee('Marta Rueda');
        }

        $this->assertSame(1, Cliente::count());
    }

    public function test_el_texto_del_cliente_no_se_interpreta_como_html(): void
    {
        $cliente = Cliente::factory()->create(['nombre' => '<script>alert(1)</script>']);

        $this->get("/clientes/{$cliente->id}")->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_la_ficha_ensena_solo_sus_expedientes(): void
    {
        $cliente = Cliente::factory()->create();
        Expediente::factory()->for($cliente)->create(['titulo' => 'Despido']);
        Expediente::factory()->create(['titulo' => 'Asunto ajeno']);

        $this->get("/clientes/{$cliente->id}")->assertSee('Despido')->assertDontSee('Asunto ajeno');
    }

    #[TestWith(['/clientes'])]
    #[TestWith(['/expedientes'])]
    #[TestWith(['/archivos'])]
    public function test_una_pagina_imposible_no_da_error(string $lista): void
    {
        foreach (['9223372036854775807', '99999999999999999999999', '-1', '0', 'abc', '1.5'] as $pagina) {
            $this->get("{$lista}?page={$pagina}")->assertOk();
        }
        $this->get("{$lista}?page[]=1")->assertOk();
    }

    public function test_un_archivo_demasiado_grande_se_explica_en_espanol(): void
    {
        Route::get('/prueba-413', fn () => abort(413));

        $this->get('/prueba-413')->assertStatus(413)->assertSee('pesa demasiado')->assertSee('4 MB')->assertDontSee('Content Too Large');
    }

    public function test_una_ficha_que_no_existe_da_404(): void
    {
        $this->get('/clientes/999')->assertNotFound()->assertSee('Esta página no existe')->assertSee('Ir al inicio');
        $this->get('/clientes/99999999999999999999')->assertNotFound();
        $this->get('/clientes/abc')->assertNotFound();
    }

    public function test_mientras_se_escribe_solo_llega_la_lista(): void
    {
        Cliente::factory()->create(['nombre' => 'Marta Rueda']);

        $this->get('/')->assertSee('data-en-vivo', false);
        $this->get('/clientes?q=mar', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Marta Rueda')
            ->assertDontSee('<html', false);
    }

    public function test_primero_salen_los_que_empiezan_por_lo_escrito(): void
    {
        Cliente::factory()->create(['nombre' => 'Adriana Soto']);
        Cliente::factory()->create(['nombre' => 'Ana Zurita']);

        $this->get('/clientes?q=ana')->assertSeeInOrder(['Ana Zurita', 'Adriana Soto']);
    }

    public function test_si_la_sesion_ha_caducado_la_busqueda_lo_dice(): void
    {
        auth()->logout();

        // Igual que lo pide el navegador. Con el 401, la pantalla se recarga y lleva a entrar.
        $this->get('/clientes?q=mar', ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => '*/*'])->assertUnauthorized();
    }

    public function test_un_cliente_vacio_se_puede_eliminar(): void
    {
        $cliente = Cliente::factory()->create(['nombre' => 'Creado por error']);

        $this->get("/clientes/{$cliente->id}/editar")->assertSee('Eliminar cliente')->assertSee('data-confirmar', false);
        $this->delete("/clientes/{$cliente->id}")->assertRedirect('/clientes')->assertSessionHas('aviso', 'Cliente eliminado: Creado por error.');
        $this->assertModelMissing($cliente);
    }

    public function test_un_cliente_con_expedientes_o_archivos_no_se_puede_eliminar_y_dice_por_que(): void
    {
        $conExpedientes = Cliente::factory()->create();
        Expediente::factory()->count(2)->for($conExpedientes)->create();
        $conArchivo = Cliente::factory()->create();
        $documento = new Documento(['nombre' => 'DNI', 'categoria' => CategoriaDocumento::cases()[0]]);
        $documento->tipo = TipoArchivo::Pdf;
        $documento->cliente()->associate($conArchivo);
        $documento->guardarConContenido('%PDF-1.4');

        foreach ([[$conExpedientes, 'Tiene 2 expedientes. No se puede eliminar'], [$conArchivo, 'Tiene 1 archivo. No se puede eliminar']] as [$cliente, $motivo]) {
            $this->get("/clientes/{$cliente->id}/editar")->assertSee($motivo)->assertDontSee('Eliminar cliente');
            // Aunque alguien envíe el formulario a mano.
            $this->followingRedirects()->delete("/clientes/{$cliente->id}")->assertSee($motivo);
            $this->assertModelExists($cliente);
        }
    }

    public function test_si_le_abren_un_expediente_en_ese_momento_la_base_de_datos_no_deja_eliminarlo(): void
    {
        $cliente = Cliente::factory()->create();
        Cliente::deleting(fn (Cliente $cliente) => Expediente::factory()->for($cliente)->create());

        $this->delete("/clientes/{$cliente->id}")->assertSessionHas('problema', 'Alguien acaba de añadirle algo. No se ha eliminado.');
        $this->assertModelExists($cliente);
    }

    public function test_sin_entrar_no_se_puede_eliminar_a_nadie(): void
    {
        $cliente = Cliente::factory()->create();
        auth()->logout();

        $this->delete("/clientes/{$cliente->id}")->assertRedirect('/entrar');
        $this->assertModelExists($cliente);
    }

    #[TestWith(['+34 600 000 014'])]
    #[TestWith(['+34600000014'])]
    #[TestWith(['(+34) 600-000-014'])]
    #[TestWith(['0034 600 000 014'])]
    #[TestWith(['34600000014'])]
    #[TestWith(['+34 600 000'])]
    public function test_se_encuentra_con_el_prefijo_que_ensena_el_movil(string $telefono): void
    {
        Cliente::factory()->create(['nombre' => 'Marta Rueda', 'telefono' => '600 000 014']);
        Cliente::factory()->create(['nombre' => 'Andrés Palomo', 'telefono' => '700 000 058']);

        $this->get('/clientes?q='.urlencode($telefono))->assertSee('Marta Rueda')->assertDontSee('Andrés Palomo');
    }

    #[TestWith(['600 000 000', false])]
    #[TestWith(['600 000 0000', false])]
    #[TestWith(['600 000 0145', false])]
    #[TestWith(['600 000 014 6', false])]
    #[TestWith(['600.000.014', true])]
    #[TestWith(['600 00 00 14', true])]
    #[TestWith(['600 000', true])]
    #[TestWith(['6000000', true])]
    #[TestWith(['000 014', false])]
    #[TestWith(['014', false])]
    #[TestWith(['0000 0014 Z', true])]
    #[TestWith(['marta 600', true])]
    public function test_un_telefono_se_busca_en_orden_desde_la_primera_cifra(string $texto, bool $sale): void
    {
        Cliente::factory()->create(['nombre' => 'Marta Rueda', 'nif' => '00000014Z', 'telefono' => '600 000 014']);

        $this->get('/clientes?q='.urlencode($texto))->{$sale ? 'assertSee' : 'assertDontSee'}('Marta Rueda');
    }

    public function test_un_telefono_guardado_con_prefijo_se_encuentra_igual(): void
    {
        Cliente::factory()->create(['nombre' => 'Marta Rueda', 'telefono' => '+34 602 000 000']);

        $this->get('/clientes?q=602')->assertSee('Marta Rueda');
        $this->get('/clientes?q=601')->assertDontSee('Marta Rueda');
    }

    #[TestWith(['nif', '12345'])]
    #[TestWith(['nif', '00000014A'])]
    #[TestWith(['nif', 'X0000001A'])]
    #[TestWith(['telefono', 'abc'])]
    #[TestWith(['telefono', '600 000'])]
    public function test_no_acepta_datos_imposibles(string $campo, string $valor): void
    {
        $this->post('/clientes', ['tipo' => 'persona', 'nombre' => 'Ana', $campo => $valor])->assertSessionHasErrors($campo);

        $this->assertSame(0, Cliente::count());
    }

    #[TestWith(['nif', 'X0000001R'])]
    #[TestWith(['nif', 'B00000074'])]
    #[TestWith(['telefono', '+34 600 000 014'])]
    #[TestWith(['telefono', '+44 20 7946 0000'])]
    public function test_acepta_un_nie_una_empresa_y_un_telefono_de_fuera(string $campo, string $valor): void
    {
        $this->post('/clientes', ['tipo' => 'persona', 'nombre' => 'Ana', $campo => $valor])->assertSessionHasNoErrors();
    }
}
