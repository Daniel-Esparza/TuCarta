@php
    // Solo se muestran los proveedores que tienen sus llaves en el .env; sin llaves, el botón llevaría a un error.
    $proveedores = collect(['google' => 'Google', 'facebook' => 'Facebook'])
        ->filter(fn ($nombre, $clave) => filled(config("services.{$clave}.client_id")));
@endphp

@if ($proveedores->isNotEmpty())
    <div class="space-y-2">
        <p class="text-sm font-bold">Entra con tu cuenta (opcional)</p>

        @foreach ($proveedores as $clave => $nombre)
            <a href="{{ route('social.redirect', ['proveedor' => $clave, 'volver' => url()->current()]) }}"
               class="flex min-h-[44px] w-full items-center justify-center rounded-lg border border-brand-beigeBorder bg-white px-3 py-2 text-sm font-bold transition-colors duration-200 hover:bg-brand-beigeInput focus:outline-none focus:ring-2 focus:ring-brand-terracotta">
                Continuar con {{ $nombre }}
            </a>
        @endforeach
    </div>
@endif
