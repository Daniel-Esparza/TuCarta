@if (session('aviso'))
    <x-alerta tipo="error">{{ session('aviso') }}</x-alerta>
@endif
