<?php

namespace Tests\Feature;

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class DeployCommandTest extends TestCase
{
    /**
     * Comandos que ejecutó el deploy, en orden.
     *
     * @var array<int, string>
     */
    protected array $ejecutados = [];

    /**
     * Setup the test environment.
     *
     * Configura un servidor de prueba.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'deploy.host' => 'usuario@servidor.test',
            'deploy.path' => '/home/usuario/api',
            'deploy.php' => '/usr/bin/php84',
        ]);
    }

    /**
     * Simular los procesos externos.
     *
     * @param  string  $estadoGit  Salida de `git status --porcelain`.
     * @param  string  $cambios  Salida de la simulación de rsync.
     * @return void
     */
    protected function simularProcesos(string $estadoGit = '', string $cambios = "<fcst...... app/Models/Arbol.php\n"): void
    {
        Process::fake(function (PendingProcess $proceso) use ($estadoGit, $cambios) {
            $comando = $this->registrar($proceso);

            return match (true) {
                str_starts_with($comando, 'git status') => Process::result($estadoGit),
                str_starts_with($comando, 'rsync') && str_contains($comando, ' -n ') => Process::result($cambios),
                default => Process::result(),
            };
        });
    }

    /**
     * Registrar el comando de un proceso simulado.
     *
     * @param  \Illuminate\Process\PendingProcess  $proceso
     * @return string  El comando, como texto.
     */
    protected function registrar(PendingProcess $proceso): string
    {
        $comando = is_array($proceso->command) ? implode(' ', $proceso->command) : $proceso->command;
        $this->ejecutados[] = $comando;

        return $comando;
    }

    /**
     * Verificar si se ejecutó un proceso cuyo comando contiene el texto dado.
     *
     * @param  string  $texto
     * @return bool
     */
    protected function seEjecuto(string $texto): bool
    {
        return collect($this->ejecutados)->contains(fn (string $comando) => str_contains($comando, $texto));
    }

    public function test_no_se_ejecuta_en_produccion(): void
    {
        $this->simularProcesos();
        $this->app['env'] = 'production';

        $this->artisan('deploy')->assertFailed();

        Process::assertNothingRan();
    }

    public function test_no_se_ejecuta_sin_configurar_el_servidor(): void
    {
        $this->simularProcesos();
        config(['deploy.host' => null]);

        $this->artisan('deploy')->assertFailed();

        Process::assertNothingRan();
    }

    public function test_no_se_ejecuta_con_cambios_sin_commitear(): void
    {
        $this->simularProcesos(estadoGit: " M app/Models/Arbol.php\n");

        $this->artisan('deploy')->assertFailed();

        $this->assertFalse($this->seEjecuto('rsync'));
    }

    public function test_se_ejecuta_con_cambios_sin_commitear_si_se_permite(): void
    {
        $this->simularProcesos(estadoGit: " M app/Models/Arbol.php\n");

        $this->artisan('deploy --allow-dirty')
            ->expectsConfirmation('¿Subir estos cambios?', 'yes')
            ->assertSuccessful();

        $this->assertTrue($this->seEjecuto('--delay-updates'));
    }

    public function test_no_sube_nada_si_no_hay_cambios(): void
    {
        $this->simularProcesos(cambios: ".d..t...... app/\n");

        $this->artisan('deploy')
            ->expectsOutputToContain('No hay cambios para subir.')
            ->assertSuccessful();

        $this->assertFalse($this->seEjecuto('--delay-updates'));
    }

    public function test_no_sube_nada_si_se_cancela(): void
    {
        $this->simularProcesos();

        $this->artisan('deploy')
            ->expectsOutputToContain('app/Models/Arbol.php')
            ->expectsConfirmation('¿Subir estos cambios?', 'no')
            ->assertFailed();

        $this->assertFalse($this->seEjecuto('--delay-updates'));
        $this->assertFalse($this->seEjecuto('artisan'));
    }

    public function test_sube_los_cambios_y_actualiza_las_caches(): void
    {
        $this->simularProcesos();

        $this->artisan('deploy')
            ->expectsConfirmation('¿Subir estos cambios?', 'yes')
            ->assertSuccessful();

        $subida = collect($this->ejecutados)->first(fn (string $comando) => str_contains($comando, '--delay-updates'));
        $this->assertStringStartsWith('rsync ', $subida);
        $this->assertStringContainsString(' --delete ', $subida);
        $this->assertStringContainsString(' --exclude=/.env ', $subida);
        $this->assertStringContainsString(' usuario@servidor.test:/home/usuario/api/', $subida);
        $this->assertTrue($this->seEjecuto('composer install'));
        $this->assertTrue($this->seEjecuto('--no-dev'));
        $this->assertTrue($this->seEjecuto("cd '/home/usuario/api' && '/usr/bin/php84' artisan optimize:clear"));
        $this->assertTrue($this->seEjecuto("'/usr/bin/php84' artisan package:discover"));
    }

    public function test_informa_si_falla_un_paso(): void
    {
        Process::fake(function (PendingProcess $proceso) {
            $comando = $this->registrar($proceso);

            return str_starts_with($comando, 'composer')
                ? Process::result(errorOutput: 'Your requirements could not be resolved', exitCode: 2)
                : Process::result();
        });

        $this->artisan('deploy')
            ->expectsOutputToContain('Falló: ')
            ->assertFailed();

        $this->assertFalse($this->seEjecuto('rsync'));
    }
}
