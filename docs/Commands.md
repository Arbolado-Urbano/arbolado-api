# Comandos personalizados

| Comando                      | Descripción                      |
| ---------------------------- | -------------------------------- |
| [`docker:up`](#dockerup)     | Levanta el contenedor de MariaDB |
| [`docker:pull`](#dockerpull) | Actualiza la imagen de MariaDB   |
| [`docker:down`](#dockerdown) | Detiene el contenedor de MariaDB |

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
