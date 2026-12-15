<?php

namespace Tests\Feature;

use App\Jobs\EnviarNuevoArbolEmail;
use App\Models\Arbol;
use App\Models\Especie;
use App\Models\Fuente;
use App\Models\Registro;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArbolesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Leer el listado de árboles de una respuesta en streaming.
     *
     * @param  string  $uri
     * @return array<int, array<string, mixed>>
     */
    private function listar(string $uri): array
    {
        return json_decode($this->get($uri)->assertOk()->streamedContent(), true);
    }

    /**
     * Datos mínimos válidos para cargar un árbol.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function datosArbol(array $datos = []): array
    {
        return array_merge([
            'code' => 'ABC-123',
            'coordinates' => '-34.6,-58.4',
            'species' => 'Tipuana tipu',
            'captcha' => 'token',
        ], $datos);
    }

    public function test_lista_todos_los_arboles(): void
    {
        $arbol = Arbol::factory()->create();
        $removido = Arbol::factory()->removido()->create();

        $arboles = $this->listar('/arboles');

        $this->assertCount(2, $arboles);
        $this->assertSame(
            ['id' => $arbol->id, 'species' => $arbol->especie_id, 'deleted' => null],
            array_intersect_key($arboles[0], array_flip(['id', 'species', 'deleted'])),
        );
        $this->assertSame('1', $arboles[1]['deleted']);
    }

    public function test_incluye_el_encabezado_last_modified(): void
    {
        Arbol::factory()->create(['updated_at' => '2026-01-02 03:04:05']);

        $this->get('/arboles')->assertHeader('Last-Modified');
    }

    public function test_filtra_los_arboles_comestibles(): void
    {
        $comestible = Arbol::factory()->for(Especie::factory()->comestible(), 'species')->create();
        Arbol::factory()->create();

        $this->assertSame([$comestible->id], array_column($this->listar('/arboles?comestibles'), 'id'));
    }

    public function test_filtra_los_arboles_modificados_desde_una_fecha(): void
    {
        Arbol::factory()->create(['updated_at' => '2026-01-01 00:00:00']);
        $mismoSegundo = Arbol::factory()->create(['updated_at' => '2026-02-01 00:00:00']);
        $posterior = Arbol::factory()->create(['updated_at' => '2026-03-01 00:00:00']);

        $arboles = $this->listar('/arboles?fecha='.urlencode('2026-02-01 00:00:00'));

        $this->assertSame([$mismoSegundo->id, $posterior->id], array_column($arboles, 'id'));
    }

    public function test_muestra_el_detalle_de_un_arbol_sin_las_notas(): void
    {
        $registro = Registro::factory()->create(['notas' => 'Nota interna']);

        $this->getJson('/arboles/'.$registro->arbol_id)
            ->assertOk()
            ->assertJsonPath('id', $registro->arbol_id)
            ->assertJsonPath('species.id', $registro->tree->especie_id)
            ->assertJsonPath('records.0.source.id', $registro->fuente_id)
            ->assertJsonMissingPath('records.0.notas')
            ->assertJsonMissingPath('records.0.source.email');
    }

    public function test_devuelve_404_si_el_arbol_no_existe(): void
    {
        $this->getJson('/arboles/999')->assertNotFound();
    }

    public function test_carga_un_arbol_con_una_especie_nueva(): void
    {
        Queue::fake();
        $fuente = Fuente::factory()->create(['localidad' => 'La Plata']);
        $usuario = Usuario::factory()->for($fuente, 'source')->create(['codigo' => 'ABC-123']);

        $this->postJson('/arboles', $this->datosArbol([
            'height' => '12.5',
            'place' => 'plantera',
            'vitality' => 2,
            'notes' => 'Raíces expuestas',
        ]))->assertOk();

        $especie = Especie::where('nombre_cientifico', 'Tipuana tipu')->firstOrFail();
        $arbol = Arbol::sole();
        $this->assertSame($especie->id, $arbol->especie_id);
        $this->assertSame('La Plata', $arbol->localidad);
        $this->assertDatabaseHas('registros', [
            'arbol_id' => $arbol->id,
            'usuario_id' => $usuario->id,
            'fuente_id' => $fuente->id,
            'altura' => 12.5,
            'lugar' => 'plantera',
            'vitalidad' => 2,
            'notas' => 'Raíces expuestas',
        ]);
        Queue::assertPushed(EnviarNuevoArbolEmail::class);
    }

    public function test_carga_un_arbol_con_una_especie_existente(): void
    {
        Queue::fake();
        $especie = Especie::factory()->create(['url' => 'tipuana-tipu']);
        Usuario::factory()->create(['codigo' => 'ABC-123']);

        $this->postJson('/arboles', $this->datosArbol(['species' => null, 'speciesUrl' => 'tipuana-tipu']))
            ->assertOk();

        $this->assertSame($especie->id, Arbol::sole()->especie_id);
        $this->assertSame(1, Especie::count());
    }

    public function test_devuelve_404_si_la_especie_no_existe(): void
    {
        Queue::fake();
        Usuario::factory()->create(['codigo' => 'ABC-123']);

        $this->postJson('/arboles', $this->datosArbol(['species' => null, 'speciesUrl' => 'no-existe']))
            ->assertNotFound();

        $this->assertSame(0, Arbol::count());
        Queue::assertNothingPushed();
    }

    public function test_usa_la_localidad_por_defecto_si_la_fuente_no_tiene(): void
    {
        Queue::fake();
        Usuario::factory()->for(Fuente::factory()->state(['localidad' => null]), 'source')->create(['codigo' => 'ABC-123']);

        $this->postJson('/arboles', $this->datosArbol())->assertOk();

        $this->assertSame('CABA', Arbol::sole()->localidad);
    }

    public function test_genera_ids_de_censo_consecutivos_por_manzana(): void
    {
        Queue::fake();
        Usuario::factory()->create(['codigo' => 'ABC-123']);

        $this->postJson('/arboles', $this->datosArbol(['block' => 'm12']))->assertOk();
        $this->postJson('/arboles', $this->datosArbol(['block' => 'm12']))->assertOk();

        $this->assertSame(['M12-1', 'M12-2'], Arbol::orderBy('id')->pluck('id_censo')->all());
    }

    public function test_no_envia_correo_si_la_fuente_no_tiene_email(): void
    {
        Queue::fake();
        Usuario::factory()->for(Fuente::factory()->state(['email' => null]), 'source')->create(['codigo' => 'ABC-123']);

        $this->postJson('/arboles', $this->datosArbol())->assertOk();

        Queue::assertNotPushed(EnviarNuevoArbolEmail::class);
    }

    public function test_guarda_las_imagenes_para_adjuntarlas_al_correo(): void
    {
        Queue::fake();
        Storage::fake('local');
        Usuario::factory()->create(['codigo' => 'ABC-123']);

        $this->post('/arboles', $this->datosArbol([
            'block' => 'M1',
            'images' => [UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg')],
        ]))->assertOk();

        $this->assertCount(1, Storage::disk('local')->files('temp/email-images'));
        Queue::assertPushed(EnviarNuevoArbolEmail::class);
    }

    public function test_rechaza_un_codigo_de_censista_inexistente(): void
    {
        $this->postJson('/arboles', $this->datosArbol())->assertUnauthorized();

        $this->assertSame(0, Arbol::count());
    }

    public function test_valida_los_datos_del_arbol(): void
    {
        $this->postJson('/arboles', $this->datosArbol([
            'coordinates' => 'no-es-una-coordenada',
            'species' => null,
            'place' => 'vereda',
            'coverage' => '0-10',
            'vitality' => 5,
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'coordinates',
            'species',
            'speciesUrl',
            'place',
            'coverage',
            'vitality',
        ]);
    }

    public function test_requiere_captcha_valido(): void
    {
        $this->captchaValido(false);
        Usuario::factory()->create(['codigo' => 'ABC-123']);

        $this->postJson('/arboles', $this->datosArbol())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('captcha');
    }
}
