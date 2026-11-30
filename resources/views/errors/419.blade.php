<x-aviso-pagina codigo="419" titulo="Tu sesión expiró"
    mensaje="Pasó mucho tiempo sin actividad y por seguridad el formulario ya no es válido. Vuelve a la página e inténtalo de nuevo.">
    <x-button :href="url()->previous()">Volver a intentarlo</x-button>
</x-aviso-pagina>
