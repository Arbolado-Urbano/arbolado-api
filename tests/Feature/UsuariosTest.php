<?php

namespace Tests\Feature;

use App\Models\Fuente;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    public function test_devuelve_la_fuente_del_usuario(): void
    {
        $fuente = Fuente::factory()->create(['slug' => 'cihe', 'lat' => -34.5, 'lng' => -58.4]);
        Usuario::factory()->for($fuente, 'source')->create(['codigo' => 'ABC-123']);

        $this->postJson('/usuarios', ['code' => 'ABC-123', 'captcha' => 'token'])
            ->assertOk()
            ->assertExactJson(['slug' => 'cihe', 'lat' => -34.5, 'lng' => -58.4]);
    }

    public function test_devuelve_coordenadas_nulas_si_la_fuente_no_tiene(): void
    {
        $fuente = Fuente::factory()->create(['lat' => null, 'lng' => null]);
        Usuario::factory()->for($fuente, 'source')->create(['codigo' => 'ABC-123']);

        $this->postJson('/usuarios', ['code' => 'ABC-123', 'captcha' => 'token'])
            ->assertOk()
            ->assertJsonPath('lat', null)
            ->assertJsonPath('lng', null);
    }

    public function test_devuelve_404_si_el_codigo_no_existe(): void
    {
        $this->postJson('/usuarios', ['code' => 'NO-EXISTE', 'captcha' => 'token'])
            ->assertNotFound();
    }

    public function test_requiere_captcha_valido(): void
    {
        $this->captchaValido(false);

        $this->postJson('/usuarios', ['code' => 'ABC-123', 'captcha' => 'token'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('captcha');
    }
}
