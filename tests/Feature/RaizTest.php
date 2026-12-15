<?php

namespace Tests\Feature;

use Tests\TestCase;

class RaizTest extends TestCase
{
    public function test_devuelve_la_version_de_la_api(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Arbolado Urbano API');
    }
}
