<?php

namespace Tests\Feature;

use App\Enums\ClavePermiso;
use App\Enums\EstadoPedido;
use App\Enums\TipoEntrega;
use App\Models\Negocio;
use App\Models\Pedido;
use App\Models\PedidoEstadoHistorial;
use App\Models\Usuario;
use Database\Seeders\PermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * US-21: estados del pedido, transiciones, historial y permisos.
 */
class EstadosPedidoTest extends TestCase
{
    use RefreshDatabase;

    private Negocio $negocio;

    private Usuario $dueno;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
        $this->negocio = Negocio::factory()->create();
        $this->dueno = Usuario::factory()->deNegocio($this->negocio)->create();
        $this->dueno->otorgarPermisosDeDueno();
    }

    private function base(Negocio $negocio): string
    {
        return 'http://'.$negocio->subdominio.'.'.config('tucarta.dominio').'/panel/pedidos';
    }

    private function crearPedido(Negocio $negocio, EstadoPedido $estado, TipoEntrega $tipo = TipoEntrega::EnSitio): Pedido
    {
        $pedido = Pedido::create([
            'negocio_id' => $negocio->id,
            'folio' => strtoupper(substr(md5(uniqid('', true)), 0, 6)),
            'cliente_nombre' => 'Cliente de prueba',
            'tipo_entrega' => $tipo,
            'total' => '0.00',
            'estado' => $estado,
        ]);

        DB::table('pedido_estado_historial')->insert([
            'pedido_id' => $pedido->id,
            'negocio_id' => $negocio->id,
            'estado_anterior' => null,
            'estado_nuevo' => $estado->value,
        ]);

        return $pedido;
    }

    private function cambiar(Usuario $usuario, Pedido $pedido, EstadoPedido $nuevo, ?Negocio $enNegocio = null)
    {
        return $this->actingAs($usuario)->patch(
            $this->base($enNegocio ?? $this->negocio).'/'.$pedido->id.'/estado',
            ['estado' => $nuevo->value]
        );
    }

    private function estadoEnBase(Pedido $pedido): string
    {
        return DB::table('pedidos')->where('id', $pedido->id)->value('estado');
    }

    public static function transicionesPermitidas(): array
    {
        return [
            'recibido a confirmado' => [EstadoPedido::Recibido, EstadoPedido::Confirmado, TipoEntrega::EnSitio],
            'recibido a en preparación' => [EstadoPedido::Recibido, EstadoPedido::EnPreparacion, TipoEntrega::EnSitio],
            'confirmado a en preparación' => [EstadoPedido::Confirmado, EstadoPedido::EnPreparacion, TipoEntrega::EnSitio],
            'en preparación a listo' => [EstadoPedido::EnPreparacion, EstadoPedido::Listo, TipoEntrega::EnSitio],
            'listo a entregado' => [EstadoPedido::Listo, EstadoPedido::Entregado, TipoEntrega::EnSitio],
            'listo a en camino (domicilio)' => [EstadoPedido::Listo, EstadoPedido::EnCamino, TipoEntrega::Domicilio],
            'en camino a entregado' => [EstadoPedido::EnCamino, EstadoPedido::Entregado, TipoEntrega::Domicilio],
        ];
    }

    public static function estadosCancelables(): array
    {
        return [
            'recibido' => [EstadoPedido::Recibido],
            'confirmado' => [EstadoPedido::Confirmado],
            'en preparación' => [EstadoPedido::EnPreparacion],
            'listo' => [EstadoPedido::Listo],
            'en camino' => [EstadoPedido::EnCamino],
        ];
    }

    public static function transicionesIncorrectas(): array
    {
        return [
            'recibido a entregado' => [EstadoPedido::Recibido, EstadoPedido::Entregado],
            'recibido a listo' => [EstadoPedido::Recibido, EstadoPedido::Listo],
            'confirmado a listo' => [EstadoPedido::Confirmado, EstadoPedido::Listo],
            'en preparación a recibido' => [EstadoPedido::EnPreparacion, EstadoPedido::Recibido],
            'listo a en preparación' => [EstadoPedido::Listo, EstadoPedido::EnPreparacion],
        ];
    }

    #[DataProvider('transicionesPermitidas')]
    public function test_cada_transicion_permitida_funciona(EstadoPedido $desde, EstadoPedido $hacia, TipoEntrega $tipo): void
    {
        $pedido = $this->crearPedido($this->negocio, $desde, $tipo);

        $this->cambiar($this->dueno, $pedido, $hacia)->assertSessionHasNoErrors();

        $this->assertSame($hacia->value, $this->estadoEnBase($pedido));
    }

    public function test_cada_cambio_se_registra_en_el_historial_con_estados_fecha_hora_y_usuario(): void
    {
        $pedido = $this->crearPedido($this->negocio, EstadoPedido::Recibido);

        $this->cambiar($this->dueno, $pedido, EstadoPedido::EnPreparacion)->assertSessionHasNoErrors();

        $fila = DB::table('pedido_estado_historial')
            ->where('pedido_id', $pedido->id)
            ->orderByDesc('id')
            ->first();

        $this->assertSame('recibido', $fila->estado_anterior);
        $this->assertSame('en_preparacion', $fila->estado_nuevo);
        $this->assertSame($this->dueno->id, (int) $fila->usuario_id);
        $this->assertSame($this->negocio->id, (int) $fila->negocio_id);
        // Fecha y hora del cambio (AAAA-MM-DD HH:MM:SS).
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', (string) $fila->created_at);
        $this->assertSame(2, DB::table('pedido_estado_historial')->where('pedido_id', $pedido->id)->count());
    }

    #[DataProvider('transicionesIncorrectas')]
    public function test_una_transicion_incorrecta_se_rechaza_y_no_cambia_nada(EstadoPedido $desde, EstadoPedido $hacia): void
    {
        $pedido = $this->crearPedido($this->negocio, $desde);

        $this->cambiar($this->dueno, $pedido, $hacia)->assertSessionHasErrors('estado');

        $this->assertSame($desde->value, $this->estadoEnBase($pedido));
        $this->assertSame(1, DB::table('pedido_estado_historial')->where('pedido_id', $pedido->id)->count());
    }

    public function test_en_camino_solo_aplica_a_pedidos_a_domicilio(): void
    {
        $pedido = $this->crearPedido($this->negocio, EstadoPedido::Listo, TipoEntrega::EnSitio);

        $this->cambiar($this->dueno, $pedido, EstadoPedido::EnCamino)->assertSessionHasErrors('estado');

        $this->assertSame('listo', $this->estadoEnBase($pedido));
    }

    #[DataProvider('estadosCancelables')]
    public function test_se_puede_cancelar_desde_los_estados_permitidos(EstadoPedido $desde): void
    {
        $tipo = $desde === EstadoPedido::EnCamino ? TipoEntrega::Domicilio : TipoEntrega::EnSitio;
        $pedido = $this->crearPedido($this->negocio, $desde, $tipo);

        $this->cambiar($this->dueno, $pedido, EstadoPedido::Cancelado)->assertSessionHasNoErrors();

        $this->assertSame('cancelado', $this->estadoEnBase($pedido));
    }

    public function test_un_pedido_entregado_no_se_puede_modificar(): void
    {
        $pedido = $this->crearPedido($this->negocio, EstadoPedido::Entregado);

        foreach ([EstadoPedido::Cancelado, EstadoPedido::Recibido, EstadoPedido::Listo] as $intento) {
            $this->cambiar($this->dueno, $pedido, $intento)->assertSessionHasErrors('estado');
        }

        $this->assertSame('entregado', $this->estadoEnBase($pedido));
        $this->assertSame(1, DB::table('pedido_estado_historial')->where('pedido_id', $pedido->id)->count());
    }

    public function test_un_pedido_cancelado_no_se_puede_modificar(): void
    {
        $pedido = $this->crearPedido($this->negocio, EstadoPedido::Cancelado);

        foreach ([EstadoPedido::Recibido, EstadoPedido::EnPreparacion, EstadoPedido::Entregado] as $intento) {
            $this->cambiar($this->dueno, $pedido, $intento)->assertSessionHasErrors('estado');
        }

        $this->assertSame('cancelado', $this->estadoEnBase($pedido));
        $this->assertSame(1, DB::table('pedido_estado_historial')->where('pedido_id', $pedido->id)->count());
    }

    public function test_un_empleado_con_permiso_cambia_estados_de_su_negocio(): void
    {
        $empleado = Usuario::factory()->deNegocio($this->negocio)->create();
        $empleado->otorgarPermiso(ClavePermiso::AvanzarPedidos, $this->negocio);
        $pedido = $this->crearPedido($this->negocio, EstadoPedido::Recibido);

        $this->cambiar($empleado, $pedido, EstadoPedido::Confirmado)->assertSessionHasNoErrors();

        $this->assertSame('confirmado', $this->estadoEnBase($pedido));
        $this->assertSame(
            $empleado->id,
            (int) DB::table('pedido_estado_historial')->where('pedido_id', $pedido->id)->orderByDesc('id')->value('usuario_id')
        );
    }

    public function test_un_empleado_sin_el_permiso_no_puede_cambiar_estados(): void
    {
        $empleado = Usuario::factory()->deNegocio($this->negocio)->create();
        $empleado->otorgarPermiso(ClavePermiso::VerPedidos, $this->negocio);
        $pedido = $this->crearPedido($this->negocio, EstadoPedido::Recibido);

        $this->cambiar($empleado, $pedido, EstadoPedido::Confirmado)->assertForbidden();

        $this->assertSame('recibido', $this->estadoEnBase($pedido));
    }

    public function test_un_dueno_de_otro_negocio_no_puede_modificar_pedidos_ajenos(): void
    {
        $otroNegocio = Negocio::factory()->create();
        $otroDueno = Usuario::factory()->deNegocio($otroNegocio)->create();
        $otroDueno->otorgarPermisosDeDueno();
        $pedido = $this->crearPedido($this->negocio, EstadoPedido::Recibido);

        // Desde su propio panel, el pedido ajeno no existe para él.
        $this->cambiar($otroDueno, $pedido, EstadoPedido::Cancelado, $otroNegocio)->assertNotFound();

        // Desde el panel del negocio ajeno, no lo deja entrar.
        $respuesta = $this->cambiar($otroDueno, $pedido, EstadoPedido::Cancelado, $this->negocio);
        $this->assertContains($respuesta->getStatusCode(), [403, 404]);

        $this->assertSame('recibido', $this->estadoEnBase($pedido));
        $this->assertSame(1, DB::table('pedido_estado_historial')->where('pedido_id', $pedido->id)->count());
    }

    public function test_el_detalle_solo_muestra_los_botones_de_los_estados_permitidos(): void
    {
        $pedido = $this->crearPedido($this->negocio, EstadoPedido::Recibido);

        $this->actingAs($this->dueno)->get($this->base($this->negocio).'/'.$pedido->id)
            ->assertOk()
            ->assertSee('Pasar a En preparación')
            ->assertSee('Cancelar pedido')
            ->assertDontSee('Pasar a Entregado')
            ->assertDontSee('Pasar a Listo');
    }

    public function test_un_pedido_final_no_muestra_botones_de_cambio(): void
    {
        $pedido = $this->crearPedido($this->negocio, EstadoPedido::Entregado);

        $this->actingAs($this->dueno)->get($this->base($this->negocio).'/'.$pedido->id)
            ->assertOk()
            ->assertSee('no admite más cambios')
            ->assertDontSee('Cancelar pedido');
    }

    public function test_el_cambio_de_estado_funciona_con_el_rol_real_de_la_aplicacion(): void
    {
        // Las peticiones web cambian a tucarta_app (sin superusuario ni BYPASSRLS).
        $rolDurante = null;
        PedidoEstadoHistorial::created(function () use (&$rolDurante) {
            $rolDurante = DB::selectOne('select current_user as rol')->rol;
        });
        $pedido = $this->crearPedido($this->negocio, EstadoPedido::Recibido);

        $this->cambiar($this->dueno, $pedido, EstadoPedido::Confirmado)->assertSessionHasNoErrors();

        $this->assertSame('tucarta_app', $rolDurante);
        $this->assertSame('confirmado', $this->estadoEnBase($pedido));
    }
}
