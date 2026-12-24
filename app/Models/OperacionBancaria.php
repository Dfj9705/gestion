<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperacionBancaria extends Model
{
    protected $table = 'operaciones_bancarias';

    protected $guarded = ['id'];

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class);
    }

    public function partida()
    {
        return $this->belongsTo(Partida::class);
    }
}
