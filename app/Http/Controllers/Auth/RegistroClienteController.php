<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Support\Dominio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * US-25: cuenta única del cliente. El registro es opcional y la cuenta no
 * pertenece a ningún negocio; con la misma sesión se pide en cualquiera.
 */
class RegistroClienteController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.registro', [
            'volver' => Dominio::destinoSeguro($request->query('volver')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('usuarios', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'nombre.required' => 'Escribe tu nombre.',
            'email.required' => 'Escribe tu correo.',
            'email.email' => 'Escribe un correo válido.',
            'email.unique' => 'Ya existe una cuenta con ese correo. Inicia sesión.',
            'password.required' => 'Escribe una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ]);

        $cliente = Usuario::create([
            'negocio_id' => null,
            'rol' => Rol::Cliente,
            'nombre' => $datos['nombre'],
            'apellidos' => '',
            'email' => $datos['email'],
            'password' => $datos['password'],
            'estado' => 'activo',
        ]);

        Auth::login($cliente);
        $request->session()->regenerate();

        return redirect()->to(Dominio::destinoSeguro($request->input('volver')))
            ->with('aviso_exito', "¡Listo, {$cliente->nombre}! Tu cuenta quedó creada.");
    }
}
