<x-layouts.app title="Disponibilidad de hoy">
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-1">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-terracotta">Panel del negocio</p>
            <h1 class="text-xl font-extrabold">Disponibilidad de hoy</h1>
            <p class="text-sm text-brand-dark/70">
                Toca el botón de un producto para marcarlo como agotado o disponible. El cambio se guarda al momento
                y tus clientes lo ven en el menú.
            </p>
        </header>

        @forelse ($categorias as $categoria)
            <section class="flex flex-col gap-3">
                <h2 class="text-xs font-bold uppercase tracking-widest">{{ $categoria->nombre }}</h2>
                @forelse ($categoria->items as $producto)
                    <div class="flex min-h-[44px] items-center justify-between gap-3 rounded-2xl border border-brand-beigeBorder bg-brand-beigeCard px-4 py-3">
                        <div class="flex flex-col">
                            <span class="text-sm font-bold">{{ $producto->nombre }}</span>
                            <span class="text-xs text-brand-dark/70">${{ number_format((float) $producto->precio, 2) }}</span>
                        </div>
                        <x-producto-disponibilidad :producto="$producto" />
                    </div>
                @empty
                    <p class="text-sm text-brand-dark/60">Esta categoría no tiene productos.</p>
                @endforelse
            </section>
        @empty
            <p class="rounded-2xl border border-dashed border-brand-beigeBorder px-4 py-6 text-center text-sm text-brand-dark/60">
                Este negocio todavía no tiene productos.
            </p>
        @endforelse

        <x-button variant="outline" :href="route('panel.negocio')" class="w-full">Volver al panel</x-button>
    </div>
</x-layouts.app>
