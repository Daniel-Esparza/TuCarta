{{-- US-21: botones para pasar el pedido a un estado permitido. Solo con permiso avanzar_pedidos. --}}
@php
    $puedeAvanzar = auth()->user()?->tienePermiso(\App\Enums\ClavePermiso::AvanzarPedidos);
    $siguientes = $pedido->estado->siguientes($pedido->tipo_entrega);
@endphp

@if ($puedeAvanzar)
    <section class="flex flex-col gap-3 rounded-2xl border border-brand-beigeBorder bg-brand-beigeCard p-4 text-sm">
        <h2 class="text-xs font-bold uppercase tracking-widest">Cambiar estado</h2>

        @if (session('status'))
            <p class="font-semibold text-brand-teal" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->has('estado'))
            <p class="font-semibold text-brand-terracottaHover" role="alert">{{ $errors->first('estado') }}</p>
        @endif

        @if ($siguientes === [])
            <p class="text-brand-dark/70">Este pedido ya está {{ mb_strtolower($pedido->estado->etiqueta()) }} y no admite más cambios.</p>
        @else
            <div class="flex flex-wrap gap-2">
                @foreach ($siguientes as $siguiente)
                    <form method="POST" action="{{ route('pedidos.estado', $pedido) }}"
                          @if ($siguiente === \App\Enums\EstadoPedido::Cancelado) onsubmit="return confirm('¿Cancelar este pedido?')" @endif>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="estado" value="{{ $siguiente->value }}">
                        <button type="submit"
                                class="rounded-full border px-4 py-2 text-sm font-semibold {{ $siguiente === \App\Enums\EstadoPedido::Cancelado ? 'border-brand-dark/40 text-brand-dark' : 'border-brand-teal bg-brand-teal text-white' }}">
                            {{ $siguiente === \App\Enums\EstadoPedido::Cancelado ? 'Cancelar pedido' : 'Pasar a '.$siguiente->etiqueta() }}
                        </button>
                    </form>
                @endforeach
            </div>
        @endif
    </section>
@endif
