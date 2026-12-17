<?php

namespace Tests;

use App\Models\SesionCensista;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /**
     * Resultado que devuelve el servicio de captcha simulado.
     *
     * @var bool
     */
    protected bool $captchaValido = true;

    /**
     * Setup the test environment.
     *
     * Ningún test hace pedidos HTTP reales: el captcha se simula y es válido por defecto.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake([
            config('services.captcha.url') => fn () => Http::response(['success' => $this->captchaValido]),
        ]);
    }

    /**
     * Definir si el servicio de captcha simulado acepta el token.
     *
     * @param  bool  $valido
     * @return void
     */
    protected function captchaValido(bool $valido): void
    {
        $this->captchaValido = $valido;
    }

    /**
     * Encabezados de autenticación para las rutas `/admin/*`.
     *
     * @return array<string, string>
     */
    protected function adminHeaders(): array
    {
        return ['Authorization' => 'Bearer '.config('services.admin.token')];
    }

    /**
     * Abrir una sesión de censista con `POST /usuarios` y mandar su cookie en los pedidos siguientes.
     *
     * @param  string  $codigo
     * @param  bool  $recordar
     * @return string  El token de la cookie.
     */
    protected function abrirSesion(string $codigo, bool $recordar = true): string
    {
        $token = $this->postJson('/usuarios', ['code' => $codigo, 'captcha' => 'token', 'remember' => $recordar])
            ->assertOk()
            ->getCookie(SesionCensista::COOKIE, false)
            ->getValue();
        $this->withCredentials()->withUnencryptedCookie(SesionCensista::COOKIE, $token);

        return $token;
    }
}
