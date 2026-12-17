<?php

namespace Tests\Feature;

use App\Models\SesionCensista;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SesionTest extends TestCase
{
    use RefreshDatabase;

    public function test_cierra_la_sesion_y_vence_la_cookie(): void
    {
        Usuario::factory()->create(['codigo' => 'ABC-123']);
        $this->abrirSesion('ABC-123');

        $cookie = $this->deleteJson('/sesion')
            ->assertNoContent()
            ->getCookie(SesionCensista::COOKIE, false);

        $this->assertSame(0, SesionCensista::count());
        $this->assertSame(0, $cookie->getMaxAge());
        $this->assertTrue($cookie->isSecure());
        $this->assertSame('/', $cookie->getPath());
        $this->postJson('/arboles', ['code' => 'ABC-123'])->assertUnauthorized();
    }

    public function test_solo_cierra_la_sesion_del_navegador(): void
    {
        $otro = Usuario::factory()->create(['codigo' => 'XYZ-789']);
        SesionCensista::create([
            'token_hash' => hash('sha256', 'otro-navegador'),
            'usuario_id' => $otro->id,
            'ultimo_uso' => now(),
            'expira_en' => now()->addDay(),
        ]);
        Usuario::factory()->create(['codigo' => 'ABC-123']);
        $this->abrirSesion('ABC-123');

        $this->deleteJson('/sesion')->assertNoContent();

        $this->assertSame($otro->id, SesionCensista::sole()->usuario_id);
    }

    public function test_responde_204_sin_sesion(): void
    {
        $this->deleteJson('/sesion')->assertNoContent();
    }

    public function test_rechaza_un_origen_ajeno(): void
    {
        Usuario::factory()->create(['codigo' => 'ABC-123']);
        $this->abrirSesion('ABC-123');

        $this->deleteJson('/sesion', [], ['Origin' => 'https://otro-sitio.example'])->assertForbidden();

        $this->assertSame(1, SesionCensista::count());
    }
}
