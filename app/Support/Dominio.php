<?php

namespace App\Support;

/**
 * Arma direcciones del dominio principal o de un subdominio, con el mismo
 * esquema y puerto de la petición actual.
 */
class Dominio
{
    public static function url(?string $subdominio = null, string $ruta = '/'): string
    {
        $request = request();
        $puerto = in_array($request->getPort(), [80, 443], true) ? '' : ':'.$request->getPort();
        $host = ($subdominio ? $subdominio.'.' : '').config('tucarta.dominio');

        return $request->getScheme().'://'.$host.$puerto.$ruta;
    }

    // Solo se regresa a direcciones de TuCarta; cualquier otra lleva al dominio principal.
    public static function destinoSeguro(?string $url): string
    {
        $dominio = config('tucarta.dominio');
        $host = $url ? parse_url($url, PHP_URL_HOST) : null;
        $esquema = $url ? parse_url($url, PHP_URL_SCHEME) : null;

        $propio = $host && in_array($esquema, ['http', 'https'], true)
            && ($host === $dominio || str_ends_with($host, '.'.$dominio));

        return $propio ? $url : self::url();
    }
}
