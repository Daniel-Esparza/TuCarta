@php
    use App\Enums\EstadoPedido;

    // Al elegir un estado se conservan las fechas y el folio, pero se vuelve a la primera página.
    $otrosFiltros = array_filter(request()->only(['desde', 'hasta', 'folio']));
    $estadoActual = request('estado');
@endphp

<x-layouts.app :title="'Pedidos - '.$negocio->nombre">
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-1">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-terracotta">Panel del negocio</p>
            <h1 class="text-xl font-extrabold">Pedidos</h1>
            <p class="text-sm text-brand-dark/70">Los más recientes primero. El estado de cada pedido lo cambia el negocio a mano.</p>
        </header>

        @if (session('status'))
            <x-alerta>{{ session('status') }}</x-alerta>
        @endif

        @if ($errors->any())
            <x-alerta tipo="error">{{ $errors->first() }}</x-alerta>
        @endif

        <nav aria-label="Pedidos por estado" class="flex gap-2 overflow-x-auto pb-1">
            <a href="{{ route('pedidos.index', $otrosFiltros) }}"
               data-estado="todos" data-total="{{ $conteos->sum() }}"
               @if (! $estadoActual) aria-current="page" @endif
               @class([
                   'inline-flex min-h-[44px] shrink-0 items-center gap-2 rounded-full border px-4 text-sm font-semibold transition-colors duration-200',
                   'border-brand-dark bg-brand-dark text-white' => ! $estadoActual,
                   'border-brand-beigeBorder bg-brand-beigeCard hover:border-brand-terracotta' => $estadoActual,
               ])>
                Todos <span class="rounded-full bg-white/20 px-2 text-xs">{{ $conteos->sum() }}</span>
            </a>
            @foreach (EstadoPedido::cases() as $estado)
                @php($total = $conteos[$estado->value] ?? 0)
                @continue($total === 0 && $estadoActual !== $estado->value)
                <a href="{{ route('pedidos.index', $otrosFiltros + ['estado' => $estado->value]) }}"
                   data-estado="{{ $estado->value }}" data-total="{{ $total }}"
                   @if ($estadoActual === $estado->value) aria-current="page" @endif
                   @class([
                       'inline-flex min-h-[44px] shrink-0 items-center gap-2 rounded-full border px-4 text-sm font-semibold transition-colors duration-200',
                       'border-brand-dark bg-brand-dark text-white' => $estadoActual === $estado->value,
                       'border-brand-beigeBorder bg-brand-beigeCard hover:border-brand-terracotta' => $estadoActual !== $estado->value,
                   ])>
                    {{ $estado->etiqueta() }} <span class="rounded-full bg-brand-terracotta/10 px-2 text-xs">{{ $total }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('pedidos.index') }}"
              class="grid gap-3 rounded-2xl border border-brand-beigeBorder bg-brand-beigeCard p-4 md:grid-cols-[12rem_10rem_10rem_1fr_auto] md:items-end">
            <x-select nombre="estado" etiqueta="Estado" :mostrar-error="false">
                <option value="">Todos</option>
                @foreach (EstadoPedido::cases() as $estado)
                    <option value="{{ $estado->value }}" @selected($estadoActual === $estado->value)>{{ $estado->etiqueta() }}</option>
                @endforeach
            </x-select>

            <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="request('desde')" />
            <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="request('hasta')" />
            <x-campo nombre="folio" etiqueta="Folio" :valor="request('folio')" placeholder="Ej. K7M2QX" maxlength="20" />

            <div class="flex gap-2">
                <x-button type="submit">Filtrar</x-button>
                @if ($hayFiltros)
                    <x-button variant="outline" :href="route('pedidos.index')">Limpiar</x-button>
                @endif
            </div>
        </form>

        @if ($pedidos->isEmpty())
            <p class="rounded-2xl border border-dashed border-brand-beigeBorder px-4 py-6 text-center text-sm text-brand-dark/60">
                {{ $hayFiltros ? 'No hay pedidos con esos filtros.' : 'Todavía no hay pedidos.' }}
            </p>
        @else
            <x-tabla :encabezados="array_merge(['Folio', 'Fecha', 'Tipo', 'Productos', 'Total', 'Estado'], $puedeAvanzar ? ['Siguiente paso'] : [])">
                @foreach ($pedidos as $pedido)
                    <x-tabla.fila>
                        <x-tabla.celda etiqueta="Folio">
                            <a href="{{ route('pedidos.show', $pedido) }}"
                               class="inline-flex min-h-[44px] items-center font-bold text-brand-terracotta underline underline-offset-2">{{ $pedido->folio }}</a>
                        </x-tabla.celda>
                        <x-tabla.celda etiqueta="Fecha">{{ $pedido->created_at->timezone($zona)->format('d/m/Y H:i') }}</x-tabla.celda>
                        <x-tabla.celda etiqueta="Tipo">{{ $pedido->tipo_entrega->etiqueta() }}</x-tabla.celda>
                        <x-tabla.celda etiqueta="Productos">
                            {{ $pedido->items->map(fn ($item) => $item->cantidad.' × '.$item->nombre_item)->implode(', ') }}
                        </x-tabla.celda>
                        <x-tabla.celda etiqueta="Total">${{ number_format($pedido->total, 2) }}</x-tabla.celda>
                        <x-tabla.celda etiqueta="Estado"><x-estado-pedido :estado="$pedido->estado" /></x-tabla.celda>
                        @if ($puedeAvanzar)
                            @php($siguiente = collect($pedido->estado->siguientes($pedido->tipo_entrega))->first(fn ($estado) => $estado !== EstadoPedido::Cancelado))
                            <x-tabla.celda etiqueta="Siguiente paso">
                                @if ($siguiente)
                                    <form method="POST" action="{{ route('pedidos.estado', $pedido) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="estado" value="{{ $siguiente->value }}">
                                        <x-button type="submit" variant="teal" class="whitespace-nowrap"
                                                  aria-label="Pasar el pedido {{ $pedido->folio }} a {{ $siguiente->etiqueta() }}">
                                            Pasar a {{ $siguiente->etiqueta() }}
                                        </x-button>
                                    </form>
                                @else
                                    <span class="text-xs text-brand-dark/60">Sin cambios pendientes</span>
                                @endif
                            </x-tabla.celda>
                        @endif
                    </x-tabla.fila>
                @endforeach
            </x-tabla>

            {{ $pedidos->links() }}
        @endif

        <details class="rounded-2xl border border-brand-beigeBorder bg-brand-beigeCard p-4 text-sm">
            <summary class="flex min-h-[44px] cursor-pointer items-center font-semibold">¿Qué significa cada estado?</summary>
            <dl class="mt-2 grid gap-2 md:grid-cols-2">
                <div><dt class="font-semibold">Recibido</dt><dd class="text-brand-dark/70">El cliente envió el pedido y el negocio todavía no lo atiende.</dd></div>
                <div><dt class="font-semibold">Confirmado</dt><dd class="text-brand-dark/70">El negocio ya habló con el cliente y aceptó el pedido.</dd></div>
                <div><dt class="font-semibold">En preparación</dt><dd class="text-brand-dark/70">El pedido se está preparando.</dd></div>
                <div><dt class="font-semibold">Listo</dt><dd class="text-brand-dark/70">Listo para entregar o para que el cliente pase por él.</dd></div>
                <div><dt class="font-semibold">En camino</dt><dd class="text-brand-dark/70">Solo pedidos a domicilio: ya salió hacia el cliente.</dd></div>
                <div><dt class="font-semibold">Entregado o Cancelado</dt><dd class="text-brand-dark/70">El pedido terminó y ya no cambia.</dd></div>
            </dl>
        </details>

        <x-button variant="outline" :href="route('panel.negocio')">Volver al panel</x-button>
    </div>
</x-layouts.app>
