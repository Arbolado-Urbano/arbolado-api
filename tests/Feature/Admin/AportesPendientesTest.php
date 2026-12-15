<?php

namespace Tests\Feature\Admin;

use App\Models\Aporte;
use App\Models\Fuente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AportesPendientesTest extends TestCase
{
    use RefreshDatabase;

    public function test_agrupa_los_aportes_sin_finalizar_por_fuente(): void
    {
        $fuente = Fuente::factory()->create(['nombre' => 'Vecina', 'slug' => 'vecina']);
        Aporte::factory()->count(2)->for($fuente, 'source')->create();
        Aporte::factory()->aprobado()->for($fuente, 'source')->create();
        Aporte::factory()->rechazado()->for($fuente, 'source')->create();
        Aporte::factory()->publicado()->for($fuente, 'source')->create();
        Aporte::factory()->create();

        $this->getJson('/admin/aportes/pendientes', $this->adminHeaders())
            ->assertOk()
            ->assertJsonPath('total_pendientes', 3)
            ->assertJsonPath('total_aportes', 5)
            ->assertJsonPath('total_fuentes', 2)
            ->assertJsonPath('fuentes.0.fuente_id', $fuente->id)
            ->assertJsonPath('fuentes.0.nombre', 'Vecina')
            ->assertJsonPath('fuentes.0.slug', 'vecina')
            ->assertJsonPath('fuentes.0.cantidad_pendientes', 2)
            ->assertJsonPath('fuentes.0.cantidad_aprobados_sin_notificar', 1)
            ->assertJsonPath('fuentes.0.cantidad_rechazados_sin_notificar', 1)
            ->assertJsonCount(4, 'fuentes.0.aportes');
    }

    public function test_devuelve_listas_vacias_si_no_hay_aportes(): void
    {
        $this->getJson('/admin/aportes/pendientes', $this->adminHeaders())
            ->assertOk()
            ->assertExactJson([
                'total_pendientes' => 0,
                'total_aportes' => 0,
                'total_fuentes' => 0,
                'fuentes' => [],
            ]);
    }
}
