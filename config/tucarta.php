<?php

return [

    // Cada negocio se abre en {subdominio}.{dominio}
    'dominio' => env('TUCARTA_DOMINIO', 'tucarta.localhost'),

    // Subdominios que nunca son un negocio (US-02). traefik lo usa el servidor.
    'reservados' => ['auth', 'www', 'admin', 'api', 'app', 'mail', 'traefik'],

    // Correo que aparece en la política de privacidad y en los términos.
    'contacto_email' => env('TUCARTA_CONTACTO', 'contacto@tucarta.local'),

];
