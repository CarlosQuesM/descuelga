<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class UsuarioDePruebaTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_el_usuario_con_los_datos_del_entorno_y_se_puede_repetir(): void
    {
        config(['demo.email' => 'Demo@ejemplo.test', 'demo.password' => 'clave-de-prueba']);

        $this->seed();
        $this->seed();

        $usuario = User::sole();
        $this->assertSame('demo@ejemplo.test', $usuario->email);
        $this->assertTrue(Hash::check('clave-de-prueba', $usuario->password));

        // Los datos ficticios tampoco se duplican, y sus archivos se abren.
        $this->assertSame(3, Cliente::count());
        $this->assertSame(4, Expediente::count());
        $this->assertStringStartsWith('%PDF-', Documento::where('nombre', 'Demanda por despido')->sole()->contenido());
    }

    public function test_sin_contrasena_en_el_entorno_no_crea_nada(): void
    {
        config(['demo.email' => 'demo@ejemplo.test', 'demo.password' => null]);

        $this->expectException(RuntimeException::class);

        $this->seed();
    }
}
