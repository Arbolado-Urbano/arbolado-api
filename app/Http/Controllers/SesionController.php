<?php

namespace App\Http\Controllers;

use App\Models\SesionCensista;

use Illuminate\Http\Request;

class SesionController extends Controller
{
    /**
     * Cerrar la sesión de censista del navegador, si la hay
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response 204, con la cookie de sesión vencida
     */
    public function destroy(Request $request)
    {
        return response()->noContent()->withCookie(SesionCensista::cerrar($request));
    }
}
