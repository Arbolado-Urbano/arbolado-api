<?php

namespace Tests\Feature;

use App\Models\Especie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EspeciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_las_especies_ordenadas_por_nombre_cientifico(): void
    {
        Especie::factory()->create(['nombre_cientifico' => 'Tipuana tipu']);
        Especie::factory()->create(['nombre_cientifico' => 'Jacaranda mimosifolia']);
        Especie::factory()->create(['nombre_cientifico' => '']);

        $response = $this->getJson('/especies')->assertOk();

        $this->assertSame(
            ['Jacaranda mimosifolia', 'Tipuana tipu'],
            array_column($response->json(), 'nombre_cientifico'),
        );
    }

    public function test_omite_los_campos_vacios(): void
    {
        Especie::factory()->create([
            'nombre_cientifico' => 'Tipuana tipu',
            'nombre_comun' => '',
            'icono' => null,
        ]);

        $especie = $this->getJson('/especies')->assertOk()->json(0);

        $this->assertArrayHasKey('nombre_cientifico', $especie);
        $this->assertArrayNotHasKey('nombre_comun', $especie);
        $this->assertArrayNotHasKey('icono', $especie);
    }

    public function test_filtra_las_especies_comestibles(): void
    {
        Especie::factory()->comestible()->create(['nombre_cientifico' => 'Morus alba']);
        Especie::factory()->create(['nombre_cientifico' => 'Tipuana tipu']);

        $this->getJson('/especies?comestibles')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.nombre_cientifico', 'Morus alba');
    }

    public function test_identificar_requiere_captcha_valido(): void
    {
        $this->captchaValido(false);

        $this->postJson('/identificar', ['captcha' => 'token'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('captcha');
    }

    public function test_identificar_sin_imagenes_devuelve_una_lista_vacia(): void
    {
        $this->postJson('/identificar', ['captcha' => 'token'])
            ->assertOk()
            ->assertExactJson([]);
    }
}
