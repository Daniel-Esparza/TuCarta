@php
    use App\Enums\EstadoPedido;

    // Camino normal del pedido. "En camino" solo aplica a pedidos a domicilio.
    $camino = array_values(array_filter([
        EstadoPedido::Recibido,
        EstadoPedido::Confirmado,
        EstadoPedido::EnPreparacion,
        EstadoPedido::Listo,
        $pedido->tipo_entrega === App\Enums\TipoEntrega::Domicilio ? EstadoPedido::EnCamino : null,
        EstadoPedido::Entregado,
    ]));
    $posicion = array_search($pedido->estado, $camino, true);
    $cancelado = $pedido->estado === EstadoPedido::Cancelado;
    $porcentaje = $posicion === false ? 0 : (int) round(($posicion + 1) * 100 / count($camino));
@endphp

<x-layouts.app title="Seguimiento de tu pedido">
    <div class="mx-auto mt-6 w-full max-w-md">
        <div class="flex flex-col gap-5 rounded-2xl border border-brand-beigeBorder bg-brand-beigeCard p-6">
            <header class="flex flex-col gap-1">
                <p class="text-xs font-bold uppercase tracking-widest text-brand-terracotta">{{ $negocio->nombre }}</p>
                <h1 class="text-xl font-extrabold text-brand-dark">Pedido {{ $pedido->folio }}</h1>
                <p class="flex flex-wrap items-center gap-2 text-sm text-brand-dark">
                    Estado actual: <x-estado-pedido :estado="$pedido->estado" />
                </p>
            </header>

            @if ($cancelado)
                <x-alerta tipo="error">Este pedido fue cancelado. Si tienes dudas, escríbele al negocio.</x-alerta>
            @elseif ($posicion !== false)
                <div class="flex flex-col gap-1">
                    <div class="h-2 overflow-hidden rounded-full bg-brand-beigeBorder" role="progressbar"
                         aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $porcentaje }}" aria-label="Avance del pedido">
                        <div class="h-full rounded-full bg-brand-teal" style="width: {{ $porcentaje }}%"></div>
                    </div>
                    <p class="text-xs text-brand-dark/70">Paso {{ $posicion + 1 }} de {{ count($camino) }} · {{ $pedido->tipo_entrega->etiqueta() }}</p>
                </div>
            @endif

            <section class="flex flex-col gap-2">
                <h2 class="text-sm font-bold text-brand-dark">Pasos del pedido</h2>
                <ol class="flex flex-col gap-2 text-sm text-brand-dark">
                    @foreach ($pasos as $paso)
                        <li class="flex items-center justify-between gap-3 border-b border-brand-beigeBorder pb-2">
                            <x-estado-pedido :estado="$paso->estado_nuevo" />
                            <span class="text-xs text-brand-dark/70">{{ \Illuminate\Support\Carbon::parse($paso->created_at, 'UTC')->timezone($zona)->format('d/m/Y H:i') }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="flex flex-col gap-2 text-sm">
                <h2 class="font-bold text-brand-dark">Tu pedido</h2>
                <ul class="flex flex-col gap-1">
                    @foreach ($pedido->items as $item)
                        <li>{{ $item->cantidad }} × {{ $item->nombre_item }}</li>
                    @endforeach
                </ul>
                <p class="font-semibold">Total: ${{ number_format($pedido->total, 2) }}</p>
            </section>

            <div class="flex flex-wrap gap-3 pt-1">
                <x-button variant="outline" :href="route('seguimiento.formulario')">Consultar otro folio</x-button>
                <x-button variant="outline" :href="route('negocio.publico')">Volver al menú</x-button>
            </div>
        </div>
    </div>
</x-layouts.app>
