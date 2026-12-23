<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AportesController;
use App\Http\Controllers\ArbolesController;
use App\Http\Controllers\ErroresController;
use App\Http\Controllers\EspeciesController;
use App\Http\Controllers\FuentesController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\UsuariosController;
use App\Http\Controllers\Admin\AportesPendientesController;
use App\Http\Controllers\Admin\FinalizarRevisionController;
use App\Http\Controllers\Admin\ModerarAporteController;

Route::get('/', function () {
    return "Arbolado Urbano API V1.5.2";
});

Route::get('/fuentes/{slug}', [FuentesController::class, 'getTrees']);
Route::get('/especies', [EspeciesController::class, 'list']);
Route::get('/arboles', [ArbolesController::class, 'list']);
Route::get('/arboles/{id}', [ArbolesController::class, 'get']);
Route::post('/arboles', [ArbolesController::class, 'add'])
    ->middleware(['origen.permitido', 'sesion.censista', 'throttle:arboles']);
Route::post('/aportes', [AportesController::class, 'add']);
Route::post('/usuarios', [UsuariosController::class, 'get'])->middleware('throttle:usuarios');
Route::delete('/sesion', [SesionController::class, 'destroy'])->middleware('origen.permitido');
Route::post('/errores', [ErroresController::class, 'add'])
    ->middleware(['origen.permitido', 'throttle:errores']);
Route::post('/identificar', [EspeciesController::class, 'identify']);

// Moderación administrativa (protegida por token).
Route::middleware('admin.token')->prefix('admin')->group(function () {
    Route::get('/aportes/pendientes', [AportesPendientesController::class, 'index']);
    Route::post('/aportes/{id}/aprobar', [ModerarAporteController::class, 'aprobar'])->whereNumber('id');
    Route::post('/aportes/{id}/rechazar', [ModerarAporteController::class, 'rechazar'])->whereNumber('id');
    Route::get('/fuentes/{fuenteId}/revision', [FinalizarRevisionController::class, 'preview'])->whereNumber('fuenteId');
    Route::post('/fuentes/{fuenteId}/finalizar', [FinalizarRevisionController::class, 'finalizar'])->whereNumber('fuenteId');
});
