<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Services\CambioEstadoPedidoService;
use App\Support\NegocioActual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * US-21: cambio de estado de un pedido desde el panel.
 * Requiere el permiso avanzar_pedidos (en la ruta). La regla de transiciones
 * se valida en el servidor, en CambioEstadoPedidoService.
 */
class PedidoEstadoController extends Controller
{
    public function update(Request $request, Pedido $pedido, NegocioActual $negocioActual, CambioEstadoPedidoService $servicio): RedirectResponse
    {
        abort_unless($pedido->negocio_id === $negocioActual->id(), 404);

        $datos = $request->validate([
            'estado' => ['required', Rule::enum(EstadoPedido::class)],
        ], [
            'estado.required' => 'Elige un estado.',
            'estado.enum' => 'Elige un estado de la lista.',
        ]);

        $nuevo = EstadoPedido::from($datos['estado']);
        $servicio->cambiar($pedido, $nuevo, $request->user());

        return back()->with('status', "El pedido pasó a «{$nuevo->etiqueta()}».");
    }
}
