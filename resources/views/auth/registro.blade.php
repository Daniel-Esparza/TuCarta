<x-layouts.app title="Crear cuenta - TuCarta">
    <div class="mx-auto mt-8 max-w-md rounded-xl border border-brand-beigeBorder bg-brand-beigeCard p-6 shadow-sm">
        <h1 class="mb-1 text-center text-2xl font-bold text-brand-dark">Crea tu cuenta</h1>
        <p class="mb-6 text-center text-sm text-brand-dark/70">Es opcional: con ella pides en cualquier negocio sin volver a escribir tus datos.</p>

        <form method="POST" action="{{ App\Support\Dominio::url(null, '/registro') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="volver" value="{{ $volver }}">

            <x-campo nombre="nombre" etiqueta="Tu nombre" required autofocus autocomplete="given-name" maxlength="120" />
            <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" required autocomplete="email" placeholder="correo@ejemplo.com" />
            <x-campo nombre="password" etiqueta="Contraseña" tipo="password" required autocomplete="new-password" ayuda="Al menos 8 caracteres." />
            <x-campo nombre="password_confirmation" etiqueta="Repite la contraseña" tipo="password" required autocomplete="new-password" />

            <x-button type="submit" class="w-full">Crear cuenta</x-button>
        </form>

        <p class="mt-6 text-center text-sm">
            ¿Ya tienes cuenta?
            <a href="{{ route('login', ['volver' => $volver]) }}" class="font-semibold text-brand-terracotta underline underline-offset-2">Inicia sesión</a>
        </p>
        <p class="mt-2 text-center text-sm">
            <a href="{{ $volver }}" class="text-brand-dark/70 underline underline-offset-2">Seguir como invitado</a>
        </p>
    </div>
</x-layouts.app>
