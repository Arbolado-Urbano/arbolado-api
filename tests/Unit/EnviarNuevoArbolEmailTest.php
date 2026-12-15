<?php

namespace Tests\Unit;

use App\Jobs\EnviarNuevoArbolEmail;
use App\Mail\NuevoArbol;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EnviarNuevoArbolEmailTest extends TestCase
{
    public function test_envia_el_correo_con_las_imagenes_y_las_borra(): void
    {
        Mail::fake();
        Storage::fake('local');
        $path = UploadedFile::fake()->create('foto.jpg', 10, 'image/jpeg')->store('temp/email-images', 'local');

        (new EnviarNuevoArbolEmail('fuente@example.com', $this->datosCorreo(), [
            ['path' => $path, 'name' => 'M1-1'],
        ]))->handle();

        Mail::assertSent(NuevoArbol::class, function (NuevoArbol $mail) {
            $mail->render();

            return $mail->hasTo('fuente@example.com')
                && $mail->hasSubject('Nuevo árbol | Arbolado Urbano')
                && count($mail->attachments) === 1
                && $mail->attachments[0]['options']['as'] === 'M1-1';
        });
        Storage::disk('local')->assertMissing($path);
    }

    /**
     * Datos del correo con la misma forma que arma `ArbolesController::add`.
     *
     * @return array<string, mixed>
     */
    private function datosCorreo(): array
    {
        $campos = [
            'lat', 'lng', 'id_censo', 'especie_id', 'altura', 'diametro_a_p', 'diametro_copa', 'lugar',
            'altura_copa', 'altura_tronco', 'cobertura', 'vitalidad', 'inclinacion', 'estado_fitosanitario',
            'etapa_desarrollo', 'notas', 'arbol_id', 'usuario_id', 'fuente_id', 'fuente_nombre', 'block',
            'street', 'streetNumber', 'especie_nombre_cientifico', 'especie_nombre_comun', 'censista_nombre',
            'censista_codigo',
        ];

        return array_merge(array_fill_keys($campos, null), [
            'lat' => -34.6,
            'lng' => -58.4,
            'arbol_id' => 1,
            'fuente_nombre' => 'CIHE',
            'especie_nombre_cientifico' => 'Tipuana tipu',
            'censista_codigo' => 'ABC-123',
        ]);
    }
}
