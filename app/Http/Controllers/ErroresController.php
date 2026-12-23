<?php

namespace App\Http\Controllers;

use App\Models\SesionCensista;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ErroresController extends Controller
{
    /**
     * Cantidad máxima de errores por pedido.
     */
    const MAXIMO = 20;

    /**
     * Registrar en el log `cliente` los errores que ocurrieron en el navegador de un censista
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response 204 si se registraron, 401 sin sesión de censista vigente, 422 si el cuerpo no
     *                                    superó la validación
     */
    public function add(Request $request)
    {
        // Basta con cualquier sesión vigente: no se renueva, así reportar errores no la mantiene abierta
        $sesion = SesionCensista::delPedido($request);
        if (!$sesion) {
            abort(401);
        }
        $data = $request->validate([
            'errores' => 'required|array|max:'.self::MAXIMO,
            'errores.*.mensaje' => 'required|string|max:1000',
            'errores.*.stack' => 'nullable|string|max:5000',
            'errores.*.url' => 'nullable|string|max:500',
            'errores.*.fecha' => 'nullable|date',
            'errores.*.veces' => 'nullable|integer|min:1',
        ]);
        $log = Log::channel('cliente');
        foreach ($data['errores'] as $error) {
            $log->error($error['mensaje'], [
                'usuario_id' => $sesion->usuario_id,
                'stack' => $error['stack'] ?? null,
                'url' => $error['url'] ?? null,
                'fecha' => $error['fecha'] ?? null,
                'veces' => $error['veces'] ?? 1,
                'navegador' => $request->userAgent(),
            ]);
        }
        return response()->noContent();
    }
}
