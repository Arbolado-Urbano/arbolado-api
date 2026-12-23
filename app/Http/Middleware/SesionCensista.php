<?php

namespace App\Http\Middleware;

use App\Models\SesionCensista as Sesion;
use App\Models\Usuario;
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
        // La cola del cliente puede tener árboles de otro censista que usó el mismo navegador. El código se busca como
        // en `POST /usuarios` (la intercalación ignora mayúsculas y espacios finales): si se comparara exacto, un
        // código que abrió la sesión escrito distinto (el teclado del celular pone la mayúscula) daría siempre 401
        if (!$sesion || !is_string($code) || Usuario::where('codigo', $code)->value('id') !== $sesion->usuario_id) {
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
