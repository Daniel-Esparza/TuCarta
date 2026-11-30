<x-aviso-pagina codigo="403" titulo="No tienes acceso a esta sección"
    :mensaje="(isset($exception) && $exception->getMessage() !== '' ? $exception->getMessage() : 'Tu cuenta no tiene permiso para ver esta página.').' Si lo necesitas, pide el permiso al dueño del negocio.'">
    <x-button variant="outline" :href="url()->previous()">Volver</x-button>
    @auth
        <x-button :href="App\Http\Controllers\Auth\LoginController::inicioDe(auth()->user())">Ir a mi inicio</x-button>
    @endauth
</x-aviso-pagina>
