@props(['title' => null, 'pie' => true])

<!DOCTYPE html>
<html lang="es" class="h-full bg-brand-beigeBg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'TuCarta' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full text-brand-dark font-sans antialiased flex flex-col">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-dark focus:px-4 focus:py-2 focus:text-white">Saltar al contenido</a>

    <header class="bg-brand-beigeCard border-b border-brand-beigeBorder px-4 py-3 shadow-sm">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold text-brand-terracotta">TuCarta</h1>
            <div class="flex flex-wrap items-center justify-end gap-3">
                {{ $header ?? '' }}
                @auth
                    @if (auth()->user()->rol === App\Enums\Rol::Cliente)
                        <span class="inline-flex min-h-[44px] items-center text-sm font-medium">Hola, {{ auth()->user()->nombre }}</span>
                    @else
                        <a href="{{ App\Http\Controllers\Auth\LoginController::inicioDe(auth()->user()) }}"
                           class="inline-flex min-h-[44px] items-center text-sm font-medium hover:underline">Mi panel</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button variant="outline" type="submit">Cerrar sesión</x-button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main id="contenido" class="flex-1 max-w-7xl w-full mx-auto p-4 md:p-6">
        @if (session('aviso_exito'))
            <x-alerta class="mb-4">{{ session('aviso_exito') }}</x-alerta>
        @endif
        {{ $slot }}
    </main>

    @if ($pie)
        <footer class="border-t border-brand-beigeBorder bg-brand-beigeCard px-4 py-2 text-xs text-brand-dark/70">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-4">
                <p>&copy; {{ date('Y') }} TuCarta</p>
                <nav aria-label="Enlaces del pie de página" class="flex flex-wrap gap-x-4">
                    @if (app(App\Support\NegocioActual::class)->negocio() && ! request()->is('panel*'))
                        <a href="{{ route('seguimiento.formulario') }}" class="inline-flex min-h-[44px] items-center hover:underline">Consulta tu pedido</a>
                    @endif
                    <a href="{{ route('privacidad') }}" class="inline-flex min-h-[44px] items-center hover:underline">Privacidad</a>
                    <a href="{{ route('terminos') }}" class="inline-flex min-h-[44px] items-center hover:underline">Términos</a>
                </nav>
            </div>
        </footer>
    @endif
</body>
</html>
