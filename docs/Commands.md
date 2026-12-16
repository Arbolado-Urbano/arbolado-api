# Comandos personalizados

| Comando                      | Descripción                      |
| ---------------------------- | -------------------------------- |
| [`docker:up`](#dockerup)     | Levanta el contenedor de MariaDB |
| [`docker:pull`](#dockerpull) | Actualiza la imagen de MariaDB   |
| [`docker:down`](#dockerdown) | Detiene el contenedor de MariaDB |
| [`deploy`](#deploy)          | Sube la versión commiteada al servidor |

---

## `docker:up`

Levanta el contenedor de MariaDB definido en la configuración de Docker del proyecto (`docker-compose.yml`).

```bash
php artisan docker:up
```

---

## `docker:pull`

Descarga la imagen de MariaDB definida en `docker-compose.yml` desde el registro de Docker, actualizando la imagen local.

```bash
php artisan docker:pull
```

---

## `docker:down`

Detiene el contenedor de MariaDB activo.

```bash
php artisan docker:down
```

---

## `deploy`

Sube la versión commiteada (`HEAD`) al servidor con rsync por SSH. Exporta `HEAD` a una carpeta temporal, instala las dependencias de producción (`composer install --no-dev`) y replica esa carpeta en el servidor, `vendor/` incluido. Antes de subir muestra los cambios y pide confirmación. Después limpia las cachés de Laravel en el servidor y lista las migraciones pendientes, sin ejecutarlas.

```bash
php artisan deploy
```

- Se configura con las variables `DEPLOY_*` de `.env` (ver `.env.example`).
- Los archivos que existen solo en el servidor (`.env`, `storage/`...) se excluyen en `config/deploy.php`: no se suben ni se borran.
- No se ejecuta con cambios sin commitear, porque no se subirían. `--allow-dirty` lo permite igual.
- No se ejecuta en producción.
