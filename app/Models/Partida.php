<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partida extends Model
{
    protected $table = 'partidas';

    protected $guarded = ['id'];

    public function apuntes()
    {
        return $this->hasMany(Apunte::class);
    }

    public function operacionBancaria()
    {
        return $this->hasOne(OperacionBancaria::class);
    }
}
