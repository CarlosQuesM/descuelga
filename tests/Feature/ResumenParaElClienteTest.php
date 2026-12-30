<?php

namespace Tests\Feature;

use App\Enums\EstadoExpediente;
use App\Enums\TipoPendiente;
use App\Models\Anotacion;
use App\Models\Cliente;
use App\Models\Enlace;
use App\Models\Expediente;
use App\Models\Pendiente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResumenParaElClienteTest extends TestCase
{
    use RefreshDatabase;

    private Expediente $expediente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-27 12:00');
        $this->actingAs(User::factory()->create(['name' => 'Letrada Secreta']));

        $cliente = Cliente::factory()->create([
            'nombre' => 'Marta Rueda', 'nif' => '00000014Z', 'telefono' => '600 000 014', 'correo' => 'marta@ejemplo.test',
            'direccion' => 'Calle Inventada, 14', 'notas' => 'Prefiere por la tarde',
        ]);
        $this->expediente = Expediente::factory()->for($cliente)->create([
            'titulo' => 'Despido', 'contrario' => 'Talleres Lomar, S. L.', 'estado' => EstadoExpediente::Senalado, 'organo' => 'Tribunal de Valdemar',
            'punto' => 'Tiene un juicio en febrero.', 'notas_internas' => 'El testigo duda',
        ]);
        Expediente::factory()->for($cliente)->create(['titulo' => 'Divorcio']);
        $this->pendiente(TipoPendiente::Vista, 'Ojo, vamos flojos de pruebas', '2027-02-18', '10:15');
        $this->pendiente(TipoPendiente::Pedir, 'DNI original');
        $this->pendiente(TipoPendiente::Plazo, 'Pedir testigos', '2027-02-04');
        $this->pendiente(TipoPendiente::Tarea, 'Revisar jurisprudencia', '2027-01-10');
        $this->pendiente(TipoPendiente::Promesa, 'Mandarle la demanda', '2026-12-28');

        $nota = new Anotacion(['tipo' => 'llamada', 'texto' => 'Está muy nerviosa', 'fecha' => now()]);
        $this->expediente->anotaciones()->save($nota);
    }

    private function pendiente(TipoPendiente $tipo, string $texto, ?string $fecha = null, ?string $hora = null): Pendiente
    {
        return $this->expediente->pendientes()->create(['tipo' => $tipo, 'texto' => $texto, 'fecha' => $fecha, 'hora' => $hora]);
    }

    private function crearEnlace(): string
    {
        $this->post("/expedientes/{$this->expediente->id}/enlace")->assertRedirect();

        return '/asunto/'.Enlace::sole()->clave;
    }

    public function test_el_cliente_ve_lo_suyo_sin_entrar(): void
    {
        $enlace = $this->crearEnlace();
        $this->post('/salir');

        $this->get($enlace)->assertOk()->assertSeeInOrder([
            'Marta Rueda', 'Despido', 'Talleres Lomar', 'Con fecha de juicio', 'Ahora',
            'jueves 18 de febrero de 2027', '10:15', 'Tribunal de Valdemar', 'DNI original', 'Tiene un juicio en febrero.',
        ]);
    }

    public function test_el_cliente_no_ve_nada_interno(): void
    {
        $this->pendiente(TipoPendiente::Pedir, 'Contrato entregado')->forceFill(['hecho_el' => now()])->save();
        $pagina = $this->get($this->crearEnlace())->assertOk();

        foreach ([
            'El testigo duda', 'vamos flojos', 'Está muy nerviosa', 'Pedir testigos', 'Revisar jurisprudencia', 'Mandarle la demanda', 'Contrato entregado',
            'Letrada Secreta', '00000014Z', '600 000 014', 'marta@ejemplo.test', 'Calle Inventada', 'Prefiere por la tarde', 'Divorcio', $this->expediente->numero,
        ] as $interno) {
            $pagina->assertDontSee($interno);
        }
    }

    public function test_la_clave_no_se_puede_adivinar_ni_se_guarda_copia_de_la_pagina(): void
    {
        $enlace = $this->crearEnlace();

        $this->assertMatchesRegularExpression('#^/asunto/[A-Za-z0-9]{40}$#', $enlace);
        $respuesta = $this->get($enlace);
        $this->assertStringContainsString('no-store', $respuesta->headers->get('Cache-Control'));
        $this->assertSame([], $respuesta->headers->getCookies()); // Sin cookies: solo se mira.
        $respuesta->assertSee('noindex');

        foreach (["/asunto/{$this->expediente->id}", '/asunto/'.str_repeat('a', 40)] as $falso) {
            $this->get($falso)->assertNotFound();
        }
    }

    public function test_el_enlace_caduca_y_se_puede_anular(): void
    {
        $enlace = $this->crearEnlace();

        $this->travelTo('2027-03-28 12:00');
        $this->get($enlace)->assertNotFound()->assertSee('Este enlace ya no funciona')->assertDontSee('Marta');
        $this->get("/expedientes/{$this->expediente->id}")->assertSee('ha caducado');

        $this->travelTo('2026-12-28 12:00');
        $this->delete("/expedientes/{$this->expediente->id}/enlace")->assertRedirect();
        $this->get($enlace)->assertNotFound();
    }

    public function test_un_enlace_nuevo_anula_el_anterior(): void
    {
        $viejo = $this->crearEnlace();
        $nuevo = $this->crearEnlace();

        $this->get($viejo)->assertNotFound();
        $this->get($nuevo)->assertOk();
    }

    public function test_las_citas_pasadas_no_salen(): void
    {
        $enlace = $this->crearEnlace();
        $this->travelTo('2027-02-18 18:00');
        $this->get($enlace)->assertSee('18 de febrero');

        $this->travelTo('2027-02-19 09:00');
        $this->get($enlace)->assertDontSee('18 de febrero')->assertSee('No tiene ninguna cita');
    }

    public function test_al_colgar_se_ofrece_enviar_el_resumen_una_sola_vez(): void
    {
        $this->post("/clientes/{$this->expediente->cliente_id}/llamada", ['expediente_id' => $this->expediente->id, 'texto' => 'Pregunta la hora.']);

        $ficha = "/expedientes/{$this->expediente->id}";
        $this->get($ficha)->assertOk()->assertSee('¿Le mandas el resumen por escrito?');
        $this->get($ficha)->assertOk()->assertDontSee('¿Le mandas el resumen por escrito?')->assertSee('Resumen para el cliente');
    }

    public function test_el_abogado_lo_ve_antes_como_el_cliente(): void
    {
        $this->get("/expedientes/{$this->expediente->id}/como-cliente")->assertOk()->assertSee('DNI original')->assertSee('Así lo verá el cliente')->assertDontSee('El testigo duda');
        $this->assertSame(0, Enlace::count());
    }

    public function test_sin_entrar_no_se_crean_ni_se_anulan_enlaces(): void
    {
        $this->crearEnlace();
        $this->post('/salir');

        $this->post("/expedientes/{$this->expediente->id}/enlace")->assertRedirect('/entrar');
        $this->delete("/expedientes/{$this->expediente->id}/enlace")->assertRedirect('/entrar');
        $this->get("/expedientes/{$this->expediente->id}/como-cliente")->assertRedirect('/entrar');
        $this->assertSame(1, Enlace::count());
    }

    public function test_si_falta_apuntar_el_juicio_no_se_contradice_y_avisa_al_abogado(): void
    {
        $this->get("/expedientes/{$this->expediente->id}")->assertDontSee('falta apuntar el día');
        Pendiente::where('tipo', TipoPendiente::Vista)->delete();

        $this->get("/expedientes/{$this->expediente->id}")->assertSee('falta apuntar el día');
        $this->get("/expedientes/{$this->expediente->id}/como-cliente")->assertSee('Su abogado le dirá el día y la hora')->assertDontSee('No tiene ninguna cita');
    }
}
