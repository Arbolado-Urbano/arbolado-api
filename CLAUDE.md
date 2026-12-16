# CLAUDE.md

Laravel 13 / PHP 8.4 JSON API for [Arbolado Urbano](https://arboladourbano.com), consumed by [arbolado-client](https://github.com/Arbolado-Urbano/arbolado-client). MariaDB 11.4 database (production, local Docker and tests), through Laravel's `mysql` connection. The migrations reproduce the production schema exactly, including its legacy index/FK names and column order: keep it that way.

> Keep this file up to date as the project changes, but keep it minimal: only what isn't obvious from reading the code.

## Commands

- `php artisan docker:up` / `docker:down`: start/stop the local MariaDB container
- `php artisan dev`: run the dev server
- `php artisan migrate`: run migrations
- `php artisan deploy`: deploy HEAD to the server via rsync, `vendor/` built locally with `--no-dev` (`DEPLOY_*` settings in `.env`, excludes for server-only paths in `config/deploy.php`). `config.platform.php` in `composer.json` and the cPanel handler in `public/.htaccess` must match the server's PHP.
- `composer test`: run the PHPUnit suite (`tests/Feature`, `tests/Unit`). It needs the Docker MariaDB container: tests run against a separate `arbolado_test` database (created by `docker/mariadb/create-test-database.sh` on a fresh volume), because some migrations use MySQL/MariaDB-only SQL.

## Conventions

- Domain language is Spanish: models, tables, routes, controllers, variables and user-facing messages (`Arbol` → `arboles`, `Aporte`, `Especie`, `Fuente`...). Follow it for new code.
- Routes live in `routes/api.php` with **no `/api` prefix** (`apiPrefix: ''` in `bootstrap/app.php`).
- `/admin/*` routes are protected by the `admin.token` middleware (Bearer token compared to `ADMIN_API_TOKEN`).
- Validate input with `$request->validate()` in the controller.
- Use standard Laravel-style comments: PHPDoc blocks (`/** ... */` with `@param`, `@return`, `@var`) on classes, methods and properties, matching the framework's own style. Keep inline `//` comments for non-obvious logic only.
- Tests: feature tests per controller, named in Spanish (`test_crea_un_aporte...`), using model factories and `RefreshDatabase`. The base `Tests\TestCase` blocks real HTTP and fakes the captcha (valid by default, `$this->captchaValido(false)` to fail it); use `$this->adminHeaders()` for `/admin/*`. Fake `Mail`/`Queue` as needed.
- Formatting follows `.editorconfig` (4 spaces, LF).

## Docs

When changing endpoints or custom commands, update `docs/Endpoints.md` or `docs/Commands.md` (both in Spanish).
