{{-- US-19b: el cliente intenta pedir fuera del horario o durante un cierre temporal. --}}
<x-aviso-pagina :titulo="$negocio->nombre.' está cerrado en este momento'"
                :mensaje="$negocio->cerrado_temporal
                    ? 'El negocio cerró temporalmente y no recibe pedidos por ahora. Tu carrito se queda guardado para cuando vuelva a abrir.'
                    : 'Está fuera de su horario de atención. Tu carrito se queda guardado: revisa el horario en el menú y haz tu pedido cuando abra.'">
    <x-button variant="outline" :href="route('seguimiento.formulario')">Consulta tu pedido</x-button>
    <x-button :href="route('negocio.publico')">Ver el menú y el horario</x-button>
</x-aviso-pagina>
