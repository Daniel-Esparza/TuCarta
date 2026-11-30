<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacidadTest extends TestCase
{
    public function test_la_pagina_de_privacidad_abre_en_el_dominio_principal(): void
    {
        $this->get('http://'.config('tucarta.dominio').'/privacidad')
            ->assertOk()
            ->assertSee('Política de privacidad')
            ->assertSee('Cómo eliminar tus datos');
    }

    public function test_la_pagina_de_terminos_abre_en_el_dominio_principal(): void
    {
        $this->get('http://'.config('tucarta.dominio').'/terminos')
            ->assertOk()
            ->assertSee('Términos de servicio');
    }
}