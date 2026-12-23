<?php

namespace Tests\Feature;

use App\Models\SesionCensista;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class ErroresTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Un error válido para reportar.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function error(array $datos = []): array
    {
        return [
            'mensaje' => 'TypeError: x is undefined',
            'stack' => "TypeError: x is undefined\n    at main.js:1:2",
            'url' => '/fuente/ejemplo',
            'fecha' => '2026-12-23T10:00:00.000Z',
            'veces' => 2,
            ...$datos,
        ];
    }

    /**
     * Esperar que el log `cliente` registre una cantidad de errores, y devolver el canal falso.
     *
     * @param  int  $veces
     * @return \Mockery\MockInterface
     */
    private function esperarLog(int $veces): Mockery\MockInterface
    {
        $canal = Mockery::mock();
        Log::shouldReceive('channel')->with('cliente')->andReturn($canal);
        $canal->shouldReceive('error')->times($veces);
        return $canal;
    }

    public function test_registra_los_errores_de_un_censista(): void
    {
        $usuario = Usuario::factory()->create(['codigo' => 'ABC-123']);
        $this->abrirSesion('ABC-123');
        $canal = Mockery::mock();
        Log::shouldReceive('channel')->with('cliente')->andReturn($canal);
        $canal->shouldReceive('error')->once()->with('TypeError: x is undefined', Mockery::on(
            fn (array $contexto) => $contexto['usuario_id'] === $usuario->id
                && $contexto['url'] === '/fuente/ejemplo'
                && $contexto['veces'] === 2
                && $contexto['navegador'] === 'Navegador de prueba'
        ));

        $this->postJson('/errores', ['errores' => [$this->error()]], ['User-Agent' => 'Navegador de prueba'])
            ->assertNoContent();
    }

    public function test_registra_varios_errores_en_un_pedido(): void
    {
        Usuario::factory()->create(['codigo' => 'ABC-123']);
        $this->abrirSesion('ABC-123');
        $this->esperarLog(3);

        $this->postJson('/errores', ['errores' => [$this->error(), $this->error(), $this->error(['stack' => null])]])
            ->assertNoContent();
    }

    public function test_rechaza_sin_sesion(): void
    {
        $this->esperarLog(0);

        $this->postJson('/errores', ['errores' => [$this->error()]])->assertUnauthorized();
    }

    public function test_rechaza_una_sesion_vencida(): void
    {
        Usuario::factory()->create(['codigo' => 'ABC-123']);
        $this->abrirSesion('ABC-123');
        SesionCensista::query()->update(['expira_en' => now()->subMinute()]);
        $this->esperarLog(0);

        $this->postJson('/errores', ['errores' => [$this->error()]])->assertUnauthorized();
    }

    public function test_no_renueva_la_sesion(): void
    {
        Usuario::factory()->create(['codigo' => 'ABC-123']);
        $this->abrirSesion('ABC-123');
        $ultimoUso = now()->subDay()->startOfSecond();
        SesionCensista::query()->update(['ultimo_uso' => $ultimoUso]);
        $this->esperarLog(1);

        $this->postJson('/errores', ['errores' => [$this->error()]])->assertNoContent();

        $this->assertEquals($ultimoUso, SesionCensista::sole()->ultimo_uso);
    }

    public function test_rechaza_un_origen_ajeno(): void
    {
        Usuario::factory()->create(['codigo' => 'ABC-123']);
        $this->abrirSesion('ABC-123');
        $this->esperarLog(0);

        $this->postJson('/errores', ['errores' => [$this->error()]], ['Origin' => 'https://otro-sitio.example'])
            ->assertForbidden();
    }

    public function test_valida_el_cuerpo(): void
    {
        Usuario::factory()->create(['codigo' => 'ABC-123']);
        $this->abrirSesion('ABC-123');
        $this->esperarLog(0);

        $this->postJson('/errores', [])->assertUnprocessable();
        $this->postJson('/errores', ['errores' => [$this->error(['mensaje' => null])]])->assertUnprocessable();
        $this->postJson('/errores', ['errores' => [$this->error(['mensaje' => str_repeat('a', 1001)])]])
            ->assertUnprocessable();
        $this->postJson('/errores', ['errores' => array_fill(0, 21, $this->error())])->assertUnprocessable();
    }

    public function test_limita_los_pedidos_por_sesion(): void
    {
        Usuario::factory()->create(['codigo' => 'ABC-123']);
        $this->abrirSesion('ABC-123');
        $this->esperarLog(10);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/errores', ['errores' => [$this->error()]])->assertNoContent();
        }
        $this->postJson('/errores', ['errores' => [$this->error()]])->assertTooManyRequests();
    }
}
