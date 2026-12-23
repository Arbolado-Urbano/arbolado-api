<?php

namespace App\Providers;

use App\Models\SesionCensista;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Validación de códigos de censista: varios censistas pueden compartir IP (wifi municipal, CGNAT)
        RateLimiter::for('usuarios', fn (Request $request) => [
            Limit::perMinute(10)->by('minuto:'.$request->ip()),
            Limit::perHour(50)->by('hora:'.$request->ip()),
        ]);
        // Envíos de árboles, por sesión de censista (la deja `sesion.censista`)
        RateLimiter::for('arboles', fn (Request $request) => Limit::perMinute(60)->by(
            'sesion:'.($request->attributes->get('sesion')?->id ?? $request->ip())
        ));
        // Reportes de errores del cliente, por cookie de sesión (el controlador la valida después)
        RateLimiter::for('errores', fn (Request $request) => Limit::perMinute(10)->by(
            'errores:'.hash('sha256', (string) ($request->cookie(SesionCensista::COOKIE) ?: $request->ip()))
        ));

        Response::macro('validJson', function ($key = null, $default = null) {
            // json_decode with JSON_THROW_ON_ERROR will throw on invalid JSON
            // then delegate to the built-in json() for key/default handling
            json_decode($this->body(), true, 512, JSON_THROW_ON_ERROR);
            return $this->json($key, $default);
        });
    }
}
