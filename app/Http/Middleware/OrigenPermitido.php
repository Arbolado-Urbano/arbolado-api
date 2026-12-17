<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rechazar los pedidos de un `Origin` que no esté en `cors.allowed_origins` (protección CSRF de las rutas con sesión).
 * Los pedidos sin `Origin` no vienen de un navegador en otro sitio, así que pasan.
 */
class OrigenPermitido
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $origen = $request->headers->get('Origin');
        if ($origen !== null && !$this->permitido($origen)) {
            abort(403);
        }
        return $next($request);
    }

    /**
     * Si un origen está permitido por la configuración de CORS.
     *
     * @param  string  $origen
     * @return bool
     */
    private function permitido(string $origen): bool
    {
        if (in_array($origen, config('cors.allowed_origins', []), true)) return true;
        foreach (config('cors.allowed_origins_patterns', []) as $patron) {
            if (preg_match($patron, $origen)) return true;
        }
        return false;
    }
}
