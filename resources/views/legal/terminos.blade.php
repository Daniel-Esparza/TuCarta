<x-layouts.app title="Términos de servicio">
    <article class="mx-auto mt-6 w-full max-w-2xl space-y-4 rounded-2xl border border-brand-beigeBorder bg-brand-beigeCard px-6 py-8 text-sm leading-relaxed">
        <h1 class="text-2xl font-extrabold">Términos de servicio</h1>
        <p class="text-xs text-gray-600">Última actualización: 29 de noviembre de 2026</p>

        <h2 class="text-lg font-bold">Qué es TuCarta</h2>
        <p>TuCarta permite a los negocios publicar su menú y recibir pedidos de sus clientes. TuCarta no prepara, vende ni entrega los productos: esa responsabilidad es del negocio.</p>

        <h2 class="text-lg font-bold">Cuenta de cliente</h2>
        <p>Puedes pedir sin cuenta. Si entras con Google o Facebook, eres responsable de la seguridad de tu cuenta de ese proveedor.</p>

        <h2 class="text-lg font-bold">Pedidos y precios</h2>
        <p>Los precios, disponibilidad y horarios los define cada negocio. El pedido queda registrado con el precio vigente al confirmarlo. El negocio puede aceptarlo, modificarlo o rechazarlo.</p>

        <h2 class="text-lg font-bold">Uso correcto</h2>
        <p>No debes usar TuCarta para enviar pedidos falsos, datos de otra persona ni contenido ilegal.</p>

        <h2 class="text-lg font-bold">Cambios y suspensión</h2>
        <p>Podemos modificar estos términos o suspender cuentas que incumplan lo anterior. Te avisaremos de cambios importantes en esta página.</p>

        <h2 class="text-lg font-bold">Privacidad</h2>
        <p>El tratamiento de tus datos se describe en la <a class="underline" href="{{ route('privacidad') }}">política de privacidad</a>.</p>

        <h2 class="text-lg font-bold">Contacto</h2>
        <p>{{ config('tucarta.contacto_email') }}</p>
    </article>
</x-layouts.app>