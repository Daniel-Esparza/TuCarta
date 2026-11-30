{{-- US-21: botones para pasar el pedido a un estado permitido. Solo con permiso avanzar_pedidos. --}}
@php
    $puedeAvanzar = auth()->user()?->tienePermiso(\App\Enums\ClavePermiso::AvanzarPedidos);
    $siguientes = $pedido->estado->siguientes($pedido->tipo_entrega);
@endphp

@if ($puedeAvanzar)
    <section class="flex flex-col gap-3 rounded-2xl border border-brand-beigeBorder bg-brand-beigeCard p-4 text-sm">
        <h2 class="text-xs font-bold uppercase tracking-widest">Cambiar estado</h2>

        @if (session('status'))
            <x-alerta>{{ session('status') }}</x-alerta>
        @endif
        @if ($errors->has('estado'))
            <x-alerta tipo="error">{{ $errors->first('estado') }}</x-alerta>
        @endif

        @if ($siguientes === [])
            <p class="text-brand-dark/70">Este pedido ya está {{ mb_strtolower($pedido->estado->etiqueta()) }} y no admite más cambios.</p>
        @else
            <div class="flex flex-wrap gap-2">
                @foreach ($siguientes as $siguiente)
                    @if ($siguiente === \App\Enums\EstadoPedido::Cancelado)
                        <x-confirmar :accion="route('pedidos.estado', $pedido)" metodo="PATCH"
                                     etiqueta="Cancelar pedido"
                                     titulo="¿Cancelar este pedido?"
                                     mensaje="El pedido quedará cancelado y ya no podrá cambiar de estado."
                                     confirmar="Sí, cancelar">
                            <input type="hidden" name="estado" value="{{ $siguiente->value }}">
                        </x-confirmar>
                    @else
                        <form method="POST" action="{{ route('pedidos.estado', $pedido) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="estado" value="{{ $siguiente->value }}">
                            <x-button type="submit" variant="teal">Pasar a {{ $siguiente->etiqueta() }}</x-button>
                        </form>
                    @endif
                @endforeach
            </div>
        @endif
    </section>
@endif
