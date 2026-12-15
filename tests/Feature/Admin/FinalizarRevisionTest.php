<?php

namespace Tests\Feature\Admin;

use App\Mail\AportePublicado;
use App\Models\Aporte;
use App\Models\Arbol;
use App\Models\Especie;
use App\Models\Fuente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FinalizarRevisionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crear una fuente con un aporte aprobado y uno rechazado.
     *
     * @param  array<string, mixed>  $fuente
     * @return array{0: \App\Models\Fuente, 1: \App\Models\Aporte, 2: \App\Models\Aporte}
     */
    private function fuenteConDecisiones(array $fuente = []): array
    {
        $fuente = Fuente::factory()->create(array_merge(['slug' => 'vecina', 'email' => 'vecina@example.com'], $fuente));
        $aprobado = Aporte::factory()->aprobado()->for($fuente, 'source')
            ->create(['especie_id' => Especie::factory()->create()->id, 'altura' => 5, 'notas' => 'Nota']);
        $rechazado = Aporte::factory()->rechazado()->for($fuente, 'source')->create();

        return [$fuente, $aprobado, $rechazado];
    }

    /**
     * Datos válidos para finalizar la revisión.
     *
     * @param  array<int, int>  $ids
     * @return array<string, mixed>
     */
    private function datosFinalizacion(array $ids): array
    {
        return ['asunto' => 'Gracias', 'mensaje' => 'Publicamos tu aporte.', 'ids' => $ids];
    }

    public function test_muestra_la_vista_previa(): void
    {
        [$fuente, $aprobado, $rechazado] = $this->fuenteConDecisiones();
        Aporte::factory()->for($fuente, 'source')->create(); // Pendiente: no se incluye

        $this->getJson("/admin/fuentes/{$fuente->id}/revision", $this->adminHeaders())
            ->assertOk()
            ->assertJson([
                'fuente_id' => $fuente->id,
                'tiene_email' => true,
                'slug' => 'vecina',
                'url_mapa' => 'https://arboladourbano.com/fuente/vecina',
                'aprobados' => 1,
                'rechazados' => 1,
                'ids' => [$aprobado->id, $rechazado->id],
                'puede_finalizar' => true,
            ]);
    }

    public function test_la_vista_previa_indica_si_no_hay_nada_para_finalizar(): void
    {
        $fuente = Fuente::factory()->create(['email' => null, 'slug' => null]);

        $this->getJson("/admin/fuentes/{$fuente->id}/revision", $this->adminHeaders())
            ->assertOk()
            ->assertJson([
                'tiene_email' => false,
                'url_mapa' => null,
                'ids' => [],
                'puede_finalizar' => false,
            ]);
    }

    public function test_la_vista_previa_devuelve_404_si_la_fuente_no_existe(): void
    {
        $this->getJson('/admin/fuentes/999/revision', $this->adminHeaders())->assertNotFound();
    }

    public function test_publica_los_aprobados_y_notifica_a_la_fuente(): void
    {
        Mail::fake();
        [$fuente, $aprobado, $rechazado] = $this->fuenteConDecisiones(['localidad' => 'Rosario']);

        $this->postJson(
            "/admin/fuentes/{$fuente->id}/finalizar",
            $this->datosFinalizacion([$aprobado->id, $rechazado->id]),
            $this->adminHeaders(),
        )->assertOk()->assertExactJson([
            'estado' => 'finalizado',
            'aprobados' => 1,
            'rechazados' => 1,
            'total' => 2,
            'correo' => 'enviado',
        ]);

        $arbol = Arbol::sole();
        $this->assertSame($aprobado->especie_id, $arbol->especie_id);
        $this->assertSame('Rosario', $arbol->localidad);
        $this->assertDatabaseHas('registros', [
            'arbol_id' => $arbol->id,
            'fuente_id' => $fuente->id,
            'altura' => 5,
            'notas' => 'Nota',
        ]);
        $this->assertSame(1, (int) $aprobado->fresh()->cargado);
        $this->assertSame(2, (int) $rechazado->fresh()->cargado);
        Mail::assertSent(AportePublicado::class, fn (AportePublicado $mail) => $mail->hasTo('vecina@example.com')
            && $mail->datos['cantidad'] === 1
            && $mail->datos['url_mapa'] === 'https://arboladourbano.com/fuente/vecina');
    }

    public function test_finalizar_dos_veces_no_duplica_los_arboles(): void
    {
        Mail::fake();
        [$fuente, $aprobado, $rechazado] = $this->fuenteConDecisiones();
        $datos = $this->datosFinalizacion([$aprobado->id, $rechazado->id]);

        $this->postJson("/admin/fuentes/{$fuente->id}/finalizar", $datos, $this->adminHeaders())->assertOk();
        $this->postJson("/admin/fuentes/{$fuente->id}/finalizar", $datos, $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('aportes');

        $this->assertSame(1, Arbol::count());
        Mail::assertSentCount(1);
    }

    public function test_rechaza_si_los_aportes_cambiaron_desde_la_vista_previa(): void
    {
        Mail::fake();
        [$fuente, $aprobado] = $this->fuenteConDecisiones();

        $this->postJson("/admin/fuentes/{$fuente->id}/finalizar", $this->datosFinalizacion([$aprobado->id]), $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('aportes');

        $this->assertSame(0, Arbol::count());
        Mail::assertNothingSent();
    }

    public function test_rechaza_si_la_fuente_no_tiene_email_valido(): void
    {
        Mail::fake();
        [$fuente, $aprobado, $rechazado] = $this->fuenteConDecisiones(['email' => 'invalido']);

        $this->postJson("/admin/fuentes/{$fuente->id}/finalizar", $this->datosFinalizacion([$aprobado->id, $rechazado->id]), $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertSame(0, Arbol::count());
    }

    public function test_rechaza_publicar_aprobados_si_la_fuente_no_tiene_slug(): void
    {
        Mail::fake();
        [$fuente, $aprobado, $rechazado] = $this->fuenteConDecisiones(['slug' => null]);

        $this->postJson("/admin/fuentes/{$fuente->id}/finalizar", $this->datosFinalizacion([$aprobado->id, $rechazado->id]), $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('url_mapa');

        $this->assertSame(0, Arbol::count());
    }

    public function test_informa_si_se_publico_pero_fallo_el_correo(): void
    {
        [$fuente, $aprobado, $rechazado] = $this->fuenteConDecisiones();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP caído'));

        $this->postJson("/admin/fuentes/{$fuente->id}/finalizar", $this->datosFinalizacion([$aprobado->id, $rechazado->id]), $this->adminHeaders())
            ->assertServerError()
            ->assertJsonPath('estado', 'publicado_sin_notificar');

        $this->assertSame(1, Arbol::count());
        $this->assertSame(1, (int) $aprobado->fresh()->cargado);
    }

    public function test_valida_el_texto_del_correo(): void
    {
        $fuente = Fuente::factory()->create();

        $this->postJson("/admin/fuentes/{$fuente->id}/finalizar", ['asunto' => str_repeat('a', 201), 'ids' => []], $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['asunto', 'mensaje', 'ids']);
    }
}
