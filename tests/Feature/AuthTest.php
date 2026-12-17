<?php

namespace Tests\Feature;

use App\Models\User;

class AuthTest extends WebpayTestCase
{
    public function test_muestra_el_formulario_de_login(): void
    {
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión')->assertSee('admin@ejemplo.cl');
    }

    public function test_un_cliente_inicia_sesion(): void
    {
        $user = User::factory()->create(['email' => 'camila@ejemplo.cl', 'password' => 'password']);

        $this->post('/login', ['email' => 'camila@ejemplo.cl', 'password' => 'password'])
            ->assertRedirect(route('products.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_el_administrador_entra_al_panel(): void
    {
        User::factory()->create(['email' => 'admin@ejemplo.cl', 'password' => 'password', 'is_admin' => true]);

        $this->post('/login', ['email' => 'admin@ejemplo.cl', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_rechaza_una_contrasena_incorrecta(): void
    {
        User::factory()->create(['email' => 'camila@ejemplo.cl', 'password' => 'password']);

        $this->from('/login')->post('/login', ['email' => 'camila@ejemplo.cl', 'password' => 'otra'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_un_invitado_no_puede_ver_ordenes(): void
    {
        $this->get('/ordenes')->assertRedirect('/login');
    }
}
