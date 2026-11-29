<div class="space-y-2">
    <p class="text-sm font-bold">Entra con tu cuenta (opcional)</p>

    <a href="{{ route('social.redirect', ['proveedor' => 'google', 'volver' => url()->current()]) }}"
       class="flex w-full items-center justify-center rounded-lg border bg-white px-3 py-2 text-sm font-bold">
        Continuar con Google
    </a>

    <a href="{{ route('social.redirect', ['proveedor' => 'facebook', 'volver' => url()->current()]) }}"
       class="flex w-full items-center justify-center rounded-lg border bg-white px-3 py-2 text-sm font-bold">
        Continuar con Facebook
    </a>

    <p class="text-xs text-gray-500">También puedes seguir como invitado con tu nombre.</p>
</div>