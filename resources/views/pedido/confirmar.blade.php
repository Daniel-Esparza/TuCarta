@php
    $cliente = auth()->user()?->rol === App\Enums\Rol::Cliente ? auth()->user() : null;
    $claseCampo = 'mt-1 w-full min-h-[44px] rounded-lg border border-brand-beigeBorder bg-brand-beigeInput px-3.5 py-2.5 font-normal outline-none transition-colors duration-200 focus:border-brand-terracotta focus:ring-1 focus:ring-brand-terracotta';
@endphp

<x-layouts.app title="Confirmar pedido">
    <section class="mx-auto mt-6 w-full max-w-md space-y-4 rounded-2xl border border-brand-beigeBorder bg-brand-beigeCard px-6 py-8">
        <h1 class="text-2xl font-extrabold">Confirmar pedido</h1>

        <x-aviso-sesion />

        @if ($errors->any())
            <x-alerta tipo="error">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </x-alerta>
        @endif

        {{-- Resumen del carrito guardado en este navegador --}}
        <div id="resumen-carrito" class="space-y-2 rounded-xl border border-brand-beigeBorder bg-white/70 p-4 text-sm"></div>

        @guest
            <x-login-social />
            <p class="text-sm text-brand-dark/80">
                ¿Tienes cuenta?
                <a href="{{ route('login', ['volver' => url()->current()]) }}" class="font-semibold text-brand-terracotta underline underline-offset-2">Inicia sesión</a>
                o <a href="{{ App\Support\Dominio::url(null, '/registro').'?'.http_build_query(['volver' => url()->current()]) }}" class="font-semibold text-brand-terracotta underline underline-offset-2">crea una</a>.
                También puedes seguir como invitado.
            </p>
        @endguest

        @if ($cliente)
            <p class="text-sm text-brand-dark/80">Pides como <strong>{{ $cliente->nombre }}</strong> ({{ $cliente->email }}).</p>
        @endif

        <form method="POST" action="{{ route('pedido.store') }}" class="space-y-4">
            @csrf
            {{-- US-13 llena este campo con el carrito guardado en el navegador --}}
            <input type="hidden" name="carrito" id="carrito-input" value="{{ old('carrito') }}">

            <label class="block text-sm font-bold">
                Tu nombre
                <input name="cliente_nombre" value="{{ old('cliente_nombre', $cliente?->nombre) }}" maxlength="120" required autocomplete="name"
                       class="{{ $claseCampo }}">
            </label>

            {{-- US-20: tipo de pedido --}}
            <fieldset class="space-y-2">
                <legend class="text-sm font-bold">¿Cómo quieres tu pedido?</legend>
                @foreach ([
                    'en_sitio' => 'Consumo en el lugar',
                    'para_llevar' => 'Para llevar',
                    'domicilio' => 'Envío a domicilio',
                ] as $valor => $texto)
                    <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg border border-brand-beigeBorder bg-white px-3 py-2 text-sm font-semibold transition-colors duration-200 has-[:checked]:border-brand-terracotta has-[:checked]:bg-brand-terracotta/5">
                        <input type="radio" name="tipo_entrega" value="{{ $valor }}" required class="size-5 accent-brand-terracotta"
                               @checked(old('tipo_entrega') === $valor)>
                        {{ $texto }}
                    </label>
                @endforeach
            </fieldset>

            <div id="campos-domicilio" class="space-y-4" @if (old('tipo_entrega') !== 'domicilio') hidden @endif>
                <label class="block text-sm font-bold">
                    Dirección
                    <input name="direccion_entrega" value="{{ old('direccion_entrega') }}" maxlength="255" autocomplete="street-address"
                           class="{{ $claseCampo }}">
                </label>

                <label class="block text-sm font-bold">
                    Referencias (opcional)
                    <input name="referencias_entrega" value="{{ old('referencias_entrega') }}" maxlength="255"
                           class="{{ $claseCampo }}">
                </label>

                <p class="text-xs text-brand-dark/70">
                    El costo y la forma del envío se acuerdan directamente con el negocio por WhatsApp.
                </p>
            </div>

            <label class="block text-sm font-bold">
                Nota (opcional)
                <textarea name="notas" maxlength="500" rows="3" class="{{ $claseCampo }}">{{ old('notas') }}</textarea>
            </label>

            <x-button type="submit" id="boton-confirmar" class="w-full">Confirmar pedido</x-button>
        </form>
    </section>

    <script>
        (function () {
            var llave = @json('tucarta.carrito.' . $negocio->id);
            var campo = document.getElementById('carrito-input');
            var resumen = document.getElementById('resumen-carrito');
            var boton = document.getElementById('boton-confirmar');
            var lineas = [];

            try { lineas = JSON.parse(localStorage.getItem(llave) || '[]'); } catch (e) {}
            if (!Array.isArray(lineas)) { lineas = []; }

            function parrafo(texto, clase) {
                var p = document.createElement('p');
                p.textContent = texto;
                if (clase) { p.className = clase; }
                return p;
            }

            if (lineas.length === 0) {
                resumen.appendChild(parrafo('Tu carrito está vacío. Vuelve al menú y agrega tus productos.'));
                boton.disabled = true;
                return;
            }

            // El servidor espera item_id, cantidad y opciones; los precios los calcula él (US-14a).
            campo.value = JSON.stringify(lineas.map(function (l) {
                return { item_id: l.producto_id, cantidad: l.cantidad, opciones: l.opciones || [] };
            }));

            var total = 0;
            resumen.appendChild(parrafo('Tu pedido', 'font-bold'));
            var lista = document.createElement('ul');
            lista.className = 'space-y-1';
            lineas.forEach(function (l) {
                var li = document.createElement('li');
                li.textContent = l.cantidad + ' × ' + l.nombre + (l.opciones_texto ? ' (' + l.opciones_texto + ')' : '');
                lista.appendChild(li);
                total += (l.precio_unitario || 0) * l.cantidad;
            });
            resumen.appendChild(lista);
            resumen.appendChild(parrafo('Total estimado: $' + total.toFixed(2) + ' (el negocio confirma el precio final)', 'font-semibold'));

            // Evita enviar el pedido dos veces con un doble clic.
            boton.form.addEventListener('submit', function () {
                boton.disabled = true;
                boton.textContent = 'Enviando pedido…';
            });
        })();
    </script>

    <script>
        (function () {
            var radios = document.querySelectorAll('input[name="tipo_entrega"]');
            var bloque = document.getElementById('campos-domicilio');
            var campos = bloque.querySelectorAll('input');

            function actualizar() {
                var elegido = document.querySelector('input[name="tipo_entrega"]:checked');
                var esDomicilio = elegido && elegido.value === 'domicilio';
                bloque.hidden = !esDomicilio;
                campos.forEach(function (c) { c.disabled = !esDomicilio; });
            }

            radios.forEach(function (r) { r.addEventListener('change', actualizar); });
            actualizar();
        })();
    </script>
</x-layouts.app>
