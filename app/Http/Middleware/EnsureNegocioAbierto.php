<?php

namespace App\Http\Middleware;

use App\Support\NegocioActual;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * US-19b: el negocio de la dirección debe estar abierto para recibir pedidos.
 *
 * Usa Negocio::estaAbierto() de US-19a: el cierre temporal manda sobre el horario.
 * Va dentro del grupo del subdominio: el middleware "negocio" ya descartó los negocios
 * que no están activos. El bloqueo se hace aquí, en el servidor; esconder el botón no basta.
 * Al cliente se le explica que el negocio está cerrado y cómo volver al menú.
 */
class EnsureNegocioAbierto
{
    public function handle(Request $request, Closure $next): Response
    {
        $negocio = app(NegocioActual::class)->negocio();

        if (! $negocio->estaAbierto()) {
            return response()->view('negocio.cerrado', ['negocio' => $negocio], 403);
        }

        return $next($request);
    }
}
