<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        return User::factory()->create([
            'email' => 'abogada@ejemplo.test',
            'password' => 'clave-de-prueba',
        ]);
    }

    public function test_sin_entrar_se_redirige_a_la_pantalla_de_acceso(): void
    {
        $this->get('/')->assertRedirect('/entrar');
        $this->get('/entrar')->assertOk()->assertSee('Correo electrónico');
    }

    public function test_se_entra_con_el_usuario_y_la_contrasena_correctos(): void
    {
        $usuario = $this->usuario();

        $this->post('/entrar', ['email' => 'abogada@ejemplo.test', 'password' => 'clave-de-prueba'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($usuario);
        $this->get('/')->assertOk()->assertSee($usuario->name);
    }

    public function test_el_correo_admite_mayusculas_y_espacios(): void
    {
        $usuario = $this->usuario();

        $this->post('/entrar', ['email' => ' Abogada@Ejemplo.TEST ', 'password' => 'clave-de-prueba']);

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_una_contrasena_incorrecta_no_entra_y_se_explica_en_espanol(): void
    {
        $this->usuario();

        $this->post('/entrar', ['email' => 'abogada@ejemplo.test', 'password' => 'otra'])
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);

        $this->assertGuest();
    }

    public function test_los_campos_vacios_se_explican_en_espanol(): void
    {
        $this->post('/entrar', [])->assertSessionHasErrors([
            'email' => 'Falta el correo electrónico.',
            'password' => 'Falta la contraseña.',
        ]);
    }

    public function test_tras_cinco_fallos_hay_que_esperar_aunque_la_contrasena_sea_buena(): void
    {
        $this->usuario();

        foreach (range(1, 5) as $intento) {
            $this->post('/entrar', ['email' => 'abogada@ejemplo.test', 'password' => 'mal']);
        }

        $this->post('/entrar', ['email' => 'abogada@ejemplo.test', 'password' => 'clave-de-prueba'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_se_puede_salir(): void
    {
        $this->actingAs($this->usuario())->post('/salir')->assertRedirect('/entrar');

        $this->assertGuest();
    }
}
