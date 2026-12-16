<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Servidor
    |--------------------------------------------------------------------------
    |
    | Destino del comando `deploy`. El host es user@host o un alias de
    | ~/.ssh/config; la clave y el puerto son opcionales si están ahí.
    |
    */

    'host' => env('DEPLOY_HOST'),

    'ssh_key' => env('DEPLOY_SSH_KEY'),

    'ssh_port' => env('DEPLOY_SSH_PORT'),

    // Carpeta de la aplicación en el servidor (la que contiene artisan, no public/).
    'path' => env('DEPLOY_PATH'),

    // PHP de línea de comandos en el servidor, la misma versión que usa el sitio.
    'php' => env('DEPLOY_PHP', 'php'),

    /*
    |--------------------------------------------------------------------------
    | Archivos excluidos
    |--------------------------------------------------------------------------
    |
    | Patrones de rsync que no se suben ni se borran en el servidor.
    |
    */

    'exclude' => [
        // Solo en el servidor.
        '/.env',
        '/.git/',
        '/.well-known/',
        '/storage/',
        '/bootstrap/cache/*.php',
        '/resources/bin/',
        '/public/.well-known/',
        'error_log',
        // Solo para desarrollo.
        '/.editorconfig',
        '/.env.example',
        '/.gitattributes',
        '/.gitignore',
        '/CLAUDE.md',
        '/README.md',
        '/docker/',
        '/docker-compose.yml',
        '/docs/',
        '/phpunit.xml',
        '/tests/',
    ],

];
