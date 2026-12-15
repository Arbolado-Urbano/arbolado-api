<?php

namespace App\Http\Controllers;

use App\Models\Especie;
use App\Models\Arbol;
use App\Models\Registro;
use App\Models\Usuario;

use App\Rules\CaptchaRule;

use App\Jobs\EnviarNuevoArbolEmail;

use Carbon\Carbon;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ArbolesController extends Controller
{
    /**
     * listar árboles
     *
     * @return \Illuminate\Http\Response - JSON con el listado de árboles.
     */
    public function list(Request $request)
    {

        $headers = [
            'Content-Type'      => 'application/json',
            'X-Accel-Buffering' => 'no', // Disables buffering in Nginx
            'Cache-Control'     => 'no-cache',
        ];

        $lastModified = DB::table('arboles')->max('updated_at');
        if ($lastModified) {
            $headers['Last-Modified'] = gmdate('D, d M Y H:i:s', strtotime($lastModified . ' UTC')) . ' GMT';
        }

        return response()->stream(function () use ($request) {

            $query = DB::table('arboles')
            ->select(
                'arboles.id',
                'arboles.lat',
                'arboles.lng',
                'arboles.especie_id',
                'arboles.removido',
            );

            if ($request->has('comestibles')) {
                $query
                ->join('especies', 'arboles.especie_id', '=', 'especies.id')
                ->where('especies.comestible', '<>', '');
            }

            if ($request->has('fecha')) {
                $fecha = Carbon::parse($request->get('fecha'));
                // ">=" porque "fecha" tiene precisión de segundos: con ">" se perderían los cambios hechos
                // en el mismo segundo que el último sync. Recibir árboles repetidos es inocuo en el cliente.
                $query->where('arboles.updated_at', '>=', $fecha);
            }

            echo '[';
            $first = true;
            $query->chunkById(500, function ($chunk) use (&$first) {
                $rows = [];
                foreach ($chunk as $row) {
                    $rows[] = [
                        'id'      => $row->id,
                        'lat'     => $row->lat,
                        'lng'     => $row->lng,
                        'species' => $row->especie_id,
                        'deleted' => $row->removido,
                    ];
                }
                echo ($first ? '' : ',') . substr(json_encode($rows), 1, -1);
                $first = false;

                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }, 'arboles.id', 'id');
            echo ']';
        }, 200, $headers);
    }

    /**
     * Mostrar los detalles de un árbol
     *
     * @param  $id - ID del árbol
     * @return \Illuminate\Http\Response - JSON con los detalles del árbol.
     */
    public function get(String $id)
    {
        $tree = Arbol::select([
          'arboles.id',
          'arboles.calle',
          'arboles.calle_altura',
          'arboles.espacio_verde',
          'arboles.especie_id',
          'arboles.streetview',
          'arboles.lat',
          'arboles.lng',
        ])
        ->with([
            'species',
            'species.family',
            'species.type',
            'records',
            'records.source',
        ])->where('arboles.id', $id)->first();
        if (!$tree) abort(404);
        return response()->json($tree);
    }

    /**
     * Agregar un nuevo árbol
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function add(Request $request)
    {
        $data = $request->validate([
            'code'           => 'required|string',
            'coordinates'    => ['required', 'regex:/^-?\d+(\.\d+)?,-?\d+(\.\d+)?$/'],
            'species'        => 'nullable|string|required_without:speciesUrl',
            'speciesUrl'     => 'nullable|string|required_without:species',
            'captcha'        => ['required', new CaptchaRule()],
            'block'          => 'nullable|string',
            'street'         => 'nullable|string',
            'streetNumber'   => 'nullable|string',
            'height'         => 'nullable|string',
            'diameterTrunk'  => 'nullable|string',
            'diameterCanopy' => 'nullable|string',
            'place'          => 'nullable|string|in:plantera,cinta verde,plaza-parque',
            'canopyHeight'   => 'nullable|numeric|min:0',
            'trunkHeight'    => 'nullable|numeric|min:0',
            'coverage'       => 'nullable|string|in:1-25,26-50,51-75,76-100',
            'vitality'       => 'nullable|integer|in:1,2,3,4',
            'inclination'    => 'nullable|string',
            'health'         => 'nullable|string',
            'development'    => 'nullable|string',
            'notes'          => 'nullable|string',
        ]);

        $user = Usuario::where('usuarios.codigo', $data['code'])->with('source')->first();
        if (!$user) abort(401);

        try {
            DB::transaction(function () use ($data, $user, $request) {
                $especieId = null;
                $especieUrl = $data['speciesUrl'] ?? null;
                if ($especieUrl) {
                    $especie = Especie::select(['id'])->where('url', $especieUrl)->first();
                    if (!$especie) abort(404);
                    $especieId = $especie->id;
                } else {
                    // Si se ingresó una nueva especie crearla
                    $especieId = Especie::firstOrCreate([
                        // Por el chequeo inicial si "speciesUrl" no está definido entonces "species" si está definido.
                        'nombre_cientifico' => $data['species'],
                    ])->id;
                }
                $index = 1;
                $idCenso = null;
                if (!empty($data["block"])) {
                    $idCensoBase = strtoupper("$data[block]");
                    do {
                        $idCenso = "$idCensoBase-$index";
                        $arbol = Arbol::select(['arboles.id'])->where('arboles.id_censo', $idCenso)->first();
                        $index++;
                    } while ($arbol);
                }
                $latLng = explode(',', $data['coordinates']);
                $treeData = [
                    'lat' => $latLng[0],
                    'lng' => $latLng[1],
                    'id_censo' => $idCenso,
                    'especie_id' => $especieId,
                ];
                // La localidad depende de la fuente del censista; si no tiene se usa el valor por defecto de la tabla
                if ($user->source->localidad) $treeData['localidad'] = $user->source->localidad;
                $arbol = Arbol::create($treeData);
                $recordData = [
                    'altura' => $data['height'] ?? null,
                    'diametro_a_p' => $data['diameterTrunk'] ?? null,
                    'diametro_copa' => $data['diameterCanopy'] ?? null,
                    'lugar' => $data['place'] ?? null,
                    'altura_copa' => $data['canopyHeight'] ?? null,
                    'altura_tronco' => $data['trunkHeight'] ?? null,
                    'cobertura' => $data['coverage'] ?? null,
                    'vitalidad' => $data['vitality'] ?? null,
                    'inclinacion' => $data['inclination'] ?? null,
                    'estado_fitosanitario' => $data['health'] ?? null,
                    'etapa_desarrollo' => $data['development'] ?? null,
                    'notas' => $data['notes'] ?? null,
                    'arbol_id' => $arbol->id,
                    'usuario_id' => $user->id,
                    'fuente_id' => $user->source->id,
                ];
                Registro::create($recordData);
                // Email admin
                if ($user->source->email) {
                    $especie = Especie::select(['nombre_cientifico', 'nombre_comun'])->where('id', $especieId)->first();
                    $emailData = array_merge($treeData, $recordData, [
                        'fuente_nombre' => $user->source->nombre,
                        'block' => $data['block'] ?? null,
                        'street' => $data['street'] ?? null,
                        'streetNumber' => $data['streetNumber'] ?? null,
                        'especie_nombre_cientifico' => $especie->nombre_cientifico,
                        'especie_nombre_comun' => $especie->nombre_comun,
                        'censista_nombre' => $user->nombre,
                        'censista_codigo' => $user->codigo,
                    ]);
                    $images = [];
                    if ($request->hasFile('images')) {
                        foreach ($request->file('images') as $index => $image) {
                            $path = $image->store('temp/email-images', 'local');
                            $images[] = [
                                'path' => $path,
                                'name' => ($idCenso ?? $arbol->id) . '-' . ($index + 1),
                            ];
                        }
                    }
                    EnviarNuevoArbolEmail::dispatch($user->source->email, $emailData, $images);
                }
            });
            return response()->json();
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $th) {
            \Log::error('Nuevo árbol - error al crear nuevo árbol:');
            \Log::error($th);
            abort(500);
        }
    }
}
