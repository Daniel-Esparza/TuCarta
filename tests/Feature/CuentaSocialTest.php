<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Exceptions\CorreoNoVinculable;
use App\Exceptions\SinCorreoDelProveedor;
use App\Models\CuentaSocial;
use App\Models\Usuario;
use App\Services\CuentaSocialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Two\User as ProveedorUsuario;
use Tests\TestCase;

class CuentaSocialTest extends TestCase
{
    use RefreshDatabase;

    private function datosDe(string $id, string $email, array $raw = []): ProveedorUsuario
    {
        $usuario = new ProveedorUsuario;
        $usuario->map(['id' => $id, 'name' => 'Ana', 'email' => $email]);
        $usuario->setRaw($raw);

        return $usuario;
    }

    public function test_el_primer_login_con_google_crea_una_cuenta_de_cliente_sin_negocio(): void
    {
        $usuario = app(CuentaSocialService::class)
            ->clienteDesdeProveedor('google', $this->datosDe('g-123', 'ana@example.com', ['email_verified' => true]));

        $this->assertSame(Rol::Cliente, $usuario->rol);
        $this->assertNull($usuario->negocio_id);
        $this->assertSame(1, CuentaSocial::where('identificador', 'g-123')->count());
    }

    public function test_el_segundo_login_con_la_misma_cuenta_no_duplica_nada(): void
    {
        $servicio = app(CuentaSocialService::class);
        $datos = $this->datosDe('g-123', 'ana@example.com', ['email_verified' => true]);

        $primero = $servicio->clienteDesdeProveedor('google', $datos);
        $segundo = $servicio->clienteDesdeProveedor('google', $datos);

        $this->assertSame($primero->id, $segundo->id);
        $this->assertSame(1, Usuario::where('email', 'ana@example.com')->count());
        $this->assertSame(1, CuentaSocial::count());
    }

    public function test_google_con_correo_verificado_vincula_un_cliente_existente(): void
    {
        $cliente = Usuario::factory()->create([
            'email' => 'ana@example.com',
            'rol' => Rol::Cliente,
            'negocio_id' => null,
        ]);

        $usuario = app(CuentaSocialService::class)
            ->clienteDesdeProveedor('google', $this->datosDe('g-123', 'ana@example.com', ['email_verified' => true]));

        $this->assertSame($cliente->id, $usuario->id);
        $this->assertSame(1, CuentaSocial::count());
        $this->assertSame(1, Usuario::where('email', 'ana@example.com')->count());
    }

    public function test_google_con_correo_no_verificado_no_vincula_y_no_crea_nada(): void
    {
        Usuario::factory()->create([
            'email' => 'ana@example.com',
            'rol' => Rol::Cliente,
            'negocio_id' => null,
        ]);

        $this->expectException(CorreoNoVinculable::class);

        app(CuentaSocialService::class)
            ->clienteDesdeProveedor('google', $this->datosDe('g-123', 'ana@example.com', ['email_verified' => false]));
    }

    public function test_facebook_no_vincula_por_correo_aunque_coincida(): void
    {
        Usuario::factory()->create([
            'email' => 'ana@example.com',
            'rol' => Rol::Cliente,
            'negocio_id' => null,
        ]);

        $this->expectException(CorreoNoVinculable::class);

        app(CuentaSocialService::class)
            ->clienteDesdeProveedor('facebook', $this->datosDe('f-123', 'ana@example.com'));
    }

    public function test_una_cuenta_de_negocio_con_el_mismo_correo_nunca_se_vincula(): void
    {
        Usuario::factory()->create([
            'email' => 'ana@example.com',
            'rol' => Rol::Negocio,
        ]);

        $this->expectException(CorreoNoVinculable::class);

        app(CuentaSocialService::class)
            ->clienteDesdeProveedor('google', $this->datosDe('g-123', 'ana@example.com', ['email_verified' => true]));
    }

    public function test_facebook_sin_correo_no_crea_nada(): void
    {
        $this->expectException(SinCorreoDelProveedor::class);

        app(CuentaSocialService::class)
            ->clienteDesdeProveedor('facebook', $this->datosDe('f-999', ''));

        $this->assertSame(0, CuentaSocial::count());
    }
}