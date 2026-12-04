<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductoDisponibilidadController extends Controller
{
    /**
     * US-08: lista de productos solo para marcar agotado o disponible.
     * La usa quien tiene el permiso marcar_agotado, aunque no pueda editar el menú.
     */
    public function index(): View
    {
        return view('productos.disponibilidad', [
            'categorias' => Categoria::with(['items' => fn ($consulta) => $consulta->orderBy('nombre')])
                ->orderBy('orden')
                ->get(),
        ]);
    }

    public function alternar(Request $request, Item $producto): JsonResponse
    {
        abort_unless($producto->negocio_id === $request->user()->negocio_id, 404);

        $producto->update(['disponible_hoy' => ! $producto->disponible_hoy]);

        return response()->json(['disponible' => (bool) $producto->disponible_hoy]);
    }
}
