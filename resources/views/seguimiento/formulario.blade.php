@php
    $subdominioActual = $subdominio
        ?? request()->route('subdominio')
        ?? app(\App\Support\NegocioActual::class)->negocio()?->subdominio;
@endphp

<x-layouts.app title="Consulta tu pedido">
    <div class="mx-auto mt-6 w-full max-w-md">
        @if (! empty($limitado))
            <x-alerta tipo="error" class="mb-4">Hiciste demasiadas consultas seguidas. Espera un minuto e inténtalo de nuevo.</x-alerta>
        @endif

        @if (! empty($noEncontrado))
            <x-alerta tipo="error" class="mb-4">No encontramos un pedido con el folio {{ $folio }}. Revisa que esté bien escrito.</x-alerta>
        @endif

        <form method="POST" action="{{ route('seguimiento.buscar', ['subdominio' => $subdominioActual]) }}" class="flex flex-col gap-4 rounded-2xl border border-brand-beigeBorder bg-brand-beigeCard p-6">
            @csrf
            <h1 class="text-xl font-extrabold text-brand-dark">Consulta tu pedido</h1>
            <p class="text-sm text-brand-dark/70">Escribe el folio de 6 caracteres que te dimos al enviar tu pedido.</p>

            <x-campo nombre="folio" etiqueta="Folio del pedido" placeholder="Ej. K7M2QX" required autofocus
                     maxlength="20" autocomplete="off" autocapitalize="characters" spellcheck="false"
                     style="text-transform: uppercase" />

            <x-button type="submit" class="w-full">Consultar</x-button>
        </form>
    </div>
</x-layouts.app>
