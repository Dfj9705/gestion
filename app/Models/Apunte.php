<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Apunte extends Model
{
    protected $table = 'apuntes';

    protected $guarded = ['id'];

    public function partida()
    {
        return $this->belongsTo(Partida::class);
    }

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class);
    }

    public function conciliacion()
    {
        return $this->belongsTo(Conciliacion::class);
    }
}
