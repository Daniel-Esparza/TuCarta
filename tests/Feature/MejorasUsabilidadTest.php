<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Enums\TipoEntrega;
use App\Models\Negocio;
use App\Models\Pedido;
use App\Models\PedidoEstadoHistorial;
use App\Models\PedidoItem;
use App\Models\Usuario;
use Database\Seeders\PermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class MejorasUsabilidadTest extends TestCase
{
    use RefreshDatabase;

    private function pedido(Negocio $negocio, EstadoPedido $estado, TipoEntrega $tipo = TipoEntrega::EnSitio): Pedido
    {
        $pedido = Pedido::create([
            'negocio_id' => $negocio->id,
            'folio' => 'MEJ123',
            'cliente_nombre' => 'Zoila Mendoza',
            'tipo_entrega' => $tipo,
            'direccion_entrega' => $tipo === TipoEntrega::Domicilio ? 'Calle Secreta 123' : null,
            'total' => '44.00',
            'estado' => $estado,
        ]);
        PedidoItem::create([
            'pedido_id' => $pedido->id, 'negocio_id' => $negocio->id, 'nombre_item' => 'Taco al pastor',
            'precio_unitario' => '22.00', 'cantidad' => 2, 'subtotal' => '44.00',
        ]);
        PedidoEstadoHistorial::create(['pedido_id' => $pedido->id, 'negocio_id' => $negocio->id, 'estado_nuevo' => EstadoPedido::Recibido]);

        return $pedido;
    }

    public function test_un_403_explica_que_paso_con_el_diseno_de_tucarta(): void
    {
        $this->seed(PermisosSeeder::class);
        $negocio = Negocio::factory()->create();
        $empleado = Usuario::factory()->deNegocio($negocio)->create();

        $this->actingAs($empleado)
            ->get('http://'.$negocio->subdominio.'.'.config('tucarta.dominio').'/panel/pedidos')
            ->assertForbidden()
            ->assertSee('No tienes acceso a esta sección')
            ->assertSee('pide el permiso al dueño del negocio')
            ->assertSee('Ir a mi inicio');
    }

    public function test_el_seguimiento_muestra_avance_productos_y_estados_con_nombre_legible(): void
    {
        RateLimiter::clear('seguimiento');
        $negocio = Negocio::factory()->create(['nombre' => 'Tacos Mejora']);
        $pedido = $this->pedido($negocio, EstadoPedido::Listo, TipoEntrega::Domicilio);

        $this->get('http://'.$negocio->subdominio.'.'.config('tucarta.dominio').'/seguimiento/'.$pedido->folio)
            ->assertOk()
            ->assertSee('Tacos Mejora')
            ->assertSee('Listo')
            ->assertSee('Paso 4 de 6')
            ->assertSee('2 × Taco al pastor')
            ->assertSee('$44.00')
            ->assertDontSee('Calle Secreta 123')
            ->assertDontSee('Zoila Mendoza');
    }

    public function test_un_pedido_cancelado_lo_dice_claramente_en_el_seguimiento(): void
    {
        RateLimiter::clear('seguimiento');
        $negocio = Negocio::factory()->create();
        $pedido = $this->pedido($negocio, EstadoPedido::Cancelado);

        $this->get('http://'.$negocio->subdominio.'.'.config('tucarta.dominio').'/seguimiento/'.$pedido->folio)
            ->assertOk()
            ->assertSee('Este pedido fue cancelado');
    }

    public function test_las_paginas_publicas_tienen_pie_con_privacidad_y_consulta_de_pedido(): void
    {
        $negocio = Negocio::factory()->create();

        $this->get('http://'.$negocio->subdominio.'.'.config('tucarta.dominio').'/')
            ->assertOk()
            ->assertSee('Consulta tu pedido')
            ->assertSee('Privacidad')
            ->assertSee('Saltar al contenido');
    }

    public function test_la_paginacion_y_las_validaciones_hablan_espanol(): void
    {
        app()->setLocale('es');

        $this->assertSame('Siguiente &raquo;', __('pagination.next'));
        $this->assertSame('Mostrando', __('Showing'));
        $this->assertSame('Correo es obligatorio.', __('validation.required', ['attribute' => __('validation.attributes.email')]));
    }
}
