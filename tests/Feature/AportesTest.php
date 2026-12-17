<?php

namespace Tests\Feature;

use App\Mail\Aporte as AporteCorreo;
use App\Mail\AporteConfirmacion;
use App\Models\Aporte;
use App\Models\Especie;
use App\Models\Fuente;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class AportesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Datos mínimos válidos para enviar un aporte.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function datosAporte(array $datos = []): array
    {
        return array_merge([
            'email' => 'vecina@example.com',
            'name' => 'Vecina',
            'coordinates' => '-34.6,-58.4',
            'species' => 'Un jacarandá',
            'captcha' => 'token',
            'uuid' => (string) Str::uuid(),
        ], $datos);
    }

    public function test_crea_un_aporte_y_una_fuente_nueva(): void
    {
        Mail::fake();

        $this->postJson('/aportes', $this->datosAporte([
            'website' => 'https://example.com',
            'height' => '8',
            'notes' => 'Frente a la plaza',
        ]))->assertOk();

        $fuente = Fuente::where('email', 'vecina@example.com')->sole();
        $this->assertSame('Vecina', $fuente->nombre);
        $this->assertSame('https://example.com', $fuente->url);
        $this->assertDatabaseHas('aportes', [
            'fuente_id' => $fuente->id,
            'especie' => 'Un jacarandá',
            'especie_id' => null,
            'altura' => 8,
            'notas' => 'Frente a la plaza',
            'cargado' => null,
        ]);
    }

    public function test_usa_el_nombre_de_la_especie_existente(): void
    {
        Mail::fake();
        $especie = Especie::factory()->create([
            'nombre_cientifico' => 'Jacaranda mimosifolia',
            'nombre_comun' => 'Jacarandá',
            'url' => 'jacaranda-mimosifolia',
        ]);

        $this->postJson('/aportes', $this->datosAporte(['species' => null, 'speciesUrl' => 'jacaranda-mimosifolia']))
            ->assertOk();

        $aporte = Aporte::sole();
        $this->assertSame($especie->id, $aporte->especie_id);
        $this->assertSame('Jacarandá (Jacaranda mimosifolia)', $aporte->especie);
    }

    public function test_reutiliza_la_fuente_existente_del_email(): void
    {
        Mail::fake();
        $fuente = Fuente::factory()->create(['email' => 'vecina@example.com', 'nombre' => 'Nombre viejo']);

        $this->postJson('/aportes', $this->datosAporte())->assertOk();
        $this->postJson('/aportes', $this->datosAporte(['name' => 'Nombre nuevo']))->assertOk();

        $this->assertSame(1, Fuente::where('email', 'vecina@example.com')->count());
        $this->assertSame('Nombre nuevo', $fuente->fresh()->nombre);
        $this->assertSame([$fuente->id, $fuente->id], Aporte::orderBy('id')->pluck('fuente_id')->all());
    }

    public function test_devuelve_404_si_la_especie_no_existe(): void
    {
        Mail::fake();

        $this->postJson('/aportes', $this->datosAporte(['species' => null, 'speciesUrl' => 'no-existe']))
            ->assertNotFound();

        $this->assertSame(0, Aporte::count());
        $this->assertSame(0, Fuente::count());
        Mail::assertNothingSent();
    }

    public function test_envia_los_correos_al_admin_y_al_usuario(): void
    {
        Mail::fake();

        $this->postJson('/aportes', $this->datosAporte())->assertOk();

        Mail::assertSent(AporteCorreo::class, function (AporteCorreo $mail) {
            $mail->render();

            return $mail->hasTo(config('mail.admin_email'));
        });
        Mail::assertSent(AporteConfirmacion::class, function (AporteConfirmacion $mail) {
            $mail->render();

            return $mail->hasTo('vecina@example.com');
        });
    }

    public function test_rechaza_aportes_de_fuentes_censistas(): void
    {
        Mail::fake();
        $fuente = Fuente::factory()->create(['email' => 'censo@example.com']);
        Usuario::factory()->for($fuente, 'source')->create();

        $this->postJson('/aportes', $this->datosAporte(['email' => 'censo@example.com']))
            ->assertConflict()
            ->assertExactJson(['error' => 'census_source']);

        $this->assertSame(0, Aporte::count());
        Mail::assertNothingSent();
    }

    public function test_valida_los_datos_del_aporte(): void
    {
        $this->postJson('/aportes', $this->datosAporte([
            'email' => 'no-es-un-email',
            'name' => null,
            'coordinates' => '-34.6',
            'species' => null,
            'health' => str_repeat('a', 256),
            'development' => str_repeat('a', 256),
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'email',
            'name',
            'coordinates',
            'species',
            'speciesUrl',
            'health',
            'development',
        ]);
    }

    public function test_requiere_captcha_valido(): void
    {
        $this->captchaValido(false);

        $this->postJson('/aportes', $this->datosAporte())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('captcha');
    }

    public function test_requiere_uuid(): void
    {
        $this->postJson('/aportes', $this->datosAporte(['uuid' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('uuid');
    }

    public function test_el_mismo_uuid_crea_un_solo_aporte(): void
    {
        Mail::fake();
        $datos = $this->datosAporte();

        $this->postJson('/aportes', $datos)->assertOk();
        $this->postJson('/aportes', $datos)->assertOk();

        $this->assertSame($datos['uuid'], Aporte::sole()->uuid);
        Mail::assertSent(AporteCorreo::class, 1);
        Mail::assertSent(AporteConfirmacion::class, 1);
    }
}
