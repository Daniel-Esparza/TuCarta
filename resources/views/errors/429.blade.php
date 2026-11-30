<x-aviso-pagina codigo="429" titulo="Demasiados intentos seguidos"
    mensaje="Por seguridad pausamos tus intentos un momento. Espera un minuto y vuelve a intentarlo.">
    <x-button variant="outline" :href="url()->previous()">Volver</x-button>
</x-aviso-pagina>
