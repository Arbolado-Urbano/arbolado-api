<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fuente extends Model
{
    use HasFactory;

    protected $table = 'fuentes';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [];

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = ['email'];

    public function records()
    {
        return $this->hasMany('App\Models\Registro', 'fuente_id');
    }

    public function users()
    {
        return $this->hasMany('App\Models\Usuario', 'fuente_id');
    }
}
