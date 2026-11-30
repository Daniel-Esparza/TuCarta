@props(['codigo' => null, 'titulo', 'mensaje'])

{{-- Página de aviso o de error con el diseño de TuCarta: qué pasó y qué puede hacer la persona. --}}
<x-layouts.app :title="$titulo">
    <section class="mx-auto mt-6 flex w-full max-w-md flex-col items-center gap-3 rounded-2xl border border-brand-beigeBorder bg-brand-beigeCard px-6 py-10 text-center">
        <p class="text-xs font-bold uppercase tracking-widest text-brand-terracotta">{{ $codigo ? 'Error '.$codigo : 'Aviso' }}</p>
        <h1 class="text-2xl font-extrabold">{{ $titulo }}</h1>
        <p class="text-sm text-brand-dark/70">{{ $mensaje }}</p>
        @if (trim($slot) !== '')
            <div class="mt-2 flex flex-wrap justify-center gap-3">{{ $slot }}</div>
        @endif
    </section>
</x-layouts.app>
