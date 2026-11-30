<?php

namespace App\Services;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\PedidoEstadoHistorial;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * US-21: cambia el estado de un pedido y lo registra en el historial.
 * La regla de transiciones vive en EstadoPedido; el pedido y el historial
 * se guardan en la misma transacción.
 */
class CambioEstadoPedidoService
{
    public function cambiar(Pedido $pedido, EstadoPedido $nuevo, Usuario $usuario, ?string $motivo = null): Pedido
    {
        return DB::transaction(function () use ($pedido, $nuevo, $usuario, $motivo) {
            // Se bloquea la fila para que dos cambios simultáneos no se pisen.
            $actual = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();
            $anterior = $actual->estado;

            if (! $anterior->puedePasarA($nuevo, $actual->tipo_entrega)) {
                throw ValidationException::withMessages([
                    'estado' => "No se puede pasar de «{$anterior->etiqueta()}» a «{$nuevo->etiqueta()}».",
                ]);
            }

            $actual->update(['estado' => $nuevo]);

            PedidoEstadoHistorial::create([
                'pedido_id' => $actual->id,
                'usuario_id' => $usuario->id,
                'estado_anterior' => $anterior,
                'estado_nuevo' => $nuevo,
                'motivo' => $motivo,
            ]);

            return $actual;
        });
    }
}
