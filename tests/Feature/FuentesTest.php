<?php

namespace Tests\Feature;

use App\Models\Arbol;
use App\Models\Fuente;
use App\Models\Registro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FuentesTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_los_arboles_de_la_fuente(): void
    {
        $fuente = Fuente::factory()->create(['slug' => 'cihe']);
        $propio = Registro::factory()->for($fuente, 'source')->create()->tree;
        $removido = Arbol::factory()->removido()->create();
        Registro::factory()->for($fuente, 'source')->for($removido, 'tree')->create();
        Registro::factory()->create(); // Árbol de otra fuente

        $response = $this->get('/fuentes/cihe')->assertOk();
        $arboles = json_decode($response->streamedContent(), true);

        $this->assertSame([$propio->id], array_column($arboles, 'id'));
        $this->assertSame($propio->especie_id, $arboles[0]['species']);
    }

    public function test_devuelve_una_lista_vacia_si_la_fuente_no_tiene_arboles(): void
    {
        Fuente::factory()->create(['slug' => 'cihe']);

        $response = $this->get('/fuentes/cihe')->assertOk();

        $this->assertSame([], json_decode($response->streamedContent(), true));
    }

    public function test_devuelve_404_si_la_fuente_no_existe(): void
    {
        $this->get('/fuentes/no-existe')->assertNotFound();
    }
}
