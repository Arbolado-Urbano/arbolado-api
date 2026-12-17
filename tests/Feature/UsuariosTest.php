<?php

namespace Tests\Feature;

use App\Models\Fuente;
use App\Models\SesionCensista;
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

    public function test_abre_una_sesion_con_una_cookie_segura(): void
    {
        $usuario = Usuario::factory()->create(['codigo' => 'ABC-123']);

        $cookie = $this->postJson('/usuarios', ['code' => 'ABC-123', 'captcha' => 'token'])
            ->assertOk()
            ->getCookie(SesionCensista::COOKIE, false);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $cookie->getValue());
        $this->assertTrue($cookie->isSecure());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame('/', $cookie->getPath());
        $this->assertNull($cookie->getDomain());
        $this->assertEqualsWithDelta(SesionCensista::DIAS_MAXIMO * 86400, $cookie->getMaxAge(), 5);

        $sesion = SesionCensista::sole();
        $this->assertSame($usuario->id, $sesion->usuario_id);
        // Solo se guarda el hash del token
        $this->assertSame(hash('sha256', $cookie->getValue()), $sesion->token_hash);
    }

    public function test_sin_recordar_datos_la_cookie_no_tiene_max_age(): void
    {
        Usuario::factory()->create(['codigo' => 'ABC-123']);

        $cookie = $this->postJson('/usuarios', ['code' => 'ABC-123', 'captcha' => 'token', 'remember' => '0'])
            ->assertOk()
            ->getCookie(SesionCensista::COOKIE, false);

        $this->assertSame(0, $cookie->getExpiresTime());
        $this->assertStringNotContainsString('Max-Age', (string) $cookie);
        $this->assertEqualsWithDelta(now()->addHour()->getTimestamp(), SesionCensista::sole()->expira_en->getTimestamp(), 5);
    }

    public function test_validar_otro_codigo_reemplaza_la_sesion_del_navegador(): void
    {
        Usuario::factory()->create(['codigo' => 'ABC-123']);
        $otro = Usuario::factory()->create(['codigo' => 'XYZ-789']);

        $this->abrirSesion('ABC-123');
        $this->abrirSesion('XYZ-789');

        $this->assertSame($otro->id, SesionCensista::sole()->usuario_id);
    }

    public function test_borra_las_sesiones_vencidas_al_abrir_una(): void
    {
        Usuario::factory()->create(['codigo' => 'ABC-123']);
        Usuario::factory()->create(['codigo' => 'XYZ-789']);
        $this->postJson('/usuarios', ['code' => 'ABC-123', 'captcha' => 'token', 'remember' => '0'])->assertOk();

        $this->travel(2)->hours();
        $this->postJson('/usuarios', ['code' => 'XYZ-789', 'captcha' => 'token'])->assertOk();

        $this->assertSame(1, SesionCensista::count());
    }

    public function test_no_abre_sesion_si_el_codigo_no_existe(): void
    {
        $response = $this->postJson('/usuarios', ['code' => 'NO-EXISTE', 'captcha' => 'token'])->assertNotFound();

        $this->assertNull($response->getCookie(SesionCensista::COOKIE, false));
        $this->assertSame(0, SesionCensista::count());
    }

    public function test_limita_los_intentos_por_minuto(): void
    {
        foreach (range(1, 10) as $intento) {
            $this->postJson('/usuarios', ['code' => 'NO-EXISTE', 'captcha' => 'token'])->assertNotFound();
        }

        $this->postJson('/usuarios', ['code' => 'NO-EXISTE', 'captcha' => 'token'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');

        $this->travel(61)->seconds();
        $this->postJson('/usuarios', ['code' => 'NO-EXISTE', 'captcha' => 'token'])->assertNotFound();
    }

    public function test_limita_los_intentos_por_hora(): void
    {
        foreach (range(1, 5) as $minuto) {
            foreach (range(1, 10) as $intento) {
                $this->postJson('/usuarios', ['code' => 'NO-EXISTE', 'captcha' => 'token'])->assertNotFound();
            }
            $this->travel(61)->seconds();
        }

        $this->postJson('/usuarios', ['code' => 'NO-EXISTE', 'captcha' => 'token'])->assertTooManyRequests();
    }
}
