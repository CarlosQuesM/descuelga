<?php

namespace Tests\Feature;

use App\Enums\EstadoExpediente;
use App\Enums\Jurisdiccion;
use App\Enums\TipoPendiente;
use App\Lectura\LectorPdf;
use App\Models\Anotacion;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\Pendiente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DatosDePruebaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['demo.email' => 'demo@ejemplo.test', 'demo.password' => 'clave-de-prueba']);
    }

    private function cargar(string $dia): void
    {
        $this->travelTo($dia);
        $this->seed();
        $this->actingAs(User::firstWhere('email', 'demo@ejemplo.test'));
    }

    #[TestWith(['2026-12-28 10:00'])]
    #[TestWith(['2027-01-02 10:00'])]
    public function test_vence_pronto_tiene_contenido_durante_un_mes(string $dia): void
    {
        $this->cargar($dia);
        $this->assertSame(0, Pendiente::whereDate('fecha', '<', today())->count());

        foreach ([0, 7, 14, 21, 28] as $dias) {
            $this->travelTo(now()->parse($dia)->addDays($dias));
            $this->assertGreaterThan(0, Pendiente::whereDate('fecha', '>=', today())->whereDate('fecha', '<=', today()->addDays(7))->count(), "A los {$dias} días");
        }
    }

    public function test_ningun_pendiente_cae_en_fin_de_semana_ni_en_festivo(): void
    {
        $this->cargar('2026-12-30 10:00');

        Pendiente::whereNotNull('fecha')->get()->each(fn ($pendiente) => $this->assertFalse($pendiente->fecha->isWeekend() || $pendiente->fecha->format('m-d') === '01-06', $pendiente->texto));
    }

    public function test_ninguna_notificacion_se_sube_en_navidad(): void
    {
        $this->cargar('2026-12-29 10:00');

        $this->assertSame('2026-12-24', Documento::where('nombre', 'Citación a juicio')->sole()->created_at->toDateString());
        $this->assertSame('2026-12-28', Documento::where('nombre', 'Requerimiento del Ayuntamiento')->sole()->created_at->toDateString());
    }

    public function test_la_citacion_de_marta_espera_a_que_la_lea_la_ia(): void
    {
        $this->cargar('2026-12-28 10:00');

        $despido = Expediente::where('titulo', 'Despido')->sole();
        $this->assertTrue($despido->documentos()->where('nombre', 'Citación a juicio')->sole()->sePuedeLeer());
        $this->assertSame(0, $despido->pendientes()->where('tipo', TipoPendiente::Vista)->count());
        $this->assertStringContainsString('Falta que el juzgado ponga fecha', $despido->punto);
    }

    public function test_lo_que_se_le_cuenta_a_martin_coincide_con_su_pendiente(): void
    {
        $this->cargar('2026-12-28 10:00');

        $obras = Expediente::where('titulo', 'Obras mal hechas')->sole();
        $audiencia = $obras->pendientes()->where('tipo', TipoPendiente::Vista)->sole();
        $this->assertStringContainsString($audiencia->fecha->locale('es')->translatedFormat('j \d\e F'), $obras->punto);
    }

    public function test_todas_las_pantallas_se_abren_y_los_documentos_se_leen(): void
    {
        $this->cargar('2026-12-28 10:00');

        $this->get('/')->assertOk()->assertSeeInOrder(['Sin revisar', 'Citación a juicio', 'subido por Sara Molina (administración) el', 'Requerimiento del Ayuntamiento', 'Vence pronto', 'Últimos expedientes', 'Despido', 'Marta Rueda']);
        Cliente::all()->each(fn ($cliente) => $this->get("/clientes/{$cliente->id}")->assertOk() && $this->get("/clientes/{$cliente->id}/llamada")->assertOk());
        Expediente::all()->each(fn ($expediente) => $this->get("/expedientes/{$expediente->id}")->assertOk() && $this->get("/expedientes/{$expediente->id}/como-cliente")->assertOk());
        Documento::all()->each(fn ($documento) => $this->assertStringContainsString('FICTICIO', LectorPdf::leer($documento)[0]));
    }

    public function test_hay_un_ejemplo_de_cada_jurisdiccion_y_de_cada_fase(): void
    {
        $this->cargar('2026-12-28 10:00');

        foreach (Jurisdiccion::cases() as $jurisdiccion) {
            $this->assertTrue(Expediente::where('jurisdiccion', $jurisdiccion)->exists(), $jurisdiccion->etiqueta());
        }

        foreach (EstadoExpediente::cases() as $estado) {
            $this->assertTrue(Expediente::where('estado', $estado)->exists(), $estado->etiqueta());
        }
    }

    public function test_cargarlos_dos_veces_no_duplica_nada(): void
    {
        $this->cargar('2026-12-28 10:00');
        $antes = [Cliente::count(), Expediente::count(), Documento::count(), Pendiente::count(), Anotacion::count()];

        $this->seed();

        $this->assertSame($antes, [Cliente::count(), Expediente::count(), Documento::count(), Pendiente::count(), Anotacion::count()]);
    }

    public function test_las_fichas_de_ejemplo_cumplen_las_reglas_del_formulario(): void
    {
        $this->cargar('2026-12-28 10:00');

        foreach (Cliente::all() as $cliente) {
            $this->put("/clientes/{$cliente->id}", $cliente->only('nombre', 'nif', 'telefono', 'correo', 'direccion', 'notas') + ['tipo' => $cliente->tipo->value])->assertSessionHasNoErrors();
        }
    }
}
