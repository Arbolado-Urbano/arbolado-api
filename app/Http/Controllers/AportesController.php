<?php

namespace App\Http\Controllers;

use App\Models\Fuente;
use App\Models\Aporte;
use App\Models\Especie;

use App\Mail\Aporte as AporteCorreo;
use App\Mail\AporteConfirmacion as AporteConfirmacionCorreo;

use App\Rules\CaptchaRule;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AportesController extends Controller
{
    /**
     * Agregar un nuevo aporte. Un envío repetido con el mismo `uuid` no crea otro aporte.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function add(Request $request)
    {
        $data = $request->validate([
            'uuid'           => 'required|uuid',
            'email'          => 'required|email',
            'name'           => 'required|string',
            'coordinates'    => ['required', 'regex:/^-?\d+(\.\d+)?,-?\d+(\.\d+)?$/'],
            'species'        => 'nullable|string|max:255|required_without:speciesUrl',
            'speciesUrl'     => 'nullable|string|required_without:species',
            'captcha'        => ['required', new CaptchaRule()],
            'website'        => 'nullable|string',
            'height'         => 'nullable|string',
            'diameterTrunk'  => 'nullable|string',
            'diameterCanopy' => 'nullable|string',
            'inclination'    => 'nullable|string',
            'health'         => 'nullable|string|max:255',
            'development'    => 'nullable|string|max:255',
            'notes'          => 'nullable|string',
        ]);

        if (Aporte::where('uuid', $data['uuid'])->exists()) {
            return response()->json();
        }

        // Las fuentes censistas deben cargar árboles con su código, no como aportes
        $esFuenteCensista = Fuente::where('email', $data['email'])->has('users')->exists();
        if ($esFuenteCensista) {
            return response()->json(['error' => 'census_source'], 409);
        }

        try {
            DB::transaction(function () use ($data) {
                $latLng = explode(',', $data['coordinates']);
                Fuente::upsert([
                    [
                        'nombre' => $data['name'],
                        'email' => $data['email'],
                        'url' => $data['website'] ?? null,
                    ],
                ], uniqueBy: ['email'], update: ['nombre', 'url']);
                $fuenteId = Fuente::where('email', $data['email'])->first()->id;

                // Por el chequeo inicial si "speciesUrl" no está definido entonces "species" si está definido y vice-versa.
                $especieId = null;
                $speciesUrl = $data['speciesUrl'] ?? null;
                if ($speciesUrl) {
                    $especie = Especie::select(['id', 'nombre_cientifico', 'nombre_comun'])->where('url', $speciesUrl)->first();
                    if (!$especie) abort(404);
                    $especieId = $especie->id;
                    $data['species'] = $especie->nombre_comun ? $especie->nombre_comun . ' (' . $especie->nombre_cientifico . ')' : $especie->nombre_cientifico;
                }
                
                Aporte::create([
                    'lat' => $latLng[0],
                    'lng' => $latLng[1],
                    'especie' => $data['species'] ?? null,
                    'altura' => $data['height'] ?? null,
                    'diametro_a_p' => $data['diameterTrunk'] ?? null,
                    'diametro_copa' => $data['diameterCanopy'] ?? null,
                    'inclinacion' => $data['inclination'] ?? null,
                    'estado_fitosanitario' => $data['health'] ?? null,
                    'etapa_desarrollo' => $data['development'] ?? null,
                    'fuente_id' => $fuenteId,
                    'especie_id' => $especieId,
                    'notas' => $data['notes'] ?? null,
                    'uuid' => $data['uuid'],
                ]);
            });
            
            // Email admin
            $email = new AporteCorreo($data);
            $email->subject('Nuevo aporte | Arbolado Urbano');
            if ($request->hasFile('species-images')) {
                $images = $request->file('species-images');
                try {
                    foreach ($images as $index => $image) {
                        $email->attach($image->getRealPath(), ['as' => "imagen_$index", 'mime' => $image->getMimeType()]);
                    }
                } catch (\Throwable $th) {
                    \Log::error('Nuevo aporte - error adjuntando fotos para email:');
                    \Log::error($th);
                }
            }
            try {
                Mail::to(config('mail.admin_email'))->send($email);
            } catch (\Throwable $th) {
                \Log::error('Nuevo aporte - error al enviar email a admin:');
                \Log::error($th);
            }

            // Email usuario
            $emailConfirmacion = new AporteConfirmacionCorreo($data);
            $emailConfirmacion->subject('Nuevo aporte | Arbolado Urbano');
            try {
                Mail::to($data['email'])->send($emailConfirmacion);
            } catch (\Throwable $th) {
                \Log::error('Nuevo árbol - error al enviar email a usuario:');
                \Log::error($th);
            }

            return response()->json();
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (UniqueConstraintViolationException $e) {
            // Otro envío con el mismo uuid lo creó mientras tanto
            if (Aporte::where('uuid', $data['uuid'])->exists()) {
                return response()->json();
            }
            \Log::error('Nuevo aporte - error al crear nuevo aporte:');
            \Log::error($e);
            abort(500);
        } catch (\Throwable $th) {
            \Log::error('Nuevo aporte - error al crear nuevo aporte:');
            \Log::error($th);
            abort(500);
        }
    }
}
