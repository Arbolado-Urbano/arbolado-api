# Arbolado API

Mapa colaborativo del arbolado en espacios públicos.

El proyecto está actualmente funcionado en [Arbolado Urbano](https://arboladourbano.com).

## Arbolado Client

Este repositorio contiene una API que se comunica con [Arbolado Client](https://github.com/Arbolado-Urbano/arbolado-client)

## Dependencias

- [PHP](https://www.php.net/)
- [Composer](https://getcomposer.org/)
- [Docker](https://docs.docker.com/get-docker/) (Opcional para desarrollo)

## Instalación para desarrollo

1.  Crear un archivo `.env` y copiar el contenido de `.env.example` reemplazando los valores de las variables de ser necesario.

2.  Instalar las dependencias del proyecto `composer install`.

3.  Generar una clave de aplicación `php artisan key:generate`.

4.  Levantar una instancia de una base de datos [MariaDB](https://mariadb.org/) 11.4 (la misma versión que producción). Para esto hay 2 opciones:
    - Hacerlo manualmente instalando MariaDB y creando una base de datos.
    - Levantar un container de Docker con la base de datos `php artisan docker:up`.

5.  Inicializar la base de datos `php artisan migrate`.

6.  (Opcional) Restaurar la base de datos `mariadb -u root arbolado < [backup.sql]` (Si se optó por Docker: `docker exec -i arbolado-api-db-1 mariadb -u root arbolado < [backup.sql]`).
    - El backup debe contener únicamente datos, no estructura.
    - Deshabilitar `foreign key checks` al exportar.
    - No incluir la tabla `migrations`.

## Ejecución para desarrollo

1. Levantar el servidor de la base de datos. Si se optó por usar Docker: `php artisan docker:up`.

2. Ejecutar el comando `php artisan dev` para levantar una instancia del serivdor de desarrollo.

## Tests

Los tests usan una base de datos MariaDB separada, `arbolado_test`, en el mismo servidor configurado en `.env`.

- Si se usa Docker, la base se crea automáticamente al inicializar un volumen nuevo. Para un volumen existente crearla a mano:
  `docker exec arbolado-api-db-1 sh -c 'mariadb -u root -e "CREATE DATABASE IF NOT EXISTS arbolado_test; GRANT ALL PRIVILEGES ON arbolado_test.* TO \"$MARIADB_USER\"@\"%\";"'`
- Si MariaDB se instaló manualmente, crear la base `arbolado_test` y darle permisos al usuario de `.env`.

Ejecutar los tests con `composer test`.

## Deploy

1. Completar las variables `DEPLOY_*` de `.env` con los datos del servidor.

2. Ejecutar `php artisan deploy`. Sube la versión commiteada (`HEAD`) con sus dependencias de producción, muestra los cambios que se van a hacer en el servidor y pide confirmación antes de subirlos. No corre las migraciones: lista las pendientes.

- `config.platform.php` en `composer.json` y el handler de cPanel en `public/.htaccess` deben coincidir con la versión de PHP del servidor.

## Instalación para producción

1. Clonar el proyecto en el servidor.

2. Crear un archivo `.env` y copiar el contenido de `.env.example` reemplazando los valores de las variables de ser necesario.

3. Instalar las dependencias del proyecto `composer install`.

4. Generar una clave de aplicación `php artisan key:generate`.

5. Inicializar la base de datos `php artisan migrate`.

6. Si se usa Apache incluir el archivo `.htaccess` correspondiente en la carpeta `/public`.

7. Configurar trabajos de Cron para las procesar la cola de trabajos y las tareas programadas:
    - `php artisan schedule:run >> /dev/null 2>&1`
    - `php artisan queue:work --stop-when-empty >> /dev/null 2>&1`

- Nota: El servidor debe configurarse para apuntar a la carpeta `/public`.

## Comandos personalizados disponibles

Ver el archivo `/docs/Commands.md`

## Rutas de la API

Ver el archivo `/docs/Endpoints.md`
