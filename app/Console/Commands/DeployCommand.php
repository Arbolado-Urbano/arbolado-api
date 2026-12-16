<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class DeployCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'deploy
        {--allow-dirty : Permitir cambios sin commitear (igual no se suben: solo se sube HEAD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Subir la versión commiteada (HEAD) al servidor con rsync';

    /**
     * Opciones de ssh, compartidas por todos los comandos que se conectan al servidor.
     *
     * @var array<int, string>
     */
    protected array $ssh = [];

    /**
     * Execute the console command.
     *
     * Exporta HEAD a una carpeta temporal, instala ahí las dependencias de
     * producción y la replica en el servidor, vendor/ incluido. Muestra los
     * cambios y pide confirmación antes de tocar el servidor.
     *
     * @return int
     */
    public function handle(): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('El deploy se ejecuta desde una copia de desarrollo, no en producción.');

            return self::FAILURE;
        }

        $host = config('deploy.host');
        $ruta = config('deploy.path');
        if (! $host || ! $ruta) {
            $this->error('Falta configurar DEPLOY_HOST y DEPLOY_PATH en .env (ver .env.example).');

            return self::FAILURE;
        }

        if (! $this->option('allow-dirty') && trim(Process::run(['git', 'status', '--porcelain'])->output()) !== '') {
            $this->error('Hay cambios sin commitear, que no se subirían: commitealos o usá --allow-dirty.');

            return self::FAILURE;
        }

        $build = sys_get_temp_dir().'/arbolado-deploy-'.Str::random(8);
        // Una sola conexión compartida por todos los comandos: la contraseña de la clave se pide una vez.
        $this->ssh = ['-o', 'ControlPath='.sys_get_temp_dir().'/arbolado-deploy-'.getmypid()];
        if ($clave = config('deploy.ssh_key')) {
            array_push($this->ssh, '-i', preg_replace('/^~(?=\/)/', (string) getenv('HOME'), $clave));
        }
        if ($puerto = config('deploy.ssh_port')) {
            array_push($this->ssh, '-p', (string) $puerto);
        }

        try {
            $this->components->info('Conectando con el servidor');
            // ssh pide la contraseña de la clave en la terminal; con -f pasa a segundo plano al conectarse.
            Process::forever()->run(['ssh', ...$this->ssh, '-o', 'ControlMaster=yes', '-fN', $host])->throw();

            $this->components->info('Preparando '.trim(Process::run(['git', 'rev-parse', '--short', 'HEAD'])->throw()->output()));
            File::ensureDirectoryExists($build);
            Process::forever()->run('git archive HEAD | tar -x -C '.escapeshellarg($build))->throw();
            $this->ejecutar([
                'composer', 'install', '--working-dir='.$build,
                '--no-dev', '--optimize-autoloader', '--no-interaction', '--no-progress',
            ]);

            $rsync = $this->rsync($build, $host, $ruta);

            // Las líneas que empiezan con '.' solo cambian la fecha: no vale la pena listarlas.
            $cambios = collect(explode("\n", Process::forever()->run([...$rsync, '-n', '--itemize-changes'])->throw()->output()))
                ->filter(fn (string $linea) => $linea !== '' && ! str_starts_with($linea, '.'));
            if ($cambios->isEmpty()) {
                $this->components->info('No hay cambios para subir.');

                return self::SUCCESS;
            }

            $this->components->info('Cambios en el servidor');
            $cambios->each(fn (string $linea) => $this->line($linea));
            if (! $this->confirm('¿Subir estos cambios?')) {
                $this->components->warn('Cancelado.');

                return self::FAILURE;
            }

            $this->components->info('Subiendo');
            // --delay-updates reemplaza todos los archivos al final, así el código y
            // vendor/ quedan desfasados solo un instante.
            $this->ejecutar([...$rsync, '--delay-updates']);

            $this->components->info('Actualizando cachés');
            $this->ejecutarEnServidor($host, $ruta, 'artisan optimize:clear');
            $this->ejecutarEnServidor($host, $ruta, 'artisan package:discover');

            $this->components->info('Migraciones pendientes (no se ejecutan: correlas en el servidor si hace falta)');
            $this->ejecutarEnServidor($host, $ruta, 'artisan migrate:status --pending');

            $this->components->info('Listo');

            return self::SUCCESS;
        } catch (ProcessFailedException $e) {
            $this->error('Falló: '.$e->result->command());
            $this->line($e->result->errorOutput());

            return self::FAILURE;
        } finally {
            File::deleteDirectory($build);
            Process::run(['ssh', ...$this->ssh, '-O', 'exit', $host]);
        }
    }

    /**
     * Arma el comando de rsync que replica la carpeta preparada en el servidor.
     *
     * Compara contenidos (-c), porque la exportación les da fecha nueva a todos
     * los archivos. Sin -p/-o/-g: los archivos existentes conservan los
     * permisos y el dueño que tienen en el servidor.
     *
     * @param  string  $build
     * @param  string  $host
     * @param  string  $ruta
     * @return array<int, string>
     */
    protected function rsync(string $build, string $host, string $ruta): array
    {
        $excluidos = array_map(fn (string $patron) => '--exclude='.$patron, config('deploy.exclude'));
        $rsh = implode(' ', array_map('escapeshellarg', ['ssh', ...$this->ssh]));

        return ['rsync', '-rltc', '--delete', '-e', $rsh, ...$excluidos, $build.'/', $host.':'.$ruta.'/'];
    }

    /**
     * Ejecuta un comando mostrando su salida a medida que se produce.
     *
     * @param  array<int, string>  $comando
     * @return void
     *
     * @throws \Illuminate\Process\Exceptions\ProcessFailedException
     */
    protected function ejecutar(array $comando): void
    {
        Process::forever()->run($comando, fn (string $tipo, string $salida) => $this->output->write($salida))->throw();
    }

    /**
     * Ejecuta un comando de PHP en la carpeta de la aplicación en el servidor.
     *
     * @param  string  $host
     * @param  string  $ruta
     * @param  string  $comando
     * @return void
     *
     * @throws \Illuminate\Process\Exceptions\ProcessFailedException
     */
    protected function ejecutarEnServidor(string $host, string $ruta, string $comando): void
    {
        $remoto = 'cd '.escapeshellarg($ruta).' && '.escapeshellarg(config('deploy.php')).' '.$comando;
        $this->ejecutar(['ssh', ...$this->ssh, $host, $remoto]);
    }
}
