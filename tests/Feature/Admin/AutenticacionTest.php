<?php

namespace Tests\Feature\Admin;

use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    public function test_rechaza_pedidos_sin_token(): void
    {
        $this->getJson('/admin/aportes/pendientes')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Acceso no autorizado']);
    }

    public function test_rechaza_un_token_incorrecto(): void
    {
        $this->getJson('/admin/aportes/pendientes', ['Authorization' => 'Bearer incorrecto'])
            ->assertUnauthorized();
    }

    public function test_rechaza_todo_si_no_hay_token_configurado(): void
    {
        config(['services.admin.token' => '']);

        $this->getJson('/admin/aportes/pendientes', ['Authorization' => 'Bearer '])
            ->assertUnauthorized();
    }
}
