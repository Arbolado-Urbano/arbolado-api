<?php

namespace Tests\Feature;

use Tests\TestCase;

class CorsTest extends TestCase
{
    public function test_el_preflight_permite_credenciales_y_se_guarda_dos_horas(): void
    {
        $this->options('/arboles', [], [
            'Origin' => 'https://arboladourbano.com',
            'Access-Control-Request-Method' => 'POST',
        ])
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'https://arboladourbano.com')
            ->assertHeader('Access-Control-Allow-Credentials', 'true')
            ->assertHeader('Access-Control-Max-Age', '7200');
    }

    public function test_permite_cerrar_la_sesion_desde_el_cliente(): void
    {
        $this->options('/sesion', [], [
            'Origin' => 'https://arboladourbano.com',
            'Access-Control-Request-Method' => 'DELETE',
        ])->assertHeader('Access-Control-Allow-Methods', 'GET, PUT, POST, DELETE');
    }
}
