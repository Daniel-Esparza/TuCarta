<?php

namespace Tests\Feature;

use App\Enums\ClavePermiso;
use App\Enums\EstadoPedido;
use App\Enums\TipoEntrega;
use App\Models\Negocio;
use App\Models\Pedido;
use App\Models\PedidoEstadoHistorial;
use App\Models\PedidoItem;
use App\Models\Usuario;
use Database\Seeders\PermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PedidosBandejaEstadosTest extends TestCase
{
    use RefreshDatabase;

    private Negocio $negocio;

    private Usuario $dueno;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
        $this->negocio = Negocio::factory()->create(['zona_horaria' => 'America/Mexico_City']);
        $this->dueno = Usuario::factory()->deNegocio($this->negocio)->create();
        $this->dueno->otorgarPermisosDeDueno();
    }

    private function url(string $ruta = '/panel/pedidos'): string
    {
        return 'http://'.$this->negocio->subdominio.'.'.config('tucarta.dominio').$ruta;
    }

    private function pedido(string $folio, EstadoPedido $estado, string $fechaLocal = '2026-11-20 12:00', TipoEntrega $tipo = TipoEntrega::EnSitio): Pedido
    {
        $fecha = Carbon::parse($fechaLocal, 'America/Mexico_City')->utc();

        $pedido = new Pedido([
            'negocio_id' => $this->negocio->id,
            'folio' => $folio,
            'cliente_nombre' => 'Cliente de prueba',
            'tipo_entrega' => $tipo,
            'total' => '44.00',
            'estado' => $estado,
        ]);
        $pedido->timestamps = false;
        $pedido->forceFill(['created_at' => $fecha, 'updated_at' => $fecha])->save();

        PedidoItem::create([
            'pedido_id' => $pedido->id,
            'negocio_id' => $this->negocio->id,
            'nombre_item' => 'Taco al pastor',
            'precio_unitario' => '22.00',
            'cantidad' => 2,
            'subtotal' => '44.00',
        ]);

        PedidoEstadoHistorial::create([
            'pedido_id' => $pedido->id,
            'negocio_id' => $this->negocio->id,
            'estado_nuevo' => $estado,
        ]);

        return $pedido;
    }

    public function test_la_bandeja_cuenta_los_pedidos_de_cada_estado(): void
    {
        $this->pedido('RECIB1', EstadoPedido::Recibido);
        $this->pedido('RECIB2', EstadoPedido::Recibido);
        $this->pedido('LISTO1', EstadoPedido::Listo);

        $this->actingAs($this->dueno)->get($this->url())
            ->assertOk()
            ->assertSee('data-estado="todos" data-total="3"', false)
            ->assertSee('data-estado="recibido" data-total="2"', false)
            ->assertSee('data-estado="listo" data-total="1"', false)
            ->assertDontSee('data-estado="cancelado"', false);
    }

    public function test_los_conteos_respetan_las_fechas_y_conservan_el_filtro(): void
    {
        $this->pedido('DENTRO', EstadoPedido::Recibido, '2026-11-11 12:00');
        $this->pedido('FUERA1', EstadoPedido::Recibido, '2026-11-20 12:00');

        $this->actingAs($this->dueno)->get($this->url('/panel/pedidos?desde=2026-11-10&hasta=2026-11-12'))
            ->assertSee('data-estado="recibido" data-total="1"', false)
            ->assertSee('desde=2026-11-10&amp;hasta=2026-11-12&amp;estado=recibido', false);
    }

    public function test_cada_fila_ofrece_el_siguiente_paso_y_lo_aplica(): void
    {
        $pedido = $this->pedido('AVANZA', EstadoPedido::EnPreparacion);

        $this->actingAs($this->dueno)->get($this->url())
            ->assertSee('Pasar a Listo');

        $this->actingAs($this->dueno)
            ->from($this->url())
            ->patch($this->url('/panel/pedidos/'.$pedido->id.'/estado'), ['estado' => 'listo'])
            ->assertRedirect($this->url())
            ->assertSessionHas('status');

        $this->assertSame(EstadoPedido::Listo, $pedido->fresh()->estado);

        $this->actingAs($this->dueno)->get($this->url())
            ->assertSee('Pasar a Entregado')
            ->assertSee('El pedido pasó a «Listo».');
    }

    public function test_un_pedido_terminado_no_ofrece_cambios(): void
    {
        $this->pedido('TERMIN', EstadoPedido::Entregado);

        $this->actingAs($this->dueno)->get($this->url())
            ->assertSee('Sin cambios pendientes')
            ->assertDontSee('Pasar a ');
    }

    public function test_sin_permiso_de_avanzar_no_aparece_la_columna_de_siguiente_paso(): void
    {
        $this->pedido('SOLOVE', EstadoPedido::Recibido);
        $empleado = Usuario::factory()->deNegocio($this->negocio)->create();
        $empleado->otorgarPermiso(ClavePermiso::VerPedidos, $this->negocio);

        $this->actingAs($empleado)->get($this->url())
            ->assertOk()
            ->assertSee('SOLOVE')
            ->assertDontSee('Siguiente paso')
            ->assertDontSee('Pasar a ');
    }

    public function test_el_panel_avisa_cuantos_pedidos_estan_por_atender(): void
    {
        $this->pedido('NUEVO1', EstadoPedido::Recibido);
        $this->pedido('NUEVO2', EstadoPedido::Recibido);
        $this->pedido('LISTO2', EstadoPedido::Listo);

        $this->actingAs($this->dueno)->get($this->url('/panel'))
            ->assertOk()
            ->assertSee('2 por atender');
    }
}
