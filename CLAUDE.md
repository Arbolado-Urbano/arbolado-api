# CLAUDE.md

Laravel 13 / PHP 8.4 JSON API for [Arbolado Urbano](https://arboladourbano.com), consumed by [arbolado-client](https://github.com/Arbolado-Urbano/arbolado-client). MySQL database.

> Keep this file up to date as the project changes, but keep it minimal: only what isn't obvious from reading the code.

## Commands

- `php artisan docker:up` / `docker:down`: start/stop the local MySQL container
- `php artisan dev`: run the dev server
- `php artisan migrate`: run migrations
- There is no test suite yet.

## Conventions

- Domain language is Spanish: models, tables, routes, controllers, variables and user-facing messages (`Arbol` → `arboles`, `Aporte`, `Especie`, `Fuente`...). Follow it for new code.
- Routes live in `routes/api.php` with **no `/api` prefix** (`apiPrefix: ''` in `bootstrap/app.php`).
- `/admin/*` routes are protected by the `admin.token` middleware (Bearer token compared to `ADMIN_API_TOKEN`).
- Validate input with `$request->validate()` in the controller.
- Use standard Laravel-style comments: PHPDoc blocks (`/** ... */` with `@param`, `@return`, `@var`) on classes, methods and properties, matching the framework's own style. Keep inline `//` comments for non-obvious logic only.
- Formatting follows `.editorconfig` (4 spaces, LF).

## Docs

When changing endpoints or custom commands, update `docs/Endpoints.md` or `docs/Commands.md` (both in Spanish).
