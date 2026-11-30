@if (session('aviso'))
    <div class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
        {{ session('aviso') }}
    </div>
@endif