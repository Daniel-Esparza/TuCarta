<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Horario;
use App\Models\Item;
use App\Models\Negocio;
use App\Models\Pedido;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CuentaClienteTest extends TestCase
{
    use RefreshDatabase;

    private function raiz(string $ruta = '/'): string
    {
        return 'http://'.config('tucarta.dominio').$ruta;
    }

    private function menu(string $ruta = '/'): string
    {
        return 'http://pizza-nova.'.config('tucarta.dominio').$ruta;
    }

    private function datos(array $extra = []): array
    {
        return $extra + [
            'nombre' => 'Lucía',
            'email' => 'Lucia@Correo.com',
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
            'volver' => $this->menu('/pedido'),
        ];
    }

    public function test_el_registro_crea_una_cuenta_de_cliente_sin_negocio_y_regresa_al_menu(): void
    {
        $this->get($this->raiz('/registro?volver='.urlencode($this->menu('/pedido'))))->assertOk()->assertSee('Crea tu cuenta');

        $this->post($this->raiz('/registro'), $this->datos())
            ->assertRedirect($this->menu('/pedido'))
            ->assertSessionHas('aviso_exito');

        $cliente = Usuario::where('email', 'lucia@correo.com')->firstOrFail();
        $this->assertSame(Rol::Cliente, $cliente->rol);
        $this->assertNull($cliente->negocio_id);
        $this->assertNotSame('secreto123', $cliente->password);
        $this->assertAuthenticatedAs($cliente);
    }

    public function test_un_correo_repetido_o_contrasenas_distintas_dan_error_por_campo(): void
    {
        Usuario::factory()->create(['email' => 'lucia@correo.com']);

        $this->post($this->raiz('/registro'), $this->datos())->assertSessionHasErrors('email');
        $this->post($this->raiz('/registro'), $this->datos([
            'email' => 'otra@correo.com',
            'password_confirmation' => 'distinta123',
        ]))->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_un_destino_externo_se_ignora(): void
    {
        $this->post($this->raiz('/registro'), $this->datos(['volver' => 'https://sitio-malo.com/robar']))
            ->assertRedirect($this->raiz('/'));
    }

    public function test_el_registro_no_existe_en_la_direccion_de_un_negocio(): void
    {
        $this->get($this->menu('/registro'))->assertNotFound();
    }

    public function test_el_cliente_inicia_sesion_y_vuelve_a_donde_estaba(): void
    {
        $cliente = Usuario::factory()->create(['email' => 'lucia@correo.com', 'password' => 'secreto123', 'estado' => 'activo']);
        $login = 'http://auth.'.config('tucarta.dominio').'/';

        $this->get($login.'?volver='.urlencode($this->menu('/pedido')))->assertOk();

        $this->post($login, ['email' => 'lucia@correo.com', 'password' => 'secreto123'])
            ->assertRedirect($this->menu('/pedido'));

        $this->assertAuthenticatedAs($cliente);
    }

    public function test_al_cerrar_sesion_el_cliente_se_queda_en_el_menu(): void
    {
        $cliente = Usuario::factory()->create();

        $this->actingAs($cliente)
            ->from($this->menu('/'))
            ->post('http://auth.'.config('tucarta.dominio').'/salir')
            ->assertRedirect($this->menu('/'));

        $this->assertGuest();
    }

    public function test_el_pedido_de_un_cliente_queda_ligado_a_su_cuenta_y_con_su_nombre(): void
    {
        $this->seed();
        $pizzeria = Negocio::where('subdominio', 'pizza-nova')->firstOrFail();
        Horario::withoutGlobalScopes()->where('negocio_id', $pizzeria->id)->delete();
        foreach (range(1, 7) as $dia) {
            Horario::create(['negocio_id' => $pizzeria->id, 'dia_semana' => $dia, 'hora_apertura' => '00:00:00', 'hora_cierre' => '23:59:59']);
        }
        $refresco = Item::withoutGlobalScopes()->where('nombre', 'Refresco 600 ml')->firstOrFail();
        $cliente = Usuario::factory()->create(['nombre' => 'Lucía']);

        $this->actingAs($cliente)->get($this->menu('/pedido'))
            ->assertOk()
            ->assertSee('Pides como')
            ->assertSee('value="Lucía"', false);

        $this->actingAs($cliente)->post($this->menu('/pedido'), [
            'cliente_nombre' => 'Lucía',
            'tipo_entrega' => 'para_llevar',
            'carrito' => json_encode([['item_id' => $refresco->id, 'cantidad' => 1, 'opciones' => []]]),
        ])->assertRedirect();

        $this->assertSame($cliente->id, Pedido::withoutGlobalScopes()->latest('id')->first()->cliente_id);
    }

    public function test_el_encabezado_saluda_al_cliente_en_vez_de_mostrar_mi_panel(): void
    {
        $this->seed();
        $cliente = Usuario::factory()->create(['nombre' => 'Lucía']);

        $this->actingAs($cliente)->get($this->menu('/'))
            ->assertOk()
            ->assertSee('Hola, Lucía')
            ->assertDontSee('Mi panel');
    }
}
