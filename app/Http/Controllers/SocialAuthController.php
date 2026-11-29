<?php

namespace App\Http\Controllers;

use App\Exceptions\CorreoNoVinculable;
use App\Exceptions\SinCorreoDelProveedor;
use App\Services\CuentaSocialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    private const PROVEEDORES = ['google', 'facebook'];

    public function redirigir(Request $request, string $proveedor): RedirectResponse
    {
        abort_unless(in_array($proveedor, self::PROVEEDORES, true), 404);

        $request->session()->put('social.volver', $this->destinoSeguro($request->query('volver')));

        return Socialite::driver($proveedor)->redirect();
    }

    public function callback(Request $request, string $proveedor, CuentaSocialService $servicio): RedirectResponse
    {
        abort_unless(in_array($proveedor, self::PROVEEDORES, true), 404);

        $destino = $request->session()->pull('social.volver', $this->destinoSeguro(null));

        // El proveedor manda error cuando el usuario cancela o niega permisos.
        if ($request->has('error')) {
            return redirect($destino)->with('aviso', 'No se pudo iniciar sesión. Puedes seguir como invitado.');
        }

        try {
            $datos = Socialite::driver($proveedor)->user();
            $usuario = $servicio->clienteDesdeProveedor($proveedor, $datos);
        } catch (SinCorreoDelProveedor) {
            return redirect($destino)->with('aviso', 'No pudimos obtener tu correo de '.ucfirst($proveedor).'. Vuelve a intentar dando permiso al correo, o sigue como invitado.');
        } catch (CorreoNoVinculable) {
            return redirect($destino)->with('aviso', 'Ya existe una cuenta con ese correo. Entra con tu contraseña o sigue como invitado.');
        } catch (\Throwable $e) {
            Log::warning('Login social fallido', ['proveedor' => $proveedor, 'error' => $e->getMessage()]);

            return redirect($destino)->with('aviso', 'No se pudo iniciar sesión. Puedes seguir como invitado.');
        }

        $request->session()->regenerate();
        Auth::login($usuario);

        return redirect($destino);
    }

    private function destinoSeguro(?string $url): string
    {
        $dominio = config('tucarta.dominio');
        $host = $url ? parse_url($url, PHP_URL_HOST) : null;
        $esquema = $url ? parse_url($url, PHP_URL_SCHEME) : null;

        $permitido = $host && in_array($esquema, ['http', 'https'], true)
            && ($host === $dominio || str_ends_with($host, '.'.$dominio));

        return $permitido ? $url : url('/');
    }
}