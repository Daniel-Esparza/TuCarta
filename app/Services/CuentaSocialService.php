<?php

namespace App\Services;

use App\Enums\Rol;
use App\Exceptions\CorreoNoVinculable;
use App\Exceptions\SinCorreoDelProveedor;
use App\Models\CuentaSocial;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as ProveedorUsuario;

class CuentaSocialService
{
    public function clienteDesdeProveedor(string $proveedor, ProveedorUsuario $datos): Usuario
    {
        $cuenta = CuentaSocial::where('proveedor', $proveedor)
            ->where('identificador', $datos->getId())
            ->first();

        if ($cuenta) {
            return $cuenta->usuario;
        }

        return DB::transaction(function () use ($proveedor, $datos) {
            // Sin correo no hay cuenta nueva ni vínculo posible.
            if (blank($datos->getEmail())) {
                throw new SinCorreoDelProveedor();
            }

            $existente = Usuario::where('email', $datos->getEmail())->first();

            if ($existente) {
                $this->vincularExistente($proveedor, $datos, $existente);

                return $existente;
            }

            $usuario = Usuario::create([
                'negocio_id' => null,
                'rol' => Rol::Cliente,
                'nombre' => $datos->getName() ?? $datos->getNickname() ?? 'Cliente',
                'apellidos' => '',
                'email' => $datos->getEmail(),
                'password' => Str::random(40),
                'estado' => 'activo',
            ]);

            CuentaSocial::create([
                'usuario_id' => $usuario->id,
                'proveedor' => $proveedor,
                'identificador' => $datos->getId(),
            ]);

            return $usuario;
        });
    }

    private function vincularExistente(string $proveedor, ProveedorUsuario $datos, Usuario $usuario): void
    {
        $puedeVincular = $usuario->rol === Rol::Cliente && $this->correoConfirmado($proveedor, $datos);

        if (! $puedeVincular) {
            throw new CorreoNoVinculable();
        }

        CuentaSocial::create([
            'usuario_id' => $usuario->id,
            'proveedor' => $proveedor,
            'identificador' => $datos->getId(),
        ]);
    }

    private function correoConfirmado(string $proveedor, ProveedorUsuario $datos): bool
    {
        // Google indica si el correo está verificado. Facebook no entrega ese dato,
        // así que no vincula por correo hasta que Daniel decida otra cosa.
        return $proveedor === 'google' && ($datos->getRaw()['email_verified'] ?? false) === true;
    }
}