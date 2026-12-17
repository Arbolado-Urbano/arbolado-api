<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Registro extends Model
{
    use HasFactory;

    protected $table = 'registros';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'altura',
        'diametro_a_p',
        'diametro_copa',
        'lugar',
        'altura_copa',
        'altura_tronco',
        'cobertura',
        'vitalidad',
        'inclinacion',
        'estado_fitosanitario',
        'etapa_desarrollo',
        'notas',
        'arbol_id',
        'usuario_id',
        'fuente_id',
        'uuid',
    ];

    /**
     * The attributes excluded from the model's JSON form.
     * Las notas son de uso interno de las fuentes y no se publican.
     *
     * @var array
     */
    protected $hidden = ['notas'];

    public function tree()
    {
        return $this->belongsTo('App\Models\Arbol', 'arbol_id');
    }

    public function source()
    {
        return $this->belongsTo('App\Models\Fuente', 'fuente_id');
    }
}
