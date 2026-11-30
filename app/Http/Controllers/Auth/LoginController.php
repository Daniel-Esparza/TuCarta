<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Usuario;
use App\Support\Dominio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(Request $request): View
    {
        // US-25: el cliente que entra desde un negocio regresa a esa misma página.
        if ($request->filled('volver')) {
            $request->session()->put('url.intended', Dominio::destinoSeguro($request->query('volver')));
        }

        return view('auth.login', ['volver' => $request->query('volver')]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->autenticar();

        $request->session()->regenerate();

        $usuario = $request->user();
        $usuario->forceFill(['last_login' => now()])->save();

        if ($usuario->rol === Rol::Cliente) {
            return redirect()->intended(self::inicioDe($usuario))
                ->with('aviso_exito', "Hola de nuevo, {$usuario->nombre}.");
        }

        $request->session()->forget('url.intended');

        return redirect()->to(self::inicioDe($usuario));
    }

    public function destroy(Request $request): RedirectResponse
    {
        // El cliente se queda en la página donde estaba; su carrito sigue en el navegador.
        $volver = $request->user()?->rol === Rol::Cliente ? Dominio::destinoSeguro(url()->previous()) : null;

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $volver ? redirect()->to($volver) : redirect()->route('login');
    }

    // A dónde llega cada tipo de cuenta después de iniciar sesión.
    public static function inicioDe(Usuario $usuario): string
    {
        return match ($usuario->rol) {
            Rol::Administrador => route('panel.administrador'),
            Rol::Negocio => route('panel.negocio', ['subdominio' => $usuario->negocio->subdominio]),
            Rol::Cliente => Dominio::url(),
        };
    }
}
