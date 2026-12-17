<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Sesión de un censista, identificada por una cookie `HttpOnly` que guarda un token aleatorio.
 * La base guarda solo el hash del token.
 */
class SesionCensista extends Model
{
    /**
     * Nombre de la cookie. El prefijo `__Host-` exige `Secure`, `Path=/` y que no tenga `Domain`.
     */
    const COOKIE = '__Host-arbolado_sesion';

    /**
     * Días sin uso tras los que vence la sesión.
     */
    const DIAS_INACTIVIDAD = 7;

    /**
     * Días que dura como máximo una sesión con "Recordar datos".
     */
    const DIAS_MAXIMO = 30;

    /**
     * Minutos que dura una sesión sin "Recordar datos".
     */
    const MINUTOS_SIN_RECORDAR = 60;

    protected $table = 'sesiones_censistas';

    const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'token_hash',
        'usuario_id',
        'ultimo_uso',
        'expira_en',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ultimo_uso' => 'datetime',
            'expira_en' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo('App\Models\Usuario', 'usuario_id');
    }

    /**
     * Limitar a las sesiones vigentes: ni vencidas por inactividad ni pasadas de su límite absoluto.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return void
     */
    public function scopeVigentes(Builder $query): void
    {
        $query->where('expira_en', '>', now())
            ->where('ultimo_uso', '>', now()->subDays(self::DIAS_INACTIVIDAD));
    }

    /**
     * Buscar la sesión vigente de la cookie de un pedido.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return static|null
     */
    public static function delPedido(Request $request): ?static
    {
        $token = $request->cookie(self::COOKIE);
        if (!is_string($token) || $token === '') return null;
        return static::vigentes()->where('token_hash', hash('sha256', $token))->first();
    }

    /**
     * Abrir una sesión para un usuario, borrando la que tuviera abierta el navegador del pedido.
     *
     * @param  \App\Models\Usuario  $usuario
     * @param  bool  $recordar  Si el usuario eligió "Recordar datos": si no, la sesión dura una hora y la cookie se
     *                          borra al cerrar el navegador.
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Cookie  La cookie para la respuesta.
     */
    public static function abrir(Usuario $usuario, bool $recordar, Request $request): Cookie
    {
        static::cerrar($request);
        // Limpieza de las sesiones vencidas de todos los usuarios
        static::where('expira_en', '<=', now())
            ->orWhere('ultimo_uso', '<=', now()->subDays(self::DIAS_INACTIVIDAD))
            ->delete();

        $token = bin2hex(random_bytes(32));
        $expira = $recordar ? now()->addDays(self::DIAS_MAXIMO) : now()->addMinutes(self::MINUTOS_SIN_RECORDAR);
        static::create([
            'token_hash' => hash('sha256', $token),
            'usuario_id' => $usuario->id,
            'ultimo_uso' => now(),
            'expira_en' => $expira,
        ]);

        return static::cookie($token, $recordar ? $expira->getTimestamp() : 0);
    }

    /**
     * Cerrar la sesión de la cookie de un pedido, si la hay.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Cookie  La cookie vencida para la respuesta.
     */
    public static function cerrar(Request $request): Cookie
    {
        $token = $request->cookie(self::COOKIE);
        if (is_string($token) && $token !== '') {
            static::where('token_hash', hash('sha256', $token))->delete();
        }
        return static::cookie('', 1);
    }

    /**
     * Crear la cookie de sesión.
     *
     * @param  string  $valor
     * @param  int  $expira  Timestamp de vencimiento: 0 para una cookie de sesión del navegador (sin `Max-Age`).
     * @return \Symfony\Component\HttpFoundation\Cookie
     */
    private static function cookie(string $valor, int $expira): Cookie
    {
        return Cookie::create(self::COOKIE, $valor, $expira, '/', null, true, true, false, Cookie::SAMESITE_LAX);
    }
}
