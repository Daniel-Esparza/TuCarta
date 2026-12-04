<?php

namespace Tests\Feature;

use App\Enums\ClavePermiso;
use App\Enums\EstadoPedido;
use App\Enums\TipoEntrega;
use App\Models\Categoria;
use App\Models\Item;
use App\Models\Negocio;
use App\Models\Pedido;
use App\Models\Usuario;
use App\Support\NegocioActual;
use Database\Seeders\PermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Empleados con acceso real a pedidos y agotados, aviso de negocio cerrado
 * para el cliente y métricas contadas en la hora del negocio.
 */
class AjustesFinalesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
    }

    private function url(Negocio $negocio, string $ruta): string
    {
        return 'http://'.$negocio->subdominio.'.'.config('tucarta.dominio').$ruta;
    }

    private function duenoDe(Negocio $negocio): Usuario
    {
        $dueno = Usuario::factory()->deNegocio($negocio)->create();
        $dueno->otorgarPermisosDeDueno();

        return $dueno;
    }

    private function producto(Negocio $negocio, string $nombre = 'Taco al pastor'): Item
    {
        $categoria = Categoria::create(['nombre' => 'Tacos', 'negocio_id' => $negocio->id]);

        return Item::create([
            'categoria_id' => $categoria->id,
            'nombre' => $nombre,
            'precio' => 22,
            'disponible_hoy' => true,
            'negocio_id' => $negocio->id,
        ]);
    }

    private function empleadoCreadoPorElDueno(Negocio $negocio): Usuario
    {
        $this->actingAs($this->duenoDe($negocio))->post($this->url($negocio, '/panel/equipo'), [
            'nombre' => 'Maria',
            'apellidos' => 'Lopez',
            'email' => 'maria@example.com',
            'telefono_whatsapp' => '+52 55 1234 5678',
            'password' => '12345678',
        ])->assertRedirect();

        auth()->logout();

        return Usuario::where('email', 'maria@example.com')->firstOrFail();
    }

    public function test_un_empleado_nuevo_puede_abrir_la_bandeja_de_pedidos(): void
    {
        $negocio = Negocio::factory()->create();
        $empleado = $this->empleadoCreadoPorElDueno($negocio);

        $this->assertTrue($empleado->tienePermiso(ClavePermiso::VerPedidos));
        $this->actingAs($empleado)->get($this->url($negocio, '/panel/pedidos'))->assertOk();
        $this->actingAs($empleado)->get($this->url($negocio, '/panel'))->assertSee('Disponibilidad de hoy');
    }

    public function test_el_empleado_marca_agotado_desde_su_pantalla(): void
    {
        $negocio = Negocio::factory()->create();
        $producto = $this->producto($negocio);
        $empleado = $this->empleadoCreadoPorElDueno($negocio);

        $this->actingAs($empleado)->get($this->url($negocio, '/panel/disponibilidad'))
            ->assertOk()
            ->assertSee('Disponibilidad de hoy')
            ->assertSee('Taco al pastor');

        $this->actingAs($empleado)
            ->patchJson($this->url($negocio, '/panel/productos/'.$producto->id.'/disponibilidad'))
            ->assertOk()->assertExactJson(['disponible' => false]);
    }

    public function test_sin_el_permiso_no_entra_a_disponibilidad(): void
    {
        $negocio = Negocio::factory()->create();
        $sinPermisos = Usuario::factory()->deNegocio($negocio)->create();

        $this->actingAs($sinPermisos)->get($this->url($negocio, '/panel/disponibilidad'))->assertForbidden();
        $this->actingAs($sinPermisos)->get($this->url($negocio, '/panel'))->assertDontSee('Disponibilidad de hoy');
    }

    public function test_fuera_de_horario_el_cliente_ve_un_aviso_claro(): void
    {
        $negocio = Negocio::factory()->create(['nombre' => 'Tacos Juan']);

        $this->get($this->url($negocio, '/pedido'))
            ->assertForbidden()
            ->assertSee('Tacos Juan está cerrado en este momento')
            ->assertSee('fuera de su horario')
            ->assertSee('Ver el menú y el horario')
            ->assertDontSee('pide el permiso');
    }

    public function test_con_cierre_temporal_el_aviso_lo_explica(): void
    {
        $negocio = Negocio::factory()->create(['nombre' => 'Tacos Juan', 'cerrado_temporal' => true]);

        $this->get($this->url($negocio, '/pedido'))
            ->assertForbidden()
            ->assertSee('cerró temporalmente');
    }

    public function test_las_metricas_cuentan_los_dias_en_la_hora_del_negocio(): void
    {
        $negocio = Negocio::factory()->create(['zona_horaria' => 'America/Mexico_City']);
        app(NegocioActual::class)->establecer($negocio);

        // 30 de noviembre a las 20:41 en el negocio = 1 de diciembre a las 02:41 UTC.
        $pedido = Pedido::create([
            'folio' => 'NOCHE1',
            'cliente_nombre' => 'Cliente',
            'tipo_entrega' => TipoEntrega::EnSitio,
            'total' => 172,
            'estado' => EstadoPedido::Recibido,
        ]);
        $pedido->forceFill(['created_at' => Carbon::parse('2026-11-30 20:41', 'America/Mexico_City')->utc()])->save();

        $dueno = $this->duenoDe($negocio);

        $this->actingAs($dueno)->get($this->url($negocio, '/panel/metricas?desde=2026-11-30&hasta=2026-11-30'))
            ->assertOk()->assertViewHas('totalPedidos', 1);
        $this->actingAs($dueno)->get($this->url($negocio, '/panel/metricas?desde=2026-12-01&hasta=2026-12-01'))
            ->assertOk()->assertViewHas('totalPedidos', 0);
    }

    public function test_la_lista_de_negocios_muestra_la_fecha_local(): void
    {
        $negocio = Negocio::factory()->create(['zona_horaria' => 'America/Mexico_City']);
        $negocio->forceFill(['created_at' => Carbon::parse('2026-11-30 20:00', 'America/Mexico_City')->utc()])->save();

        $admin = Usuario::factory()->administrador()->create();
        $admin->otorgarPermiso(ClavePermiso::GestionarNegocios);

        $this->actingAs($admin)
            ->get('http://auth.'.config('tucarta.dominio').'/panel/negocios')
            ->assertOk()
            ->assertSee('30/11/2026')
            ->assertSee('Dirección web');
    }
}
