<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\FacebookProvider;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as ProveedorUsuario;
use Mockery;
use Tests\TestCase;

class SocialAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    private function dominio(): string
    {
        return config('tucarta.dominio');
    }

    private function datosVerificados(): ProveedorUsuario
    {
        $datos = new ProveedorUsuario;
        $datos->map(['id' => 'g-123', 'name' => 'Ana', 'email' => 'ana@example.com']);
        $datos->setRaw(['email_verified' => true]);

        return $datos;
    }

    private function googleFalso(): GoogleProvider
    {
        $proveedor = Mockery::mock(GoogleProvider::class);
        Socialite::shouldReceive('driver')->with('google')->andReturn($proveedor);

        return $proveedor;
    }

    public function test_redirigir_manda_a_google_y_guarda_a_donde_volver(): void
    {
        $proveedor = $this->googleFalso();
        $proveedor->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/fake'));

        $volver = 'http://ana.'.$this->dominio().'/carrito';

        $this->get('http://'.$this->dominio().'/auth/google/redirect?volver='.urlencode($volver))
            ->assertRedirect('https://accounts.google.com/fake');

        $this->assertSame($volver, session('social.volver'));
    }

    public function test_un_volver_a_otro_sitio_se_descarta(): void
    {
        $proveedor = $this->googleFalso();
        $proveedor->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/fake'));

        $this->get('http://'.$this->dominio().'/auth/google/redirect?volver='.urlencode('https://evil.com/robar'))
            ->assertRedirect('https://accounts.google.com/fake');

        $this->assertStringNotContainsString('evil.com', (string) session('social.volver'));
    }

    public function test_cancelar_regresa_al_negocio_con_aviso_y_no_inicia_sesion(): void
    {
        $volver = 'http://ana.'.$this->dominio().'/carrito';

        $this->withSession(['social.volver' => $volver])
            ->get('http://'.$this->dominio().'/auth/google/callback?error=access_denied')
            ->assertRedirect($volver)
            ->assertSessionHas('aviso');

        $this->assertGuest();
    }

    public function test_login_exitoso_crea_cliente_inicia_sesion_y_regresa_al_negocio(): void
    {
        $proveedor = $this->googleFalso();
        $proveedor->shouldReceive('user')->andReturn($this->datosVerificados());

        $volver = 'http://ana.'.$this->dominio().'/carrito';

        $this->withSession(['social.volver' => $volver])
            ->get('http://'.$this->dominio().'/auth/google/callback?code=abc&state=xyz')
            ->assertRedirect($volver);

        $this->assertAuthenticated();
        $this->assertSame(Rol::Cliente, Usuario::where('email', 'ana@example.com')->first()->rol);
    }

    public function test_correo_no_verificado_con_cuenta_existente_avisa_y_no_inicia_sesion(): void
    {
        Usuario::factory()->create([
            'email' => 'ana@example.com',
            'rol' => Rol::Cliente,
            'negocio_id' => null,
        ]);

        $noVerificado = new ProveedorUsuario;
        $noVerificado->map(['id' => 'g-123', 'name' => 'Ana', 'email' => 'ana@example.com']);
        $noVerificado->setRaw(['email_verified' => false]);

        $proveedor = $this->googleFalso();
        $proveedor->shouldReceive('user')->andReturn($noVerificado);

        $volver = 'http://ana.'.$this->dominio().'/carrito';

        $this->withSession(['social.volver' => $volver])
            ->get('http://'.$this->dominio().'/auth/google/callback?code=abc&state=xyz')
            ->assertRedirect($volver)
            ->assertSessionHas('aviso');

        $this->assertGuest();
    }

    public function test_facebook_sin_correo_avisa_y_no_inicia_sesion(): void
    {
        $proveedor = Mockery::mock(FacebookProvider::class);
        Socialite::shouldReceive('driver')->with('facebook')->andReturn($proveedor);

        $datos = new ProveedorUsuario;
        $datos->map(['id' => 'f-999', 'name' => 'Ana', 'email' => '']);
        $proveedor->shouldReceive('user')->andReturn($datos);

        $volver = 'http://ana.'.$this->dominio().'/carrito';

        $this->withSession(['social.volver' => $volver])
            ->get('http://'.$this->dominio().'/auth/facebook/callback?code=abc&state=xyz')
            ->assertRedirect($volver)
            ->assertSessionHas('aviso');

        $this->assertGuest();
    }
}