<?php

namespace Tests\Unit;

use App\Mail\AportePublicado;
use Tests\TestCase;

class AportePublicadoTest extends TestCase
{
    public function test_usa_el_asunto_segun_la_cantidad_de_aportes(): void
    {
        $this->assertStringContainsString('Revisamos tus aportes', $this->asunto(['cantidad' => 0]));
        $this->assertStringContainsString('Se publicó tu aporte', $this->asunto(['cantidad' => 1]));
        $this->assertStringContainsString('Se publicaron tus aportes', $this->asunto(['cantidad' => 3]));
        $this->assertSame('Personalizado', $this->asunto(['cantidad' => 3, 'asunto' => 'Personalizado']));
    }

    public function test_el_mensaje_personalizado_escapa_html_y_enlaza_solo_dominios_conocidos(): void
    {
        $html = (new AportePublicado([
            'mensaje' => "Hola <b>vos</b>\nMirá https://arboladourbano.com/fuente/x. y https://malicioso.com",
        ]))->render();

        $this->assertStringContainsString('&lt;b&gt;vos&lt;/b&gt;<br>', $html);
        $this->assertStringContainsString('<a href="https://arboladourbano.com/fuente/x">https://arboladourbano.com/fuente/x</a>.', $html);
        $this->assertStringNotContainsString('href="https://malicioso.com"', $html);
    }

    public function test_enlaza_el_dominio_sin_protocolo(): void
    {
        $html = (new AportePublicado(['mensaje' => 'Visitá arboladourbano.com']))->render();

        $this->assertStringContainsString('<a href="https://arboladourbano.com">arboladourbano.com</a>', $html);
    }

    public function test_usa_la_plantilla_si_no_hay_mensaje_personalizado(): void
    {
        $html = (new AportePublicado([
            'nombre' => 'Vecina',
            'cantidad' => 1,
            'url_mapa' => 'https://arboladourbano.com/fuente/vecina',
        ]))->render();

        $this->assertStringContainsString('https://arboladourbano.com/fuente/vecina', $html);
    }

    /**
     * Obtener el asunto que genera el correo para los datos dados.
     *
     * @param  array<string, mixed>  $datos
     * @return string
     */
    private function asunto(array $datos): string
    {
        $mail = new AportePublicado($datos);
        $mail->build();

        return $mail->subject;
    }
}
