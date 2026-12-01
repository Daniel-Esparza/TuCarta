{{-- US-31: landing page de TuCarta, dentro del layout compartido (US-34). --}}
@php
    // Cada franja pinta su fondo a todo el ancho de la pantalla sin provocar scroll horizontal.
    $franja = '[clip-path:inset(0_-100vmax)]';

    $pasos = [
        ['Encuentra un restaurante', 'Abre la dirección del establecimiento que te interesa y consulta su carta.'],
        ['Arma tu pedido', 'Elige productos y opciones, y revisa tu carrito antes de continuar.'],
        ['Continúa por WhatsApp', 'Confirma tu pedido y sigue en WhatsApp para comunicárselo al restaurante.'],
    ];

    $funciones = [
        ['Tu propia dirección', 'Cada negocio tiene su carta en su propio subdominio.', 'md:col-span-2 bg-brand-terracotta text-white'],
        ['Opciones y extras', 'Tamaños, ingredientes y precios extra por producto.', 'bg-brand-beigeCard'],
        ['Horarios de atención', 'Fuera de horario la carta se ve, pero no se envían pedidos.', 'bg-brand-beigeCard'],
        ['Pedidos con folio', 'Tus clientes consultan el estado de su pedido con el folio.', 'bg-brand-beigeCard'],
        ['Métricas del negocio', 'Pedidos, ticket promedio y lo más vendido.', 'bg-brand-dark text-white'],
    ];

    $preguntas = [
        ['¿Necesito una cuenta para pedir?', 'No. Puedes pedir como invitado; la cuenta de cliente es opcional.'],
        ['¿TuCarta cobra los pedidos?', 'No. TuCarta no cobra ni procesa pagos.'],
        ['¿Cómo publico mi negocio?', 'Registras tu negocio y, cuando un administrador lo aprueba, tu carta queda disponible.'],
    ];
@endphp

<x-layouts.app title="TuCarta | Consulta la carta y pide por WhatsApp" :pie="false">
    <x-slot:header>
        <nav aria-label="Navegación principal" class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm font-medium">
            <a href="#como-funciona" class="hover:underline">Cómo funciona</a>
            <a href="#para-restaurantes" class="hover:underline">Para restaurantes</a>
            <a href="{{ route('login') }}" class="hover:underline">Iniciar sesión</a>
        </nav>
    </x-slot:header>

    <style>
        @keyframes flotar { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        @media (prefers-reduced-motion: no-preference) {
            html { scroll-behavior: smooth; }
            .flotar { animation: flotar 5s ease-in-out infinite; }
        }
    </style>

    <div id="inicio" class="flex flex-col">

        {{-- Sección principal --}}
        <section aria-labelledby="titulo-principal" class="grid items-center gap-12 overflow-x-clip py-10 lg:grid-cols-[1.15fr_1fr] lg:py-16">
            <div class="flex flex-col items-start gap-6">
                <p class="rounded-full bg-brand-teal/10 px-4 py-1.5 text-sm font-bold text-brand-teal">Catálogos digitales para restaurantes</p>
                <h1 id="titulo-principal" class="text-4xl font-extrabold leading-[1.08] tracking-tight md:text-6xl">
                    Consulta la carta de tu restaurante y haz tu pedido <span class="text-brand-terracotta">por WhatsApp</span>
                </h1>
                <p class="max-w-xl text-lg text-brand-dark/80">
                    Mira la carta, arma tu pedido y envíalo al restaurante por el chat que ya usas todos los días.
                </p>
                <div class="flex flex-wrap gap-3">
                    <x-button variant="terracotta" :href="route('auto-registro.create')">Registrar mi negocio</x-button>
                    <x-button variant="outline" href="#como-funciona">Ver cómo funciona</x-button>
                </div>
            </div>

            {{-- Ilustración: un ejemplo de carta y de mensaje, solo decorativo --}}
            <div aria-hidden="true" class="relative mx-auto w-full max-w-sm pb-16">
                <div class="absolute -inset-4 rotate-6 rounded-[3rem] bg-brand-terracotta/15"></div>
                <div class="relative mx-auto w-64 rounded-[2.5rem] border-8 border-brand-dark bg-brand-beigeBg p-3 shadow-2xl">
                    <div class="mx-auto mb-3 h-1.5 w-16 rounded-full bg-brand-dark/30"></div>
                    <div class="rounded-2xl bg-brand-teal p-4 text-white">
                        <p class="text-xs opacity-80">Ejemplo de carta</p>
                        <p class="text-lg font-extrabold">Tacos Juan</p>
                    </div>
                    @foreach ([['Tacos al pastor', '$60', 'bg-brand-terracotta'], ['Quesadilla', '$45', 'bg-amber-500'], ['Agua de jamaica', '$25', 'bg-rose-800']] as [$platillo, $precio, $color])
                        <div class="mt-3 flex items-center gap-3 rounded-xl bg-white p-2.5">
                            <span class="size-10 shrink-0 rounded-full border-4 border-brand-beigeInput {{ $color }}"></span>
                            <span class="flex-1 text-xs font-bold">{{ $platillo }}<span class="block font-normal text-brand-dark/60">{{ $precio }}</span></span>
                            <span class="flex size-6 items-center justify-center rounded-full bg-brand-dark text-sm text-white">+</span>
                        </div>
                    @endforeach
                    <div class="mt-4 rounded-xl bg-brand-terracotta py-2.5 text-center text-xs font-bold text-white">Ver mi pedido</div>
                </div>
                <div class="flotar absolute bottom-2 right-0 w-56 rounded-2xl rounded-br-sm bg-[#DCF8C6] p-4 text-sm shadow-xl">
                    <p class="font-bold">Hola, quiero hacer un pedido</p>
                    <p class="mt-1">2 Tacos al pastor<br>1 Agua de jamaica</p>
                    <p class="mt-1 font-bold">Total: $145</p>
                </div>
            </div>
        </section>

        {{-- Cómo funciona --}}
        <section id="como-funciona" aria-labelledby="titulo-como-funciona" class="{{ $franja }} scroll-mt-4 bg-brand-beigeCard py-16 shadow-[0_0_0_100vmax_var(--color-brand-beigeCard)]">
            <div class="text-center">
                <h2 id="titulo-como-funciona" class="text-3xl font-extrabold md:text-4xl">Cómo funciona</h2>
                <p class="mt-2 text-brand-dark/80">Pedir con TuCarta toma tres pasos.</p>
            </div>
            <ol class="mt-10 grid gap-6 md:grid-cols-3">
                @foreach ($pasos as [$titulo, $texto])
                    <li class="relative rounded-3xl border border-brand-beigeBorder bg-white p-6 pt-10 transition hover:-translate-y-1 hover:shadow-lg motion-reduce:transform-none">
                        <span aria-hidden="true" class="absolute -top-5 left-6 flex size-12 items-center justify-center rounded-2xl bg-brand-terracotta text-xl font-extrabold text-white">{{ $loop->iteration }}</span>
                        <h3 class="text-lg font-bold">{{ $titulo }}</h3>
                        <p class="mt-2 text-brand-dark/80">{{ $texto }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Para restaurantes --}}
        <section id="para-restaurantes" aria-labelledby="titulo-restaurantes" class="{{ $franja }} bg-brand-beigeBg py-16">
            <h2 id="titulo-restaurantes" class="max-w-3xl text-3xl font-extrabold md:text-4xl">¿Tienes un restaurante? Presenta tu carta en TuCarta</h2>
            <p class="mt-3 max-w-2xl text-brand-dark/80">
                Muestra tu menú en un solo lugar y recibe los pedidos de tus clientes por WhatsApp.
            </p>
            <ul class="mt-8 grid gap-4 md:grid-cols-3">
                @foreach ($funciones as [$titulo, $texto, $estilo])
                    <li class="rounded-3xl border border-brand-beigeBorder p-6 {{ $estilo }}">
                        <h3 class="text-xl font-extrabold">{{ $titulo }}</h3>
                        <p class="mt-2 opacity-90">{{ $texto }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Preguntas frecuentes --}}
        <section aria-labelledby="titulo-preguntas" class="mx-auto w-full max-w-3xl pb-16">
            <h2 id="titulo-preguntas" class="text-center text-3xl font-extrabold">Preguntas frecuentes</h2>
            <div class="mt-6 flex flex-col gap-3">
                @foreach ($preguntas as [$pregunta, $respuesta])
                    <details class="rounded-2xl border border-brand-beigeBorder bg-brand-beigeCard px-5">
                        <summary class="cursor-pointer py-4 font-bold">{{ $pregunta }}</summary>
                        <p class="pb-4 text-brand-dark/80">{{ $respuesta }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        {{-- Invitación final --}}
        <section aria-labelledby="titulo-final" class="{{ $franja }} flex flex-col items-center gap-4 bg-brand-teal py-16 text-center text-white shadow-[0_0_0_100vmax_var(--color-brand-teal)]">
            <h2 id="titulo-final" class="text-3xl font-extrabold md:text-4xl">Conoce TuCarta</h2>
            <p class="max-w-xl text-white/90">
                Registra tu negocio para presentar tu menú a tus clientes. Si ya tienes cuenta, entra a tu panel.
            </p>
            <div class="flex flex-wrap justify-center gap-3">
                <x-button variant="terracotta" :href="route('auto-registro.create')">Registrar mi negocio</x-button>
                <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-white/60 px-4 text-sm font-bold hover:bg-white/10">Iniciar sesión</a>
            </div>
        </section>

        <footer class="flex flex-wrap items-center justify-between gap-4 pt-10 text-sm">
            <p class="font-bold">TuCarta</p>
            <nav aria-label="Navegación del pie de página" class="flex flex-wrap gap-4">
                <a href="#inicio" class="hover:underline">Inicio</a>
                <a href="#como-funciona" class="hover:underline">Cómo funciona</a>
                <a href="#para-restaurantes" class="hover:underline">Para restaurantes</a>
                <a href="{{ route('privacidad') }}" class="hover:underline">Privacidad</a>
                <a href="{{ route('terminos') }}" class="hover:underline">Términos</a>
            </nav>
            <p>&copy; {{ date('Y') }} TuCarta</p>
        </footer>
    </div>
</x-layouts.app>
