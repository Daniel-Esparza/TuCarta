<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Horario;
use App\Models\Negocio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginSocialEnPedidoTest extends TestCase
{
    use RefreshDatabase;

    private Negocio $pizzeria;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->pizzeria = Negocio::where('subdominio', 'pizza-nova')->firstOrFail();

        // Abierto todos los días, para que la prueba no dependa de la hora.
        Horario::withoutGlobalScopes()->where('negocio_id', $this->pizzeria->id)->delete();
        foreach (range(1, 7) as $dia) {
            Horario::create([
                'negocio_id' => $this->pizzeria->id,
                'dia_semana' => $dia,
                'hora_apertura' => '00:00:00',
                'hora_cierre' => '23:59:59',
            ]);
        }
    }

    private function url(string $ruta = '/pedido'): string
    {
        return 'http://pizza-nova.'.config('tucarta.dominio').$ruta;
    }

    public function test_sin_llaves_configuradas_no_se_muestran_los_botones(): void
    {
        config(['services.google.client_id' => null, 'services.facebook.client_id' => null]);

        $this->get($this->url())
            ->assertOk()
            ->assertDontSee('Continuar con Google')
            ->assertDontSee('Continuar con Facebook')
            ->assertSee('Inicia sesión');
    }

    public function test_un_invitado_ve_los_botones_de_login_social(): void
    {
        config(['services.google.client_id' => 'id-de-prueba', 'services.facebook.client_id' => 'id-de-prueba']);

        $this->get($this->url())
            ->assertOk()
            ->assertSee('Continuar con Google')
            ->assertSee('Continuar con Facebook');
    }

    public function test_un_cliente_con_sesion_no_ve_los_botones(): void
    {
        $cliente = Usuario::factory()->create([
            'rol' => Rol::Cliente,
            'negocio_id' => null,
        ]);

        $this->actingAs($cliente)
            ->get($this->url())
            ->assertOk()
            ->assertDontSee('Continuar con Google');
    }

    public function test_el_aviso_de_la_sesion_se_muestra_en_la_confirmacion(): void
    {
        $this->withSession(['aviso' => 'No se pudo iniciar sesión. Puedes seguir como invitado.'])
            ->get($this->url())
            ->assertOk()
            ->assertSee('No se pudo iniciar sesión');
    }
}