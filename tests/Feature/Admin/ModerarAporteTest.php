<?php

namespace Tests\Feature\Admin;

use App\Models\Aporte;
use App\Models\Especie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerarAporteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Datos mínimos válidos para aprobar un aporte.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function datosAprobacion(array $datos = []): array
    {
        return array_merge([
            'lat' => -34.6,
            'lng' => -58.4,
            'especie_id' => Especie::factory()->create()->id,
        ], $datos);
    }

    public function test_aprueba_un_aporte_con_los_datos_corregidos(): void
    {
        $aporte = Aporte::factory()->create();
        $datos = $this->datosAprobacion(['altura' => 7.5, 'notas' => 'Corregido']);

        $this->postJson("/admin/aportes/{$aporte->id}/aprobar", $datos, $this->adminHeaders())
            ->assertOk()
            ->assertExactJson(['estado' => 'aprobado_pendiente', 'cargado' => -1]);

        $this->assertDatabaseHas('aportes', [
            'id' => $aporte->id,
            'cargado' => -1,
            'especie_id' => $datos['especie_id'],
            'altura' => 7.5,
            'notas' => 'Corregido',
        ]);
    }

    public function test_permite_cambiar_una_decision_no_finalizada(): void
    {
        $aporte = Aporte::factory()->aprobado()->create();

        $this->postJson("/admin/aportes/{$aporte->id}/rechazar", [], $this->adminHeaders())
            ->assertOk()
            ->assertExactJson(['estado' => 'rechazado_pendiente', 'cargado' => -2]);

        $this->assertSame(-2, (int) $aporte->fresh()->cargado);
    }

    public function test_no_permite_moderar_un_aporte_finalizado(): void
    {
        $aporte = Aporte::factory()->publicado()->create();

        $this->postJson("/admin/aportes/{$aporte->id}/aprobar", $this->datosAprobacion(), $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('aporte');
        $this->postJson("/admin/aportes/{$aporte->id}/rechazar", [], $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('aporte');

        $this->assertSame(1, (int) $aporte->fresh()->cargado);
    }

    public function test_valida_los_datos_de_aprobacion(): void
    {
        $aporte = Aporte::factory()->create();

        $this->postJson("/admin/aportes/{$aporte->id}/aprobar", [
            'lat' => 100,
            'lng' => -200,
            'especie_id' => 999,
            'altura' => -1,
        ], $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lat', 'lng', 'especie_id', 'altura']);

        $this->assertNull($aporte->fresh()->cargado);
    }

    public function test_devuelve_404_si_el_aporte_no_existe(): void
    {
        $this->postJson('/admin/aportes/999/rechazar', [], $this->adminHeaders())
            ->assertNotFound();
    }
}
