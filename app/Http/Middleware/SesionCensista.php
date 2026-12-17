<?php

namespace App\Http\Middleware;

use App\Models\SesionCensista as Sesion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exigir una sesión de censista vigente cuyo usuario tenga el `code` del cuerpo; si no, `401`.
 * Deja la sesión en el atributo `sesion` del pedido y la renueva si la respuesta es exitosa.
 */
class SesionCensista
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
        $sesion = Sesion::delPedido($request);
        $code = $request->input('code');
        // La cola del cliente puede tener árboles de otro censista que usó el mismo navegador
        if (!$sesion || !is_string($code) || !hash_equals($sesion->user->codigo, $code)) {
            abort(401);
        }
        $request->attributes->set('sesion', $sesion);

        $response = $next($request);

        if ($response->isSuccessful()) {
            $sesion->update(['ultimo_uso' => now()]);
        }
        return $response;
    }
}
